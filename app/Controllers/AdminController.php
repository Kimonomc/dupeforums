<?php
namespace App\Controllers;

use App\Core\Controller;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Hash;
use App\Core\Response;
use function App\Core\__;
use App\Services\TaskSubmissionService;

class AdminController extends Controller
{
    public function index(): Response
    {
        $stats = [
            'users' => (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
            'resources' => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE deleted_at IS NULL"),
            'pending' => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='pending'"),
            'orders' => (int)DB::scalar("SELECT COUNT(*) FROM orders"),
            'revenue' => (float)DB::scalar("SELECT COALESCE(SUM(platform_fee),0) FROM orders WHERE status='paid'"),
            'transactions' => (int)DB::scalar("SELECT COUNT(*) FROM wallet_transactions"),
            'dmca_pending' => (int)DB::scalar("SELECT COUNT(*) FROM dmca_notices WHERE status IN ('submitted','under_review','counter_notice')"),
            'disputes_open' => (int)DB::scalar("SELECT COUNT(*) FROM disputes WHERE status IN ('opened','seller_countered','buyer_countered','admin_review','seller_responded')"),
            'moderation_pending' => (int)DB::scalar("SELECT COUNT(*) FROM moderation_queue WHERE status='pending'"),
        ];
        $pending = DB::query(
            "SELECT r.*, u.username AS author_name FROM resources r JOIN users u ON u.id=r.user_id
             WHERE r.status='pending' ORDER BY r.created_at DESC LIMIT 10"
        );
        $recentOrders = DB::query(
            "SELECT o.*, r.title, r.slug, u.username AS buyer_name
             FROM orders o
             JOIN resources r ON r.id = o.resource_id
             JOIN users u ON u.id = o.buyer_id
             ORDER BY o.created_at DESC LIMIT 8"
        );
        $recentAudit = DB::query(
            "SELECT al.*, u.username AS admin_name
             FROM audit_logs al
             JOIN users u ON u.id = al.admin_id
             ORDER BY al.created_at DESC LIMIT 6"
        );
        return $this->view('admin/index', [
            'title' => __('admin.dashboard_title'),
            'stats' => $stats,
            'pending' => $pending,
            'recentOrders' => $recentOrders,
            'recentAudit' => $recentAudit,
        ]);
    }

    public function rechargeCodes(): Response
    {
        $codes = DB::query("SELECT rc.*, u.username AS used_by_name FROM recharge_codes rc LEFT JOIN users u ON u.id=rc.used_by ORDER BY rc.created_at DESC LIMIT 100");
        return $this->view('admin/recharge_codes', [
            'title' => __('admin.recharge_code_management'),
            'codes' => $codes,
        ]);
    }

    public function createRechargeCode(): Response
    {
        $amount = (float)$this->request->input('amount', 0);
        $count = max(1, min(50, (int)$this->request->input('count', 1)));
        if ($amount <= 0) {
            Flash::error(__('admin.amount_must_positive'));
            return $this->redirect('/admin/recharge-codes');
        }
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(substr(Hash::randomToken(8), 0, 16));
            DB::insert("INSERT INTO recharge_codes (code, amount) VALUES (?, ?)", [$code, $amount]);
        }
        Flash::success(__('admin.recharge_codes_generated', ['count' => $count, 'amount' => $amount]));
        return $this->redirect('/admin/recharge-codes');
    }



