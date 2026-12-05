<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class ResourceTag extends Model
{
    protected string $table = 'resource_tags';
    protected array $fillable = ['name','slug'];

    /** 同步资源标签：传入标签名数组，自动创建缺失的并绑定 */
    public function syncForResource(int $resourceId, array $tagNames): void
    {
        DB::execute("DELETE FROM resource_tag_map WHERE resource_id=?", [$resourceId]);
        $tagNames = array_filter(array_map('trim', $tagNames), fn($t) => $t !== '');
        $tagNames = array_unique($tagNames);
        foreach ($tagNames as $name) {
            $slug = $this->slugify($name);
            $tag = DB::queryOne("SELECT id FROM resource_tags WHERE slug=?", [$slug]);
            if (!$tag) {
                $tagId = DB::insert("INSERT INTO resource_tags (name, slug) VALUES (?, ?)", [$name, $slug]);
            } else {
                $tagId = (int)$tag['id'];
            }
            DB::execute("INSERT IGNORE INTO resource_tag_map (resource_id, tag_id) VALUES (?, ?)", [$resourceId, $tagId]);
        }
    }

    public function forResource(int $resourceId): array
    {
        return DB::query(
            "SELECT t.* FROM resource_tags t
             JOIN resource_tag_map m ON m.tag_id = t.id
             WHERE m.resource_id=?",
            [$resourceId]
        );
    }

    private function slugify(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9\x{4e00}-\x{9fa5}]+/u', '-', $slug);
        return trim($slug, '-');
    }
}
