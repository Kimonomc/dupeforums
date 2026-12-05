<?php
namespace App\Services;

use App\Core\DB;

/**
 * 反作弊 AI 判定服务。
 * 在注册 / QQ 绑定两个关键节点检测到同一注册 IP 下存在其他账号时，
 * 将双方账号信息（含浏览器指纹）交由 AI 判定是否同一人多开小号：
 *  - 可疑：跳过发放兑换券，并限制新账号的购买功能（purchase_banned + AI 给出原因）；
 *  - 不可疑：正常发券，不做限制；
 *  - AI 不可用 / 解析失败：保守降级——不发券、不限制功能，仅记录日志。
 *
 * 此外每次登录都会采集登录 IP、设备 UA 与浏览器指纹。若本次登录与同网络下的其他账号
 * 存在设备类证据（指纹强匹配 / UA 完全一致 / 注册时间相近），自动送 AI 审查，
 * 可疑则限制该账号购买功能（不阻断登录本身）。
 *
 * 主用模型 Auto_ChatModel（聚合站高可用路由），失败时回退 GLM-5.3-Flash-LBRouter。
 */
class AntiCheatService
{
    /** 主用判定模型 */
    private const PRIMARY_MODEL = 'Auto_ChatModel';
    /** 回退模型（主模型请求失败时） */
    private const FALLBACK_MODEL = 'GLM-5.3-Flash-LBRouter';

    /**
     * 处理同注册IP的多账号场景。
     * @param int    $userId    新账号ID
     * @param array  $dupUsers  同注册IP下已存在的其他账号（数组列表）
     * @param string $scene     'register' | 'qq_bind'
     * @return bool 是否应发放兑换券（true=发券，false=不发）
     */
    public static function handleDupIpAccounts(int $userId, array $dupUsers, string $scene): bool
    {
        $newUser = DB::queryOne(
            "SELECT id, username, email, register_ip, register_ua, register_fp, qq_openid, created_at FROM users WHERE id=?",
            [$userId]
        );
        $newUser = $newUser ?: ['id' => $userId];
        $logCtx = [
            'ip'   => (string)($newUser['register_ip'] ?? ''),
            'ua'   => (string)($newUser['register_ua'] ?? ''),
            'fp'   => (string)($newUser['register_fp'] ?? ''),
        ];

        // 前置规则过滤：仅凭同IP不足以送审，需至少一项附加证据（UA相同 / 注册时间相差7天内 / 浏览器指纹关键项相同），
        // 否则视为共享网络（家人/室友/校园网），直接放行发券
        $newUa = (string)($newUser['register_ua'] ?? '');
        $newFp = (string)($newUser['register_fp'] ?? '');
        $newTs = strtotime((string)($newUser['created_at'] ?? '')) ?: time();
        $candidates = array_values(array_filter($dupUsers, function ($u) use ($newUa, $newFp, $newTs) {
            $sameUa = $newUa !== '' && (string)($u['register_ua'] ?? '') === $newUa;
            $oldTs = strtotime((string)($u['created_at'] ?? '')) ?: 0;
            $nearTime = $oldTs > 0 && abs($newTs - $oldTs) < 7 * 86400;
            $sameFp = self::fpStrongMatch($newFp, (string)($u['register_fp'] ?? ''));
            return $sameUa || $nearTime || $sameFp;
        }));
        if (empty($candidates)) {
            error_log("[反作弊AI] scene={$scene} uid={$userId} 同IP账号无附加证据（UA/指纹不同且注册间隔久），放行发券");
            return true;
        }

        $verdict = self::judgeMultiAccount($newUser, $candidates, $scene);

        if ($verdict === null) {
            // AI 不可用：保守策略，不发券但不限制功能
            self::logVerdict($scene, $userId, null, 'no_voucher_ai_unavailable', $logCtx);
            error_log("[反作弊AI] scene={$scene} uid={$userId} AI判定失败/超时，降级为不发券不封禁");
            return false;
        }

        if ($verdict['suspicious']) {
            $reason = '系统检测（AI反作弊判定）该账号涉嫌多开小号：' . $verdict['reason'] . ' 如有疑问请联系管理员申诉。';
            $applied = false;
            try {
                DB::execute("UPDATE users SET purchase_banned=1, purchase_ban_reason=? WHERE id=?", [$reason, $userId]);
                $applied = true;
            } catch (\Throwable $e) {
                error_log('[反作弊AI] 写入封禁失败: ' . $e->getMessage());
            }
            self::logVerdict($scene, $userId, $verdict, $applied ? 'purchase_banned' : 'ban_failed', $logCtx);
            error_log("[反作弊AI] scene={$scene} uid={$userId} 判定可疑：{$verdict['reason']}，已跳过发券并限制购买");
            return false;
        }

        self::logVerdict($scene, $userId, $verdict, 'normal_voucher', $logCtx);
        error_log("[反作弊AI] scene={$scene} uid={$userId} 判定不可疑：{$verdict['reason']}，正常发券");
        return true;
    }

