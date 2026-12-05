<?php
namespace App\Services;

use App\Core\DB;

/**
 * SEO 优化服务（单请求生命周期，静态注册表）
 *
 * 用法：
 *   1. 控制器中设置当前页 SEO：
 *        SeoService::title('xxx')->description('xxx')->keywords('a,b')->ogImage('/uploads/x.png');
 *        SeoService::jsonLd([...]);          // 结构化数据
 *        SeoService::breadcrumbs([...]);     // 面包屑
 *        SeoService::noindex();              // 禁止收录
 *   2. 动态实体（带数据库覆盖）：
 *        SeoService::forEntity('resource', $id, [
 *            'title' => $r['title'], 'description' => ..., 'og_image' => $r['cover_image'],
 *        ]);
 *   3. 布局 <head> 中输出： SeoService::renderHead($appName)
 *
 * 未显式设置时，自动用全局默认值 + 控制器传入的 $title 兜底。
 */
class SeoService
{
    /** 当前页 SEO 数据 */
    private static array $meta = [
        'title' => null,
        'description' => null,
        'keywords' => null,
        'og_image' => null,
        'canonical' => null,
        'robots' => null,
        'route_key' => null,
        'json_ld' => [],
        'breadcrumbs' => [],
    ];

    /** 全局配置缓存 */
    private static ?array $globals = null;

    /** 是否已显式设置（区分自动兜底） */
    private static bool $explicitlySet = false;

    /** 是否在 <title> 末尾追加站点名（需要精确标题的页面可关闭） */
    private static bool $appendSiteName = true;

    // ===================== 链式设置器 =====================

    /** 控制 <title> 是否追加站点名后缀 */
    public static function appendSiteName(bool $append = true): void
    {
        self::$appendSiteName = $append;
    }

    public static function shouldAppendSiteName(): bool
    {
        return self::$appendSiteName;
    }

    public static function title(string $t): self
    {
        self::$meta['title'] = $t;
        self::$explicitlySet = true;
        return new self();
    }

    public static function description(string $d): self
    {
        self::$meta['description'] = self::truncate($d, 160);
        self::$explicitlySet = true;
        return new self();
    }

    public static function keywords(string $k): self
    {
        self::$meta['keywords'] = $k;
        self::$explicitlySet = true;
        return new self();
    }

    public static function ogImage(string $img): self
    {
        if ($img !== '') {
            self::$meta['og_image'] = self::absoluteUrl($img);
        }
        self::$explicitlySet = true;
        return new self();
    }

    public static function canonical(string $url): self
    {
        self::$meta['canonical'] = self::absoluteUrl($url);
        return new self();
    }

    public static function robots(string $r): self
    {
        self::$meta['robots'] = $r;
        return new self();
    }

    public static function noindex(): self
    {
        self::$meta['robots'] = 'noindex,nofollow';
        return new self();
    }

    public static function routeKey(string $k): self
    {
        self::$meta['route_key'] = $k;
        return new self();
    }

    public static function jsonLd(array $data): self
    {
        self::$meta['json_ld'][] = $data;
        return new self();
    }

    public static function breadcrumbs(array $crumbs): self
    {
        self::$meta['breadcrumbs'] = $crumbs;
        return new self();
    }

    // ===================== 动态实体（DB 覆盖） =====================

    /**
     * 为动态实体设置 SEO：先以 $defaults 生成默认，再用数据库覆盖合并。
     * route_key 形如 'resource:123'。
     */
    public static function forEntity(string $type, $id, array $defaults): self
    {
        $routeKey = $type . ':' . $id;
        self::$meta['route_key'] = $routeKey;
        // 应用默认值
        foreach (['title', 'description', 'keywords', 'og_image', 'canonical'] as $f) {
            if (isset($defaults[$f]) && $defaults[$f] !== '' && $defaults[$f] !== null) {
                if ($f === 'og_image' || $f === 'canonical') {
                    self::$meta[$f] = self::absoluteUrl($defaults[$f]);
                } elseif ($f === 'description') {
                    self::$meta[$f] = self::truncate($defaults[$f], 160);
                } else {
                    self::$meta[$f] = $defaults[$f];
                }
            }
        }
        self::$explicitlySet = true;
        // 合并数据库覆盖（DB 优先级最高）
        self::applyDbOverride($routeKey);
        return new self();
    }

