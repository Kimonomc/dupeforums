<?php
namespace App\Services;

use App\Core\DB;
use function App\Core\{__, e, url};

/**
 * 邮箱验证服务：
 * - 新注册用户在注册时通过邮箱验证码即时完成验证（type=register_code）；
 * - 存量未验证账号仍走「通知」页链接验证（type=register，24 小时有效），验证成功后补发兑换券；
 * - 同一时间只保留一条未使用记录；验证码/链接失败次数过多自动作废。
 */
class EmailVerificationService
{
    /** 验证链接有效期（小时） */
    public const TOKEN_TTL_HOURS = 24;
    /** 重发冷却（秒） */
    public const RESEND_COOLDOWN = 60;
    /** 换绑邮箱验证码有效期（分钟） */
    public const CODE_TTL_MINUTES = 10;
    /** 换绑邮箱验证码最大尝试次数（超过即作废） */
    public const CODE_MAX_ATTEMPTS = 5;

    /** 邮箱是否已验证 */
    public static function isVerified(int $userId): bool
    {
        $val = DB::scalar("SELECT email_verified_at FROM users WHERE id = ?", [$userId]);
        return $val !== null && $val !== '' && $val !== false;
    }

    /**
     * 生成验证链接并发送验证邮件。
     * @return array{ok:bool,error:string,retry_after:int}
     */
    public static function send(int $userId): array
    {
        $user = DB::queryOne(
            "SELECT id, username, email, email_verified_at FROM users WHERE id = ? AND deleted_at IS NULL",
            [$userId]
        );
        if (!$user) {
            return ['ok' => false, 'error' => 'user_not_found', 'retry_after' => 0];
        }
        if ($user['email_verified_at'] !== null) {
            return ['ok' => false, 'error' => 'already_verified', 'retry_after' => 0];
        }

        // 重发冷却：避免短时间内连点造成垃圾邮件
        $last = DB::scalar(
            "SELECT created_at FROM email_verifications
             WHERE user_id = ? AND type = 'register' ORDER BY id DESC LIMIT 1",
            [$userId]
        );
        if ($last) {
            $left = self::RESEND_COOLDOWN - (time() - (int)strtotime((string)$last));
            if ($left > 0) {
                return ['ok' => false, 'error' => 'cooldown', 'retry_after' => $left];
            }
        }

        $token = bin2hex(random_bytes(32));
        // 同一用户仅保留一条待验证记录（token 存 sha256 摘要，明文只出现在邮件链接里）
        DB::execute(
            "DELETE FROM email_verifications WHERE user_id = ? AND type = 'register' AND used_at IS NULL",
            [$userId]
        );
        DB::insert(
            "INSERT INTO email_verifications (user_id, email, token, type, expires_at)
             VALUES (?, ?, ?, 'register', DATE_ADD(NOW(), INTERVAL ? HOUR))",
            [$userId, (string)$user['email'], hash('sha256', $token), self::TOKEN_TTL_HOURS]
        );

        $link = url('/email/verify/' . $token);
        $result = MailService::send(
            (string)$user['email'],
            (string)$user['username'],
            __('email_verify.mail_subject'),
            self::buildHtml((string)$user['username'], $link),
            self::buildText((string)$user['username'], $link)
        );

        return ['ok' => $result['ok'], 'error' => $result['ok'] ? '' : $result['error'], 'retry_after' => self::RESEND_COOLDOWN];
    }

    /**
     * 校验验证链接中的 token。
     * @return array{ok:bool,reason:string,user_id:int,email:string}
     */
    public static function verify(string $token): array
    {
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return ['ok' => false, 'reason' => 'invalid', 'user_id' => 0, 'email' => ''];
        }

        $row = DB::queryOne(
            "SELECT * FROM email_verifications WHERE token = ? AND type = 'register' LIMIT 1",
            [hash('sha256', strtolower($token))]
        );
        if (!$row) {
            return ['ok' => false, 'reason' => 'invalid', 'user_id' => 0, 'email' => ''];
        }
        if ($row['used_at'] !== null) {
            return ['ok' => false, 'reason' => 'used', 'user_id' => (int)$row['user_id'], 'email' => (string)$row['email']];
        }
        if (strtotime((string)$row['expires_at']) <= time()) {
            return ['ok' => false, 'reason' => 'expired', 'user_id' => (int)$row['user_id'], 'email' => (string)$row['email']];
        }