    /**
     * 登录场景自动审查：本次登录与同网络下其他账号存在设备类证据时，交由 AI 判定是否同一人多开。
     * 判定可疑时自动限制购买，无需人工确认。
     * @return array{suspicious:bool, reason:string}|null null 表示未触发/无需处理
     */
    public static function handleLoginContext(int $userId, string $ip, string $ua, string $fp, string $city): ?array
    {
        if ($ip === '') return null;
        $me = DB::queryOne(
            "SELECT id, username, email, register_ip, register_ua, register_fp, qq_openid, created_at, purchase_banned, anticheat_checked_at
             FROM users WHERE id=?",
            [$userId]
        );
        if (!$me || (int)($me['purchase_banned'] ?? 0) === 1) return null;

        // 同一账号 12 小时内只审查一次，避免每次登录都调用 AI
        $lastChecked = strtotime((string)($me['anticheat_checked_at'] ?? ''));
        if ($lastChecked > 0 && time() - $lastChecked < 43200) return null;

        // 关联候选：同注册IP / 同最近登录IP / 近30天同登录IP
        $cands = DB::query(
            "SELECT u.id, u.username, u.email, u.register_ip, u.register_ua, u.register_fp, u.qq_openid, u.created_at,
                    u.last_login_ip, u.last_login_ua,
                    (SELECT l.fp FROM user_login_logs l WHERE l.user_id=u.id AND l.fp IS NOT NULL AND l.fp<>'' ORDER BY l.id DESC LIMIT 1) AS last_fp
             FROM users u
             WHERE u.id<>? AND u.deleted_at IS NULL AND (
                 (u.register_ip<>'' AND u.register_ip=?)
                 OR (u.last_login_ip<>'' AND u.last_login_ip=?)
                 OR EXISTS (SELECT 1 FROM user_login_logs l2 WHERE l2.user_id=u.id AND l2.ip=? AND l2.created_at > DATE_SUB(NOW(), INTERVAL 30 DAY))
             )
             LIMIT 5",
            [$userId, $ip, $ip, $ip]
        );
        if (empty($cands)) return null;

        // 证据过滤：仅同网络不足以送审，需指纹强匹配 / UA 完全一致 / 注册时间相差 7 天内
        $myTs = strtotime((string)($me['created_at'] ?? '')) ?: 0;
        $evidence = array_values(array_filter($cands, function ($u) use ($ua, $fp, $myTs) {
            $uFp = (string)($u['register_fp'] ?? '');
            if ($uFp === '') $uFp = (string)($u['last_fp'] ?? '');
            $sameFp = self::fpStrongMatch($fp, $uFp);
            $sameUa = $ua !== '' && ($ua === (string)($u['register_ua'] ?? '') || $ua === (string)($u['last_login_ua'] ?? ''));
            $nearTime = $myTs > 0 && abs($myTs - (strtotime((string)($u['created_at'] ?? '')) ?: 0)) < 7 * 86400;
            return $sameFp || $sameUa || $nearTime;
        }));
        if (empty($evidence)) return null;

        DB::execute("UPDATE users SET anticheat_checked_at=NOW() WHERE id=?", [$userId]);

        $verdict = self::judgeLoginContext($me, $evidence, $ip, $ua, $fp, $city);
        $logCtx = ['ip' => $ip, 'ua' => $ua, 'fp' => $fp, 'city' => $city];
        if ($verdict === null) {
            self::logVerdict('login', $userId, null, 'none_ai_unavailable', $logCtx);
            error_log("[反作弊AI] scene=login uid={$userId} AI判定失败/超时，本次不作处理");
            return null;
        }
        if ($verdict['suspicious']) {
            $reason = '系统检测（AI反作弊判定）该账号涉嫌多开小号（登录行为分析）：' . $verdict['reason'] . ' 如有疑问请联系管理员申诉。';
            $applied = false;
            try {
                DB::execute("UPDATE users SET purchase_banned=1, purchase_ban_reason=? WHERE id=?", [$reason, $userId]);
                $applied = true;
            } catch (\Throwable $e) {
                error_log('[反作弊AI] 写入封禁失败: ' . $e->getMessage());
            }
            self::logVerdict('login', $userId, $verdict, $applied ? 'purchase_banned' : 'ban_failed', $logCtx);
            error_log("[反作弊AI] scene=login uid={$userId} ip={$ip} 判定可疑：{$verdict['reason']}，已自动限制购买");
            return $verdict;
        }
        self::logVerdict('login', $userId, $verdict, 'none_not_suspicious', $logCtx);
        error_log("[反作弊AI] scene=login uid={$userId} ip={$ip} 判定不可疑：{$verdict['reason']}");
        return $verdict;
    }

