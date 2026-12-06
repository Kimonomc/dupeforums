<?php
namespace App\Services;

use App\Core\DB;

/**
 * 资源发布自动审查：提交后调用 LLM 判定 MC 相关性与违规内容。
 * 通过 → 自动上架（仅分类错误时自动纠正分类）；不通过 → 转草稿并通知作者修改。
 * AI 不可用/超时 → 保持 pending 走人工审核。
 * 主模型 Auto_ChatModel（聚合站高可用路由），回退 GLM-5.3-Flash-LBRouter。
 */
class ResourceAutoReviewService
{
    private const PRIMARY_MODEL = 'Auto_ChatModel';
    private const FALLBACK_MODEL = 'GLM-5.3-Flash-LBRouter';

    /** @return array{action:string,reason:string,category_id:int|null} action: approved|draft|pending */
    public static function review(int $resourceId): array
    {
        $r = DB::queryOne(
            "SELECT id, user_id, title, brief, description, category_id, original_filename, status FROM resources WHERE id=?",
            [$resourceId]
        );
        if (!$r) return ['action' => 'pending', 'reason' => '', 'category_id' => null];
        if ((string)$r['status'] !== 'pending') return ['action' => 'pending', 'reason' => '', 'category_id' => null];

        $cats = DB::query("SELECT id, name FROM resource_categories ORDER BY id");
        $catList = implode("\n", array_map(fn($c) => $c['id'] . ': ' . $c['name'], $cats));
        $curCat = '';
        foreach ($cats as $c) {
            if ((int)$c['id'] === (int)$r['category_id']) $curCat = (string)$c['name'];
        }
        $desc = self::plainText((string)$r['description'], 1500);

        $system = '你是 Minecraft 资源站的内容审核管理员。审核用户提交的资源，只输出一个 JSON 对象（不要 markdown、不要多余文字）：'
            . '{"mc_related":bool,"violation":bool,"category_id":int,"reason":"字符串"}。'
            . '判定标准：mc_related=资源内容是否与 Minecraft 相关（插件、地图、模型、材质贴图、UI 贴图、称号图标、服务端整合包、配置包等均算相关）；'
            . 'violation=是否含色情、赌博、毒品、政治敏感、人身攻击、诈骗引流、恶意软件等违规内容，或与资源无关的纯广告spam；'
            . 'category_id=从分类列表中选择最合适的分类 ID（当前分类正确则填当前分类 ID；仅分类错误时给出正确 ID）；'
            . 'reason=简短中文说明（50 字内；不通过时说明具体问题）。';
        $user = "分类列表（ID: 名称）:\n" . $catList
            . "\n\n资源标题: " . (string)$r['title']
            . "\n简介: " . self::plainText((string)$r['brief'], 300)
            . "\n当前分类: " . $curCat . ' (ID ' . (int)$r['category_id'] . ')'
            . "\n文件名: " . (string)$r['original_filename']
            . "\n描述正文: " . $desc;

        $v = null;
        foreach (array_unique([self::PRIMARY_MODEL, self::FALLBACK_MODEL]) as $m) {
            $v = self::callModel($m, $system, $user);
            if ($v !== null) break;
        }
        if ($v === null) {
            error_log("[资源自动审查] rid={$resourceId} AI 不可用/超时，保持 pending 人工审核");
            self::audit($resourceId, 'auto_review_unavailable', []);
            return ['action' => 'pending', 'reason' => '', 'category_id' => null];
        }

        $mc = !empty($v['mc_related']);
        $bad = !empty($v['violation']);
        $reason = trim((string)($v['reason'] ?? ''));

        if ($mc && !$bad) {
            $newCat = (int)($v['category_id'] ?? 0);
            $changed = null;
            if ($newCat > 0 && $newCat !== (int)$r['category_id']
                && (int)DB::scalar("SELECT COUNT(*) FROM resource_categories WHERE id=?", [$newCat]) > 0) {
                DB::execute("UPDATE resources SET category_id=? WHERE id=?", [$newCat, $resourceId]);
                $changed = $newCat;
            }
            DB::execute("UPDATE resources SET status='approved' WHERE id=?", [$resourceId]);
            \App\Services\IncentiveService::onApproved($resourceId);
            BadgeService::check((int)$r['user_id']);
            $up = XpService::award((int)$r['user_id'], 50, 'publish_resource');
            LevelService::recalc((int)$r['user_id']);
            NotificationService::notify((int)$r['user_id'], 'resource_approved', [
                'resource_id' => $resourceId, 'resource_title' => (string)$r['title'],
            ]);
            if (!empty($up['upgraded'])) {
                NotificationService::notify((int)$r['user_id'], 'level_up', ['level_name' => $up['level_name']]);
            }
            self::audit($resourceId, 'auto_approve_resource', ['reason' => $reason, 'category_changed' => $changed]);
            return ['action' => 'approved', 'reason' => $reason, 'category_id' => $changed];
        }

        $why = $reason !== '' ? $reason : (!$mc ? '资源内容与 Minecraft 无关' : '含有违规内容');
        DB::execute("UPDATE resources SET status='draft' WHERE id=?", [$resourceId]);
        DB::execute("UPDATE users SET resources_count=GREATEST(resources_count-1,0) WHERE id=?", [(int)$r['user_id']]);
        NotificationService::notify((int)$r['user_id'], 'resource_auto_rejected', [
            'resource_id' => $resourceId,
            'resource_title' => (string)$r['title'],
            'message' => '自动审核未通过：' . $why . '。资源已转为草稿，请修改后重新提交。',
        ]);
        self::audit($resourceId, 'auto_reject_resource', ['reason' => $why]);
        return ['action' => 'draft', 'reason' => $why, 'category_id' => null];
    }

