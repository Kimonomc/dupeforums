<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Core\Response;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Services\MinecraftVersionService;
use App\Services\SeoService;
use function App\Core\__;

class SearchController extends Controller
{
    /**
     * 高级搜索：关键词 + 分类 / 类型 / MC 版本 / 运行平台 / 评分 / 价格区间 / 排序 + 论坛主题。
     * （资源市场页 /resources 只保留最基本的关键词搜索）
     */
    public function index(): Response
    {
        // SEO：搜索结果页禁止收录（避免无意义结果页被索引）
        SeoService::noindex();
        SeoService::title(__('search.title'));

        $filters = [
            'q' => trim($this->request->query('q', '')),
            'category_id' => $this->request->query('category_id', ''),
            'price_type' => $this->request->query('price_type', ''),
            'is_free' => $this->request->query('is_free', ''),
            'currency' => $this->request->query('currency', ''),
            'tag' => $this->request->query('tag', ''),
            'min_price' => $this->request->query('min_price', ''),
            'max_price' => $this->request->query('max_price', ''),
            'min_rating' => $this->request->query('min_rating', ''),
            'mc_edition' => $this->request->queryArray('mc_edition', []),
            'mc_version' => $this->request->queryArray('mc_version', []),
            'mc_platform' => $this->request->queryArray('mc_platform', []),
            'sort' => $this->request->query('sort', 'newest'),
        ];
        $q = $filters['q'];
        $page = max(1, (int)$this->request->query('page', 1));

        // 是否处于检索态：有关键词，或使用了任一高级筛选
        $hasAdvanced = false;
        foreach (['category_id', 'price_type', 'is_free', 'currency', 'tag', 'min_price', 'max_price', 'min_rating', 'mc_edition', 'mc_version', 'mc_platform'] as $k) {
            $v = $filters[$k] ?? '';
            if (is_array($v) ? !empty($v) : ($v !== '' && $v !== null)) { $hasAdvanced = true; break; }
        }
        $searching = $q !== '' || $hasAdvanced;

        $results = [];
        $threads = [];
        $total = 0;
        $totalPages = 1;
        if ($searching) {
            $res = (new Resource())->search($filters, $page, 20);
            $results = $res['data'];
            $total = (int)$res['total'];
            $totalPages = (int)$res['totalPages'];
            $page = (int)$res['page'];

            // 相关主题：按标题匹配论坛主题（join 作者与版块），最多 8 条
            if ($q !== '') {
                $threads = DB::query(
                    "SELECT t.id, t.title, t.slug, t.views, t.posts_count, t.created_at,
                            u.username AS author_name,
                            b.name AS board_name, b.slug AS board_slug
                     FROM threads t
                     JOIN users u ON u.id = t.user_id
                     JOIN forum_boards b ON b.id = t.board_id
                     WHERE t.deleted_at IS NULL AND t.title LIKE ?
                     ORDER BY t.last_post_at DESC, t.created_at DESC LIMIT 8",
                    ['%' . $q . '%']
                );
            }
        }

        $categories = (new ResourceCategory())->tree();
        return $this->view('search/index', [
            'title' => __('search.title'),
            'q' => $q,
            'filters' => $filters,
            'results' => $results,
            'threads' => $threads,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'searching' => $searching,
            'categories' => $categories,
            'mcPlatforms' => MinecraftVersionService::getPlatforms(),
        ]);
    }
}