    /**
     * 生成资源兑换券兑换卡 PNG（供后台下载）
     * 参数：code=券码(XXXX-XXXX-XXXX) & count=可兑换张数 & expires=兑换截止日期(YYYY-MM-DD)
     */
    public function voucherCardPng(): Response
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$this->request->query('code', '')));
        if (strlen($code) !== 12) {
            return $this->abort(400, \App\Core\__('be.0086'));
        }
        $code = substr($code, 0, 4) . '-' . substr($code, 4, 4) . '-' . substr($code, 8, 4);

        $count = (int)$this->request->query('count', 1);
        if ($count < 1 || $count > 50) $count = 1;

        $expires = (string)$this->request->query('expires', '');
        $ts = strtotime($expires);
        if (!$expires || $ts === false || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expires)) {
            $ts = strtotime('+90 days');
            $expires = date('Y-m-d', $ts);
        }

        $tpl = dirname(__DIR__, 2) . '/storage/templates/voucher-card.svg';
        if (!is_file($tpl)) {
            return $this->abort(500, \App\Core\__('be.0068'));
        }
        $svg = (string)file_get_contents($tpl);

        // 1) ×N
        $svg = preg_replace('/(<text id="redeem-multiplier"[^>]*>)\s*×?\d+\s*(<\/text>)/u', '${1}×' . $count . '${2}', $svg, 1, $cnt1);
        // 2) 券码（卡片中券码文本节点 x=318）
        $svg = preg_replace('/(<text x="318"[^>]*>)[^<]*(<\/text>)/u', '${1}' . $code . '${2}', $svg, 1, $cnt2);
        // 3) 兑换截止日期
        $svg = preg_replace('/(兑换截止日期：\s*)[0-9]{4}-[0-9]{2}-[0-9]{2}/u', '${1}' . $expires, $svg, 1, $cnt3);

        if ($cnt1 < 1 || $cnt2 < 1 || $cnt3 < 1) {
            return $this->abort(500, \App\Core\__('be.0067'));
        }

        $tmpSvg = tempnam(sys_get_temp_dir(), 'vcard') . '.svg';
        $tmpPng = tempnam(sys_get_temp_dir(), 'vcard') . '.png';
        file_put_contents($tmpSvg, $svg);
        $cmd = 'rsvg-convert -w 1280 -h 842 -o ' . escapeshellarg($tmpPng) . ' ' . escapeshellarg($tmpSvg) . ' 2>&1';
        exec($cmd, $out, $rc);
        $png = ($rc === 0 && is_file($tmpPng)) ? (string)file_get_contents($tmpPng) : '';
        @unlink($tmpSvg);
        @unlink($tmpPng);

        if ($png === '') {
            return $this->abort(500, \App\Core\__('be.0069'));
        }

        $r = new Response();
        $r->setContent($png)
          ->setHeader('Content-Type', 'image/png')
          ->setHeader('Content-Disposition', 'attachment; filename="dupeforums-voucher-' . $code . '.png"')
          ->setHeader('Cache-Control', 'private, max-age=300');
        return $r;
    }

    /** 资源兑换券兑换码：列表 */
    public function voucherCodes(): Response
    {
        $codes = DB::query(
            "SELECT vc.*, u.username AS used_by_name
             FROM voucher_redeem_codes vc
             LEFT JOIN users u ON u.id = vc.used_by_user_id
             ORDER BY vc.id DESC LIMIT 300"
        );
        $stat = DB::queryOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status='unused'),0) AS unused,
                    COALESCE(SUM(status='used'),0) AS used,
                    COALESCE(SUM(status='disabled'),0) AS disabled
             FROM voucher_redeem_codes"
        ) ?: [];
        return $this->view('admin/voucher_codes', [
            'title' => \App\Core\__('be.0262'),
            'codes' => $codes,
            'stat'  => $stat,
        ]);
    }

    /** 资源兑换券兑换码：批量生成（XXXX-XXXX-XXXX） */
    public function createVoucherCodes(): Response
    {
        $count = max(1, min(200, (int)$this->request->input('count', 10)));
        $days  = max(1, min(3650, (int)$this->request->input('days', 90)));
        $perCode = max(1, min(50, (int)$this->request->input('voucher_count', 1)));
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // 去掉易混字符 I O 0 1
        $aLen = strlen($alphabet);
        $batch = 'VC' . date('YmdHis');
        $made = 0;
        for ($i = 0; $i < $count; $i++) {
            for ($try = 0; $try < 8; $try++) {
                $raw = '';
                for ($k = 0; $k < 12; $k++) {
                    $raw .= $alphabet[random_int(0, $aLen - 1)];
                }
                $code = substr($raw, 0, 4) . '-' . substr($raw, 4, 4) . '-' . substr($raw, 8, 4);
                if ((int)DB::scalar("SELECT COUNT(*) FROM voucher_redeem_codes WHERE code=?", [$code]) > 0) {
                    continue;
                }
                DB::insert(
                    "INSERT INTO voucher_redeem_codes (code, batch_no, voucher_count, created_by, expires_at)
                     VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))",
                    [$code, $batch, $perCode, Auth::id(), $days]
                );
                $made++;
                break;
            }
        }
        Flash::success(\App\Core\__('be.0135', ['p0'=>$made, 'p1'=>$perCode, 'p2'=>$days]));
        return $this->redirect('/admin/voucher-codes');
    }

    /** 资源兑换券兑换码：停用/启用 */
    public function toggleVoucherCode(int $id): Response
    {
        $row = DB::queryOne("SELECT * FROM voucher_redeem_codes WHERE id=?", [$id]);
        if (!$row) return $this->abort(404, \App\Core\__('be.0074'));
        if ($row['status'] === 'used') {
            Flash::error(\App\Core\__('be.0126'));
            return $this->redirect('/admin/voucher-codes');
        }
        $new = $row['status'] === 'disabled' ? 'unused' : 'disabled';
        DB::execute("UPDATE voucher_redeem_codes SET status=? WHERE id=?", [$new, $id]);
        Flash::success($new === 'disabled' ? \App\Core\__('be.0128') : \App\Core\__('be.0130'));
        return $this->redirect('/admin/voucher-codes');
    }

    /** 资源兑换券兑换码：删除（仅未使用可删） */
    public function deleteVoucherCode(int $id): Response
    {
        $row = DB::queryOne("SELECT * FROM voucher_redeem_codes WHERE id=?", [$id]);
        if (!$row) return $this->abort(404, \App\Core\__('be.0074'));
        if ($row['status'] === 'used') {
            Flash::error(\App\Core\__('be.0125'));
            return $this->redirect('/admin/voucher-codes');
        }
        DB::execute("DELETE FROM voucher_redeem_codes WHERE id=?", [$id]);
        Flash::success(\App\Core\__('be.0129'));
        return $this->redirect('/admin/voucher-codes');
    }
    /** 第三方任务提交审核 */
    public function taskSubmissions(): Response
    {
        $pending = DB::query(
            "SELECT s.*, u.username, t.name AS task_name, t.reward_iron
             FROM task_submissions s
             JOIN users u ON u.id=s.user_id
             JOIN tasks t ON t.id=s.task_id
             WHERE s.status='pending' ORDER BY s.created_at ASC"
        );
        $processed = DB::query(
            "SELECT s.*, u.username, t.name AS task_name, t.reward_iron, a.username AS reviewer
             FROM task_submissions s
             JOIN users u ON u.id=s.user_id
             JOIN tasks t ON t.id=s.task_id
             LEFT JOIN users a ON a.id=s.reviewed_by
             WHERE s.status<>'pending' ORDER BY s.reviewed_at DESC LIMIT 100"
        );
        DB::insert(
            "INSERT INTO audit_logs (admin_id, action, target_type, target_id, detail, created_at) VALUES (?, 'view_task_key_submissions', 'task_submissions', 0, ?, NOW())",
            [Auth::id() ?: 1, json_encode(['pending' => count($pending), 'processed' => count($processed)], JSON_UNESCAPED_UNICODE)]
        );
        return $this->view('admin/task_submissions', [
            'title'     => \App\Core\__('be.0049'),
            'pending'   => $pending,
            'processed' => $processed,
        ]);
    }

    public function taskSubmissionAction(int $id): Response
    {
        $in = $this->request->input();
        $action = (string)($in['action'] ?? '');
        $note = trim((string)($in['note'] ?? ''));
        $sub = DB::queryOne("SELECT user_id FROM task_submissions WHERE id=?", [$id]);
        if (!$sub) {
            Flash::error(\App\Core\__('be.0156'));
            return $this->redirect('/admin/task-submissions');
        }
        try {
            if ($action === 'approve') {
                [$ok, $msg] = TaskSubmissionService::approve($id, (int)Auth::id(), $note !== '' ? $note : null);
                if ($ok) $this->audit((int)$sub['user_id'], 'task_submission_approve', ['submission_id' => $id]);
            } elseif ($action === 'reject') {
                [$ok, $msg] = TaskSubmissionService::reject($id, (int)Auth::id(), $note !== '' ? $note : null);
                if ($ok) $this->audit((int)$sub['user_id'], 'task_submission_reject', ['submission_id' => $id]);
            } else {
                $ok = false;
                $msg = \App\Core\__('be.0187');
            }
            $ok ? Flash::success($msg) : Flash::error($msg);
        } catch (\Throwable $e) {
            Flash::error(\App\Core\__('be.0115') . $e->getMessage());
        }
        return $this->redirect('/admin/task-submissions');
    }

    public function users(): Response
    {
        $page = max(1, (int)$this->request->query('page', 1));
        $perPage = 30;
        $offset = ($page - 1) * $perPage;
        $total = (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL");
        $totalPages = max(1, (int)ceil($total / $perPage));
        $users = DB::query(
            "SELECT u.*, l.name AS level_name, l.level_number,
                    COALESCE(w.balance, 0) AS balance
             FROM users u 
             LEFT JOIN user_levels l ON l.id=u.level_id
             LEFT JOIN wallets w ON w.user_id=u.id
             WHERE u.deleted_at IS NULL ORDER BY u.id DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        return $this->view('admin/users', [
            'title' => __('admin.user_management'),
            'users' => $users,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    public function setRole(int $id): Response
    {
        $role = $this->request->input('role', 'user');
        if (!in_array($role, ['user','admin'], true)) {
            Flash::error(__('admin.role_invalid'));
            return $this->redirect('/admin/users');
        }
        DB::execute("UPDATE users SET role=? WHERE id=?", [$role, $id]);
        $this->audit($id, 'set_role', ['role' => $role]);
        Flash::success(__('admin.role_updated'));
        return $this->redirect('/admin/users');
    }



    public function adjustBalance(int $id): Response
    {
        $amount = (float)$this->request->input('amount', 0);
        $note = trim($this->request->input('note', __('admin.balance_remark')));
        if ($amount == 0) {
            Flash::error(__('admin.amount_zero_invalid'));
            return $this->redirect('/admin/users');
        }
        // 确保有钱包
        DB::execute("INSERT IGNORE INTO wallets (user_id, balance) VALUES (?, 0)", [$id]);
        if ($amount > 0) {
            \App\Services\WalletService::credit($id, $amount, 'adjustment', 'user', $id, $note);
        } else {
            \App\Services\WalletService::debit($id, abs($amount), 'adjustment', 'user', $id, $note);
        }
        $this->audit($id, 'adjust_balance', ['amount' => $amount]);
        Flash::success(__('admin.balance_adjusted'));
        return $this->redirect('/admin/users');
    }

    public function resources(): Response
    {
        $status = $this->request->query('status', 'pending');
        $valid = ['draft','pending','approved','rejected','delisted'];
        if (!in_array($status, $valid, true)) $status = 'pending';
        $resources = DB::query(
            "SELECT r.*, u.username AS author_name, c.name AS category_name
             FROM resources r JOIN users u ON u.id=r.user_id
             LEFT JOIN resource_categories c ON c.id=r.category_id
             WHERE r.status=? AND r.deleted_at IS NULL
             ORDER BY r.created_at DESC LIMIT 50",
            [$status]
        );
        return $this->view('admin/resources', [
            'title' => __('admin.resources_review'),
            'resources' => $resources,
            'status' => $status,
        ]);
    }

    public function approveResource(int $id): Response
    {
        // 仅当从非 approved 状态进入 approved 时发放 XP，避免重复审核重复发经验
        $before = DB::queryOne("SELECT user_id, title, status FROM resources WHERE id=?", [$id]);
        DB::execute("UPDATE resources SET status='approved' WHERE id=?", [$id]);
        if ($before && $before['status'] !== 'approved') {
            \App\Services\IncentiveService::onApproved($id);
            \App\Services\BadgeService::check($before['user_id']);
            $up = \App\Services\XpService::award((int)$before['user_id'], 50, 'publish_resource');
            \App\Services\LevelService::recalc($before['user_id']);
            \App\Services\NotificationService::notify((int)$before['user_id'], 'resource_approved', [
                'resource_id' => $id,
                'resource_title' => $before['title'],
            ]);
            if ($up['upgraded']) {
                \App\Services\NotificationService::notify((int)$before['user_id'], 'level_up', [
                    'level_name' => $up['level_name'],
                ]);
            }
        }
        $this->audit($id, 'approve_resource', ['title' => $before['title'] ?? '']);
        Flash::success(__('admin.resource_approved'));
        return $this->back();
    }

    public function rejectResource(int $id): Response
    {
        DB::execute("UPDATE resources SET status='rejected' WHERE id=?", [$id]);
        $r = DB::queryOne("SELECT user_id, title FROM resources WHERE id=?", [$id]);
        if ($r) {
            \App\Services\NotificationService::notify((int)$r['user_id'], 'resource_rejected', [
                'resource_id' => $id,
                'resource_title' => $r['title'],
            ]);
        }
        $this->audit($id, 'reject_resource', []);
        Flash::success(__('admin.resource_rejected'));
        return $this->back();
    }

    private function audit(int $targetId, string $action, array $detail): void
    {
        DB::insert(
            "INSERT INTO audit_logs (admin_id, action, target_type, target_id, detail) VALUES (?, ?, 'user', ?, ?)",
            [Auth::id(), $action, $targetId, json_encode($detail, JSON_UNESCAPED_UNICODE)]
        );
    }

    public function impersonate(int $id): Response
    {
        $target = DB::queryOne("SELECT id, username, role FROM users WHERE id=? AND deleted_at IS NULL", [$id]);
        if (!$target) {
            Flash::error(__('admin.user_not_found'));
            return $this->redirect('/admin/users');
        }
        if ((int)$target['id'] === (int)Auth::id()) {
            Flash::error(__('admin.cannot_impersonate_self'));
            return $this->redirect('/admin/users');
        }
        $this->audit((int)$target['id'], 'impersonate', ['username' => $target['username']]);
        Auth::startImpersonating((int)$target['id']);
        Flash::success(__('admin.impersonate_success', ['username' => $target['username']]));
        return $this->redirect('/');
    }

    public function stopImpersonating(): Response
    {
        $originalId = Auth::impersonatingFromId();
        if (!$originalId) {
            return $this->redirect('/');
        }
        $orig = DB::queryOne("SELECT username FROM users WHERE id=?", [$originalId]);
        Auth::stopImpersonating();
        Flash::success(__('admin.impersonate_exit', ['username' => $orig ? "（{$orig['username']}）" : '']));
        return $this->redirect('/admin/users');
    }

    // ===== 论坛管理 =====

    /** 生成 slug：非字母数字转 -，空则追加时间戳 */
    private function slugify(string $name, string $table): string
    {
        // 表名白名单，防注入
        $allowedTables = ['forums' => true, 'forum_boards' => true];
        if (!isset($allowedTables[$table])) {
            throw new \InvalidArgumentException(__('admin.invalid_table', ['table' => $table]));
        }
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($slug === '') {
            $slug = 'item-' . time();
        }
        // 处理重复
        $exists = (int)DB::scalar("SELECT COUNT(*) FROM {$table} WHERE slug=?", [$slug]);
        if ($exists > 0) {
            $slug .= '-' . time();
        }
        return $slug;
    }

    /** 论坛管理页：列出所有分区、子板块、版主 */
    public function forums(): Response
    {
        $forums = DB::query("SELECT * FROM forums ORDER BY sort_order, id");
        $forumIds = array_map(fn($f) => (int)$f['id'], $forums);
        $boards = [];
        $moderators = [];
        if (!empty($forumIds)) {
            $placeholders = implode(',', array_fill(0, count($forumIds), '?'));
            $boards = DB::query(
                "SELECT * FROM forum_boards WHERE forum_id IN ({$placeholders}) ORDER BY sort_order, id",
                $forumIds
            );
            $boardIds = array_map(fn($b) => (int)$b['id'], $boards);
            if (!empty($boardIds)) {
                $ph = implode(',', array_fill(0, count($boardIds), '?'));
                $moderators = DB::query(
                    "SELECT fm.*, u.username AS user_name, u.id AS user_id
                     FROM forum_moderators fm
                     JOIN users u ON u.id=fm.user_id
                     WHERE fm.board_id IN ({$ph})
                     ORDER BY fm.id",
                    $boardIds
                );
            }
        }

        // 按关系组装
        $modsByBoard = [];
        foreach ($moderators as $m) {
            $modsByBoard[(int)$m['board_id']][] = $m;
        }
        $boardsByForum = [];
        foreach ($boards as $b) {
            $b['moderators'] = $modsByBoard[(int)$b['id']] ?? [];
            $boardsByForum[(int)$b['forum_id']][] = $b;
        }
        foreach ($forums as &$f) {
            $f['boards'] = $boardsByForum[(int)$f['id']] ?? [];
        }
        unset($f);

        return $this->view('admin/forums', [
            'title' => __('admin.forum_management'),
            'forums' => $forums,
            'carousels' => DB::query("SELECT * FROM forum_carousels ORDER BY sort_order, id"),
        ]);
    }

    /** 新增分区 */
    public function createForum(): Response
    {
        $name = trim($this->request->input('name', ''));
        if ($name === '') {
            Flash::error(__('admin.section_name_required'));
            return $this->redirect('/admin/forums');
        }
        $slug = $this->slugify($name, 'forums');
        $sortOrder = (int)DB::scalar("SELECT COALESCE(MAX(sort_order),0) + 1 FROM forums");
        DB::insert(
            "INSERT INTO forums (name, slug, sort_order) VALUES (?, ?, ?)",
            [$name, $slug, $sortOrder]
        );
        Flash::success(__('admin.section_created'));
        return $this->redirect('/admin/forums');
    }

    /** 删除分区（CASCADE 自动删除子板块/主题/帖子） */
    public function deleteForum(int $id): Response
    {
        DB::execute("DELETE FROM forums WHERE id=?", [$id]);
        Flash::success(__('admin.section_deleted'));
        return $this->redirect('/admin/forums');
    }

    /** 新增子版块 */
    public function createBoard(): Response
    {
        $forumId = (int)$this->request->input('forum_id', 0);
        $name = trim($this->request->input('name', ''));
        $description = trim($this->request->input('description', ''));
        if ($forumId <= 0 || $name === '') {
            Flash::error(__('admin.board_name_required'));
            return $this->redirect('/admin/forums');
        }
        $exists = (int)DB::scalar("SELECT COUNT(*) FROM forums WHERE id=?", [$forumId]);
        if ($exists <= 0) {
            Flash::error(__('admin.section_not_found'));
            return $this->redirect('/admin/forums');
        }
        $slug = $this->slugify($name, 'forum_boards');
        $sortOrder = (int)DB::scalar("SELECT COALESCE(MAX(sort_order),0) + 1 FROM forum_boards WHERE forum_id=?", [$forumId]);
        DB::insert(
            "INSERT INTO forum_boards (forum_id, name, slug, description, sort_order) VALUES (?, ?, ?, ?, ?)",
            [$forumId, $name, $slug, $description ?: null, $sortOrder]
        );
        Flash::success(__('admin.board_created'));
        return $this->redirect('/admin/forums');
    }

    /** 删除子版块 */
    public function deleteBoard(int $id): Response
    {
        DB::execute("DELETE FROM forum_boards WHERE id=?", [$id]);
        Flash::success(__('admin.board_deleted'));
        return $this->redirect('/admin/forums');
    }

    /** 设置版主（$id 为 board_id，接收 username） */
    public function setModerator(int $id): Response
    {
        $username = trim($this->request->input('username', ''));
        if ($username === '') {
            Flash::error(__('admin.moderator_username_required'));
            return $this->redirect('/admin/forums');
        }
        $user = DB::queryOne("SELECT id FROM users WHERE username=? AND deleted_at IS NULL", [$username]);
        if (!$user) {
            Flash::error(__('admin.moderator_user_not_found'));
            return $this->redirect('/admin/forums');
        }
        $boardExists = (int)DB::scalar("SELECT COUNT(*) FROM forum_boards WHERE id=?", [$id]);
        if ($boardExists <= 0) {
            Flash::error(__('admin.board_not_found'));
            return $this->redirect('/admin/forums');
        }
        // INSERT IGNORE：已存在则跳过
        DB::execute(
            "INSERT IGNORE INTO forum_moderators (board_id, user_id, assigned_by) VALUES (?, ?, ?)",
            [$id, (int)$user['id'], Auth::id()]
        );
        // 触发徽章检查（自动授予版主徽章）
        \App\Services\BadgeService::check((int)$user['id']);
        Flash::success(__('admin.moderator_set'));
        return $this->redirect('/admin/forums');
    }

    /** 移除版主（$id 为 forum_moderators.id） */
    public function removeModerator(int $id): Response
    {
        // 先取出 user_id，用于后续徽章检查
        $row = DB::queryOne("SELECT user_id FROM forum_moderators WHERE id=?", [$id]);
        DB::execute("DELETE FROM forum_moderators WHERE id=?", [$id]);
        if ($row) {
            // 触发徽章检查（如果该用户不再是任何板块的版主，则收回版主徽章）
            \App\Services\BadgeService::check((int)$row['user_id']);
        }
        Flash::success(__('admin.moderator_removed'));
        return $this->redirect('/admin/forums');
    }

    // ===== 论坛轮播图管理 =====

    /** 新增轮播图：上传图片 + 标签/标题/描述/链接/链接文案 */
    public function createCarousel(): Response
    {
        $title = trim($this->request->input('title', ''));
        $label = mb_substr(trim((string)$this->request->input('label', '')), 0, 32);
        $description = mb_substr(trim((string)$this->request->input('description', '')), 0, 255);
        $link = $this->sanitizeCarouselLink((string)$this->request->input('link', ''));
        $linkText = mb_substr(trim((string)$this->request->input('link_text', '')), 0, 64);
        $file = $this->request->file('image');

        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            Flash::error(__('admin.carousel_image_required'));
            return $this->redirect('/admin/forums');
        }

        $res = \App\Services\UploadService::upload($file, 'image', 'carousels');
        if (!$res['ok']) {
            Flash::error(__('admin.carousel_upload_failed_msg', ['error' => $res['error']]));
            return $this->redirect('/admin/forums');
        }

        $sortOrder = (int)DB::scalar("SELECT COALESCE(MAX(sort_order),0) + 1 FROM forum_carousels");
        DB::insert(
            "INSERT INTO forum_carousels (title, label, description, image, link, link_text, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)",
            [$title, $label !== '' ? $label : null, $description !== '' ? $description : null, $res['path'], $link !== '' ? $link : null, $linkText !== '' ? $linkText : null, $sortOrder]
        );
        Flash::success(__('admin.carousel_added'));
        return $this->redirect('/admin/forums');
    }

    /** 轮播链接白名单：仅允许 http(s)://、// 或以 / 开头的站内路径，其余置空 */
    private function sanitizeCarouselLink(string $link): string
    {
        $link = trim($link);
        if ($link === '') {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $link)) {
            return $link;
        }
        return $link[0] === '/' ? $link : '';
    }

    /** 更新轮播图：可选替换图片 + 增量更新文案/排序字段（均允许清空） */
    public function updateCarousel(int $id): Response
    {
        $row = DB::queryOne("SELECT image FROM forum_carousels WHERE id=?", [$id]);
        if (!$row) {
            Flash::error(__('admin.carousel_not_found'));
            return $this->redirect('/admin/forums');
        }

        $image = (string)$row['image'];

        // 替换图片：留空（未选择文件）则保留当前图片
        $file = $this->request->file('image');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = \App\Services\UploadService::upload($file, 'image', 'carousels');
            if (!$res['ok']) {
                Flash::error(__('admin.carousel_upload_failed_msg', ['error' => $res['error']]));
                return $this->redirect('/admin/forums');
            }
            $old = ltrim($image, '/');
            $image = $res['path'];
            // 仅删除旧的上传文件（uploads/ 开头）；assets/ 等内置设计稿资源不删
            if (str_starts_with($old, 'uploads/')) {
                $abs = __DIR__ . '/../../public/' . $old;
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
        }

        $title = mb_substr(trim((string)$this->request->input('title', '')), 0, 128);
        $label = mb_substr(trim((string)$this->request->input('label', '')), 0, 32);
        $description = mb_substr(trim((string)$this->request->input('description', '')), 0, 255);
        $link = $this->sanitizeCarouselLink((string)$this->request->input('link', ''));
        $linkText = mb_substr(trim((string)$this->request->input('link_text', '')), 0, 64);
        $sortOrder = (int)$this->request->input('sort_order', 0);

        DB::execute(
            "UPDATE forum_carousels SET title=?, label=?, description=?, image=?, link=?, link_text=?, sort_order=?, updated_at=NOW() WHERE id=?",
            [$title, $label !== '' ? $label : null, $description !== '' ? $description : null, $image, $link !== '' ? $link : null, $linkText !== '' ? $linkText : null, $sortOrder, $id]
        );

        Flash::success(__('common.operation_success'));
        return $this->redirect('/admin/forums');
    }

    /** 切换轮播图启用状态 */
    public function toggleCarousel(int $id): Response
    {
        $cur = DB::queryOne("SELECT is_active FROM forum_carousels WHERE id=?", [$id]);
        if (!$cur) {
            Flash::error(__('admin.carousel_not_found'));
            return $this->redirect('/admin/forums');
        }
        $new = (int)$cur['is_active'] === 1 ? 0 : 1;
        DB::execute("UPDATE forum_carousels SET is_active=? WHERE id=?", [$new, $id]);
        Flash::success($new ? __('admin.carousel_enabled') : __('admin.carousel_disabled'));
        return $this->redirect('/admin/forums');
    }

    /** 删除轮播图（同时删除图片文件） */
    public function deleteCarousel(int $id): Response
    {
        $row = DB::queryOne("SELECT image FROM forum_carousels WHERE id=?", [$id]);
        if (!$row) {
            Flash::error(__('admin.carousel_not_found'));
            return $this->redirect('/admin/forums');
        }
        // 删除文件
        $abs = __DIR__ . '/../../public/' . ltrim($row['image'], '/');
        if (is_file($abs)) {
            @unlink($abs);
        }
        DB::execute("DELETE FROM forum_carousels WHERE id=?", [$id]);
        Flash::success(__('admin.carousel_deleted'));
        return $this->redirect('/admin/forums');
    }

    /** 站点公告编辑表单 */
    public function announcement(): Response
    {
        $notice = (string)(DB::scalar("SELECT `value` FROM settings WHERE `key`='site_notice'") ?? '');
        $versions = [];
        try {
            $versions = DB::query(
                "SELECT v.*, u.username AS editor FROM site_notice_versions v
                 LEFT JOIN users u ON u.id = v.created_by
                 ORDER BY v.id DESC LIMIT 10"
            );
        } catch (\Throwable $e) {
            // 迁移未执行时忽略
        }
        return $this->view('admin/announcement', [
            'title' => __('admin.site_announcement'),
            'notice' => $notice,
            'versions' => $versions,
        ]);
    }

    /** 保存站点公告（同时记录历史版本） */
    public function saveAnnouncement(): Response
    {
        $notice = (string)$this->request->input('notice', '');
        // 长度限制，防止超长文本
        if (mb_strlen($notice) > 2000) {
            Flash::error(__('admin.announcement_too_long'));
            return $this->redirect('/admin/announcement');
        }
        $current = (string)(DB::scalar("SELECT `value` FROM settings WHERE `key`='site_notice'") ?? '');
        DB::execute(
            "INSERT INTO settings (`key`, `value`) VALUES ('site_notice', ?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)",
            [$notice]
        );
        // 内容有变化才记入历史
        if ($notice !== $current) {
            try {
                DB::insert(
                    "INSERT INTO site_notice_versions (content, created_by) VALUES (?, ?)",
                    [$notice, Auth::id()]
                );
            } catch (\Throwable $e) {
                // 忽略历史记录失败，不影响主流程
            }
        }
        Flash::success(__('admin.announcement_saved'));
        return $this->redirect('/admin/announcement');
    }

    /** 回滚站点公告到指定历史版本 */
    public function rollbackAnnouncement(int $id): Response
    {
        $v = DB::queryOne("SELECT * FROM site_notice_versions WHERE id=?", [$id]);
        if (!$v) {
            Flash::error(__('admin.announcement_version_not_found'));
            return $this->redirect('/admin/announcement');
        }
        DB::execute(
            "INSERT INTO settings (`key`, `value`) VALUES ('site_notice', ?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)",
            [$v['content']]
        );
        DB::insert(
            "INSERT INTO site_notice_versions (content, created_by) VALUES (?, ?)",
            [$v['content'], Auth::id()]
        );
        Flash::success(__('admin.announcement_rolled_back'));
        return $this->redirect('/admin/announcement');
    }

    /** 分类管理（树形列表 + 资源数） */
    public function categories(): Response
    {
        $cats = DB::query(
            "SELECT c.*, p.name AS parent_name,
                    (SELECT COUNT(*) FROM resources r WHERE r.category_id=c.id AND r.deleted_at IS NULL) AS res_count
             FROM resource_categories c
             LEFT JOIN resource_categories p ON p.id=c.parent_id
             ORDER BY (c.parent_id IS NULL) DESC, c.parent_id, c.sort_order, c.id"
        );
        return $this->view('admin/categories', [
            'title' => __('admin.category_management'),
            'cats' => $cats,
        ]);
    }

    /** 新建分类 */
    public function createCategory(): Response
    {
        $name = trim((string)$this->request->input('name', ''));
        $slug = trim((string)$this->request->input('slug', ''));
        $parentId = $this->request->input('parent_id', '');
        $parentId = ($parentId === '' || $parentId === '0') ? null : (int)$parentId;
        $sortOrder = (int)$this->request->input('sort_order', 0);
        $description = trim((string)$this->request->input('description', ''));
        $type = (string)$this->request->input('type', 'other');

        if ($name === '' || $slug === '') {
            Flash::error(__('admin.category_name_slug_required'));
            return $this->redirect('/admin/categories');
        }
        if (!preg_match('/^[a-z0-9-]+$/i', $slug)) {
            Flash::error(__('admin.category_slug_invalid'));
            return $this->redirect('/admin/categories');
        }
        // slug 唯一性检查
        $exists = DB::scalar("SELECT id FROM resource_categories WHERE slug=?", [$slug]);
        if ($exists) {
            Flash::error(__('admin.category_slug_exists'));
            return $this->redirect('/admin/categories');
        }
        // 子分类继承父分类的 type
        if ($parentId !== null) {
            $parentType = DB::scalar("SELECT type FROM resource_categories WHERE id=?", [$parentId]);
            if ($parentType) $type = $parentType;
        }
        $validTypes = ['minecraft', 'roblox', 'websites', 'discord', 'other'];
        if (!in_array($type, $validTypes, true)) $type = 'other';

        $icon = $this->resolveCategoryIcon(null);

        DB::insert(
            "INSERT INTO resource_categories (parent_id, name, slug, type, description, icon, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$parentId, $name, $slug, $type, $description ?: null, $icon, $sortOrder]
        );
        Flash::success(__('admin.category_created', ['name' => $name]));
        return $this->redirect('/admin/categories');
    }

    /** 编辑分类 */
    public function updateCategory(int $id): Response
    {
        $cat = DB::queryOne("SELECT * FROM resource_categories WHERE id=?", [$id]);
        if (!$cat) {
            Flash::error(__('admin.category_not_found'));
            return $this->redirect('/admin/categories');
        }
        $name = trim((string)$this->request->input('name', ''));
        $slug = trim((string)$this->request->input('slug', ''));
        $parentId = $this->request->input('parent_id', '');
        $parentId = ($parentId === '' || $parentId === '0') ? null : (int)$parentId;
        $sortOrder = (int)$this->request->input('sort_order', 0);
        $description = trim((string)$this->request->input('description', ''));

        if ($name === '' || $slug === '') {
            Flash::error(__('admin.category_name_slug_required'));
            return $this->redirect('/admin/categories');
        }
        // 防止将自己设为自己的父级（会形成环）
        if ($parentId === $id) {
            Flash::error(__('admin.category_parent_self'));
            return $this->redirect('/admin/categories');
        }
        // slug 唯一性检查（排除自身）
        $exists = DB::scalar("SELECT id FROM resource_categories WHERE slug=? AND id<>?", [$slug, $id]);
        if ($exists) {
            Flash::error(__('admin.category_slug_used'));
            return $this->redirect('/admin/categories');
        }

        $icon = $this->resolveCategoryIcon($cat['icon'] ?? null);

        DB::execute(
            "UPDATE resource_categories SET parent_id=?, name=?, slug=?, description=?, icon=?, sort_order=? WHERE id=?",
            [$parentId, $name, $slug, $description ?: null, $icon, $sortOrder, $id]
        );
        Flash::success(__('admin.category_updated', ['name' => $name]));
        return $this->redirect('/admin/categories');
    }

    /**
     * 解析分类图标入参：优先上传文件，其次「清除」勾选，再次文本值（协议白名单）。
     * 返回 null 表示使用内置图标；上传失败时回退到 $current（原值），不写入坏路径。
     */
    private function resolveCategoryIcon(?string $current): ?string
    {
        $file = $this->request->file('icon_file');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = \App\Services\UploadService::upload($file, 'image', 'categories');
            if (!$res['ok']) {
                Flash::error(\App\Core\__('be.0103') . $res['error']);
                return $current;
            }
            return $res['path'];
        }

        if ((string)$this->request->input('icon_clear', '') === '1') {
            return null;
        }

        $icon = trim((string)$this->request->input('icon', ''));
        if ($icon === '') {
            return null;
        }
        // 完整 URL 或协议相对 URL
        if (preg_match('#^(https?:)?//#i', $icon)) {
            return $icon;
        }
        // 本站相对路径（以 / 或字母数字开头；冒号等危险字符会被拒绝）
        if (preg_match('#^/?[A-Za-z0-9][A-Za-z0-9._/\-]*$#', $icon)) {
            return ltrim($icon, '/');
        }
        return null;
    }

    /** 删除分类（若有资源，必须先迁移到其他分类） */
    public function deleteCategory(int $id): Response
    {
        $cat = DB::queryOne("SELECT * FROM resource_categories WHERE id=?", [$id]);
        if (!$cat) {
            Flash::error(__('admin.category_not_found'));
            return $this->redirect('/admin/categories');
        }
        // 检查是否有子分类
        $childCount = (int)DB::scalar("SELECT COUNT(*) FROM resource_categories WHERE parent_id=?", [$id]);
        if ($childCount > 0) {
            Flash::error(__('admin.category_has_children'));
            return $this->redirect('/admin/categories');
        }
        // 检查是否有资源
        $resCount = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE category_id=? AND deleted_at IS NULL", [$id]);
        if ($resCount > 0) {
            $moveTo = (int)$this->request->input('move_to', 0);
            if ($moveTo > 0 && $moveTo !== $id) {
                $target = DB::queryOne("SELECT id FROM resource_categories WHERE id=?", [$moveTo]);
                if (!$target) {
                    Flash::error(__('admin.category_target_not_found'));
                    return $this->redirect('/admin/categories');
                }
                DB::execute("UPDATE resources SET category_id=? WHERE category_id=?", [$moveTo, $id]);
                Flash::success(__('admin.category_migrated', ['count' => $resCount, 'name' => $cat['name']]));
            } else {
                Flash::error(__('admin.category_has_resources', ['count' => $resCount]));
                return $this->redirect('/admin/categories');
            }
        } else {
            Flash::success(__('admin.category_deleted', ['name' => $cat['name']]));
        }
        DB::execute("DELETE FROM resource_categories WHERE id=?", [$id]);
        return $this->redirect('/admin/categories');
    }

    // ===================== SEO 优化管理 =====================

    /** SEO 管理首页：全局配置 + 单页覆盖列表 + sitemap 状态 */
    public function seo(): Response
    {
        $globals = \App\Services\SeoService::globals();

        // seo_meta 覆盖列表（表可能未建，容错）
        $metas = [];
        try {
            $metas = DB::query("SELECT * FROM seo_meta ORDER BY route_key ASC");
        } catch (\Throwable $e) {
            $metas = [];
        }

        // sitemap 各数据源 URL 数量统计
        $sitemapStats = [
            'static'     => count(\App\Services\SeoService::staticPages()),
            'resources'  => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL"),
            'categories' => (int)DB::scalar("SELECT COUNT(*) FROM resource_categories"),
            'boards'     => (int)DB::scalar("SELECT COUNT(*) FROM forum_boards"),
            'threads'    => (int)DB::scalar("SELECT COUNT(*) FROM threads WHERE deleted_at IS NULL"),
            'stores'     => (int)DB::scalar("SELECT COUNT(*) FROM stores"),
            'users'      => (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
        ];

        return $this->view('admin/seo', [
            'title'        => __('admin.seo_management'),
            'globals'      => $globals,
            'metas'        => $metas,
            'sitemapStats' => $sitemapStats,
        ]);
    }

    /** 保存全局 SEO 配置 */
    public function saveSeoGlobals(): Response
    {
        $keys = [
            'seo_site_name', 'seo_default_description', 'seo_default_keywords',
            'seo_default_og_image', 'seo_default_robots', 'seo_sitemap_enabled',
            'seo_google_verification', 'seo_bing_verification', 'seo_baidu_verification',
            'seo_twitter_handle', 'seo_indexnow_key', 'seo_baidu_push_token',
        ];
        foreach ($keys as $k) {
            $v = (string)$this->request->input($k, '');
            if ($k === 'seo_sitemap_enabled') {
                $v = $v ? '1' : '0';
            }
            DB::execute(
                "INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)",
                [$k, $v]
            );
        }
        // IndexNow 要求根目录存在 {key}.txt（内容为 key 本身），否则推送会被拒
        self::syncIndexNowKeyFile();
        Flash::success(__('admin.seo_saved'));
        return $this->redirect('/admin/seo');
    }

    /** 根据 seo_indexnow_key 在 public 根目录生成/清理 {key}.txt（IndexNow 校验文件） */
    public static function syncIndexNowKeyFile(): void
    {
        $pub = dirname(__DIR__, 2) . '/public';
        $key = trim((string)DB::scalar("SELECT `value` FROM settings WHERE `key`='seo_indexnow_key'"));
        foreach (glob($pub . '/*.txt') ?: [] as $f) {
            if (preg_match('/^[A-Za-z0-9\-]{8,128}\.txt$/', basename($f))) @unlink($f);
        }
        if ($key !== '' && preg_match('/^[A-Za-z0-9\-]{8,128}$/', $key)) {
            @file_put_contents($pub . '/' . $key . '.txt', $key);
        }
    }

    /** 新增/更新单页 SEO 覆盖 */
    public function upsertSeoMeta(): Response
    {
        $routeKey = trim((string)$this->request->input('route_key', ''));
        if ($routeKey === '') {
            Flash::error(__('admin.seo_route_key_required'));
            return $this->redirect('/admin/seo');
        }
        $label       = trim((string)$this->request->input('label', ''));
        $title       = trim((string)$this->request->input('title', ''));
        $description = trim((string)$this->request->input('description', ''));
        $keywords    = trim((string)$this->request->input('keywords', ''));
        $ogImage     = trim((string)$this->request->input('og_image', ''));
        $canonical   = trim((string)$this->request->input('canonical_override', ''));
        $robots      = trim((string)$this->request->input('robots', '')) ?: 'index,follow';
        $include     = $this->request->input('include_in_sitemap', 0) ? 1 : 0;
        $priority    = max(0.0, min(1.0, (float)$this->request->input('priority', 0.5)));
        $changefreq  = (string)$this->request->input('changefreq', 'weekly');

        $exists = DB::scalar("SELECT 1 FROM seo_meta WHERE route_key=?", [$routeKey]);
        if ($exists) {
            DB::execute(
                "UPDATE seo_meta SET label=?, title=?, description=?, keywords=?, og_image=?, canonical_override=?, robots=?, include_in_sitemap=?, priority=?, changefreq=? WHERE route_key=?",
                [$label, $title ?: null, $description ?: null, $keywords ?: null, $ogImage ?: null, $canonical ?: null, $robots, $include, $priority, $changefreq, $routeKey]
            );
            Flash::success(__('admin.seo_override_updated', ['route_key' => $routeKey]));
        } else {
            DB::insert(
                "INSERT INTO seo_meta (route_key, label, title, description, keywords, og_image, canonical_override, robots, include_in_sitemap, priority, changefreq) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$routeKey, $label, $title ?: null, $description ?: null, $keywords ?: null, $ogImage ?: null, $canonical ?: null, $robots, $include, $priority, $changefreq]
            );
            Flash::success(__('admin.seo_override_created', ['route_key' => $routeKey]));
        }
        return $this->redirect('/admin/seo');
    }

    /** 删除单页 SEO 覆盖 */
    public function deleteSeoMeta(int $id): Response
    {
        DB::execute("DELETE FROM seo_meta WHERE id=?", [$id]);
        Flash::success(__('admin.seo_override_deleted'));
        return $this->redirect('/admin/seo');
    }
}
