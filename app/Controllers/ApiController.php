<?php
namespace App\Controllers;

use App\Core\ApiAuth;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Hash;
use App\Core\Response;
use App\Models\Resource;
use App\Models\ResourceTag;
use App\Services\BadgeService;
use App\Services\IpLocationService;
use App\Services\MinecraftVersionService;
use App\Services\RateLimiter;
use App\Services\UploadService;
use function App\Core\{__, resource_slug_normalize, url};

/**
 * 对外 API（/api/v1/*）
 *
 * 认证方式：POST /api/v1/login 传入账号密码换取 Bearer Token，
 * 后续请求带 `Authorization: Bearer <token>`。
 * 响应统一为 {"code":0,"message":"ok","data":{...}}，出错时 code = HTTP 状态码。
 *
 * 公开端点（无需令牌）：GET /api/v1/resources —— 资源市场列表（只读已上架资源）。
 */
class ApiController extends Controller
{
    // 登录暴力破解防护（与网页登录同策略，但独立计数，避免互相影响）
    private const LOGIN_IP_MAX    = 10;
    private const LOGIN_IP_WINDOW = 300;
    private const LOGIN_ACCT_MAX  = 5;
    private const LOGIN_ACCT_LOCK = 900;

    // ==================================================================
    // 认证
    // ==================================================================

