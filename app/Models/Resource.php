<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class Resource extends Model
{
    protected string $table = 'resources';
    protected bool $softDelete = true;
    protected array $fillable = ['user_id','store_id','category_id','title','slug','description','price','is_free','currency','file_path','cover_image','version','sales_count','rating_avg','rating_count','status','featured','discount_price','discount_until','license_duration'];

    /** 资源详情（含作者、分类） */
    public function findDetail($id): ?array
    {
        return DB::queryOne(
            "SELECT r.*, u.username AS author_name, u.avatar AS author_avatar,
                    l.name AS author_level,
                    c.name AS category_name, c.slug AS category_slug
             FROM resources r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN user_levels l ON l.id = u.level_id
             LEFT JOIN resource_categories c ON c.id = r.category_id
             WHERE r.id = ? AND r.deleted_at IS NULL",
            [$id]
        );
    }

    /** 列表查询（带筛选） */
    public function search(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ["r.status='approved'", "r.deleted_at IS NULL"];
        $params = [];

        /**
         * 组装「每个关键词都命中」的 SQL：词内各列 OR，词与词之间 AND。
         * 用 LOCATE 做字面包含（不受 LIKE 通配符与转义影响，且随 utf8mb4_unicode_ci 大小写不敏感）。
         */
        $buildKeywordClause = static function (array $terms, array $cols, array &$out): string {
            $groups = [];
            foreach ($terms as $t) {
                $ors = [];
                foreach ($cols as $c) {
                    $ors[] = "LOCATE(?, {$c}) > 0";
                    $out[] = $t;
                }
                $groups[] = '(' . implode(' OR ', $ors) . ')';
            }
            return '(' . implode(' AND ', $groups) . ')';
        };

        if (!empty($filters['category_id'])) {
            $catModel = new ResourceCategory();
            $catIds = $catModel->descendantIds((int)$filters['category_id']);
            $placeholders = implode(',', array_fill(0, count($catIds), '?'));
            $where[] = "r.category_id IN ({$placeholders})";
            $params = array_merge($params, $catIds);
        }
        if (isset($filters['is_free']) && $filters['is_free'] !== '') {
            $where[] = "r.is_free = ?";
            $params[] = (int)$filters['is_free'];
        }
        if (!empty($filters['currency'])) {
            $where[] = "r.currency = ?";
            $params[] = $filters['currency'];
        }
        if (!empty($filters['price_type'])) {
            if ($filters['price_type'] === 'free') {
                $where[] = "r.is_free = 1";
            } elseif ($filters['price_type'] === 'gold') {
                $where[] = "r.is_free = 0 AND r.currency = 'gold'";
            } elseif ($filters['price_type'] === 'iron') {
                $where[] = "r.is_free = 0 AND r.currency = 'iron'";
            }
        }
        if (!empty($filters['tag'])) {
            $where[] = "EXISTS(SELECT 1 FROM resource_tag_map m JOIN resource_tags t ON t.id=m.tag_id WHERE m.resource_id=r.id AND t.slug=?)";
            $params[] = $filters['tag'];
        }
        // 关键词分词：按空白切分，丢弃单字符与纯符号词；所有词都命中才算匹配（AND）
        $terms = [];
        $rawQ = trim((string)($filters['q'] ?? ''));
        if ($rawQ !== '') {
            foreach (preg_split('/\s+/u', $rawQ, -1, PREG_SPLIT_NO_EMPTY) as $t) {
                if (mb_strlen($t) >= 2 && preg_match('/[\p{L}\p{N}]/u', $t)) { $terms[] = $t; }
            }
            if (empty($terms)) { $terms[] = $rawQ; }   // 极短关键词仍允许检索
        }
        if (!empty($filters['min_price']) || ($filters['min_price'] ?? '') === '0') {
            $where[] = "r.price >= ?";
            $params[] = (float)$filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $where[] = "r.price <= ?";
            $params[] = (float)$filters['max_price'];
        }
        if (!empty($filters['min_rating'])) {
            $where[] = "r.rating_avg >= ?";
            $params[] = (float)$filters['min_rating'];
        }
        // Minecraft 版本筛选（支持多值；统一扁平版本，不再区分 Java/基岩版）
        if (!empty($filters['mc_version'])) {
            // mc_version 存储为逗号分隔的多值字符串，多选时用多个 FIND_IN_SET OR 连接
            $versions = is_array($filters['mc_version']) ? $filters['mc_version'] : [$filters['mc_version']];
            $versions = array_filter($versions);
            if (!empty($versions)) {
                $clauses = [];
                foreach ($versions as $v) {
                    $clauses[] = "FIND_IN_SET(?, r.mc_version) > 0";
                    $params[] = $v;
                }
                $where[] = '(' . implode(' OR ', $clauses) . ')';
            }
        }
        if (!empty($filters['mc_platform'])) {
            $platforms = is_array($filters['mc_platform']) ? $filters['mc_platform'] : [$filters['mc_platform']];
            $platforms = array_filter($platforms);
            if (!empty($platforms)) {
                // mc_platform 存储为逗号分隔的多值字符串，用 FIND_IN_SET 匹配
                $clauses = [];
                foreach ($platforms as $p) {
                    $clauses[] = "FIND_IN_SET(?, r.mc_platform) > 0";
                    $params[] = $p;
                }
                $where[] = '(' . implode(' OR ', $clauses) . ')';
            }
        }

        // 关键词优先匹配「标题 + 简介」这两个干净字段（描述是抓取来的大段 HTML，命中噪声极大）
        $kwParamCount = 0;
        if (!empty($terms)) {
            $kwParams = [];
            $where[] = $buildKeywordClause($terms, ['r.title', 'r.brief'], $kwParams);
            $params = array_merge($params, $kwParams);
            $kwParamCount = count($kwParams);
        }

        $order = match($filters['sort'] ?? 'newest') {
            'popular'   => 'r.sales_count DESC',
            'rating'    => 'r.rating_avg DESC, r.rating_count DESC',
            'price_low' => 'r.price ASC',
            'price_high'=> 'r.price DESC',
            // 最新发布：发了新版本也排到最前（updated_at 在新版本上传时更新）
            default     => 'COALESCE(r.updated_at, r.created_at) DESC',
        };

        $whereSql = implode(' AND ', $where);
        $total = (int)DB::scalar("SELECT COUNT(*) FROM resources r WHERE {$whereSql}", $params);

        // 标题/简介无命中时，退回「标题 + 简介 + 描述」再搜一次，兼顾召回
        // （仅在关键词长度 ≥2 时退回：单个字符/符号退回描述会命中几乎全部资源，没有意义）
        if ($total === 0 && !empty($terms) && mb_strlen($rawQ) >= 2) {
            $fbParams = [];
            $fbClause = $buildKeywordClause($terms, ['r.title', 'r.brief', 'r.description'], $fbParams);
            $params = array_merge(array_slice($params, 0, count($params) - $kwParamCount), $fbParams);
            array_pop($where);
            $where[] = $fbClause;
            $whereSql = implode(' AND ', $where);
            $total = (int)DB::scalar("SELECT COUNT(*) FROM resources r WHERE {$whereSql}", $params);
        }

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        // 相关度优先：标题完全等于关键词 > 标题以关键词开头 > 标题包含关键词 > 用户选择的排序
        $orderSql = $order;
        $orderParams = [];
        if ($rawQ !== '') {
            $orderSql = "(r.title = ?) DESC, (LOCATE(?, r.title) = 1) DESC, (LOCATE(?, r.title) > 0) DESC, {$order}";
            $orderParams[] = $rawQ;
            $orderParams[] = $rawQ;
            $orderParams[] = $rawQ;
        }

        $rows = DB::query(
            "SELECT r.*, u.username AS author_name
             FROM resources r JOIN users u ON u.id = r.user_id
             WHERE {$whereSql}
             ORDER BY {$orderSql}
             LIMIT {$perPage} OFFSET {$offset}",
            array_merge($params, $orderParams)
        );

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages];
    }

    /**
     * 相关资源推荐。
     *
     * 相关度 = 关键词匹配（标题 / 简介 / 标签 / 兼容平台；中文按 2-gram、英文数字按词）
     *        + 同分类 + 同作者 + 同版本 + 热度 + 评分 + 新近度；
     * 然后在「分数最高的候选池」内做加权随机抽取（不放回），并避开上一次已展示过的组合，
     * 因此每次刷新都会换一批，但始终偏向与当前资源最相关的内容。
     *
     * @param array $current  当前资源行（含 id/title/brief/category_id/user_id/mc_edition/mc_platform）
     * @param array $tagNames 当前资源的标签名
     * @param int   $limit    返回条数
     */
    public function related(array $current, array $tagNames = [], int $limit = 4): array
    {
        $currentId = (int)($current['id'] ?? 0);
        if ($currentId <= 0 || $limit <= 0) {
            return [];
        }
        $catId = (int)($current['category_id'] ?? 0);

        // 候选池：全站已上架资源（同分类优先、其次热度/新近排序，供总量过大时截断）
        // 标签用一次聚合子查询带出，避免每行再查一次
        $candidates = DB::query(
            "SELECT r.*, u.username AS author_name, tt.tag_text
             FROM resources r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN (
                 SELECT m.resource_id, GROUP_CONCAT(t.name SEPARATOR ' ') AS tag_text
                 FROM resource_tag_map m
                 JOIN resource_tags t ON t.id = m.tag_id
                 GROUP BY m.resource_id
             ) tt ON tt.resource_id = r.id
             WHERE r.status = 'approved' AND r.deleted_at IS NULL AND r.id <> ?
             ORDER BY (r.category_id = ?) DESC, r.sales_count DESC, r.created_at DESC
             LIMIT 500",
            [$currentId, $catId]
        );
        if (empty($candidates)) {
            return [];
        }

        $features = self::keywordFeatures($current, $tagNames);
        $authorId = (int)($current['user_id'] ?? 0);
        $edition = (string)($current['mc_edition'] ?? '');
        $now = time();

        $scored = [];
        foreach ($candidates as $c) {
            $titleL  = mb_strtolower((string)$c['title'], 'UTF-8');
            $briefL  = mb_strtolower((string)($c['brief'] ?? ''), 'UTF-8');
            $tagL    = mb_strtolower((string)($c['tag_text'] ?? ''), 'UTF-8');
            $platL   = mb_strtolower((string)($c['mc_platform'] ?? ''), 'UTF-8');

            // 关键词命中：候选的标题/标签/平台权重更高，简介次之
            $kw = 0.0;
            foreach ($features as $word => $weight) {
                $hit = 0;
                if (str_contains($titleL, $word)) $hit += 3;
                if ($briefL !== '' && str_contains($briefL, $word)) $hit += 1;
                if ($tagL !== '' && str_contains($tagL, $word)) $hit += 4;
                if ($platL !== '' && str_contains($platL, $word)) $hit += 3;
                if ($hit > 0) {
                    $kw += $weight * $hit;
                }
            }

            $score = $kw;
            if ($catId > 0 && (int)$c['category_id'] === $catId) $score += 8;
            if ($authorId > 0 && (int)$c['user_id'] === $authorId) $score += 3;
            if ($edition !== '' && (string)($c['mc_edition'] ?? '') === $edition) $score += 2;
            $score += min(3.0, (int)$c['sales_count'] / 40);                 // 热度（封顶，避免只推爆款）
            $score += min(2.0, (float)$c['rating_avg'] * 0.5);               // 评分
            $ageDays = max(0.0, ($now - (int)strtotime((string)$c['created_at'])) / 86400);
            $score += max(0.0, 2.0 - $ageDays / 90);                          // 新近度

            unset($c['tag_text']);
            $score = max(0.05, $score);
            $c['_score'] = $score;
            // 抽样权重：分数做平方放大，让「更相关」的明显更容易被抽中；再叠随机扰动保证刷新不重样
            $c['_weight'] = ($score * $score) * (0.7 + 0.6 * (mt_rand() / mt_getrandmax()));
            $scored[] = $c;
        }

        usort($scored, static fn(array $a, array $b): int => $b['_score'] <=> $a['_score']);
        $poolSize = max($limit * 3, 12);
        $pool = array_slice($scored, 0, min(count($scored), $poolSize));

        // 避开上一次给同一资源展示过的条目（池子足够大时才避让），保证「刷新即换一批」
        $seen = array_map('intval', is_array($_SESSION['_related_seen'][$currentId] ?? null) ? $_SESSION['_related_seen'][$currentId] : []);
        if (!empty($seen)) {
            $fresh = array_values(array_filter($pool, static fn(array $c): bool => !in_array((int)$c['id'], $seen, true)));
            if (count($fresh) >= $limit) {
                $pool = $fresh;
            }
        }

        // 加权随机抽取（不放回）
        $picked = [];
        $items = array_values($pool);
        while (count($picked) < $limit && !empty($items)) {
            $total = 0.0;
            foreach ($items as $it) {
                $total += (float)$it['_weight'];
            }
            if ($total <= 0.0) {
                $idx = (int)array_rand($items);
            } else {
                $r = (mt_rand() / mt_getrandmax()) * $total;
                $idx = count($items) - 1;
                $acc = 0.0;
                foreach ($items as $i => $it) {
                    $acc += (float)$it['_weight'];
                    if ($acc >= $r) { $idx = $i; break; }
                }
            }
            $picked[] = $items[$idx];
            array_splice($items, $idx, 1);
        }

        // 记录本次结果，供下次刷新避让（顺带限制会话体积）
        $_SESSION['_related_seen'][$currentId] = array_map(static fn(array $x): int => (int)$x['id'], $picked);
        if (count($_SESSION['_related_seen']) > 60) {
            $_SESSION['_related_seen'] = array_slice($_SESSION['_related_seen'], -40, null, true);
        }

        foreach ($picked as &$p) {
            unset($p['_score'], $p['_weight']);
        }
        unset($p);
        return $picked;
    }

    /**
     * 从当前资源提取「关键词 => 权重」特征。
     * 英文/数字按词切分（去掉通用词），中文按连续汉字段滑 2-gram（无需分词器也能体现相似度）。
     */
    private static function keywordFeatures(array $current, array $tagNames): array
    {
        $sources = [
            [(string)($current['title'] ?? ''), 3],
            [(string)($current['brief'] ?? ''), 1],
            [implode(' ', array_filter(array_map('strval', $tagNames))), 4],
            [(string)($current['mc_platform'] ?? ''), 3],
        ];

        // 无区分度的通用词：几乎每个资源都有，命中不能代表相关
        $stop = [
            'the','and','for','with','from','that','this','your','you','are','was','were','all','any','new','one','two',
            'can','not','but','use','using','into','out','off','per','via','its','has','have','will','more','most',
            'minecraft','plugin','plugins','premium','resource','resources','free','version','data','file','files',
            'addon','addons','support','supporting','based','fully','also','when','while','their','them','than','then',
        ];

        $tokens = [];
        foreach ($sources as [$text, $weight]) {
            $text = trim((string)$text);
            if ($text === '') {
                continue;
            }
            if (preg_match_all('/[A-Za-z0-9][A-Za-z0-9._\-]*/', $text, $m)) {
                foreach ($m[0] as $w) {
                    $w = strtolower(trim($w, '._-'));
                    if (strlen($w) < 3 || in_array($w, $stop, true)) {
                        continue;
                    }
                    $tokens[$w] = max($tokens[$w] ?? 0, $weight);
                }
            }
            if (preg_match_all('/\p{Han}+/u', $text, $m)) {
                foreach ($m[0] as $run) {
                    $len = mb_strlen($run, 'UTF-8');
                    for ($i = 0; $i + 1 < $len; $i++) {
                        $bg = mb_substr($run, $i, 2, 'UTF-8');
                        $tokens[$bg] = max($tokens[$bg] ?? 0, $weight);
                    }
                }
            }
        }

        arsort($tokens);
        return array_slice($tokens, 0, 60, true);
    }

    /** 是否已购买 */
    public function isPurchased(int $resourceId, int $userId): bool
    {
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM resource_purchases WHERE resource_id=? AND buyer_id=? AND refunded=0",
            [$resourceId, $userId]
        ) > 0;
    }

    /**
     * 是否处于下载有效期内（付费资源下载前检查）。
     * 有效期仅表现为「购买后在此期间可任意下载」，不再签发许可证密钥。
     */
    public function hasDownloadAccess(int $resourceId, int $userId): bool
    {
        return (int)DB::scalar(
            "SELECT COUNT(*) FROM resource_purchases
             WHERE resource_id=? AND buyer_id=? AND refunded=0
               AND (expires_at IS NULL OR expires_at > NOW())",
            [$resourceId, $userId]
        ) > 0;
    }

    /** 重算评分 */
    public function recalcRating(int $resourceId): void
    {
        $row = DB::queryOne(
            "SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM resource_reviews WHERE resource_id=?",
            [$resourceId]
        );
        DB::execute(
            "UPDATE resources SET rating_avg=?, rating_count=? WHERE id=?",
            [round((float)($row['avg'] ?? 0), 2), (int)($row['cnt'] ?? 0), $resourceId]
        );
    }
}
