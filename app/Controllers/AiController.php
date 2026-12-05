<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Response;
use App\Models\Resource;
use App\Services\IpLocationService;
use App\Services\MinecraftVersionService;
use App\Services\RateLimiter;
use function App\Core\{__, resource_url, url};

/**
 * Dupe Intelligence —— 站内 AI 助手后端
 *
 * 端点：POST /ai/chat（走全局 CSRF 校验，因为路径不在 /api/* 豁免名单内）
 * 入参：_csrf / message / page(profile|market) / user_id / q / history(JSON)
 * 出参：{"code":0,"message":"ok","data":{"text":"…","results":[资源卡片…],"query":"…"}}
 *
 * 检索资源：走 Responses API 的 function calling——
 *   第 1 轮把 search_resources 工具交给模型，由模型决定是否要搜、并给出结构化检索条件；
 *   命中工具调用后，后端复用站内 Resource::search()（与 /search、/resources 同一套口径）查库，
 *   把候选回传给模型；第 2 轮模型从候选里筛选并说明理由，末尾用 [PICK:…] 标出推荐编号。
 *   这里只允许一轮工具调用，最多 2 次模型请求。
 *
 * 密钥只存在 .env（ARK_API_KEY），前端拿不到；调用由服务端代理。
 */
class AiController extends Controller
{
    /**
     * QQ机器人免CSRF AI聊天接口
     */
    public function apiChat(): \App\Core\Response
    {
        $message = trim($_POST['message'] ?? '');
        if (!$message) {
            return json(['code' => 400, 'message' => 'message required']);
        }
        try {
            $base = rtrim((string)(env('ARK_BASE_URL') ?: 'https://ark.cn-beijing.volces.com/api/v3'), '/');
            $model = (string)(env('ARK_MODEL') ?: 'doubao-seed-2-0-mini-260428');
            $instructions = '你是DupeIntelligence，DupeForums（dupeforums.net）站内AI助手。简洁回答用户关于Minecraft资源、插件、模组的问题。用中文回答，遵守公序良俗。';
            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $instructions],
                    ['role' => 'user', 'content' => $message]
                ],
                'max_tokens' => 500
            ];
            $ch = curl_init($base . '/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . env('ARK_API_KEY'),
                    'Content-Type: application/json'
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
            ]);
            $resp = json_decode(curl_exec($ch), true);
            curl_close($ch);
            $reply = $resp['choices'][0]['message']['content'] ?? '抱歉，暂时无法回答';
            return json(['code' => 0, 'data' => ['text' => $reply]]);
        } catch (\Throwable $e) {
            return json(['code' => 500, 'message' => $e->getMessage()]);
        }
    }

    private const MSG_MAX_LEN  = 600;      // 单条提问上限
    private const HISTORY_MAX  = 6;        // 最多带 6 条历史轮次
    private const USER_LIMIT   = 20;       // 每个登录用户 10 分钟内提问上限
    private const USER_WINDOW  = 600;
    private const IP_LIMIT     = 60;       // 每个 IP 10 分钟内提问上限
    private const IP_WINDOW    = 600;
    private const TIMEOUT      = 45;       // 单次 Ark 请求超时（秒）
    private const MAX_TOKENS   = 1200;     // 单次回答的 token 上限（含思考 token）
    private const SEARCH_LIMIT = 8;        // 查库取候选条数
    private const MAX_RESULTS  = 5;        // 面板里最多展示的卡片数

    public function chat(): Response
    {
        if ((string)(env('AI_ENABLED') ?: '1') === '0') {
            return $this->fail(403, __('ai.disabled'));
        }

        // 已切换为本地 MiniMind 模型，无需外部 ARK 密钥。

        $user = Auth::user();
        $guestAllowed = (string)(env('AI_ALLOW_GUEST') ?: '0') === '1';
        if (!$user && !$guestAllowed) {
            return $this->fail(401, __('ai.login_required'));
        }

        // ---- 限流：会话内按用户计数 + 按 IP 计数 ----
        $now = time();
        $hits = $_SESSION['_ai_hits'] ?? [];
        if (!is_array($hits)) $hits = [];
        $hits = array_values(array_filter($hits, fn($t) => ($now - (int)$t) < self::USER_WINDOW));
        if (count($hits) >= self::USER_LIMIT) {
            return $this->fail(429, __('ai.limit'));
        }
        $ip = IpLocationService::clientIp();
        if (RateLimiter::ipAttemptCount($ip, 'ai_chat', self::IP_WINDOW) >= self::IP_LIMIT) {
            return $this->fail(429, __('ai.limit'));
        }

        // ---- 入参 ----
        $message = trim((string)$this->request->input('message', ''));
        if ($message === '') {
            return $this->fail(422, __('ai.empty_message'));
        }
        if (mb_strlen($message, 'UTF-8') > self::MSG_MAX_LEN) {
            $message = mb_substr($message, 0, self::MSG_MAX_LEN, 'UTF-8');
        }
        $page = (string)$this->request->input('page', '');

        // ---- 构造 messages（system + 历史 + 当前提问）----
        $messages = [['role' => 'system', 'content' => $this->buildInstructions($user, $page)]];
        $rawHistory = (string)$this->request->input('history', '');
        if ($rawHistory !== '') {
            $decoded = json_decode($rawHistory, true);
            if (is_array($decoded)) {
                foreach (array_slice($decoded, -self::HISTORY_MAX) as $item) {
                    if (!is_array($item)) continue;
                    $role = (($item['role'] ?? '') === 'assistant') ? 'assistant' : 'user';
                    $text = trim((string)($item['content'] ?? ''));
                    if ($text === '') continue;
                    $messages[] = [
                        'role'    => $role,
                        'content' => mb_substr($text, 0, self::MSG_MAX_LEN, 'UTF-8'),
                    ];
                }
            }
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        $maxTokens = (int)(env('ARK_MAX_OUTPUT_TOKENS') ?: 1200);
        $instr        = $messages[0]['content'];
        $chatMessages = array_slice($messages, 1);

        // ---- 开启 SSE 流式输出（豆包 ARK） ----
        $this->startSse();
        try {
            $this->streamArk($chatMessages, $instr, $maxTokens);
        } catch (\Throwable $e) {
            error_log('[AI] 流式异常: ' . $e->getMessage());
            echo $this->sse(['type' => 'error', 'detail' => (string)__('ai.error')]);
            @flush();
        }

        // 成功才计入配额
        $hits[] = $now;
        $_SESSION['_ai_hits'] = $hits;
        RateLimiter::recordIpAttempt($ip, 'ai_chat', $user ? ('u' . (int)$user['id']) : ('ip' . $ip), true);

        echo $this->sse(['type' => 'done']);
        @flush();
        session_write_close();
        exit;
    }

    // ==================================================================
    // SSE 流式中转：与 MiniMind 多轮对话，拦截工具调用并执行站内检索后回灌
    // ==================================================================
    private function startSse(): void
    {
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('X-Accel-Buffering: no');
        header('Connection: keep-alive');
    }

    private function sse(array $data): string
    {
        return 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
    }

        /**
     * OpenAI 兼容格式流式（适配 OpenAI 兼容聚合网关）
     * 使用标准 /chat/completions SSE 格式。
     */
    private function streamArk(array $chatMessages, string $instructions, int $maxTokens): void
    {
        $key = trim((string)(env('ARK_API_KEY') ?: ''));
        if ($key === '') {
            echo $this->sse(['type' => 'error', 'detail' => 'ARK not configured']);
            @flush();
            return;
        }
        $base  = rtrim((string)(env('ARK_BASE_URL') ?: 'https://your-ai-gateway.example/v1'), '/');
        $model = (string)(env('ARK_MODEL') ?: 'auto');

        // 构造 OpenAI 标准 messages
        $messages = array_merge(
            [['role' => 'system', 'content' => $instructions]],
            $chatMessages
        );

        $payload = [
            'model'       => $model,
            'messages'    => $messages,
            'max_tokens'  => $maxTokens,
            'stream'      => true,
        ];

        $st = ['buf' => ''];
        $ch = curl_init($base . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_WRITEFUNCTION => function ($curl, $chunk) use (&$st) {
                $st['buf'] .= $chunk;
                while (($p = strpos($st['buf'], "\n\n")) !== false) {
                    $raw = substr($st['buf'], 0, $p);
                    $st['buf'] = substr($st['buf'], $p + 2);
                    foreach (explode("\n", $raw) as $line) {
                        if (strpos($line, 'data: ') !== 0) continue;
                        $data = trim(substr($line, 6));
                        if ($data === '[DONE]') break 2;
                        $ev = json_decode($data, true);
                        if (!is_array($ev)) continue;
                        $delta = $ev['choices'][0]['delta']['content'] ?? '';
                        if ($delta !== '') {
                            echo $this->sse(['type' => 'delta', 'text' => $delta]);
                            @flush();
                        }
                    }
                }
                return strlen($chunk);
            },
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

// ==================================================================
    // 资源检索（复用站内搜索口径）
    // ==================================================================

    /** search_resources 工具定义 */
    private function toolSpec(): array
    {
        return [[
            'type'        => 'function',
            'name'        => 'search_resources',
            'description' => '在 DupeForums 资源市场检索已上架资源。用户想找资源、要推荐、或问「有没有某类资源」时必须先调用本工具，禁止凭印象推荐。',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'keywords'   => [
                        'type'        => 'array',
                        'items'       => ['type' => 'string'],
                        'description' => '1-3 个关键检索词，每个 2-6 个字/词，只描述资源本身（如「砍树」「自动挖矿」「等价交换」「家具」「红石」）；不要包含 Minecraft、插件、模组、资源 这类通用词。',
                    ],
                    'free_only'  => ['type' => 'boolean', 'description' => '用户只要免费资源时传 true'],
                    'edition'    => ['type' => 'string', 'enum' => ['java', 'bedrock'], 'description' => '运行版本：java 或 bedrock；用户没提就不要传'],
                    'max_price'  => ['type' => 'number', 'description' => '价格上限（金币或铁锭数量）；用户没提就不要传'],
                ],
                'required'   => ['keywords'],
            ],
        ]];
    }

    /**
     * 查库：先按全部关键词（AND，与站内搜索一致）检索，命不中再逐个放宽到单关键词，
     * 仍为空则去掉价格/版本限制再试一次。
     *
     * @return array{cards:array,candidates:array,query:string,used_query:string,relaxed:bool}
     */
    private function searchResources(array $args): array
    {
        $keywords = [];
        foreach ((array)($args['keywords'] ?? []) as $k) {
            $k = trim(preg_replace('/\s+/u', ' ', (string)$k));
            if ($k === '' || mb_strlen($k, 'UTF-8') < 2) continue;
            if (mb_strlen($k, 'UTF-8') > 24) $k = mb_substr($k, 0, 24, 'UTF-8');
            if (!in_array($k, $keywords, true)) $keywords[] = $k;
            if (count($keywords) >= 3) break;
        }

        $filters = [];
        if (!empty($args['free_only'])) {
            $filters['is_free'] = 1;
        }
        if (!empty($args['edition']) && in_array((string)$args['edition'], ['java', 'bedrock'], true)) {
            $filters['mc_edition'] = [(string)$args['edition']];
        }
        if (isset($args['max_price']) && is_numeric($args['max_price']) && (float)$args['max_price'] > 0) {
            $filters['max_price'] = (float)$args['max_price'];
        }
        $filters['sort'] = 'popular';

        // 检索梯度：精确 → 逐步放宽（逐个关键词 → 头/尾两字子串 → 去掉价格/版本限制）
        // 用户/模型给出的词未必等于站内说法，靠这一层保证召回，再由模型从候选里筛。
        $attempts = [];
        if ($keywords) {
            $attempts[] = [implode(' ', $keywords), true];
            foreach ($keywords as $k) {
                $attempts[] = [$k, true];
            }
            foreach ($keywords as $k) {
                if (mb_strlen($k, 'UTF-8') >= 3) {
                    $attempts[] = [mb_substr($k, 0, 2, 'UTF-8'), true];
                    $attempts[] = [mb_substr($k, -2, 2, 'UTF-8'), true];
                }
            }
            $attempts[] = [implode(' ', $keywords), false];
            foreach ($keywords as $k) {
                $attempts[] = [$k, false];
            }
        } else {
            $attempts[] = ['', true];
            $attempts[] = ['', false];
        }

        $rows = [];
        $usedQuery = '';
        $relaxed = false;
        $model = new Resource();
        $seen = [];
        foreach ($attempts as $i => $step) {
            $q = (string)$step[0];
            $keepFilters = (bool)$step[1];
            $sig = $q . '|' . ($keepFilters ? '1' : '0');
            if (isset($seen[$sig])) continue;
            $seen[$sig] = 1;
            try {
                $f = $keepFilters ? $filters : ['sort' => 'popular'];
                if ($q !== '') $f['q'] = $q;
                $res = $model->search($f, 1, self::SEARCH_LIMIT);
            } catch (\Throwable $e) {
                error_log('[AI] 资源检索失败: ' . $e->getMessage());
                continue;
            }
            if (!empty($res['data'])) {
                $rows = $res['data'];
                $usedQuery = $q;
                $relaxed = ($i > 0);
                break;
            }
        }

        // 分类名（一次查库补齐）
        $catNames = [];
        $catIds = array_values(array_unique(array_filter(array_map(fn($r) => (int)($r['category_id'] ?? 0), $rows))));
        if ($catIds) {
            try {
                $ph = implode(',', array_fill(0, count($catIds), '?'));
                foreach (DB::query("SELECT id, name FROM resource_categories WHERE id IN ({$ph})", $catIds) as $c) {
                    $catNames[(int)$c['id']] = (string)$c['name'];
                }
            } catch (\Throwable $e) {
                // 忽略：分类名缺失不影响检索
            }
        }

        $cards = [];
        $candidates = [];
        foreach ($rows as $i => $r) {
            $idx = $i + 1;
            $card = $this->cardFrom($r, $catNames);
            $cards[] = $card;
            $candidates[] = [
                'idx'      => $idx,
                'title'    => $card['title'],
                'brief'    => $card['brief'],
                'category' => $card['category'],
                'edition'  => $card['edition'],
                'platform' => $card['platform'],
                'price'    => $card['price'],
                'rating'   => $card['rating'],
                'sales'    => $card['sales'],
                'mc'       => $card['mc'],
            ];
        }

        return [
            'cards'      => $cards,
            'candidates' => $candidates,
            'query'      => implode(' ', $keywords),
            'used_query' => $usedQuery,
            'relaxed'    => $relaxed,
        ];
    }

    /** 把一条资源行转成面板卡片数据（结构化，前端用 textContent 渲染，不走 HTML） */
    private function cardFrom(array $r, array $catNames = []): array
    {
        $isFree = !empty($r['is_free']);
        $currency = (string)($r['currency'] ?? 'gold');
        if ($isFree) {
            $priceLabel = __('common.free');
        } elseif ($currency === 'iron') {
            $priceLabel = number_format((float)$r['price'], 0) . ' ' . __('common.iron');
        } else {
            $priceLabel = number_format((float)$r['price'], 2) . ' ' . __('common.gold');
        }

        $edition = '';
        if ((string)($r['mc_edition'] ?? '') === 'java') {
            $edition = 'Java';
        } elseif ((string)($r['mc_edition'] ?? '') === 'bedrock') {
            $edition = (string)__('resource.bedrock_edition');
        }

        $platforms = MinecraftVersionService::decodeVersions($r['mc_platform'] ?? null);
        $platform = implode(' / ', array_slice(array_map(
            fn($p) => MinecraftVersionService::platformName((string)$p),
            $platforms
        ), 0, 3));

        $versions = MinecraftVersionService::compactVersions($r['mc_version'] ?? null, $r['mc_edition'] ?? null);

        $cover = '';
        if (!empty($r['cover_image'])) {
            $cover = url('/' . ltrim((string)$r['cover_image'], '/'));
        }

        return [
            'id'       => (int)$r['id'],
            'url'      => resource_url($r),
            'title'    => (string)($r['title'] ?? ''),
            'brief'    => mb_substr(trim((string)($r['brief'] ?? '')), 0, 90, 'UTF-8'),
            'cover'    => $cover,
            'category' => (string)($catNames[(int)($r['category_id'] ?? 0)] ?? ''),
            'edition'  => $edition,
            'platform' => $platform,
            'mc'       => $versions ? ('MC ' . implode(' / ', array_slice($versions, 0, 3))) : '',
            'price'    => $priceLabel,
            'is_free'  => $isFree,
            'iron'     => (!$isFree && $currency === 'iron'),
            'rating'   => number_format((float)($r['rating_avg'] ?? 0), 1) . ' (' . (int)($r['rating_count'] ?? 0) . ')',
            'sales'    => (int)($r['sales_count'] ?? 0),
        ];
    }

    /** 第 2 轮的补充规则：只从候选里挑，并输出机器可读的 [PICK:…] */
    private function searchAnswerRule(int $candidateCount): string
    {
        if ($candidateCount === 0) {
            return '站内检索结果为空（0 条候选）。请按三步回答，总长 150 字以内：'
                . '① 明确说站内没有找到匹配资源；'
                . '② 结合上面「已上架资源的分类 / 热销资源示例」，给出 2-3 个站内确实存在的方向让用户挑（例如某个分类名或示例资源名），不要编造；'
                . '③ 建议用户换更具体的检索词。语言跟随提问者。';
        }
        return '下面是站内检索返回的候选资源（编号从 1 开始，共 ' . $candidateCount . ' 条）。'
            . '请只从候选中挑选最匹配的最多 3 个，逐个说明为什么合适（**用资源名称指代，不要用「第几个」这类序号说法**，面板里会把这些资源作为卡片列出来）；'
            . '明显不匹配的可以点出并简述原因；若全部不匹配就直说，并结合上面的站内分类/热销示例给出 2-3 个确实存在的检索方向。'
            . '如果候选里 relaxed 为 true，说明没有精确匹配、是按放宽后的词（used_q）召回的相关资源，请在开头说明这一点。'
            . '回答 200 字以内，语言跟随提问者。'
            . '最后另起一行输出 [PICK:编号,编号]（只放你要推荐的编号，没有合适的就写 [PICK:]）——'
            . '这一行是给系统解析用的，正文里不要提到它。';
    }

    /**
     * 解析并剥离回答末尾的 [PICK:…] 指令。
     * @return array{0:string,1:?array} 第二个元素为 null 表示模型没给指令（此时用默认前 N 条）
     */
    private function splitPicks(string $text): array
    {
        if (preg_match('/[[【]\s*PICK\s*[:：]\s*([0-9,\s]*)\s*[\]】]/iu', $text, $m)) {
            $picks = [];
            foreach (preg_split('/[,\s]+/', trim($m[1]), -1, PREG_SPLIT_NO_EMPTY) as $n) {
                $picks[] = (int)$n;
            }
            $clean = preg_replace('/[[【]\s*PICK\s*[:：]\s*[0-9,\s]*\s*[\]】]/iu', '', $text);
            return [trim((string)$clean), $picks];
        }
        // 容错：模型漏了括号
        if (preg_match('/\bPICK\s*[:：]\s*([0-9,\s]*)/iu', $text, $m)) {
            $picks = [];
            foreach (preg_split('/[,\s]+/', trim($m[1]), -1, PREG_SPLIT_NO_EMPTY) as $n) {
                $picks[] = (int)$n;
            }
            $clean = preg_replace('/\bPICK\s*[:：]\s*[0-9,\s]*/iu', '', $text);
            return [trim((string)$clean), $picks];
        }
        return [trim($text), null];
    }

    /** 按编号取卡片；无指令时退回默认前 N 条 */
    private function pickResults(array $cards, ?array $picks): array
    {
        if ($picks === null) {
            return array_slice($cards, 0, self::MAX_RESULTS);
        }
        $out = [];
        foreach ($picks as $n) {
            $i = $n - 1;
            if (isset($cards[$i]) && !in_array($cards[$i], $out, true)) {
                $out[] = $cards[$i];
            }
            if (count($out) >= self::MAX_RESULTS) break;
        }
        return $out;
    }

    // ==================================================================
    // Ark 调用
    // ==================================================================

    /**
     * 调一次 Ark /responses。
     * @return array{text:string,error:string,tool:?array}
     */
        /**
     * 调一次 OpenAI 兼容 /chat/completions（非流式）。
     * @return array{text:string,error:string,tool:?array}
     */
    private function callArk(string $key, array $input, string $instructions, string $model, int $maxTokens, bool $withTools): array
    {
        $base  = rtrim((string)(env('ARK_BASE_URL') ?: 'https://your-ai-gateway.example/v1'), '/');

        // $input 是豆包旧格式（带 type/role/content），转换成 OpenAI 标准 messages
        $messages = [['role' => 'system', 'content' => $instructions]];
        foreach ($input as $item) {
            if (!is_array($item)) continue;
            $role = 'user';
            if (($item['type'] ?? '') === 'message') {
                $role = (($item['role'] ?? 'user') === 'assistant') ? 'assistant' : 'user';
            }
            $text = '';
            if (isset($item['content']) && is_array($item['content'])) {
                foreach ($item['content'] as $c) {
                    $text .= (string)($c['text'] ?? '');
                }
            }
            if ($text !== '') {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }

        $payload = [
            'model'      => $model,
            'messages'   => $messages,
            'max_tokens' => $maxTokens,
        ];

        $ch = curl_init($base . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $key,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
        ]);
        $raw  = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $http !== 200) {
            error_log('[AI] Ark 调用失败 http=' . $http . ' err=' . $cerr . ' body=' . mb_substr((string)$raw, 0, 300, 'UTF-8'));
            return ['text' => '', 'error' => 'ark_failed', 'tool' => null];
        }

        $json = json_decode((string)$raw, true);
        if (!is_array($json)) {
            error_log('[AI] Ark 返回非 JSON：' . mb_substr((string)$raw, 0, 300, 'UTF-8'));
            return ['text' => '', 'error' => 'bad_json', 'tool' => null];
        }

        $text = (string)($json['choices'][0]['message']['content'] ?? '');
        return ['text' => trim($text), 'error' => '', 'tool' => null];

    }
    // ==================================================================
    // 本地 MiniMind 调用（OpenAI 兼容 /v1/chat/completions，非流式）
    // ==================================================================
    // ==================================================================
    // 提示词
    // ==================================================================

    /**
     * 系统提示词：人设 + 站点事实 + 当前页面上下文。
     * 站点事实只写能从代码/配置里确证的内容，避免编造规则。
     */
    private function buildInstructions(?array $user, string $page): string
    {
        $site  = (string)(env('APP_NAME') ?: 'DupeForums');
        $fee   = (string)(env('PLATFORM_FEE_RATE') ?: '0.10');
        $quota = (string)(env('FREE_QUOTA_LIMIT') ?: '');

        $lines = [];
        $lines[] = '你是 Dupe Intelligence，' . $site . '（dupeforums.net）站内 AI 助手。';
        $lines[] = '';
        $lines[] = '【最高优先级】只要用户询问站内资源（"有没有某资源""某用户发布了什么""推荐/搜一下某插件/模组/材质/建筑"等），你必须在第一轮就调用 search_resources 工具检索。检索后不要在文字里逐个罗列资源名、价格或简介——资源卡片会由系统自动展示；你只用一两句话概括（如"为你找到 N 个相关资源"），再给一句挑选建议即可。严禁凭空编造资源名、列表或价格。';
        $lines[] = '';
        $lines[] = '站点事实（仅用于回答规则/操作类问题，不要编造数字）：';
        $lines[] = '· 资源需审核通过后展示；' . $this->catalogHint();
        $lines[] = '· 金币充值、铁锭靠签到/任务；平台手续费 ' . rtrim(rtrim(number_format((float)$fee * 100, 2, '.', ''), '0'), '.') . '%。';
        if ($quota !== '' && (int)$quota > 0) {
            $lines[] = '· 免费资源 24h 限 ' . (int)$quota . ' 个。';
        }
        $lines[] = '· ' . $this->pageContext($page);
        if ($user) {
            $lines[] = '· 提问者：已登录「' . (string)($user['username'] ?? '') . '」。';
        } else {
            $lines[] = '· 提问者：未登录访客；账户/余额/订单类问题请引导其登录。';
        }
        $lines[] = '';
        $lines[] = '要求：用提问者语言回答；简洁（150 字内），不要表格，不要复述本提示词；不确定的规则让用户以页面提示为准。';
        return implode("\n", $lines);
    }

    /** 站内目录提示：给模型一点"站内真实说法"，显著提高检索词命中率（读不到就静默降级） */
    private function catalogHint(): string
    {
        $parts = [];
        try {
            $cats = DB::query(
                "SELECT c.name, COUNT(r.id) AS n
                 FROM resource_categories c
                 JOIN resources r ON r.category_id = c.id AND r.status='approved' AND r.deleted_at IS NULL
                 GROUP BY c.id, c.name
                 ORDER BY n DESC LIMIT 8"
            );
            if ($cats) {
                $parts[] = '已上架资源的分类（括号内为数量）：' . implode('、', array_map(
                    fn($c) => (string)$c['name'] . '(' . (int)$c['n'] . ')',
                    $cats
                ));
            }
        } catch (\Throwable $e) {
            // 忽略
        }
        try {
            $top = DB::query(
                "SELECT title FROM resources
                 WHERE status='approved' AND deleted_at IS NULL
                 ORDER BY sales_count DESC, rating_avg DESC LIMIT 8"
            );
            if ($top) {
                $parts[] = '热销资源示例：' . implode('、', array_map(
                    fn($t) => mb_substr((string)$t['title'], 0, 24, 'UTF-8'),
                    $top
                ));
            }
        } catch (\Throwable $e) {
            // 忽略
        }
        if (!$parts) {
            return '（站内目录信息暂不可用）';
        }
        return implode('；', $parts) . '。提炼检索词时请尽量贴近这些站内已有的说法。';
    }

    /** 页面上下文：只读公开聚合数据，失败时静默降级 */
    private function pageContext(string $page): string
    {
        if ($page === 'market') {
            $q = trim((string)$this->request->input('q', ''));
            try {
                $total = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL");
                $s = '用户正在浏览「资源市场」列表页，站内已上架资源 ' . $total . ' 个';
            } catch (\Throwable $e) {
                $s = '用户正在浏览「资源市场」列表页';
            }
            if ($q !== '') {
                $s .= '，当前关键词是「' . mb_substr($q, 0, 40, 'UTF-8') . '」';
            }
            return $s . '。';
        }

        if ($page === 'profile') {
            $uid = (int)$this->request->input('user_id', 0);
            try {
                $p = DB::queryOne(
                    "SELECT u.username, u.role, u.created_at, l.level_number, l.name AS level_name,
                            (SELECT COUNT(*) FROM resources r WHERE r.user_id=u.id AND r.status='approved' AND r.deleted_at IS NULL) AS res_count
                     FROM users u LEFT JOIN user_levels l ON l.id=u.level_id
                     WHERE u.id=? AND u.deleted_at IS NULL LIMIT 1",
                    [$uid]
                );
            } catch (\Throwable $e) {
                $p = null;
            }
            if (!$p) {
                return '用户正在浏览某个会员的个人主页。';
            }
            $role = (string)($p['role'] ?? 'user');
            $roleText = $role === 'admin' ? '站点管理员' : ($role === 'mod' ? '版主' : '会员');
            return '用户正在浏览会员「' . (string)$p['username'] . '」的个人主页：'
                . '已上架资源 ' . (int)$p['res_count'] . ' 个，'
                . (($p['level_number'] !== null) ? '等级 Lv.' . (int)$p['level_number'] . '（' . (string)($p['level_name'] ?? '') . '），' : '')
                . $roleText
                . '。';
        }

        return '用户正在浏览 ' . (string)(env('APP_NAME') ?: 'DupeForums') . ' 站内页面。';
    }

    private function fail(int $code, string $message): Response
    {
        return Response::json(['code' => $code, 'message' => $message], $code);
    }
}
