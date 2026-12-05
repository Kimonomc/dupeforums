<?php
namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * 邮件发送服务（基于 PHPMailer + QQ 邮箱 SMTP）。
 * 配置来自 .env：MAIL_HOST / MAIL_PORT / MAIL_SECURE / MAIL_USER / MAIL_PASS / MAIL_FROM / MAIL_FROM_NAME
 */
class MailService
{
    /** 是否已配置邮件发送 */
    public static function enabled(): bool
    {
        return trim((string)env('MAIL_HOST', '')) !== ''
            && trim((string)env('MAIL_USER', '')) !== ''
            && trim((string)env('MAIL_PASS', '')) !== '';
    }

    /**
     * 发送 HTML 邮件。
     * @return array{ok:bool,error:string} error: '' | 'invalid_email' | 'send_failed'
     */
    public static function send(string $to, string $toName, string $subject, string $html, string $text = ''): array
    {
        if (!self::enabled()) {
            error_log('[Mail] 未配置 MAIL_* 环境变量，跳过发送');
            return ['ok' => false, 'error' => 'send_failed'];
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = (string)env('MAIL_HOST');
            $mail->SMTPAuth = true;
            $mail->Username = (string)env('MAIL_USER');
            $mail->Password = (string)env('MAIL_PASS');
            $secure = strtolower(trim((string)env('MAIL_SECURE', 'ssl')));
            $mail->SMTPSecure = $secure === 'tls'
                ? PHPMailer::ENCRYPTION_STARTTLS
                : PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = (int)(env('MAIL_PORT') ?: 465);
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->Timeout = 15;
            $mail->SMTPDebug = 0;

            $from = trim((string)(env('MAIL_FROM') ?: env('MAIL_USER')));
            $mail->setFrom($from, (string)(env('MAIL_FROM_NAME') ?: env('APP_NAME', 'DupeForums')));
            $mail->addAddress($to, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text !== ''
                ? $text
                : trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br />', '</p>', '</div>'], "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $mail->send();
            return ['ok' => true, 'error' => ''];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            error_log('[Mail] 发送失败（to=' . preg_replace('/^(.{2}).*(@.*)$/', '$1***$2', $to) . '）：' . $msg);
            // SMTP 550/551/553/554 类错误：邮箱不存在、域名不存在、收件人被拒绝
            if (preg_match('/(550|551|553|554|user not found|no such user|invalid recipient|mailbox not|does not exist|address rejected)/i', $msg)) {
                return ['ok' => false, 'error' => 'invalid_email'];
            }
            return ['ok' => false, 'error' => 'send_failed'];
        }
    }
}