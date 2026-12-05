<?php
namespace App\Controllers;

use App\Core\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Hash;
use App\Core\Response;
use function App\Core\{safe_exception_msg, __};
use App\Models\Badge;
use App\Models\User;
use App\Models\UserFollow;
use App\Services\BadgeService;
use App\Services\LevelService;
use App\Services\NotificationService;
use App\Services\UploadService;
use App\Services\IronService;
use App\Services\IpLocationService;
use App\Services\RateLimiter;
use App\Services\XpService;
use App\Services\SeoService;
use App\Core\ApiAuth;

class UserController extends Controller
{
    /** 个人主页（本人版）：仅本人与管理员可访问；其他人 302 到公开版 /member/{id} */
    /** 我发布的：本人全部资源管理列表（独立页，与会员主页不共用） */
    public function myResources(): Response
    {
        $uid = (int)Auth::id();
        $page = max(1, (int)$this->request->query('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        $total = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE user_id=? AND deleted_at IS NULL", [$uid]);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $resources = DB::query(
            "SELECT r.id, r.title, r.slug, r.status, r.price, r.currency, r.is_free, r.sales_count, r.cover_image, r.created_at,
                    c.name AS category_name
             FROM resources r LEFT JOIN resource_categories c ON c.id = r.category_id
             WHERE r.user_id = ? AND r.deleted_at IS NULL
             ORDER BY r.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            [$uid]
        );
        return $this->view('my/resources', [
            'title' => \App\Core\__('be.0149'),
            'resources' => $resources,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    public function show(int $id): Response
    {
        // 个人主页 /profile/{id} 仅本人与管理员可访问；其他人一律转到公开版个人主页
        if (!(Auth::check() && (Auth::id() == $id || Auth::isAdmin()))) {
            return $this->redirect('/member/' . $id);
        }
        return $this->renderProfile($id, false);
    }

    /** 个人主页（公开版）：任何人可访问，不含私有侧栏与本人专用按钮 */
    public function memberPublic(int $id): Response
    {
        return $this->renderProfile($id, true);
    }

    /** 组装个人主页数据并渲染（$public=true 为公开版，无守卫） */
    private function renderProfile(int $id, bool $public): Response
    {
        $userModel = new User();
        $user = $userModel->findWithLevel($id);
        if (!$user) {
            return $this->abort(404, __('user.not_found'));
        }

        // SEO：用户资料页
        $bio = !empty($user['bio']) ? SeoService::textSummary($user['bio'], 140) : __('user.seo_bio_fallback', ['name' => $user['username']]);
        SeoService::forEntity('profile', $id, [
            'title' => __('user.profile_title', ['name' => $user['username']]),
            'description' => __('user.seo_description', ['name' => $user['username'], 'bio' => $bio]),
            'keywords' => __('user.seo_keywords', ['name' => $user['username']]),
            'og_image' => $user['avatar'] ?? '',
            'canonical' => ($public ? '/member/' : '/profile/') . $id,
        ]);
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('nav.members'), 'url' => '/members'],
            ['name' => $user['username'], 'url' => ($public ? '/member/' : '/profile/') . $id],
        ]);

        $stats = $userModel->stats($id);
        $badges = (new Badge())->userBadges($id);
        $resources = DB::query(
            "SELECT * FROM resources WHERE user_id=? AND status='approved' AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 6",
            [$id]
        );
        $isFollowing = Auth::check() ? (new UserFollow())->isFollowing(Auth::id(), $id) : false;

        // 隐私设置（本人或管理员可看全部，其他用户按设置隐藏）
        $settings = DB::queryOne("SELECT * FROM user_settings WHERE user_id=?", [$id]);
        if (!$settings) {
            $settings = ['show_followers'=>1,'show_following'=>1,'show_badges'=>1,'show_resources'=>1,'show_stats'=>1,'show_location'=>1,'show_gender'=>1,'show_birthday'=>1];
        }
        // 公开版严格按公开视图（管理员也按隐私设置隐藏）；本人版允许管理员查看全部
        $isOwner = Auth::check() && (int)Auth::id() === $id;
        $isSelfOrAdmin = $public ? $isOwner : (Auth::check() && ((int)Auth::id() === $id || Auth::isAdmin()));
        if (!$isSelfOrAdmin) {
            if (!$settings['show_followers']) $user['followers_count'] = null;
            if (!$settings['show_following']) $user['following_count'] = null;
            if (!$settings['show_badges'])    $badges = [];
            if (!$settings['show_resources']) $resources = [];
            if (!$settings['show_stats'])     $stats = ['purchases'=>null,'resources'=>null,'sales'=>null,'reviews'=>null];
            $user['badges_count'] = $settings['show_badges'] ? $user['badges_count'] : null;
            // 所在地/性别/生日隐私
            if (empty($settings['show_location'])) $user['location'] = null;
            if (empty($settings['show_gender']))   $user['gender'] = null;
            if (empty($settings['show_birthday'])) $user['birthday'] = null;
        }

        return $this->view('users/show', [
            'title' => __('user.profile_title', ['name' => $user['username']]),
            'profile' => $user,
            'stats' => $stats,
            'badges' => $badges,
            'resources' => $resources,
            'isFollowing' => $isFollowing,
            'settings' => $settings,
            'isSelfOrAdmin' => $isSelfOrAdmin,
            'public' => $public,
        ]);
    }

    /** 某用户的徽章列表（本人版 /profile/{id}/badges）：仅本人与管理员可访问，其他人 302 到 /member/{id}/badges */
    public function badges(int $id): Response
    {
        return $this->renderBadges($id, false);
    }

    /** 某用户的徽章列表（公开版 /member/{id}/badges）：任何人可访问，无守卫 */
    public function badgesPublic(int $id): Response
    {
        return $this->renderBadges($id, true);
    }

    /** 组装徽章页数据并渲染（$public=true 为公开版） */
    private function renderBadges(int $id, bool $public): Response
    {
        // 徽章墙属于个人主页的一部分：本人版同样仅本人与管理员可访问；公开版不做守卫
        if (!$public && !(Auth::check() && (Auth::id() == $id || Auth::isAdmin()))) {
            return $this->redirect('/member/' . $id . '/badges');
        }

        $user = (new User())->find($id);
        if (!$user) return $this->abort(404, __('user.not_found'));

        // 隐私检查：公开版按公开视图，仅本人可绕过；本人版本人与管理员均可绕过
        $settings = DB::queryOne("SELECT show_badges FROM user_settings WHERE user_id=?", [$id]);
        $showBadges = $settings ? (int)$settings['show_badges'] : 1;
        $isSelfOrAdmin = $public
            ? (Auth::check() && (int)Auth::id() === $id)
            : (Auth::check() && (Auth::id() == $id || Auth::isAdmin()));
        if (!$showBadges && !$isSelfOrAdmin) {
            return $this->abort(403, __('user.badges_hidden'));
        }

        $badges = (new Badge())->userBadges($id);

        // 徽章图鉴（已获得 / 未获得 + 未获得项进度），供 profile-badges.html 结构使用
        $all = DB::query("SELECT * FROM badges ORDER BY id ASC");
        $unlocked = [];
        foreach ($badges as $b) {
            $unlocked[(int)$b['id']] = $b['awarded_at'];
        }
        $locked = array_values(array_filter($all, static fn(array $b): bool => !isset($unlocked[(int)$b['id']])));
        $progress = [];
        if ($isSelfOrAdmin) {
            foreach ($locked as $b) {
                $info = BadgeService::getProgress($id, (string)($b['auto_rule'] ?? ''));
                if ($info !== null) $progress[(int)$b['id']] = $info;
            }
        }

        return $this->view('users/badges', [
            'title' => __('user.badges_title', ['name' => $user['username']]),
            'user' => $user,
            'badges' => $badges,
            'locked' => $locked,
            'progress' => $progress,
            'unlockedCount' => count($unlocked),
            'totalCount' => count($all),
            'public' => $public,
        ]);
    }

    /** 个人设置页 */
    public function settings(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();
        $settings = DB::queryOne("SELECT * FROM user_settings WHERE user_id=?", [$uid]);
        if (!$settings) {
            $settings = ['show_followers'=>1,'show_following'=>1,'show_badges'=>1,'show_resources'=>1,'show_stats'=>1,'show_location'=>1,'show_gender'=>0,'show_birthday'=>0];
        }
        return $this->view('users/settings', [
            'title' => __('profile.settings_title'),
            'settings' => $settings,
            'apiTokens' => ApiAuth::listFor((int)$uid),
        ]);
    }

    public function saveSettings(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();
        $input = $this->request->input();
        $data = [
            'show_followers' => isset($input['show_followers']) ? 1 : 0,
            'show_following' => isset($input['show_following']) ? 1 : 0,
            'show_badges'    => isset($input['show_badges'])    ? 1 : 0,
            'show_resources' => isset($input['show_resources']) ? 1 : 0,
            'show_stats'     => isset($input['show_stats'])     ? 1 : 0,
            'show_location'  => isset($input['show_location'])  ? 1 : 0,
            'show_gender'    => isset($input['show_gender'])    ? 1 : 0,
            'show_birthday'  => isset($input['show_birthday'])  ? 1 : 0,
        ];
        $exists = DB::scalar("SELECT 1 FROM user_settings WHERE user_id=?", [$uid]);
        if ($exists) {
            DB::execute(
                "UPDATE user_settings SET show_followers=?, show_following=?, show_badges=?, show_resources=?, show_stats=?, show_location=?, show_gender=?, show_birthday=? WHERE user_id=?",
                [$data['show_followers'], $data['show_following'], $data['show_badges'], $data['show_resources'], $data['show_stats'], $data['show_location'], $data['show_gender'], $data['show_birthday'], $uid]
            );
        } else {
            DB::insert(
                "INSERT INTO user_settings (user_id, show_followers, show_following, show_badges, show_resources, show_stats, show_location, show_gender, show_birthday) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$uid, $data['show_followers'], $data['show_following'], $data['show_badges'], $data['show_resources'], $data['show_stats'], $data['show_location'], $data['show_gender'], $data['show_birthday']]
            );
        }
        Flash::success(__('user.settings_saved'));
        return $this->redirect('/settings');
    }

    /** 修改密码（个人设置页表单提交） */
    public function changePassword(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = (int)Auth::id();
        $input = $this->request->input();
        $current = (string)($input['current_password'] ?? '');
        $new = (string)($input['new_password'] ?? '');

        $user = DB::queryOne("SELECT id, username, password_hash FROM users WHERE id=? AND deleted_at IS NULL", [$uid]);
        if (!$user) return $this->redirect('/login');

        // 限流：15 分钟内当前密码错误 5 次即锁定，防止会话被盗后暴力猜解
        $ident = 'pwchange:' . $uid;
        if (RateLimiter::identifierFailureCount($ident, 'pwchange', 900) >= 5) {
            Flash::error(__('auth.account_locked_minutes', ['n' => 15]));
            return $this->redirect('/settings');
        }

        if ($current === '' || !Hash::verify($current, (string)$user['password_hash'])) {
            RateLimiter::recordIpAttempt(IpLocationService::clientIp(), 'pwchange', $ident, false);
            Flash::error(__('user.current_password_wrong'));
            return $this->redirect('/settings');
        }

        if (mb_strlen($new) < 8 || mb_strlen($new) > 64) {
            Flash::error(__('user.password_length_invalid'));
            return $this->redirect('/settings');
        }
        if (Hash::verify($new, (string)$user['password_hash'])) {
            Flash::error(__('user.password_same_as_old'));
            return $this->redirect('/settings');
        }
        if (preg_match('/^\d+$/', $new)) {
            Flash::error(__('auth.password_no_digits_only'));
            return $this->redirect('/settings');
        }

        // 改密同时递增会话版本：其他设备上的旧会话会在下次请求时被强制退出
        DB::execute(
            "UPDATE users SET password_hash=?, session_version=session_version+1, updated_at=NOW() WHERE id=?",
            [Hash::make($new), $uid]
        );
        // 当前设备同步到新版本，保持登录状态
        \App\Core\Auth::syncSessionVersion();
        RateLimiter::clearIdentifierFailures($ident, 'pwchange');
        Csrf::regenerate();
        // A 档安全通知：密码修改成功
        \App\Services\NotificationService::notify($uid, 'account_security', [
            'action'  => 'password_changed',
            'ip'      => IpLocationService::clientIp(),
            'message' => __('notification.account_security_msg'),
        ]);
        Flash::success(__('user.password_changed'));
        return $this->redirect('/settings');
    }

    public function edit(int $id): Response
    {
        if (Auth::id() != $id && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        $user = (new User())->findWithLevel($id);
        if (!$user) return $this->abort(404, __('user.not_found'));
        return $this->view('users/edit', ['title' => __('profile.edit_profile'), 'profile' => $user]);
    }

    public function update(int $id): Response
    {
        if (Auth::id() != $id && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        // 冷却：30 秒内不能重复编辑资料
        if (!RateLimiter::attempt(Auth::id(), 'edit_profile')) {
            $remain = RateLimiter::remaining(Auth::id(), 'edit_profile');
            Flash::error(__('error.rate_limit_seconds', ['seconds' => $remain]));
            return $this->redirect('/profile/' . $id . '/edit');
        }
        $input = $this->request->input();
        $bio = trim($input['bio'] ?? '');
        $location = trim($input['location'] ?? '');
        $gender = in_array($input['gender'] ?? '', ['male','female','other','secret'], true) ? $input['gender'] : 'secret';
        $birthday = trim($input['birthday'] ?? '');
        if ($birthday !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday)) {
            $birthday = null;
        } elseif ($birthday === '') {
            $birthday = null;
        }

        // 长度限制，防止超长文本 DoS / 垃圾内容
        if (mb_strlen($bio) > 500) {
            Flash::error(__('user.bio_too_long'));
            return $this->redirect('/profile/' . $id . '/edit');
        }
        if (mb_strlen($location) > 128) {
            Flash::error(__('user.location_too_long'));
            return $this->redirect('/profile/' . $id . '/edit');
        }

        // 用户名修改（24 小时一次）
        $newUsername = trim($input['username'] ?? '');
        $currentUser = (new User())->find($id);
        if (!$currentUser) return $this->abort(404, __('user.not_found'));
        $usernameChanged = false;
        if ($newUsername !== '' && $newUsername !== $currentUser['username']) {
            // 校验长度和字符
            if (mb_strlen($newUsername, 'UTF-8') < 3 || mb_strlen($newUsername, 'UTF-8') > 32) {
                Flash::error(__('user.username_length_invalid'));
                return $this->redirect('/profile/' . $id . '/edit');
            }
            if (!preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]+$/u', $newUsername)) {
                Flash::error(__('user.username_chars_invalid'));
                return $this->redirect('/profile/' . $id . '/edit');
            }
            // 24 小时冷却
            $cooldown = 86400;
            if (!empty($currentUser['username_changed_at'])) {
                $elapsed = time() - strtotime($currentUser['username_changed_at']);
                if ($elapsed < $cooldown) {
                    $remain = (int)ceil(($cooldown - $elapsed) / 3600);
                    Flash::error(__('user.username_rate_limit', ['hours' => $remain]));
                    return $this->redirect('/profile/' . $id . '/edit');
                }
            }
            // 唯一性检查（不区分大小写）
            $exists = DB::scalar("SELECT 1 FROM users WHERE LOWER(username) = LOWER(?) AND id <> ? AND deleted_at IS NULL", [$newUsername, $id]);
            if ($exists) {
                Flash::error(__('user.username_taken'));
                return $this->redirect('/profile/' . $id . '/edit');
            }
            DB::execute("UPDATE users SET username=?, username_changed_at=NOW() WHERE id=?", [$newUsername, $id]);
            $usernameChanged = true;
        }

        DB::execute(
            "UPDATE users SET bio=?, location=?, gender=?, birthday=? WHERE id=?",
            [$bio, $location, $gender, $birthday, $id]
        );
        Flash::success($usernameChanged ? __('user.profile_and_username_updated') : __('user.profile_updated'));
        return $this->redirect('/profile/' . $id);
    }

    public function uploadAvatar(int $id): Response
    {
        if (Auth::id() != $id) {
            return $this->abort(403, __('error.permission_denied'));
        }
        $file = $this->request->file('avatar');
        if (!$file) {
            Flash::error(__('user.no_file_selected'));
            return $this->redirect('/profile/' . $id . '/edit');
        }
        $result = UploadService::upload($file, 'image', 'avatars', 2 * 1024 * 1024);
        if (!$result['ok']) {
            Flash::error($result['error']);
            return $this->redirect('/profile/' . $id . '/edit');
        }
        DB::execute("UPDATE users SET avatar=? WHERE id=?", [$result['path'], $id]);
        Flash::success(__('user.avatar_updated'));
        return $this->redirect('/profile/' . $id);
    }

    /** 上传个人主页背景 */
    public function uploadProfileBg(int $id): Response
    {
        if (Auth::id() != $id) {
            return $this->abort(403, __('error.permission_denied'));
        }
        $file = $this->request->file('profile_bg');
        if (!$file) {
            Flash::error(__('user.no_file_selected'));
            return $this->redirect('/profile/' . $id . '/edit');
        }
        // 限制 2MB（UploadService::upload 无 max size 参数，需手动校验）
        if ($file['error'] === UPLOAD_ERR_OK && $file['size'] > 2 * 1024 * 1024) {
            Flash::error(__('user.profile_bg_too_large'));
            return $this->redirect('/profile/' . $id . '/edit');
        }
        $result = UploadService::upload($file, 'image', 'profile_bgs');
        if (!$result['ok']) {
            Flash::error($result['error']);
            return $this->redirect('/profile/' . $id . '/edit');
        }
        DB::execute("UPDATE users SET profile_bg=? WHERE id=?", [$result['path'], $id]);
        Flash::success(__('user.profile_bg_updated'));
        return $this->redirect('/profile/' . $id);
    }

    public function follow(int $id): Response
    {
        if (Auth::id() == $id) {
            Flash::error(__('user.cannot_follow_self'));
            return $this->back();
        }
        // 冷却：10 秒内不能重复关注操作，防刷
        if (!RateLimiter::attempt(Auth::id(), 'follow_user')) {
            $remain = RateLimiter::remaining(Auth::id(), 'follow_user');
            Flash::error(__('error.rate_limit_seconds', ['seconds' => $remain]));
            return $this->back();
        }
        $affected = DB::execute("INSERT IGNORE INTO user_follows (follower_id, followee_id) VALUES (?, ?)", [Auth::id(), $id]);
        if ($affected > 0) {
            NotificationService::notify($id, 'new_follow', [
                'follower_id' => Auth::id(),
                'follower_name' => Auth::user()['username'] ?? '',
            ]);
            XpService::awardOnceForTarget($id, 10, 'followed', Auth::id());
        }
        Flash::success(__('user.followed'));
        return $this->back();
    }

    public function unfollow(int $id): Response
    {
        DB::execute("DELETE FROM user_follows WHERE follower_id=? AND followee_id=?", [Auth::id(), $id]);
        Flash::success(__('user.unfollowed'));
        return $this->back();
    }

    public function followers(int $id): Response
    {
        $user = (new User())->find($id);
        if (!$user) return $this->abort(404, __('user.not_found'));
        $list = $this->withMemberMeta((new UserFollow())->followers($id));
        return $this->view('users/list', [
            'title' => __('user.followers_title', ['name' => $user['username']]),
            'heading' => __('user.followers_heading'),
            'user' => $user,
            'list' => $list,
        ]);
    }

    public function following(int $id): Response
    {
        $user = (new User())->find($id);
        if (!$user) return $this->abort(404, __('user.not_found'));
        $list = $this->withMemberMeta((new UserFollow())->following($id));
        return $this->view('users/list', [
            'title' => __('user.following_title', ['name' => $user['username']]),
            'heading' => __('user.following_heading'),
            'user' => $user,
            'list' => $list,
        ]);
    }

    /** 为关注者/关注列表补充等级信息（供 members.html 会员卡片使用） */
    private function withMemberMeta(array $list): array
    {
        if (empty($list)) return $list;
        $ids = array_map(static fn(array $r): int => (int)$r['id'], $list);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = DB::query(
            "SELECT u.id, u.role, l.name AS level_name, l.color AS level_color, l.level_number
             FROM users u LEFT JOIN user_levels l ON l.id = u.level_id
             WHERE u.id IN ({$in})",
            $ids
        );
        $meta = [];
        foreach ($rows as $row) {
            $meta[(int)$row['id']] = $row;
        }
        foreach ($list as &$item) {
            $m = $meta[(int)$item['id']] ?? [];
            $item['role'] = $m['role'] ?? 'user';
            $item['level_name'] = $m['level_name'] ?? null;
            $item['level_color'] = $m['level_color'] ?? null;
            $item['level_number'] = $m['level_number'] ?? null;
        }
        unset($item);
        return $list;
    }

    public function purchases(int $id): Response
    {
        if (Auth::id() != $id && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        $user = (new User())->find($id);
        $purchases = DB::query(
            "SELECT p.*, r.title, r.slug, r.version, r.cover_image, r.user_id AS author_id, u.username AS author_name, r.currency
             FROM resource_purchases p
             JOIN resources r ON r.id = p.resource_id
             JOIN users u ON u.id = r.user_id
             WHERE p.buyer_id = ? ORDER BY p.created_at DESC",
            [$id]
        );
        return $this->view('users/purchases', [
            'title' => __('profile.my_purchases'),
            'user' => $user,
            'purchases' => $purchases,
        ]);
    }

    public function sales(int $id): Response
    {
        if (Auth::id() != $id && !Auth::isAdmin()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        $user = (new User())->find($id);
        $sales = DB::query(
            "SELECT p.*, r.title, r.slug, r.version, r.cover_image, r.currency,
                    o.platform_fee, o.seller_amount, u.username AS buyer_name
             FROM resource_purchases p
             JOIN resources r ON r.id = p.resource_id
             JOIN users u ON u.id = p.buyer_id
             LEFT JOIN orders o ON o.id = p.order_id
             WHERE r.user_id = ? ORDER BY p.created_at DESC",
            [$id]
        );
        return $this->view('users/sales', [
            'title' => __('profile.my_sales'),
            'user' => $user,
            'sales' => $sales,
        ]);
    }


    /** 会员列表 */
    public function members(): Response
    {
        // SEO：会员列表
        SeoService::forRoute('members_list', [
            'title' => __('profile.members_title'),
            'description' => __('user.seo_members_description'),
            'keywords' => __('user.seo_members_keywords'),
        ]);
        SeoService::canonical('/members');
        SeoService::breadcrumbs([
            ['name' => __('nav.home'), 'url' => '/'],
            ['name' => __('nav.members'), 'url' => '/members'],
        ]);

        $page = max(1, (int)($this->request->query('page', 1)));
        $perPage = 30;
        $offset = ($page - 1) * $perPage;
        $total = (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status='active'");
        $totalPages = max(1, (int)ceil($total / $perPage));
        $members = DB::query(
            "SELECT u.id, u.username, u.avatar, u.created_at, u.role,
                    l.name AS level_name, l.color AS level_color, l.level_number
             FROM users u LEFT JOIN user_levels l ON l.id = u.level_id
             WHERE u.deleted_at IS NULL AND u.status='active'
             ORDER BY u.created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        return $this->view('users/members', [
            'title' => __('profile.members_title'),
            'members' => $members,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'resourceCount' => (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='approved' AND deleted_at IS NULL"),
            'purchaseCount' => (int)DB::scalar("SELECT COUNT(*) FROM resource_purchases"),
        ]);
    }

    /** 等级进度 API（AJAX） */
    public function levelProgress(int $id): Response
    {
        $user = DB::queryOne("SELECT id, username FROM users WHERE id=? AND deleted_at IS NULL", [$id]);
        if (!$user) {
            return Response::json(['success' => false, 'error' => __('user.not_found')]);
        }
        $progress = XpService::getProgress($id);
        return Response::json([
            'success' => true,
            'user' => ['id' => (int)$user['id'], 'username' => $user['username']],
            'progress' => $progress,
        ]);
    }

    /** 生成QQ绑定码 */
    public function qqBindCode(): Response
    {
        if (!Auth::check()) return Response::json(['success'=>false,'error'=>'not_logged_in'], 401);
        $uid = Auth::id();
        // 清理过期和已用码
        DB::execute("DELETE FROM qq_bind_codes WHERE user_id=? OR expires_at < NOW()", [$uid]);
        // 生成6位随机码
        $code = strtoupper(substr(str_replace(['+','/','='], '', base64_encode(random_bytes(6))), 0, 6));
        $expires = date('Y-m-d H:i:s', time() + 600); // 10分钟有效
        DB::execute("INSERT INTO qq_bind_codes (code, user_id, expires_at) VALUES (?, ?, ?)", [$code, $uid, $expires]);
        return Response::json(['success'=>true,'code'=>$code,'expires_in'=>600]);
    }

    /** 机器人回调：验证绑定码并绑定QQ openid */
    public function qqBindCallback(): Response
    {
        $input = $this->request->input();
        $code = strtoupper(trim($input['code'] ?? ''));
        $openid = trim($input['openid'] ?? '');
        if (!$code || !$openid) return Response::json(['success'=>false,'error'=>'missing_params'], 400);
        $row = DB::queryOne("SELECT * FROM qq_bind_codes WHERE code=? AND used=0 AND expires_at > NOW()", [$code]);
        if (!$row) return Response::json(['success'=>false,'error'=>'invalid_or_expired_code']);
        $uid = (int)$row['user_id'];

        // 一个QQ号不支持重复绑定dupe账号
        $boundUser = DB::queryOne("SELECT id, username FROM users WHERE qq_openid=?", [$openid]);
        if ($boundUser && (int)$boundUser['id'] !== $uid) {
            return Response::json(['success'=>false,'error'=>'qq_already_bound','message'=>\App\Core\__('be.0222')]);
        }
        // 该账号已绑定过QQ（已绑定自己），不重复发券
        $alreadyBound = (bool)$boundUser;

        // 绑定
        DB::execute("UPDATE users SET qq_openid=? WHERE id=?", [$openid, $uid]);
        DB::execute("UPDATE qq_bind_codes SET used=1 WHERE code=?", [$code]);

        // 首次绑定QQ才发券；每个 QQ 仅发放一次奖励（解绑后再绑定其他账号不重复发放）
        if (!$alreadyBound) {
            $rewardedBefore = (int)DB::scalar("SELECT COUNT(*) FROM qq_rewarded_openids WHERE openid=?", [$openid]);
            if ($rewardedBefore === 0) {
                // 标记该 QQ 已使用绑定奖励资格（即使后续判定可疑不发券，也不再重复发放）
                DB::execute("INSERT IGNORE INTO qq_rewarded_openids (openid, user_id) VALUES (?, ?)", [$openid, $uid]);
                // 反作弊：同一注册IP下已有其他绑定过QQ的账号，交由 AI 判定是否多开小号；可疑则不发券并限制购买
                $dupUsers = DB::query(
                    "SELECT u2.id, u2.username, u2.email, u2.register_ip, u2.register_ua, u2.register_fp, u2.qq_openid, u2.created_at
                     FROM users u1
                     JOIN users u2 ON u2.register_ip = u1.register_ip AND u2.id <> u1.id
                     WHERE u1.id = ? AND u1.register_ip IS NOT NULL AND u1.register_ip <> ''
                       AND u2.qq_openid IS NOT NULL AND u2.deleted_at IS NULL
                     LIMIT 5",
                    [$uid]
                );
                $grantVoucher = true;
                if (!empty($dupUsers)) {
                    $grantVoucher = \App\Services\AntiCheatService::handleDupIpAccounts($uid, $dupUsers, 'qq_bind');
                }
                if ($grantVoucher) {
                    try {
                        \App\Services\VoucherService::grant($uid, \App\Services\VoucherService::QQ_SIGNUP_COUNT, 'qq_bind');
                    } catch (\Throwable $e) {
                        error_log('[QQ绑定] 发券失败: ' . $e->getMessage());
                    }
                }
            }
        }

        $user = DB::queryOne("SELECT username FROM users WHERE id=?", [$uid]);
        return Response::json(['success'=>true,'username'=>$user['username']]);
    }

    /** 解绑当前账号的 QQ（解绑后该 QQ 可绑定其他账号，但不重复发放奖励） */
    public function qqUnbind(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = (int)Auth::id();
        $user = DB::queryOne("SELECT qq_openid FROM users WHERE id=?", [$uid]);
        if (!$user || empty($user['qq_openid'])) {
            Flash::info(\App\Core\__('be.0143'));
            return $this->redirect('/notifications');
        }
        DB::execute("UPDATE users SET qq_openid=NULL WHERE id=?", [$uid]);
        DB::execute("DELETE FROM qq_bind_codes WHERE user_id=?", [$uid]);
        error_log("[QQ解绑] uid={$uid} 已解除绑定");
        Flash::success(\App\Core\__('be.0136'));
        return $this->redirect('/notifications');
    }

    /** QQ机器人：每日签到 */
    public function qqCheckin(): Response
    {
        $openid = trim($this->request->input('openid') ?? '');
        if (!$openid) return Response::json(['success'=>false,'error'=>'missing_openid'], 400);

        $user = DB::queryOne("SELECT id, username, avatar, profile_bg, level_id, bio FROM users WHERE qq_openid=?", [$openid]);
        if (!$user) return Response::json(['success'=>false,'error'=>'not_bound','message'=>\App\Core\__('be.0242')]);

        $uid = (int)$user['id'];
        $today = date('Y-m-d');

        // 今日已签到
        $exists = DB::scalar("SELECT 1 FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $today]);
        if ($exists) {
            $streak = (int)DB::scalar("SELECT streak FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $today]);
            return Response::json(['success'=>false,'error'=>'already_checked','message'=>\App\Core\__('be.0045', ['p0'=>$streak])]);
        }

        // 计算连签
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $y = DB::queryOne("SELECT streak FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $yesterday]);
        $streak = $y ? (int)$y['streak'] + 1 : 1;
        $reward = 20 + ($streak >= 2 ? 5 : 0);

        DB::begin();
        try {
            DB::insert("INSERT INTO user_checkins (user_id, checkin_date, streak, iron_earned, source) VALUES (?, ?, ?, ?, 'qq')", [$uid, $today, $streak, $reward]);
            // 每日 QQ 签到名次额外奖励：第1 +50、第2 +30、第3 +20
            $cid = (int)DB::scalar("SELECT id FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $today]);
            $rank = (int)DB::scalar("SELECT COUNT(*) FROM user_checkins WHERE checkin_date=? AND source='qq' AND id<=?", [$today, $cid]);
            $bonusMap = [1 => 50, 2 => 30, 3 => 20];
            $bonus = $bonusMap[$rank] ?? 0;
            if ($bonus > 0) {
                $reward += $bonus;
                DB::execute("UPDATE user_checkins SET iron_earned=? WHERE id=?", [$reward, $cid]);
            }
            \App\Services\IronService::award($uid, $reward, 'checkin', \App\Core\__('be.0021'), false);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return Response::json(['success'=>false,'error'=>'db_error','message'=>\App\Core\__('be.0205')]);
        }

        $balance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$uid]);
        return Response::json([
            'success' => true,
            'username' => $user['username'],
            'streak' => $streak,
            'reward' => $reward,
            'rank' => $rank,
            'bonus' => $bonus,
            'balance' => $balance,
            'card' => $this->qqCard($user, $balance),
            'message' => \App\Core\__('be.0206', ['p0'=>$streak, 'p1'=>$reward])
        ]);
    }

    /** QQ 卡片所需用户资料 */
    private function qqCard(array $user, int $balance): array
    {
        $lv = !empty($user['level_id'])
            ? DB::queryOne("SELECT level_number, name, color FROM user_levels WHERE id = ?", [$user['level_id']])
            : null;
        $base = 'https://dupeforums.net/';
        return [
            'uid' => (int)$user['id'],
            'username' => $user['username'],
            'level_number' => $lv ? (int)$lv['level_number'] : 0,
            'level_name' => $lv ? $lv['name'] : '',
            'level_color' => $lv ? $lv['color'] : '#f0a821',
            'bio' => (string)($user['bio'] ?? ''),
            'avatar' => !empty($user['avatar']) ? $base . ltrim($user['avatar'], '/') : '',
            'profile_bg' => !empty($user['profile_bg']) ? $base . ltrim($user['profile_bg'], '/') : '',
            'iron_balance' => $balance,
        ];
    }

    /** QQ机器人：签退（收回今日签到铁锭，需今日已签到且未签退） */
    public function qqCheckout(): Response
    {
        $openid = trim($this->request->input('openid') ?? '');
        if (!$openid) return Response::json(['success'=>false,'error'=>'missing_openid'], 400);

        $user = DB::queryOne("SELECT id, username, avatar, profile_bg, level_id, bio FROM users WHERE qq_openid=?", [$openid]);
        if (!$user) return Response::json(['success'=>false,'error'=>'not_bound','message'=>\App\Core\__('be.0242')]);

        $uid = (int)$user['id'];
        $today = date('Y-m-d');
        $row = DB::queryOne("SELECT id, iron_earned, checked_out_at FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $today]);
        if (!$row) return Response::json(['success'=>false,'error'=>'not_checked','message'=>\App\Core\__('be.0298')]);
        if ($row['checked_out_at'] !== null) return Response::json(['success'=>false,'error'=>'already_out','message'=>\App\Core\__('be.0299')]);

        $amount = (int)$row['iron_earned'];
        DB::begin();
        try {
            $ok = \App\Services\IronService::spend($uid, $amount, 'checkout', \App\Core\__('be.0302'), false);
            if (!$ok) {
                DB::rollBack();
                return Response::json(['success'=>false,'error'=>'insufficient','message'=>\App\Core\__('be.0301')]);
            }
            DB::execute("UPDATE user_checkins SET checked_out_at=NOW() WHERE id=? AND checked_out_at IS NULL", [(int)$row['id']]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return Response::json(['success'=>false,'error'=>'db_error','message'=>\App\Core\__('be.0205')]);
        }

        $balance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$uid]);
        return Response::json([
            'success' => true,
            'username' => $user['username'],
            'reclaimed' => $amount,
            'balance' => $balance,
            'card' => $this->qqCard($user, $balance),
            'message' => \App\Core\__('be.0300', ['p0'=>$amount, 'p1'=>$balance]),
        ]);
    }

    /** QQ机器人：查看资源最新版本 */
    public function qqSearch()
    {
        $q = trim($_GET['q'] ?? '');
        if (!$q) return \App\Core\Response::json(['results' => []]);
        $rows = \App\Core\DB::query(
            "SELECT r.id, r.title, r.slug, MAX(rv.version) as version
             FROM resources r
             LEFT JOIN resource_versions rv ON r.id = rv.resource_id
             WHERE r.status='approved' AND r.deleted_at IS NULL AND r.title LIKE ?
             GROUP BY r.id, r.title, r.slug
             ORDER BY r.sales_count DESC LIMIT 5",
            ["%$q%"]
        );
        $results = [];
        foreach ($rows as $r) {
            $results[] = [
                'title' => $r['title'],
                'url' => 'https://dupeforums.net/resources/' . $r['slug'] . '.' . $r['id'],
                'version' => $r['version']
            ];
        }
        return \App\Core\Response::json(['results' => $results]);
    }

    public function qqResourceInfo(int $id): Response
    {
        $res = DB::queryOne("SELECT id, title, slug, version, price, is_free, status FROM resources WHERE id=? AND status='approved'", [$id]);
        if (!$res) return Response::json(['success'=>false,'error'=>'not_found','message'=>\App\Core\__('be.0260')]);

        // 获取最新版本
        $latest = DB::queryOne("SELECT version, changelog, created_at FROM resource_versions WHERE resource_id=? ORDER BY created_at DESC, id DESC LIMIT 1", [$id]);
        $ver = $latest ? $latest['version'] : $res['version'];

        return Response::json([
            'success' => true,
            'id' => (int)$res['id'],
            'title' => $res['title'],
            'version' => $ver,
            'price' => $res['is_free'] ? \App\Core\__('be.0062') : ('$' . $res['price']),
            'changelog' => $latest ? mb_substr((string)$latest['changelog'], 0, 200) : '',
            'url' => 'https://dupeforums.net/resources/' . $res['slug'] . '.' . (int)$res['id']
        ]);
    }

}
