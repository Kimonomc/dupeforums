<?php
namespace App\Services;

use App\Core\DB;

/**
 * 账户升级：
 * - 道具定义在 shop_items（当前仅「包月资源下载卡」，价格/时长可后台调）；
 * - 购买记录在 shop_orders；月卡效果：有效期内购买任意付费资源免费（走订单体系）。
 */
class ShopService
{
    public const MONTH_CARD_KEY = 'month_download_card';

    /** 购买道具 */
    public static function buy(int $uid, string $itemKey): array
    {
        $item = DB::queryOne("SELECT * FROM shop_items WHERE item_key=? AND is_active=1", [$itemKey]);
        if (!$item) return ['ok' => false, 'message' => \App\Core\__('be.0273')];

        if ($item['item_key'] === self::MONTH_CARD_KEY) {
            $days = max(1, (int)$item['duration_days']);
            $cur = self::activeMonthCardExpires($uid);
            $endTs = ($cur ? max(time(), strtotime((string)$cur)) : time()) + $days * 86400;

            if ((string)$item['currency'] === 'iron') {
                if (!IronService::spend($uid, (int)round((float)$item['price']), 'shop', \App\Core\__('be.0254') . $item['name'], false)) {
                    return ['ok' => false, 'message' => \App\Core\__('be.0282')];
                }
            } else {
                try {
                    WalletService::debit($uid, (float)$item['price'], 'shop', 'item', (int)$item['id'], \App\Core\__('be.0254') . $item['name']);
                } catch (\Throwable $e) {
                    return ['ok' => false, 'message' => \App\Core\__('be.0256') . $e->getMessage()];
                }
            }

            DB::insert(
                "INSERT INTO shop_orders (user_id, item_id, price_paid, currency, starts_at, expires_at) VALUES (?, ?, ?, ?, NOW(), ?)",
                [$uid, (int)$item['id'], (float)$item['price'], (string)$item['currency'], date('Y-m-d H:i:s', $endTs)]
            );
            return ['ok' => true, 'message' => sprintf(\App\Core\__('be.0257'), date('Y-m-d', $endTs))];
        }

        return ['ok' => false, 'message' => \App\Core\__('be.0235')];
    }

    /**
     * 虚拟资源数据（id=-999 的包月下载卡）：喂给资源结算页 buy.php，
     * 使道具购买与资源购买共用同一结算界面。不落库。
     */
    public static function virtualResource(): array
    {
        $u = DB::queryOne("SELECT id, username FROM users WHERE id = 17");
        $u = $u ?: ['id' => 17, 'username' => 'Kimonomc'];
        // 价格/时长/描述与 shop_items 联动（调价只改数据库）
        $item = DB::queryOne("SELECT * FROM shop_items WHERE item_key = ? AND is_active = 1", [self::MONTH_CARD_KEY]);
        $price = $item ? (float)$item['price'] : 30.00;
        $days = $item ? max(1, (int)$item['duration_days']) : 30;
        $desc = $item ? (string)$item['description'] : \App\Core\__('be.0197');
        return [
            'id'            => -999,
            'title'         => \App\Core\__('be.0087'),
            'slug'          => 'month-download-card',
            'description'   => $desc,
            'brief'         => \App\Core\__('be.0088') . $days . \App\Core\__('be.0002'),
            'price'         => $price,
            'currency'      => 'gold',
            'is_free'       => 0,
            'license_duration' => $days,
            'status'        => 'shop_item',
            'user_id'       => (int)$u['id'],
            'author_name'   => (string)$u['username'],
            'author_avatar' => null,
            'author_level'  => null,
            'category_name' => \App\Core\__('be.0272'),
            'category_slug' => null,
            'store_name'    => null,
            'store_slug'    => null,
            'cover_image'   => null,
            'sales_count'   => 0,
            'rating_avg'    => null,
            'rating_count'  => 0,
            'version'       => '1.0',
            'file_path'     => '',
        ];
    }

    /** 是否持有有效包月下载卡 */
    public static function hasActiveMonthCard(int $uid): bool
    {
        return (bool)DB::scalar(
            "SELECT COUNT(*) FROM shop_orders so JOIN shop_items si ON si.id = so.item_id
             WHERE so.user_id = ? AND si.item_key = ? AND so.expires_at > NOW()",
            [$uid, self::MONTH_CARD_KEY]
        );
    }

    /** 当前月卡到期时间（无则 null） */
    public static function activeMonthCardExpires(int $uid): ?string
    {
        $v = DB::scalar(
            "SELECT MAX(so.expires_at) FROM shop_orders so JOIN shop_items si ON si.id = so.item_id
             WHERE so.user_id = ? AND si.item_key = ? AND so.expires_at > NOW()",
            [$uid, self::MONTH_CARD_KEY]
        );
        return $v ? (string)$v : null;
    }
}