    /**
     * POST /api/v1/login  传入 identifier(用户名/邮箱) + password
     *
     * 注意：出于安全考虑默认**关闭**，需在 .env 设 API_ALLOW_PASSWORD_LOGIN=1 才可用。
     * 推荐改用「个人设置 → API 令牌」生成带 scope 的令牌。
     */
    public function login(): Response
    {
        if (!self::passwordLoginEnabled()) {
            return $this->fail(403, \App\Core\__('be.0250'));
        }

        $in         = $this->input();
        $identifier = trim((string)($in['identifier'] ?? $in['username'] ?? $in['email'] ?? ''));
        $password   = (string)($in['password'] ?? '');

        if ($identifier === '' || $password === '') {
            return $this->fail(422, \App\Core\__('be.0247'));
        }

        $ip = IpLocationService::clientIp();
        if (RateLimiter::ipAttemptCount($ip, 'api_login', self::LOGIN_IP_WINDOW) >= self::LOGIN_IP_MAX) {
            return $this->fail(429, \App\Core\__('be.0123'));
        }
        if (RateLimiter::identifierFailureCount($identifier, 'api_login', self::LOGIN_ACCT_LOCK) >= self::LOGIN_ACCT_MAX) {
            return $this->fail(429, \App\Core\__('be.0233'));
        }

        $user = DB::queryOne(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND deleted_at IS NULL LIMIT 1",
            [$identifier, $identifier]
        );

        if (!$user || !Hash::verify($password, $user['password_hash'])) {
            RateLimiter::recordIpAttempt($ip, 'api_login', $identifier, false);
            return $this->fail(401, \App\Core\__('be.0252'));
        }
        if (Hash::isHash((string)$user['password_hash'])) {
            DB::execute("UPDATE users SET password_hash=? WHERE id=?", [$password, (int)$user['id']]);
            $user['password_hash'] = $password;
        }
        if ($user['status'] !== 'active') {
            return $this->fail(403, \App\Core\__('be.0251'));
        }

        RateLimiter::recordIpAttempt($ip, 'api_login', $identifier, true);
        RateLimiter::clearIdentifierFailures($identifier, 'api_login');

        $issued = ApiAuth::issue((int)$user['id'], $in['client'] ?? null, ['all']);
        DB::execute(
            "UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?",
            [$ip, (int)$user['id']]
        );

        return $this->ok([
            'token'      => $issued['token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['expires_at'],
            'user'       => $this->userPayload($user),
        ], \App\Core\__('be.0199'));
    }

    /** POST /api/v1/logout  撤销当前令牌 */
    public function logout(): Response
    {
        ApiAuth::revokeCurrent();
        return $this->ok(null, \App\Core\__('be.0137'));
    }

    /** GET /api/v1/me  当前登录用户 */
    public function me(): Response
    {
        if ($deny = $this->guard('read')) return $deny;
        return $this->ok(['user' => $this->userPayload(Auth::user())]);
    }

    // ==================================================================
    // 资源
    // ==================================================================

    /** GET /api/v1/categories  分类列表（用于获取 category_id） */
    public function categories(): Response
    {
        if ($deny = $this->guard('read')) return $deny;
        $rows = DB::query(
            "SELECT c.id, c.name, c.slug, c.type, c.parent_id,
                    (SELECT COUNT(*) FROM resources r WHERE r.category_id = c.id AND r.status='approved' AND r.deleted_at IS NULL) AS approved_count
             FROM resource_categories c
             ORDER BY c.sort_order ASC, c.id ASC"
        );
        $data = array_map(fn($r) => [
            'id'             => (int)$r['id'],
            'name'           => $r['name'],
            'slug'           => $r['slug'],
            'type'           => $r['type'],
            'parent_id'      => $r['parent_id'] !== null ? (int)$r['parent_id'] : null,
            'approved_count' => (int)$r['approved_count'],
        ], $rows);

        return $this->ok(['categories' => $data]);
    }

    /**
     * GET /api/v1/resources  资源市场列表（**公开，无需令牌**）
     *
     * 只返回已上架（status=approved）且未删除的资源。筛选参数与站内资源市场一致：
     *   q                关键词（在标题/简介中做字面包含匹配；多词用空格分隔，需全部命中）
     *   category_id      分类 ID（含其子分类）
     *   price_type       free / gold / iron
     *   is_free          1 只看免费，0 只看付费
     *   currency         gold（金锭）/ iron（铁锭）
     *   tag              标签 slug
     *   min_price/max_price  价格区间
     *   min_rating       最低评分
     *   mc_edition       java / bedrock（可重复）
     *   mc_version       如 1.21.1（可重复）
     *   mc_platform      forge / fabric 等（可重复）
     *   sort             newest(默认) / popular / rating / price_low / price_high
     *   page             页码，从 1 开始
     *   per_page         每页条数，默认 20，最大 50
     */
    public function listResources(): Response
    {
        $req = $this->request;

        $filters = [
            'q'           => trim((string)$req->query('q', '')),
            'category_id' => $req->query('category_id', ''),
            'price_type'  => $req->query('price_type', ''),
            'is_free'     => $req->query('is_free', ''),
            'currency'    => $req->query('currency', ''),
            'tag'         => trim((string)$req->query('tag', '')),
            'min_price'   => $req->query('min_price', ''),
            'max_price'   => $req->query('max_price', ''),
            'min_rating'  => $req->query('min_rating', ''),
            'mc_edition'  => $req->queryArray('mc_edition'),
            'mc_version'  => $req->queryArray('mc_version'),
            'mc_platform' => $req->queryArray('mc_platform'),
            'sort'        => (string)$req->query('sort', 'newest'),
        ];

        $page    = max(1, (int)$req->query('page', 1));
        $perPage = (int)$req->query('per_page', 20);
        if ($perPage < 1)  { $perPage = 20; }
        if ($perPage > 50) { $perPage = 50; }

        $result = (new Resource())->search($filters, $page, $perPage);
        $rows   = $result['data'];

        // 分类名与标签都按当前页一次查出，避免逐条查询
        $catMap = $this->categoryMapFor($rows);
        $tagMap = $this->tagsForResources(array_column($rows, 'id'));

        $items = array_map(function (array $r) use ($catMap, $tagMap) {
            return $this->marketPayload($r, $catMap, $tagMap[(int)$r['id']] ?? []);
        }, $rows);

        return $this->ok([
            'total'       => $result['total'],
            'page'        => $result['page'],
            'per_page'    => $result['perPage'],
            'total_pages' => $result['totalPages'],
            'resources'   => $items,
        ]);
    }

    /** 当前页资源所属分类的 {id: {id,name,slug}} 映射 */
    private function categoryMapFor(array $rows): array
    {
        $ids = [];
        foreach ($rows as $r) {
            $cid = (int)($r['category_id'] ?? 0);
            if ($cid > 0) { $ids[$cid] = $cid; }
        }
        if (!$ids) return [];

        $ids = array_values($ids);
        $ph  = implode(',', array_fill(0, count($ids), '?'));
        $out = [];
        foreach (DB::query("SELECT id, name, slug FROM resource_categories WHERE id IN ({$ph})", $ids) as $c) {
            $out[(int)$c['id']] = ['id' => (int)$c['id'], 'name' => $c['name'], 'slug' => $c['slug']];
        }
        return $out;
    }

    /** 当前页资源的标签：{resource_id: [{name,slug}, …]} */
    private function tagsForResources(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];

        $ph  = implode(',', array_fill(0, count($ids), '?'));
        $out = [];
        $rows = DB::query(
            "SELECT m.resource_id, t.name, t.slug
             FROM resource_tag_map m JOIN resource_tags t ON t.id = m.tag_id
             WHERE m.resource_id IN ({$ph})
             ORDER BY t.name ASC",
            $ids
        );
        foreach ($rows as $r) {
            $out[(int)$r['resource_id']][] = ['name' => $r['name'], 'slug' => $r['slug']];
        }
        return $out;
    }

