<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{safe_exception_msg, url, thread_id_from_url, thread_slug_from_url, resource_slug_normalize, __};
use App\Models\Thread;
use App\Models\Post;
use App\Services\CaptchaService;
use App\Services\RateLimiter;
use App\Services\XpService;
use App\Services\IronService;
use App\Services\SeoService;

class ThreadController extends Controller
{
    /** 主题详情（支持 SEO 友好 URL：/forums/threads/{slug}.{id}，兼容旧 /forums/threads/{id}） */
    public function show(string $id): Response
    {
        // 解析 URL 段：兼容纯数字（旧链接）和 slug.id 格式
        $resolvedId = thread_id_from_url($id);
        if ($resolvedId <= 0) {
            return $this->abort(404, __('forum.thread_not_found'));
        }
        $urlSlug = thread_slug_from_url($id);

        $thread = (new Thread())->findDetail($resolvedId);
        if (!$thread) {
            return $this->abort(404, __('forum.thread_not_found'));
        }

        // 301 重定向到规范 URL（slug 不匹配或旧链接 /forums/threads/{id}）
        $canonicalSlug = resource_slug_normalize((string)($thread['slug'] ?? ''));
        $expectedUrlPath = '/forums/threads/' . ($canonicalSlug !== '' ? $canonicalSlug . '.' : '') . $resolvedId;
        if ($urlSlug !== $canonicalSlug) {
            $r2 = new Response();
            $r2->setStatus(301)->setHeader('Location', url($expectedUrlPath));
            return $r2;
        }

        $id = $resolvedId; // 后续代码使用解析后的 ID
        $canonicalPath = $expectedUrlPath;

        // SEO：帖子详情
        $firstBody = \App\Core\DB::scalar(
            "SELECT body FROM posts WHERE thread_id=? AND deleted_at IS NULL ORDER BY is_first DESC, created_at ASC LIMIT 1",
            [$id]
        ) ?: '';
        SeoService::forEntity('thread', $id, [
            'title' => $thread['title'] . ' - ' . __('forum.title'),
            'description' => SeoService::textSummary($firstBody, 155) ?: ($thread['title'] . ' - ' . __('forum.seo_discussion_suffix')),
            'keywords' => $thread['title'] . ',' . __('forum.seo_keywords_suffix') . ',' . ($thread['board_name'] ?? ''),
            'canonical' => $canonicalPath,
        ]);
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('nav.forums'), 'url' => '/forums'],
            ['name' => $thread['board_name'] ?? __('forum.board_label'), 'url' => '/forums/boards/' . ($thread['board_slug'] ?? '')],
            ['name' => $thread['title'], 'url' => $canonicalPath],
        ]);
        SeoService::jsonLd([
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            'headline' => $thread['title'],
            'url' => SeoService::absoluteUrl($canonicalPath),
            'datePublished' => date('c', strtotime($thread['created_at'])),
            'dateModified' => date('c', strtotime($thread['updated_at'] ?? $thread['created_at'])),
            'author' => ['@type' => 'Person', 'name' => $thread['author_name'] ?? ''],
            'interactionStatistic' => [
                '@type' => 'InteractionCounter',
                'interactionType' => 'https://schema.org/ReplyAction',
                'userInteractionCount' => (int)($thread['posts_count'] ?? 0),
            ],
        ]);

        (new Thread())->incrementViews($id);

        $page = max(1, (int)$this->request->query('page', 1));
        $result = (new Thread())->posts($id, $page, 15);

        $attachmentPurchased = [];
        if (Auth::check()) {
            $attIds = [];
            foreach ($result['data'] as $p) {
                if (!empty($p['attachments'])) {
                    foreach ($p['attachments'] as $a) {
                        $attIds[] = (int)$a['id'];
                    }
                }
            }
            if (!empty($attIds)) {
                $ph = implode(',', array_fill(0, count($attIds), '?'));
                $rows = DB::query(
                    "SELECT attachment_id FROM post_attachment_purchases WHERE buyer_id=? AND attachment_id IN ({$ph})",
                    array_merge([Auth::id()], $attIds)
                );
                foreach ($rows as $r) {
                    $attachmentPurchased[(int)$r['attachment_id']] = true;
                }
            }
        }

        // 规则手册板块（站务与公告 → 规则手册）：使用官方公告专用视图
        // 去除用户侧信息（头像、用户名、等级、金币等），突出正式文档排版
        $isAnnouncementBoard = ((int)($thread['board_id'] ?? 0) === 10)
            || (($thread['board_slug'] ?? '') === 'item-1782894148');
        if ($isAnnouncementBoard) {
            // 同板块其他公告：供「其他公告」列表与上一篇/下一篇使用
            $siblings = DB::query(
                "SELECT id, title, slug, views, created_at FROM threads
                 WHERE board_id = ? AND deleted_at IS NULL AND id <> ?
                 ORDER BY created_at ASC LIMIT 10",
                [(int)$thread['board_id'], $id]
            );
            return $this->view('forums/announcement', [
                'title' => $thread['title'],
                'thread' => $thread,
                'posts' => $result['data'],
                'attachmentPurchased' => $attachmentPurchased,
                'siblings' => $siblings,
            ]);
        }

        return $this->view('forums/thread', [
            'title' => $thread['title'],
            'thread' => $thread,
            'posts' => $result['data'],
            'page' => $result['page'],
            'totalPages' => $result['totalPages'],
            'total' => $result['total'],
            'captchaRequired' => CaptchaService::shouldShow('forum_reply'),
            'attachmentPurchased' => $attachmentPurchased,
        ]);
    }

    /** 回复主题（支持引用 parent_id、富文本、附件上传） */
    public function reply(int $id): Response
    {
        if (!Auth::check()) {
            Flash::error(__('error.login_required'));
            return $this->redirect('/login');
        }

        $thread = (new Thread())->find($id);
        if (!$thread) {
            return $this->abort(404, __('forum.thread_not_found'));
        }

        if ((int)$thread['is_locked'] === 1) {
            Flash::error(__('forum.thread_locked'));
            return $this->redirect('/forums/threads/' . $id);
        }

        // 冷却：30 秒内不能重复回复
        if (!RateLimiter::attempt(Auth::id(), 'forum_reply')) {
            $remain = RateLimiter::remaining(Auth::id(), 'forum_reply');
            Flash::error(__('error.rate_limit_seconds', ['seconds' => $remain]));
            return $this->redirect('/forums/threads/' . $id);
        }

        // 验证码校验（低等级用户）
        $input = $this->request->input();
        if (CaptchaService::shouldShow('forum_reply') && !CaptchaService::verify($input['captcha_token'] ?? null)) {
            Flash::error(__('forum.captcha_error'));
            return $this->redirect('/forums/threads/' . $id);
        }

        $body = trim($this->request->input('body', ''));
        if ($body === '') {
            Flash::error(__('forum.reply_empty'));
            return $this->redirect('/forums/threads/' . $id);
        }
        // 富文本净化
        $body = \App\Core\sanitize_html($body);

        // 引用目标：parent_id 必须属于当前主题
        $parentId = (int)($input['parent_id'] ?? 0);
        if ($parentId > 0) {
            $parent = DB::queryOne(
                "SELECT id FROM posts WHERE id=? AND thread_id=? AND deleted_at IS NULL",
                [$parentId, $id]
            );
            if (!$parent) {
                $parentId = 0;
            }
        }

        // 处理附件价格
        $attPrices = $input['att_price'] ?? [];
        $attCurrencies = $input['att_currency'] ?? [];
        $attIsFree = $input['att_free'] ?? [];

        $now = date('Y-m-d H:i:s');
        $postId = 0;
        $threadAuthorId = (int)$thread['user_id'];
        $quotedUserId = null;
        if ($parentId > 0) {
            $parentPost = DB::queryOne("SELECT user_id FROM posts WHERE id=?", [$parentId]);
            if ($parentPost && (int)$parentPost['user_id'] !== Auth::id()) {
                $quotedUserId = (int)$parentPost['user_id'];
            }
        }

        DB::begin();
        try {
            $postId = DB::insert(
                "INSERT INTO posts (thread_id, user_id, parent_id, body, is_first, likes)
                 VALUES (?, ?, ?, ?, 0, 0)",
                [$id, Auth::id(), $parentId > 0 ? $parentId : null, $body]
            );

            DB::execute(
                "UPDATE threads SET posts_count = posts_count + 1, last_post_at = ?, last_post_user_id = ? WHERE id = ?",
                [$now, Auth::id(), $id]
            );

            DB::execute(
                "UPDATE forum_boards SET posts_count = posts_count + 1 WHERE id = ?",
                [(int)$thread['board_id']]
            );

            DB::execute(
                "UPDATE users SET posts_count = posts_count + 1 WHERE id = ?",
                [Auth::id()]
            );

            // 处理附件上传（最多 5 个，每个最大 2M）
            $files = $this->request->file('attachments');
            if ($files && isset($files['name']) && is_array($files['name'])) {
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
            } elseif ($files && isset($files['name'])) {
                $files = [$files];
            }
            $uploadedAttachments = [];
            if (!empty($files)) {
                $attached = 0;
                foreach ($files as $idx => $f) {
                    if ($attached >= 5) break;
                    if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    $res = \App\Services\UploadService::uploadPostAttachment($f);
                    if (!$res['ok']) {
                        Flash::error(__('forum.attachment_upload_failed', ['name' => ($f['name'] ?? ''), 'error' => $res['error']]));
                        continue;
                    }

                    $isFree = isset($attIsFree[$idx]) ? 1 : 0;
                    $currency = ($attCurrencies[$idx] ?? 'gold') === 'iron' ? 'iron' : 'gold';
                    $price = $isFree ? 0 : max(0, (float)($attPrices[$idx] ?? 0));
                    if (!$isFree && $price <= 0) {
                        $isFree = 1;
                    }

                    $attId = DB::insert(
                        "INSERT INTO post_attachments (post_id, user_id, filename, file_path, file_size, mime_type, is_free, price, currency)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [$postId, Auth::id(), $res['filename'], $res['path'], $res['size'], $res['mime'], $isFree, $price, $currency]
                    );
                    $uploadedAttachments[] = $attId;
                    $attached++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('forum.reply_failed')));
            return $this->redirect('/forums/threads/' . $id);
        }

        // 事务提交后发送通知（避免事务内副作用导致隐式提交）
        // 1. 给主题作者发送回复通知（如果不是自己回复自己的主题）
        if ($threadAuthorId !== Auth::id()) {
            \App\Services\NotificationService::notify($threadAuthorId, 'thread_reply', [
                'thread_id' => $id,
                'thread_title' => $thread['title'],
                'reply_user_id' => Auth::id(),
                'reply_username' => Auth::user()['username'],
                'post_id' => $postId,
            ]);
        }
        // 2. 给被引用者发送引用通知（如果有引用且不是自己引用自己的帖子）
        if ($quotedUserId !== null) {
            \App\Services\NotificationService::notify($quotedUserId, 'post_quote', [
                'thread_id' => $id,
                'thread_title' => $thread['title'],
                'quote_user_id' => Auth::id(),
                'quote_username' => Auth::user()['username'],
                'quote_post_id' => $postId,
                'original_post_id' => $parentId,
            ]);
        }
        // 3. @提及通知（B 档）：解析回复正文里的 @用户名，提醒被提及者（排除作者本人）
        $mentionIds = [];
        $plainText = trim((string)strip_tags($body));
        if (preg_match_all('/@([A-Za-z0-9_\x{4e00}-\x{9fa5}]{1,32})/u', $plainText, $m)) {
            foreach (array_unique($m[1]) as $uname) {
                $uid = (int)DB::scalar(
                    "SELECT id FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1",
                    [$uname]
                );
                if ($uid > 0 && $uid !== Auth::id()) $mentionIds[$uid] = $uname;
            }
        }
        $replyUsername = Auth::user()['username'];
        foreach ($mentionIds as $mid => $mname) {
            \App\Services\NotificationService::notify((int)$mid, 'mention', [
                'thread_id' => $id,
                'thread_title' => $thread['title'],
                'post_id' => $postId,
                'mention_username' => $mname,
                'from_username' => $replyUsername,
            ]);
        }

        XpService::awardWithDailyLimit(Auth::id(), 5, 'forum_reply', 25, $postId);

        // 检查是否触发徽章
        \App\Services\BadgeService::check(Auth::id());

        Flash::success(__('forum.reply_posted'));

        // 跳转到最后一页
        $perPage = 15;
        $postsCount = (int)DB::scalar(
            "SELECT posts_count FROM threads WHERE id = ?",
            [$id]
        );
        $lastPage = max(1, (int)ceil($postsCount / $perPage));
        return $this->redirect('/forums/threads/' . $id . '?page=' . $lastPage);
    }

    /** 切换喜欢帖子（点赞/取消） */
    public function like(int $id): Response
    {
        if (!Auth::check()) {
            Flash::error(__('error.login_required'));
            return $this->redirect('/login');
        }

        $post = (new Post())->find($id);
        if (!$post) {
            return $this->abort(404, __('forum.post_not_found'));
        }

        // 不能给自己的帖子点赞
        if ((int)$post['user_id'] === Auth::id()) {
            Flash::error(__('forum.cannot_like_own'));
            return $this->back();
        }

        $exists = (int)DB::scalar(
            "SELECT COUNT(*) FROM post_likes WHERE user_id=? AND post_id=?",
            [Auth::id(), $id]
        );

        XpService::ensureTableExists();

        DB::begin();
        try {
            if ($exists > 0) {
                DB::execute(
                    "DELETE FROM post_likes WHERE user_id=? AND post_id=?",
                    [Auth::id(), $id]
                );
                DB::execute(
                    "UPDATE posts SET likes = GREATEST(likes - 1, 0) WHERE id=?",
                    [$id]
                );
                $liked = false;
            } else {
                DB::insert(
                    "INSERT IGNORE INTO post_likes (user_id, post_id) VALUES (?, ?)",
                    [Auth::id(), $id]
                );
                DB::execute(
                    "UPDATE posts SET likes = likes + 1 WHERE id=?",
                    [$id]
                );
                $liked = true;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('flash.error')));
            return $this->back();
        }

        if ($liked) {
            \App\Services\NotificationService::notify((int)$post['user_id'], 'post_liked', [
                'post_id' => $id,
                'thread_id' => (int)$post['thread_id'],
                'liker_id' => Auth::id(),
            ]);
            XpService::awardWithDailyLimit((int)$post['user_id'], 2, 'post_liked', 10, $id);
            \App\Services\BadgeService::check((int)$post['user_id']);
        }

        Flash::success($liked ? __('forum.liked') : __('forum.unliked'));
        return $this->back();
    }

    /** 购买付费附件 */
    public function purchaseAttachment(int $id): Response
    {
        if (!Auth::check()) {
            Flash::error(__('error.login_required'));
            return $this->redirect('/login');
        }

        $att = DB::queryOne("SELECT * FROM post_attachments WHERE id=?", [$id]);
        if (!$att) {
            return $this->abort(404, __('forum.attachment_not_found'));
        }

        $post = DB::queryOne("SELECT id, thread_id, user_id, deleted_at FROM posts WHERE id=?", [(int)$att['post_id']]);
        if (!$post || $post['deleted_at'] !== null) {
            Flash::error(__('forum.post_deleted_cannot_buy'));
            return $this->back();
        }

        if ((int)$att['is_free'] === 1) {
            Flash::error(__('forum.attachment_free_no_purchase'));
            return $this->back();
        }

        if ((int)$att['user_id'] === Auth::id()) {
            Flash::error(__('forum.cannot_buy_own_attachment'));
            return $this->back();
        }

        // 检查是否已购买
        $existing = DB::queryOne(
            "SELECT id FROM post_attachment_purchases WHERE buyer_id=? AND attachment_id=?",
            [Auth::id(), $id]
        );
        if ($existing) {
            Flash::success(__('forum.already_purchased_attachment'));
            return $this->back();
        }

        $price = (float)$att['price'];
        $currency = $att['currency'];
        $sellerId = (int)$att['user_id'];
        $feeRate = 0.10;
        $platformFee = round($price * $feeRate, 2);
        $sellerAmount = round($price - $platformFee, 2);

        DB::begin();
        try {
            if ($currency === 'iron') {
                $priceInt = (int)$price;
                $feeInt = (int)$platformFee;
                $sellerInt = (int)$sellerAmount;

                $balance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=? FOR UPDATE", [Auth::id()]);
                if ($balance < $priceInt) {
                    DB::rollBack();
                    Flash::error(__('forum.iron_insufficient', ['amount' => $priceInt]));
                    return $this->back();
                }

                IronService::award(Auth::id(), -$priceInt, 'att_purchase', __('thread.remark_buy_attachment', ['id' => $id]), false);
                IronService::award($sellerId, $sellerInt, 'att_sale', __('thread.remark_sell_attachment', ['id' => $id]), false);
            } else {
                $wallet = DB::queryOne("SELECT balance FROM wallets WHERE user_id=? FOR UPDATE", [Auth::id()]);
                if (!$wallet) {
                    DB::execute("INSERT INTO wallets (user_id, balance) VALUES (?, 0)", [Auth::id()]);
                    $wallet = ['balance' => 0];
                }
                if ((float)$wallet['balance'] < $price) {
                    DB::rollBack();
                    Flash::error(__('forum.gold_insufficient', ['amount' => $price]));
                    return $this->back();
                }

                DB::execute("UPDATE wallets SET balance = balance - ? WHERE user_id=?", [$price, Auth::id()]);
                $sellerWallet = DB::queryOne("SELECT id FROM wallets WHERE user_id=?", [$sellerId]);
                if (!$sellerWallet) {
                    DB::execute("INSERT INTO wallets (user_id, balance) VALUES (?, ?)", [$sellerId, $sellerAmount]);
                } else {
                    DB::execute("UPDATE wallets SET balance = balance + ? WHERE user_id=?", [$sellerAmount, $sellerId]);
                }

                $afterBuyer = (float)DB::scalar("SELECT balance FROM wallets WHERE user_id=?", [Auth::id()]);
                DB::insert(
                    "INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, reason, related_type, related_id, note)
                     VALUES ((SELECT id FROM wallets WHERE user_id=?), 'debit', ?, ?, 'purchase', 'attachment', ?, ?)",
                    [Auth::id(), $price, $afterBuyer, $id, __('thread.remark_buy_attachment', ['id' => $id])]
                );
                $afterSeller = (float)DB::scalar("SELECT balance FROM wallets WHERE user_id=?", [$sellerId]);
                DB::insert(
                    "INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, reason, related_type, related_id, note)
                     VALUES ((SELECT id FROM wallets WHERE user_id=?), 'credit', ?, ?, 'sale', 'attachment', ?, ?)",
                    [$sellerId, $sellerAmount, $afterSeller, $id, __('thread.remark_sell_attachment_fee', ['id' => $id, 'fee' => $platformFee])]
                );
            }

            DB::insert(
                "INSERT INTO post_attachment_purchases (attachment_id, buyer_id, price_paid, platform_fee, seller_amount, currency)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$id, Auth::id(), $price, $platformFee, $sellerAmount, $currency]
            );

            DB::execute("UPDATE post_attachments SET sales_count = sales_count + 1 WHERE id=?", [$id]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('forum.purchase_failed')));
            return $this->back();
        }

        \App\Services\NotificationService::notify($sellerId, 'attachment_purchased', [
            'attachment_id' => $id,
            'attachment_name' => $att['filename'],
            'buyer_id' => Auth::id(),
            'buyer_name' => Auth::user()['username'] ?? '',
            'amount' => $sellerAmount,
            'currency' => $currency,
        ]);

        Flash::success(__('forum.purchase_success'));
        return $this->back();
    }

    /** 举报帖子（写入 moderation_queue） */
    public function report(int $id): Response
    {
        if (!Auth::check()) {
            Flash::error(__('error.login_required'));
            return $this->redirect('/login');
        }

        $post = (new Post())->find($id);
        if (!$post) {
            return $this->abort(404, __('forum.post_not_found'));
        }

        $reason = trim($this->request->input('reason', ''));
        if ($reason === '') {
            Flash::error(__('forum.report_reason_required'));
            return $this->redirect('/forums/threads/' . (int)$post['thread_id'] . '#post-' . $id);
        }
        if (mb_strlen($reason) > 255) {
            $reason = mb_substr($reason, 0, 255);
        }

        // 同一帖子同一状态的去重举报
        DB::insert(
            "INSERT IGNORE INTO moderation_queue (item_type, item_id, reason, reporter_id, status) VALUES ('post', ?, ?, ?, 'pending')",
            [$id, $reason, Auth::id()]
        );

        Flash::success(__('forum.report_submitted'));
        return $this->redirect('/forums/threads/' . (int)$post['thread_id'] . '#post-' . $id);
    }

    /** 下载帖子附件 */
    public function downloadAttachment(int $id): Response
    {
        if (!Auth::check()) {
            Flash::error(__('error.login_required'));
            return $this->redirect('/login');
        }

        $att = DB::queryOne("SELECT * FROM post_attachments WHERE id=?", [$id]);
        if (!$att) {
            return $this->abort(404, __('forum.attachment_not_found'));
        }

        $post = DB::queryOne("SELECT id, thread_id, user_id, deleted_at FROM posts WHERE id=?", [(int)$att['post_id']]);
        if (!$post || $post['deleted_at'] !== null) {
            return $this->abort(404, __('forum.attachment_deleted'));
        }

        // 检查权限：作者本人、管理员、版主 或 已购买（免费直接通过）
        $isOwner = ((int)$att['user_id'] === Auth::id());
        $isAdmin = Auth::isAdmin();
        $isMod = Auth::isModeratorOfThread((int)$post['thread_id']);
        $hasPurchased = false;

        if (!$isOwner && !$isAdmin && !$isMod && (int)$att['is_free'] !== 1) {
            $purchased = DB::queryOne(
                "SELECT id FROM post_attachment_purchases WHERE buyer_id=? AND attachment_id=?",
                [Auth::id(), $id]
            );
            if (!$purchased) {
                Flash::error(__('forum.purchase_attachment_first'));
                return $this->redirect('/forums/threads/' . (int)$post['thread_id'] . '#post-' . (int)$post['id']);
            }
            $hasPurchased = true;
        }

        $abs = __DIR__ . '/../../public/' . ltrim($att['file_path'], '/');
        if (!is_file($abs)) {
            return $this->abort(404, __('error.file_not_found'));
        }

        DB::execute("UPDATE post_attachments SET downloads = downloads + 1 WHERE id=?", [$id]);

        $filename = $att['filename'];
        $mime = $att['mime_type'] ?: 'application/octet-stream';
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($abs));
        readfile($abs);
        exit;
    }

    /** 编辑帖子（仅作者或本板块版主/管理员） */
    public function editPost(int $id): Response
    {
        if (!Auth::check()) {
            Flash::error(__('error.login_required'));
            return $this->redirect('/login');
        }

        $post = (new Post())->find($id);
        if (!$post) {
            return $this->abort(404, __('forum.post_not_found'));
        }

        $thread = (new Thread())->find((int)$post['thread_id']);
        $canMod = $thread && Auth::isModeratorOf((int)$thread['board_id']);
        if ((int)$post['user_id'] !== Auth::id() && !$canMod) {
            return $this->abort(403, __('forum.permission_denied_edit_post'));
        }

        $body = trim($this->request->input('body', ''));
        if ($body === '') {
            Flash::error(__('forum.content_empty'));
            return $this->redirect('/forums/threads/' . $post['thread_id']);
        }
        $body = \App\Core\sanitize_html($body);

        DB::execute("UPDATE posts SET body = ? WHERE id = ?", [$body, $id]);
        Flash::success(__('forum.post_updated'));
        return $this->redirect('/forums/threads/' . $post['thread_id']);
    }

    /** 删除帖子（软删除；若为首帖则连带删除整个主题） */
    public function deletePost(int $id): Response
    {
        if (!Auth::check()) {
            Flash::error(__('error.login_required'));
            return $this->redirect('/login');
        }

        $post = (new Post())->find($id);
        if (!$post) {
            return $this->abort(404, __('forum.post_not_found'));
        }

        $thread = (new Thread())->find((int)$post['thread_id']);
        if (!$thread) {
            return $this->abort(404, __('forum.thread_not_found'));
        }

        $canMod = Auth::isModeratorOf((int)$thread['board_id']);
        if ((int)$post['user_id'] !== Auth::id() && !$canMod) {
            return $this->abort(403, __('forum.permission_denied_delete_post'));
        }

        // 获取该帖子的所有附件，稍后删除文件
        $attachments = DB::query("SELECT id, file_path FROM post_attachments WHERE post_id=?", [$id]);

        // 首帖被删除：连带软删除整个主题
        if ((int)$post['is_first'] === 1) {
            // 获取整个主题的所有附件
            $allAttachments = DB::query(
                "SELECT id, file_path FROM post_attachments WHERE post_id IN (SELECT id FROM posts WHERE thread_id=?)",
                [(int)$thread['id']]
            );
            $attachments = array_merge($attachments, $allAttachments);

            DB::begin();
            try {
                DB::execute("UPDATE threads SET deleted_at = NOW() WHERE id = ?", [(int)$thread['id']]);
                DB::execute("UPDATE posts SET deleted_at = NOW() WHERE thread_id = ?", [(int)$thread['id']]);
                DB::execute(
                    "UPDATE forum_boards SET topics_count = GREATEST(topics_count - 1, 0), posts_count = GREATEST(posts_count - ?, 0) WHERE id = ?",
                    [(int)$thread['posts_count'], (int)$thread['board_id']]
                );
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                Flash::error(safe_exception_msg($e, __('forum.delete_failed')));
                return $this->redirect('/forums/threads/' . $thread['id']);
            }

            // 删除附件文件
            foreach ($attachments as $a) {
                $abs = __DIR__ . '/../../public/' . ltrim($a['file_path'], '/');
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }

            Flash::success(__('forum.thread_deleted'));
            $board = DB::queryOne("SELECT slug FROM forum_boards WHERE id = ?", [(int)$thread['board_id']]);
            return $this->redirect('/forums/boards/' . ($board['slug'] ?? ''));
        }

        // 普通回复：仅软删除该帖子
        DB::begin();
        try {
            DB::execute("UPDATE posts SET deleted_at = NOW() WHERE id = ?", [$id]);
            DB::execute(
                "UPDATE threads SET posts_count = GREATEST(posts_count - 1, 0) WHERE id = ?",
                [(int)$thread['id']]
            );
            DB::execute(
                "UPDATE forum_boards SET posts_count = GREATEST(posts_count - 1, 0) WHERE id = ?",
                [(int)$thread['board_id']]
            );
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('forum.delete_failed')));
            return $this->redirect('/forums/threads/' . $thread['id']);
        }

        // 删除附件文件
        foreach ($attachments as $a) {
            $abs = __DIR__ . '/../../public/' . ltrim($a['file_path'], '/');
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        Flash::success(__('forum.post_deleted'));
        return $this->redirect('/forums/threads/' . $thread['id']);
    }

    /** 切换置顶（本板块版主/管理员） */
    public function sticky(int $id): Response
    {
        $thread = (new Thread())->find($id);
        if (!$thread) {
            return $this->abort(404, __('forum.thread_not_found'));
        }
        if (!Auth::isModeratorOf((int)$thread['board_id'])) {
            return $this->abort(403, __('error.permission_denied'));
        }

        $new = (int)$thread['is_sticky'] === 1 ? 0 : 1;
        DB::execute("UPDATE threads SET is_sticky = ? WHERE id = ?", [$new, $id]);
        Flash::success($new ? __('forum.sticky_done') : __('forum.sticky_undone'));
        return $this->redirect('/forums/threads/' . $id);
    }

    /** 切换锁定（本板块版主/管理员） */
    public function lock(int $id): Response
    {
        $thread = (new Thread())->find($id);
        if (!$thread) {
            return $this->abort(404, __('forum.thread_not_found'));
        }
        if (!Auth::isModeratorOf((int)$thread['board_id'])) {
            return $this->abort(403, __('error.permission_denied'));
        }

        $new = (int)$thread['is_locked'] === 1 ? 0 : 1;
        DB::execute("UPDATE threads SET is_locked = ? WHERE id = ?", [$new, $id]);
        Flash::success($new ? __('forum.locked') : __('forum.unlocked'));
        return $this->redirect('/forums/threads/' . $id);
    }

    /** 切换精华（本板块版主/管理员） */
    public function feature(int $id): Response
    {
        $thread = (new Thread())->find($id);
        if (!$thread) {
            return $this->abort(404, __('forum.thread_not_found'));
        }
        if (!Auth::isModeratorOf((int)$thread['board_id'])) {
            return $this->abort(403, __('error.permission_denied'));
        }

        $new = (int)$thread['is_featured'] === 1 ? 0 : 1;
        DB::execute("UPDATE threads SET is_featured = ? WHERE id = ?", [$new, $id]);
        Flash::success($new ? __('forum.featured_done') : __('forum.featured_undone'));
        return $this->redirect('/forums/threads/' . $id);
    }
}
