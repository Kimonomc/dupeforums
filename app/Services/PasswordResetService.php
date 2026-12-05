<?php
namespace App\Services;

use App\Core\DB;
use App\Core\Hash;
use function App\Core\{e, url};

/**
 * 忘记密码 / 重置密码服务。
 * - 令牌仅存 sha256 摘要，明文只出现在邮件链接中；
 * - 30 分钟有效、一次性使用；
 * - 同一账号 60 秒内不可重复申请，同一 IP 有频率限制（控制器层）；
 * - 对外统一返回"已发送"，不泄露邮箱是否注册。
 */
class PasswordResetService
{
    /** 重置链接有效期（分钟） */
    public const TOKEN_TTL_MINUTES = 30;
    /** 同一账号重发冷却（秒） */
    public const RESEND_COOLDOWN = 60;
    /** 同一 IP 窗口内最多申请次数 */
    public const IP_MAX = 3;
    /** IP 限流窗口（秒） */
    public const IP_WINDOW = 600;

    /**
     * 发送重置邮件。
     * @return array{ok:bool,error:string,retry_after:int,sent:bool}
     */
    public static function request(string $email, string $ip, string $ua): array
    {
        $email = strtolower(trim($email));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'error' => 'invalid_email', 'retry_after' => 0, 'sent' => false];
        }

        $user = DB::queryOne(
            "SELECT id, username, email FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1",
            [$email]
        );
        // 邮箱不存在：对外仍视为已发送，避免账号枚举
        if (!$user) {
            return ['ok' => true, 'error' => '', 'retry_after' => 0, 'sent' => false];
        }

        $userId = (int)$user['id'];

        $last = DB::scalar(
            "SELECT created_at FROM password_resets WHERE user_id = ? ORDER BY id DESC LIMIT 1",
            [$userId]
        );
        if ($last) {
            $left = self::RESEND_COOLDOWN - (time() - (int)strtotime((string)$last));
            if ($left > 0) {
                return ['ok' => true, 'error' => '', 'retry_after' => $left, 'sent' => false];
            }
        }

        $token = bin2hex(random_bytes(32));
        // 只保留一条待用令牌
        DB::execute("DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL", [$userId]);
        DB::insert(
            "INSERT INTO password_resets (user_id, email, token_hash, expires_at, ip, ua)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), ?, ?)",
            [
                $userId,
                (string)$user['email'],
                hash('sha256', $token),
                self::TOKEN_TTL_MINUTES,
                $ip,
                mb_substr($ua, 0, 255),
            ]
        );

        $link = url('/reset-password/' . $token);
        $result = MailService::send(
            (string)$user['email'],
            (string)$user['username'],
            \App\Core\__('be.0274'),
            self::buildHtml((string)$user['username'], $link),
            self::buildText((string)$user['username'], $link)
        );
        if (!$result['ok']) {
            error_log('[PasswordReset] 邮件发送失败 user=' . $userId . ' error=' . (string)$result['error']);
        }

        return ['ok' => true, 'error' => '', 'retry_after' => 0, 'sent' => true];
    }

    /** 按明文令牌查找有效记录 */
    public static function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return null;
        }
        $row = DB::queryOne(
            "SELECT pr.id, pr.user_id, pr.email, pr.expires_at, u.username
             FROM password_resets pr
             JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
               AND u.deleted_at IS NULL
             LIMIT 1",
            [hash('sha256', strtolower($token))]
        );
        return $row ?: null;
    }

    /**
     * 校验并执行密码重置。
     * @return array{ok:bool,error:string,user_id:int}
     */
    public static function reset(string $token, string $password, string $confirm, string $ip): array
    {
        $row = self::findByToken($token);
        if (!$row) {
            return ['ok' => false, 'error' => 'invalid_token', 'user_id' => 0];
        }

        $userId = (int)$row['user_id'];
        $user = DB::queryOne(
            "SELECT id, username, email, password_hash FROM users WHERE id = ? AND deleted_at IS NULL",
            [$userId]
        );
        if (!$user) {
            return ['ok' => false, 'error' => 'invalid_token', 'user_id' => 0];
        }

        if ($password !== $confirm) {
            return ['ok' => false, 'error' => 'mismatch', 'user_id' => $userId];
        }
        if (mb_strlen($password) < 8 || mb_strlen($password) > 64) {
            return ['ok' => false, 'error' => 'length', 'user_id' => $userId];
        }
        if (preg_match('/^\d+$/', $password)) {
            return ['ok' => false, 'error' => 'digits_only', 'user_id' => $userId];
        }
        $weak = [
            'password', 'password1', '12345678', '123456789', '1234567890',
            'qwerty123', 'abc12345', 'iloveyou', 'admin123', 'letmein1',
            'welcome1', 'monkey123', 'sunshine1', 'princess1', 'football1',
            '11111111', '00000000', '88888888', '66666666',
        ];
        if (in_array(strtolower($password), $weak, true)) {
            return ['ok' => false, 'error' => 'too_common', 'user_id' => $userId];
        }
        $username = strtolower((string)$user['username']);
        if (mb_strlen($username) >= 4 && mb_stripos(mb_strtolower($password), $username) !== false) {
            return ['ok' => false, 'error' => 'contains_username', 'user_id' => $userId];
        }
        if (Hash::verify($password, (string)$user['password_hash'])) {
            return ['ok' => false, 'error' => 'same_password', 'user_id' => $userId];
        }

        DB::begin();
        try {
            DB::execute(
                "UPDATE users SET password_hash = ?, session_version = session_version + 1, updated_at = NOW() WHERE id = ?",
                [Hash::make($password), $userId]
            );
            DB::execute("UPDATE password_resets SET used_at = NOW() WHERE id = ?", [(int)$row['id']]);
            // 其余未使用令牌立即作废
            DB::execute(
                "DELETE FROM password_resets WHERE user_id = ? AND id <> ?",
                [$userId, (int)$row['id']]
            );
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // A 档安全通知：密码通过邮件重置
        NotificationService::notify($userId, 'account_security', [
            'action'  => 'password_reset',
            'ip'      => $ip,
            'message' => \App\Core\__('be.0057'),
        ]);

        return ['ok' => true, 'error' => '', 'user_id' => $userId];
    }

    private static function buildHtml(string $username, string $link): string
    {
        $name = e($username);
        $safeLink = e($link);
        $site = e((string)(env('APP_NAME') ?: 'DupeForums'));

        return <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>重置密码</title></head>
<body style="margin:0;padding:24px;background:#F4F6FA;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI','PingFang SC','Microsoft YaHei',sans-serif;color:#1A2332;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:14px;overflow:hidden;box-shadow:0 6px 24px rgba(26,35,50,.08);">
    <tr><td style="padding:26px 30px 18px;border-bottom:1px solid #E6EAF2;">
      <span style="font-size:18px;font-weight:800;color:#2B6CF6;">{$site}</span>
    </td></tr>
    <tr><td style="padding:26px 30px 8px;">
      <h1 style="margin:0 0 14px;font-size:19px;line-height:1.4;">重置你的账号密码</h1>
      <p style="margin:0 0 12px;font-size:14px;line-height:1.8;">你好，{$name}：</p>
      <p style="margin:0 0 20px;font-size:14px;line-height:1.8;">我们收到了你的密码重置申请。点击下方按钮设置新密码（30 分钟内有效，仅可使用一次）。</p>
      <p style="margin:0 0 22px;">
        <a href="{$safeLink}" style="display:inline-block;padding:12px 26px;border-radius:10px;background:#2B6CF6;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">重置密码</a>
      </p>
      <p style="margin:0 0 10px;font-size:12.5px;line-height:1.8;color:#6B7688;">如果按钮无法点击，请复制以下链接到浏览器打开：</p>
      <p style="margin:0 0 18px;font-size:12px;line-height:1.8;color:#9AA3B2;word-break:break-all;">{$safeLink}</p>
      <p style="margin:0 0 18px;font-size:12.5px;line-height:1.8;color:#6B7688;">如果这不是你本人的操作，请忽略此邮件，你的密码不会被修改。</p>
    </td></tr>
    <tr><td style="padding:16px 30px 24px;border-top:1px solid #E6EAF2;font-size:12px;color:#9AA3B2;">
      {$name} · {$site}
    </td></tr>
  </table>
</body>
</html>
HTML;
    }

    private static function buildText(string $username, string $link): string
    {
        return implode("\n", [
            \App\Core\__('be.0055') . $username . '：',
            '',
            \App\Core\__('be.0148'),
            $link,
            '',
            \App\Core\__('be.0113'),
        ]);
    }
}
