<?php
declare(strict_types=1);
/**
 * QQ 群资源更新自动轮询播报
 * - 扫描 resource_versions 中 ReportToQQgroup=0 且资源已审核通过的版本
 * - 逐条发送到本机 QQ 机器人 /notify，成功后把该版本 ReportToQQgroup 置 1
 * - 新资源首版、后续版本更新都会进入队列；待审核资源审核通过后才会播报
 * 用法：php bin/qq-broadcast-poll.php [--dry-run]
 */
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

$root = dirname(__DIR__);
require $root . '/app/Core/autoload.php';
App\Core\App::bootstrap($root)->init();

use App\Core\DB;

$dryRun = in_array('--dry-run', $argv, true);
$endpoint = (string)(getenv('QQ_NOTIFY_URL') ?: 'http://127.0.0.1:9876/notify');
$logFile = $root . '/storage/logs/qq-broadcast.log';
$lockFile = $root . '/storage/cache/qq-broadcast.lock';

function bcast_log(string $msg): void
{
    global $logFile;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    echo $line;
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

$lock = @fopen($lockFile, 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    bcast_log('已有播报进程在运行，跳过本轮');
    exit(0);
}

try {
    $rows = DB::query(
        "SELECT v.id, v.resource_id, v.version, v.created_at, r.title, r.slug
         FROM resource_versions v
         JOIN resources r ON r.id = v.resource_id
         WHERE v.`ReportToQQgroup` = 0
           AND r.status = 'approved'
           AND r.deleted_at IS NULL
         ORDER BY v.id ASC
         LIMIT 50"
    );
} catch (\Throwable $e) {
    bcast_log('查询待播报版本失败: ' . $e->getMessage());
    exit(1);
}

$total = count($rows);
bcast_log('待播报 ' . $total . ' 条' . ($dryRun ? '（dry-run，不发送）' : ''));
if ($total === 0) {
    exit(0);
}

$baseUrl = rtrim((string)env('APP_URL'), '/');
if ($baseUrl === '') $baseUrl = 'https://dupeforums.net';

$sent = 0;
foreach ($rows as $v) {
    $vid = (int)$v['id'];
    $rid = (int)$v['resource_id'];
    $ver = ltrim((string)$v['version'], 'vV');
    $title = (string)$v['title'];
    $link = $baseUrl . '/resources/' . $v['slug'] . '.' . $rid;
    $text = "【资源更新】{$title} 已更新到 v{$ver}\n链接: {$link}";

    if ($dryRun) {
        bcast_log("DRY id={$vid} resource={$rid} v{$ver} {$title}");
        continue;
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['text' => $text], JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 15,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    $json = is_string($body) ? json_decode($body, true) : null;
    if ($code === 200 && is_array($json) && ($json['ok'] ?? false) === true) {
        DB::execute(
            "UPDATE resource_versions SET `ReportToQQgroup` = 1 WHERE id = ? AND `ReportToQQgroup` = 0",
            [$vid]
        );
        $sent++;
        bcast_log("发送成功 id={$vid} resource={$rid} v{$ver} {$title}");
    } else {
        bcast_log("发送失败 id={$vid} resource={$rid} v{$ver} http={$code} curl={$err} body=" . substr((string)$body, 0, 200));
        // 机器人暂时不可用时保留未播报状态，等下一轮重试；本轮不再继续，避免连续失败刷日志
        break;
    }

    usleep(2000000); // 2 秒间隔，避免 QQ 群消息频率限制
}

bcast_log('本轮完成，成功 ' . $sent . ' 条');
