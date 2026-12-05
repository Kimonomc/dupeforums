<?php /** 徽章图鉴 —— heiziyuan badges.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{e, url, badge_icon, __};

$badges = $badges ?? [];
$unlocked = $unlocked ?? [];
$progress = $progress ?? [];
$unlockedCount = $unlockedCount ?? 0;
$totalCount = $totalCount ?? 0;
$loggedIn = Auth::check();

$pct = $totalCount > 0 ? (int)round($unlockedCount / $totalCount * 100) : 0;
$myBadgesUrl = $loggedIn ? url('/profile/' . Auth::id() . '/badges') : url('/login');
?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('badges.title') ?></span></nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('badges.title') ?></h1>
      <p class="lead"><?= \App\Core\__('ui2b.0118') ?><?= (int)$totalCount ?><?= \App\Core\__('ui2b.0072') ?><?= (int)$unlockedCount ?><?= \App\Core\__('ui2b.0070') ?></p>
    </div>
    <div class="act"><a class="btn btn--outline" href="<?= e($myBadgesUrl) ?>"><?= \App\Core\__('badges.my_badges') ?></a><a class="btn btn--outline" href="<?= url('/tasks') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('badges.do_tasks') ?></a></div>
  </div>
</div>
  <div class="wrap">
    <div class="bprog reveal">
      <span style="font-size:.85rem;color:var(--dim)"><?= \App\Core\__('badges.unlocked') ?></span>
      <b><?= (int)$unlockedCount ?></b>
      <span style="font-size:.85rem;color:var(--faint)">/ <?= (int)$totalCount ?> <?= \App\Core\__('badges.badge_count') ?></span>
      <div class="bar"><i data-load="<?= $pct ?>"></i></div>
      <span class="mono" style="color:var(--faint)"><?= $pct ?>%</span>
    </div>

    <?php if (!$loggedIn): ?>
    <p style="margin:-8px 0 16px;font-size:.83rem;color:var(--dim)"><?= \App\Core\__('badges.login_to_view') ?></p>
    <?php endif; ?>

    <?php if (empty($badges)): ?>
    <div class="empty reveal">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
      <h3><?= \App\Core\__('badges.no_badges') ?></h3>
    </div>
    <?php else: ?>
    <div class="bgrid">
      <?php foreach ($badges as $b):
        $bid = (int)$b['id'];
        $got = isset($unlocked[$bid]);
        $awardAt = $got ? $unlocked[$bid] : null;
        $prog = $progress[$bid] ?? null;
      ?>
        <div class="btile reveal <?= $got ? 'btile--got' : 'btile--lock' ?>">
          <span class="btile__i"><?= badge_icon((string)($b['icon'] ?? ''), 32) ?></span>
          <b><?= e($b['name']) ?></b>
          <p><?= e($b['description']) ?></p>
          <?php if ($got): ?>
            <span class="btile__s"><?= \App\Core\__('badges.unlocked_badge') ?></span>
            <?php if ($awardAt): ?><span style="font-size:.68rem;color:var(--faint)"><?= e(substr((string)$awardAt, 0, 10)) ?><?= \App\Core\__('ui2b.0082') ?></span><?php endif; ?>
          <?php else: ?>
            <span class="btile__s"><?= \App\Core\__('badges.locked_badge') ?></span>
            <?php if ($prog !== null):
              $cur = (int)$prog['current'];
              $tgt = (int)$prog['target'];
              $pp = $tgt > 0 ? min(100, (int)round($cur / $tgt * 100)) : 0;
            ?>
            <div class="btile__p"><div class="lbl"><span><?= \App\Core\__('ui2.ui_21188ee9') ?></span><span><?= $cur ?> / <?= $tgt ?></span></div><div class="bar"><i style="width:<?= $pp ?>%"></i></div></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>