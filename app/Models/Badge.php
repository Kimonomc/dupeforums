<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class Badge extends Model
{
    protected string $table = 'badges';
    protected array $fillable = ['code','name','description','icon','auto_rule'];

    public function userBadges(int $userId): array
    {
        return DB::query(
            "SELECT b.*, ub.awarded_at FROM badges b
             JOIN user_badges ub ON ub.badge_id = b.id
             WHERE ub.user_id = ?
             ORDER BY ub.awarded_at DESC",
            [$userId]
        );
    }

    public function award(int $userId, int $badgeId): bool
    {
        try {
            DB::execute(
                "INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)",
                [$userId, $badgeId]
            );
            return true;
        } catch (\PDOException $e) {
            return false;
        }
    }
}
