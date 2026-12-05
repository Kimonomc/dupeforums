<?php
namespace App\Services;

use App\Core\DB;
use function App\Core\__;

/**
 * 徽章自动发放服务。
 */
class BadgeService
{
    /** 检查并发放所有自动徽章（含版主徽章的解除逻辑） */
    public static function check(int $userId): void
    {
        $badges = DB::query("SELECT id, code, name, auto_rule FROM badges WHERE auto_rule IS NOT NULL");
        foreach ($badges as $b) {
            if (self::meetsRule($userId, $b['auto_rule'])) {
                self::award($userId, (int)$b['id'], (string)($b['name'] ?? ''));
            } elseif (self::isRevocable($b['auto_rule'])) {
                // 可撤销规则（如版主徽章）：不再满足条件时收回
                self::revoke($userId, (int)$b['id']);
            }
        }
    }

    /** 授予徽章（去重；仅当本次真正新授予时才发通知） */
    public static function award(int $userId, int $badgeId, string $badgeName = ''): void
    {
        if ($badgeName === '') {
            $b = DB::queryOne("SELECT name FROM badges WHERE id=?", [$badgeId]);
            $badgeName = (string)($b['name'] ?? '');
        }
        $affected = DB::execute(
            "INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)",
            [$userId, $badgeId]
        );
        if ($affected > 0) {
            \App\Services\NotificationService::notify($userId, 'badge_awarded', [
                'badge_id' => $badgeId,
                'subject' => $badgeName !== '' ? $badgeName : __('badges.badge'),
                'message' => $badgeName !== '' ? __('notification.badge_msg', ['name' => $badgeName]) : '',
            ]);
        }
    }

    /** 撤销徽章 */
    public static function revoke(int $userId, int $badgeId): void
    {
        DB::execute(
            "DELETE FROM user_badges WHERE user_id=? AND badge_id=?",
            [$userId, $badgeId]
        );
    }

    /** 判断规则是否可撤销（即不再满足条件时应收回徽章） */
    private static function isRevocable(string $rule): bool
    {
        return $rule === 'moderator';
    }

