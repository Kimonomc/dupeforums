<?php
namespace App\Core;

/**
 * 会话（Session）cookie 作用域管理。
 *
 * 背景：站点从旧服务器迁移后，浏览器里可能同时存在**同名但作用域不同**的 session cookie
 * （旧服务器写的主机专用 dupeforums.net，与新服务器写的域级 .dupeforums.net）。
 * 浏览器会把创建时间更早的那个（旧的）排在 Cookie 头前面，而 PHP 只取第一个同名值；
 * 登录时 session_regenerate_id() 生成的新 ID 只会写进域级 cookie，旧的主机级 cookie
 * 仍然指向已被销毁的会话 —— 于是下一个请求读不到登录态，页面又跳回登录页。
 *
 * 处理：每次响应都把当前 session id 同时写入「域级」与「当前主机级」两种作用域，
 * 两者始终一致，无论浏览器先发哪一个都能读到同一个会话。
 */
class Session
{
    /** 会话 cookie 名 */
    public const NAME = 'bbb_session';

    /** 由 SESSION_DOMAIN 指定的共享域（可为空：空则只用主机级 cookie） */
    public static function domain(): string
    {
        return trim((string)env('SESSION_DOMAIN'));
    }

    /** 会话 cookie 有效期（秒） */
    private const LIFETIME = 604800;   // 7 天

    /** session_set_cookie_params() 用的参数（键名：lifetime） */
    public static function cookieParams(bool $withDomain = true): array
    {
        $params = [
            'lifetime' => self::LIFETIME,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => self::isHttps(),
        ];
        if ($withDomain && self::domain() !== '') {
            $params['domain'] = self::domain();
        }
        return $params;
    }

    /** setcookie() 用的参数（键名：expires，不可传 lifetime，否则 PHP 8 抛 ValueError） */
    private static function cookieOptions(bool $withDomain = true): array
    {
        $options = [
            'expires' => time() + self::LIFETIME,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => self::isHttps(),
        ];
        if ($withDomain && self::domain() !== '') {
            $options['domain'] = self::domain();
        }
        return $options;
    }

    /**
     * 把当前 session id 同步写入「域级 + 主机级」两种作用域。
     * 在响应真正发出前调用（Response::send()），因此登录/登出后的 ID 轮换也会被覆盖到。
     */
    public static function syncScopes(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        if (headers_sent()) return;
        $id = session_id();
        if ($id === '') return;

        // 未配置共享域时，只要主机级 cookie 即可，无需同步
        if (self::domain() === '') return;

        // 域级：与 PHP 自身下发的 session cookie 保持一致（同一 ID，重复下发无副作用）
        setcookie(self::NAME, $id, self::cookieOptions(true));
        // 主机级：覆盖迁移遗留下来的旧作用域 cookie，避免它指向已失效的会话
        setcookie(self::NAME, $id, self::cookieOptions(false));
    }

    /** 检测当前请求是否通过 HTTPS（兼容反向代理） */
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') return true;
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') return true;
        if (!empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) === 'on') return true;
        return false;
    }
}