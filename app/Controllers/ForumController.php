<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{__, safe_exception_msg};
use App\Models\Forum;
use App\Models\ForumBoard;
use App\Models\Thread;
use App\Services\CaptchaService;
use App\Services\RateLimiter;
use App\Services\XpService;
use App\Services\SeoService;

class ForumController extends Controller
{
    /** 论坛首页：列出所有分区与板块 + 轮播图 + 推荐主题 */
    public function index(): Response
    {
        // SEO：论坛首页
        SeoService::forRoute('forums_index', [
            'title' => __('forum.title'),
            'description' => __('forum.seo_description'),
            'keywords' => __('forum.seo_keywords'),
        ]);
        SeoService::canonical('/forums');
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('nav.forums'), 'url' => '/forums'],
        ]);

        $forums = (new Forum())->allWithBoards();

        $carousels = DB::query(
            "SELECT id, title, label, description, image, link, link_text FROM forum_carousels WHERE is_active=1 ORDER BY sort_order, id"
        );
        // 回退判定：仅当 forum_carousels 表完全没有记录时才回退到设计稿内置 slide；
        // 表里有记录（哪怕全部停用）都要以表为准（此时前台不展示轮播图）。
        $carouselTableEmpty = empty($carousels)
            ? ((int)DB::scalar("SELECT COUNT(*) FROM forum_carousels") === 0)
            : false;

        $threadModel = new Thread();
        // 推荐内容：自动从热帖（推荐算法）选，不足时补充新帖
        $recommended = $threadModel->recommended(6);
        if (count($recommended) < 6) {
            $latest = $threadModel->latest(6 - count($recommended));
            // 去重
            $existIds = array_map(fn($r) => (int)$r['id'], $recommended);
            foreach ($latest as $l) {
                if (!in_array((int)$l['id'], $existIds, true)) {
                    $recommended[] = $l;
                }
            }
        }

        return $this->view('forums/index', [
            'title' => __('forum.title'),
            'forums' => $forums,
            'carousels' => $carousels,
            'carouselTableEmpty' => $carouselTableEmpty,
            'recommended' => $recommended,
        ]);
    }

    /** 版主管理面板：列出当前用户被指派为版主的板块与其主题 */
    public function moderatorPanel(): Response
    {
        if (!Auth::check()) {
            Flash::error(__('common.login_required'));
            return $this->redirect('/login');
        }
        $boardIds = Auth::moderatedBoardIds();
        $boards = [];
        if (!empty($boardIds)) {
            $placeholders = implode(',', array_fill(0, count($boardIds), '?'));
            $boards = DB::query(
                "SELECT b.*, f.name AS forum_name, f.slug AS forum_slug
                 FROM forum_boards b
                 JOIN forums f ON f.id = b.forum_id
                 WHERE b.id IN ({$placeholders})
                 ORDER BY b.sort_order",
                $boardIds
            );
            foreach ($boards as &$b) {
                $b['recent_threads'] = DB::query(
                    "SELECT t.id, t.title, t.slug, t.views, t.posts_count, t.is_sticky, t.is_locked, t.is_featured,
                            t.created_at, t.last_post_at, t.deleted_at,
                            u.username AS author_name
                     FROM threads t JOIN users u ON u.id = t.user_id
                     WHERE t.board_id = ?
                     ORDER BY t.is_sticky DESC, t.last_post_at DESC, t.created_at DESC
                     LIMIT 15",
                    [(int)$b['id']]
                );
            }
            unset($b);
        }
        return $this->view('forums/moderator_panel', [
            'title' => __('forum.mod_panel'),
            'boards' => $boards,
        ]);
    }

    /** 板块详情：分页展示该板块下的主题 */
    public function board(string $slug): Response
    {
        $board = (new ForumBoard())->findBySlug($slug);
        if (!$board) {
            return $this->abort(404, __('forum.board_not_found'));
        }

        // SEO：板块页
        $desc = $board['description'] ?: __('forum.board_seo_description', ['name' => $board['name']]);
        SeoService::forEntity('forum_board', $slug, [
            'title' => __('forum.board_title', ['name' => $board['name']]),
            'description' => SeoService::textSummary($desc, 160),
            'keywords' => __('forum.board_seo_keywords', ['name' => $board['name']]),
            'canonical' => '/forums/boards/' . $slug,
        ]);
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('nav.forums'), 'url' => '/forums'],
            ['name' => $board['name'], 'url' => '/forums/boards/' . $slug],
        ]);

        $page = max(1, (int)$this->request->query('page', 1));
        $result = (new ForumBoard())->threads((int)$board['id'], $page, 20);

        // 当前用户是否已关注该板块（用于渲染关注按钮）
        $isFollowingBoard = Auth::check()
            && (int)DB::scalar(
                "SELECT COUNT(*) FROM board_follows WHERE board_id=? AND user_id=?",
                [(int)$board['id'], Auth::id()]
            ) > 0;

        return $this->view('forums/board', [
            'title' => $board['name'],
            'board' => $board,
            'threads' => $result['data'],
            'page' => $result['page'],
            'totalPages' => $result['totalPages'],
            'total' => $result['total'],
            'isFollowingBoard' => $isFollowingBoard,
            'followingBoardCount' => (int)DB::scalar("SELECT COUNT(*) FROM board_follows WHERE board_id=?", [(int)$board['id']]),
        ]);
    }

    /** 关注板块（C 档订阅：板块新帖推送） */
    public function followBoard(string $slug): Response
    {
        if (!Auth::check()) {
            Flash::error(__('common.login_required'));
            return $this->redirect('/forums/boards/' . $slug);
        }
        $board = (new ForumBoard())->findBySlug($slug);
        if (!$board) {
            return $this->abort(404, __('forum.board_not_found'));
        }
        if (!RateLimiter::attempt(Auth::id(), 'follow_board')) {
            Flash::error(__('common.rate_limit', ['n' => RateLimiter::remaining(Auth::id(), 'follow_board')]));
            return $this->redirect('/forums/boards/' . $slug);
        }
        DB::execute(
            "INSERT IGNORE INTO board_follows (board_id, user_id, created_at) VALUES (?, ?, NOW())",
            [(int)$board['id'], Auth::id()]
        );
        Flash::success(__('forum.board_followed'));
        return $this->redirect('/forums/boards/' . $slug);
    }

    /** 取消关注板块 */
    public function unfollowBoard(string $slug): Response
    {
        if (!Auth::check()) {
            Flash::error(__('common.login_required'));
            return $this->redirect('/forums/boards/' . $slug);
        }
        $board = (new ForumBoard())->findBySlug($slug);
        if (!$board) {
            return $this->abort(404, __('forum.board_not_found'));
        }
        DB::execute(
            "DELETE FROM board_follows WHERE board_id=? AND user_id=?",
            [(int)$board['id'], Auth::id()]
        );
        Flash::success(__('forum.board_unfollowed'));
        return $this->redirect('/forums/boards/' . $slug);
    }

    /** 发新主题表单 */
    public function createThread(string $slug): Response
    {
        if (!Auth::check()) {
            Flash::error(__('common.login_required'));
            return $this->redirect('/login');
        }

        $board = (new ForumBoard())->findBySlug($slug);
        if (!$board) {
            return $this->abort(404, __('forum.board_not_found'));
        }

        return $this->view('forums/thread_form', [
            'title' => __('forum.new_thread_title'),
            'board' => $board,
            'captchaRequired' => CaptchaService::shouldShow('new_thread'),
        ]);
    }

    /** 保存新主题（含首帖，事务处理） */
    public function storeThread(string $slug): Response
    {
        if (!Auth::check()) {
            Flash::error(__('common.login_required'));
            return $this->redirect('/login');
        }

        $input = $this->request->input();

        // 验证码校验（低等级用户）
        if (CaptchaService::shouldShow('new_thread') && !CaptchaService::verify($input['captcha_token'] ?? null)) {
            Flash::error(__('common.captcha_required'));
            return $this->redirect('/forums/boards/' . $slug . '/new-thread');
        }

        // 冷却：60 秒内不能重复发主题
        if (!RateLimiter::attempt(Auth::id(), 'new_thread')) {
            $remain = RateLimiter::remaining(Auth::id(), 'new_thread');
            Flash::error(__('common.rate_limit', ['n' => $remain]));
            return $this->redirect('/forums/boards/' . $slug . '/new-thread');
        }

        $board = (new ForumBoard())->findBySlug($slug);
        if (!$board) {
            return $this->abort(404, __('forum.board_not_found'));
        }

        [$validated, $errors] = $this->validate($this->request->input(), [
            'title' => 'required|min:3|max:128',
            'body'  => 'required|min:1',
        ]);

        if (!empty($errors)) {
            Flash::error(implode('；', array_map(fn($m) => implode(',', $m), $errors)));
            return $this->redirect('/forums/boards/' . $slug . '/new-thread');
        }

        $title = trim($validated['title']);
        $body = \App\Core\sanitize_html(trim($validated['body']));
        // slug 生成：中文转拼音（SEO 友好），英文/数字保留，附加随机后缀防冲突
        $slugBase = \App\Core\resource_slug_normalize($title);
        if ($slugBase === '') {
            $slugBase = 'thread';
        }
        $threadSlug = $slugBase . '-' . substr(bin2hex(random_bytes(3)), 0, 6);

        DB::begin();
        try {
            $now = date('Y-m-d H:i:s');
            $threadId = DB::insert(
                "INSERT INTO threads (board_id, user_id, title, slug, views, posts_count, is_sticky, is_locked, is_featured, last_post_at, last_post_user_id)
                 VALUES (?, ?, ?, ?, 0, 0, 0, 0, 0, ?, ?)",
                [(int)$board['id'], Auth::id(), $title, $threadSlug, $now, Auth::id()]
            );

            $postId = DB::insert(
                "INSERT INTO posts (thread_id, user_id, parent_id, body, is_first, likes)
                 VALUES (?, ?, NULL, ?, 1, 0)",
                [$threadId, Auth::id(), $body]
            );

            DB::execute(
                "UPDATE forum_boards SET topics_count = topics_count + 1, posts_count = posts_count + 1 WHERE id = ?",
                [(int)$board['id']]
            );

            DB::execute(
                "UPDATE threads SET posts_count = posts_count + 1, last_post_at = ?, last_post_user_id = ? WHERE id = ?",
                [$now, Auth::id(), $threadId]
            );

            DB::execute(
                "UPDATE users SET posts_count = posts_count + 1 WHERE id = ?",
                [Auth::id()]
            );

            // 处理附件价格
            $attPrices = $input['att_price'] ?? [];
            $attCurrencies = $input['att_currency'] ?? [];
            $attIsFree = $input['att_free'] ?? [];

            // 处理附件上传（最多 5 个，每个最大 2M）
            $files = $this->request->file('attachments');
            if ($files && isset($files['name']) && is_array($files['name'])) {
                // 将 $_FILES 多文件结构转换为逐文件数组
                $normalized = [];
                $count = count($files['name']);
                for ($i = 0; $i < $count; $i++) {
                    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    $normalized[] = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i] ?? '',
                        'tmp_name' => $files['tmp_name'][$i] ?? '',
                        'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $files['size'][$i] ?? 0,
                    ];
                }
                $files = $normalized;
            } elseif ($files && isset($files['name']) && $files['name'] !== '') {
                // 单文件归一化（且文件名不为空）
                $files = [$files];
            } else {
                $files = [];
            }
            if (!empty($files)) {
                $attached = 0;
                foreach ($files as $idx => $f) {
                    if ($attached >= 5) break;
                    if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    $res = \App\Services\UploadService::uploadPostAttachment($f);
                    if (!$res['ok']) {
                        Flash::error(__('forum.attachment_upload_failed', ['name' => $f['name'] ?? '', 'error' => $res['error']]));
                        continue;
                    }

                    $isFree = isset($attIsFree[$idx]) ? 1 : 0;
                    $currency = ($attCurrencies[$idx] ?? 'gold') === 'iron' ? 'iron' : 'gold';
                    $price = $isFree ? 0 : max(0, (float)($attPrices[$idx] ?? 0));
                    if (!$isFree && $price <= 0) {
                        $isFree = 1;
                    }

                    DB::insert(
                        "INSERT INTO post_attachments (post_id, user_id, filename, file_path, file_size, mime_type, is_free, price, currency)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [$postId, Auth::id(), $res['filename'], $res['path'], $res['size'], $res['mime'], $isFree, $price, $currency]
                    );
                    $attached++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('forum.publish_failed')));
            return $this->redirect('/forums/boards/' . $slug . '/new-thread');
        }

        XpService::awardWithDailyLimit(Auth::id(), 5, 'new_thread', 25, $threadId);

        // 触发徽章检查
        \App\Services\BadgeService::check(Auth::id());

        // B 档 · @提及通知：解析主题正文里的 @用户名，提醒被提及者（排除作者本人）
        $mentionIds = [];
        $plainBody = trim((string)strip_tags($body));
        if (preg_match_all('/@([A-Za-z0-9_\x{4e00}-\x{9fa5}]{1,32})/u', $plainBody, $m)) {
            foreach (array_unique($m[1]) as $uname) {
                $uid = (int)DB::scalar(
                    "SELECT id FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1",
                    [$uname]
                );
                if ($uid > 0 && $uid !== Auth::id()) $mentionIds[$uid] = $uname;
            }
        }
        $authName = Auth::user()['username'] ?? '';
        foreach ($mentionIds as $mid => $mname) {
            \App\Services\NotificationService::notify((int)$mid, 'mention', [
                'thread_id'        => $threadId,
                'thread_title'     => $title,
                'post_id'          => $postId,
                'mention_username' => $mname,
                'from_username'    => $authName,
            ]);
        }

        // C 档 · 关注用户新帖：通知发布者的所有粉丝（排除发布者自己）
        $followerIds = DB::query(
            "SELECT follower_id FROM user_follows WHERE followee_id = ? AND follower_id <> ?",
            [Auth::id(), Auth::id()]
        );
        foreach ($followerIds as $fRow) {
            \App\Services\NotificationService::notify((int)$fRow['follower_id'], 'follow_new_thread', [
                'thread_id'    => $threadId,
                'thread_title' => $title,
                'board_id'     => (int)$board['id'],
                'board_name'   => $board['name'] ?? '',
                'author_name'  => $authName,
                'message'      => __('notification.follow_new_thread_msg', ['name' => $authName, 'title' => $title]),
            ]);
        }

        // C 档 · 关注板块新帖：通知所有关注该板块的用户（排除发布者自己）
        $boardFollowerIds = DB::query(
            "SELECT user_id FROM board_follows WHERE board_id = ? AND user_id <> ?",
            [(int)$board['id'], Auth::id()]
        );
        foreach ($boardFollowerIds as $bfRow) {
            \App\Services\NotificationService::notify((int)$bfRow['user_id'], 'board_new_thread', [
                'thread_id'    => $threadId,
                'thread_title' => $title,
                'board_id'     => (int)$board['id'],
                'board_name'   => $board['name'] ?? '',
                'author_name'  => $authName,
                'message'      => __('notification.board_new_thread_msg', ['board' => $board['name'] ?? '', 'title' => $title]),
            ]);
        }

        Flash::success(__('forum.thread_published'));
        return $this->redirect('/forums/threads/' . $threadId);
    }
}