    /**
     * 获取徽章进度信息（用于徽章图鉴页面显示实时进度条）
     * @return array{current:int|float, target:int|float, label:string}|null
     *         null 表示无法计算进度（如手动授予的徽章）
     */
    public static function getProgress(int $userId, string $rule): ?array
    {
        if ($rule === '' || $rule === null) return null;

        if ($rule === 'first_purchase') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE buyer_id=?", [$userId]);
            return ['current' => $cur, 'target' => 1, 'label' => \App\Core\__('be.0255', ['p0'=>$cur])];
        }
        if ($rule === 'first_resource') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]);
            return ['current' => $cur, 'target' => 1, 'label' => \App\Core\__('be.0093', ['p0'=>$cur])];
        }
        if ($rule === 'first_sale') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases p JOIN resources r ON r.id=p.resource_id WHERE r.user_id=?", [$userId]);
            return ['current' => $cur, 'target' => 1, 'label' => \App\Core\__('be.0100', ['p0'=>$cur])];
        }
        if ($rule === 'top_seller') {
            $cur = (int)DB::scalar("SELECT MAX(sales_count) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]);
            return ['current' => $cur, 'target' => 100, 'label' => \App\Core\__('be.0089', ['p0'=>$cur])];
        }
        if ($rule === 'helpful') {
            $cur = (int)DB::scalar("SELECT COALESCE(SUM(likes),0) FROM posts WHERE user_id=?", [$userId]);
            return ['current' => $cur, 'target' => 50, 'label' => \App\Core\__('be.0216', ['p0'=>$cur])];
        }
        if ($rule === 'anniversary') {
            $created = DB::scalar("SELECT created_at FROM users WHERE id=?", [$userId]);
            if (!$created) return null;
            $days = (int)((time() - strtotime($created)) / 86400);
            return ['current' => $days, 'target' => 365, 'label' => \App\Core\__('be.0193', ['p0'=>$days])];
        }
        if ($rule === 'checkin_7') {
            $row = DB::queryOne("SELECT MAX(streak) AS m FROM user_checkins WHERE user_id=?", [$userId]);
            $cur = (int)($row['m'] ?? 0);
            return ['current' => $cur, 'target' => 7, 'label' => \App\Core\__('be.0271', ['p0'=>$cur])];
        }
        if ($rule === 'checkin_30') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM user_checkins WHERE user_id=?", [$userId]);
            return ['current' => $cur, 'target' => 30, 'label' => \App\Core\__('be.0208', ['p0'=>$cur])];
        }
        if ($rule === 'rich_iron') {
            $cur = \App\Services\IronService::totalEarned($userId);
            return ['current' => $cur, 'target' => 500, 'label' => \App\Core\__('be.0281', ['p0'=>$cur])];
        }
        if ($rule === 'follow_5') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM user_follows WHERE follower_id=?", [$userId]);
            return ['current' => $cur, 'target' => 5, 'label' => \App\Core\__('be.0077', ['p0'=>$cur])];
        }
        if ($rule === 'creator_5') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]);
            return ['current' => $cur, 'target' => 5, 'label' => \App\Core\__('be.0092', ['p0'=>$cur])];
        }
        if ($rule === 'collector_10') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE buyer_id=?", [$userId]);
            return ['current' => $cur, 'target' => 10, 'label' => \App\Core\__('be.0164', ['p0'=>$cur])];
        }
        if (str_starts_with($rule, 'reviews:')) {
            $n = (int)substr($rule, 8);
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM resource_reviews WHERE user_id=?", [$userId]);
            return ['current' => $cur, 'target' => $n, 'label' => \App\Core\__('be.0221', ['p0'=>$cur, 'p1'=>$n])];
        }
        if (str_starts_with($rule, 'recharge:')) {
            $n = (float)substr($rule, 9);
            $alipay = (float)DB::scalar("SELECT COALESCE(SUM(amount_gold),0) FROM alipay_orders WHERE user_id=? AND status='paid'", [$userId]);
            $codes = (float)DB::scalar("SELECT COALESCE(SUM(amount),0) FROM recharge_codes WHERE used_by=?", [$userId]);
            $cur = $alipay + $codes;
            return ['current' => $cur, 'target' => $n, 'label' => \App\Core\__('be.0058', ['p0'=>$cur, 'p1'=>$n])];
        }
        if (str_starts_with($rule, 'forum_posts:')) {
            $n = (int)substr($rule, 12);
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM posts WHERE user_id=? AND deleted_at IS NULL", [$userId]);
            return ['current' => $cur, 'target' => $n, 'label' => \App\Core\__('be.0095', ['p0'=>$cur, 'p1'=>$n])];
        }
        if (str_starts_with($rule, 'forum_threads:')) {
            $n = (int)substr($rule, 14);
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM threads WHERE user_id=? AND deleted_at IS NULL", [$userId]);
            return ['current' => $cur, 'target' => $n, 'label' => \App\Core\__('be.0044', ['p0'=>$cur, 'p1'=>$n])];
        }
        if (str_starts_with($rule, 'post_likes:')) {
            $n = (int)substr($rule, 11);
            $cur = (int)DB::scalar("SELECT COALESCE(SUM(likes),0) FROM posts WHERE user_id=? AND deleted_at IS NULL", [$userId]);
            return ['current' => $cur, 'target' => $n, 'label' => \App\Core\__('be.0217', ['p0'=>$cur, 'p1'=>$n])];
        }
        if ($rule === 'moderator') {
            $cur = (int)DB::scalar("SELECT COUNT(*) FROM forum_moderators WHERE user_id=?", [$userId]);
            return ['current' => $cur, 'target' => 1, 'label' => $cur > 0 ? \App\Core\__('be.0132', ['p0'=>$cur]) : \App\Core\__('be.0189')];
        }
        return null;
    }

    private static function meetsRule(int $userId, string $rule): bool
    {
        // 规则格式: first_purchase / first_resource / reviews:N / top_seller / helpful / anniversary
        if ($rule === 'first_purchase') {
            return (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE buyer_id=?", [$userId]) >= 1;
        }
        if ($rule === 'first_resource') {
            return (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]) >= 1;
        }
        if ($rule === 'first_sale') {
            return (int)DB::scalar(
                "SELECT COUNT(*) FROM resource_purchases p JOIN resources r ON r.id=p.resource_id WHERE r.user_id=?",
                [$userId]
            ) >= 1;
        }
        if ($rule === 'top_seller') {
            return (int)DB::scalar(
                "SELECT MAX(sales_count) FROM resources WHERE user_id=? AND deleted_at IS NULL",
                [$userId]
            ) >= 100;
        }
        if ($rule === 'helpful') {
            return (int)DB::scalar("SELECT COALESCE(SUM(likes),0) FROM posts WHERE user_id=?", [$userId]) >= 50;
        }
        if ($rule === 'anniversary') {
            $created = DB::scalar("SELECT created_at FROM users WHERE id=?", [$userId]);
            if (!$created) return false;
            return (time() - strtotime($created)) >= 365 * 86400;
        }
        if ($rule === 'checkin_7') {
            // 连续签到 7 天
            $row = DB::queryOne("SELECT MAX(streak) AS m FROM user_checkins WHERE user_id=?", [$userId]);
            return (int)($row['m'] ?? 0) >= 7;
        }
        if ($rule === 'checkin_30') {
            // 累计签到 30 天
            return (int)DB::scalar("SELECT COUNT(*) FROM user_checkins WHERE user_id=?", [$userId]) >= 30;
        }
        if ($rule === 'rich_iron') {
            return \App\Services\IronService::totalEarned($userId) >= 500;
        }
        if ($rule === 'follow_5') {
            return (int)DB::scalar("SELECT COUNT(*) FROM user_follows WHERE follower_id=?", [$userId]) >= 5;
        }
        if ($rule === 'creator_5') {
            return (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]) >= 5;
        }
        if ($rule === 'collector_10') {
            return (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE buyer_id=?", [$userId]) >= 10;
        }
        if (str_starts_with($rule, 'reviews:')) {
            $n = (int)substr($rule, 8);
            return (int)DB::scalar("SELECT COUNT(*) FROM resource_reviews WHERE user_id=?", [$userId]) >= $n;
        }
        // 累计充值（支付宝订单金额 + 充值码金额），单位金锭
        if (str_starts_with($rule, 'recharge:')) {
            $n = (float)substr($rule, 9);
            $alipay = (float)DB::scalar(
                "SELECT COALESCE(SUM(amount_gold),0) FROM alipay_orders WHERE user_id=? AND status='paid'",
                [$userId]
            );
            $codes = (float)DB::scalar(
                "SELECT COALESCE(SUM(amount),0) FROM recharge_codes WHERE used_by=?",
                [$userId]
            );
            return ($alipay + $codes) >= $n;
        }
        // 论坛发帖总数（含主楼与回复，未删除）
        if (str_starts_with($rule, 'forum_posts:')) {
            $n = (int)substr($rule, 12);
            return (int)DB::scalar(
                "SELECT COUNT(*) FROM posts WHERE user_id=? AND deleted_at IS NULL",
                [$userId]
            ) >= $n;
        }
        // 论坛发布主题数
        if (str_starts_with($rule, 'forum_threads:')) {
            $n = (int)substr($rule, 14);
            return (int)DB::scalar(
                "SELECT COUNT(*) FROM threads WHERE user_id=? AND deleted_at IS NULL",
                [$userId]
            ) >= $n;
        }
        // 帖子被赞总数
        if (str_starts_with($rule, 'post_likes:')) {
            $n = (int)substr($rule, 11);
            return (int)DB::scalar(
                "SELECT COALESCE(SUM(likes),0) FROM posts WHERE user_id=? AND deleted_at IS NULL",
                [$userId]
            ) >= $n;
        }
        // 版主：被指派为任意板块的版主
        if ($rule === 'moderator') {
            return (int)DB::scalar(
                "SELECT COUNT(*) FROM forum_moderators WHERE user_id=?",
                [$userId]
            ) > 0;
        }
        return false;
    }
}
