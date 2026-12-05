<?php
namespace App\Services;

use App\Core\DB;

/**
 * 任务服务：计算进度、判定完成、领取奖励。
 *
 * 任务 rule_code 取值：
 *   first_purchase  - 首次购买（完成=有过 1 次购买）
 *   purchase:N      - 累计购买 N 个资源
 *   first_resource  - 首发资源
 *   creator:N       - 累计发布 N 个资源
 *   reviews:N       - 累计发布 N 条评论
 *   follow:N        - 关注 N 个用户
 *   checkin:N       - 累计签到 N 天
 *   daily_checkin   - 今日已签到
 *   daily_review    - 今日发表评论
 */
class TaskService
{
    /** 获取用户对全部任务的状态（含进度/完成/已领取） */
    public static function userTasks(int $userId): array
    {
        $tasks = DB::query("SELECT * FROM tasks WHERE is_active=1 ORDER BY id ASC");
        if (empty($tasks)) return [];

        $progress = [];
        foreach (DB::query("SELECT * FROM user_task_progress WHERE user_id=?", [$userId]) as $p) {
            $progress[(int)$p['task_id']] = $p;
        }

        // 每个任务最近一次凭证提交（第三方任务用）
        $submissions = [];
        foreach (DB::query("SELECT task_id, status, admin_note, created_at FROM task_submissions WHERE user_id=? ORDER BY id DESC", [$userId]) as $s) {
            $tid = (int)$s['task_id'];
            if (!isset($submissions[$tid])) $submissions[$tid] = $s;
        }

        $out = [];
        foreach ($tasks as $t) {
            $tid = (int)$t['id'];
            $p = $progress[$tid] ?? null;
            // 计算当前进度
            $current = self::computeProgress($userId, (string)($t['rule_code'] ?? ''), $t['type'], $tid);
            $completed = ($current >= (int)$t['target_count']) ? 1 : 0;
            $claimed = ($p['claimed_at'] ?? null) !== null ? 1 : 0;

            // 同步进度到 user_task_progress
            self::syncProgress($userId, $tid, $current, $completed);

            $out[] = [
                'id'             => $tid,
                'code'           => $t['code'],
                'name'           => $t['name'],
                'description'    => $t['description'],
                'reward_iron'    => (int)$t['reward_iron'],
                'reward_voucher' => (int)($t['reward_voucher'] ?? 0),
                'reward_gold'    => (float)($t['reward_gold'] ?? 0),
                'type'           => $t['type'],
                'target_count'   => (int)$t['target_count'],
                'external_url'   => $t['external_url'] ?? null,
                'requires_proof' => (int)($t['requires_proof'] ?? 0),
                'proof_label'    => $t['proof_label'] ?? null,
                'provider_name'   => $t['provider_name'] ?? null,
                'provider_key_url' => $t['provider_key_url'] ?? null,
                'provider_logo'   => $t['provider_logo'] ?? null,
                'instructions'   => $t['instructions'] ?? null,
                'submit_status'  => $submissions[$tid]['status'] ?? null,
                'submit_note'    => $submissions[$tid]['admin_note'] ?? null,
                'submit_time'    => $submissions[$tid]['created_at'] ?? null,
                'progress'       => $current,
                'completed'      => $completed,
                'claimed'        => $claimed,
                'claimable'      => $completed && !$claimed && $t['type'] !== 'third_party',
            ];
        }
        return $out;
    }