    private static function callModel(string $model, string $system, string $user): ?array
    {
        try {
            $base = rtrim((string)(env('ARK_BASE_URL') ?: 'https://api.lovemc.cn/v1'), '/');
            $key = (string)(env('ARK_API_KEY') ?: '');
            if ($key === '') return null;
            $ch = curl_init($base . '/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode([
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                    'max_tokens' => 1000,
                    'temperature' => 0.1,
                    'stream' => false,
                    'enable_thinking' => false,
                ], JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_RETURNTRANSFER => true,
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            if ($raw === false || $code !== 200) {
                error_log("[资源自动审查] {$model} 请求失败 http={$code} curl_err={$curlErr}");
                return null;
            }
            $resp = json_decode((string)$raw, true);
            $content = (string)($resp['choices'][0]['message']['content'] ?? '');
            if (str_contains($content, '</think>')) {
                $content = (string)substr($content, strrpos($content, '</think>') + 8);
            }
            $content = trim((string)preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($content)));
            $s = strpos($content, '{');
            $e = strrpos($content, '}');
            if ($s === false || $e === false || $e <= $s) return null;
            $j = json_decode(substr($content, $s, $e - $s + 1), true);
            if (!is_array($j) || !array_key_exists('mc_related', $j) || !array_key_exists('violation', $j)) return null;
            return $j;
        } catch (\Throwable $e) {
            error_log('[资源自动审查] 异常: ' . $e->getMessage());
            return null;
        }
    }

    /** 提取 HTML 富文本中实际展示的文字：去 script/style/注释与标签、解码实体、压缩空白、按字数截断控制 token */
    private static function plainText(string $html, int $limit): string
    {
        if ($html === '') return '';
        $s = mb_substr($html, 0, 200000);
        $s = preg_replace('/<!--.*?-->/s', ' ', $s) ?? $s;
        $s = preg_replace('/<(script|style)\b[^>]*>.*?(<\/\1>|$)/is', ' ', $s) ?? $s;
        $s = preg_replace('/<br\s*\/?>|<\/(p|div|li|h[1-6]|tr|section|article)>/i', "\n", $s) ?? $s;
        $s = strip_tags($s);
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = preg_replace('/[ \t\x{00A0}\x{200B}]+/u', ' ', $s) ?? $s;
        $s = preg_replace('/\s*\n\s*/', "\n", $s) ?? $s;
        $s = preg_replace('/\n{2,}/', "\n", $s) ?? $s;
        $s = trim($s);
        if (mb_strlen($s, 'UTF-8') > $limit) $s = mb_substr($s, 0, $limit, 'UTF-8') . '…';
        return $s;
    }

    private static function audit(int $resourceId, string $action, array $detail): void
    {
        $detail['by'] = 'system';
        DB::insert(
            "INSERT INTO audit_logs (admin_id, action, target_type, target_id, detail) VALUES (1, ?, 'resource', ?, ?)",
            [$action, $resourceId, json_encode($detail, JSON_UNESCAPED_UNICODE)]
        );
    }
}