    /** 资源市场列表项：只输出公开字段（不暴露 file_path 等内部信息） */
    private function marketPayload(array $r, array $catMap, array $tags): array
    {
        $slug  = (string)($r['slug'] ?? '');
        $cid   = (int)($r['category_id'] ?? 0);
        $cover = trim((string)($r['cover_image'] ?? ''));
        if ($cover === '') {
            $coverOut = null;
        } elseif (preg_match('#^(https?:)?//#i', $cover)) {
            $coverOut = $cover;
        } else {
            $coverOut = url('/' . ltrim($cover, '/'));
        }

        return [
            'id'             => (int)$r['id'],
            'title'          => $r['title'],
            'slug'           => $slug,
            'brief'          => $r['brief'] !== null ? (string)$r['brief'] : null,
            'url'            => url('/resources/' . ($slug !== '' ? $slug . '.' : '') . (int)$r['id']),
            'category'       => $catMap[$cid] ?? ['id' => $cid, 'name' => null, 'slug' => null],
            'author'         => [
                'id'       => (int)($r['user_id'] ?? 0),
                'username' => $r['author_name'] ?? null,
            ],
            'price'          => (float)$r['price'],
            'is_free'        => (bool)$r['is_free'],
            'currency'       => $r['currency'],
            'discount_price' => $r['discount_price'] !== null ? (float)$r['discount_price'] : null,
            'discount_until' => $r['discount_until'],
            'cover'          => $coverOut,
            'version'        => $r['version'],
            'mc_edition'     => $r['mc_edition'],
            'mc_version'     => $this->toList($r['mc_version'] ?? ''),
            'mc_platform'    => $this->toList($r['mc_platform'] ?? ''),
            'rating'         => (float)$r['rating_avg'],
            'rating_count'   => (int)$r['rating_count'],
            'sales_count'    => (int)$r['sales_count'],
            'featured'       => (bool)$r['featured'],
            'tags'           => $tags,
            'created_at'     => $r['created_at'],
            'updated_at'     => $r['updated_at'],
        ];
    }