    /** 为静态路由设置 SEO（带 DB 覆盖） */
    public static function forRoute(string $routeKey, array $defaults = []): self
    {
        self::$meta['route_key'] = $routeKey;
        foreach (['title', 'description', 'keywords', 'og_image', 'canonical'] as $f) {
            if (isset($defaults[$f]) && $defaults[$f] !== '' && $defaults[$f] !== null) {
                if ($f === 'og_image' || $f === 'canonical') {
                    self::$meta[$f] = self::absoluteUrl($defaults[$f]);
                } elseif ($f === 'description') {
                    self::$meta[$f] = self::truncate($defaults[$f], 160);
                } else {
                    self::$meta[$f] = $defaults[$f];
                }
            }
        }
        self::$explicitlySet = true;
        self::applyDbOverride($routeKey);
        return new self();
    }

    /** 从数据库读取覆盖并合并 */
    private static function applyDbOverride(string $routeKey): void
    {
        try {
            $row = DB::queryOne(
                "SELECT title, description, keywords, og_image, canonical_override, robots
                 FROM seo_meta WHERE route_key=? LIMIT 1",
                [$routeKey]
            );
        } catch (\Throwable $e) {
            $row = null; // 表可能尚未建，静默降级
        }
        if (!$row) return;
        foreach (['title', 'description', 'keywords', 'robots'] as $f) {
            if (!empty($row[$f])) self::$meta[$f] = $row[$f];
        }
        if (!empty($row['og_image'])) self::$meta['og_image'] = self::absoluteUrl($row['og_image']);
        if (!empty($row['canonical_override'])) self::$meta['canonical'] = self::absoluteUrl($row['canonical_override']);
        if (!empty($row['description'])) self::$meta['description'] = self::truncate($row['description'], 160);
    }

    // ===================== 全局配置 =====================

    public static function globals(): array
    {
        if (self::$globals !== null) return self::$globals;
        try {
            $rows = DB::query("SELECT `key`, `value` FROM settings WHERE `key` LIKE 'seo_%'");
            self::$globals = [];
            foreach ($rows as $r) {
                self::$globals[$r['key']] = $r['value'];
            }
        } catch (\Throwable $e) {
            self::$globals = [];
        }
        return self::$globals;
    }

    public static function g(string $key, $default = '')
    {
        $g = self::globals();
        return $g[$key] ?? $default;
    }

    // ===================== 自动兜底（由 Controller::view 调用） =====================

    /** 若控制器未显式设置，则用 $title 与全局默认填充 */
    public static function autoDefault(?string $title): void
    {
        if (self::$meta['title'] === null && $title !== null && $title !== '') {
            self::$meta['title'] = $title;
        }
        if (self::$meta['description'] === null) {
            self::$meta['description'] = self::g('seo_default_description');
        }
        if (self::$meta['keywords'] === null) {
            self::$meta['keywords'] = self::g('seo_default_keywords');
        }
        if (self::$meta['robots'] === null) {
            self::$meta['robots'] = self::g('seo_default_robots', 'index,follow');
        }
        if (self::$meta['og_image'] === null) {
            $def = self::g('seo_default_og_image');
            if ($def !== '') self::$meta['og_image'] = self::absoluteUrl($def);
        }
        if (self::$meta['canonical'] === null) {
            self::$meta['canonical'] = self::absoluteUrl(self::currentPath());
        }
    }

    // ===================== 渲染 =====================

