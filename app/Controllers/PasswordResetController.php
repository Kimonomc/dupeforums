<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Response;
use App\Services\CaptchaService;
use App\Services\IpLocationService;
use App\Services\PasswordResetService;
use App\Services\RateLimiter;

/**
 * 忘记密码 / 重置密码。
 * GET  /forgot-password          申请页
 * POST /forgot-password          发送重置邮件
 * GET  /reset-password/{token}   设置新密码
 * POST /reset-password           提交新密码
 */
class PasswordResetController extends Controller
{
    public function showRequest(): Response
    {
        if (Auth::check()) {
            return $this->redirect('/settings');
        }
        return $this->view('auth/forgot_password', [
            'title'  => \App\Core\__('be.0146'),
            'errors' => [],
            'old'    => [],
            'sent'   => false,
        ]);
    }

    public function send(): Response
    {
        if (Auth::check()) {
            return $this->redirect('/settings');
        }
        $input = $this->request->input();
        $ip = IpLocationService::clientIp();
        $email = trim((string)($input['email'] ?? ''));

        // 发信接口始终要求人机验证，避免被用于邮件轰炸
        if (!CaptchaService::verify($input['captcha_token'] ?? null)) {
            return $this->view('auth/forgot_password', [
                'title'  => \App\Core\__('be.0146'),
                'errors' => ['captcha_token' => [\App\Core\__('be.0243')]],
                'old'    => ['email' => $email],
                'sent'   => false,
            ])->setStatus(422);
        }

        if (RateLimiter::ipAttemptCount($ip, 'password_reset', PasswordResetService::IP_WINDOW) >= PasswordResetService::IP_MAX) {
            return $this->view('auth/forgot_password', [
                'title'  => \App\Core\__('be.0146'),
                'errors' => ['email' => [\App\Core\__('be.0198')]],
                'old'    => ['email' => $email],
                'sent'   => false,
            ])->setStatus(429);
        }
        RateLimiter::recordIpAttempt($ip, 'password_reset', '', true);

        PasswordResetService::request(
            $email,
            $ip,
            (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
        );

        // 无论邮箱是否存在都展示同一提示，避免账号枚举
        return $this->view('auth/forgot_password', [
            'title'  => \App\Core\__('be.0146'),
            'errors' => [],
            'old'    => ['email' => $email],
            'sent'   => true,
        ]);
    }

    public function showReset(string $token): Response
    {
        $row = PasswordResetService::findByToken($token);
        if (!$row) {
            return $this->invalidTokenView();
        }
        return $this->view('auth/reset_password', [
            'title'  => \App\Core\__('be.0275'),
            'errors' => [],
            'token'  => $token,
            'valid'  => true,
            'email'  => $this->maskEmail((string)$row['email']),
        ]);
    }

    public function reset(): Response
    {
        $input = $this->request->input();
        $token = trim((string)($input['token'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $confirm = (string)($input['password_confirmation'] ?? '');

        $result = PasswordResetService::reset(
            $token,
            $password,
            $confirm,
            IpLocationService::clientIp()
        );

        if ($result['ok']) {
            Csrf::regenerate();
            Flash::success(\App\Core\__('be.0118'));
            return $this->redirect('/login');
        }

        if ($result['error'] === 'invalid_token') {
            return $this->invalidTokenView();
        }

        $row = PasswordResetService::findByToken($token);
        $message = match ($result['error']) {
            'mismatch'          => \App\Core\__('be.0043'),
            'length'            => \App\Core\__('be.0121'),
            'digits_only'       => \App\Core\__('be.0116'),
            'too_common'        => \App\Core\__('be.0119'),
            'contains_username' => \App\Core\__('be.0117'),
            'same_password'     => \App\Core\__('be.0172'),
            default             => \App\Core\__('be.0120'),
        };

        return $this->view('auth/reset_password', [
            'title'  => \App\Core\__('be.0275'),
            'errors' => ['password' => [$message]],
            'token'  => $token,
            'valid'  => true,
            'email'  => $row ? $this->maskEmail((string)$row['email']) : '',
        ])->setStatus(422);
    }

    private function invalidTokenView(): Response
    {
        return $this->view('auth/reset_password', [
            'title'  => \App\Core\__('be.0275'),
            'errors' => [],
            'token'  => '',
            'valid'  => false,
            'email'  => '',
        ])->setStatus(410);
    }

    /** 7****@qq.com */
    private function maskEmail(string $email): string
    {
        $at = strpos($email, '@');
        if ($at === false) {
            return $email;
        }
        $name = substr($email, 0, $at);
        $domain = substr($email, $at);
        if (mb_strlen($name) <= 2) {
            return mb_substr($name, 0, 1) . '***' . $domain;
        }
        return mb_substr($name, 0, 1) . '****' . mb_substr($name, -1) . $domain;
    }
}
