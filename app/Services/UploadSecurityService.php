<?php
namespace App\Services;

use App\Core\DB;
use App\Core\Auth;

/**
 * 上传文件安全扫描：压缩包结构检查（路径穿越/危险类型/加密项/压缩炸弹）+ ClamAV 病毒扫描（clamd INSTREAM）。
 * 命中即拒绝落盘对外发布，并写审计 + 通知上传者。
 */
class UploadSecurityService
{
    private const BAD_EXT = ['php','php3','php4','php5','php7','phtml','phar','jsp','jspx','asp','aspx','cer','exe','dll','scr','bat','cmd','ps1','vbs','vbe','wsf','wsh','hta','cpl','msi','com','pif','lnk'];
    private const MAX_ENTRIES = 50000;
    private const MAX_UNCOMPRESSED = 4294967296; // 4G
    private const MAX_RATIO = 200;

    public static function scan(string $path, string $origName, string $type): array
    {
        if ($type === 'archive') {
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $r = self::inspectArchive($path, $ext);
            if (!$r['ok']) return self::blocked($r['error'], 'bad_archive', $origName);
        }
        $av = self::clamdScan($path);
        if ($av['state'] === 'infected') {
            return self::blocked(\App\Core\__('resource.scan_virus', ['virus' => $av['virus']]), 'virus', $origName);
        }
        if ($av['state'] === 'unavailable' && (string)(env('FILE_SCAN_AV') ?: '1') === '1') {
            return self::blocked(\App\Core\__('resource.scan_unavailable'), 'av_down', $origName);
        }
        return ['ok' => true, 'error' => null];
    }

    private static function inspectArchive(string $path, string $ext): array
    {
        if (in_array($ext, ['zip', 'jar'], true)) {
            $za = new \ZipArchive();
            if ($za->open($path) !== true) return self::bad('cannot open archive');
            $n = $za->numFiles;
            if ($n > self::MAX_ENTRIES) { $za->close(); return self::bad('too many entries'); }
            $total = 0; $comp = max(1, (int)filesize($path));
            for ($i = 0; $i < $n; $i++) {
                $st = $za->statIndex($i);
                $name = (string)$st['name'];
                if (self::badName($name)) { $za->close(); return self::bad('path traversal: ' . $name); }
                $e = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (in_array($e, self::BAD_EXT, true)) { $za->close(); return self::bad('forbidden file type: ' . $name); }
                if ((int)($st['encryption_method'] ?? 0) !== 0) { $za->close(); return self::bad('encrypted entry: ' . $name); }
                $total += (int)$st['size'];
                if ($total > self::MAX_UNCOMPRESSED || $total / $comp > self::MAX_RATIO) { $za->close(); return self::bad('archive bomb suspected'); }
            }
            $za->close();
        } elseif (in_array($ext, ['tar', 'gz'], true)) {
            try {
                $ph = new \PharData($path);
                $cnt = 0; $total = 0; $comp = max(1, (int)filesize($path));
                foreach (new \RecursiveIteratorIterator($ph) as $f) {
                    $name = $f->getPathname();
                    if (self::badName($name)) return self::bad('path traversal: ' . $name);
                    $e = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (in_array($e, self::BAD_EXT, true)) return self::bad('forbidden file type: ' . $name);
                    $total += (int)$f->getSize(); $cnt++;
                    if ($cnt > self::MAX_ENTRIES || $total > self::MAX_UNCOMPRESSED || $total / $comp > self::MAX_RATIO) return self::bad('archive bomb suspected');
                }
            } catch (\Throwable $e) {
                // 单流 gz 或损坏包：结构检查跳过，交由 ClamAV 兜底
            }
        }
        return ['ok' => true, 'error' => null];
    }

    private static function badName(string $n): bool
    {
        return str_contains($n, '..') || str_starts_with($n, '/') || str_starts_with($n, '\\') || preg_match('/^[a-zA-Z]:/', $n) === 1;
    }

    private static function bad(string $reason): array
    {
        return ['ok' => false, 'error' => \App\Core\__('resource.scan_bad_archive', ['reason' => $reason])];
    }

    /** clamd INSTREAM：以 www-data 身份读文件流式送扫，避免文件权限/ fd 传递问题 */
    private static function clamdScan(string $path): array
    {
        $sock = (string)(env('CLAMD_SOCKET') ?: '/var/run/clamav/clamd.ctl');
        $fp = @stream_socket_client('unix://' . $sock, $en, $es, 5);
        if (!$fp) return ['state' => 'unavailable', 'virus' => null];
        stream_set_timeout($fp, 180);
        fwrite($fp, "zINSTREAM\0");
        $fh = @fopen($path, 'rb');
        if (!$fh) { fclose($fp); return ['state' => 'unavailable', 'virus' => null]; }
        while (!feof($fh)) {
            $chunk = fread($fh, 8192);
            if ($chunk === false || $chunk === '') break;
            fwrite($fp, pack('N', strlen($chunk)) . $chunk);
        }
        fclose($fh);
        fwrite($fp, pack('N', 0));
        $resp = '';
        while (($c = fgetc($fp)) !== false && $c !== "\0") $resp .= $c;
        fclose($fp);
        if (str_contains($resp, 'OK')) return ['state' => 'clean', 'virus' => null];
        if (preg_match('/stream: (.+) FOUND/', $resp, $m)) return ['state' => 'infected', 'virus' => $m[1]];
        return ['state' => 'unavailable', 'virus' => null];
    }

    private static function blocked(string $msg, string $kind, string $origName): array
    {
        try {
            $uid = Auth::id();
            DB::insert(
                "INSERT INTO audit_logs (admin_id, action, target_type, target_id, detail, created_at) VALUES (1, 'upload_blocked', 'upload', 0, ?, NOW())",
                [json_encode(['kind' => $kind, 'file' => $origName, 'uid' => $uid, 'by' => 'system'], JSON_UNESCAPED_UNICODE)]
            );
            if ($uid) {
                DB::insert(
                    "INSERT INTO notifications (user_id, type, data, created_at) VALUES (?, 'upload_blocked', ?, NOW())",
                    [$uid, json_encode(['message' => $msg, 'resource_title' => $origName], JSON_UNESCAPED_UNICODE)]
                );
            }
        } catch (\Throwable $e) {
            error_log('[upload-security] audit/notify failed: ' . $e->getMessage());
        }
        return ['ok' => false, 'error' => $msg];
    }
}