<?php
namespace App\Services;

use App\Core\DB;

/**
 * 第三方任务凭证提交与审核服务。
 * 审核通过时一次性发放奖励并标记任务完成，避免用户重复点击领取。
 */
class TaskSubmissionService
{
    /**
     * 用户提交凭证（如 API Key）
     * @return array{0:bool,1:string} [是否成功, 提示文案]
     */
    public static function submit(int $userId, int $taskId, string $payload, bool $consent = false): array
    {
        $task = DB::queryOne("SELECT * FROM tasks WHERE id=? AND is_active=1", [$taskId]);
        if (!$task || $task['type'] !== 'third_party') return [false, \App\Core\__('be.0048')];
        if ((int)($task['requires_proof'] ?? 0) !== 1) return [false, \App\Core\__('be.0224')];

        $payload = trim($payload);
        if ($payload === '' || strlen($payload) < 10 || strlen($payload) > 500) {
            return [false, \App\Core\__('be.0248')];
        }
        if (!preg_match('/^[A-Za-z0-9._\-+\/=]{10,500}$/', $payload)) {
            return [false, \App\Core\__('be.0082')];
        }

        if (!$consent) {
            return [false, \App\Core\__('be.0246')];
        }

        // 先用该 Key 调对应服务商接口做一次自动鉴权
        $verify = self::verifyKeyForTask($task, $payload);
        // 安全整改：原文 Key 仅用于本次验证，落库只留不可逆指纹 + 末四位
        $stored = 'fp:' . hash('sha256', $payload) . ' tail:' . substr($payload, -4);

        if ($verify['state'] === 'invalid') {
            // 鉴权失败：直接拒绝该 Key（记录留痕，用户可重新提交）
            DB::insert(
                "INSERT INTO task_submissions (user_id, task_id, payload, consent, consented_at, status, admin_note, verify_state, verify_note, verified_at, reviewed_at)
                 VALUES (?,?,?,1,NOW(),'rejected',?, 'invalid', ?, NOW(), NOW())",
                [$userId, $taskId, $stored, mb_substr(\App\Core\__('be.0215') . $verify['note'], 0, 250), mb_substr($verify['note'], 0, 250)]
            );
            return [false, \App\Core\__('be.0015') . $verify['note'] . \App\Core\__('be.0297')];
        }

        if (DB::scalar("SELECT 1 FROM task_submissions WHERE user_id=? AND task_id=? AND status='approved'", [$userId, $taskId])) {
            return [false, \App\Core\__('be.0223')];
        }
        if (DB::scalar("SELECT 1 FROM task_submissions WHERE user_id=? AND task_id=? AND status='pending'", [$userId, $taskId])) {
            return [false, \App\Core\__('be.0056')];
        }

        $subId = DB::insert(
            "INSERT INTO task_submissions (user_id, task_id, payload, consent, consented_at, verify_state, verify_note, verified_at) VALUES (?,?,?,1,NOW(),?,?,NOW())",
            [$userId, $taskId, $stored, $verify['state'], mb_substr($verify['note'], 0, 250)]
        );
        // 全自动审核：提交即通过并发放奖励，无需人工
        try {
            $auto = self::approve($subId, 0, '自动审核通过');
            if ($auto[0]) return [true, $auto[1]];
        } catch (\Throwable $e) {
            // 自动发放异常时保留 pending 留待人工兜底
        }
        return [true, \App\Core\__('be.0154')];
    }

    /** 按任务配置选择校验方式（默认 OpenRouter） */
    private static function verifyKeyForTask(array $task, string $key): array
    {
        $provider = trim((string)($task['verify_provider'] ?? ''));
        if ($provider === '' || $provider === 'openrouter') {
            return self::verifyOpenRouterKey($key);
        }
        if ($provider === 'wusrouter_chat') {
            return self::verifyWusRouterChat($task, $key);
        }
        return self::verifyModelsEndpoint($task, $key);
    }

    /** OpenAI 兼容服务商：用 /v1/models 校验 Key，支持备用地址 */
    private static function verifyModelsEndpoint(array $task, string $key): array
    {
        $name = trim((string)($task['provider_name'] ?? '')) ?: \App\Core\__('be.0178');
        $urls = array_values(array_filter([
            trim((string)($task['verify_url'] ?? '')),
            trim((string)($task['verify_url_fallback'] ?? '')),
        ]));
        if (!$urls) return ['state' => 'error', 'note' => \App\Core\__('be.0191')];

        $last = null;
        foreach ($urls as $url) {
            $r = self::probeModelsEndpoint($url, $key, $name);
            if ($r['state'] !== 'error') return $r;
            $last = $r;
        }
        return $last ?: ['state' => 'error', 'note' => $name . \App\Core\__('be.0004')];
    }

