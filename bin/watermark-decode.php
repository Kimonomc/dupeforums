<?php
/**
 * 下载水印解密工具
 * 用法：
 *   php bin/watermark-decode.php <token>          解密单个 token
 *   php bin/watermark-decode.php <file.jar|zip>   扫描压缩包内所有水印并解密
 *
 * token 由下载服务写入：文本注释行 “# <TOKEN>” 与水印文件中的 “Token: <TOKEN>”
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$root = dirname(__DIR__);
require $root . '/app/Core/autoload.php';
App\Core\App::bootstrap($root)->init();

use App\Services\DownloadService;

$args = array_slice($argv, 1);
if (!$args) {
    fwrite(STDERR, "用法: php bin/watermark-decode.php <token|压缩包路径>\n");
    exit(1);
}

function show_token(string $token): void
{
    $info = DownloadService::decodeWatermarkToken($token);
    if (!$info) {
        echo $token . "  => 无效（MAC 校验失败或格式错误）\n";
        return;
    }
    printf(
        "%s  => 用户: %s (ID %d) / 下载时间: %s / 随机位: %d\n",
        $info['token'],
        $info['username'] ?? '-',
        $info['user_id'],
        date('Y-m-d H:i:s', $info['time']),
        $info['rand']
    );
}

$arg = $args[0];
if (is_file($arg) && class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($arg) !== true) {
        fwrite(STDERR, "无法打开压缩包: $arg\n");
        exit(1);
    }
    $textExts = ['yml','yaml','txt','properties','cfg','conf','ini','toml','lang','json','md'];
    $found = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if ($name === false || substr($name, -1) === '/') continue;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $stat = $zip->statIndex($i);
        $size = (int)($stat['size'] ?? 0);
        if ($size <= 0 || $size > 1048576) continue;
        $data = $zip->getFromIndex($i);
        if ($data === false) continue;
        // 只扫描文本类文件，或很小的纯文本（水印文件）
        if (!in_array($ext, $textExts, true)) {
            if ($size > 4096 || strpos($data, "\0") !== false) continue;
        }
        if (preg_match_all('/[A-Z2-7]{26}/', $data, $m)) {
            foreach ($m[0] as $t) {
                if (DownloadService::decodeWatermarkToken($t) !== null) $found[$t] = true;
            }
        }
    }
    $zip->close();
    if (!$found) {
        echo "未发现水印\n";
        exit(0);
    }
    foreach (array_keys($found) as $t) show_token($t);
    exit(0);
}

show_token($arg);
