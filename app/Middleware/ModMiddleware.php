<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use function App\Core\login_url;

class ModMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            Flash::error(\App\Core\__('be.0245'));
            return Response::redirect(login_url());
        }
        // 管理员或全局版主直接通过
        if (Auth::isMod()) {
            return null;
        }
        // 检查用户是否是任意板块的指派版主
        $isBoardMod = (int)DB::scalar(
            "SELECT COUNT(*) FROM forum_moderators WHERE user_id=?",
            [Auth::id()]
        ) > 0;
        if (!$isBoardMod) {
            return (new Controller())->abort(403, \App\Core\__('be.0288'));
        }
        return null;
    }
}
