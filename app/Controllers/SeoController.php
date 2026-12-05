<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Response;
use App\Services\SeoService;
use function App\Core\__;

/**
 * SEO 前端输出控制器：sitemap 索引 / sitemap 分页 / robots.txt / 主动推送
 *
 * 路由：
 *   GET /sitemap.xml            - 站点地图索引（sitemapindex）
 *   GET /sitemap-{slug}.xml     - 站点地图分页（urlset），slug 形如 static / resources-1 / threads-2
 *   GET /robots.txt             - 爬虫规则
 *   POST /admin/seo/ping        - 主动推送搜索引擎（后台触发）
 */
class SeoController extends Controller
{
    /** 单个 sitemap 文件最大 URL 数（保守值，远低于 50000 上限） */
    private const PER_PAGE = 1000;

    /** sitemap 数据源定义：type => [label, route_builder, query, ...] */
    private static function sources(): array
    {
        return [
            'static'     => ['label' => __('seo.static_pages'),         'paged' => false],
            'resources'  => ['label' => __('seo.resource_detail'),     'paged' => true],
            'categories' => ['label' => __('seo.resource_category'),   'paged' => false],
            'boards'     => ['label' => __('seo.forum_board'),         'paged' => false],
            'threads'    => ['label' => __('seo.forum_thread'),        'paged' => true],
            'stores'     => ['label' => __('seo.store_home'),          'paged' => false],
            'users'      => ['label' => __('seo.user_profile'),        'paged' => true],
        ];
    }

    // ===================== sitemap 索引 =====================

