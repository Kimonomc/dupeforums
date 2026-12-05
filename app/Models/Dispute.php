<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class Dispute extends Model
{
    protected string $table = 'disputes';
    protected array $fillable = ['purchase_id','buyer_id','seller_id','reason','proposed_amount','status','refund_amount','admin_id','resolved_at'];

    /** 用户相关售后列表（买家或卖家） */
    public function listForUser(int $userId): array
    {
        return DB::query(
            "SELECT dp.*, r.title AS resource_title, r.id AS resource_id,
                    b.username AS buyer_name, s.username AS seller_name
             FROM disputes dp
             JOIN resource_purchases p ON p.id = dp.purchase_id
             JOIN resources r ON r.id = p.resource_id
             JOIN users b ON b.id = dp.buyer_id
             JOIN users s ON s.id = dp.seller_id
             WHERE dp.buyer_id = ? OR dp.seller_id = ?
             ORDER BY dp.created_at DESC",
            [$userId, $userId]
        );
    }

    /** 单条售后详情（含资源、买卖家、管理员、订单金额） */
    public function findWithDetail(int $id): ?array
    {
        return DB::queryOne(
            "SELECT dp.*, r.title AS resource_title, r.id AS resource_id, r.currency,
                    b.username AS buyer_name, s.username AS seller_name,
                    p.price_paid, p.order_id,
                    o.platform_fee, o.seller_amount,
                    a.username AS admin_name
             FROM disputes dp
             JOIN resource_purchases p ON p.id = dp.purchase_id
             JOIN resources r ON r.id = p.resource_id
             JOIN users b ON b.id = dp.buyer_id
             JOIN users s ON s.id = dp.seller_id
             LEFT JOIN orders o ON o.id = p.order_id
             LEFT JOIN users a ON a.id = dp.admin_id
             WHERE dp.id = ?",
            [$id]
        );
    }
}
