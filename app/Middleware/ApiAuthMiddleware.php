<?php
namespace App\Middleware;

use App\Core\ApiAuth;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/**
 * API 鉴权中间件：校验 Authorization: Bearer <token>，失败返回 JSON 401（而不是跳登录页）。
 */
class ApiAuthMiddleware
{
    public function handle(Request $request): ?Response
    {
        $user = ApiAuth::authenticateFromRequest();
        if ($user === null) {
            return Response::json([
                'code'    => 401,
                'message' => \App\Core\__('be.0185'),
                'data'    => null,
            ], 401);
        }
        Auth::setApiUser($user);
        return null;
    }
}