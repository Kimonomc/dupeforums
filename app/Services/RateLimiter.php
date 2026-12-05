<?php
namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

/**
 * 操作冷却服务：防止用户短时间内重复提交操作。
 * 基于 user_actions 表记录每个 action 的最后执行时间。
 * 管理员不受冷却限制；其他用户统一冷却 ACTION_COOLDOWN 秒。
 */
class RateLimiter
{
    /** 普通用户的操作冷却时间（秒）；管理员无限制 */
    public const ACTION_COOLDOWN = 30;

    /** 当前登录者是否不受操作冷却限制（管理员无限制） */
    private static function bypassed(): bool
    {
        return Auth::isAdmin();
    }

    /**
     * 读取上次操作时间并换算为时间戳。
     * 无法解析或落在未来（时钟异常/历史脏数据）时返回 null，调用方据此视为「无有效记录」，
     * 避免出现负数已过时间导致的天文数字冷却秒数。
     */
    private static function lastAt(int $userId, string $action): ?int
    {
        $last = DB::scalar(
            "SELECT last_at FROM user_actions WHERE user_id=? AND action=?",
            [$userId, $action]
        );
        if (!$last) return null;
        $ts = strtotime((string)$last);
        if ($ts === false || $ts > time()) return null;
        return $ts;
    }

    /**
     * 检查冷却是否已过；若未过返回 false（仍冷却中），否则返回 true。
     */
    public static function can(int $userId, string $action, int $cooldownSeconds = self::ACTION_COOLDOWN): bool
    {
        if (self::bypassed()) return true;
        $ts = self::lastAt($userId, $action);
        if ($ts === null) return true;
        return (time() - $ts) >= $cooldownSeconds;
    }

    /**
     * 返回剩余冷却秒数（0 表示可操作）。
     */
    public static function remaining(int $userId, string $action, int $cooldownSeconds = self::ACTION_COOLDOWN): int
    {
        if (self::bypassed()) return 0;
        $ts = self::lastAt($userId, $action);
        if ($ts === null) return 0;
        $remain = $cooldownSeconds - (time() - $ts);
        if ($remain <= 0) return 0;
        // 上限收敛到冷却时长，杜绝异常大值
        return min($remain, $cooldownSeconds);
    }

    /**
     * 记录本次操作时间（INSERT or UPDATE）。
     */
    public static function hit(int $userId, string $action): void
    {
        $exists = DB::scalar(
            "SELECT 1 FROM user_actions WHERE user_id=? AND action=?",
            [$userId, $action]
        );
        if ($exists) {
            DB::execute(
                "UPDATE user_actions SET last_at=NOW() WHERE user_id=? AND action=?",
                [$userId, $action]
            );
        } else {
            DB::insert(
                "INSERT INTO user_actions (user_id, action, last_at) VALUES (?, ?, NOW())",
                [$userId, $action]
            );
        }
    }

    /**
     * 便捷方法：检查+记录一步完成。冷却中返回 false 并可通过 remaining() 获取剩余秒数。
     * 管理员直接放行且不记录冷却。
     */
    public static function attempt(int $userId, string $action, int $cooldownSeconds = self::ACTION_COOLDOWN): bool
    {
        if (self::bypassed()) return true;
        if (!self::can($userId, $action, $cooldownSeconds)) return false;
        self::hit($userId, $action);
        return true;
    }

    // ===== 基于 IP 的速率限制（登录/注册暴力破解防护） =====

    /**
     * 统计某 IP 在指定时间窗口内某 action 的尝试次数。
     */
    public static function ipAttemptCount(string $ip, string $action, int $windowSeconds): int
    {
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM rate_limit_logs WHERE ip=? AND action=? AND created_at >= ?",
            [$ip, $action, $cutoff]
        );
    }

    /**
     * 统计某 IP 在指定时间窗口内“成功”的尝试次数（仅 success=1）。
     * 注册限流用：只按成功注册数计数，填错表单/验证码失败不占配额。
     */
    public static function ipSuccessCount(string $ip, string $action, int $windowSeconds): int
    {
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM rate_limit_logs WHERE ip=? AND action=? AND success=1 AND created_at >= ?",
            [$ip, $action, $cutoff]
        );
    }

    /**
     * 统计某标识符（用户名/邮箱）在指定时间窗口内的失败次数。
     */
    public static function identifierFailureCount(string $identifier, string $action, int $windowSeconds): int
    {
        if ($identifier === '') return 0;
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM rate_limit_logs WHERE identifier=? AND action=? AND success=0 AND created_at >= ?",
            [$identifier, $action, $cutoff]
        );
    }

    /**
     * 记录一次 IP/标识符尝试。
     * @param string $ip       客户端 IP
     * @param string $action   'login' | 'register'
     * @param string $identifier 用户名/邮箱（登录用），注册留空
     * @param bool   $success  是否成功
     */
    public static function recordIpAttempt(string $ip, string $action, string $identifier = '', bool $success = false): void
    {
        DB::insert(
            "INSERT INTO rate_limit_logs (ip, action, identifier, success) VALUES (?, ?, ?, ?)",
            [$ip, $action, $identifier, $success ? 1 : 0]
        );
    }

    /**
     * 清理某标识符的失败记录（登录成功后调用，重置锁定计数）。
     */
    public static function clearIdentifierFailures(string $identifier, string $action): void
    {
        if ($identifier === '') return;
        DB::execute(
            "DELETE FROM rate_limit_logs WHERE identifier=? AND action=? AND success=0",
            [$identifier, $action]
        );
    }
}
