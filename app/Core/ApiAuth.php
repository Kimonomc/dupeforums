<?php
namespace App\Core;

/**
 * API 令牌鉴权（个人访问令牌 / Personal Access Token）。
 *
 * 设计要点：
 * - 令牌由用户在「个人设置 → API 令牌」自助生成，可限定权限范围与有效期，可随时撤销；
 * - 明文（64 位十六进制）只在生成响应里返回一次，数据库仅存 sha256 摘要；
 * - 权限范围 scope：read（读取）/ upload（上传资源）/ delete（删除自己的资源）/ all（全部）；
 * - 校验时同时检查令牌未撤销、未过期，且用户未被软删、status=active。
 */
class ApiAuth
{
    public const TTL_DAYS_DEFAULT = 30;
    public const TTL_DAYS_MAX     = 365;
    /** 每个用户同时有效的令牌上限 */
    public const MAX_TOKENS       = 10;

    /** 可选权限范围（all 为超级权限，与其他互斥） */
    public const SCOPES = ['read', 'upload', 'delete', 'all'];

    /** 当前请求已认证的用户行 */
    private static ?array $user = null;
    /** 当前请求所用令牌的 sha256 摘要（登出时撤销用） */
    private static ?string $tokenHash = null;
    /** 当前请求所用令牌的权限范围 */
    private static array $scopes = [];

    public static function ttlSeconds(int $days = self::TTL_DAYS_DEFAULT): int
    {
        $days = max(1, min(self::TTL_DAYS_MAX, $days));
        return $days * 86400;
    }

    /** 规范化权限范围：过滤非法值；含 all 时只保留 all；为空时降级为 read */
    public static function normalizeScopes($raw): array
    {
        $list = is_array($raw) ? $raw : explode(',', (string)$raw);
        $list = array_map(fn($s) => strtolower(trim((string)$s)), $list);
        $list = array_values(array_unique(array_intersect($list, self::SCOPES)));
        if (in_array('all', $list, true)) return ['all'];
        return $list ?: ['read'];
    }

    /**
     * 签发令牌。
     * @return array{token:string, scopes:array, expires_at:string}
     */
    public static function issue(int $userId, ?string $name, array $scopes, ?int $ttlDays = null): array
    {
        $scopes = self::normalizeScopes($scopes);
        $days   = $ttlDays === null ? self::TTL_DAYS_DEFAULT : $ttlDays;
        $expiresAt = date('Y-m-d H:i:s', time() + self::ttlSeconds($days));
        $token  = bin2hex(random_bytes(32));
        $hash   = hash('sha256', $token);
        $name   = $name !== null ? mb_substr(trim($name), 0, 64) : '';

        DB::execute(
            "INSERT INTO api_tokens (user_id, token_hash, scopes, name, expires_at) VALUES (?, ?, ?, ?, ?)",
            [$userId, $hash, implode(',', $scopes), $name !== '' ? $name : null, $expiresAt]
        );

        return ['token' => $token, 'scopes' => $scopes, 'expires_at' => $expiresAt];
    }

    /**
     * 从 Authorization: Bearer <token> 解析并校验令牌，成功返回用户行。
     */
    public static function authenticateFromRequest(): ?array
    {
        $token = self::bearerToken();
        if ($token === null) return null;

        $hash = hash('sha256', $token);
        $row  = DB::queryOne(
            "SELECT u.*, t.scopes AS _scopes FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ?
               AND t.revoked_at IS NULL
               AND t.expires_at > NOW()
               AND u.deleted_at IS NULL
               AND u.status = 'active'
             LIMIT 1",
            [$hash]
        );
        if (!$row) return null;

        self::$scopes    = self::normalizeScopes($row['_scopes'] ?? 'read');
        unset($row['_scopes']);
        DB::execute("UPDATE api_tokens SET last_used_at = NOW() WHERE token_hash = ?", [$hash]);
        self::$user      = $row;
        self::$tokenHash = $hash;
        return $row;
    }

    /** 当前令牌是否具备某权限（all 视为具备一切） */
    public static function hasScope(string $scope): bool
    {
        if (in_array('all', self::$scopes, true)) return true;
        return in_array($scope, self::$scopes, true);
    }

    public static function currentScopes(): array { return self::$scopes; }

    /** 读取请求头里的 Bearer 令牌（兼容反代改写后的 HTTP_AUTHORIZATION） */
    public static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (!is_string($header) || $header === '') {
            if (function_exists('apache_request_headers')) {
                foreach (apache_request_headers() as $k => $v) {
                    if (strcasecmp($k, 'Authorization') === 0) { $header = $v; break; }
                }
            }
        }
        if (!is_string($header) || $header === '') return null;
        if (!preg_match('/^Bearer\s+(\S+)$/i', trim($header), $m)) return null;
        return $m[1];
    }

    /** 撤销当前请求所用的令牌（登出） */
    public static function revokeCurrent(): void
    {
        if (self::$tokenHash !== null) {
            DB::execute("UPDATE api_tokens SET revoked_at = NOW() WHERE token_hash = ?", [self::$tokenHash]);
        }
    }

    // ==================================================================
    // 个人设置页的令牌管理
    // ==================================================================

    /** 某用户当前的令牌列表（未撤销，按创建时间倒序） */
    public static function listFor(int $userId): array
    {
        $rows = DB::query(
            "SELECT id, name, scopes, last_used_at, expires_at, created_at
             FROM api_tokens
             WHERE user_id = ? AND revoked_at IS NULL
             ORDER BY created_at DESC, id DESC
             LIMIT 50",
            [$userId]
        );
        $now = time();
        foreach ($rows as &$r) {
            $r['scope_list'] = self::normalizeScopes($r['scopes']);
            $r['is_expired'] = strtotime((string)$r['expires_at']) <= $now;
        }
        unset($r);
        return $rows;
    }

    /** 某用户可用（未撤销且未过期）的令牌数量 */
    public static function activeCount(int $userId): int
    {
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM api_tokens WHERE user_id = ? AND revoked_at IS NULL AND expires_at > NOW()",
            [$userId]
        );
    }

    /** 撤销指定令牌（只能撤销本人的），返回是否成功 */
    public static function revokeToken(int $id, int $userId): bool
    {
        return DB::execute(
            "UPDATE api_tokens SET revoked_at = NOW() WHERE id = ? AND user_id = ? AND revoked_at IS NULL",
            [$id, $userId]
        ) > 0;
    }

    public static function user(): ?array { return self::$user; }
}