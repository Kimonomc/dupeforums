<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Core\Response;
use App\Models\ResourceCategory;
use App\Services\SeoService;
use function App\Core\{__, url};

class HomeController extends Controller
{
    /** 首页：展示最新资源、热门分类、站点公告 */
    public function index(): Response
    {
        // SEO：首页
        SeoService::forRoute('home', [
            'title' => __('home.seo_title'),
            'description' => __('home.seo_description'),
            'keywords' => __('home.seo_keywords'),
        ]);
        SeoService::canonical('/');
        // 结构化数据：WebSite + Organization
        $siteUrl = SeoService::absoluteUrl('/');
        SeoService::jsonLd([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => SeoService::g('seo_site_name') ?: env('APP_NAME'),
            'url' => $siteUrl,
            'description' => SeoService::g('seo_default_description'),
            'inLanguage' => 'zh-CN',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => SeoService::absoluteUrl('/search?q={search_term_string}'),
                'query-input' => 'required name=search_term_string',
            ],
        ]);
        SeoService::jsonLd([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => env('APP_NAME'),
            'url' => $siteUrl,
            // Google 要求 Organization logo 为方形且 ≥112px（原先是 16×16 的物品贴图，会被判无效）
            'logo' => SeoService::absoluteUrl('/assets/logo-512.png'),
            'image' => SeoService::absoluteUrl('/assets/logo-512.png'),
        ]);
        // 站点导航结构化数据（帮助搜索引擎理解网站板块结构）
        SeoService::jsonLd([
            '@context' => 'https://schema.org',
            '@type' => 'SiteNavigationElement',
            'name' => __('home.site_navigation'),
            // 只声明游客可直接访问（返回 200）的版块：
            // /tasks、/checkin 需登录（游客 302 到登录页），/stores 无列表页（404），
            // 声明这些地址会让 Google 无法把它们当作站点结构，反而削弱 sitelinks 的采纳
            'hasPart' => [
                ['@type' => 'WebPage', 'name' => __('nav.resources'), 'url' => SeoService::absoluteUrl('/resources')],
                ['@type' => 'WebPage', 'name' => __('nav.categories'), 'url' => SeoService::absoluteUrl('/categories')],
                ['@type' => 'WebPage', 'name' => __('nav.forums'), 'url' => SeoService::absoluteUrl('/forums')],
                ['@type' => 'WebPage', 'name' => __('nav.members'), 'url' => SeoService::absoluteUrl('/members')],
                ['@type' => 'WebPage', 'name' => __('nav.badges'), 'url' => SeoService::absoluteUrl('/badges')],
                ['@type' => 'WebPage', 'name' => __('nav.ranks'), 'url' => SeoService::absoluteUrl('/ranks')],
                ['@type' => 'WebPage', 'name' => 'DMCA', 'url' => SeoService::absoluteUrl('/dmca')],
            ],
        ]);

        // 最新已上架资源
        $latest = DB::query(
            "SELECT r.*, u.username AS author_name
             FROM resources r
             JOIN users u ON u.id = r.user_id
             WHERE r.status = 'approved' AND r.deleted_at IS NULL
             ORDER BY r.created_at DESC LIMIT 8"
        );

        // 热门资源（按销量）
        $popular = DB::query(
            "SELECT r.*, u.username AS author_name
             FROM resources r
             JOIN users u ON u.id = r.user_id
             WHERE r.status = 'approved' AND r.deleted_at IS NULL AND r.sales_count > 0
             ORDER BY r.sales_count DESC LIMIT 4"
        );

        // 近期更新（按最新版本时间排序）
        $recentUpdates = DB::query(
            "SELECT r.*, u.username AS author_name,
                    (SELECT MAX(created_at) FROM resource_versions rv WHERE rv.resource_id = r.id) AS last_update_at
             FROM resources r
             JOIN users u ON u.id = r.user_id
             WHERE r.status = 'approved' AND r.deleted_at IS NULL
             ORDER BY last_update_at DESC LIMIT 4"
        );

        // 资源库精选：服务端插件板块内销量靠前的资源（首页「资源库精选」区块）
        $featured = DB::query(
            "SELECT r.*, u.username AS author_name
             FROM resources r
             JOIN users u ON u.id = r.user_id
             JOIN resource_categories c ON c.id = r.category_id
             WHERE r.status = 'approved' AND r.deleted_at IS NULL AND c.slug = 'minecraft-plugins'
             ORDER BY r.sales_count DESC, r.created_at DESC LIMIT 8"
        );
        if (empty($featured)) {
            $featured = DB::query(
                "SELECT r.*, u.username AS author_name
                 FROM resources r
                 JOIN users u ON u.id = r.user_id
                 WHERE r.status = 'approved' AND r.deleted_at IS NULL
                 ORDER BY r.created_at DESC LIMIT 8"
            );
        }

