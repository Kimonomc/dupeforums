<?php
namespace App\Services;

use App\Core\DB;

/**
 * 钱包服务：所有余额变更的唯一入口，保证事务 + 流水一致性。
 */
class WalletService
{
    /** 扣款（买家支付） */
    public static function debit(int $userId, float $amount, string $reason, string $relatedType = null, int $relatedId = null, string $note = ''): void
    {
        if ($amount <= 0) return;
        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=? FOR UPDATE", [$userId]);
        if (!$wallet) throw new \RuntimeException(\App\Core\__('be.0280', ['p0'=>$userId]));
        if ((float)$wallet['balance'] < $amount) {
            throw new \RuntimeException(\App\Core\__('be.0054'));
        }
        $newBalance = (float)$wallet['balance'] - $amount;
        DB::execute("UPDATE wallets SET balance=? WHERE user_id=?", [$newBalance, $userId]);
        DB::insert(
            "INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, reason, related_type, related_id, note)
             VALUES (?, 'debit', ?, ?, ?, ?, ?, ?)",
            [$wallet['id'], $amount, $newBalance, $reason, $relatedType, $relatedId, $note]
        );
    }

    /** 入账（卖家收款 / 退款） */
    public static function credit(int $userId, float $amount, string $reason, string $relatedType = null, int $relatedId = null, string $note = ''): void
    {
        if ($amount <= 0) return;
        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=? FOR UPDATE", [$userId]);
        if (!$wallet) throw new \RuntimeException(\App\Core\__('be.0280', ['p0'=>$userId]));
        $newBalance = (float)$wallet['balance'] + $amount;
        DB::execute("UPDATE wallets SET balance=? WHERE user_id=?", [$newBalance, $userId]);
        DB::insert(
            "INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, reason, related_type, related_id, note)
             VALUES (?, 'credit', ?, ?, ?, ?, ?, ?)",
            [$wallet['id'], $amount, $newBalance, $reason, $relatedType, $relatedId, $note]
        );
    }

    /** 充值码充值 */
    public static function deposit(int $userId, string $code): array
    {
        DB::begin();
        try {
            $rc = DB::queryOne("SELECT * FROM recharge_codes WHERE code=? FOR UPDATE", [$code]);
            if (!$rc) throw new \RuntimeException(\App\Core\__('be.0061'));
            if ($rc['used_by']) throw new \RuntimeException(\App\Core\__('be.0060'));
            self::credit($userId, (float)$rc['amount'], 'deposit', 'recharge_code', (int)$rc['id'], \App\Core\__('be.0059'));
            DB::execute("UPDATE recharge_codes SET used_by=?, used_at=NOW() WHERE id=?", [$userId, $rc['id']]);
            DB::commit();
            return ['ok' => true, 'amount' => (float)$rc['amount'], 'error' => null];
        } catch (\Throwable $e) {
            DB::rollBack();
            return ['ok' => false, 'amount' => 0, 'error' => $e->getMessage()];
        }
    }

    /** 退款（售后裁决时） */
    public static function refund(int $userId, float $amount, string $relatedType = null, int $relatedId = null, string $note = ''): void
    {
        self::credit($userId, $amount, 'refund', $relatedType, $relatedId, $note);
    }

    /** 金锭单向兑换铁锭的汇率：1 金锭 = 50 铁锭 */
    public const GOLD_TO_IRON_RATE = 50;

    /**
     * 金锭单向兑换铁锭（不支持反向）。
     * 仅接受整数金锭；原子事务：扣金锭 + 加铁锭，并分别写两条流水。
     *
     * @return array{ok:bool,error:?string,gold:int,iron:int,gold_balance?:float,iron_balance?:int}
     */
    public static function exchangeGoldToIron(int $userId, int $goldAmount): array
    {
        $goldAmount = (int)$goldAmount;
        if ($goldAmount <= 0) {
            return ['ok' => false, 'error' => \App\Core\__('be.0073'), 'gold' => 0, 'iron' => 0];
        }
        $ironAmount = $goldAmount * self::GOLD_TO_IRON_RATE;

        DB::begin();
        try {
            // 锁定钱包行，防止并发兑换透支
            $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=? FOR UPDATE", [$userId]);
            if (!$wallet) {
                throw new \RuntimeException(\App\Core\__('be.0280', ['p0'=>$userId]));
            }
            $goldBalance = (float)$wallet['balance'];
            if ($goldBalance < $goldAmount) {
                throw new \RuntimeException(\App\Core\__('be.0276'));
            }
            $newGold = round($goldBalance - $goldAmount, 2);

            // 1) 扣除金锭 + 写金锭流水
            DB::execute("UPDATE wallets SET balance=? WHERE id=?", [
                number_format($newGold, 2, '.', ''),
                $wallet['id'],
            ]);
            DB::insert(
                "INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, reason, related_type, related_id, note)
                 VALUES (?, 'debit', ?, ?, 'exchange', 'currency_exchange', NULL, ?)",
                [
                    $wallet['id'],
                    $goldAmount,
                    number_format($newGold, 2, '.', ''),
                    \App\Core\__('be.0064') . $ironAmount . \App\Core\__('be.0012') . self::GOLD_TO_IRON_RATE . \App\Core\__('be.0013'),
                ]
            );

            // 2) 铁锭入账 + 写铁锭流水（复用铁锭服务，加入当前事务，不另开事务）
            $newIron = IronService::award(
                $userId,
                $ironAmount,
                'exchange',
                \App\Core\__('be.0195') . $goldAmount . \App\Core\__('be.0007'),
                false
            );

            DB::commit();
            return [
                'ok' => true,
                'error' => null,
                'gold' => $goldAmount,
                'iron' => $ironAmount,
                'gold_balance' => $newGold,
                'iron_balance' => $newIron,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            return ['ok' => false, 'error' => $e->getMessage(), 'gold' => 0, 'iron' => 0];
        }
    }
}
