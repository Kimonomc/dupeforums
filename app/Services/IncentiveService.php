<?php
namespace App\Services;

use App\Core\DB;

/**
 * 上传激励计划：首发兑换券 + 每日铁锭利息 + 优质加成。
 * 规则（与首页公示一致）：
 *  - 铁锭/免费资源首次过审：资源兑换券×2（first_approved_at 保证幂等）；
 *  - 每日结算：昨日浏览×0.05 + 下载×0.3（浏览按会话每日去重计数）；
 *  - 优质加成：评分≥4.5 且≥3 条评价 → 利息×1.5 再+10；≥4.8 且≥5 条 → ×2 再+20；
 *  - 单资源每日上限 200 铁锭；结算流水落 incentive_settlements（含浏览快照供次日差分）。
 */
class IncentiveService
{
    public const DAILY_CAP = 200;

    public static function eligible(array $r): bool
    {
        return ((string)$r['currency'] === 'iron') || ((int)$r['is_free'] === 1);
    }

    /** 过审钩子：首发奖励（自动审核与后台人工审核共用） */
    public static function onApproved(int $resourceId): void
    {
        $r = DB::queryOne(
            "SELECT id, user_id, title, currency, is_free, first_approved_at, status FROM resources WHERE id=?",
            [$resourceId]
        );
        if (!$r || $r['status'] !== 'approved' || $r['first_approved_at'] !== null || !self::eligible($r)) return;
        $n = DB::execute("UPDATE resources SET first_approved_at=NOW() WHERE id=? AND first_approved_at IS NULL", [$resourceId]);
        if ($n < 1) return; // 并发/重复过审保护
        VoucherService::grant((int)$r['user_id'], 2, 'incentive_first');
        NotificationService::notify((int)$r['user_id'], 'incentive_first', [
            'resource_id' => $resourceId,
            'resource_title' => (string)$r['title'],
            'message' => '首发奖励到账：资源兑换券×2。该资源已加入每日铁锭结算计划。',
        ]);
    }

    /** 结算 $date（通常为昨日）的铁锭利息；返回 ['resources'=>发放资源数, 'iron'=>发放总额] */
    public static function settleDay(string $date): array
    {
        $next = date('Y-m-d', strtotime($date . ' +1 day'));
        $rows = DB::query(
            "SELECT id, user_id, title, views, rating_avg, rating_count FROM resources
             WHERE status='approved' AND deleted_at IS NULL AND (currency='iron' OR is_free=1)"
        );
        $settled = 0;
        $iron = 0;
        foreach ($rows as $r) {
            $rid = (int)$r['id'];
            if (DB::scalar("SELECT 1 FROM incentive_settlements WHERE resource_id=? AND settle_date=?", [$rid, $date])) continue;
            $lastEnd = (int)(DB::scalar("SELECT views_end FROM incentive_settlements WHERE resource_id=? ORDER BY settle_date DESC LIMIT 1", [$rid]) ?? 0);
            $viewsDelta = max(0, (int)$r['views'] - $lastEnd);
            $dlDelta = (int)DB::scalar(
                "SELECT COUNT(*) FROM download_records WHERE resource_id=? AND created_at>=? AND created_at<?",
                [$rid, $date . ' 00:00:00', $next . ' 00:00:00']
            );
            $base = (int)round($viewsDelta * 0.05 + $dlDelta * 0.3);
            $avg = (float)$r['rating_avg'];
            $cnt = (int)$r['rating_count'];
            $mult = 1.0;
            $bonus = 0;
            if ($base > 0) {
                if ($cnt >= 5 && $avg >= 4.8) { $mult = 2.0; $bonus = 20; }
                elseif ($cnt >= 3 && $avg >= 4.5) { $mult = 1.5; $bonus = 10; }
            }
            $total = min(self::DAILY_CAP, (int)round($base * $mult) + $bonus);
            DB::insert(
                "INSERT INTO incentive_settlements
                 (resource_id, user_id, settle_date, views_delta, downloads_delta, rating_avg, rating_count, base_iron, quality_bonus, total_iron, views_end)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                [$rid, (int)$r['user_id'], $date, $viewsDelta, $dlDelta, $avg, $cnt, $base, $bonus, $total, (int)$r['views']]
            );
            if ($total > 0) {
                IronService::award(
                    (int)$r['user_id'],
                    $total,
                    'incentive',
                    '上传激励日结 ' . $date . '：' . mb_substr((string)$r['title'], 0, 40),
                    false
                );
                NotificationService::notify((int)$r['user_id'], 'incentive_daily', [
                    'resource_id' => $rid,
                    'resource_title' => (string)$r['title'],
                    'date' => $date,
                    'iron' => $total,
                    'message' => '《' . $r['title'] . '》' . $date . ' 每日结算 +' . $total . ' 铁锭（浏览 ' . $viewsDelta . ' / 下载 ' . $dlDelta . ($bonus > 0 ? '，含优质加成 ' . $bonus : '') . '）。',
                ]);
                $settled++;
                $iron += $total;
            }
        }
        return ['resources' => $settled, 'iron' => $iron];
    }
}