    /** 渲染 <head> 中的全部 SEO 标签（不含 <title>，title 由布局处理） */
    public static function renderHead(): string
    {
        $m = self::$meta;
        $html = '';

        // 搜索引擎站长验证码
        foreach (['google' => 'seo_google_verification', 'bing' => 'seo_bing_verification', 'baidu' => 'seo_baidu_verification'] as $engine => $cfgKey) {
            $code = self::g($cfgKey);
            if ($code !== '') {
                if ($engine === 'baidu') {
                    // 百度官方要求 baidu-site-verification
                    $html .= '<meta name="baidu-site-verification" content="' . self::esc($code) . '">' . "\n";
                } elseif ($engine === 'bing') {
                    // Bing 官方要求 msvalidate.01（原先生成 bing-site-verification，Bing 不认）
                    $html .= '<meta name="msvalidate.01" content="' . self::esc($code) . '">' . "\n";
                } else {
                    $html .= '<meta name="' . $engine . '-site-verification" content="' . self::esc($code) . '">' . "\n";
                }
            }
        }

        // robots
        if (!empty($m['robots'])) {
            $html .= '<meta name="robots" content="' . self::esc($m['robots']) . '">' . "\n";
        }
        // description
        if (!empty($m['description'])) {
            $html .= '<meta name="description" content="' . self::esc($m['description']) . '">' . "\n";
        }
        // keywords
        if (!empty($m['keywords'])) {
            $html .= '<meta name="keywords" content="' . self::esc($m['keywords']) . '">' . "\n";
        }
        // canonical
        if (!empty($m['canonical'])) {
            $html .= '<link rel="canonical" href="' . self::esc($m['canonical']) . '">' . "\n";
        }

        // Open Graph
        $siteName = self::g('seo_site_name') ?: (function_exists('env') ? env('APP_NAME') : '');
        $ogTitle = $m['title'] ?? '';
        $ogDesc = $m['description'] ?? '';
        $ogUrl = $m['canonical'] ?? self::absoluteUrl(self::currentPath());
        $ogImage = $m['og_image'] ?? '';
        // og:image 本地文件缺失时回退到默认分享图，避免 QQ/微信抓取时用通用图标
        if ($ogImage !== '') {
            $isUrl = (bool)filter_var($ogImage, FILTER_VALIDATE_URL);
            if ($isUrl) {
                $rel = ltrim((string)parse_url($ogImage, PHP_URL_PATH), '/');
                $isLocal = str_starts_with($rel, 'uploads/');
            } else {
                $rel = ltrim($ogImage, '/');
                $isLocal = $rel !== '';
            }
            if ($rel !== '' && $isLocal) {
                if (is_file(dirname(__DIR__, 2) . '/public/' . $rel)) {
                    $ogImage = self::absoluteUrl($ogImage);
                } else {
                    $def = self::g('seo_default_og_image');
                    $ogImage = $def !== '' ? self::absoluteUrl($def) : '';
                }
            } else {
                $ogImage = self::absoluteUrl($ogImage);
            }
        }
        $html .= '<meta property="og:site_name" content="' . self::esc($siteName) . '">' . "\n";
        $html .= '<meta property="og:type" content="website">' . "\n";
        $html .= '<meta property="og:title" content="' . self::esc($ogTitle) . '">' . "\n";
        $html .= '<meta property="og:description" content="' . self::esc($ogDesc) . '">' . "\n";
        $html .= '<meta property="og:url" content="' . self::esc($ogUrl) . '">' . "\n";
        $html .= '<meta property="og:image" content="' . self::esc($ogImage) . '">' . "\n";
        // QQ / 微信移动端优先读取 itemprop（schema.org）标签
        $html .= '<meta itemprop="name" content="' . self::esc($ogTitle) . '">' . "\n";
        $html .= '<meta itemprop="description" content="' . self::esc($ogDesc) . '">' . "\n";
        if ($ogImage) {
            $html .= '<meta itemprop="image" content="' . self::esc($ogImage) . '">' . "\n";
        }
        $langCode = class_exists('\\App\\Core\\Lang') ? \App\Core\Lang::current() : 'zh';
        $ogLocale = $langCode === 'en' ? 'en_US' : 'zh_CN';
        $html .= '<meta property="og:locale" content="' . $ogLocale . '">' . "\n";
        $html .= '<meta property="og:locale:alternate" content="' . ($langCode === 'en' ? 'zh_CN' : 'en_US') . '">' . "\n";

        // Twitter Card
        $tw = self::g('seo_twitter_handle');
        $html .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
        $html .= '<meta name="twitter:title" content="' . self::esc($ogTitle) . '">' . "\n";
        $html .= '<meta name="twitter:description" content="' . self::esc($ogDesc) . '">' . "\n";
        if ($tw) $html .= '<meta name="twitter:site" content="' . self::esc($tw) . '">' . "\n";
        if ($ogImage) $html .= '<meta name="twitter:image" content="' . self::esc($ogImage) . '">' . "\n";

        // sitemap 引用
        $html .= '<link rel="sitemap" type="application/xml" title="Sitemap" href="' . self::esc(self::absoluteUrl('/sitemap.xml')) . '">' . "\n";

        // RSS / alternate 可在此扩展

        // JSON-LD 结构化数据
        foreach ($m['json_ld'] as $ld) {
            $json = json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $html .= '<script type="application/ld+json">' . $json . '</script>' . "\n";
        }
        // 面包屑 JSON-LD
        if (!empty($m['breadcrumbs'])) {
            $html .= self::renderBreadcrumbsLd($m['breadcrumbs']);
        }

        return $html;
    }

