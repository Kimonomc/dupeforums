<?php /** 某用户的徽章列表 —— heiziyuan profile-badges.html 结构 + PHP 数据绑定 */
use function App\Core\{__, e, url, badge_icon};

$user = $user ?? null;
$badges = $badges ?? [];        // 已获得（按获得时间倒序）
$locked = $locked ?? [];        // 未获得
$progress = $progress ?? [];    // 未获得的实时进度：badge_id => ['current','target','label']
$unlockedCount = $unlockedCount ?? 0;
$totalCount = $totalCount ?? 0;
$public = $public ?? false;

if (!$user) return;

$uid = (int)$user['id'];
$pct = $totalCount > 0 ? (int)round($unlockedCount / $totalCount * 100) : 0;
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/profile/' . $uid) ?>"><?= e($user['username']) ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_58f5b5f7') ?></span></nav>
    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('ui2.ui_58f5b5f7') ?><span class="cnt"><?= \App\Core\__('ui2b.0139') ?><?= (int)$unlockedCount ?> / <?= (int)$totalCount ?><?= \App\Core\__('ui2b.0066') ?></span></h1>
        <p class="lead"><?= \App\Core\__('ui2.ui_21baf2d9') ?></p>
      </div>
      <div class="act">
        <a class="btn btn--outline" href="<?= url('/badges') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg> <?= \App\Core\__('badges.title') ?></a>
        <a class="btn btn--outline" href="<?= url(($public ? '/member/' : '/profile/') . $uid) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('profile.back_home') ?></a>
      </div>
    </div>
  </div>
  <div class="wrap">
    <div class="bprog reveal">
      <span style="font-size:.85rem;color:var(--dim)"><?= \App\Core\__('ui2.ui_cc8186a1') ?></span>
      <b><?= (int)$unlockedCount ?></b>
      <span style="font-size:.85rem;color:var(--faint)">/ <?= (int)$totalCount ?><?= \App\Core\__('ui2b.0071') ?></span>
      <div class="bar"><i data-load="<?= $pct ?>"></i></div>
      <span class="mono" style="color:var(--faint)"><?= $pct ?>%</span>
    </div>

    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_1aaf299f') ?></h3><span class="sp"><?= (int)$unlockedCount ?><?= \App\Core\__('ui2b.0068') ?></span></div>
      <?php if (empty($badges)): ?>
      <div class="empty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
        <h3><?= \App\Core\__('badges.no_user_badges') ?></h3>
        <p style="margin-top:16px"><a class="btn btn--primary" href="<?= url('/tasks') ?>"><?= \App\Core\__('badges.do_tasks') ?></a></p>
      </div>
      <?php else: ?>
      <div class="bgrid">
        <?php foreach ($badges as $b): ?>
        <div class="btile reveal btile--got">
          <span class="btile__i"><?= badge_icon((string)$b['icon'], 32) ?></span>
          <b><?= e($b['name']) ?></b>
          <p><?= e($b['description']) ?></p>
          <span class="btile__s"><?= \App\Core\__('badges.unlocked_badge') ?></span>
          <?php if (!empty($b['awarded_at'])): ?><span style="font-size:.68rem;color:var(--faint)"><?= e(substr((string)$b['awarded_at'], 0, 10)) ?><?= \App\Core\__('ui2b.0082') ?></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($locked)): ?>
    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_e33bdb9f') ?></h3><span class="sp"><?= count($locked) ?><?= \App\Core\__('ui2b.0067') ?></span></div>
      <div class="bgrid">
        <?php foreach ($locked as $b):
          $bid = (int)$b['id'];
          $prog = $progress[$bid] ?? null;
          $bpct = ($prog && $prog['target'] > 0) ? (int)min(100, round($prog['current'] / $prog['target'] * 100)) : 0;
        ?>
        <div class="btile reveal btile--lock">
          <span class="btile__i"><?= badge_icon((string)$b['icon'], 32) ?></span>
          <b><?= e($b['name']) ?></b>
          <p><?= e($b['description']) ?></p>
          <span class="btile__s"><?= \App\Core\__('badges.locked_badge') ?></span>
          <?php if ($prog): ?>
          <div class="btile__p">
            <div class="lbl"><span><?= \App\Core\__('ui2.ui_21188ee9') ?></span><span><?= (int)$prog['current'] ?> / <?= (int)$prog['target'] ?></span></div>
            <div class="bar"><i style="width:<?= $bpct ?>%"></i></div>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_8ea5471c') ?></h3></div>
      <div class="checks" style="gap:10px">
        <span class="check" style="cursor:default"><b style="color:var(--ink)"><?= \App\Core\__('ui2.ui_79b4a6b2') ?></b><?= \App\Core\__('ui2.ui_42aa2722') ?></span>
        <span class="check" style="cursor:default"><b style="color:var(--ink)"><?= \App\Core\__('ui2.ui_1aa1a30f') ?></b><?= \App\Core\__('ui2.ui_9d4c0e5a') ?></span>
        <span class="check" style="cursor:default"><b style="color:var(--ink)"><?= \App\Core\__('ui2.ui_9be0b39a') ?></b><?= \App\Core\__('ui2.ui_8515e20c') ?></span>
      </div>
      <div style="display:flex;gap:9px;flex-wrap:wrap;margin-top:16px">
        <a class="btn btn--primary" href="<?= url('/tasks') ?>"><?= \App\Core\__('ui2.ui_88a2fc0e') ?></a>
        <a class="btn btn--outline" href="<?= url('/checkin') ?>"><?= \App\Core\__('profile.daily_checkin') ?></a>
      </div>
    </div>
  </div>
</section>