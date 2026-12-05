<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Core\Response;
use function App\Core\__;
use App\Models\ResourceCategory;
use App\Services\SeoService;

class CategoryController extends Controller
{
    /** 全部分类树 */
    public function index(): Response
    {
        SeoService::forRoute('categories_list', [
            'title' => __('resource.categories_title'),
            'description' => __('category.seo_description'),
            'keywords' => __('category.seo_keywords'),
        ]);
        SeoService::canonical('/categories');
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('resource.categories_title'), 'url' => '/categories'],
        ]);
        $tree = (new ResourceCategory())->tree();
        // 分类总览页统计（对应模板 .mstat 四个数字）
        $stats = [
            'resources'  => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL"),
            'versions'   => (int)DB::scalar("SELECT COUNT(*) FROM resource_versions"),
            'categories' => (int)DB::scalar("SELECT COUNT(*) FROM resource_categories"),
            'purchases'  => (int)DB::scalar("SELECT COUNT(*) FROM orders WHERE status='paid'"),
        ];
        return $this->view('resources/categories', [
            'title' => __('resource.categories_title'),
            'tree' => $tree,
            'stats' => $stats,
        ]);
    }

    /** 单个分类页（含子分类与该分类下资源） */
    public function show(string $slug): Response
    {
        $catModel = new ResourceCategory();
        $cat = $catModel->findBySlug($slug);
        if (!$cat) return $this->abort(404, __('resource.category_not_found'));

        // SEO：分类页
        $desc = $cat['description'] ?: __('category.seo_description_fallback', ['name' => $cat['name']]);
        SeoService::forEntity('category', $slug, [
            'title' => __('category.seo_title', ['name' => $cat['name']]),
            'description' => SeoService::textSummary($desc, 160),
            'keywords' => __('category.seo_keywords_template', ['name' => $cat['name']]),
            'canonical' => '/categories/' . $slug,
        ]);
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('resource.categories_title'), 'url' => '/categories'],
            ['name' => $cat['name'], 'url' => '/categories/' . $slug],
        ]);

        // 子分类
        $children = $catModel->where(['parent_id' => $cat['id']], 'sort_order');

        // 该分类及其后代下的资源：关键词搜索 + 分页（与资源市场同一套检索/翻页）
        $q = trim($this->request->query('q', ''));
        $page = max(1, (int)$this->request->query('page', 1));
        $result = (new \App\Models\Resource())->search([
            'q' => $q,
            'category_id' => (int)$cat['id'],
            'sort' => $this->request->query('sort', 'newest'),
        ], $page, 20);
        $resources = $result['data'];
        $total = (int)$result['total'];
        $totalPages = (int)$result['totalPages'];
        $page = (int)$result['page'];
        $filtered = $q !== '';

        // 分类统计（对应模板侧栏 .vf-stats；统计整个分类，不受关键词影响）
        $catIds = $catModel->descendantIds((int)$cat['id']);
        $placeholders = implode(',', array_fill(0, count($catIds), '?'));
        $statRow = DB::queryOne(
            "SELECT COUNT(*) AS res_count,
                    COUNT(DISTINCT user_id) AS authors,
                    AVG(NULLIF(rating_avg, 0)) AS avg_rating,
                    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS weekly
             FROM resources
             WHERE category_id IN ({$placeholders}) AND status='approved' AND deleted_at IS NULL",
            $catIds
        ) ?: [];
        $stats = [
            'resources'  => (int)($statRow['res_count'] ?? 0),
            'authors'    => (int)($statRow['authors'] ?? 0),
            'avg_rating' => round((float)($statRow['avg_rating'] ?? 0), 1),
            'weekly'     => (int)($statRow['weekly'] ?? 0),
        ];

        // 侧栏「分类导航」：有父级时列出同级分类，否则列出自身子分类；附带各自资源数
        $navParent = $cat['parent'] ?? null;
        $navChildren = $navParent
            ? $catModel->where(['parent_id' => $navParent['id']], 'sort_order')
            : $children;
        $countFor = function (int $cid) use ($catModel): int {
            $ids = $catModel->descendantIds($cid);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            return (int)DB::scalar(
                "SELECT COUNT(*) FROM resources WHERE category_id IN ({$ph}) AND status='approved' AND deleted_at IS NULL",
                $ids
            );
        };
        foreach ($navChildren as &$nc) {
            $nc['res_count'] = $countFor((int)$nc['id']);
        }
        unset($nc);
        if ($navParent) {
            $navParent['res_count'] = $countFor((int)$navParent['id']);
            $cat['parent'] = $navParent;
        }

        return $this->view('resources/category', [
            'title' => $cat['name'],
            'category' => $cat,
            'children' => $children,
            'navChildren' => $navChildren,
            'resources' => $resources,
            'stats' => $stats,
            'q' => $q,
            'filtered' => $filtered,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }
}
