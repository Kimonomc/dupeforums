<?php
namespace App\Controllers;

use App\Core\Controller;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{url, resource_id_from_url, resource_slug_from_url, resource_slug_normalize, __};
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\ResourceTag;
use App\Models\ResourceVersion;
use App\Services\BadgeService;
use App\Services\CaptchaService;
use App\Services\DownloadTokenService;
use App\Services\LevelService;
use App\Services\NotificationService;
use App\Services\UploadService;
use App\Services\MinecraftVersionService;
use App\Services\RateLimiter;
use App\Services\XpService;
use App\Services\SeoService;

class ResourceController extends Controller
{
    /** 资源市场列表（带筛选） */
    public function index(): Response
    {
        // SEO：资源市场
        SeoService::forRoute('resources_list', [
            'title' => __('resource.market'),
            'description' => __('resource.seo_market_description'),
            'keywords' => __('resource.seo_market_keywords'),
        ]);
        SeoService::canonical('/resources');
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('nav.resources'), 'url' => '/resources'],
        ]);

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
        $page = max(1, (int)$this->request->query('page', 1));
        $result = (new Resource())->search($filters, $page, 20);

        $categories = (new ResourceCategory())->tree();

        return $this->view('resources/index', [
            'title' => __('resource.market'),
            'resources' => $result['data'],
            'page' => $result['page'],
            'totalPages' => $result['totalPages'],
            'total' => $result['total'],
            'filters' => $filters,
            'categories' => $categories,
            'mcPlatforms' => MinecraftVersionService::getPlatforms(),
        ]);
    }

    /** 资源详情（支持 SEO 友好 URL：/resources/{slug}.{id}，兼容旧 /resources/{id}） */
    public function show(string $id): Response
    {
        if ((int)$id === -999 || str_ends_with($id, 'month-download-card.-999')) {
            return $this->redirect('/resources/-999/buy');
        }
        // 路由参数取自未解码的 REQUEST_URI（见 Request::path），先做百分号解码；
        // 否则含非 ASCII 字符的 slug 会与库中规范 slug 不一致，导致 301 自跳死循环
        $id = rawurldecode($id);
        // 解析 URL 段：兼容纯数字（旧链接）和 slug.id 格式
        $resolvedId = resource_id_from_url($id);
        if ($resolvedId <= 0) {
            return $this->abort(404, __('resource.not_found'));
        }
        $urlSlug = resource_slug_from_url($id);

        $r = (new Resource())->findDetail($resolvedId);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['status'] !== 'approved' && $r['user_id'] != Auth::id() && !Auth::isMod()) {
            return $this->abort(404, __('resource.not_found'));
        }

        // 301 重定向到规范 URL（slug 不匹配或旧链接 /resources/{id}）
        $canonicalSlug = resource_slug_normalize((string)($r['slug'] ?? ''));
        $expectedUrlPath = '/resources/' . ($canonicalSlug !== '' ? $canonicalSlug . '.' : '') . $resolvedId;
        if ($urlSlug !== $canonicalSlug) {
            // 永久重定向到规范 URL，保留 SEO 权重
            $r2 = new Response();
            $r2->setStatus(301)->setHeader('Location', url($expectedUrlPath));
            return $r2;
        }

        $id = $resolvedId; // 后续代码使用解析后的 ID
        $tags = (new ResourceTag())->forResource($id);

        // 资源规范 URL（用于 SEO）
        $canonicalPath = $expectedUrlPath;

        // SEO：资源详情页（动态 + 数据库覆盖）
        // 优先用「简介」作为标题简介/预览卡描述（与分享卡片形式一致，如 MCHOSE 卡片），否则用描述正文摘要
        $brief = trim(strip_tags((string)($r['brief'] ?? '')));
        $descFromBrief = $brief !== '' ? mb_substr($brief, 0, 155, 'UTF-8') : '';
        $desc = $descFromBrief !== '' ? $descFromBrief : SeoService::textSummary($r['description'], 155);
        $descFallback = $r['title'] . ' - ' . __('resource.seo_download_suffix');
        $descFinal = $desc !== '' ? $desc : $descFallback;
        $bodyKw = SeoService::extractKeywords($r['description'], 6);
        // 站点通用 SEO 关键词（所有资源页固定追加）
        $siteKw = explode(',', __('resource.seo_site_keywords'));
        $kwArr = array_merge(
            [$r['title'], $r['category_name'] ?? '', $r['author_name'] ?? '', 'Minecraft'],
            array_map(fn($t) => $t['name'] ?? '', $tags),
            $bodyKw !== '' ? explode(',', $bodyKw) : [],
            $siteKw
        );
        // 标题格式：高级资源/普通资源 - 原标题 - 最新版本号
        // 付费（金币）资源为高级资源；免费或铁锭计价资源为普通资源
        $isPremium = (int)($r['is_free'] ?? 0) === 0 && (string)($r['currency'] ?? '') !== 'iron';
        $kindLabel = $isPremium ? __('resource.kind_premium') : __('resource.kind_normal');
        $versionLabel = trim((string)($r['version'] ?? ''));
        $seoTitle = $kindLabel . ' - ' . $r['title'] . ($versionLabel !== '' ? ' - ' . $versionLabel : '');
        SeoService::forEntity('resource', $id, [
            'title' => $seoTitle,
            'description' => $descFinal,
            'keywords' => implode(',', array_filter(array_unique($kwArr))),
            'og_image' => $r['cover_image'] ?? '',
            'canonical' => $canonicalPath,
        ]);
        // 资源详情页标题按固定格式输出，不再追加站点名
        SeoService::appendSiteName(false);
        // 面包屑
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('nav.resources'), 'url' => '/resources'],
            ['name' => $r['category_name'] ?? __('common.category'), 'url' => '/categories/' . ($r['category_slug'] ?? '')],
            ['name' => $r['title'], 'url' => $canonicalPath],
        ]);
        // 结构化数据：SoftwareApplication / Product
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => $r['title'],
            'description' => $descFinal,
            'url' => SeoService::absoluteUrl($canonicalPath),
            'applicationCategory' => 'GameApplication',
            'operatingSystem' => 'Minecraft',
            'author' => ['@type' => 'Person', 'name' => $r['author_name'] ?? ''],
            'offers' => [
                '@type' => 'Offer',
                'price' => $r['is_free'] ? '0' : number_format((float)$r['price'], 2, '.', ''),
                'priceCurrency' => $r['is_free'] ? 'CNY' : ($r['currency'] === 'usd' ? 'USD' : 'CNY'),
                'availability' => 'https://schema.org/InStock',
            ],
        ];
        if (!empty($r['cover_image'])) {
            $ld['image'] = SeoService::absoluteUrl($r['cover_image']);
        }
        if ((int)($r['rating_count'] ?? 0) > 0) {
            $ld['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format((float)$r['rating_avg'], 2, '.', ''),
                'ratingCount' => (int)$r['rating_count'],
                'reviewCount' => (int)$r['rating_count'],
                'bestRating' => '5',
                'worstRating' => '1',
            ];
        }
        SeoService::jsonLd($ld);

        $versions = DB::query("SELECT * FROM resource_versions WHERE resource_id=? ORDER BY sort_order ASC, id ASC LIMIT 10", [$id]);
        $reviews = DB::query(
            "SELECT rv.*, u.username, u.avatar, l.name AS level_name
             FROM resource_reviews rv
             JOIN users u ON u.id = rv.user_id
             LEFT JOIN user_levels l ON l.id = u.level_id
             WHERE rv.resource_id=? ORDER BY rv.created_at DESC",
            [$id]
        );
        $isPurchased = Auth::check() ? (new Resource())->isPurchased($id, Auth::id()) : false;
        // 下载权限：免费资源获取后永久有效；付费资源以购买记录的下载有效期为准
        $hasAccess = false;
        $accessExpired = false;
        if ($isPurchased) {
            if ((int)$r['is_free'] === 1) {
                $hasAccess = true;
            } else {
                $p = DB::queryOne(
                    "SELECT expires_at FROM resource_purchases
                     WHERE resource_id=? AND buyer_id=? AND refunded=0 ORDER BY id DESC LIMIT 1",
                    [$id, Auth::id()]
                );
                if ($p && (empty($p['expires_at']) || strtotime((string)$p['expires_at']) > time())) {
                    $hasAccess = true;
                } else {
                    $accessExpired = true;
                }
            }
        }
        $myReview = Auth::check() ? DB::queryOne("SELECT * FROM resource_reviews WHERE resource_id=? AND user_id=?", [$id, Auth::id()]) : null;
        // 评论回复（按 review_id 归组）
        $replyRows = DB::query(
            "SELECT rp.*, u.username, u.role FROM resource_review_replies rp
             JOIN users u ON u.id = rp.user_id
             WHERE rp.resource_id=? ORDER BY rp.id ASC",
            [$id]
        );
        $repliesByReview = [];
        foreach ($replyRows as $rp) {
            $repliesByReview[(int)$rp['review_id']][] = $rp;
        }
        // 相关资源：按关键词/分类/标签相关度打分后再加权随机抽取，每次刷新换一批
        $related = (new Resource())->related(
            $r,
            array_map(static fn($t) => (string)($t['name'] ?? ''), $tags),
            4
        );

        // 浏览量+1
        // 浏览量：会话内每日去重 +1，供上传激励计划每日结算差分
        $vk = 'rv_' . (int)$r['id'];
        if (($_SESSION[$vk] ?? '') !== date('Y-m-d')) {
            $_SESSION[$vk] = date('Y-m-d');
            DB::execute("UPDATE resources SET views=views+1 WHERE id=?", [(int)$r['id']]);
        }

        return $this->view('resources/show', [
            'title' => $r['title'],
            'r' => $r,
            'tags' => $tags,
            'versions' => $versions,
            'reviews' => $reviews,
            'repliesByReview' => $repliesByReview,
            'isPurchased' => $isPurchased,
            'hasAccess' => $hasAccess,
            'accessExpired' => $accessExpired,
            'myReview' => $myReview,
            'related' => $related,
            'captchaRequired' => CaptchaService::shouldShow('post_review'),
        ]);
    }

    /** 创建资源表单 */
    public function create(): Response
    {
        $categories = (new ResourceCategory())->tree();
        return $this->view('resources/form', [
            'title' => __('resource.publish_title'),
            'r' => null,
            'categories' => $categories,
            'mcPlatforms' => MinecraftVersionService::getPlatforms(),
            'captchaRequired' => CaptchaService::shouldShow('publish_resource'),
        ]);
    }

    public function store(): Response
    {
        $input = $this->request->input();
        $title = trim($input['title'] ?? '');
        $desc = trim($input['description'] ?? '');
        $brief = trim($input['brief'] ?? '');
        $categoryId = (int)($input['category_id'] ?? 0);
        $price = (float)($input['price'] ?? 0);
        $isFree = isset($input['is_free']) ? 1 : 0;
        $currency = ($input['currency'] ?? 'gold') === 'iron' ? 'iron' : 'gold';
        $version = trim($input['version'] ?? '1.0.0');
        $licenseDuration = max(0, min(3650, (int)($input['license_duration'] ?? 30)));
        if ($isFree) $licenseDuration = 0;
        $tags = explode(',', $input['tags'] ?? '');
        $store = DB::queryOne("SELECT id FROM stores WHERE user_id=?", [Auth::id()]);

        // Minecraft 版本信息（仅 minecraft 分类需要）
        $mcEdition = !empty($input['mc_edition']) ? $input['mc_edition'] : null;
        $mcVersionArr = $input['mc_version'] ?? [];
        if (!is_array($mcVersionArr)) $mcVersionArr = [];
        $mcVersion = MinecraftVersionService::encodeVersions($mcVersionArr, $mcEdition);
        $mcPlatformArr = $input['mc_platform'] ?? [];
        if (!is_array($mcPlatformArr)) $mcPlatformArr = [];
        // 过滤无效平台 key
        $validPlatforms = array_keys(MinecraftVersionService::getPlatforms());
        $mcPlatformArr = array_filter($mcPlatformArr, fn($p) => in_array($p, $validPlatforms, true));
        $mcPlatform = MinecraftVersionService::encodeVersions($mcPlatformArr);
        if ($mcEdition && !in_array($mcEdition, ['java','bedrock'], true)) $mcEdition = null;

        // 验证码校验（低等级用户）—— 存入草稿不需要验证码
        $saveDraft = isset($input['save_draft']);
        if (!$saveDraft && CaptchaService::shouldShow('publish_resource') && !CaptchaService::verify($input['captcha_token'] ?? null)) {
            Flash::error(__('resource.captcha_required'));
            return $this->redirect('/resources/create');
        }

        // 冷却：60 秒内不能重复发布资源（存入草稿不受限制）
        if (!$saveDraft && !RateLimiter::attempt(Auth::id(), 'publish_resource')) {
            $remain = RateLimiter::remaining(Auth::id(), 'publish_resource');
            Flash::error(__('error.rate_limit_seconds', ['seconds' => $remain]));
            return $this->redirect('/resources/create');
        }

        // 存入草稿时允许空标题/描述（仅验证基本字段）
        if (!$saveDraft) {
            if ($title === '' || $desc === '' || $categoryId === 0) {
                Flash::error(__('resource.fields_required'));
                return $this->redirect('/resources/create');
            }
            if (!$isFree && $price <= 0) {
                Flash::error(__('resource.price_must_be_positive'));
                return $this->redirect('/resources/create');
            }
        } else {
            // 草稿允许部分字段为空，但分类必须选择
            if ($categoryId === 0) {
                Flash::error(__('resource.category_required'));
                return $this->redirect('/resources/create');
            }
        }

        // 文件上传（非草稿必须上传文件和图标，限制 0-32M）
        $file = $this->request->file('file');
        if ((!$file || $file['error'] === UPLOAD_ERR_NO_FILE) && ($st = $this->stagedFile())) {
            $file = $st;
            unset($_SESSION['staged_file']);
        }
        $filePath = null;
        $fileOrigName = null;
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            // 文件大小限制 200MB（大地图统一走 downloadserver，不再用网盘分享）
            $maxSize = 200 * 1024 * 1024;
            if ($file['size'] > $maxSize) {
                Flash::error(__('resource.file_too_large'));
                return $this->redirect('/resources/create');
            }
            $res = UploadService::upload($file, 'archive', 'resources');
            if (!$res['ok']) {
                Flash::error(__('resource.file_upload_error', ['error' => $res['error']]));
                return $this->redirect('/resources/create');
            }
            $filePath = $res['path'];
            $fileOrigName = $res['orig_name'] ?? null;
        } elseif (!$saveDraft) {
            Flash::error(__('resource.file_required'));
            return $this->redirect('/resources/create');
        }
        // 图标：①选择本地图片 ②粘贴图片链接（后台下载保存）；两者都给时以本地文件为准
        $cover    = $this->request->file('cover_image');
        $coverUrl = trim((string)($input['cover_image_url'] ?? ''));
        $coverPath = null;
        if ($cover && $cover['error'] !== UPLOAD_ERR_NO_FILE) {
            // 图标图片限制 32MB
            $maxSize = 32 * 1024 * 1024;
            if ($cover['size'] > $maxSize) {
                Flash::error(__('resource.cover_too_large'));
                return $this->redirect('/resources/create');
            }
            $res = UploadService::upload($cover, 'image', 'covers');
            if (!$res['ok']) {
                Flash::error(__('resource.cover_upload_error', ['error' => $res['error']]));
                return $this->redirect('/resources/create');
            }
            $coverPath = $res['path'];
        } elseif ($coverUrl !== '') {
            $res = UploadService::downloadImage($coverUrl, 'covers');
            if (!$res['ok']) {
                Flash::error(__('resource.cover_upload_error', ['error' => $res['error']]));
                return $this->redirect('/resources/create');
            }
            $coverPath = $res['path'];
        } elseif (!$saveDraft) {
            Flash::error(__('resource.cover_required'));
            return $this->redirect('/resources/create');
        }

        $slug = $this->slugify($title ?: 'draft') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $finalPrice = $isFree ? 0 : $price;
        $status = $saveDraft ? 'draft' : 'pending';

        DB::begin();
        try {
            $resourceId = DB::insert(
                "INSERT INTO resources (user_id, store_id, category_id, title, slug, description, brief, price, is_free, currency, file_path, original_filename, cover_image, version, mc_edition, mc_version, mc_platform, license_duration, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [Auth::id(), $store['id'] ?? null, $categoryId, $title ?: __('resource.draft_default_title'), $slug, $desc, $brief !== '' ? $brief : null, $finalPrice, $isFree, $currency, $filePath, $fileOrigName, $coverPath, $version, $mcEdition, $mcVersion, $mcPlatform, $licenseDuration, $status]
            );
            // 首版记录
            if ($filePath) {
                DB::insert(
                    "INSERT INTO resource_versions (resource_id, version, file_path, original_filename, changelog) VALUES (?, ?, ?, ?, ?)",
                    [$resourceId, $version, $filePath, $fileOrigName, __('resource.initial_version')]
                );
            }
            // 用户资源计数（仅正式发布时计数）
            if (!$saveDraft) {
                DB::execute("UPDATE users SET resources_count = resources_count + 1 WHERE id=?", [Auth::id()]);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(__('resource.publish_failed', ['error' => $e->getMessage()]));
            return $this->redirect('/resources/create');
        }

        // 标签同步
        (new ResourceTag())->syncForResource($resourceId, $tags);

        if ($saveDraft) {
            Flash::success(__('resource.draft_saved'));
            return $this->redirect('/resources/' . $resourceId);
        }

        BadgeService::check(Auth::id());
        $rv = \App\Services\ResourceAutoReviewService::review($resourceId);
        if ($rv['action'] === 'approved') {
            Flash::success(__('resource.auto_approved'));
        } elseif ($rv['action'] === 'draft') {
            Flash::error(__('resource.auto_rejected_draft', ['reason' => $rv['reason']]));
        } else {
            Flash::success(__('resource.submitted_for_review'));
        }
        return $this->redirect('/resources/' . $resourceId);
    }

    public function edit(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied_edit'));
        }
        $categories = (new ResourceCategory())->tree();
        $tags = (new ResourceTag())->forResource($id);
        return $this->view('resources/form', [
            'title' => __('resource.edit_title'),
            'r' => $r,
            'categories' => $categories,
            'tags' => $tags,
            'mcPlatforms' => MinecraftVersionService::getPlatforms(),
        ]);
    }

    public function update(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied_edit'));
        }
        $input = $this->request->input();
        $title = trim($input['title'] ?? '');
        $desc = trim($input['description'] ?? '');
        $brief = trim($input['brief'] ?? '');
        $categoryId = (int)($input['category_id'] ?? 0);
        $price = (float)($input['price'] ?? 0);
        $isFree = isset($input['is_free']) ? 1 : 0;
        $currency = ($input['currency'] ?? 'gold') === 'iron' ? 'iron' : 'gold';
        $version = trim($input['version'] ?? '1.0.0');
        $licenseDuration = max(0, min(3650, (int)($input['license_duration'] ?? ($r['license_duration'] ?? 30))));
        if ((int)$r['is_free'] === 1) $licenseDuration = 0;
        $tags = explode(',', $input['tags'] ?? '');

        // Minecraft 版本信息
        $mcEdition = !empty($input['mc_edition']) ? $input['mc_edition'] : null;
        $mcVersionArr = $input['mc_version'] ?? [];
        if (!is_array($mcVersionArr)) $mcVersionArr = [];
        $mcVersion = MinecraftVersionService::encodeVersions($mcVersionArr, $mcEdition);
        $mcPlatformArr = $input['mc_platform'] ?? [];
        if (!is_array($mcPlatformArr)) $mcPlatformArr = [];
        $validPlatforms = array_keys(MinecraftVersionService::getPlatforms());
        $mcPlatformArr = array_filter($mcPlatformArr, fn($p) => in_array($p, $validPlatforms, true));
        $mcPlatform = MinecraftVersionService::encodeVersions($mcPlatformArr);
        if ($mcEdition && !in_array($mcEdition, ['java','bedrock'], true)) $mcEdition = null;

        if ($title === '' || $desc === '' || $categoryId === 0) {
            Flash::error(__('resource.fields_required'));
            return $this->redirect('/resources/' . $id . '/edit');
        }
        $finalPrice = $isFree ? 0 : ($price > 0 ? $price : $r['price']);

        // 图标：本地文件优先，其次粘贴的图片链接（与当前值相同则视为未修改）
        $cover    = $this->request->file('cover_image');
        $coverUrl = trim((string)($input['cover_image_url'] ?? ''));
        $coverPath = $r['cover_image'];
        if ($cover && $cover['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = UploadService::upload($cover, 'image', 'covers');
            if ($res['ok']) $coverPath = $res['path'];
        } elseif ($coverUrl !== '' && $coverUrl !== (string)$r['cover_image'] && !str_starts_with($coverUrl, '/uploads/')) {
            $res = UploadService::downloadImage($coverUrl, 'covers');
            if (!$res['ok']) {
                Flash::error(__('resource.cover_upload_error', ['error' => $res['error']]));
                return $this->redirect('/resources/' . $id . '/edit');
            }
            $coverPath = $res['path'];
        }

        DB::execute(
            "UPDATE resources SET title=?, description=?, brief=?, category_id=?, price=?, is_free=?, currency=?, version=?, mc_edition=?, mc_version=?, mc_platform=?, cover_image=?, license_duration=? WHERE id=?",
            [$title, $desc, $brief !== '' ? $brief : null, $categoryId, $finalPrice, $isFree, $currency, $version, $mcEdition, $mcVersion, $mcPlatform, $coverPath, $licenseDuration, $id]
        );
        (new ResourceTag())->syncForResource($id, $tags);
        Flash::success(__('resource.updated'));
        return $this->redirect('/resources/' . $id);
    }

    /** 下架资源：转入草稿（作者仍可见/编辑/重新提交），并关闭相关订单/许可证 */
    public function delete(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        $this->deactivateResourceRelations($id);
        // 下架 → 草稿（保留记录，不软删除，作者可继续编辑或重新提交审核）
        DB::execute("UPDATE resources SET status='draft', deleted_at=NULL WHERE id=?", [$id]);
        Flash::success(__('resource.delisted'));
        return $this->redirect('/resources/' . $id);
    }

    /** 彻底删除草稿（仅草稿状态可删，软删除） */
    public function destroy(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied_delete'));
        }
        if ($r['status'] !== 'draft') {
            Flash::error(__('resource.draft_only_delete'));
            return $this->redirect('/resources/' . $id);
        }
        $this->deactivateResourceRelations($id);
        DB::execute("UPDATE resources SET status='delisted', deleted_at=NOW() WHERE id=?", [$id]);
        // 用户资源计数 -1
        DB::execute("UPDATE users SET resources_count = GREATEST(resources_count - 1, 0) WHERE id=?", [$r['user_id']]);
        Flash::success(__('resource.draft_deleted'));
        return $this->redirect('/profile/' . $r['user_id']);
    }

    /** 重新发布草稿 */
    public function republish(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        if ($r['status'] !== 'draft') {
            Flash::error(__('resource.draft_only_republish'));
            return $this->redirect('/resources/' . $id);
        }

        // 检查必填字段
        $title = trim($r['title'] ?? '');
        $desc = trim($r['description'] ?? '');
        if ($title === '' || $title === __('resource.draft_default_title') || $desc === '') {
            Flash::error(__('resource.complete_before_publish'));
            return $this->redirect('/resources/' . $id . '/edit');
        }

        // 更新状态为 pending
        DB::execute("UPDATE resources SET status='pending', updated_at=NOW() WHERE id=?", [$id]);
        DB::execute("UPDATE users SET resources_count = resources_count + 1 WHERE id=?", [$r['user_id']]);

        $rv = \App\Services\ResourceAutoReviewService::review($id);
        if ($rv['action'] === 'approved') {
            Flash::success(__('resource.auto_approved'));
            return $this->redirect('/resources/' . $id);
        }
        if ($rv['action'] === 'draft') {
            Flash::error(__('resource.auto_rejected_draft', ['reason' => $rv['reason']]));
            return $this->redirect('/resources/' . $id . '/edit');
        }
        Flash::success(__('resource.resubmitted'));
        return $this->redirect('/resources/' . $id);
    }

    /**
     * 关闭资源关联的订单与购买记录（下架或删除时调用）
     * - orders.status → 'unavailable'（仅 paid 的）
     * - resource_purchases.refunded = 1（同时终止下载权限）
     */
    private function deactivateResourceRelations(int $resourceId): void
    {
        // 1) 关闭相关订单（仅 paid 状态改为 unavailable，保留历史）
        DB::execute(
            "UPDATE orders SET status='unavailable' WHERE resource_id=? AND status='paid'",
            [$resourceId]
        );
        // 2) 标记购买记录为已退款（refunded=1）
        DB::execute(
            "UPDATE resource_purchases SET refunded=1
             WHERE resource_id=? AND refunded=0",
            [$resourceId]
        );
    }

    /** 上传新版本 */
    public function newVersion(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        $input = $this->request->input();
        $version = trim($input['version'] ?? '');
        $changelog = trim($input['changelog'] ?? '');
        if ($version === '') {
            Flash::error(__('resource.version_required'));
            return $this->redirect('/resources/' . $id);
        }
        $file = $this->request->file('file');
        if ((!$file || $file['error'] === UPLOAD_ERR_NO_FILE) && ($st = $this->stagedFile())) {
            $file = $st;
            unset($_SESSION['staged_file']);
        }
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            Flash::error(__('resource.file_upload_required'));
            return $this->redirect('/resources/' . $id);
        }
        $res = UploadService::upload($file, 'archive', 'resources');
        if (!$res['ok']) {
            Flash::error($res['error']);
            return $this->redirect('/resources/' . $id);
        }
        DB::begin();
        try {
            // 新版本置顶：其他版本sort_order+1，新版本sort_order=0
            DB::execute("UPDATE resource_versions SET sort_order = sort_order + 1 WHERE resource_id = ?", [$id]);
            DB::insert(
                "INSERT INTO resource_versions (resource_id, version, file_path, original_filename, changelog, sort_order) VALUES (?, ?, ?, ?, ?, 0)",
                [$id, $version, $res['path'], $res['orig_name'] ?? null, $changelog]
            );
            DB::execute("UPDATE resources SET file_path=?, original_filename=?, version=?, updated_at=NOW() WHERE id=?", [$res['path'], $res['orig_name'] ?? null, $version, $id]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(__('resource.update_failed', ['error' => $e->getMessage()]));
            return $this->redirect('/resources/' . $id);
        }
        // 通知所有仍在下载有效期内的购买者
        $buyers = DB::query(
            "SELECT DISTINCT buyer_id AS user_id
             FROM resource_purchases
             WHERE resource_id = ?
               AND refunded = 0
               AND (expires_at IS NULL OR expires_at > NOW())",
            [$id]
        );
        if (!empty($buyers)) {
            $userIds = array_map(fn($b) => (int)$b['user_id'], $buyers);
            // 排除作者自己（避免自己上传时收到自己发的通知）
            $userIds = array_values(array_filter($userIds, fn($u) => $u !== (int)$r['user_id']));
            if (!empty($userIds)) {
                NotificationService::notifyMany($userIds, 'resource_new_version', [
                    'resource_id' => (int)$id,
                    'resource_title' => $r['title'],
                    'version' => $version,
                    'subject' => __('resource.notif_new_version_subject', ['title' => $r['title'], 'version' => $version]),
                    'message' => __('resource.notif_new_version_message', ['title' => $r['title'], 'version' => $version]),
                ]);
            }
        }
        // 通知订阅者（未持有有效许可证的订阅用户）
        $subs = DB::query(
            "SELECT user_id FROM resource_subscriptions WHERE resource_id=?",
            [$id]
        );
        if (!empty($subs)) {
            $subIds = array_map(fn($s) => (int)$s['user_id'], $subs);
            $subIds = array_values(array_filter($subIds, fn($u) => $u !== (int)$r['user_id']));
            if (!empty($subIds)) {
                NotificationService::notifyMany($subIds, 'resource_new_version', [
                    'resource_id' => (int)$id,
                    'resource_title' => $r['title'],
                    'version' => $version,
                    'subject' => __('resource.notif_new_version_subject', ['title' => $r['title'], 'version' => $version]),
                    'message' => __('resource.notif_new_version_message', ['title' => $r['title'], 'version' => $version]),
                ]);
            }
        }
        // QQ 群资源更新播报改由后台轮询任务统一处理（bin/qq-broadcast-poll.php），此处不直接发送，避免重复

        Flash::success(__('resource.new_version_published'));
        return $this->redirect('/resources/' . $id);
    }

    public function versions(int $id): Response
    {
        // 用 findDetail 以提供版本历史侧栏所需的作者/分类/价格等字段
        $r = (new Resource())->findDetail($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        $versions = DB::query("SELECT * FROM resource_versions WHERE resource_id=? ORDER BY sort_order ASC, id ASC", [$id]);
        $subscribed = Auth::check() && (int)DB::scalar(
            "SELECT COUNT(*) FROM resource_subscriptions WHERE user_id=? AND resource_id=?",
            [Auth::id(), $id]
        ) > 0;
        $subscriberCount = (int)DB::scalar("SELECT COUNT(*) FROM resource_subscriptions WHERE resource_id=?", [$id]);
        return $this->view('resources/versions', [
            'title' => $r['title'] . ' - ' . __('resource.versions_history'),
            'r' => $r,
            'versions' => $versions,
            'subscribed' => $subscribed,
            'subscriberCount' => $subscriberCount,
        ]);
    }

    /** 保存版本拖拽排序（作者/管理员） */
    public function reorderVersions(int $id): Response
    {
        if (!Auth::check()) return Response::json(['code' => 401, 'message' => \App\Core\__('be.0184')], 401);
        $r = (new Resource())->find($id);
        if (!$r) return Response::json(['code' => 404, 'message' => \App\Core\__('be.0259')], 404);
        $me = Auth::user();
        if (!Auth::isAdmin() && (int)$me['id'] !== (int)$r['user_id']) {
            return Response::json(['code' => 403, 'message' => \App\Core\__('be.0173')], 403);
        }
        $order = $_POST['order'] ?? '';
        $ids = array_filter(array_map('intval', explode(',', (string)$order)));
        if (!$ids) return Response::json(['code' => 400, 'message' => \App\Core\__('be.0091')], 400);
        foreach (array_values($ids) as $idx => $vid) {
            DB::execute(
                "UPDATE resource_versions SET sort_order=? WHERE id=? AND resource_id=?",
                [$idx + 1, $vid, $id]
            );
        }
        // 同步主表：sort_order=1 的版本即"最新版"，同步 version/file_path/original_filename
        $latest = DB::queryOne(
            "SELECT version, file_path, original_filename FROM resource_versions WHERE resource_id=? ORDER BY sort_order ASC, id ASC LIMIT 1",
            [$id]
        );
        if ($latest) {
            DB::execute(
                "UPDATE resources SET version=?, file_path=?, original_filename=? WHERE id=?",
                [$latest['version'], $latest['file_path'], $latest['original_filename'], $id]
            );
        }
        return Response::json(['code' => 0, 'message' => \App\Core\__('be.0127')]);
    }

    /** 订阅 / 取消订阅该资源的版本更新 */
    public function subscribe(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));

        $exists = DB::scalar(
            "SELECT 1 FROM resource_subscriptions WHERE user_id=? AND resource_id=?",
            [Auth::id(), $id]
        );
        if ($exists) {
            DB::execute("DELETE FROM resource_subscriptions WHERE user_id=? AND resource_id=?", [Auth::id(), $id]);
            Flash::success(__('resource.unsubscribed'));
        } else {
            DB::insert("INSERT INTO resource_subscriptions (user_id, resource_id) VALUES (?, ?)", [Auth::id(), $id]);
            Flash::success(__('resource.subscribed'));
        }
        return $this->redirect('/resources/' . $id . '/versions');
    }

    /** 催更表单：用户提交更新请求 */
    public function updateRequestForm(int $id): Response
    {
        $r = (new Resource())->findDetail($id);
        if (!$r || $r['status'] !== 'approved') {
            return $this->abort(404, __('resource.not_found'));
        }
        // 作者不能催更自己的资源
        if ((int)$r['user_id'] === (int)Auth::id()) {
            Flash::error(__('resource.cannot_urge_own'));
            return $this->redirect('/resources/' . $id);
        }
        // 查询该资源已有催更总数
        $totalReq = (int)DB::scalar(
            "SELECT COUNT(*) FROM resource_update_requests WHERE resource_id=?",
            [$id]
        );
        // 当前用户是否已催更过
        $myReq = DB::queryOne(
            "SELECT id, message, created_at FROM resource_update_requests WHERE resource_id=? AND requester_user_id=? ORDER BY id DESC LIMIT 1",
            [$id, Auth::id()]
        );
        // 距离上次催更的小时数（用于前端提示冷却）
        $cooldownHours = 24;
        $canRequest = true;
        $remainHours = 0;
        if ($myReq) {
            $elapsed = (time() - strtotime($myReq['created_at'])) / 3600;
            if ($elapsed < $cooldownHours) {
                $canRequest = false;
                $remainHours = (int)ceil($cooldownHours - $elapsed);
            }
        }
        // 该资源最近的催更记录（侧栏展示）
        $recentRequests = DB::query(
            "SELECT ur.id, ur.message, ur.created_at, u.username
             FROM resource_update_requests ur
             LEFT JOIN users u ON u.id = ur.requester_user_id
             WHERE ur.resource_id = ? ORDER BY ur.id DESC LIMIT 5",
            [$id]
        );
        return $this->view('resources/update_request', [
            'title' => __('resource.update_request') . ' - ' . $r['title'],
            'r' => $r,
            'totalReq' => $totalReq,
            'myReq' => $myReq,
            'canRequest' => $canRequest,
            'remainHours' => $remainHours,
            'cooldownHours' => $cooldownHours,
            'recentRequests' => $recentRequests,
        ]);
    }

    /** 处理催更提交 */
    public function submitUpdateRequest(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r || $r['status'] !== 'approved') {
            return $this->abort(404, __('resource.not_found'));
        }
        if ((int)$r['user_id'] === (int)Auth::id()) {
            Flash::error(__('resource.cannot_urge_own'));
            return $this->redirect('/resources/' . $id);
        }
        // 频率限制：每用户每资源 24 小时一次
        $cooldownHours = 24;
        $myReq = DB::queryOne(
            "SELECT id, created_at FROM resource_update_requests WHERE resource_id=? AND requester_user_id=? ORDER BY id DESC LIMIT 1",
            [$id, Auth::id()]
        );
        if ($myReq) {
            $elapsed = (time() - strtotime($myReq['created_at'])) / 3600;
            if ($elapsed < $cooldownHours) {
                $remain = (int)ceil($cooldownHours - $elapsed);
                Flash::error(__('resource.urge_rate_limit', ['hours' => $remain]));
                return $this->redirect('/resources/' . $id . '/update-request');
            }
        }
        $input = $this->request->input();
        $message = trim($input['message'] ?? '');
        if (mb_strlen($message, 'UTF-8') > 500) {
            Flash::error(__('resource.urge_message_too_long'));
            return $this->redirect('/resources/' . $id . '/update-request');
        }
        DB::insert(
            "INSERT INTO resource_update_requests (resource_id, requester_user_id, message) VALUES (?, ?, ?)",
            [$id, Auth::id(), $message !== '' ? $message : null]
        );
        // 统计总催更数（含本次）
        $totalReq = (int)DB::scalar(
            "SELECT COUNT(*) FROM resource_update_requests WHERE resource_id=?",
            [$id]
        );
        // 通知作者
        $requesterName = Auth::user()['username'] ?? '';
        NotificationService::notify((int)$r['user_id'], 'resource_update_request', [
            'resource_id' => (int)$id,
            'resource_title' => $r['title'],
            'requester_id' => Auth::id(),
            'from_username' => $requesterName,
            'subject' => __('resource.notif_urge_subject', ['username' => $requesterName, 'title' => $r['title']]),
            'message' => $message !== '' ? $message : __('resource.notif_urge_empty_message', ['total' => $totalReq]),
            'total_requests' => $totalReq,
        ]);
        Flash::success(__('resource.urge_submitted'));
        return $this->redirect('/resources/' . $id);
    }

    /**
     * 下载资源最新版本
     * 站内只做权限校验并签发一次性令牌，实际处理与下载由独立下载服务完成
     * 跳转：http://downloadserver.dupeforums.net/{token}
     */
    public function download(int $id): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['status'] !== 'approved') return $this->abort(404, __('resource.not_found'));

        // 资源作者可免费下载自己的资源，无需购买
        $isAuthor = Auth::check() && (int)$r['user_id'] === (int)Auth::id();
        $isAdmin = Auth::isAdmin();
        if (!$isAuthor && !$isAdmin) {
            // 免费资源需"购买"(免费获取)后才下载；付费资源必须已购买且处于下载有效期内
            $resModel = new Resource();
            if (!$resModel->isPurchased($id, Auth::id())) {
                Flash::error(__('resource.purchase_required'));
                return $this->redirect('/resources/' . $id);
            }
            if ((int)$r['is_free'] !== 1 && !$resModel->hasDownloadAccess($id, Auth::id())) {
                Flash::error(__('resource.access_expired_download'));
                return $this->redirect('/resources/' . $id);
            }
        }
        if (!$r['file_path']) {
            return $this->abort(404, __('resource.file_not_found'));
        }

        // 签发一次性下载令牌并跳转到独立下载服务
        return Response::redirect(DownloadTokenService::create((int)$r['id'], null, Auth::id()));
    }

    /**
     * 下载指定版本
     * 路由: /resources/{id}/download-version/{versionId}
     * 站内只做权限校验并签发一次性令牌
     */
    public function downloadVersion(int $id, int $versionId): Response
    {
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['status'] !== 'approved') return $this->abort(404, __('resource.not_found'));

        // 资源作者可免费下载自己的资源，无需购买
        $isAuthor = Auth::check() && (int)$r['user_id'] === (int)Auth::id();
        $isAdmin = Auth::isAdmin();
        if (!$isAuthor && !$isAdmin) {
            $resModel = new Resource();
            if (!$resModel->isPurchased($id, Auth::id())) {
                Flash::error(__('resource.purchase_required'));
                return $this->redirect('/resources/' . $id . '/versions');
            }
            if ((int)$r['is_free'] !== 1 && !$resModel->hasDownloadAccess($id, Auth::id())) {
                Flash::error(__('resource.access_expired_download'));
                return $this->redirect('/resources/' . $id . '/versions');
            }
        }

        $version = DB::queryOne(
            "SELECT * FROM resource_versions WHERE id=? AND resource_id=?",
            [$versionId, $id]
        );
        if (!$version || !$version['file_path']) {
            return $this->abort(404, __('resource.version_file_not_found'));
        }

        return Response::redirect(DownloadTokenService::create((int)$r['id'], (int)$version['id'], Auth::id()));
    }

    /** 后台预上传（进度条 XHR）：校验+扫描+落盘，暂存 session，提交时认领 */
    public function uploadStage(): Response
    {
        if ($this->request->input('clear')) {
            $this->dropStaged();
            return $this->json(['ok' => true]);
        }
        $file = $this->request->file('file');
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return $this->json(['ok' => false, 'error' => __('resource.file_required')]);
        }
        $res = UploadService::upload($file, 'archive', 'resources');
        if (!$res['ok']) return $this->json(['ok' => false, 'error' => $res['error']]);
        $this->dropStaged();
        $_SESSION['staged_file'] = ['path' => $res['path'], 'name' => $res['orig_name'], 'size' => (int)$file['size'], 'time' => time()];
        return $this->json(['ok' => true, 'name' => $res['orig_name'], 'size' => (int)$file['size']]);
    }

    private function dropStaged(): void
    {
        if (!empty($_SESSION['staged_file']['path'])) {
            @unlink(__DIR__ . '/../../public/' . $_SESSION['staged_file']['path']);
        }
        unset($_SESSION['staged_file']);
    }

    private function stagedFile(): ?array
    {
        $s = $_SESSION['staged_file'] ?? null;
        if (!$s || empty($s['path'])) return null;
        $abs = __DIR__ . '/../../public/' . $s['path'];
        if (!is_file($abs)) { unset($_SESSION['staged_file']); return null; }
        return ['name' => $s['name'], 'type' => 'application/octet-stream', 'tmp_name' => $abs, 'error' => UPLOAD_ERR_OK, 'size' => (int)$s['size']];
    }

    /** 富文本编辑器图片上传（TinyMCE images_upload_url） */
    public function uploadDescriptionImage(): Response
    {
        if (!Auth::check()) return Response::json(['error' => __('error.not_logged_in')], 401);
        $file = $this->request->file('file');
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return Response::json(['error' => __('error.no_file_received')], 400);
        }
        $res = UploadService::upload($file, 'image', 'descriptions');
        if (!$res['ok']) {
            return Response::json(['error' => $res['error']], 400);
        }
        // TinyMCE 要求返回 { location: '图片URL' }
        return Response::json(['location' => url('/' . ltrim($res['path'], '/'))]);
    }

    private function slugify(string $title): string
    {
        // 中文转拼音（SEO 友好），英文/数字保留
        return \App\Core\resource_slug_normalize($title);
    }
}
