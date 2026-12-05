<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class ForumBoard extends Model
{
    protected string $table = 'forum_boards';
    protected array $fillable = ['forum_id', 'name', 'slug', 'description', 'topics_count', 'posts_count', 'sort_order'];

    /** 按 slug 查询板块，附带所属分区信息 */
    public function findBySlug(string $slug): ?array
    {
        return DB::queryOne(
            "SELECT b.*, f.name AS forum_name, f.slug AS forum_slug
             FROM forum_boards b JOIN forums f ON f.id=b.forum_id
             WHERE b.slug=?",
            [$slug]
        );
    }

    /** 板块下的主题分页列表 */
    public function threads(int $boardId, int $page, int $perPage): array
    {
        $total = (int)DB::scalar(
            "SELECT COUNT(*) FROM threads WHERE board_id=? AND deleted_at IS NULL",
            [$boardId]
        );
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $rows = DB::query(
            "SELECT t.*, u.username AS author_name, u.avatar AS author_avatar, u.role AS author_role,
                    lp.username AS last_post_name,
                    l.level_number AS author_level_number,
                    (SELECT COUNT(*) FROM forum_moderators fm WHERE fm.user_id=t.user_id AND fm.board_id=t.board_id) AS author_is_board_mod
             FROM threads t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN users lp ON lp.id = t.last_post_user_id
             LEFT JOIN user_levels l ON l.id = u.level_id
             WHERE t.board_id = ? AND t.deleted_at IS NULL
             ORDER BY t.is_sticky DESC, t.last_post_at DESC, t.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            [$boardId]
        );

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages];
    }
}
