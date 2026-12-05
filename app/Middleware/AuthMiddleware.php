<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use function App\Core\login_url;

class AuthMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            Flash::error(\App\Core\__('be.0245'));
            return Response::redirect(login_url());
        }
        return null;
    }
}
