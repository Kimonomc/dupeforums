<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class UserFollow extends Model
{
    protected string $table = 'user_follows';
    protected array $fillable = ['follower_id','followee_id'];

    public function isFollowing(int $followerId, int $followeeId): bool
    {
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM user_follows WHERE follower_id=? AND followee_id=?",
            [$followerId, $followeeId]
        ) > 0;
    }

    public function followers(int $userId): array
    {
        return DB::query(
            "SELECT u.id, u.username, u.avatar, uf.created_at
             FROM user_follows uf JOIN users u ON u.id = uf.follower_id
             WHERE uf.followee_id = ? AND u.deleted_at IS NULL
             ORDER BY uf.created_at DESC",
            [$userId]
        );
    }

    public function following(int $userId): array
    {
        return DB::query(
            "SELECT u.id, u.username, u.avatar, uf.created_at
             FROM user_follows uf JOIN users u ON u.id = uf.followee_id
             WHERE uf.follower_id = ? AND u.deleted_at IS NULL
             ORDER BY uf.created_at DESC",
            [$userId]
        );
    }
}