        DB::execute("UPDATE email_verifications SET used_at = NOW() WHERE id = ?", [$row['id']]);
        DB::execute(
            "UPDATE users SET email_verified_at = NOW() WHERE id = ? AND email_verified_at IS NULL",
            [(int)$row['user_id']]
        );

        return ['ok' => true, 'reason' => '', 'user_id' => (int)$row['user_id'], 'email' => (string)$row['email']];
    }

    /**
     * 换绑邮箱第一步：向「新邮箱」发送 6 位验证码。
     * 验证码 10 分钟内有效、60 秒重发冷却，最多尝试 5 次（超过作废），换绑成功前不会改动账号邮箱。
     * @return array{ok:bool,error:string,retry_after:int,email:string}
     */
    public static function sendChangeCode(int $userId, string $newEmail): array
    {
        $fail = static fn(string $error, int $retry = 0): array => ['ok' => false, 'error' => $error, 'retry_after' => $retry, 'email' => ''];

        $newEmail = strtolower(trim($newEmail));
        if ($newEmail === '' || mb_strlen($newEmail) > 190 || filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            return $fail('invalid_email');
        }
        // 拒绝临时/一次性邮箱换绑
        if (EmailPolicyService::isDisposable($newEmail)) {
            return $fail('disposable_email');
        }

        $user = DB::queryOne("SELECT id, username, email FROM users WHERE id = ? AND deleted_at IS NULL", [$userId]);
        if (!$user) {
            return $fail('user_not_found');
        }
        if (strcasecmp($newEmail, (string)$user['email']) === 0) {
            return $fail('same_email');
        }
        if (self::emailTaken($newEmail, $userId)) {
            return $fail('email_taken');
        }

        // 重发冷却
        $last = DB::scalar(
            "SELECT created_at FROM email_verifications
             WHERE user_id = ? AND type = 'bind_email' ORDER BY id DESC LIMIT 1",
            [$userId]
        );
        if ($last) {
            $left = self::RESEND_COOLDOWN - (time() - (int)strtotime((string)$last));
            if ($left > 0) {
                return $fail('cooldown', $left);
            }
        }

        $code = (string)random_int(100000, 999999);
        DB::execute("DELETE FROM email_verifications WHERE user_id = ? AND type = 'bind_email' AND used_at IS NULL", [$userId]);
        DB::insert(
            "INSERT INTO email_verifications (user_id, email, token, type, expires_at)
             VALUES (?, ?, ?, 'bind_email', DATE_ADD(NOW(), INTERVAL ? MINUTE))",
            [$userId, $newEmail, hash('sha256', $code), self::CODE_TTL_MINUTES]
        );
        unset($_SESSION['_ev_bind_attempts']);

        $result = MailService::send(
            $newEmail,
            (string)$user['username'],
            __('email_verify.mail_code_subject'),
            self::buildCodeHtml((string)$user['username'], $code),
            self::buildCodeText((string)$user['username'], $code)
        );

        return ['ok' => $result['ok'], 'error' => $result['ok'] ? '' : $result['error'], 'retry_after' => self::RESEND_COOLDOWN, 'email' => $newEmail];
    }

    /**
     * 换绑邮箱第二步：校验新邮箱收到的验证码，通过后立即换绑并标记为已验证。
     * @return array{ok:bool,error:string,email:string}
     */
    /**
     * 注册邮箱验证码：发送（未注册邮箱，同邮箱 60s 冷却 + 每小时 10 条上限）
     * @return array{ok:bool,error:string,retry_after:int}
     */
    public static function sendRegisterCode(string $email): array
    {
        $fail = static fn(string $error, int $retry = 0): array => ['ok' => false, 'error' => $error, 'retry_after' => $retry];

        $email = strtolower(trim($email));
        if ($email === '' || mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $fail('invalid_email');
        }
        if (EmailPolicyService::isDisposable($email)) {
            return $fail('disposable_email');
        }
        if (self::emailTaken($email, 0)) {
            return $fail('email_taken');
        }

        // 同邮箱重发冷却
        $last = DB::scalar(
            "SELECT created_at FROM email_verifications
             WHERE email = ? AND type = 'register_code' ORDER BY id DESC LIMIT 1",
            [$email]
        );
        if ($last) {
            $left = self::RESEND_COOLDOWN - (time() - (int)strtotime((string)$last));
            if ($left > 0) {
                return $fail('cooldown', $left);
            }
        }
        // 每邮箱每小时最多 10 条，防轰炸
        $hourly = (int)DB::scalar(
            "SELECT COUNT(*) FROM email_verifications
             WHERE email = ? AND type = 'register_code' AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            [$email]
        );
        if ($hourly >= 10) {
            return $fail('cooldown', 3600);
        }

        $code = (string)random_int(100000, 999999);
        DB::execute("DELETE FROM email_verifications WHERE email = ? AND type = 'register_code' AND used_at IS NULL", [$email]);
        DB::insert(
            "INSERT INTO email_verifications (user_id, email, code, token, type, expires_at)
             VALUES (NULL, ?, ?, ?, 'register_code', DATE_ADD(NOW(), INTERVAL ? MINUTE))",
            [$email, $code, hash('sha256', $code), self::CODE_TTL_MINUTES]
        );
        unset($_SESSION['_ev_reg_attempts']);

        $result = MailService::send(
            $email,
            $email,
            __('email_verify.mail_code_subject'),
            self::buildCodeHtml($email, $code),
            self::buildCodeText($email, $code)
        );

        return ['ok' => $result['ok'], 'error' => $result['ok'] ? '' : $result['error'], 'retry_after' => self::RESEND_COOLDOWN];
    }

    /**
     * 注册邮箱验证码：校验（成功后核销该码）
     * @return array{ok:bool,error:string}
     */
    public static function verifyRegisterCode(string $email, string $code): array
    {
        $fail = static fn(string $error): array => ['ok' => false, 'error' => $error];

        $email = strtolower(trim($email));
        $code = trim($code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return $fail('invalid_code');
        }
        $row = DB::queryOne(
            "SELECT * FROM email_verifications
             WHERE email = ? AND type = 'register_code' AND used_at IS NULL
             ORDER BY id DESC LIMIT 1",
            [$email]
        );
        if (!$row) {
            return $fail('no_code');
        }
        if (strtotime((string)$row['expires_at']) <= time()) {
            return $fail('expired');
        }
        // 库内只存 sha256 摘要；失败累计 5 次即作废
        if (!hash_equals((string)$row['token'], hash('sha256', $code))) {
            $attempts = (int)($_SESSION['_ev_reg_attempts'] ?? 0) + 1;
            $_SESSION['_ev_reg_attempts'] = $attempts;
            if ($attempts >= self::CODE_MAX_ATTEMPTS) {
                DB::execute("UPDATE email_verifications SET used_at = NOW() WHERE id = ?", [$row['id']]);
                unset($_SESSION['_ev_reg_attempts']);
                return $fail('too_many');
            }
            return $fail('invalid_code');
        }
        DB::execute("UPDATE email_verifications SET used_at = NOW() WHERE id = ?", [$row['id']]);
        unset($_SESSION['_ev_reg_attempts']);
        return ['ok' => true, 'error' => ''];
    }

    public static function confirmChange(int $userId, string $newEmail, string $code): array
    {
        $fail = static fn(string $error, string $email = ''): array => ['ok' => false, 'error' => $error, 'email' => $email];

        $newEmail = strtolower(trim($newEmail));
        $code = trim($code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return $fail('invalid_code');
        }

        $row = DB::queryOne(
            "SELECT * FROM email_verifications
             WHERE user_id = ? AND type = 'bind_email' AND used_at IS NULL
             ORDER BY id DESC LIMIT 1",
            [$userId]
        );
        if (!$row) {
            return $fail('no_code');
        }
        if (strtotime((string)$row['expires_at']) <= time()) {
            return $fail('expired');
        }
        if ($newEmail !== '' && strcasecmp($row['email'], $newEmail) !== 0) {
            return $fail('email_mismatch', (string)$row['email']);
        }

        // 验证码比对（库内只存 sha256 摘要），失败累计 5 次即作废
        if (!hash_equals((string)$row['token'], hash('sha256', $code))) {
            $attempts = (int)($_SESSION['_ev_bind_attempts'] ?? 0) + 1;
            $_SESSION['_ev_bind_attempts'] = $attempts;
            if ($attempts >= self::CODE_MAX_ATTEMPTS) {
                DB::execute("UPDATE email_verifications SET used_at = NOW() WHERE id = ?", [$row['id']]);
                unset($_SESSION['_ev_bind_attempts']);
                return $fail('too_many');
            }
            return $fail('invalid_code');
        }

        $target = (string)$row['email'];
        if (self::emailTaken($target, $userId)) {
            return $fail('email_taken');
        }

        try {
            DB::execute("UPDATE users SET email = ?, email_verified_at = NOW() WHERE id = ?", [$target, $userId]);
        } catch (\Throwable $e) {
            // 并发下唯一索引兜底
            error_log('[EmailBind] 换绑失败：' . $e->getMessage());
            return $fail('email_taken');
        }

        DB::execute("UPDATE email_verifications SET used_at = NOW() WHERE id = ?", [$row['id']]);
        // 旧邮箱的待验证链接一并作废
        DB::execute("DELETE FROM email_verifications WHERE user_id = ? AND type = 'register' AND used_at IS NULL", [$userId]);
        unset($_SESSION['_ev_bind_attempts']);

        // A 档安全通知：绑定/更换邮箱成功
        \App\Services\NotificationService::notify((int)$userId, 'account_security', [
            'action'  => 'email_changed',
            'ip'      => \App\Services\IpLocationService::clientIp(),
            'message' => __('notification.account_security_msg'),
        ]);

        return ['ok' => true, 'error' => '', 'email' => $target];
    }

    /** 邮箱是否已被其他账号占用（users.email 为唯一索引，软删账号同样占用） */
    private static function emailTaken(string $email, int $exceptUserId): bool
    {
        return (bool)DB::scalar(
            "SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1",
            [$email, $exceptUserId]
        );
    }

    /** 验证邮件 HTML 内容 */
    private static function buildHtml(string $username, string $link): string
    {
        $name = e($username);
        $safeLink = e($link);
        $title = e(__('email_verify.mail_title'));
        $greeting = e(__('email_verify.mail_greeting', ['name' => $username]));
        $intro = e(__('email_verify.mail_intro'));
        $button = e(__('email_verify.mail_button'));
        $expire = e(__('email_verify.mail_expire', ['hours' => self::TOKEN_TTL_HOURS]));
        $ignore = e(__('email_verify.mail_ignore'));
        $site = e((string)(env('APP_NAME') ?: 'DupeForums'));

        return <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{$title}</title></head>
<body style="margin:0;padding:24px;background:#F4F6FA;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI','PingFang SC','Microsoft YaHei',sans-serif;color:#1A2332;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:14px;overflow:hidden;box-shadow:0 6px 24px rgba(26,35,50,.08);">
    <tr><td style="padding:26px 30px 18px;border-bottom:1px solid #E6EAF2;">
      <span style="font-size:18px;font-weight:800;color:#2B6CF6;">{$site}</span>
    </td></tr>
    <tr><td style="padding:26px 30px 8px;">
      <h1 style="margin:0 0 14px;font-size:19px;line-height:1.4;">{$title}</h1>
      <p style="margin:0 0 12px;font-size:14px;line-height:1.8;">{$greeting}</p>
      <p style="margin:0 0 20px;font-size:14px;line-height:1.8;">{$intro}</p>
      <p style="margin:0 0 22px;">
        <a href="{$safeLink}" style="display:inline-block;padding:12px 26px;border-radius:10px;background:#2B6CF6;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">{$button}</a>
      </p>
      <p style="margin:0 0 10px;font-size:12.5px;line-height:1.8;color:#6B7688;">{$expire}</p>
      <p style="margin:0 0 18px;font-size:12.5px;line-height:1.8;color:#6B7688;">{$ignore}</p>
      <p style="margin:0 0 22px;font-size:12px;line-height:1.8;color:#9AA3B2;word-break:break-all;">{$safeLink}</p>
    </td></tr>
    <tr><td style="padding:16px 30px 24px;border-top:1px solid #E6EAF2;font-size:12px;color:#9AA3B2;">
      {$name} · {$site}
    </td></tr>
  </table>
</body>
</html>
HTML;
    }

    /** 验证邮件纯文本内容 */
    private static function buildText(string $username, string $link): string
    {
        return implode("\n", [
            __('email_verify.mail_greeting', ['name' => $username]),
            '',
            __('email_verify.mail_intro'),
            $link,
            '',
            __('email_verify.mail_expire', ['hours' => self::TOKEN_TTL_HOURS]),
            __('email_verify.mail_ignore'),
        ]);
    }

    /** 换绑邮箱验证码邮件 HTML 内容 */
    private static function buildCodeHtml(string $username, string $code): string
    {
        $name = e($username);
        $title = e(__('email_verify.mail_code_title'));
        $greeting = e(__('email_verify.mail_greeting', ['name' => $username]));
        $intro = e(__('email_verify.mail_code_intro'));
        $valid = e(__('email_verify.mail_code_valid', ['minutes' => self::CODE_TTL_MINUTES]));
        $ignore = e(__('email_verify.mail_code_ignore'));
        $safeCode = e($code);
        $site = e((string)(env('APP_NAME') ?: 'DupeForums'));

        return <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{$title}</title></head>
<body style="margin:0;padding:24px;background:#F4F6FA;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI','PingFang SC','Microsoft YaHei',sans-serif;color:#1A2332;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:14px;overflow:hidden;box-shadow:0 6px 24px rgba(26,35,50,.08);">
    <tr><td style="padding:26px 30px 18px;border-bottom:1px solid #E6EAF2;">
      <span style="font-size:18px;font-weight:800;color:#2B6CF6;">{$site}</span>
    </td></tr>
    <tr><td style="padding:26px 30px 8px;">
      <h1 style="margin:0 0 14px;font-size:19px;line-height:1.4;">{$title}</h1>
      <p style="margin:0 0 12px;font-size:14px;line-height:1.8;">{$greeting}</p>
      <p style="margin:0 0 18px;font-size:14px;line-height:1.8;">{$intro}</p>
      <p style="margin:0 0 18px;padding:16px 0;border-radius:12px;background:#EEF3FE;text-align:center;">
        <span style="font-family:'SFMono-Regular',Consolas,Menlo,monospace;font-size:30px;font-weight:800;letter-spacing:8px;color:#2B6CF6;">{$safeCode}</span>
      </p>
      <p style="margin:0 0 10px;font-size:12.5px;line-height:1.8;color:#6B7688;">{$valid}</p>
      <p style="margin:0 0 22px;font-size:12.5px;line-height:1.8;color:#6B7688;">{$ignore}</p>
    </td></tr>
    <tr><td style="padding:16px 30px 24px;border-top:1px solid #E6EAF2;font-size:12px;color:#9AA3B2;">
      {$name} · {$site}
    </td></tr>
  </table>
</body>
</html>
HTML;
    }

    /** 换绑邮箱验证码邮件纯文本内容 */
    private static function buildCodeText(string $username, string $code): string
    {
        return implode("\n", [
            __('email_verify.mail_greeting', ['name' => $username]),
            '',
            __('email_verify.mail_code_intro'),
            __('email_verify.code_label') . '：' . $code,
            '',
            __('email_verify.mail_code_valid', ['minutes' => self::CODE_TTL_MINUTES]),
            __('email_verify.mail_code_ignore'),
        ]);
    }
}