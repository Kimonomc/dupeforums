<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class Notification extends Model
{
    protected string $table = 'notifications';
    protected array $fillable = ['user_id','type','data','read_at'];

    /** 用户的通知列表（最新优先） */
    public function forUser(int $userId, int $limit = 50): array
    {
        return DB::query(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
    }

    /** 用户未读通知数 */
    public function unreadCount(int $userId): int
    {
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL",
            [$userId]
        );
    }
}
