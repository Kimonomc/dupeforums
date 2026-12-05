<?php
namespace App\Services;

use App\Core\DB;

/**
 * 资源兑换券：
 * - 注册不发券，QQ 绑定后得 2 张；
 * - 自发放起 31 天内有效，过期不可使用；
 * - 每张券可兑换任意付费资源的 24 小时下载期限，下单时全额抵扣（作者与平台均无货币收入）。
 */
class VoucherService
{
    /** 券的有效天数 */
    public const VALID_DAYS = 31;
    /** 券兑换后的下载期限（小时） */
    public const DOWNLOAD_HOURS = 24;
    /** 注册后获得张数 */
    public const SIGNUP_COUNT = 0;
    /** QQ绑定后额外获得张数 */
    public const QQ_SIGNUP_COUNT = 2;

    /** 发放兑换券 */
    public static function grant(int $userId, int $count, string $source = 'admin'): int
    {
        $count = max(0, $count);
        if ($count === 0) return 0;
        $made = 0;
        for ($i = 0; $i < $count; $i++) {
            for ($try = 0; $try < 5; $try++) {
                $code = self::randomCode();
                if ((int)DB::scalar("SELECT COUNT(*) FROM vouchers WHERE code=?", [$code]) > 0) continue;
                DB::insert(
                    "INSERT INTO vouchers (user_id, code, source, expires_at)
                     VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))",
                    [$userId, $code, $source, self::VALID_DAYS]
                );
                $made++;
                break;
            }
        }
        return $made;
    }

    /** 可用券数量（未使用且未过期） */
    public static function usableCount(int $userId): int
    {
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM vouchers WHERE user_id=? AND status='unused' AND expires_at > NOW()",
            [$userId]
        );
    }

    /** 取一张可用券（按最早过期优先），没有则返回 0 */
    public static function pickUsable(int $userId): int
    {
        return (int)DB::scalar(
            "SELECT id FROM vouchers
             WHERE user_id=? AND status='unused' AND expires_at > NOW()
             ORDER BY expires_at ASC, id ASC LIMIT 1",
            [$userId]
        );
    }

    /**
     * 在事务内锁定并校验兑换券；有效则标记为已使用。
     * @return array 券记录
     * @throws \RuntimeException 券不存在 / 不属于本人 / 已使用 / 已过期
     */
    public static function consume(int $userId, int $voucherId, int $orderId, int $resourceId): array
    {
        $v = DB::queryOne("SELECT * FROM vouchers WHERE id=? FOR UPDATE", [$voucherId]);
        if (!$v || (int)$v['user_id'] !== $userId) throw new \RuntimeException(\App\Core\__('be.0065'));
        if ($v['status'] !== 'unused') throw new \RuntimeException(\App\Core\__('be.0225'));
        if (strtotime((string)$v['expires_at']) <= time()) throw new \RuntimeException(\App\Core\__('be.0226'));

        DB::execute(
            "UPDATE vouchers SET status='used', used_at=NOW(), used_order_id=?, resource_id=? WHERE id=?",
            [$orderId, $resourceId, $voucherId]
        );
        return $v;
    }

    /** 券统计：可用 / 已用 / 已过期 / 累计获得 */
    public static function statsFor(int $userId): array
    {
        $rows = DB::query("SELECT status, expires_at FROM vouchers WHERE user_id=?", [$userId]);
        $now = time();
        $usable = $used = $expired = 0;
        foreach ($rows as $r) {
            if ($r['status'] === 'used') $used++;
            elseif (strtotime((string)$r['expires_at']) <= $now) $expired++;
            else $usable++;
        }
        return ['total' => count($rows), 'usable' => $usable, 'used' => $used, 'expired' => $expired];
    }

    private static function randomCode(): string
    {
        return strtoupper(bin2hex(random_bytes(8)));  // 16 位十六进制
    }
}