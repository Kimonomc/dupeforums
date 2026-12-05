<?php
namespace App\Services;

use App\Core\DB;
use App\Services\NotificationService;

/**
 * 购买服务：原子性购买流程（行锁 + 幂等 + 流水）。
 * 支持两种结算方式：
 *  - 货币结算（金锭 / 铁锭）：正常扣款、作者分成、平台抽成；
 *  - 资源兑换券结算：全额抵扣，订单金额 / 平台抽成 / 作者收入均为 0，仅授予 24 小时下载期限。
 */
class PurchaseService
{
    /**
     * 购买资源
     * @param int $buyerId
     * @param int $resourceId
     * @param int|null $voucherId 指定使用的兑换券（null=按货币结算）
     * @return array ['ok'=>bool,'purchase_id'=>int,'order_id'=>int,'error'=>string,'already'=>bool,'voucher'=>bool]
     */
    public static function purchase(int $buyerId, int $resourceId, ?int $voucherId = null, bool $useMonthCard = false): array
    {
        $useVoucher = $voucherId !== null && $voucherId > 0;
        $useCard = false;
        DB::begin();
        try {
            // 锁定资源行
            $r = DB::queryOne("SELECT * FROM resources WHERE id=? AND deleted_at IS NULL FOR UPDATE", [$resourceId]);
            if (!$r) throw new \RuntimeException(\App\Core\__('be.0259'));
            if ($r['status'] !== 'approved') throw new \RuntimeException(\App\Core\__('be.0270'));
            if ((int)$r['user_id'] === (int)$buyerId) throw new \RuntimeException(\App\Core\__('be.0042'));

            // 反作弊：购买功能受限的账号（含免费/兑换券/月卡等一切购买形式）
            $buyerRow = DB::queryOne("SELECT purchase_banned, purchase_ban_reason FROM users WHERE id=? FOR UPDATE", [$buyerId]);
            if ($buyerRow && (int)$buyerRow['purchase_banned'] === 1) {
                $banReason = trim((string)$buyerRow['purchase_ban_reason']);
                throw new \RuntimeException(\App\Core\__('be.0147') . ($banReason !== '' ? \App\Core\__('be.0295', ['p0'=>$banReason]) : ''));
            }

            $isFree = (int)$r['is_free'] === 1;
            if ($isFree && $useVoucher) throw new \RuntimeException(\App\Core\__('be.0063'));
            // 兑换券需先完成邮箱验证（服务端兜底校验）
            if ($useVoucher) {
                $verified = DB::scalar("SELECT email_verified_at FROM users WHERE id=? FOR UPDATE", [$buyerId]);
                if ($verified === null || $verified === '' || $verified === false) {
                    throw new \RuntimeException(\App\Core\__('be.0244'));
                }
            }

            // 幂等检查：免费资源查purchase记录；付费资源查仍在下载有效期内的购买记录
            if ($isFree) {
                $existing = DB::queryOne(
                    "SELECT * FROM resource_purchases WHERE buyer_id=? AND resource_id=? AND refunded=0 LIMIT 1",
                    [$buyerId, $resourceId]
                );
                if ($existing) {
                    DB::commit();
                    return ['ok' => true, 'purchase_id' => (int)$existing['id'], 'order_id' => (int)$existing['order_id'], 'error' => null, 'already' => true, 'voucher' => false];
                }
            } else {
                $existingActive = DB::scalar(
                    "SELECT COUNT(*) FROM resource_purchases
                     WHERE resource_id=? AND buyer_id=? AND refunded=0
                       AND (expires_at IS NULL OR expires_at > NOW())",
                    [$resourceId, $buyerId]
                );
                if ((int)$existingActive > 0) {
                    $existingPurchase = DB::queryOne(
                        "SELECT * FROM resource_purchases WHERE buyer_id=? AND resource_id=? AND refunded=0 ORDER BY id DESC LIMIT 1",
                        [$buyerId, $resourceId]
                    );
                    DB::commit();
                    return ['ok' => true, 'purchase_id' => (int)($existingPurchase['id'] ?? 0), 'order_id' => (int)($existingPurchase['order_id'] ?? 0), 'error' => null, 'already' => true, 'voucher' => false];
                }
            }

            // 包月下载卡：仅付费资源可用；事务内校验仍然有效
            $useCard = $useMonthCard && !$isFree;
            if ($useCard) {
                $cardValid = (int)DB::scalar("SELECT COUNT(*) FROM shop_orders so JOIN shop_items si ON si.id = so.item_id WHERE so.user_id = ? AND si.item_key = 'month_download_card' AND so.expires_at > NOW()", [$buyerId]);
                if ($cardValid <= 0) $useCard = false;
            }

            $sellerId = (int)$r['user_id'];
            $price = (float)$r['price'];
            $currency = $r['currency'] ?? 'gold';
            $isIron = $currency === 'iron';
            // 资源设定的下载有效期天数（0 = 永久有效）
            $accessDays = (int)($r['license_duration'] ?? 30);
            $feeRate = (float)(env('PLATFORM_FEE_RATE') ?: 0.10);

            if ($useVoucher) {
                // 兑换券：全额抵扣，作者与平台均无货币收入
                $amount = 0.0;
                $platformFee = 0.0;
                $sellerAmount = 0.0;
                $payMethod = 'voucher';
            } elseif ($useCard) {
                // 包月下载卡：全额抵扣，作者与平台均无收入
                $amount = 0.0;
                $platformFee = 0.0;
                $sellerAmount = 0.0;
                $payMethod = 'month_card';
            } elseif ($isFree) {
                $amount = 0.0;
                $platformFee = 0.0;
                $sellerAmount = 0.0;
                $payMethod = 'free';
            } else {
                $amount = $price;
                $platformFee = round($price * $feeRate, 2);
                $sellerAmount = round($price - $platformFee, 2);
                $payMethod = $isIron ? 'iron' : 'gold';
            }

            // 扣款（仅货币结算）
            if (!$isFree && !$useVoucher && !$useCard) {
                if ($isIron) {
                    $ironPrice = (int)round($price);
                    $ok = IronService::spend($buyerId, $ironPrice, 'purchase', \App\Core\__('be.0258', ['p0'=>$r['title']]), false);
                    if (!$ok) throw new \RuntimeException(\App\Core\__('be.0282'));
                } else {
                    WalletService::debit($buyerId, $price, 'purchase', 'resource', $resourceId, \App\Core\__('be.0258', ['p0'=>$r['title']]));
                }
            }

            // 创建订单
            $orderId = DB::insert(
                "INSERT INTO orders (buyer_id, resource_id, amount, platform_fee, seller_amount, pay_method, voucher_id, status, paid_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', NOW())",
                [$buyerId, $resourceId, $amount, $platformFee, $sellerAmount, $payMethod, $useVoucher ? $voucherId : null]
            );

            // 兑换券置为已使用（锁定 + 校验有效期）
            if ($useVoucher) {
                VoucherService::consume($buyerId, (int)$voucherId, $orderId, $resourceId);
            }

            // 卖家收款（仅货币结算）
            if (!$isFree && !$useVoucher && !$useCard) {
                if ($isIron) {
                    IronService::award($sellerId, (int)round($sellerAmount), 'sale', \App\Core\__('be.0083', ['p0'=>$r['title']]), false);
                } else {
                    WalletService::credit($sellerId, $sellerAmount, 'sale', 'order', $orderId, \App\Core\__('be.0083', ['p0'=>$r['title']]));
                }
            }

            // 下载有效期：免费资源永久有效；兑换券 24 小时；货币结算按资源设定天数（0=永久）
            if ($isFree) {
                $accessExpiresAt = null;
            } elseif ($useVoucher) {
                $accessExpiresAt = date('Y-m-d H:i:s', time() + VoucherService::DOWNLOAD_HOURS * 3600);
            } elseif ($useCard) {
                // 下载权限至月卡到期与资源许可期中较早者
                $cardExp = DB::scalar("SELECT MAX(expires_at) FROM shop_orders so JOIN shop_items si ON si.id = so.item_id WHERE so.user_id = ? AND si.item_key = 'month_download_card' AND so.expires_at > NOW()", [$buyerId]);
                $cardTs = $cardExp ? strtotime((string)$cardExp) : time();
                $resTs = $accessDays > 0 ? time() + $accessDays * 86400 : null;
                $accessExpiresAt = $resTs === null ? date('Y-m-d H:i:s', $cardTs) : date('Y-m-d H:i:s', min($cardTs, $resTs));
            } else {
                $accessExpiresAt = $accessDays > 0
                    ? date('Y-m-d H:i:s', time() + $accessDays * 86400)
                    : null;
            }

            // 购买记录（有效期即「在此期间可任意下载」）
            $purchaseId = DB::insert(
                "INSERT INTO resource_purchases (resource_id, buyer_id, order_id, price_paid, expires_at) VALUES (?, ?, ?, ?, ?)",
                [$resourceId, $buyerId, $orderId, $amount, $accessExpiresAt]
            );

            // 资源销量+1
            DB::execute("UPDATE resources SET sales_count = sales_count + 1 WHERE id=?", [$resourceId]);

            DB::commit();

            // 通知卖家有新销售（兑换券订单无货币收入，不发送销售通知）
            if (!$isFree && !$useVoucher && !$useCard) {
                NotificationService::notify($sellerId, 'new_sale', [
                    'resource_id' => $resourceId,
                    'resource_title' => $r['title'],
                    'buyer_id' => $buyerId,
                    'amount' => $sellerAmount,
                ]);
            }

            return ['ok' => true, 'purchase_id' => $purchaseId, 'order_id' => $orderId, 'error' => null, 'already' => false, 'voucher' => $useVoucher, 'month_card' => $useCard];
        } catch (\Throwable $e) {
            DB::rollBack();
            return ['ok' => false, 'purchase_id' => 0, 'order_id' => 0, 'error' => $e->getMessage(), 'already' => false, 'voucher' => $useVoucher, 'month_card' => $useCard];
        }
    }
}