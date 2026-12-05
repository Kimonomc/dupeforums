<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class User extends Model
{
    protected string $table = 'users';
    protected bool $softDelete = true;
    protected array $fillable = ['username','email','password_hash','role','level_id','avatar','profile_bg','bio','store_id','sales_count','resources_count','posts_count','status','last_login_at','last_seen','username_changed_at'];

    public function findWithLevel($id): ?array
    {
        return DB::queryOne(
            "SELECT u.*, l.name AS level_name, l.color AS level_color, l.level_number, l.min_xp,
                    (SELECT COUNT(*) FROM user_follows WHERE followee_id = u.id) AS followers_count,
                    (SELECT COUNT(*) FROM user_follows WHERE follower_id = u.id) AS following_count,
                    (SELECT COUNT(*) FROM user_badges WHERE user_id = u.id) AS badges_count
             FROM users u
             LEFT JOIN user_levels l ON l.id = u.level_id
             WHERE u.id = ? AND u.deleted_at IS NULL",
            [$id]
        );
    }

    public function findByNameOrEmail(string $identifier): ?array
    {
        return DB::queryOne(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND deleted_at IS NULL LIMIT 1",
            [$identifier, $identifier]
        );
    }

    public function stats(int $userId): array
    {
        $sales = (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases p JOIN resources r ON r.id=p.resource_id WHERE r.user_id=?", [$userId]);
        $purchases = (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE buyer_id=?", [$userId]);
        $resources = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$userId]);
        $reviews = (int)DB::scalar("SELECT COUNT(*) FROM resource_reviews WHERE user_id=?", [$userId]);
        return compact('sales','purchases','resources','reviews');
    }
}