    /** WusRouter：/v1/models 公开无需鉴权，改用一次最小 chat 请求验证 Key */
    private static function verifyWusRouterChat(array $task, string $key): array
    {
        $name = trim((string)($task['provider_name'] ?? '')) ?: 'WusRouter';
        $model = trim((string)($task['verify_model'] ?? '')) ?: 'ws/gpt-5.6-luna:free';
        $urls = array_values(array_filter([
            trim((string)($task['verify_url'] ?? '')),
            trim((string)($task['verify_url_fallback'] ?? '')),
        ]));
        if (!$urls) return ['state' => 'error', 'note' => \App\Core\__('be.0191')];

        $last = null;
        foreach ($urls as $url) {
            $r = self::probeChatEndpoint($url, $key, $model, $name);
            if ($r['state'] !== 'error') return $r;
            $last = $r;
        }
        return $last ?: ['state' => 'error', 'note' => $name . \App\Core\__('be.0004')];
    }

    private static function probeChatEndpoint(string $url, string $key, string $model, string $name): array
    {
        if (!function_exists('curl_init')) {
            return ['state' => 'error', 'note' => \App\Core\__('be.0181')];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'model'      => $model,
                'messages'   => [['role' => 'user', 'content' => 'ping']],
                'max_tokens' => 1,
                'stream'     => false,
            ]),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $key,
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: DupeForums/1.0',
            ],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code === 0) {
            return ['state' => 'error', 'note' => $name . \App\Core\__('be.0005') . ($err !== '' ? $err : \App\Core\__('be.0213'))];
        }
        $json = json_decode((string)$body, true);
        if ($code === 200) {
            return ['state' => 'valid', 'note' => $name . \App\Core\__('be.0010') . $model . '）'];
        }
        if ($code === 401 || $code === 403) {
            $msg = $json['error']['message'] ?? ($json['message'] ?? \App\Core\__('be.0017'));
            return ['state' => 'invalid', 'note' => $name . \App\Core\__('be.0008') . $code . '：' . $msg . '）'];
        }
        if ($code === 402) {
            return ['state' => 'valid', 'note' => $name . \App\Core\__('be.0011')];
        }
        if ($code === 429 || $code >= 500) {
            return ['state' => 'error', 'note' => $name . \App\Core\__('be.0003') . $code . \App\Core\__('be.0294')];
        }
        $msg = $json['error']['message'] ?? ($json['message'] ?? '');
        return ['state' => 'error', 'note' => $name . \App\Core\__('be.0006') . $code . ($msg ? '：' . $msg : '') . \App\Core\__('be.0294')];
    }

    private static function probeModelsEndpoint(string $url, string $key, string $name): array
    {
        if (!function_exists('curl_init')) {
            return ['state' => 'error', 'note' => \App\Core\__('be.0181')];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPGET        => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $key,
                'Accept: application/json',
                'User-Agent: DupeForums/1.0',
            ],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code === 0) {
            return ['state' => 'error', 'note' => $name . \App\Core\__('be.0005') . ($err !== '' ? $err : \App\Core\__('be.0213'))];
        }
        $json = json_decode((string)$body, true);
        if ($code === 200) {
            $count = is_array($json['data'] ?? null) ? count($json['data']) : null;
            return ['state' => 'valid', 'note' => $name . \App\Core\__('be.0009') . ($count !== null ? \App\Core\__('be.0291') . $count . \App\Core\__('be.0001') : '')];
        }
        if ($code === 401 || $code === 403) {
            $msg = $json['error']['message'] ?? ($json['message'] ?? \App\Core\__('be.0017'));
            return ['state' => 'invalid', 'note' => $name . \App\Core\__('be.0008') . $code . '：' . $msg . '）'];
        }
        if ($code === 429 || $code >= 500) {
            return ['state' => 'error', 'note' => $name . \App\Core\__('be.0003') . $code . \App\Core\__('be.0294')];
        }
        $msg = $json['error']['message'] ?? ($json['message'] ?? '');
        return ['state' => 'invalid', 'note' => $name . \App\Core\__('be.0008') . $code . ($msg ? '：' . $msg : '') . '）'];
    }

    /**
     * 用 Key 调 OpenRouter 接口做鉴权：
     *   valid   = 鉴权通过
     *   invalid = Key 无效/被吊销/无权限（直接拒绝）
     *   error   = 校验服务不可用（转人工审核，避免误杀有效 Key）
     */
    private static function verifyOpenRouterKey(string $key): array
    {
        if (!function_exists('curl_init')) {
            return ['state' => 'error', 'note' => \App\Core\__('be.0181')];
        }
        $ch = curl_init('https://openrouter.ai/api/v1/key');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $key,
                'Accept: application/json',
                'User-Agent: DupeForums/1.0',
            ],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code === 0) {
            return ['state' => 'error', 'note' => \App\Core\__('be.0192') . ($err !== '' ? $err : \App\Core\__('be.0213'))];
        }

        $json = json_decode((string)$body, true);
        if ($code === 200 && is_array($json) && isset($json['data'])) {
            $d = $json['data'];
            $parts = [];
            if (!empty($d['label'])) $parts[] = 'label=' . $d['label'];
            if (isset($d['usage'])) $parts[] = 'usage=' . $d['usage'];
            if (array_key_exists('limit', $d)) $parts[] = 'limit=' . ($d['limit'] === null ? 'unlimited' : $d['limit']);
            if (isset($d['is_free_tier'])) $parts[] = 'free_tier=' . ($d['is_free_tier'] ? 'yes' : 'no');
            return ['state' => 'valid', 'note' => \App\Core\__('be.0020') . ($parts ? '（' . implode('，', $parts) . '）' : '')];
        }
        if ($code === 401 || $code === 403) {
            $msg = $json['error']['message'] ?? \App\Core\__('be.0017');
            return ['state' => 'invalid', 'note' => \App\Core\__('be.0019') . $code . '：' . $msg . '）'];
        }
        if ($code === 429 || $code >= 500) {
            return ['state' => 'error', 'note' => \App\Core\__('be.0018') . $code . \App\Core\__('be.0294')];
        }
        $msg = $json['error']['message'] ?? '';
        return ['state' => 'invalid', 'note' => \App\Core\__('be.0019') . $code . ($msg ? '：' . $msg : '') . '）'];
    }

    /** 管理员审核通过：一次性发放任务奖励 */
    public static function approve(int $submissionId, int $adminId, ?string $note = null): array
    {
        DB::begin();
        try {
            $sub = DB::queryOne("SELECT * FROM task_submissions WHERE id=? FOR UPDATE", [$submissionId]);
            if (!$sub) { DB::rollBack(); return [false, \App\Core\__('be.0156')]; }
            if ($sub['status'] !== 'pending') { DB::rollBack(); return [false, \App\Core\__('be.0232')]; }

            $task = DB::queryOne("SELECT * FROM tasks WHERE id=?", [(int)$sub['task_id']]);
            if (!$task) { DB::rollBack(); return [false, \App\Core\__('be.0078')]; }

            DB::execute(
                "UPDATE task_submissions SET status='approved', admin_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?",
                [$note, $adminId, $submissionId]
            );

            $uid = (int)$sub['user_id'];
            $taskId = (int)$task['id'];

            // 标记任务完成并视作已领取，防止重复领取
            $exists = DB::scalar("SELECT 1 FROM user_task_progress WHERE user_id=? AND task_id=?", [$uid, $taskId]);
            if ($exists) {
                DB::execute(
                    "UPDATE user_task_progress SET progress=?, completed=1, claimed_at=NOW() WHERE user_id=? AND task_id=?",
                    [(int)$task['target_count'], $uid, $taskId]
                );
            } else {
                DB::insert(
                    "INSERT INTO user_task_progress (user_id, task_id, progress, completed, claimed_at) VALUES (?,?,?,1,NOW())",
                    [$uid, $taskId, (int)$task['target_count']]
                );
            }

            IronService::award($uid, (int)$task['reward_iron'], 'task_claim', \App\Core\__('be.0051') . $task['name'], false);
            $goldReward = (float)($task['reward_gold'] ?? 0);
            if ($goldReward > 0) {
                GoldService::award($uid, $goldReward, 'task', \App\Core\__('be.0051') . $task['name'], false);
            }
            $voucher = (int)($task['reward_voucher'] ?? 0);
            if ($voucher > 0) {
                VoucherService::grant($uid, $voucher, 'task');
            }

            DB::commit();
            BadgeService::check($uid);
            return [true, \App\Core\__('be.0131')];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /** 管理员驳回：用户可重新提交 */
    public static function reject(int $submissionId, int $adminId, ?string $note = null): array
    {
        $sub = DB::queryOne("SELECT * FROM task_submissions WHERE id=? AND status='pending'", [$submissionId]);
        if (!$sub) return [false, \App\Core\__('be.0231')];
        DB::execute(
            "UPDATE task_submissions SET status='rejected', admin_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?",
            [$note, $adminId, $submissionId]
        );
        return [true, \App\Core\__('be.0139')];
    }
}
