<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class ModerationQueue extends Model
{
    protected string $table = 'moderation_queue';
    protected array $fillable = ['item_type','item_id','reason','reporter_id','status','handled_by','handled_at'];

    /** 待处理审核项列表（含举报人） */
    public function listPending(): array
    {
        return DB::query(
            "SELECT m.*, u.username AS reporter_name
             FROM moderation_queue m
             LEFT JOIN users u ON u.id = m.reporter_id
             WHERE m.status = 'pending'
             ORDER BY m.created_at DESC LIMIT 100"
        );
    }
}
