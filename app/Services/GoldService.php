<?php
namespace App\Services;

use App\Core\DB;

/**
 * 金锭货币服务（wallets.balance，小数两位）。
 * 用于活动、任务等场景发放金锭；铁锭仍走 IronService。
 */
class GoldService
{
    /** 发放金锭，返回发放后余额 */
    public static function award(int $userId, float $amount, string $reason = 'adjustment', ?string $note = null, bool $transactional = true): float
    {
        if ($amount <= 0) {
            return (float)DB::scalar("SELECT balance FROM wallets WHERE user_id=?", [$userId]);
        }
        if ($transactional) DB::begin();
        try {
            $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=? FOR UPDATE", [$userId]);
            if (!$wallet) {
                // 老用户可能没有钱包行，先建再锁
                DB::execute("INSERT IGNORE INTO wallets (user_id, balance) VALUES (?, 0)", [$userId]);
                $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=? FOR UPDATE", [$userId]);
            }
            if (!$wallet) throw new \RuntimeException("钱包创建失败: user_id={$userId}");

            $new = round((float)$wallet['balance'] + $amount, 2);
            DB::execute("UPDATE wallets SET balance=? WHERE id=?", [number_format($new, 2, '.', ''), $wallet['id']]);
            DB::insert(
                "INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, reason, note)
                 VALUES (?, 'credit', ?, ?, ?, ?)",
                [$wallet['id'], number_format($amount, 2, '.', ''), number_format($new, 2, '.', ''), $reason, $note]
            );
            if ($transactional) DB::commit();
            return $new;
        } catch (\Throwable $e) {
            if ($transactional) DB::rollBack();
            throw $e;
        }
    }
}
