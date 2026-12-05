<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class ResourceCategory extends Model
{
    protected string $table = 'resource_categories';
    protected array $fillable = ['parent_id','name','slug','type','description','sort_order'];

    /** 一级分类列表（带各自子分类） */
    public function tree(): array
    {
        $roots = DB::query("SELECT * FROM resource_categories WHERE parent_id IS NULL ORDER BY sort_order");
        foreach ($roots as &$root) {
            $root['children'] = DB::query(
                "SELECT * FROM resource_categories WHERE parent_id=? ORDER BY sort_order",
                [$root['id']]
            );
            foreach ($root['children'] as &$child) {
                $childIds = $this->descendantIds((int)$child['id']);
                $placeholders = implode(',', array_fill(0, count($childIds), '?'));
                $child['res_count'] = (int)DB::scalar(
                    "SELECT COUNT(*) FROM resources WHERE category_id IN ({$placeholders}) AND status='approved' AND deleted_at IS NULL",
                    $childIds
                );
                // 第三层：子分类下的孙分类（如 服务端插件 -> 冒险/装饰/经济…）
                $child['children'] = DB::query(
                    "SELECT * FROM resource_categories WHERE parent_id=? ORDER BY sort_order",
                    [$child['id']]
                );
                foreach ($child['children'] as &$grand) {
                    $grand['res_count'] = (int)DB::scalar(
                        "SELECT COUNT(*) FROM resources WHERE category_id=? AND status='approved' AND deleted_at IS NULL",
                        [$grand['id']]
                    );
                }
                unset($grand);
            }
            $rootIds = $this->descendantIds((int)$root['id']);
            $placeholders = implode(',', array_fill(0, count($rootIds), '?'));
            $root['res_count'] = (int)DB::scalar(
                "SELECT COUNT(*) FROM resources WHERE category_id IN ({$placeholders}) AND status='approved' AND deleted_at IS NULL",
                $rootIds
            );
        }
        return $roots;
    }

    /** 按 slug 查分类（含父级） */
    public function findBySlug(string $slug): ?array
    {
        $cat = DB::queryOne("SELECT * FROM resource_categories WHERE slug=?", [$slug]);
        if (!$cat) return null;
        if ($cat['parent_id']) {
            $cat['parent'] = DB::queryOne("SELECT * FROM resource_categories WHERE id=?", [$cat['parent_id']]);
        }
        return $cat;
    }

    /** 获取某分类及其所有后代 ID（用于查询资源） */
    public function descendantIds(int $catId): array
    {
        $ids = [$catId];
        $children = DB::query("SELECT id FROM resource_categories WHERE parent_id=?", [$catId]);
        foreach ($children as $c) {
            $ids = array_merge($ids, $this->descendantIds((int)$c['id']));
        }
        return $ids;
    }
}
