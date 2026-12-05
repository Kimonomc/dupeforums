<?php /** 用户主页 —— heiziyuan profile.html 结构 + PHP 数据绑定 */
use App\Core\View;
use App\Core\Auth;
use function App\Core\{__, e, url, csrf_field, level_label, level_name_cn, role_label, badge_icon};

$profile = $profile ?? null;
$stats = $stats ?? [];
$badges = $badges ?? [];
$resources = $resources ?? [];
$isFollowing = $isFollowing ?? false;
$settings = $settings ?? ['show_followers'=>1,'show_following'=>1,'show_badges'=>1,'show_resources'=>1,'show_stats'=>1];
$isSelfOrAdmin = $isSelfOrAdmin ?? false;
$public = $public ?? false;
$store = $store ?? null;
$storeResCount = $storeResCount ?? 0;
$me = Auth::user();

if (!$profile) {
    echo '<section class="page"><div class="wrap"><div class="empty reveal"><h3>' . e(__('profile.not_found')) . '</h3></div></div></section>';
    return;
}

$uid = (int)$profile['id'];
$username = (string)$profile['username'];
$role = (string)($profile['role'] ?? 'user');
$levelNumber = (isset($profile['level_number']) && $profile['level_number'] !== null) ? (int)$profile['level_number'] : null;
$levelColor = !empty($profile['level_color']) ? (string)$profile['level_color'] : '#ff9800';
$levelName = level_name_cn($profile['level_name'] ?? null);
$isSelf = $me && (int)$me['id'] === $uid;

// 等级档位中文名（对齐 heiziyuan 设计稿：新手 / 学徒 / 进阶 / 专家 / 大师）
$levelTier = static function (?int $n): string {
    if ($n === null || $n <= 0) return '';
    // 档位表与 heiziyuan/ranks.html 一致：Lv.1-2 新手 / Lv.3-4 学徒 / Lv.5-6 进阶 / Lv.7-8 专家 / Lv.9+ 大师
    if ($n <= 2) return \App\Core\__('ui2c.0147');
    if ($n <= 4) return \App\Core\__('ui2c.0091');
    if ($n <= 6) return \App\Core\__('ui2c.0239');
    if ($n <= 8) return \App\Core\__('ui2c.0031');
    return \App\Core\__('ui2c.0090');
};

