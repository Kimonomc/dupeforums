<?php
namespace App\Services;

use App\Core\DB;
use App\Core\Flash;

/**
 * 文件上传服务：校验 + 重命名 + 分目录存储。
 */
class UploadService
{
    private static array $archiveExt = ['zip','rar','7z','gz','tar','jar'];
    // 移除 svg：SVG 可内嵌 JS 导致 XSS，如需支持须先 sanitize
    private static array $imageExt = ['png','jpg','jpeg','gif','webp'];

    /**
     * 上传文件
     * @param array $file $_FILES 项
     * @param string $type 'archive' | 'image'
     * @param string $subDir uploads 下的子目录（如 resources/avatars/covers）
     * @return array ['ok'=>bool,'path'=>string|null,'orig_name'=>string|null,'error'=>string|null]
     */
    public static function upload(array $file, string $type, string $subDir): array
    {
        if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            // POST 体积超过 post_max_size 时 PHP 会清空 $_POST/$_FILES，这里给出明确提示而不是「未选择文件」
            $tooLarge = self::postExceeded();
            return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => $tooLarge ?: \App\Core\__('be.0190')];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => self::uploadErrorText((int)$file['error'])];
        }

        $maxSize = (int)(env('MAX_UPLOAD_SIZE') ?: 209715200);
        if ($file['size'] > $maxSize) {
            return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => \App\Core\__('be.0170')];
        }

        $allowed = $type === 'image' ? self::$imageExt : self::$archiveExt;
        $origName = self::normalizeOriginalFilename((string)$file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => \App\Core\__('be.0041') . $ext];
        }

        // MIME 二次校验（finfo 不可用时回退到扩展名映射）
        $mime = self::detectMime($file['tmp_name'], $ext);
        $allowedMimes = $type === 'image'
            ? ['image/png','image/jpeg','image/gif','image/webp']
            : ['application/zip','application/x-rar-compressed','application/x-7z-compressed','application/gzip','application/x-tar','application/x-gzip','application/java-archive','application/x-java-archive'];
        if (!in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => \App\Core\__('be.0165') . $mime];
        }

        // 图片文件魔数校验：用 getimagesize 验证真实图片，防止伪装
        if ($type === 'image') {
            $imgInfo = @getimagesize($file['tmp_name']);
            if ($imgInfo === false) {
                return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => \App\Core\__('be.0167')];
            }
            // 二次核对 MIME 与 getimagesize 结果
            $realMime = $imgInfo['mime'] ?? '';
            if (!in_array($realMime, $allowedMimes, true)) {
                return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => \App\Core\__('be.0106')];
            }
        }

        // 安全扫描：压缩包结构检查 + ClamAV 病毒扫描（命中即拒绝）
        $scan = UploadSecurityService::scan($file['tmp_name'], $origName, $type);
        if (!$scan['ok']) {
            return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => $scan['error']];
        }

        // 年月分目录 + 随机名
        $ym = date('Y/m');
        $relDir = 'uploads/' . trim($subDir, '/') . '/' . $ym;
        $absDir = __DIR__ . '/../../public/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }
        // 自动写入 .htaccess 禁止脚本执行（防御纵深：即使父目录规则失效也生效）
        self::ensureHtaccess($absDir);
        $newName = bin2hex(random_bytes(12)) . '.' . $ext;
        $absPath = $absDir . '/' . $newName;
        $relPath = $relDir . '/' . $newName;

        // HTTP 上传用 move_uploaded_file；内部调用（如远程图片下载）用 rename
        $moved = is_uploaded_file($file['tmp_name'])
            ? move_uploaded_file($file['tmp_name'], $absPath)
            : @rename($file['tmp_name'], $absPath);
        if (!$moved) {
            return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => \App\Core\__('be.0168')];
        }

        // 图片二次重绘：通过GD重新编码，剥离EXIF、注释字段及可能隐藏的恶意payload
        if ($type === 'image') {
            $sanitized = self::reencodeImage($absPath, $ext, $realMime);
            if (!$sanitized) {
                @unlink($absPath);
                return ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => \App\Core\__('be.0107')];
            }
        }

        return ['ok' => true, 'path' => $relPath, 'orig_name' => $origName, 'error' => null];
    }

    /**
     * 使用GD对图片进行二次重编码，剥离所有元数据和可能嵌入的恶意内容。
     * GIF保留动图能力；WebP需要GD WebP支持。
     * @return bool 成功返回true
     */
    private static function reencodeImage(string $absPath, string $ext, string $mime): bool
    {
        if (!extension_loaded('gd')) return true; // GD不可用则跳过（服务器已确认存在GD，此处为兜底）

        // 根据MIME创建图像
        switch ($mime) {
            case 'image/jpeg':
                $src = @imagecreatefromjpeg($absPath);
                break;
            case 'image/png':
                $src = @imagecreatefrompng($absPath);
                break;
            case 'image/gif':
                $src = @imagecreatefromgif($absPath);
                break;
            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    $src = @imagecreatefromwebp($absPath);
                } else {
                    return true; // 无WebP支持则保留原文件
                }
                break;
            default:
                return false;
        }
        if (!$src) return false;

        $w = imagesx($src);
        $h = imagesy($src);
        // 创建真彩色画布
        $dst = imagecreatetruecolor($w, $h);
        if ($dst === false) {
            imagedestroy($src);
            return false;
        }

        // 处理透明背景
        if ($mime === 'image/png' || $mime === 'image/gif' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $w, $h, $transparent);
        } else {
            // JPEG 白色背景填充
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $w, $h, $white);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $w, $h);

        // 按原格式重新保存覆盖原文件
        $ok = false;
        switch ($mime) {
            case 'image/jpeg':
                $ok = @imagejpeg($dst, $absPath, 88);
                break;
            case 'image/png':
                $ok = @imagepng($dst, $absPath, 7);
                break;
            case 'image/gif':
                $ok = @imagegif($dst, $absPath);
                break;
            case 'image/webp':
                if (function_exists('imagewebp')) {
                    $ok = @imagewebp($dst, $absPath, 88);
                } else {
                    $ok = true;
                }
                break;
        }

        imagedestroy($src);
        imagedestroy($dst);
        return $ok;
    }

    /**
     * $_FILES 错误码 → 用户能看懂的提示。
     * 常见：1（UPLOAD_ERR_INI_SIZE）说明超过了 php.ini 的 upload_max_filesize。
     */
    private static function uploadErrorText(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE
                => \App\Core\__('be.0171') . ini_get('upload_max_filesize') . \App\Core\__('be.0292'),
            UPLOAD_ERR_PARTIAL    => \App\Core\__('be.0169'),
            UPLOAD_ERR_NO_TMP_DIR => \App\Core\__('be.0182'),
            UPLOAD_ERR_CANT_WRITE => \App\Core\__('be.0180'),
            UPLOAD_ERR_EXTENSION  => \App\Core\__('be.0036'),
            default               => \App\Core\__('be.0035') . $code . '）',
        };
    }

    /**
     * 判断本次请求是否整体超过了 post_max_size（此时 PHP 会清空 $_POST 与 $_FILES）。
     * @return string 超限提示；未超限返回空串
     */
    private static function postExceeded(): string
    {
        $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postMax = self::iniBytes((string)ini_get('post_max_size'));
        if ($len > 0 && $postMax > 0 && $len > $postMax) {
            return \App\Core\__('be.0153') . ini_get('post_max_size') . \App\Core\__('be.0293');
        }
        return '';
    }

    /** 把 php.ini 的 2M / 200M / 1G 之类写法换算成字节 */
    private static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') return 0;
        $num = (int)$value;
        return match (strtolower(substr($value, -1))) {
            'g' => $num * 1073741824,
            'm' => $num * 1048576,
            'k' => $num * 1024,
            default => $num,
        };
    }

    /**
     * SSRF 目标校验：把主机名解析成 IP 后逐条判定。
     * - 链路本地段（169.254.0.0/16、fe80::/10）与云元数据地址：**任何情况下都拒绝**；
     * - 私网（10/8、172.16/12、192.168/16、fd00::/8）与回环（127/8、::1）：默认拒绝，
     *   仅当 $allowPrivate=true 时放开；
     * - 其余保留段（0.0.0.0/8、240.0.0.0/4 等）始终拒绝。
     *
     * @return string|null 拒绝原因；校验通过返回 null
     */
    private static function ssrfReject(string $host, bool $allowPrivate): ?string
    {
        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            foreach ((array)@dns_get_record($host, DNS_A) as $rec) {
                if (!empty($rec['ip'])) $ips[] = $rec['ip'];
            }
            $one = @gethostbyname($host);
            if ($one && $one !== $host) $ips[] = $one;
        }
        $ips = array_unique($ips);
        if (!$ips) return \App\Core\__('be.0174');

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) return \App\Core\__('be.0285');

            $isV6        = str_contains($ip, ':');
            $isLoopback  = $isV6 ? ($ip === '::1') : str_starts_with($ip, '127.');
            $isLinkLocal = $isV6 ? (stripos($ip, 'fe80:') === 0) : str_starts_with($ip, '169.254.');
            $isMetadata  = ($ip === '169.254.169.254');
            $isPrivate   = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false;
            $isReserved  = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE) === false;

            if ($isMetadata || $isLinkLocal) {
                return \App\Core\__('be.0239');
            }
            if (!$allowPrivate && ($isLoopback || $isPrivate)) {
                return \App\Core\__('be.0238');
            }
            if ($isReserved && !$isLoopback) {
                return \App\Core\__('be.0237');
            }
        }
        return null;
    }

    /**
     * 检测文件 MIME 类型：优先 finfo，不可用时回退到扩展名映射
     */
    private static function detectMime(string $tmpPath, string $ext): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if ($mime !== false) {
                    return $mime;
                }
            }
        }
        // 回退：扩展名映射
        $map = [
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif', 'webp' => 'image/webp',
            'zip' => 'application/zip', 'rar' => 'application/x-rar-compressed',
            '7z' => 'application/x-7z-compressed', 'gz' => 'application/gzip',
            'tar' => 'application/x-tar',
            // jar 本质是 zip，finfo 通常识别为 application/java-archive
            'jar' => 'application/java-archive',
        ];
        return $map[$ext] ?? 'application/octet-stream';
    }

    /**
     * 在目标目录写入 .htaccess 禁止脚本执行（幂等：已存在则跳过）
     */
    private static function ensureHtaccess(string $dir): void
    {
        $ht = rtrim($dir, '/') . '/.htaccess';
        if (is_file($ht)) return;
        $content = "# Auto-generated by UploadService - DO NOT REMOVE\n"
                 . "<FilesMatch \"\\.(php|php3|php4|php5|php7|phtml|pht|phar|phps|pl|py|jsp|asp|sh|cgi)$\">\n"
                 . "    Require all denied\n"
                 . "</FilesMatch>\n"
                 . "php_flag engine off\n"
                 . "Options -ExecCGI\n";
        @file_put_contents($ht, $content);
    }

    /**
     * 论坛帖子附件上传：限制 2MB，允许图片 / 压缩包 / 文档 / 表格 等常见类型。
     * @param array $file $_FILES 项
     * @return array ['ok'=>bool,'path'=>string|null,'filename'=>string|null,'size'=>int,'mime'=>string,'error'=>string|null]
     */
    /** 允许的图片 MIME → 扩展名（远程下载时按 Content-Type 定扩展名） */
    private static $mimeExt = [
        'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp',
    ];

    /**
     * 从远程图片链接下载并保存到本站（「图标」支持粘贴图片链接）。
     * 安全约束：仅 http/https；域名解析出的 IP 不得为内网/回环/保留地址（防 SSRF）；
     * 不跟随 3xx 跳转；限制 2MB；落盘前仍走 upload() 的扩展名/MIME/getimagesize 校验与 GD 重绘。
     */
    public static function downloadImage(string $url, string $subDir = 'covers', int $maxBytes = 2097152, bool $allowPrivate = false): array
    {
        $fail = fn($msg) => ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => $msg];
        $url = trim($url);
        if ($url === '') return $fail(\App\Core\__('be.0109'));
        if (!preg_match('#^https?://#i', $url)) return $fail(\App\Core\__('be.0097'));
        if (!filter_var($url, FILTER_VALIDATE_URL)) return $fail(\App\Core\__('be.0110'));

        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        if ($host === '') return $fail(\App\Core\__('be.0111'));

        // SSRF 防护：解析目标 IP 并校验（元数据/链路本地段永久拒绝）
        $ssrf = self::ssrfReject($host, $allowPrivate);
        if ($ssrf !== null) return $fail($ssrf);

        $tmp = tempnam(sys_get_temp_dir(), 'dfimg');
        if ($tmp === false) return $fail(\App\Core\__('be.0179'));
        $fh = fopen($tmp, 'wb');
        $written = 0;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION  => false,
            CURLOPT_CONNECTTIMEOUT  => 10,
            CURLOPT_TIMEOUT         => 20,
            CURLOPT_USERAGENT       => 'DupeForums/1.0 (+https://dupeforums.net)',
            CURLOPT_WRITEFUNCTION   => function ($ch, $chunk) use ($fh, &$written, $maxBytes) {
                $written += strlen($chunk);
                if ($written > $maxBytes) return 0;   // 超过上限即中断
                fwrite($fh, $chunk);
                return strlen($chunk);
            },
        ]);
        $ok    = curl_exec($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ctype = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        fclose($fh);

        if ($written > $maxBytes) { @unlink($tmp); return $fail(\App\Core\__('be.0108')); }
        if ($code >= 300 && $code < 400) { @unlink($tmp); return $fail(\App\Core\__('be.0284')); }
        if (!$ok || $code !== 200) { @unlink($tmp); return $fail(\App\Core\__('be.0040') . $code . '）'); }
        if ($written <= 0) { @unlink($tmp); return $fail(\App\Core\__('be.0037')); }

        $mime = strtolower(trim(explode(';', $ctype)[0]));
        $ext  = self::$mimeExt[$mime] ?? '';
        if ($ext === '') {
            $uExt = strtolower(pathinfo((string)parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            if ($uExt !== '' && in_array($uExt, self::$imageExt, true)) $ext = $uExt;
        }
        if ($ext === '') { @unlink($tmp); return $fail(\App\Core\__('be.0236') . ($mime ?: \App\Core\__('be.0186')) . '）'); }

        $fake = [
            'name'     => 'icon.' . $ext,
            'type'     => $mime,
            'tmp_name' => $tmp,
            'error'    => UPLOAD_ERR_OK,
            'size'     => (int)filesize($tmp),
        ];
        $res = self::upload($fake, 'image', $subDir);
        @unlink($tmp);
        return $res;
    }

    public static function uploadPostAttachment(array $file): array
    {
        $maxSize = 2 * 1024 * 1024; // 2MB
        if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $tooLarge = self::postExceeded();
            return ['ok' => false, 'path' => null, 'filename' => null, 'size' => 0, 'mime' => '', 'error' => $tooLarge ?: \App\Core\__('be.0190')];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'filename' => null, 'size' => 0, 'mime' => '', 'error' => self::uploadErrorText((int)$file['error'])];
        }
        if ($file['size'] > $maxSize) {
            return ['ok' => false, 'path' => null, 'filename' => null, 'size' => 0, 'mime' => '', 'error' => \App\Core\__('be.0286')];
        }

        $origName = $file['name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // 允许的扩展名白名单：图片 + 压缩包 + 文档 + 表格 + 文本 + 音视频
        $allowedExt = [
            // 图片
            'png','jpg','jpeg','gif','webp',
            // 压缩包
            'zip','rar','7z','gz','tar',
            // 文档
            'pdf','txt','md','doc','docx','rtf',
            // 表格 / 演示
            'xls','xlsx','ppt','pptx','csv',
            // 音视频
            'mp3','mp4','wav','webm','ogg','mov',
        ];
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'path' => null, 'filename' => null, 'size' => 0, 'mime' => '', 'error' => \App\Core\__('be.0041') . $ext];
        }

        $mime = self::detectMime($file['tmp_name'], $ext);

        // 图片走现有 image 上传流程（含二次重绘净化）
        if (in_array($ext, ['png','jpg','jpeg','gif','webp'], true)) {
            $res = self::upload($file, 'image', 'attachments');
            if (!$res['ok']) {
                return ['ok' => false, 'path' => null, 'filename' => $origName, 'size' => $file['size'], 'mime' => $mime, 'error' => $res['error']];
            }
            return ['ok' => true, 'path' => $res['path'], 'filename' => $origName, 'size' => $file['size'], 'mime' => $mime, 'error' => null];
        }

        // 非图片附件直接保存
        $ym = date('Y/m');
        $relDir = 'uploads/attachments/' . $ym;
        $absDir = __DIR__ . '/../../public/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }
        self::ensureHtaccess($absDir);

        $newName = bin2hex(random_bytes(12)) . '.' . $ext;
        $absPath = $absDir . '/' . $newName;
        $relPath = $relDir . '/' . $newName;

        if (!move_uploaded_file($file['tmp_name'], $absPath)) {
            return ['ok' => false, 'path' => null, 'filename' => null, 'size' => 0, 'mime' => '', 'error' => \App\Core\__('be.0168')];
        }

        return ['ok' => true, 'path' => $relPath, 'filename' => $origName, 'size' => $file['size'], 'mime' => $mime, 'error' => null];
    }

    /** 压缩包 Content-Type → 扩展名（远程下载资源包时用于兜底推导扩展名） */
    private static $archiveMimeExt = [
        'application/zip' => 'zip', 'application/x-zip-compressed' => 'zip',
        'application/x-rar-compressed' => 'rar', 'application/vnd.rar' => 'rar',
        'application/x-7z-compressed' => '7z',
        'application/gzip' => 'gz', 'application/x-gzip' => 'gz',
        'application/x-tar' => 'tar',
        'application/java-archive' => 'jar', 'application/x-java-archive' => 'jar',
    ];

    /**
     * 从远程链接下载资源包并保存到本站（对外 API 上传用：payload 里的 file.download_url）。
     *
     * 与 downloadImage 的区别：默认**同样拒绝**内网/回环地址；
     * 仅当显式传入 $allowPrivate=true（由 .env 的 API_ALLOW_PRIVATE_DOWNLOAD 控制，
     * 供「抓取程序与本站同机、文件走 127.0.0.1」的场景）才放开私网与回环，
     * 且链路本地段与云元数据地址（169.254.0.0/16）在任何情况下都拒绝。
     * 该接口需要令牌鉴权；落盘仍走 upload() 的扩展名白名单 + finfo MIME 二次校验 + 大小上限。
     *
     * @param string $url        远程文件直链
     * @param string $subDir     uploads 下的子目录（默认 resources）
     * @param int|null $maxBytes 大小上限；null 时取 .env 的 MAX_UPLOAD_SIZE
     * @param string $hintName   原始文件名（payload 的 file.name），用于推导扩展名与落库 original_filename
     * @param bool   $allowPrivate 是否允许私网/回环目标（元数据段始终拒绝）
     * @return array ['ok'=>bool,'path'=>string|null,'orig_name'=>string|null,'error'=>string|null]
     */
    public static function downloadArchive(
        string $url,
        string $subDir = 'resources',
        ?int $maxBytes = null,
        string $hintName = '',
        bool $allowPrivate = false
    ): array {
        $fail = fn($msg) => ['ok' => false, 'path' => null, 'orig_name' => null, 'error' => $msg];

        $url = trim($url);
        if ($url === '') return $fail(\App\Core\__('be.0166'));
        if (!preg_match('#^https?://#i', $url)) return $fail(\App\Core\__('be.0096'));
        if (!filter_var($url, FILTER_VALIDATE_URL)) return $fail(\App\Core\__('be.0038'));

        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        if ($host === '') return $fail(\App\Core\__('be.0039'));

        $ssrf = self::ssrfReject($host, $allowPrivate);
        if ($ssrf !== null) return $fail($ssrf);

        $maxBytes = $maxBytes ?? (int)(env('MAX_UPLOAD_SIZE') ?: 209715200);

        $tmp = tempnam(sys_get_temp_dir(), 'dffile');
        if ($tmp === false) return $fail(\App\Core\__('be.0179'));

        $fh      = fopen($tmp, 'wb');
        $written = 0;
        $ch      = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 300,
            CURLOPT_USERAGENT      => 'DupeForums/1.0 (+https://dupeforums.net)',
            CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use ($fh, &$written, $maxBytes) {
                $written += strlen($chunk);
                if ($written > $maxBytes) return 0;   // 超过上限即中断
                fwrite($fh, $chunk);
                return strlen($chunk);
            },
        ]);
        $ok    = curl_exec($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ctype = strtolower(trim(explode(';', (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE))[0]));
        curl_close($ch);
        fclose($fh);

        if ($written > $maxBytes) { @unlink($tmp); return $fail(\App\Core\__('be.0170')); }
        if (!$ok || $code !== 200) { @unlink($tmp); return $fail(\App\Core\__('be.0040') . $code . '）'); }
        if ($written <= 0) { @unlink($tmp); return $fail(\App\Core\__('be.0037')); }

        // 推导扩展名：原始文件名 → URL 路径 → Content-Type
        $name = $hintName !== '' ? $hintName : basename((string)parse_url($url, PHP_URL_PATH));
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, self::$archiveExt, true)) {
            $uExt = strtolower(pathinfo((string)parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            $ext  = in_array($uExt, self::$archiveExt, true) ? $uExt : (self::$archiveMimeExt[$ctype] ?? '');
        }
        if ($ext === '') { @unlink($tmp); return $fail(\App\Core\__('be.0175')); }

        $fake = [
            'name'     => $name !== '' ? $name : ('resource.' . $ext),
            'type'     => $ctype,
            'tmp_name' => $tmp,
            'error'    => UPLOAD_ERR_OK,
            'size'     => (int)filesize($tmp),
        ];
        $res = self::upload($fake, 'archive', $subDir);
        @unlink($tmp);
        return $res;
    }

    /**
     * 归一化上传/导入时拿到的原始文件名。
     * 某些 Windows 下载器会把完整路径塞进 file.name：
     * C:UsersAdministratorDesktoppullpluginfiles\nullforums.net获取过8334CustomCrops-3.6.58.jar
     * 这里去掉路径、盘符和“来源站获取过ID”前缀，只保留真实文件名。
     */
    public static function normalizeOriginalFilename(string $name): string
    {
        $name = str_replace(["\0", "\r", "\n"], '', $name);
        $name = str_replace('\\', '/', $name);
        // 典型前缀：nullforums.net获取过8334CustomCrops-3.6.58.jar
        if (preg_match('/获取过\s*\d+\s*/u', $name, $m, PREG_OFFSET_CAPTURE)) {
            $name = substr($name, $m[0][1] + strlen($m[0][0]));
        }
        $name = basename($name);
        $name = preg_replace('/^[A-Za-z]:/', '', $name) ?? $name;
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? $name;
        $name = trim($name);
        return $name;
    }
}
