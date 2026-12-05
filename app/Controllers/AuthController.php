<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Response;
use App\Services\AuthServerClient;
use function App\Core\{__, safe_redirect_target};

/**
 * 注册 / 登录 / 邮箱发码的站内入口。
 * 业务逻辑（地区、限流、验证码、邮箱码、密码、反作弊、登录审计）全部转交 authserver，
 * 主站只负责渲染视图、保存本站 session 与 CSRF。
 */
class AuthController extends Controller
{
    public function showRegister(): Response
    {
        if (Auth::check()) {
            return $this->redirect('/');
        }
        $check = AuthServerClient::post('/api/region-check', [], 8);
        if (($check['ok'] ?? false) && !($check['allowed'] ?? false)) {
            return $this->registerRegionBlocked((array)($check['region'] ?? []));
        }
        return $this->view('auth/register', [
            'title' => __('auth.register_title'),
            'errors' => [],
            'old' => [],
        ]);
    }

    private function registerRegionBlocked(array $region): Response
    {
        return $this->view('auth/register_blocked', [
            'title' => \App\Core\__('be.0177'),
            'country' => (string)($region['country'] ?? ''),
            'known' => (bool)($region['known'] ?? false),
        ])->setStatus(403);
    }

    public function register(): Response
    {
        $input = $this->request->input();
        $res = AuthServerClient::post('/api/register', $input, 45);

        if (($res['code'] ?? '') === 'region_blocked') {
            return $this->registerRegionBlocked((array)($res['region'] ?? []));
        }

        if (($res['ok'] ?? false) && !empty($res['user_id'])) {
            Auth::login((int)$res['user_id']);
            Flash::success(__('auth.register_success'));
            return $this->redirect(safe_redirect_target($input['redirect'] ?? null));
        }

        $errors = is_array($res['errors'] ?? null) ? $res['errors'] : [];
        if (!$errors) {
            $errors = ['username' => [\App\Core\__('be.0218')]];
        }
        $status = (int)($res['_status'] ?? $res['status'] ?? 422);
        return $this->view('auth/register', [
            'title' => __('auth.register_title'),
            'errors' => $errors,
            'old' => $input,
        ])->setStatus($status >= 400 && $status < 600 ? $status : 422);
    }

    /** 注册邮箱验证码：GET /register/send-code */
    public function sendRegisterCode(): Response
    {
        $email = strtolower(trim((string)$this->request->query('email', '')));
        [$status, $body] = AuthServerClient::postRaw('/api/register/send-code', ['email' => $email], 25);
        return (new Response())
            ->setStatus($status)
            ->setHeader('Content-Type', 'application/json; charset=utf-8')
            ->setContent($body);
    }

    public function showLogin(): Response
    {
        if (Auth::check()) {
            return $this->redirect('/');
        }
        $ctx = AuthServerClient::post('/api/login/context', [], 5);
        return $this->view('auth/login', [
            'title' => __('auth.login_title'),
            'errors' => [],
            'old' => [],
            'captchaRequired' => (bool)($ctx['captchaRequired'] ?? false),
        ]);
    }

    public function login(): Response
    {
        $input = $this->request->input();
        $res = AuthServerClient::post('/api/login', $input, 30);

        if (($res['ok'] ?? false) && !empty($res['user_id'])) {
            Auth::login((int)$res['user_id']);
            Csrf::regenerate();
            Flash::success(__('auth.login_success'));
            if ((int)($res['purchase_banned'] ?? 0) === 1) {
                $reason = trim((string)($res['purchase_ban_reason'] ?? ''));
                Flash::error(\App\Core\__('be.0157') . ($reason !== '' ? \App\Core\__('be.0090') . $reason : ''));
            }
            return $this->redirect(safe_redirect_target($input['redirect'] ?? null));
        }

        $errors = is_array($res['errors'] ?? null) ? $res['errors'] : [];
        if (!$errors) {
            $errors = ['identifier' => [\App\Core\__('be.0218')]];
        }
        $status = (int)($res['_status'] ?? $res['status'] ?? 422);
        return $this->view('auth/login', [
            'title' => __('auth.login_title'),
            'errors' => $errors,
            'old' => $input,
            'captchaRequired' => (bool)($res['captchaRequired'] ?? false),
        ])->setStatus($status >= 400 && $status < 600 ? $status : 422);
    }

    public function logout(): Response
    {
        Auth::logout();
        Csrf::regenerate();
        Flash::info(__('auth.logged_out'));
        return $this->redirect('/');
    }
}
