<?php
namespace App\Services;

use App\Core\DB;

/**
 * 铁锭货币服务。
 * 通过签到、评论、任务等行为发放；可消耗于兑换与消费。
 */
class IronService
{
    /**
     * 发放铁锭给用户，并记录流水。
     * @param int $userId
     * @param int $amount   正数=增加，负数=扣除
     * @param string $reason  见 iron_transactions.reason
     * @param string|null $note
     * @param bool $transactional 是否在内部开启事务（外层已有事务时传 false）
     * @return int 发放后的余额
     */
    public static function award(int $userId, int $amount, string $reason, ?string $note = null, bool $transactional = true): int
    {
        if ($amount === 0) {
            return (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$userId]);
        }
        if ($transactional) DB::begin();
        try {
            DB::execute("UPDATE users SET iron_balance = GREATEST(iron_balance + ?, 0) WHERE id=?", [$amount, $userId]);
            $balance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$userId]);
            DB::insert(
                "INSERT INTO iron_transactions (user_id, amount, balance_after, reason, note) VALUES (?, ?, ?, ?, ?)",
                [$userId, $amount, $balance, $reason, $note]
            );
            if ($transactional) DB::commit();
            return $balance;
        } catch (\Throwable $e) {
            if ($transactional) DB::rollBack();
            throw $e;
        }
    }

    /** 扣除铁锭，余额不足返回 false */
    public static function spend(int $userId, int $amount, string $reason, ?string $note = null, bool $transactional = true): bool
    {
        if ($transactional) {
            DB::begin();
        }
        try {
            // 重新查询并加锁（事务内）
            $current = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=? FOR UPDATE", [$userId]);
            if ($current < $amount) {
                if ($transactional) DB::rollBack();
                return false;
            }
            self::award($userId, -$amount, $reason, $note, false);
            if ($transactional) DB::commit();
            return true;
        } catch (\Throwable $e) {
            if ($transactional) DB::rollBack();
            throw $e;
        }
    }

    /** 用户累计已获得铁锭（用于 rich_iron 徽章） */
    public static function totalEarned(int $userId): int
    {
        return (int)DB::scalar(
            "SELECT COALESCE(SUM(amount),0) FROM iron_transactions WHERE user_id=? AND amount>0",
            [$userId]
        );
    }
}
