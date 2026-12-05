<?php
namespace App\Core;

class Flash
{
    public static function set(string $key, $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public static function get(string $key, $default = null)
    {
        $val = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function all(): array
    {
        $all = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $all;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION['_flash'][$key]);
    }

    public static function success(string $msg): void { self::set('success', $msg); }
    public static function error(string $msg): void { self::set('error', $msg); }
    public static function info(string $msg): void { self::set('info', $msg); }
}
