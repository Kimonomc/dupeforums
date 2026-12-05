<?php /** 关注者 / 关注列表 —— heiziyuan members.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{__, e, url, time_ago, level_label, level_name_cn, role_label};

$list = $list ?? [];
$user = $user ?? null;
$heading = $heading ?? __('profile.list_title');
$me = Auth::user();

$uid = (int)($user['id'] ?? 0);
$username = (string)($user['username'] ?? '');
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/profile/' . $uid) ?>"><?= e($username) ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= e($heading) ?></span></nav>
    <div class="pagehead">
      <div>
        <h1><?= e($username) ?><?= \App\Core\__('ui2b.0077') ?><?= e($heading) ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= count($list) ?><?= \App\Core\__('ui2b.0035') ?></span></h1>
        <p class="lead"><?= \App\Core\__('ui2b.0130') ?><?= e($username) ?><?= \App\Core\__('ui2b.0077') ?><?= e($heading) ?><?= \App\Core\__('ui2b.0125') ?></p>
      </div>
      <div class="act">
        <a class="btn btn--outline" href="<?= url('/profile/' . $uid) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('profile.back_profile') ?></a>
      </div>
    </div>
  </div>
  <div class="wrap">
    <?php if (empty($list)): ?>
    <div class="empty reveal">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.7"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
      <h3><?= \App\Core\__('common.no_data') ?></h3>
    </div>
    <?php else: ?>
    <div class="mgrid">
      <?php foreach ($list as $u):
        $initial = mb_strtoupper(mb_substr((string)$u['username'], 0, 1, 'UTF-8'), 'UTF-8');
        $lv = isset($u['level_number']) && $u['level_number'] !== null ? (int)$u['level_number'] : null;
        $lvColor = !empty($u['level_color']) ? (string)$u['level_color'] : '#9e9e9e';
        $isAdmin = ($u['role'] ?? 'user') === 'admin';
      ?>
      <a class="mcard reveal" href="<?= url('/member/' . (int)$u['id']) ?>">
        <div class="mcard__t">
          <span class="av av--lg"><?= e($initial) ?></span>
          <span class="nm"><b><?= e($u['username']) ?></b><em><?= e(time_ago((string)$u['created_at'])) ?></em></span>
        </div>
        <div class="mcard__m">
          <?php if ($lv): ?><span class="lvchip" style="--lv:<?= e($lvColor) ?>"><?= e(level_label($lv)) ?></span><?php endif; ?>
          <?php if ($isAdmin): ?>
            <span class="tag tag--hot"><?= e(role_label('admin')) ?></span>
          <?php elseif (!empty($u['level_name'])): ?>
            <span class="tag tag--soft"><?= e(level_name_cn((string)$u['level_name'])) ?></span>
          <?php endif; ?>
          <span class="sp"><?= $isAdmin ? \App\Core\__('ui2c.0202') : \App\Core\__('ui2c.0130') ?></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
