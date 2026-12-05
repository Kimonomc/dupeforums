<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\__;
use App\Models\Notification;

class NotificationController extends Controller
{
    /** 通知列表 */
    public function index(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $userId = Auth::id();
        $model = new Notification();
        $notifications = $model->forUser($userId, 50);
        $unreadCount = $model->unreadCount($userId);

        return $this->view('notifications/index', [
            'title' => __('notification.title'),
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    /** 标记单条通知为已读 */
    public function read(int $id): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $notif = (new Notification())->find($id);
        if (!$notif) {
            return $this->abort(404, __('notification.not_found'));
        }
        if ((int)$notif['user_id'] !== Auth::id()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        if ($notif['read_at'] === null) {
            DB::execute("UPDATE notifications SET read_at = NOW() WHERE id = ?", [$id]);
        }

        if ($this->request->isAjax()) {
            return $this->json(['ok' => true]);
        }
        return $this->back();
    }

    /** 全部标记为已读 */
    public function readAll(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        DB::execute(
            "UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL",
            [Auth::id()]
        );
        Flash::success(__('notification.all_marked_read'));
        return $this->redirect('/notifications');
    }

    /** 删除单条通知（仅已读可删，或本人可删） */
    public function delete(int $id): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $notif = (new Notification())->find($id);
        if (!$notif) {
            return $this->abort(404, __('notification.not_found'));
        }
        if ((int)$notif['user_id'] !== Auth::id()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        DB::execute("DELETE FROM notifications WHERE id = ?", [$id]);
        Flash::success(__('notification.deleted'));
        return $this->back();
    }

    /** 删除当前用户全部已读通知 */
    public function clearRead(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $n = DB::execute(
            "DELETE FROM notifications WHERE user_id = ? AND read_at IS NOT NULL",
            [Auth::id()]
        );
        Flash::success(__('notification.cleared_read'));
        return $this->redirect('/notifications');
    }
}
