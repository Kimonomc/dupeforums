<?php
namespace App\Core;

class Csrf
{
    private const SESSION_KEY = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function verify(?string $token): bool
    {
        if (empty($token)) return false;
        $expected = $_SESSION[self::SESSION_KEY] ?? null;
        return $expected !== null && hash_equals($expected, $token);
    }

    /**
     * 重新生成 CSRF Token（登录/登出后调用，降低 Token 泄露后被长期利用的风险）。
     */
    public static function regenerate(): void
    {
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
    }
}