// 账户侧栏身份文案（与其它账户页统一：Lv.N）
$acctMeta = trim((string)($profile['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

$isOnline = !empty($profile['last_seen']) && (time() - strtotime((string)$profile['last_seen'])) < 300;

$avatar = !empty($profile['avatar']) ? url('/' . ltrim($profile['avatar'], '/')) : url('/uploads/avatars/default.png');
$bg = !empty($profile['profile_bg']) ? url('/' . ltrim($profile['profile_bg'], '/')) : '';

// 等级经验进度
$xpInfo = \App\Services\XpService::getProgress($uid);

$genderMap = ['male'=>__('profile.male'),'female'=>__('profile.female'),'other'=>__('profile.other'),'secret'=>__('profile.not_set')];

// 页头简介
$leadParts = [];
if ($role === 'admin') { $leadParts[] = role_label('admin'); }
elseif ($levelName !== '') { $leadParts[] = $levelName; }
if (($stats['resources'] ?? null) !== null) { $leadParts[] = \App\Core\__('ui2c.0099') . (int)$stats['resources'] . \App\Core\__('ui2c.0010'); }
$lead = implode(' · ', $leadParts);

// 统计块取值（隐藏时显示占位）
$statVal = static function ($v): string {
    return $v === null ? '<b>-</b>' : '<b data-count="' . (int)$v . '">0</b>';
};
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/members') ?>"><?= \App\Core\__('nav.members') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= e($username) ?></span></nav>
    <div class="pagehead">
      <div><h1><?= e($username) ?></h1><?php if ($lead !== ''): ?><p class="lead"><?= e($lead) ?></p><?php endif; ?></div>
    </div>
  </div>
  <div class="wrap">
    <?php if (!$public): ?>
    <div class="acct">
      <aside class="acctnav">
        <div class="acctnav__u">
          <span class="av av--lg" style="padding:0;overflow:hidden;background:none"><img src="<?= e($avatar) ?>" alt="<?= e($username) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <span><b><?= e($username) ?></b><em><?= e($acctMeta) ?></em></span>
        </div>
        <a href="<?= url('/profile/' . $uid) ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('user.profile') ?></a>
        <a href="<?= url('/notifications') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('user.notifications') ?><?php if (\App\Core\notif_unread() > 0): ?><span class="n"><?= \App\Core\notif_unread() ?></span><?php endif; ?></a>
        <a href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('user.messages') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('user.wallet') ?></a>
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a><a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a>
        <a href="<?= url('/users/' . $uid . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= \App\Core\url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.my_disputes') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('profile.settings_title') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <?php endif; ?>
      <div>
        <div class="phero reveal">
          <div class="phero__bg"><?php if ($bg !== ''): ?><img src="<?= e($bg) ?>" alt="<?= e(__('profile.bg_alt', ['name' => $username])) ?>" /><?php endif; ?></div>
          <div class="phero__in">
            <div class="phero__row">
              <span class="phero__ava"><img src="<?= e($avatar) ?>" alt="<?= e($username) ?>" /></span>
              <div class="phero__who">
                <h1><?= e($username) ?></h1>
                <div class="phero__tags">
                  <?php if ($role === 'admin'): ?><span class="tag tag--hot"><?= e(role_label('admin')) ?></span><?php endif; ?>
                  <?php if ($levelNumber): ?><span class="lvchip" data-level-user-id="<?= $uid ?>" style="--lv:<?= e($levelColor) ?>;cursor:pointer"><?= e(level_label($levelNumber)) ?></span><?php endif; ?>
                  <?php if ($isOnline): ?><span class="tag tag--soft"><?= \App\Core\__('profile.online') ?></span><?php endif; ?>
                </div>
              </div>
              <div class="phero__act">
                <?php if ($me && !$isSelf): ?>
                  <?php if ($isFollowing): ?>
                    <form method="post" action="<?= url('/users/' . $uid . '/unfollow') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn--outline btn--sm" type="submit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('profile.unfollow') ?></button></form>
                  <?php else: ?>
                    <form method="post" action="<?= url('/users/' . $uid . '/follow') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('profile.following') ?></button></form>
                  <?php endif; ?>
                  <a class="btn btn--outline btn--sm" href="<?= url('/messages/create?to=' . urlencode($username)) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('profile.send_message') ?></a>
                  <a class="btn btn--outline btn--sm" href="<?= url(($public ? '/member/' : '/profile/') . $uid . '/badges') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg><?= \App\Core\__('profile.view_badges') ?></a>
                <?php elseif ($isSelf): ?>
                  <?php if (!$public): ?>
                  <a class="btn btn--primary btn--sm" href="<?= url('/profile/' . $uid . '/edit') ?>"><?= \App\Core\__('profile.edit_profile') ?></a>
                  <?php else: ?>
                  <a class="btn btn--outline btn--sm" href="<?= url(($public ? '/member/' : '/profile/') . $uid . '/badges') ?>"><?= \App\Core\__('profile.view_badges') ?></a>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
            <?php if (!empty($profile['bio'])): ?><p class="phero__bio"><?= e($profile['bio']) ?></p><?php endif; ?>
            <div class="phero__facts">
              <span><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.registered_at') ?> <?= e(date('Y-m-d', strtotime((string)$profile['created_at']))) ?></span>
              <?php if (!empty($profile['location'])): ?><span><?= \App\Core\__('ui2b.0142') ?><?= e($profile['location']) ?></span><?php endif; ?>
              <?php if (!empty($profile['birthday'])): ?><span><?= \App\Core\__('ui2b.0164') ?><?= e($profile['birthday']) ?></span><?php endif; ?>
              <?php if (!empty($profile['gender']) && $profile['gender'] !== 'secret'): ?><span><?= \App\Core\__('ui2b.0141') ?><?= e($genderMap[$profile['gender']] ?? $profile['gender']) ?></span><?php endif; ?>
              <?php
              $factLinks = [];
              if (($profile['followers_count'] ?? null) !== null) $factLinks[] = '<a href="' . url('/users/' . $uid . '/followers') . '">' . __('profile.followers') . ' ' . (int)$profile['followers_count'] . '</a>';
              if (($profile['following_count'] ?? null) !== null) $factLinks[] = '<a href="' . url('/users/' . $uid . '/following') . '">' . __('profile.following') . ' ' . (int)$profile['following_count'] . '</a>';
              if (($profile['badges_count'] ?? null) !== null) $factLinks[] = '<a href="' . url(($public ? '/member/' : '/profile/') . $uid . '/badges') . '">' . __('profile.badges') . ' ' . (int)$profile['badges_count'] . '</a>';
              if (!empty($factLinks)) echo '<span>' . implode(' · ', $factLinks) . '</span>';
              ?>
            </div>
          </div>
        </div>

        <?php if ($isSelfOrAdmin || (!empty($settings['show_stats']) && ($stats['purchases'] ?? null) !== null)): ?>
        <div class="st4 reveal" style="margin-bottom:16px">
          <div><span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span><?= $statVal($stats['resources'] ?? null) ?><span><?= \App\Core\__('profile.resource_count') ?></span></div>
          <div><span class="ico" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span><?= $statVal($stats['reviews'] ?? null) ?><span><?= \App\Core\__('profile.review_count') ?></span></div>
          <div><span class="ico" style="background:var(--iron-soft);color:var(--iron)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><?= $statVal($stats['purchases'] ?? null) ?><span><?= \App\Core\__('profile.purchase_count') ?></span></div>
          <div><span class="ico" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span><?= $statVal($stats['sales'] ?? null) ?><span><?= \App\Core\__('profile.sale_count') ?></span></div>
        </div>
        <?php endif; ?>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('profile.level_progress') ?></h3><span class="sp"><?= e(level_label($xpInfo['level_number'])) ?><?php $xpTier = $levelTier((int)$xpInfo['level_number']); ?><?= $xpTier !== '' ? ' · ' . e($xpTier) : '' ?></span></div>
          <div style="display:flex;align-items:center;gap:14px">
            <span class="lvchip" data-level-user-id="<?= $uid ?>" style="--lv:<?= e($xpInfo['level_color']) ?>;font-size:.82rem;padding:6px 12px;cursor:pointer"><?= e(level_label($xpInfo['level_number'])) ?></span>
            <div style="flex:1;min-width:0">
              <div class="lvbar"><i data-load="<?= (int)$xpInfo['progress'] ?>"></i></div>
              <div class="lvn">
                <span><?= \App\Core\__('ui2b.0174') ?><?= (int)$xpInfo['xp'] ?> / <?= (int)$xpInfo['next_min_xp'] ?></span>
                <?php if (!empty($xpInfo['next_level_name'])): ?>
                  <span><?= (int)$xpInfo['progress'] ?>% → <?= e($xpInfo['next_level_name']) ?></span>
                <?php else: ?>
                  <span><?= \App\Core\__('ui2.ui_d28129c0') ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php if (!empty($xpInfo['next_level_name'])): ?>
          <p style="margin:14px 0 0;font-size:.8rem;color:var(--faint)"><?= \App\Core\__('ui2b.0183') ?><?= e($xpInfo['next_level_name']) ?><?= \App\Core\__('ui2b.0088') ?><?= max(0, (int)$xpInfo['next_min_xp'] - (int)$xpInfo['xp']) ?><?= \App\Core\__('ui2b.0081') ?></p>
          <?php else: ?>
          <p style="margin:14px 0 0;font-size:.8rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_d2b0e1d5') ?></p>
          <?php endif; ?>
        </div>

        <?php if (!empty($badges)): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('profile.badges') ?></h3><span class="sp"><a style="color:var(--brand)" href="<?= url(($public ? '/member/' : '/profile/') . $uid . '/badges') ?>"><?= \App\Core\__('ui2b.0157') ?><?= $public && !$isSelf ? \App\Core\__('ui2c.0002') : \App\Core\__('ui2c.0132') ?> <?= count($badges) ?><?= \App\Core\__('ui2b.0069') ?></a></span></div>
          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px">
            <?php foreach (array_slice($badges, 0, 4) as $b): ?>
            <div style="text-align:center">
              <span style="display:grid;place-items:center;width:100%;aspect-ratio:1;max-width:68px;margin:0 auto 8px;border-radius:16px;background:linear-gradient(150deg,var(--gold-soft),#FBF6E4);border:1px solid #F0E2BC"><?= badge_icon((string)$b['icon'], 32) ?></span>
              <b style="font-size:.78rem;font-weight:600"><?= e($b['name']) ?></b>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($resources)): ?>
        <div class="pnl reveal" id="resources">
          <div class="pnl__h"><h3><?= \App\Core\__('profile.recent_resources') ?></h3></div>
          <div class="rlist">
            <?php foreach ($resources as $r): ?>
              <?= App\Core\View::partial('resource_card', ['r' => array_merge($r, ['author_name' => $username]), 'variant' => 'row', 'reveal' => false]) ?>
            <?php endforeach; ?>
          </div>
        </div>
        <?php else: ?>
        <span id="resources" aria-hidden="true"></span>
        <?php endif; ?>

      </div>
      <?php if (!$public): ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php /* Dupe Intelligence：个人主页右下角的 AI 助手入口 */ ?>
<?= View::partial('ai_assistant', ['aiPage' => 'profile', 'aiUserId' => $uid, 'aiUserName' => $username]) ?>
