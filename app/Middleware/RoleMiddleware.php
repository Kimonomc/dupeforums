<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;

/**
 * 中间件统一接口：handle(Request): ?Response
 * 返回 Response 则中断后续；返回 null 则继续。
 */

class ModMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            Flash::error(\App\Core\__('be.0245'));
            return Response::redirect('/login');
        }
        if (!Auth::isMod()) {
            return (new Controller())->abort(403, \App\Core\__('be.0288'));
        }
        return null;
    }
}

class AdminMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            Flash::error(\App\Core\__('be.0245'));
            return Response::redirect('/login');
        }
        if (!Auth::isAdmin()) {
            return (new Controller())->abort(403, \App\Core\__('be.0289'));
        }
        return null;
    }
}

