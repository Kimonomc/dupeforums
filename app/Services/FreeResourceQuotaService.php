<?php
namespace App\Services;

use App\Core\DB;
use function App\Core\__;

/**
 * 免费资源获取配额。
 *
 * 规则：每个用户在「滑动 24 小时窗口」内最多免费获取 N 个免费资源（默认 99 个）。
 * 消耗即记录 —— 每次免费获取都会生成一条 pay_method='free' 的订单，
 * 因此「消耗 1 次、24 小时后自动恢复 1 次」只需统计窗口内的免费订单数，
 * 老订单自然滚出窗口，无需任何定时任务。
 *
 * 上限由 .env 的 FREE_QUOTA_LIMIT 控制（缺省 99，设为 0 表示不限制）。
 */
class FreeResourceQuotaService
{
    /** 滑动窗口长度（小时） */
    public const WINDOW_HOURS = 24;

    /** 默认配额：窗口内可免费获取的次数 */
    public const DEFAULT_LIMIT = 99;

    /** 配额上限；返回 0 表示不限制 */
    public static function limit(): int
    {
        $n = (int)env('FREE_QUOTA_LIMIT', self::DEFAULT_LIMIT);
        return $n > 0 ? $n : 0;
    }

    /** 窗口内已消耗的次数（= 窗口内的免费获取订单数） */
    public static function used(int $userId): int
    {
        if ($userId <= 0) return 0;
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM orders
             WHERE buyer_id = ? AND pay_method = 'free' AND status = 'paid'
               AND created_at > DATE_SUB(NOW(), INTERVAL " . self::WINDOW_HOURS . " HOUR)",
            [$userId]
        );
    }

    /** 窗口内最早一次消耗对应的恢复时刻（时间戳）；窗口内无消耗返回 null */
    public static function nextRecoverAt(int $userId): ?int
    {
        if ($userId <= 0) return null;
        $oldest = DB::scalar(
            "SELECT MIN(created_at) FROM orders
             WHERE buyer_id = ? AND pay_method = 'free' AND status = 'paid'
               AND created_at > DATE_SUB(NOW(), INTERVAL " . self::WINDOW_HOURS . " HOUR)",
            [$userId]
        );
        if (!$oldest) return null;
        $ts = strtotime((string)$oldest);
        return $ts === false ? null : $ts + self::WINDOW_HOURS * 3600;
    }

    /** 距离恢复 1 次配额还有多少秒；窗口内无消耗返回 0 */
    public static function nextRecoverIn(int $userId): int
    {
        $at = self::nextRecoverAt($userId);
        return $at === null ? 0 : max(0, $at - time());
    }

    /** 剩余可获取次数；不限制时返回 PHP_INT_MAX */
    public static function remaining(int $userId): int
    {
        $limit = self::limit();
        if ($limit === 0) return PHP_INT_MAX;
        return max(0, $limit - self::used($userId));
    }

    /** 是否还能免费获取 */
    public static function canGet(int $userId): bool
    {
        $limit = self::limit();
        if ($limit === 0) return true;
        return self::used($userId) < $limit;
    }

    /**
     * 给视图/控制器的摘要：
     * limited(bool 是否启用配额) / limit / used / left / next_in(秒) / next_text(如「约 3 小时」)
     */
    public static function summary(int $userId): array
    {
        $limit = self::limit();
        if ($limit === 0) {
            return ['limited' => false, 'limit' => 0, 'used' => 0, 'left' => 0, 'next_in' => 0, 'next_text' => ''];
        }
        $used = self::used($userId);
        $in   = self::nextRecoverIn($userId);
        return [
            'limited'   => true,
            'limit'     => $limit,
            'used'      => $used,
            'left'      => max(0, $limit - $used),
            'next_in'   => $in,
            'next_text' => self::humanize($in),
        ];
    }

    /** 秒 → 「约 X 小时」/「约 X 分钟」（不足 1 小时按分钟显示，向上取整） */
    public static function humanize(int $seconds): string
    {
        if ($seconds <= 0) return '';
        if ($seconds < 3600) {
            return __('resource.free_quota_in_minutes', ['n' => max(1, (int)ceil($seconds / 60))]);
        }
        return __('resource.free_quota_in_hours', ['n' => (int)ceil($seconds / 3600)]);
    }
}