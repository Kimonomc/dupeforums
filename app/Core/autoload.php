<?php
/**
 * 自建 PSR-4 自动加载器
 * 命名空间 App\ 映射到 app/ 目录，无需 Composer。
 */
spl_autoload_register(function (string $class): void {
    // App\ 命名空间 → app/ 目录
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));        // e.g. Core\App
        $file = __DIR__ . '/../' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }
    // Overtrue\Pinyin 命名空间 → lib/Pinyin/src/ 目录
    $pinyinPrefix = 'Overtrue\\Pinyin\\';
    if (str_starts_with($class, $pinyinPrefix)) {
        $relative = substr($class, strlen($pinyinPrefix));   // e.g. Pinyin 或 Converters\SmartConverter
        $file = __DIR__ . '/../../lib/Pinyin/src/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }
    // PHPMailer\PHPMailer 命名空间 → lib/PHPMailer/ 目录（发信：QQ SMTP）
    $mailPrefix = 'PHPMailer\\PHPMailer\\';
    if (str_starts_with($class, $mailPrefix)) {
        $relative = substr($class, strlen($mailPrefix));     // e.g. PHPMailer / SMTP / Exception
        $file = __DIR__ . '/../../lib/PHPMailer/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

/**
 * 全局环境变量读取（兼容宝塔禁用 putenv 的情况）。
 * 优先读 $_ENV（由 App::loadEnv 填充），其次 getenv()。
 */
function env(string $key, $default = null)
{
    if (isset($_ENV[$key])) return $_ENV[$key];
    $val = \getenv($key);
    return $val === false ? $default : $val;
}