        $catModel = new ResourceCategory();
        $categories = $catModel->tree();

        // 论坛推荐帖子（优先精华，其次按热度排序，取4个）
        $hotThreads = DB::query(
            "SELECT t.id, t.title, t.slug, t.views, t.posts_count, t.is_featured,
                    t.created_at, t.last_post_at,
                    u.username AS author_name,
                    b.name AS board_name, b.slug AS board_slug,
                    (SELECT LEFT(p.body, 120) FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL ORDER BY p.is_first DESC, p.created_at ASC LIMIT 1) AS excerpt,
                    (SELECT SUBSTRING_INDEX(SUBSTRING_INDEX(REGEXP_SUBSTR(p.body, 'src=\"[^\"]+\"'), '\"', 2), '\"', -1)
                     FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL AND p.body LIKE '%src=\"%'
                     ORDER BY p.is_first DESC, p.created_at ASC LIMIT 1) AS first_image
             FROM threads t
             JOIN users u ON u.id = t.user_id
             JOIN forum_boards b ON b.id = t.board_id
             WHERE t.deleted_at IS NULL
             ORDER BY (t.is_featured * 10 + t.posts_count * 2 + t.views / 50) DESC, t.last_post_at DESC
             LIMIT 4"
        );

        // 站点公告
        $notice = DB::scalar("SELECT `value` FROM settings WHERE `key`='site_notice'") ?: '';

        // 首页统计（hero 数字）
        $stats = [
            'resources' => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL"),
            'users'     => (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
            'versions'  => (int)DB::scalar("SELECT COUNT(*) FROM resource_versions"),
            'purchases' => (int)DB::scalar("SELECT COUNT(*) FROM orders WHERE status='paid'"),
        ];

        // 上传激励计划：累计/昨日结算与收益榜
        $incentive = [
            'total_iron' => (int)DB::scalar("SELECT COALESCE(SUM(total_iron),0) FROM incentive_settlements"),
            'resources' => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL AND (currency='iron' OR is_free=1)"),
            'yesterday' => (int)DB::scalar("SELECT COALESCE(SUM(total_iron),0) FROM incentive_settlements WHERE settle_date=?", [date('Y-m-d', strtotime('-1 day'))]),
            'top' => DB::query("SELECT s.resource_id, r.title, SUM(s.total_iron) AS earned FROM incentive_settlements s JOIN resources r ON r.id=s.resource_id WHERE s.total_iron>0 GROUP BY s.resource_id, r.title ORDER BY earned DESC LIMIT 3"),
        ];
        return $this->view('home/index', [
            'title' => __('home.title'),
            'latest' => $latest,
            'popular' => $popular,
            'recentUpdates' => $recentUpdates,
            'featured' => $featured,
            'categories' => $categories,
            'hotThreads' => $hotThreads,
            'notice' => $notice,
            'stats' => $stats,
            'incentive' => $incentive,
        ]);
    }

    /** 等级与权限说明页 */
    public function ranks(): Response
    {
        return $this->view('home/ranks', [
            'title' => __('ranks.title'),
        ]);
    }

    /**
     * 系统信息页（公开）：站点基本信息、内容统计、运行环境与版权声明。
     * 版本号只暴露到「主版本.次版本」，避免公开精确补丁号带来的指纹风险。
     */
    public function system(): Response
    {
        $stats = [
            'users'      => (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
            'resources'  => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL"),
            'categories' => (int)DB::scalar("SELECT COUNT(*) FROM resource_categories"),
            'threads'    => (int)DB::scalar("SELECT COUNT(*) FROM threads WHERE deleted_at IS NULL"),
            'posts'      => (int)DB::scalar("SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL"),
            'versions'   => (int)DB::scalar("SELECT COUNT(*) FROM resource_versions"),
        ];

        $mysqlFull = (string)DB::scalar("SELECT VERSION()");
        $env = [
            'web'   => 'nginx',
            'php'   => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            'mysql' => implode('.', array_slice(explode('.', $mysqlFull), 0, 2)),
            'os'    => php_uname('s') . ' ' . php_uname('m'),
        ];

        return $this->view('system/index', [
            'title'      => __('system.title'),
            'stats'      => $stats,
            'env'        => $env,
            'timezone'   => date_default_timezone_get(),
            'serverTime' => date('Y-m-d H:i:s'),
            'siteUrl'    => url('/'),
        ]);
    }

    /** 漏洞赏金范围页（公开）：说明测试范围、规则与报告方式 */
    public function security(): Response
    {
        return $this->view('security/index', [
            'title' => __('bounty.title'),
        ]);
    }
}
