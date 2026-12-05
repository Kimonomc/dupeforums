<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class Thread extends Model
{
    protected string $table = 'threads';
    protected bool $softDelete = true;
    protected array $fillable = ['board_id', 'user_id', 'title', 'slug', 'views', 'posts_count', 'is_sticky', 'is_locked', 'is_featured', 'last_post_at', 'last_post_user_id'];

    /** 主题详情（含板块、分区、作者） */
    public function findDetail(int $id): ?array
    {
        return DB::queryOne(
            "SELECT t.*, b.name AS board_name, b.slug AS board_slug, f.name AS forum_name, f.slug AS forum_slug,
                    u.username AS author_name, u.avatar AS author_avatar
             FROM threads t
             JOIN forum_boards b ON b.id = t.board_id
             JOIN forums f ON f.id = b.forum_id
             JOIN users u ON u.id = t.user_id
             WHERE t.id = ? AND t.deleted_at IS NULL",
            [$id]
        );
    }

    /** 主题下的帖子分页列表（含作者详情：等级、注册时间、发帖数、金锭、徽章） */
    public function posts(int $threadId, int $page, int $perPage): array
    {
        $total = (int)DB::scalar(
            "SELECT COUNT(*) FROM posts WHERE thread_id=? AND deleted_at IS NULL",
            [$threadId]
        );
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $rows = DB::query(
            "SELECT p.*,
                    u.username AS author_name, u.avatar AS author_avatar, u.role AS author_role,
                    u.created_at AS author_created_at, u.posts_count AS author_posts_count,
                    u.iron_balance AS author_iron_balance,
                    l.name AS author_level_name, l.level_number AS author_level_number, l.color AS author_level_color,
                    COALESCE(w.balance, 0) AS author_balance,
                    (SELECT COUNT(*) FROM forum_moderators fm WHERE fm.user_id=u.id AND fm.board_id=t.board_id) AS author_is_board_mod
             FROM posts p
             JOIN users u ON u.id = p.user_id
             JOIN threads t ON t.id = p.thread_id
             LEFT JOIN user_levels l ON l.id = u.level_id
             LEFT JOIN wallets w ON w.user_id = u.id
             WHERE p.thread_id = ? AND p.deleted_at IS NULL
             ORDER BY p.is_first DESC, p.created_at ASC
             LIMIT {$perPage} OFFSET {$offset}",
            [$threadId]
        );

        // 加载每位作者的徽章（最多展示9个）+ 当前用户是否已点赞
        $meId = \App\Core\Auth::id();
        $likedByMe = [];
        if (!empty($rows) && $meId !== null) {
            $postIds = array_map(fn($r) => (int)$r['id'], $rows);
            $ph = implode(',', array_fill(0, count($postIds), '?'));
            $likedRows = DB::query(
                "SELECT post_id FROM post_likes WHERE user_id=? AND post_id IN ({$ph})",
                array_merge([$meId], $postIds)
            );
            foreach ($likedRows as $lr) {
                $likedByMe[(int)$lr['post_id']] = true;
            }
        }

        // 批量加载每个帖子的附件
        $attachmentsByPost = [];
        if (!empty($rows)) {
            $postIds = array_map(fn($r) => (int)$r['id'], $rows);
            $ph = implode(',', array_fill(0, count($postIds), '?'));
            $atts = DB::query(
                "SELECT id, post_id, user_id, filename, file_path, file_size, mime_type, downloads, is_free, price, currency, sales_count
                 FROM post_attachments WHERE post_id IN ({$ph}) ORDER BY id",
                $postIds
            );
            foreach ($atts as $a) {
                $attachmentsByPost[(int)$a['post_id']][] = $a;
            }
        }

        // 批量加载作者徽章（最多9个，按 awarded_at 倒序）
        $authorBadges = [];
        if (!empty($rows)) {
            $userIds = array_values(array_unique(array_map(fn($r) => (int)$r['user_id'], $rows)));
            if (!empty($userIds)) {
                $ph = implode(',', array_fill(0, count($userIds), '?'));
                $badgeRows = DB::query(
                    "SELECT ub.user_id, b.id, b.code, b.name, b.icon, b.description
                     FROM user_badges ub
                     JOIN badges b ON b.id = ub.badge_id
                     WHERE ub.user_id IN ({$ph})
                     ORDER BY ub.user_id, ub.awarded_at DESC",
                    $userIds
                );
                foreach ($badgeRows as $br) {
                    $uid = (int)$br['user_id'];
                    if (isset($authorBadges[$uid]) && count($authorBadges[$uid]) >= 9) continue;
                    $authorBadges[$uid][] = $br;
                }
            }
        }

        // 合并到每个帖子
        foreach ($rows as &$r) {
            $uid = (int)$r['user_id'];
            $pid = (int)$r['id'];
            $r['author_badges'] = array_slice($authorBadges[$uid] ?? [], 0, 9);
            $r['liked_by_me'] = isset($likedByMe[$pid]);
            $r['attachments'] = $attachmentsByPost[$pid] ?? [];
        }
        unset($r);

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages];
    }

    /** 浏览量 +1 */
    public function incrementViews(int $threadId): void
    {
        DB::execute("UPDATE threads SET views = views + 1 WHERE id = ?", [$threadId]);
    }

    /**
     * 推荐主题：优先取加精 / 高回复 / 高浏览的活跃主题（近 30 天）。
     * 算法：is_featured*5 + 回复数 + 浏览数/50 排序，取前 N。
     */
    public function recommended(int $limit = 6): array
    {
        return DB::query(
            "SELECT t.id, t.title, t.slug, t.views, t.posts_count, t.is_featured, t.is_sticky,
                    t.created_at, t.last_post_at, t.board_id,
                    u.username AS author_name, u.avatar AS author_avatar, u.role AS author_role,
                    b.name AS board_name, b.slug AS board_slug,
                    (SELECT COUNT(*) FROM forum_moderators fm WHERE fm.user_id=t.user_id AND fm.board_id=t.board_id) AS author_is_board_mod,
                    (SELECT SUBSTRING_INDEX(SUBSTRING_INDEX(REGEXP_SUBSTR(p.body, 'src=\"[^\"]+\"'), '\"', 2), '\"', -1)
                     FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL AND p.body LIKE '%src=\"%'
                     ORDER BY p.is_first DESC, p.created_at ASC LIMIT 1) AS first_image
             FROM threads t
             JOIN users u ON u.id = t.user_id
             JOIN forum_boards b ON b.id = t.board_id
             WHERE t.deleted_at IS NULL
               AND t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             ORDER BY (t.is_featured * 5 + t.posts_count + t.views / 50) DESC, t.last_post_at DESC
             LIMIT {$limit}"
        );
    }

    /** 最新主题（按发表时间倒序） */
    public function latest(int $limit = 6): array
    {
        return DB::query(
            "SELECT t.id, t.title, t.slug, t.views, t.posts_count, t.is_featured, t.is_sticky,
                    t.created_at, t.last_post_at, t.board_id,
                    u.username AS author_name, u.avatar AS author_avatar, u.role AS author_role,
                    b.name AS board_name, b.slug AS board_slug,
                    (SELECT COUNT(*) FROM forum_moderators fm WHERE fm.user_id=t.user_id AND fm.board_id=t.board_id) AS author_is_board_mod,
                    (SELECT SUBSTRING_INDEX(SUBSTRING_INDEX(REGEXP_SUBSTR(p.body, 'src=\"[^\"]+\"'), '\"', 2), '\"', -1)
                     FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL AND p.body LIKE '%src=\"%'
                     ORDER BY p.is_first DESC, p.created_at ASC LIMIT 1) AS first_image
             FROM threads t
             JOIN users u ON u.id = t.user_id
             JOIN forum_boards b ON b.id = t.board_id
             WHERE t.deleted_at IS NULL
             ORDER BY t.created_at DESC
             LIMIT {$limit}"
        );
    }
}