    /** 返回当前页 title（供布局 <title> 使用） */
    public static function titleValue(): ?string
    {
        return self::$meta['title'];
    }

    /** 重置（每个请求开始时；PHP 单请求生命周期通常无需手动调用） */
    public static function reset(): void
    {
        self::$meta = [
            'title' => null, 'description' => null, 'keywords' => null,
            'og_image' => null, 'canonical' => null, 'robots' => null,
            'route_key' => null, 'json_ld' => [], 'breadcrumbs' => [],
        ];
        self::$explicitlySet = false;
        self::$appendSiteName = true;
    }

    // ===================== 站点地图数据源 =====================

    /** 静态页面列表（供 sitemap 与后台参考） */
    public static function staticPages(): array
    {
        return [
            ['path' => '/', 'priority' => 1.0, 'changefreq' => 'always', 'label' => \App\Core\__('be.0290')],
            ['path' => '/resources', 'priority' => 0.9, 'changefreq' => 'hourly', 'label' => \App\Core\__('be.0269')],
            ['path' => '/categories', 'priority' => 0.8, 'changefreq' => 'weekly', 'label' => \App\Core\__('be.0263')],
            ['path' => '/forums', 'priority' => 0.8, 'changefreq' => 'hourly', 'label' => \App\Core\__('be.0219')],
            ['path' => '/members', 'priority' => 0.6, 'changefreq' => 'hourly', 'label' => \App\Core\__('be.0052')],
            ['path' => '/badges', 'priority' => 0.4, 'changefreq' => 'monthly', 'label' => \App\Core\__('be.0145')],
            ['path' => '/ranks', 'priority' => 0.4, 'changefreq' => 'monthly', 'label' => \App\Core\__('be.0204')],
            ['path' => '/dmca', 'priority' => 0.3, 'changefreq' => 'yearly', 'label' => 'DMCA'],
        ];
    }

    // ===================== 工具方法 =====================

    public static function truncate(string $text, int $len): string
    {
        $text = trim(strip_tags($text));
        $text = preg_replace('/\s+/u', ' ', $text);
        if (mb_strlen($text) <= $len) return $text;
        return mb_substr($text, 0, $len) . '…';
    }

