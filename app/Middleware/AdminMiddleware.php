<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use function App\Core\login_url;

class AdminMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            Flash::error(\App\Core\__('be.0245'));
            return Response::redirect(login_url());
        }
        if (!Auth::isAdmin()) {
            return (new Controller())->abort(403, \App\Core\__('be.0289'));
        }
        return null;
    }
}
