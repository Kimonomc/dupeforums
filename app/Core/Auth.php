<?php
namespace App\Core;

class Auth
{
    private static ?array $user = null;
    /** @var array<string,bool>|null 权限缓存（按 user_id 缓存） */
    /** API 令牌认证的用户（无 session，由 ApiAuthMiddleware 注入） */
    private static ?array $apiUser = null;
    /** 本次请求是否已校验会话版本（每个请求最多查一次库） */
    private static bool $sessionChecked = false;

    /**
     * 注入 API 令牌认证的用户，使 Auth::check()/id()/user() 在无 session 的 API 请求中同样可用。
     * 传 null 表示清除。
     */
    public static function setApiUser(?array $user): void
    {
        self::$apiUser = $user;
        self::$user = null;
    }

    public static function check(): bool
    {
        if (self::$apiUser !== null) return true;
        if (!isset($_SESSION['user_id'])) return false;
        self::validateSession();
        return isset($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        if (self::$apiUser !== null) return (int)self::$apiUser['id'];
        self::validateSession();
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * 校验会话版本：密码修改 / 重置后 session_version 会 +1，
     * 旧会话在此处被判定失效并强制退出，实现「改密后所有设备下线」。
     * 每个请求最多查询一次数据库。
     */
    private static function validateSession(): void
    {
        if (self::$sessionChecked) return;
        self::$sessionChecked = true;
        if (self::$apiUser !== null || !isset($_SESSION['user_id'])) return;

        $sv = DB::scalar(
            "SELECT session_version FROM users WHERE id = ? AND deleted_at IS NULL",
            [(int)$_SESSION['user_id']]
        );
        if ($sv === null || $sv === false) {
            self::logout();
            return;
        }
        if (!isset($_SESSION['sv'])) {
            // 兼容上线前已存在的会话：首次访问采用当前版本，不强制下线
            $_SESSION['sv'] = (int)$sv;
            return;
        }
        if ((int)$_SESSION['sv'] !== (int)$sv) {
            self::logout();
        }
    }

    /** 修改密码后同步当前设备的会话版本，避免把自己也踢下线 */
    public static function syncSessionVersion(): void
    {
        if (self::$apiUser !== null || !isset($_SESSION['user_id'])) return;
        $_SESSION['sv'] = (int)DB::scalar(
            "SELECT session_version FROM users WHERE id = ?",
            [(int)$_SESSION['user_id']]
        );
        self::$sessionChecked = true;
        self::$user = null;
    }

    /** 获取当前用户（懒加载，含等级信息） */
    public static function user(): ?array
    {
        if (self::$apiUser !== null) return self::$apiUser;
        if (!self::check()) return null;
        if (self::$user === null) {
            $sql = "SELECT u.*, l.name AS level_name, l.color AS level_color,
                           COALESCE(w.balance, 0) AS balance
                    FROM users u
                    LEFT JOIN user_levels l ON l.id = u.level_id
                    LEFT JOIN wallets w ON w.user_id = u.id
                    WHERE u.id = ? AND u.deleted_at IS NULL";
            self::$user = DB::queryOne($sql, [self::id()]);
            if (!self::$user) {
                self::logout();
            }
        }
        return self::$user;
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['sv'] = (int)DB::scalar(
            "SELECT session_version FROM users WHERE id = ?",
            [$userId]
        );
        self::$sessionChecked = true;
        DB::execute("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$userId]);
        self::$user = null;
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id']);
        unset($_SESSION['sv']);
        unset($_SESSION['impersonating_from']);
        unset($_SESSION['impersonating_sv']);
        session_regenerate_id(true);
        self::$sessionChecked = true;
        self::$user = null;
    }

    public static function startImpersonating(int $targetUserId): void
    {
        $originalId = self::id();
        session_regenerate_id(true);
        $_SESSION['impersonating_from'] = $originalId;
        $_SESSION['impersonating_sv'] = $_SESSION['sv'] ?? null;
        $_SESSION['user_id'] = $targetUserId;
        $_SESSION['sv'] = (int)DB::scalar(
            "SELECT session_version FROM users WHERE id = ?",
            [$targetUserId]
        );
        self::$sessionChecked = true;
        DB::execute("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$targetUserId]);
        self::$user = null;
    }

    public static function isImpersonating(): bool
    {
        return isset($_SESSION['impersonating_from']) && isset($_SESSION['user_id']);
    }

    public static function impersonatingFromId(): ?int
    {
        return $_SESSION['impersonating_from'] ?? null;
    }

    public static function stopImpersonating(): void
    {
        if (!self::isImpersonating()) return;
        $originalId = (int)$_SESSION['impersonating_from'];
        $originalSv = $_SESSION['impersonating_sv'] ?? null;
        unset($_SESSION['impersonating_from'], $_SESSION['impersonating_sv']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = $originalId;
        $_SESSION['sv'] = $originalSv !== null
            ? (int)$originalSv
            : (int)DB::scalar("SELECT session_version FROM users WHERE id = ?", [$originalId]);
        self::$sessionChecked = true;
        self::$user = null;
    }

    public static function role(): string
    {
        return self::user()['role'] ?? 'guest';
    }

    /** 角色等级数值：guest<user<admin（站点仅会员与管理员两种角色） */
    public static function roleLevel(string $role): int
    {
        return match($role) {
            'guest' => 0,
            'user' => 1,
            'admin' => 4,
            default => 0,
        };
    }

    /** 是否至少为某角色 */
    public static function isAtLeast(string $role): bool
    {
        $current = self::role();
        return self::roleLevel($current) >= self::roleLevel($role);
    }

    /** 是否为管理员 */
    public static function isAdmin(): bool { return self::role() === 'admin'; }

    /** 是否为管理员或板块版主（有论坛管理权限） */
    public static function isMod(): bool
    {
        if (self::isAdmin()) return true;
        if (!self::check()) return false;
        // 检查是否被指派为任意板块的版主
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM forum_moderators WHERE user_id=?",
            [self::id()]
        ) > 0;
    }



    /** 是否为某板块的指派版主（管理员视为所有板块的版主） */
    public static function isModeratorOf(?int $boardId): bool
    {
        if (!self::check() || $boardId === null) return false;
        if (self::isAdmin()) return true;
        // 版主可能只是被指派为某板块版主，全局角色不一定是 moderator
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM forum_moderators WHERE board_id=? AND user_id=?",
            [$boardId, self::id()]
        ) > 0;
    }

    /** 是否为某主题所在板块的版主 */
    public static function isModeratorOfThread(int $threadId): bool
    {
        if (!self::check()) return false;
        if (self::isAdmin()) return true;
        $boardId = DB::scalar("SELECT board_id FROM threads WHERE id=?", [$threadId]);
        if (!$boardId) return false;
        return self::isModeratorOf((int)$boardId);
    }

    /** 当前用户被指派为版主的所有板块 ID */
    public static function moderatedBoardIds(): array
    {
        if (!self::check()) return [];
        $rows = DB::query(
            "SELECT board_id FROM forum_moderators WHERE user_id=?",
            [self::id()]
        );
        return array_map(fn($r) => (int)$r['board_id'], $rows);
    }
}