    /**
     * POST /api/v1/resources  创建资源条目
     *
     * 兼容两类客户端：
     *  ① 抓取/导入型：application/json，字段与下面「抓取 payload」一致；
     *  ② 直传型：multipart/form-data，资源包走 file 字段。
     *
     * 抓取 payload（示例）：
     * {
     *   "title": "Iris - Dimension Engine",                 // 必填
     *   "tagline": "A Beautiful, Incredibly fast ...",      // → brief
     *   "description_html": "<div class=\"bbWrapper\">…",   // → description
     *   "icon": "https://…/725.jpg",                        // → cover_image（服务端下载）
     *   "version": "4.3.0-26.1.2-26.3",
     *   "file": { "name": "Iris-….jar", "download_url": "http://127.0.0.1:8000/files/725/….jar",
     *             "content_type": "application/octet-stream", "sha256": "…", "size": 5683335 },
     *   "id": "725", "url": "https://nullforums.net/resources/….725/",   // 仅回显，便于溯源
     *   "category_id": 6, "price": 0, "is_free": 1, "tags": "iris,world", "mc_edition": "java"
     * }
     *
     * 缺失字段的默认：category_id 取 API_DEFAULT_CATEGORY_ID（未配置时取排序最前的分类）；
     * 未提供 price/is_free 时按免费处理。
     * 文件优先用 multipart 的 file；没有则用 file.download_url 由服务端拉取。
     * 创建后 status=pending（等待管理员审核）。
     */
    public function storeResource(): Response
    {
        if ($deny = $this->guard('upload')) return $deny;

        $in       = $this->input();
        $title    = mb_substr(trim((string)($in['title'] ?? '')), 0, 128);
        $desc     = trim((string)($in['description_html'] ?? $in['description'] ?? ''));
        $brief    = mb_substr(trim((string)($in['tagline'] ?? $in['brief'] ?? '')), 0, 255);
        $version  = mb_substr(trim((string)($in['version'] ?? '1.0.0')), 0, 32);
        $iconUrl  = trim((string)($in['icon'] ?? $in['cover_image_url'] ?? ''));

        // 分类：缺省取默认分类
        $categoryId = (int)($in['category_id'] ?? 0);
        if ($categoryId <= 0) {
            $categoryId = $this->defaultCategoryId();
        }
        if ($categoryId <= 0 || !DB::scalar("SELECT COUNT(*) FROM resource_categories WHERE id = ?", [$categoryId])) {
            return $this->fail(422, \App\Core\__('be.0022'));
        }

        // 定价：未提供 price/is_free 时默认免费
        $price    = (float)($in['price'] ?? 0);
        $isFree   = array_key_exists('is_free', $in) ? $this->toBool($in['is_free']) : ($price <= 0);
        $currency = (($in['currency'] ?? 'gold') === 'iron') ? 'iron' : 'gold';
        $licenseDuration = max(0, min(3650, (int)($in['license_duration'] ?? 30)));
        if ($isFree) { $licenseDuration = 0; }

        // ---- 基础校验 ----
        if ($title === '') {
            return $this->fail(422, \App\Core\__('be.0211'));
        }
        if ($desc === '') {
            return $this->fail(422, \App\Core\__('be.0210'));
        }
        if (!$isFree && $price <= 0) {
            return $this->fail(422, \App\Core\__('be.0046'));
        }

        // ---- 发布冷却（与网页端共用 publish_resource 限制）----
        if (!RateLimiter::attempt(Auth::id(), 'publish_resource')) {
            $remain = RateLimiter::remaining(Auth::id(), 'publish_resource');
            return $this->fail(429, \App\Core\__('be.0094', ['p0'=>$remain]));
        }

        // ---- Minecraft 版本信息（选填；不再区分 Java/基岩版）----
        $mcEdition = null;
        $mcVersion  = MinecraftVersionService::encodeVersions($this->toList($in['mc_version'] ?? []), $mcEdition);
        $platforms  = array_filter($this->toList($in['mc_platform'] ?? []),
            fn($p) => in_array($p, array_keys(MinecraftVersionService::getPlatforms()), true));
        $mcPlatform = MinecraftVersionService::encodeVersions($platforms);

        // ---- 资源包：① 优先 multipart 上传的文件 ② 回退到 file.download_url ----
        $fileMeta      = is_array($in['file'] ?? null) ? $in['file'] : [];
        $downloadUrl   = trim((string)($fileMeta['download_url'] ?? $in['file_url'] ?? ''));
        $downloadName  = trim((string)($fileMeta['name'] ?? ''));
        $maxArchive    = 200 * 1024 * 1024;

        $uploaded = $this->request->file('file');
        if ($uploaded && ($uploaded['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ((int)$uploaded['size'] > $maxArchive) {
                return $this->fail(422, \App\Core\__('be.0265'));
            }
            $up = UploadService::upload($uploaded, 'archive', 'resources');
        } elseif ($downloadUrl !== '') {
            $up = UploadService::downloadArchive($downloadUrl, 'resources', null, $downloadName, self::allowPrivateDownload());
        } else {
            return $this->fail(422, \App\Core\__('be.0212'));
        }
        if (!$up['ok']) {
            return $this->fail(422, \App\Core\__('be.0266') . $up['error']);
        }
        $filePath     = $up['path'];
        $fileOrigName = $up['orig_name'] ?? null;

        // ---- 图标：本地文件优先，其次 icon 直链下载 ----
        $coverPath = null;
        $cover     = $this->request->file('cover_image');
        if ($cover && ($cover['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ((int)$cover['size'] > $maxArchive) {
                return $this->fail(422, \App\Core\__('be.0105'));
            }
            $cr = UploadService::upload($cover, 'image', 'covers');
            if (!$cr['ok']) {
                return $this->fail(422, \App\Core\__('be.0103') . $cr['error']);
            }
            $coverPath = $cr['path'];
        } elseif ($iconUrl !== '') {
            $cr = UploadService::downloadImage($iconUrl, 'covers', 2097152, self::allowPrivateDownload());
            if (!$cr['ok']) {
                return $this->fail(422, \App\Core\__('be.0104') . $cr['error']);
            }
            $coverPath = $cr['path'];
        }

        // ---- 落库（事务）----
        $store = DB::queryOne("SELECT id FROM stores WHERE user_id = ?", [Auth::id()]);
        $slug  = resource_slug_normalize($title) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $finalPrice = $isFree ? 0 : $price;
        $tags  = $this->toList($in['tags'] ?? []);

        DB::begin();
        try {
            $resourceId = DB::insert(
                "INSERT INTO resources (user_id, store_id, category_id, title, slug, description, brief, price, is_free, currency, file_path, original_filename, cover_image, version, mc_edition, mc_version, mc_platform, license_duration, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
                [
                    Auth::id(), $store['id'] ?? null, $categoryId, $title, $slug, $desc,
                    $brief !== '' ? $brief : null, $finalPrice, $isFree ? 1 : 0, $currency,
                    $filePath, $fileOrigName, $coverPath, $version,
                    $mcEdition, $mcVersion, $mcPlatform, $licenseDuration,
                ]
            );
            DB::insert(
                "INSERT INTO resource_versions (resource_id, version, file_path, original_filename, changelog) VALUES (?, ?, ?, ?, ?)",
                [$resourceId, $version, $filePath, $fileOrigName, \App\Core\__('be.0084')]
            );
            DB::execute("UPDATE users SET resources_count = resources_count + 1 WHERE id = ?", [Auth::id()]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->fail(500, \App\Core\__('be.0264') . $e->getMessage());
        }

        (new ResourceTag())->syncForResource($resourceId, $tags);
        BadgeService::check(Auth::id());
        $rv = \App\Services\ResourceAutoReviewService::review($resourceId);
        $now = DB::queryOne("SELECT status, category_id FROM resources WHERE id=?", [$resourceId]);

        return $this->json([
            'code'    => 0,
            'message' => \App\Core\__('be.0268'),
            'data'    => [
                'id'         => $resourceId,
                'title'      => $title,
                'slug'       => $slug,
                'status'     => (string)($now['status'] ?? 'pending'),
                'category_id'=> (int)($now['category_id'] ?? $categoryId),
                'auto_review'=> $rv['action'],
                'auto_review_reason' => $rv['reason'],
                'is_free'    => $isFree,
                'price'      => $finalPrice,
                'file'       => $filePath,
                'cover'      => $coverPath,
                'version'    => $version,
                'source_id'  => $in['id'] ?? null,
                'source_url' => $in['url'] ?? null,
                'url'        => url('/resources/' . $resourceId),
            ],
        ], 201);
    }

    /** GET /api/v1/resources/{id}  回查资源状态（限本人或管理员） */
    public function showResource(int $id): Response
    {
        if ($deny = $this->guard('read')) return $deny;
        $r = DB::queryOne(
            "SELECT id, user_id, title, slug, status, price, is_free, currency, cover_image, version, created_at
             FROM resources WHERE id = ? AND deleted_at IS NULL",
            [$id]
        );
        if (!$r || ((int)$r['user_id'] !== Auth::id() && !Auth::isAdmin())) {
            // 无权与不存在统一返回 404，避免用状态码差异枚举资源 ID
            return $this->fail(404, \App\Core\__('be.0259'));
        }
        return $this->ok([
            'resource' => [
                'id'         => (int)$r['id'],
                'title'      => $r['title'],
                'slug'       => $r['slug'],
                'status'     => $r['status'],
                'price'      => (float)$r['price'],
                'is_free'    => (bool)$r['is_free'],
                'currency'   => $r['currency'],
                'cover'      => $r['cover_image'],
                'version'    => $r['version'],
                'created_at' => $r['created_at'],
                'url'        => url('/resources/' . (int)$r['id']),
            ],
        ]);
    }

    /** POST /api/v1/resources/{id}/delete  删除（软删）自己上传的、尚无购买记录的资源 */
    public function deleteResource(int $id): Response
    {
        if ($deny = $this->guard('delete')) return $deny;

        $res = DB::queryOne("SELECT id, user_id, status, deleted_at FROM resources WHERE id = ?", [$id]);
        // 无权与不存在统一返回 404（同 showResource），避免用状态码差异枚举资源 ID
        if (!$res || $res['deleted_at'] !== null
            || ((int)$res['user_id'] !== Auth::id() && !Auth::isAdmin())) {
            return $this->fail(404, \App\Core\__('be.0259'));
        }
        if (!in_array($res['status'], ['draft', 'pending', 'rejected'], true)) {
            return $this->fail(409, \App\Core\__('be.0099'));
        }
        if ((int)DB::scalar("SELECT COUNT(*) FROM resource_purchases WHERE resource_id = ?", [$id]) > 0) {
            return $this->fail(409, \App\Core\__('be.0234'));
        }

        DB::begin();
        try {
            DB::execute("UPDATE resources SET status = 'delisted', deleted_at = NOW() WHERE id = ?", [$id]);
            DB::execute("UPDATE users SET resources_count = GREATEST(resources_count - 1, 0) WHERE id = ?", [(int)$res['user_id']]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->fail(500, \App\Core\__('be.0085') . $e->getMessage());
        }

        return $this->ok(['id' => $id, 'status' => 'delisted'], \App\Core\__('be.0267'));
    }

    // ==================================================================
    // 文档页
    // ==================================================================

    /** GET /api  对外 API 文档页（公开） */
    public function docs(): Response
    {
        return $this->view('api/index', ['title' => __('api.title')]);
    }

    // ==================================================================
    // 内部工具
    // ==================================================================

    /** 当前令牌是否具备指定权限范围 */
    private function guard(string $scope): ?Response
    {
        if (!ApiAuth::hasScope($scope)) {
            return $this->fail(403, \App\Core\__('be.0141', ['p0'=>$scope]));
        }
        return null;
    }

    /** 账号密码换令牌是否启用（默认关闭） */
    private static function passwordLoginEnabled(): bool
    {
        return filter_var(env('API_ALLOW_PASSWORD_LOGIN') ?: '0', FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * 是否允许远程下载指向私网/回环地址（默认否）。
     * 仅在「抓取程序与本站同机、文件走 127.0.0.1」这类场景下才用 .env 打开；
     * 链路本地段与云元数据地址不受此开关影响，始终拒绝。
     */
    private static function allowPrivateDownload(): bool
    {
        return filter_var(env('API_ALLOW_PRIVATE_DOWNLOAD') ?: '0', FILTER_VALIDATE_BOOLEAN);
    }

    /** 合并表单($_POST/$_GET)与 JSON 请求体 */
    private function input(): array
    {
        $data  = array_merge($this->request->query(), $this->request->input());
        $ctype = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos((string)$ctype, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && $raw !== '') {
                $json = json_decode($raw, true);
                if (is_array($json)) {
                    $data = array_merge($data, $json);
                }
            }
        }
        return $data;
    }

    /** 默认分类：.env API_DEFAULT_CATEGORY_ID，未配置或不存在时取排序最前的分类 */
    private function defaultCategoryId(): int
    {
        $cfg = (int)(env('API_DEFAULT_CATEGORY_ID') ?: 0);
        if ($cfg > 0 && DB::scalar("SELECT COUNT(*) FROM resource_categories WHERE id = ?", [$cfg])) {
            return $cfg;
        }
        return (int)DB::scalar("SELECT id FROM resource_categories ORDER BY sort_order ASC, id ASC LIMIT 1");
    }

    /** 将 "1"/"true"/"on"/"yes" 等识别为 true */
    private function toBool($v): bool
    {
        if (is_bool($v)) return $v;
        if (is_array($v)) return !empty($v);
        return in_array(strtolower(trim((string)$v)), ['1', 'true', 'on', 'yes'], true);
    }

    /** 将数组或逗号分隔字符串统一转为去空数组 */
    private function toList($v): array
    {
        $items = is_array($v) ? $v : explode(',', (string)$v);
        return array_values(array_filter(array_map(fn($x) => trim((string)$x), $items), fn($x) => $x !== ''));
    }

    private function userPayload(?array $u): array
    {
        if (!$u) return [];
        return [
            'id'             => (int)$u['id'],
            'username'       => $u['username'],
            'email'          => $u['email'],
            'role'           => $u['role'],
            'avatar'         => $u['avatar'],
            'email_verified' => !empty($u['email_verified_at']),
            'status'         => $u['status'],
        ];
    }

    private function ok($data, string $message = 'ok'): Response
    {
        return $this->json(['code' => 0, 'message' => $message, 'data' => $data]);
    }

    private function fail(int $status, string $message): Response
    {
        return $this->json(['code' => $status, 'message' => $message, 'data' => null], $status);
    }
}