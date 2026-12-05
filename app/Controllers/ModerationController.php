<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\__;
use App\Models\ModerationQueue;
use App\Services\RateLimiter;

class ModerationController extends Controller
{
    /** 提交举报 */
    public function report(): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));

        // 冷却：重复举报防恶意消耗审核资源（管理员无限制，其他用户统一 30 秒）
        if (!RateLimiter::attempt(Auth::id(), 'moderation_report')) {
            $remain = RateLimiter::remaining(Auth::id(), 'moderation_report');
            Flash::error(__('error.rate_limit_seconds', ['seconds' => $remain]));
            return $this->back();
        }

        $itemType = $this->request->input('item_type', '');
        $itemId = (int)$this->request->input('item_id', 0);
        $reason = trim($this->request->input('reason', ''));

        if (!in_array($itemType, ['resource','thread','post','review'], true)) {
            Flash::error(__('moderation.invalid_type'));
            return $this->back();
        }
        if ($itemId <= 0) {
            Flash::error(__('moderation.invalid_target'));
            return $this->back();
        }

        // INSERT IGNORE 处理唯一键 (item_type, item_id, status)
        DB::insert(
            "INSERT IGNORE INTO moderation_queue (item_type, item_id, reason, reporter_id, status)
             VALUES (?, ?, ?, ?, 'pending')",
            [$itemType, $itemId, $reason ?: null, Auth::id()]
        );

        Flash::success(__('moderation.report_submitted'));
        return $this->back();
    }
}
