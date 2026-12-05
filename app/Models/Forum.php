<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class Forum extends Model
{
    protected string $table = 'forums';
    protected array $fillable = ['name', 'slug', 'sort_order'];

    /** 列出所有分区，附带板块数与每个分区下的板块列表 */
    public function allWithBoards(): array
    {
        $forums = DB::query(
            "SELECT f.*, (SELECT COUNT(*) FROM forum_boards b WHERE b.forum_id=f.id) AS boards_count
             FROM forums f ORDER BY f.sort_order"
        );

        foreach ($forums as &$forum) {
            $forum['boards'] = DB::query(
                "SELECT b.*, (SELECT COUNT(*) FROM threads t WHERE t.board_id=b.id AND t.deleted_at IS NULL) AS topics_count
                 FROM forum_boards b WHERE b.forum_id=? ORDER BY b.sort_order",
                [$forum['id']]
            );
        }
        unset($forum);

        return $forums;
    }
}