    /**
     * 从 HTML 富文本提取一段正常的纯文本摘要（用于 meta description / JSON-LD）。
     *
     * 解决 SpigotMC 风格资源描述开头是 customResourceFields 元数据块
     * （Native MC Version / Tested MC Versions / Source Code / Contributors 等）
     * 导致 strip_tags 后拼成 “Native Major MC Version: 1.21 Tested Major MC Versions: ...
     * Source Code: http://... Contributors: ...” 这种无意义描述的问题。
     *
     * 流程：
     *   1. 移除 customResourceFields 元数据块、script/style/img 等非正文元素；
     *   2. 块级标签转换为换行，再 strip_tags；
     *   3. 按行扫描，跳过导航链接行、纯标题行、过短无标点行；
     *   4. 取第一段合格文本，按句末标点截断到 $len 内的完整句；
     *   5. 全部被跳过则返回空（让控制器走 title 兜底）。
     */
    public static function textSummary(string $html, int $len = 160): string
    {
        if ($html === '') return '';
        $candidates = self::extractCandidateLines($html);
        $text = $candidates[0] ?? '';
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        if ($text === '') return '';

        // 在 $len 字符内尽量截到完整句末
        if (mb_strlen($text) <= $len) return $text;

        $head = mb_substr($text, 0, $len);
        if (preg_match('/^(.*[.!?。！？])/u', $head, $m) && mb_strlen($m[1]) >= 20) {
            return trim($m[1]);
        }
        return $head . '…';
    }

    /**
     * 从 HTML 富文本正文中提取出现频率最高的有意义词，作为 SEO keywords 补充。
     *
     * 复用 textSummary 的“合格行”筛选逻辑，只在正文行中统计词频；
     * 仅提取英文单词（3+ 字符），过滤通用停用词与平台通用词（plugin / minecraft 等）。
     * 返回逗号分隔的字符串（最多 $max 个），保留首次出现时的原始大小写。
     */
    public static function extractKeywords(string $html, int $max = 8): string
    {
        if ($html === '') return '';
        $candidates = self::extractCandidateLines($html);
        if (!$candidates) return '';
        $text = implode("\n", $candidates);

        // 通用英文停用词 + 平台通用词（无主题区分度）
        $stop = [
            'the','a','an','and','or','but','of','to','in','on','for','with','as','is','are','be','by',
            'at','it','this','that','from','your','you','we','our','us','will','can','if','then','than',
            'so','not','no','do','does','did','has','have','had','was','were','been','being','about',
            'more','all','any','some','what','which','who','whom','how','when','where','why','their',
            'them','they','he','she','his','her','its','out','up','down','over','under','into','onto',
            'off','new','use','using','used','like','via','per','also','each','both','just','only',
            'one','two','three','very','much','such','here','there','now','please','read','click',
            'make','made','get','got','put','let','try','see','say','said','set','add','added','run',
            'running','code','file','files','plugin','version','versions','update','updates','download',
            'support','minecraft','server','feature','features','command','commands','help','info',
            'information','page','link','links','here','below','above','top','bottom','left','right',
        ];

        $counts = [];   // lower => 频次
        $display = [];  // lower => 首次出现的原始大小写（保留专名形态）
        if (preg_match_all('/[A-Za-z][A-Za-z0-9]{2,}/', $text, $m)) {
            foreach ($m[0] as $w) {
                $lw = strtolower($w);
                if (in_array($lw, $stop, true)) continue;
                $counts[$lw] = ($counts[$lw] ?? 0) + 1;
                if (!isset($display[$lw])) $display[$lw] = $w;
            }
        }

        if (!$counts) return '';
        arsort($counts);
        $top = array_slice($counts, 0, $max, true);

        $out = [];
        foreach ($top as $lw => $_) {
            $out[] = $display[$lw];
        }
        return implode(',', $out);
    }