    /** 领取任务奖励（已达成且未领取） */
    public static function claim(int $userId, int $taskId): bool
    {
        $t = DB::queryOne("SELECT * FROM tasks WHERE id=? AND is_active=1", [$taskId]);
        if (!$t) return false;
        // 第三方任务由管理员审核通过时自动发放，不走手动领取
        if (($t['type'] ?? '') === 'third_party') return false;

        $p = DB::queryOne("SELECT * FROM user_task_progress WHERE user_id=? AND task_id=?", [$userId, $taskId]);
        $current = self::computeProgress($userId, (string)($t['rule_code'] ?? ''), $t['type'], (int)$t['id']);
        $completed = ($current >= (int)$t['target_count']);
        if (!$completed) return false;
        // 已领取（一次性）直接返回
        if ($t['type'] === 'one_time' && ($p['claimed_at'] ?? null) !== null) return false;

        DB::begin();
        try {
            // 标记领取（若 daily 且今日已领取，应在外层判断；此处记录 claimed_at 为 NOW）
            if ($p) {
                DB::execute(
                    "UPDATE user_task_progress SET progress=?, completed=1, claimed_at=NOW() WHERE user_id=? AND task_id=?",
                    [$current, $userId, $taskId]
                );
            } else {
                DB::insert(
                    "INSERT INTO user_task_progress (user_id, task_id, progress, completed, claimed_at) VALUES (?, ?, ?, 1, NOW())",
                    [$userId, $taskId, $current]
                );
            }
            IronService::award($userId, (int)$t['reward_iron'], 'task_claim', \App\Core\__('be.0051') . $t['name'], false);
            $goldReward = (float)($t['reward_gold'] ?? 0);
            if ($goldReward > 0) {
                GoldService::award($userId, $goldReward, 'task', \App\Core\__('be.0051') . $t['name'], false);
            }
            // 资源兑换券奖励（source=task，31 天有效，与注册/QQ 绑定奖励同规则）
            $voucherCount = (int)($t['reward_voucher'] ?? 0);
            if ($voucherCount > 0) {
                VoucherService::grant($userId, $voucherCount, 'task');
            }
            DB::commit();
            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /** 判断今日是否已领取某 daily 任务 */
    public static function claimedToday(int $userId, int $taskId): bool
    {
        $p = DB::queryOne("SELECT claimed_at FROM user_task_progress WHERE user_id=? AND task_id=?", [$userId, $taskId]);
        if (!$p || $p['claimed_at'] === null) return false;
        return substr($p['claimed_at'], 0, 10) === date('Y-m-d');
    }

    private static function syncProgress(int $userId, int $taskId, int $progress, int $completed): void
    {
        $exists = DB::scalar("SELECT 1 FROM user_task_progress WHERE user_id=? AND task_id=?", [$userId, $taskId]);
        if ($exists) {
            DB::execute(
                "UPDATE user_task_progress SET progress=?, completed=? WHERE user_id=? AND task_id=?",
                [$progress, $completed, $userId, $taskId]
            );
        } else {
            DB::insert(
                "INSERT INTO user_task_progress (user_id, task_id, progress, completed) VALUES (?, ?, ?, ?)",
                [$userId, $taskId, $progress, $completed]
            );
        }
    }

    /** 根据规则计算当前进度 */
    private static function computeProgress(int $userId, string $rule, string $type, int $taskId = 0): int
    {
        // 第三方任务：以「审核通过的提交数」为进度
        if ($type === 'third_party') {
            return (int)DB::scalar(
                "SELECT COUNT(*) FROM task_submissions WHERE user_id=? AND task_id=? AND status='approved'",
                [$userId, $taskId]
            );
        }
        // daily 类型规则用 today: 前缀处理
        if ($type === 'daily') {
            return self::computeDaily($userId, $rule);
        }
        if ($rule === 'first_purchase') {
            return (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE buyer_id=?", [$userId]);
        }
        if ($rule === 'first_resource') {
            return (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]);
        }
        if (str_starts_with($rule, 'purchase:')) {
            $n = (int)substr($rule, 9);
            $cnt = (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE buyer_id=?", [$userId]);
            return min($cnt, $n);
        }
        if (str_starts_with($rule, 'creator:')) {
            $n = (int)substr($rule, 8);
            $cnt = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]);
            return min($cnt, $n);
        }
        if (str_starts_with($rule, 'reviews:')) {
            $n = (int)substr($rule, 8);
            $cnt = (int)DB::scalar("SELECT COUNT(*) FROM resource_reviews WHERE user_id=?", [$userId]);
            return min($cnt, $n);
        }
        if (str_starts_with($rule, 'follow:')) {
            $n = (int)substr($rule, 7);
            $cnt = (int)DB::scalar("SELECT COUNT(*) FROM user_follows WHERE follower_id=?", [$userId]);
            return min($cnt, $n);
        }
        if (str_starts_with($rule, 'checkin:')) {
            $n = (int)substr($rule, 8);
            $cnt = (int)DB::scalar("SELECT COUNT(*) FROM user_checkins WHERE user_id=?", [$userId]);
            return min($cnt, $n);
        }
        return 0;
    }

    private static function computeDaily(int $userId, string $rule): int
    {
        $today = date('Y-m-d');
        if ($rule === 'daily_checkin') {
            return (int)DB::scalar("SELECT COUNT(*) FROM user_checkins WHERE user_id=? AND checkin_date=?", [$userId, $today]);
        }
        if ($rule === 'daily_review') {
            return (int)DB::scalar("SELECT COUNT(*) FROM resource_reviews WHERE user_id=? AND DATE(created_at)=?", [$userId, $today]);
        }
        return 0;
    }
}