    /** 写入 AI 判定日志（storage/logs/anticheat-ai.log） */
    private static function logVerdict(string $scene, int $userId, ?array $verdict, string $action, array $ctx = []): void
    {
        try {
            $dir = dirname(__DIR__, 2) . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $entry = [
                'time'        => date('c'),
                'event'       => 'auto_review',
                'scene'       => $scene,
                'user_id'     => $userId,
                'ip'          => $ctx['ip'] ?? null,
                'city'        => $ctx['city'] ?? null,
                'ua'          => isset($ctx['ua']) ? mb_substr((string)$ctx['ua'], 0, 200, 'UTF-8') : null,
                'fingerprint' => !empty($ctx['fp']) ? self::fpSummary((string)$ctx['fp']) : null,
                'model'       => self::PRIMARY_MODEL . ' / ' . self::FALLBACK_MODEL,
                'verdict'     => $verdict,
                'suspicious'  => $verdict['suspicious'] ?? null,
                'reason'      => $verdict['reason'] ?? 'AI不可用或未返回有效判定',
                'action'      => $action,
            ];
            $file = $dir . '/anticheat-ai.log';
            file_put_contents($file, json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
            @chmod($file, 0664);
        } catch (\Throwable $e) {
            error_log('[反作弊AI] 写判定日志失败: ' . $e->getMessage());
        }
    }

    /** 登录场景 AI 判定 */
    private static function judgeLoginContext(array $me, array $cands, string $ip, string $ua, string $fp, string $city): ?array
    {
        $candDesc = function (array $u) use ($ip): string {
            $uFp = (string)($u['register_fp'] ?? '');
            if ($uFp === '') $uFp = (string)($u['last_fp'] ?? '');
            return sprintf(
                'ID:%s，用户名:%s，邮箱:%s，注册时间:%s，注册IP:%s，注册UA:%s，设备指纹:%s，最近登录IP:%s，最近登录UA:%s，QQ绑定:%s，与本次登录IP相同:%s',
                $u['id'] ?? '?',
                $u['username'] ?? '?',
                self::maskEmail((string)($u['email'] ?? '')),
                $u['created_at'] ?? '?',
                $u['register_ip'] ?? '?',
                $u['register_ua'] ?? '?',
                self::fpSummary($uFp),
                $u['last_login_ip'] ?: '无',
                $u['last_login_ua'] ?: '无',
                !empty($u['qq_openid']) ? '已绑定' : '未绑定',
                (string)($u['register_ip'] ?? '') === $ip || (string)($u['last_login_ip'] ?? '') === $ip ? '是' : '否'
            );
        };
        $lines = '';
        $fpDiff = '';
        foreach (array_slice($cands, 0, 5) as $i => $u) {
            $lines .= '关联账号' . ($i + 1) . '：' . $candDesc($u) . "\n";
            $uFp = (string)($u['register_fp'] ?? '');
            if ($uFp === '') $uFp = (string)($u['last_fp'] ?? '');
            $cmp = self::fpCompare($fp, $uFp);
            if ($cmp !== '') {
                $fpDiff .= '与关联账号' . ($i + 1) . '的指纹比对：' . $cmp . "\n";
            }
        }

        $systemPrompt = '你是论坛反作弊审核员，判断某个已注册账号本次登录时，是否与同网络下的其他账号为同一人操作（多开小号）。'
            . '重要：仅凭登录IP相同不足以判定可疑（可能是家人/室友/校园网共享出口IP），必须结合附加证据。'
            . '判定可疑的典型特征：浏览器指纹（canvas/显卡/屏幕/时区）相同、设备UA完全一致、注册时间接近、绑定不同QQ号、用户名或邮箱风格相似。'
            . '若UA明显不同（不同设备或浏览器）、指纹不同，应判定为不可疑。'
            . '只输出JSON：{"suspicious":true或false,"reason":"30字以内中文原因"}，不要输出其他任何内容。';
        $userPrompt = "场景：用户登录\n本次登录IP：{$ip}\n登录城市：{$city}\n本次登录UA：{$ua}\n本次登录设备指纹：" . self::fpSummary($fp) . "\n"
            . '被审查账号：ID:' . ($me['id'] ?? '?') . '，用户名:' . ($me['username'] ?? '?') . '，邮箱:' . self::maskEmail((string)($me['email'] ?? ''))
            . '，注册时间:' . ($me['created_at'] ?? '?') . '，注册IP:' . ($me['register_ip'] ?? '?') . '，QQ绑定:' . (!empty($me['qq_openid']) ? '已绑定' : '未绑定') . "\n"
            . $lines . $fpDiff;

        return self::askModels($systemPrompt, $userPrompt);
    }

    /**
     * 调用 AI 判定多账号是否可疑。
     * @return array{suspicious:bool, reason:string}|null null 表示 AI 不可用/解析失败
     */
    public static function judgeMultiAccount(array $newUser, array $existingUsers, string $scene): ?array
    {
        $sceneText = $scene === 'register' ? '新账号注册' : 'QQ绑定';
        $desc = function (array $u): string {
            return sprintf(
                'ID:%s，用户名:%s，邮箱:%s，注册时间:%s，注册UA:%s，设备指纹:%s，QQ绑定:%s',
                $u['id'] ?? '?',
                $u['username'] ?? '?',
                self::maskEmail((string)($u['email'] ?? '')),
                $u['created_at'] ?? '?',
                $u['register_ua'] ?? '?',
                self::fpSummary((string)($u['register_fp'] ?? '')),
                !empty($u['qq_openid']) ? '已绑定' : '未绑定'
            );
        };
        $existLines = '';
        foreach (array_slice($existingUsers, 0, 5) as $i => $u) {
            $existLines .= '关联账号' . ($i + 1) . '：' . $desc($u) . "\n";
        }

        // 指纹逐项比对结果（服务端预先算好，降低小模型理解负担）
        $fpDiff = '';
        foreach (array_slice($existingUsers, 0, 5) as $i => $u) {
            $cmp = self::fpCompare((string)($newUser['register_fp'] ?? ''), (string)($u['register_fp'] ?? ''));
            if ($cmp !== '') {
                $fpDiff .= '与关联账号' . ($i + 1) . '的指纹比对：' . $cmp . "\n";
            }
        }

        $systemPrompt = '你是论坛反作弊审核员，判断同一注册IP下的新账号是否为同一人恶意多开小号以刷取绑定/任务奖励。'
            . '重要：仅凭注册IP相同不足以判定可疑（可能是家人/室友/校园网共享出口IP），必须结合附加证据。'
            . '判定可疑的典型特征：设备UA完全相同、浏览器指纹（canvas/显卡/屏幕/时区）相同、注册时间接近、绑定不同QQ号、用户名或邮箱风格相似。'
            . '若UA明显不同（不同设备或浏览器）、指纹不同、注册时间间隔很久，应判定为不可疑。'
            . '只输出JSON：{"suspicious":true或false,"reason":"30字以内中文原因"}，不要输出其他任何内容。';
        $userPrompt = "场景：{$sceneText}\n注册IP：" . ($newUser['register_ip'] ?? '?') . "\n"
            . '新账号：' . $desc($newUser) . "\n" . $existLines . $fpDiff;

        return self::askModels($systemPrompt, $userPrompt);
    }

    /** 依次尝试主模型与回退模型，返回首个成功解析的结果 */
    private static function askModels(string $systemPrompt, string $userPrompt): ?array
    {
        $base = rtrim((string)(env('ARK_BASE_URL') ?: 'https://your-ai-gateway.example/v1'), '/');
        $key  = (string)(env('ARK_API_KEY') ?: '');
        if ($key === '') return null;
        $models = [(string)(env('ANTICHEAT_AI_MODEL') ?: self::PRIMARY_MODEL), self::FALLBACK_MODEL];
        foreach (array_unique($models) as $model) {
            $result = self::callModel($base, $key, $model, $systemPrompt, $userPrompt);
            if ($result !== null) {
                if ($model !== $models[0]) {
                    error_log("[反作弊AI] 主模型不可用，已回退到 {$model}");
                }
                return $result;
            }
        }
        return null;
    }

    /**
     * 调用单个模型并解析判定结果。
     * @return array{suspicious:bool, reason:string}|null
     */
    private static function callModel(string $base, string $key, string $model, string $systemPrompt, string $userPrompt): ?array
    {
        try {
            $ch = curl_init($base . '/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode([
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'max_tokens' => 1000,
                    'temperature' => 0.1,
                    'stream' => false,
                    'enable_thinking' => false,
                ], JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_RETURNTRANSFER => true,
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            if ($raw === false || $code !== 200) {
                error_log("[反作弊AI] {$model} 请求失败 http={$code} curl_err={$curlErr}");
                return null;
            }
            $resp = json_decode((string)$raw, true);
            $content = (string)($resp['choices'][0]['message']['content'] ?? '');
            // 思考模式模型：取 </think> 之后的正式输出
            if (str_contains($content, '</think>')) {
                $content = (string)substr($content, strrpos($content, '</think>') + 8);
            }
            if (preg_match('/\{.*\}/s', $content, $m)) {
                $j = json_decode($m[0], true);
                if (is_array($j) && array_key_exists('suspicious', $j)) {
                    return [
                        'suspicious' => filter_var($j['suspicious'], FILTER_VALIDATE_BOOLEAN),
                        'reason' => mb_substr(trim((string)($j['reason'] ?? '')), 0, 180),
                    ];
                }
            }
            error_log("[反作弊AI] {$model} 响应解析失败: " . mb_substr($content, 0, 200));
            return null;
        } catch (\Throwable $e) {
            error_log("[反作弊AI] {$model} 异常: " . $e->getMessage());
            return null;
        }
    }

    /** 指纹强匹配：canvas + 屏幕 + 时区 三项关键指纹全部相同 */
    private static function fpStrongMatch(string $fpA, string $fpB): bool
    {
        $a = json_decode($fpA, true);
        $b = json_decode($fpB, true);
        if (!is_array($a) || !is_array($b) || empty($a) || empty($b)) return false;
        return !empty($a['canvas']) && ($a['canvas'] ?? null) === ($b['canvas'] ?? null)
            && ($a['screen'] ?? null) === ($b['screen'] ?? null)
            && ($a['tz'] ?? null) === ($b['tz'] ?? null);
    }

    /** 指纹摘要（供 AI 阅读） */
    private static function fpSummary(string $fpJson): string
    {
        $fp = json_decode($fpJson, true);
        if (!is_array($fp) || empty($fp)) return '无';
        $parts = [];
        if (!empty($fp['screen'])) $parts[] = '屏幕' . $fp['screen'];
        if (isset($fp['tz']) && is_numeric($fp['tz'])) $parts[] = '时区UTC' . sprintf('%+g', -((float)$fp['tz']) / 60);
        if (!empty($fp['lang'])) $parts[] = '语言' . $fp['lang'];
        if (!empty($fp['platform'])) $parts[] = '平台' . $fp['platform'];
        if (!empty($fp['cores'])) $parts[] = 'CPU' . $fp['cores'] . '核';
        if (!empty($fp['mem'])) $parts[] = '内存' . $fp['mem'] . 'G';
        if (!empty($fp['touch'])) $parts[] = '触屏';
        if (!empty($fp['canvas'])) $parts[] = 'canvas#' . substr((string)$fp['canvas'], 0, 10);
        if (!empty($fp['webgl'])) $parts[] = '显卡:' . mb_substr((string)$fp['webgl'], 0, 50);
        return $parts ? implode('，', $parts) : '无';
    }

    /** 指纹逐项比对（供 AI 阅读），返回如「相同:canvas指纹、屏幕、时区；不同:语言」；任一方无指纹返回空串 */
    private static function fpCompare(string $fpA, string $fpB): string
    {
        $a = json_decode($fpA, true);
        $b = json_decode($fpB, true);
        if (!is_array($a) || !is_array($b) || empty($a) || empty($b)) return '';
        $labels = ['canvas' => 'canvas指纹', 'webgl' => '显卡', 'screen' => '屏幕', 'tz' => '时区', 'lang' => '语言', 'platform' => '平台', 'cores' => 'CPU核数', 'mem' => '内存'];
        $same = [];
        $diff = [];
        foreach ($labels as $k => $label) {
            if (!isset($a[$k]) || !isset($b[$k]) || $a[$k] === '' || $b[$k] === '') continue;
            if ($a[$k] === $b[$k]) {
                $same[] = $label;
            } else {
                $diff[] = $label;
            }
        }
        if (!$same && !$diff) return '';
        $out = '';
        if ($same) $out .= '相同:' . implode('、', $same);
        if ($diff) $out .= ($out !== '' ? '；' : '') . '不同:' . implode('、', $diff);
        return $out;
    }

    /** 邮箱脱敏：保留前3位与域名 */
    private static function maskEmail(string $email): string
    {
        $at = strpos($email, '@');
        if ($at === false) return '***';
        $local = substr($email, 0, $at);
        return substr($local, 0, 3) . '***' . substr($email, $at);
    }
}