    /**
     * 内部辅助：从 HTML 富文本中清洗并挑选“合格正文行”。
     *
     * 共享给 textSummary / extractKeywords，确保两者用同一套过滤规则。
     * 返回按出现顺序的合格行数组（已去标签、解码实体、归一化空白）。
     */
    private static function extractCandidateLines(string $html): array
    {
        // 1. 移除 SpigotMC 资源元数据块（外层 div.customResourceFields，内含 dl/dt/dd）
        $html = preg_replace(
            '#<div[^>]*class="[^"]*customResourceFields[^"]*"[^>]*>.*?</div>\s*#is',
            '',
            $html
        );
        // 2. 移除非正文元素（br 不在此处移除，留给第 3 步转换为换行）
        $html = preg_replace('#<(script|style|iframe|svg|noscript)\b[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<(img|input|button|hr)\b[^>]*/?>#i', ' ', $html);

        // 3. 块级元素（含 br）转换为换行，保留段落/行边界
        $html = preg_replace(
            '#</?(p|div|section|article|li|ul|ol|h[1-6]|tr|td|th|table|blockquote|pre|address|figure|figcaption|br)\b[^>]*>#i',
            "\n",
            $html
        );

        // 4. 去标签 + 解码实体 + 归一化空白
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\xc2\xa0", "\r\n", "\r"], [' ', "\n", "\n"], $text);

        // 5. 按行扫描，挑选“正常”文本
        $lines = preg_split('/\n+/', $text);
        $candidates = [];
        foreach ($lines as $line) {
            $line = trim(preg_replace('/[ \t]+/u', ' ', $line));
            if ($line === '') continue;
            // 跳过纯导航链接行（如 “Wiki | Commands | Javadoc | Support”）
            if (substr_count($line, '|') >= 2
                && preg_match('#^[\p{L}\p{N}\s|.,&/()\-]+$#u', $line)
                && mb_strlen($line) < 100) {
                continue;
            }
            // 跳过 “标签: 值” 形式且值很短的元数据行（如 “Supported Minecraft Versions: 1.20.2-26.2”）
            if (preg_match('#^([A-Z][\w\s]{2,40}):\s*(.+)$#', $line, $m)
                && mb_strlen(trim($m[2])) < 25
                && !preg_match('/[.!?。！？]\s*$/u', trim($m[2]))) {
                continue;
            }
            // 跳过全大写短标题行（如 “WHAT CAN I DO WITH COMPLEXTURRETS?”）
            $upperCount = preg_match_all('#[A-Z]#', $line);
            $letterCount = preg_match_all('#[A-Za-z]#', $line);
            if (mb_strlen($line) < 80 && $letterCount > 0
                && $upperCount === $letterCount && $upperCount >= 10) {
                continue;
            }
            // 跳过无句末标点的短行（标题/标签行，如 “Advanced Warp, Home, Spawn & Teleport Plugin” / “General Overview:” / “About”）
            if (mb_strlen($line) < 80 && !preg_match('/[.!?。！？]\s*$/u', $line)) {
                continue;
            }
            $candidates[] = $line;
        }
        return $candidates;
    }

    /** 相对路径转绝对 URL（基于 APP_URL） */
    public static function absoluteUrl(string $path): string
    {
        if ($path === '') return '';
        if (preg_match('#^https?://#i', $path)) return $path;
        $base = rtrim(function_exists('env') ? (env('APP_URL') ?: '') : '', '/');
        if ($path[0] !== '/') $path = '/' . $path;
        return $base . $path;
    }

    /** 当前请求路径（不含 query） */
    public static function currentPath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        return '/' . ltrim($path, '/');
    }

    private static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function renderBreadcrumbsLd(array $crumbs): string
    {
        $list = [];
        $pos = 1;
        foreach ($crumbs as $c) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $c['name'] ?? '',
                'item' => self::absoluteUrl($c['url'] ?? ''),
            ];
        }
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
        $json = json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return '<script type="application/ld+json">' . $json . '</script>' . "\n";
    }
}
