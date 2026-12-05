<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\__;
use App\Models\MessageThread;
use App\Services\CaptchaService;
use App\Services\NotificationService;
use App\Services\RateLimiter;

class MessageController extends Controller
{
    /** 私信会话列表 */
    public function index(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $threads = (new MessageThread())->forUser(Auth::id());
        $drafts = DB::query(
            "SELECT * FROM message_drafts WHERE user_id=? ORDER BY updated_at DESC LIMIT 20",
            [Auth::id()]
        );

        return $this->view('messages/index', [
            'title' => __('message.title'),
            'threads' => $threads,
            'drafts' => $drafts,
            'captchaRequired' => CaptchaService::shouldShow('send_message'),
        ]);
    }

    /** 查看会话详情 */
    public function show(int $id): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $model = new MessageThread();
        $thread = $model->findWithParticipants($id, Auth::id());
        if (!$thread) {
            return $this->abort(404, __('message.not_found_view'));
        }
        $messages = $model->messages($id);
        $participants = $model->participants($id);

        // 标记已读
        $model->markRead($id, Auth::id());

        return $this->view('messages/show', [
            'title' => $thread['subject'],
            'thread' => $thread,
            'messages' => $messages,
            'participants' => $participants,
            'captchaRequired' => CaptchaService::shouldShow('reply_message'),
        ]);
    }

    /** 发起新会话表单 */
    public function create(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $to = $this->request->query('to', '');

        // 载入草稿（?draft=id）
        $draftId = (int)$this->request->query('draft', 0);
        $old = ['recipient' => $to, 'subject' => '', 'body' => '', 'draft_id' => 0];
        if ($draftId > 0) {
            $draft = DB::queryOne("SELECT * FROM message_drafts WHERE id=? AND user_id=?", [$draftId, Auth::id()]);
            if ($draft) {
                $old = [
                    'recipient' => (string)($draft['recipient'] ?? ''),
                    'subject' => (string)($draft['subject'] ?? ''),
                    'body' => (string)($draft['body'] ?? ''),
                    'draft_id' => (int)$draft['id'],
                ];
                $to = $old['recipient'];
            }
        }

        // 预选收件人资料（?to=username）
        $recipientUser = null;
        if ($to !== '') {
            $recipientUser = DB::queryOne(
                "SELECT id, username, avatar FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1",
                [$to]
            );
        }

        // 最近联系人（与当前用户有过会话的其他参与者）
        $contacts = DB::query(
            "SELECT u.id, u.username
             FROM message_thread_participants mine
             JOIN message_thread_participants other
               ON other.thread_id = mine.thread_id AND other.user_id <> mine.user_id
             JOIN users u ON u.id = other.user_id AND u.deleted_at IS NULL
             WHERE mine.user_id = ?
             GROUP BY u.id, u.username
             ORDER BY MAX(other.thread_id) DESC
             LIMIT 5",
            [Auth::id()]
        );

        return $this->view('messages/create', [
            'title' => __('message.send'),
            'old' => $old,
            'contacts' => $contacts,
            'recipientUser' => $recipientUser,
            'captchaRequired' => CaptchaService::shouldShow('send_message'),
        ]);
    }

    /** 保存私信草稿 */
    public function saveDraft(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $input = $this->request->input();
        $recipient = trim((string)($input['recipient'] ?? ''));
        $subject = trim((string)($input['subject'] ?? ''));
        $body = trim((string)($input['body'] ?? ''));
        $draftId = (int)($input['draft_id'] ?? 0);

        if ($recipient === '' && $subject === '' && $body === '') {
            Flash::error(__('message.draft_empty'));
            return $this->redirect('/messages/create');
        }
        if (mb_strlen($subject) > 190) { $subject = mb_substr($subject, 0, 190); }

        if ($draftId > 0 && DB::scalar("SELECT 1 FROM message_drafts WHERE id=? AND user_id=?", [$draftId, Auth::id()])) {
            DB::execute(
                "UPDATE message_drafts SET recipient=?, subject=?, body=?, updated_at=NOW() WHERE id=? AND user_id=?",
                [$recipient !== '' ? $recipient : null, $subject !== '' ? $subject : null, $body, $draftId, Auth::id()]
            );
        } else {
            DB::insert(
                "INSERT INTO message_drafts (user_id, recipient, subject, body) VALUES (?, ?, ?, ?)",
                [Auth::id(), $recipient !== '' ? $recipient : null, $subject !== '' ? $subject : null, $body]
            );
        }
        Flash::success(__('message.draft_saved'));
        return $this->redirect('/messages');
    }

    /** 删除私信草稿 */
    public function deleteDraft(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        DB::execute("DELETE FROM message_drafts WHERE id=? AND user_id=?", [$id, Auth::id()]);
        Flash::success(__('message.draft_deleted'));
        return $this->redirect('/messages');
    }

    /** 发送新私信 */
    public function store(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        // 冷却：60 秒内不能重复发起新会话
        if (!RateLimiter::attempt(Auth::id(), 'send_message')) {
            $remain = RateLimiter::remaining(Auth::id(), 'send_message');
            Flash::error(__('common.rate_limit', ['n' => $remain]));
            return $this->redirect('/messages/create');
        }
        $input = $this->request->input();

        // 验证码校验（低等级用户）
        if (CaptchaService::shouldShow('send_message') && !CaptchaService::verify($input['captcha_token'] ?? null)) {
            Flash::error(__('common.captcha_required'));
            return $this->redirect('/messages/create');
        }

        $recipient = trim($input['recipient'] ?? '');
        $subject = trim($input['subject'] ?? '');
        $body = trim($input['body'] ?? '');

        if ($body === '') {
            Flash::error(__('message.content_empty'));
            return $this->redirect('/messages/create');
        }
        if ($recipient === '') {
            Flash::error(__('message.recipient_required'));
            return $this->redirect('/messages/create');
        }
        if ($subject === '') {
            $subject = __('message.no_subject');
        }

        // 按用户名查找收件人
        $recipientUser = DB::queryOne(
            "SELECT id, username FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1",
            [$recipient]
        );
        if (!$recipientUser) {
            Flash::error(__('message.recipient_not_found'));
            return $this->redirect('/messages/create');
        }
        if ((int)$recipientUser['id'] === Auth::id()) {
            Flash::error(__('message.cannot_self'));
            return $this->redirect('/messages/create');
        }

        DB::begin();
        try {
            $threadId = DB::insert(
                "INSERT INTO message_threads (subject) VALUES (?)",
                [$subject]
            );
            DB::execute(
                "INSERT INTO message_thread_participants (thread_id, user_id) VALUES (?, ?), (?, ?)",
                [$threadId, Auth::id(), $threadId, (int)$recipientUser['id']]
            );
            DB::insert(
                "INSERT INTO messages (thread_id, sender_id, body) VALUES (?, ?, ?)",
                [$threadId, Auth::id(), $body]
            );
            DB::execute("UPDATE message_threads SET updated_at = NOW() WHERE id = ?", [$threadId]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(__('message.send_failed'));
            return $this->redirect('/messages/create');
        }

        // 通知收件人
        NotificationService::notify((int)$recipientUser['id'], 'new_message', [
            'thread_id' => $threadId,
            'subject' => $subject,
            'from_user_id' => Auth::id(),
            'from_username' => Auth::user()['username'] ?? '',
        ]);

        Flash::success(__('message.sent'));
        return $this->redirect('/messages/' . $threadId);
    }

    /** 回复会话 */
    public function reply(int $id): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        // 冷却：30 秒内不能重复回复
        if (!RateLimiter::attempt(Auth::id(), 'reply_message')) {
            $remain = RateLimiter::remaining(Auth::id(), 'reply_message');
            Flash::error(__('common.rate_limit', ['n' => $remain]));
            return $this->redirect('/messages/' . $id);
        }
        // 验证码校验（低等级用户）
        $input = $this->request->input();
        if (CaptchaService::shouldShow('reply_message') && !CaptchaService::verify($input['captcha_token'] ?? null)) {
            Flash::error(__('common.captcha_required'));
            return $this->redirect('/messages/' . $id);
        }
        $model = new MessageThread();
        $thread = $model->findWithParticipants($id, Auth::id());
        if (!$thread) {
            return $this->abort(404, __('message.not_found_reply'));
        }
        $body = trim($this->request->input('body', ''));
        if ($body === '') {
            Flash::error(__('message.reply_empty'));
            return $this->redirect('/messages/' . $id);
        }

        DB::insert(
            "INSERT INTO messages (thread_id, sender_id, body) VALUES (?, ?, ?)",
            [$id, Auth::id(), $body]
        );
        DB::execute("UPDATE message_threads SET updated_at = NOW() WHERE id = ?", [$id]);

        // 通知其他参与者
        $participants = $model->participants($id);
        $senderName = Auth::user()['username'] ?? '';
        foreach ($participants as $p) {
            if ((int)$p['id'] !== Auth::id()) {
                NotificationService::notify((int)$p['id'], 'new_message', [
                    'thread_id' => $id,
                    'subject' => $thread['subject'],
                    'from_user_id' => Auth::id(),
                    'from_username' => $senderName,
                ]);
            }
        }

        Flash::success(__('message.replied'));
        return $this->redirect('/messages/' . $id);
    }

    /** 删除单条私信内容（仅发送者可删，软删除 body） */
    public function deleteMessage(int $id): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        // 查消息（带 thread_id 以便重定向）
        $msg = DB::queryOne("SELECT * FROM messages WHERE id = ?", [$id]);
        if (!$msg) {
            return $this->abort(404, __('message.msg_not_found'));
        }
        // 仅发送者可删除自己的消息
        if ((int)$msg['sender_id'] !== Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('message.only_delete_own'));
        }
        // 软删除：清空内容并标记（保留 sender_id 以便 JOIN 显示发送者）
        DB::execute(
            "UPDATE messages SET body = '[此消息已删除]' WHERE id = ?",
            [$id]
        );
        Flash::success(__('message.deleted'));
        return $this->redirect('/messages/' . (int)$msg['thread_id']);
    }

    /** 删除整个会话（仅参与者可删，移除自己参与关系） */
    public function leave(int $id): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $model = new MessageThread();
        $thread = $model->findWithParticipants($id, Auth::id());
        if (!$thread) {
            return $this->abort(404, __('message.not_found_action'));
        }
        // 移除当前用户参与关系（会话对当前用户不可见）
        DB::execute(
            "DELETE FROM message_thread_participants WHERE thread_id = ? AND user_id = ?",
            [$id, Auth::id()]
        );
        Flash::success(__('message.conversation_deleted'));
        return $this->redirect('/messages');
    }
}
