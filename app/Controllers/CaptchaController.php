<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Services\AuthServerClient;

/**
 * 验证码入口：题目生成/判定/签发 token 全部由 authserver 处理。
 * 主站只做同源代理，避免验证码答案进入主站 session。
 */
class CaptchaController extends Controller
{
    public function generate(): Response
    {
        // 浏览器绑定 cookie：兼容运营商 CGNAT 出口 IP 轮换，替代严格 IP 绑定
        $uid = (string)($_COOKIE['df_captcha_uid'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $uid)) {
            $uid = bin2hex(random_bytes(16));
            setcookie('df_captcha_uid', $uid, [
                'expires' => time() + 2592000,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['df_captcha_uid'] = $uid;
        }
        [$status, $body] = AuthServerClient::postRaw('/api/captcha/generate', [], 10);
        return $this->jsonRaw($status, $body);
    }

    public function verify(): Response
    {
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) {
            return Response::json(['success' => false, 'error' => 'Invalid input']);
        }
        [$status, $body] = AuthServerClient::postRaw('/api/captcha/verify', $input, 10);
        return $this->jsonRaw($status, $body);
    }

    private function jsonRaw(int $status, string $body): Response
    {
        return (new Response())
            ->setStatus($status)
            ->setHeader('Content-Type', 'application/json; charset=utf-8')
            ->setContent($body);
    }
}
