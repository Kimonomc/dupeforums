<?php
namespace App\Controllers;

use App\Core\ApiAuth;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\__;

/**
 * 个人设置页的「API 令牌」管理：生成 / 撤销。
 *
 * 令牌明文仅在生成时通过 Flash 展示一次，之后数据库里只有 sha256 摘要，无法再次查看。
 */
class ApiTokenController extends Controller
{
    /** 可选有效期（天） */
    private const TTL_OPTIONS = [30, 90, 365];

    /** POST /settings/api-tokens  生成令牌 */
    public function store(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = (int)Auth::id();
        $in  = $this->request->input();

        if (ApiAuth::activeCount($uid) >= ApiAuth::MAX_TOKENS) {
            Flash::error(__('api.err_limit', ['n' => ApiAuth::MAX_TOKENS]));
            return $this->redirect('/settings');
        }

        $name = mb_substr(trim((string)($in['name'] ?? '')), 0, 64);
        if ($name === '') {
            Flash::error(__('api.err_name'));
            return $this->redirect('/settings');
        }

        // 权限范围：必须显式勾选至少一项，避免误建令牌
        $raw = $in['scopes'] ?? [];
        if (!is_array($raw)) $raw = [$raw];
        $raw = array_filter(array_map(fn($v) => trim((string)$v), $raw), fn($v) => $v !== '');
        if (!$raw) {
            Flash::error(__('api.err_scopes'));
            return $this->redirect('/settings');
        }
        $scopes = ApiAuth::normalizeScopes($raw);

        $ttl = (int)($in['ttl'] ?? self::TTL_OPTIONS[0]);
        if (!in_array($ttl, self::TTL_OPTIONS, true)) $ttl = self::TTL_OPTIONS[0];

        $issued = ApiAuth::issue($uid, $name, $scopes, $ttl);
        // 明文只展示一次：settings 视图读取该 flash 后即销毁，不会作为普通提示重复出现
        Flash::set('api_new_token', [
            'token'      => $issued['token'],
            'name'       => $name,
            'scopes'     => $issued['scopes'],
            'expires_at' => $issued['expires_at'],
        ]);

        return $this->redirect('/settings');
    }

    /** POST /settings/api-tokens/{id}/revoke  撤销令牌 */
    public function revoke(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');

        if (ApiAuth::revokeToken($id, (int)Auth::id())) {
            Flash::success(__('api.revoked'));
        } else {
            Flash::error(__('api.err_not_found'));
        }
        return $this->redirect('/settings');
    }
}