    /** GET /sitemap.xml —— 输出 sitemapindex，列出全部子 sitemap */
    public function sitemap(): Response
    {
        if (!SeoService::g('seo_sitemap_enabled', '1')) {
            return $this->abort(404, 'sitemap disabled');
        }

        $base = self::baseUrl();
        $index = [];
        $today = date('Y-m-d');

        foreach (self::sources() as $type => $cfg) {
            $pages = $cfg['paged'] ? $this->pageCount($type) : 1;
            for ($p = 1; $p <= $pages; $p++) {
                $slug = $cfg['paged'] ? "{$type}-{$p}" : $type;
                $index[] = [
                    'loc'     => $base . '/sitemap-' . $slug . '.xml',
                    'lastmod' => $today,
                ];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($index as $item) {
            $xml .= '  <sitemap>' . "\n";
            $xml .= '    <loc>' . self::xmlEsc($item['loc']) . '</loc>' . "\n";
            $xml .= '    <lastmod>' . $item['lastmod'] . '</lastmod>' . "\n";
            $xml .= '  </sitemap>' . "\n";
        }
        $xml .= '</sitemapindex>' . "\n";

        return $this->xmlResponse($xml);
    }

    // ===================== sitemap 分页 =====================

    /** GET /sitemap-{slug}.xml —— slug = static | {type}-{page} */
    public function sitemapPage(string $slug): Response
    {
        if (!SeoService::g('seo_sitemap_enabled', '1')) {
            return $this->abort(404, 'sitemap disabled');
        }

        // 解析 slug：static / resources-1
        $sources = self::sources();
        if (isset($sources[$slug])) {
            $type = $slug;
            $page = 1;
        } elseif (preg_match('/^([a-z]+)-(\d+)$/', $slug, $m) && isset($sources[$m[1]])) {
            $type = $m[1];
            $page = (int)$m[2];
        } else {
            return $this->abort(404, 'unknown sitemap');
        }

        $urls = $this->collectUrls($type, $page);
        $base = self::baseUrl();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . self::xmlEsc($base . $u['loc']) . '</loc>' . "\n";
            if (!empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . self::xmlEsc($u['lastmod']) . '</lastmod>' . "\n";
            }
            $xml .= '    <changefreq>' . self::xmlEsc($u['changefreq'] ?? 'weekly') . '</changefreq>' . "\n";
            $xml .= '    <priority>' . self::xmlEsc($u['priority'] ?? '0.5') . '</priority>' . "\n";
            $xml .= '  </url>' . "\n";
        }
        $xml .= '</urlset>' . "\n";

        return $this->xmlResponse($xml);
    }

    // ===================== robots.txt =====================

    /** GET /robots.txt */
    public function robots(): Response
    {
        $base = self::baseUrl();
        $lines = [];
        $lines[] = 'User-agent: *';
        $lines[] = 'Allow: /';
        // 禁止收录的无意义页面
        // /search 不再在此屏蔽：搜索页自身输出 noindex,nofollow，
        // 而 WebSite.potentialAction 的搜索框要求该地址可被抓取
        $lines[] = 'Disallow: /login';
        $lines[] = 'Disallow: /register';
        $lines[] = 'Disallow: /wallet';
        $lines[] = 'Disallow: /orders';
        $lines[] = 'Disallow: /settings';
        $lines[] = 'Disallow: /messages';
        $lines[] = 'Disallow: /notifications';
        $lines[] = 'Disallow: /checkin';
        $lines[] = 'Disallow: /tasks';
        $lines[] = 'Disallow: /admin';
        $lines[] = 'Disallow: /moderator';
        $lines[] = 'Disallow: /captcha';
        $lines[] = 'Disallow: /redirect';
        $lines[] = 'Disallow: /alipay';
        $lines[] = 'Disallow: /profile';      // 私有个人主页（对他人 302 到 /member）
        $lines[] = 'Disallow: /invite';
        // /dmca 保持可抓取：它是公开政策页，已进 sitemap 与 SiteNavigationElement
        $lines[] = 'Disallow: /disputes';
        $lines[] = 'Disallow: /email';        // 邮箱验证/换绑链接
        $lines[] = 'Disallow: /logout';
        $lines[] = 'Disallow: /*/edit';
        $lines[] = 'Disallow: /*/buy';
        $lines[] = 'Disallow: /*/delete';
        $lines[] = 'Disallow: /*/destroy';
        $lines[] = '';
        // sitemap 引用
        if (SeoService::g('seo_sitemap_enabled', '1')) {
            $lines[] = 'Sitemap: ' . $base . '/sitemap.xml';
        }
        $lines[] = '';

        $text = implode("\n", $lines);
        $r = new Response();
        $r->setContent($text)->setHeader('Content-Type', 'text/plain; charset=utf-8');
        return $r;
    }

    // ===================== 主动推送（后台触发） =====================

    /** POST /admin/seo/ping —— 向 Bing IndexNow 主动推送 URL */
    public function ping(): Response
    {
        if (!Auth::check() || !Auth::isAdmin()) {
            return $this->json(['ok' => false, 'error' => __('common.no_permission')], 403);
        }

        $urls = $this->collectAllUrlsForPing();
        $base = self::baseUrl();
        $fullUrls = array_map(fn($u) => $base . $u, $urls);

        $results = [];

        // 1. Bing IndexNow（无需密钥即可提交，但建议带 key）
        $indexNowKey = SeoService::g('seo_indexnow_key');
        if ($indexNowKey === '') {
            // 自动生成一个固定 key 并保存，便于在站点根目录放验证文件
            $indexNowKey = substr(bin2hex(random_bytes(8)), 0, 16);
            self::saveSetting('seo_indexnow_key', $indexNowKey);
        }
        $results['indexnow'] = self::pingIndexNow($fullUrls, $indexNowKey, $base);

        // 2. 百度普通收录（需要 token，配置后启用）
        $baiduToken = SeoService::g('seo_baidu_push_token');
        if ($baiduToken !== '') {
            $results['baidu'] = self::pingBaidu($fullUrls, $baiduToken);
        }

        // 3. Google - 无主动推送 API（需用 Indexing API 且验证站点），这里只报告 sitemap 提交地址
        $results['google'] = [
            'ok' => true,
            'message' => __('seo.google_search_console_hint', ['url' => $base . '/sitemap.xml']),
        ];

        return $this->json(['ok' => true, 'results' => $results, 'url_count' => count($fullUrls)]);
    }

    // ===================== 数据收集 =====================

    /** 计算某 type 的分页数 */
    private function pageCount(string $type): int
    {
        $total = match ($type) {
            'resources' => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL"),
            'threads'   => (int)DB::scalar("SELECT COUNT(*) FROM threads WHERE deleted_at IS NULL"),
            'users'     => (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
            default     => 0,
        };
        return max(1, (int)ceil($total / self::PER_PAGE));
    }

    /** 收集某 type 某 page 的 URL 列表 */
    private function collectUrls(string $type, int $page): array
    {
        return match ($type) {
            'static'     => $this->staticUrls(),
            'resources'  => $this->resourceUrls($page),
            'categories' => $this->categoryUrls(),
            'boards'     => $this->boardUrls(),
            'threads'    => $this->threadUrls($page),
            'users'      => $this->userUrls($page),
            default      => [],
        };
    }

    /** 静态页面 URL（合并 seo_meta 中 include_in_sitemap=1 的覆盖） */
    private function staticUrls(): array
    {
        $urls = [];
        // 从 SeoService::staticPages() 获取基础列表
        foreach (SeoService::staticPages() as $p) {
            // 查询是否有 DB 覆盖（robots / include_in_sitemap / priority / changefreq）
            $row = null;
            try {
                $row = DB::queryOne(
                    "SELECT robots, include_in_sitemap, priority, changefreq FROM seo_meta WHERE route_key=? LIMIT 1",
                    ['static:' . $p['path']]
                );
            } catch (\Throwable $e) {}

            $include = $row ? (int)$row['include_in_sitemap'] : 1;
            if (!$include) continue;
            $robots = $row ? $row['robots'] : '';
            if (str_contains((string)$robots, 'noindex')) continue;

            $urls[] = [
                'loc'        => $p['path'],
                'changefreq' => $row['changefreq'] ?? $p['changefreq'],
                'priority'   => $row ? (string)$row['priority'] : (string)$p['priority'],
            ];
        }
        return $urls;
    }

    private function resourceUrls(int $page): array
    {
        $offset = ($page - 1) * self::PER_PAGE;
        $rows = DB::query(
            "SELECT id, slug, updated_at FROM resources
             WHERE status='approved' AND deleted_at IS NULL
             ORDER BY id ASC LIMIT " . self::PER_PAGE . " OFFSET " . $offset
        );
        return array_map(function ($r) {
            // SEO 友好 URL：/resources/{slug}.{id}
            $slug = \App\Core\resource_slug_normalize((string)($r['slug'] ?? ''));
            $path = '/resources/' . ($slug !== '' ? $slug . '.' : '') . (int)$r['id'];
            return [
                'loc'        => $path,
                'lastmod'    => substr((string)$r['updated_at'], 0, 10),
                'changefreq' => 'weekly',
                'priority'   => '0.7',
            ];
        }, $rows);
    }

    private function categoryUrls(): array
    {
        $rows = DB::query("SELECT slug, type FROM resource_categories ORDER BY id ASC");
        return array_map(fn($r) => [
            'loc'        => '/categories/' . $r['slug'],
            'changefreq' => 'weekly',
            'priority'   => '0.6',
        ], $rows);
    }

    private function boardUrls(): array
    {
        $rows = DB::query("SELECT slug FROM forum_boards ORDER BY id ASC");
        return array_map(fn($r) => [
            'loc'        => '/forums/boards/' . $r['slug'],
            'changefreq' => 'hourly',
            'priority'   => '0.6',
        ], $rows);
    }

    private function threadUrls(int $page): array
    {
        $offset = ($page - 1) * self::PER_PAGE;
        $rows = DB::query(
            "SELECT id, slug, last_post_at, updated_at FROM threads
             WHERE deleted_at IS NULL
             ORDER BY id ASC LIMIT " . self::PER_PAGE . " OFFSET " . $offset
        );
        return array_map(function ($r) {
            $mod = $r['last_post_at'] ?: $r['updated_at'];
            // SEO 友好 URL：/forums/threads/{slug}.{id}
            $slug = \App\Core\resource_slug_normalize((string)($r['slug'] ?? ''));
            $path = '/forums/threads/' . ($slug !== '' ? $slug . '.' : '') . (int)$r['id'];
            return [
                'loc'        => $path,
                'lastmod'    => substr((string)$mod, 0, 10),
                'changefreq' => 'daily',
                'priority'   => '0.5',
            ];
        }, $rows);
    }

    private function userUrls(int $page): array
    {
        $offset = ($page - 1) * self::PER_PAGE;
        $rows = DB::query(
            "SELECT id FROM users WHERE deleted_at IS NULL ORDER BY id ASC LIMIT " . self::PER_PAGE . " OFFSET " . $offset
        );
        return array_map(fn($r) => [
            'loc'        => '/member/' . (int)$r['id'],
            'changefreq' => 'weekly',
            'priority'   => '0.3',
        ], $rows);
    }

    /** 收集所有 URL（用于主动推送，限制数量避免超时） */
    private function collectAllUrlsForPing(): array
    {
        $urls = [];
        foreach (SeoService::staticPages() as $p) {
            $urls[] = $p['path'];
        }
        // 推送最近 200 个资源
        $rows = DB::query(
            "SELECT id, slug FROM resources WHERE status='approved' AND deleted_at IS NULL ORDER BY updated_at DESC LIMIT 200"
        );
        foreach ($rows as $r) {
            $slug = \App\Core\resource_slug_normalize((string)($r['slug'] ?? ''));
            $urls[] = '/resources/' . ($slug !== '' ? $slug . '.' : '') . (int)$r['id'];
        }
        // 最近 100 个主题
        $rows = DB::query("SELECT id, slug FROM threads WHERE deleted_at IS NULL ORDER BY last_post_at DESC LIMIT 100");
        foreach ($rows as $r) {
            $slug = \App\Core\resource_slug_normalize((string)($r['slug'] ?? ''));
            $urls[] = '/forums/threads/' . ($slug !== '' ? $slug . '.' : '') . (int)$r['id'];
        }
        return $urls;
    }

    // ===================== 推送实现 =====================

    /** IndexNow 协议（Bing/Yandex/Naver 共用） */
    private static function pingIndexNow(array $urls, string $key, string $base): array
    {
        if (empty($urls)) return ['ok' => false, 'error' => 'no urls'];
        $payload = [
            'host'    => parse_url($base, PHP_URL_HOST),
            'key'     => $key,
            'keyLocation' => $base . '/' . $key . '.txt',
            'urlList' => array_slice($urls, 0, 10000),
        ];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init('https://api.indexnow.org/IndexNow');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) return ['ok' => false, 'error' => $err];
        // IndexNow 成功返回 200，已受理返回 202
        return ['ok' => ($code === 200 || $code === 202), 'http_code' => $code, 'response' => substr((string)$resp, 0, 500)];
    }

    /** 百度普通收录推送 */
    private static function pingBaidu(array $urls, string $token): array
    {
        if (empty($urls)) return ['ok' => false, 'error' => 'no urls'];
        $host = parse_url(self::baseUrl(), PHP_URL_HOST);
        // token 格式: site_url | token，这里约定 token 字段直接是百度接口 token，site 取 host
        $endpoint = 'http://data.zz.baidu.com/urls?site=' . urlencode($host) . '&token=' . urlencode($token);
        $body = implode("\n", array_slice($urls, 0, 2000));

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: text/plain'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) return ['ok' => false, 'error' => $err];
        $data = json_decode((string)$resp, true);
        $ok = isset($data['success']) && $data['success'] > 0;
        return ['ok' => $ok, 'http_code' => $code, 'response' => $data ?: substr((string)$resp, 0, 500)];
    }

    // ===================== 工具 =====================

    private function xmlResponse(string $xml): Response
    {
        $r = new Response();
        $r->setContent($xml)->setHeader('Content-Type', 'application/xml; charset=utf-8');
        return $r;
    }

    /** 获取站点根 URL（带 scheme + host，无尾斜杠） */
    private static function baseUrl(): string
    {
        $base = function_exists('env') ? (env('APP_URL') ?: '') : '';
        return rtrim($base, '/');
    }

    private static function xmlEsc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function saveSetting(string $key, string $value): void
    {
        try {
            DB::execute(
                "INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)",
                [$key, $value]
            );
        } catch (\Throwable $e) {}
    }
}
