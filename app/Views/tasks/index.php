<?php /** 任务中心 —— heiziyuan tasks.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, __};

$oneTime = $oneTime ?? [];
$daily = $daily ?? [];
$thirdParty = $thirdParty ?? [];
$ironBalance = $ironBalance ?? 0;

// 任务图标：按 code / 名称关键词映射到 heiziyuan 任务图标
$taskIcon = static function (array $t): string {
    $s = mb_strtolower((string)($t['code'] ?? '') . ' ' . (string)($t['name'] ?? ''), 'UTF-8');
    if (mb_strpos($s, '30') !== false || mb_strpos($s, 'master') !== false || mb_strpos($s, \App\Core\__('ui2c.0236')) !== false) return 't-master.png';
    if (mb_strpos($s, 'streak') !== false || mb_strpos($s, \App\Core\__('ui2c.0084')) !== false) return 't-streak.png';
    if (mb_strpos($s, 'checkin') !== false || mb_strpos($s, \App\Core\__('ui2c.0193')) !== false) return 't-checkin.png';
    if (mb_strpos($s, 'review') !== false || mb_strpos($s, \App\Core\__('ui2c.0217')) !== false) return 't-review.png';
    if (mb_strpos($s, 'friend') !== false || mb_strpos($s, 'follow') !== false || mb_strpos($s, \App\Core\__('ui2c.0058')) !== false || mb_strpos($s, \App\Core\__('ui2c.0035')) !== false) return 't-friend.png';
    if (mb_strpos($s, 'practice') !== false || mb_strpos($s, \App\Core\__('ui2c.0176')) !== false || mb_strpos($s, \App\Core\__('ui2c.0204')) !== false) return 't-practice.png';
    if (mb_strpos($s, 'creator') !== false || mb_strpos($s, 'prolific') !== false || mb_strpos($s, \App\Core\__('ui2c.0068')) !== false) return 't-prolific.png';
    if (mb_strpos($s, 'resource') !== false || mb_strpos($s, \App\Core\__('ui2c.0041')) !== false || mb_strpos($s, \App\Core\__('ui2c.0251')) !== false) return 't-creator.png';
    if (mb_strpos($s, 'buy') !== false || mb_strpos($s, 'purchase') !== false || mb_strpos($s, \App\Core\__('ui2c.0222')) !== false) return 't-buy.png';
    return 't-checkin.png';
};

// 汇总：今日可领铁锭 / 已完成任务
$allTasks = array_merge($daily, $oneTime, $thirdParty);
$pendingIron = 0;
$claimedCount = 0;
foreach ($allTasks as $t) {
    if (!empty($t['claimable'])) $pendingIron += (int)$t['reward_iron'];
    if (!empty($t['claimed'])) $claimedCount++;
}
$totalTasks = count($allTasks);

/** 渲染单个任务卡（heiziyuan .tcard） */
$renderTask = static function (array $t) use ($taskIcon): void {
    $target = max(1, (int)$t['target_count']);
    $progress = min(max(0, (int)$t['progress']), $target);
    $pct = min(100, max(0, (int)round($progress / $target * 100)));
    ?>
    <div class="tcard reveal">
      <span class="tcard__i"><img src="<?= e(url('/assets/blocks/' . $taskIcon($t))) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_3ece9a4a')) ?>" /></span>
      <div class="tcard__b">
        <h3><?= e($t['name']) ?></h3>
        <p><?= e($t['description']) ?></p>
        <div class="tcard__m"><span><?= \App\Core\__('ui2b.0133') ?><?php if ((int)($t['reward_iron'] ?? 0) > 0): ?><span class="reward"><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" /><?= (int)$t['reward_iron'] ?><?= \App\Core\__('ui2b.0093') ?></span><?php endif; ?><?php if ((int)($t['reward_voucher'] ?? 0) > 0): ?><span class="reward"<?= (int)($t['reward_iron'] ?? 0) > 0 ? ' style="margin-left:8px"' : '' ?>><?= (int)$t['reward_voucher'] ?><?= \App\Core\__('ui2b.0054') ?></span><?php endif; ?><?php if ((float)($t['reward_gold'] ?? 0) > 0): ?><span class="reward" style="margin-left:8px"><img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_482c2218')) ?>" /><?= rtrim(rtrim(number_format((float)$t['reward_gold'], 2, '.', ''), '0'), '.') ?><?= \App\Core\__('ui2b.0089') ?></span><?php endif; ?></span><span><?= \App\Core\__('ui2b.0184') ?><?= $progress ?> / <?= $target ?></span></div>
        <div class="tcard__p"><i style="width:<?= $pct ?>%"></i></div>
      </div>
      <div class="tcard__a">
        <?php if (!empty($t['claimed'])): ?>
          <span class="tag tag--soft"><?= \App\Core\__('task.claimed') ?></span>
        <?php elseif (!empty($t['claimable'])): ?>
          <form method="post" action="<?= url('/tasks/' . (int)$t['id'] . '/claim') ?>" style="display:inline"><?= csrf_field() ?>
            <button class="btn btn--primary btn--sm" type="submit"><?= \App\Core\__('task.claim') ?></button>
          </form>
        <?php elseif (($t['type'] ?? '') === 'one_time' && !empty($t['completed'])): ?>
          <span class="tag tag--soft"><?= \App\Core\__('task.completed') ?></span>
        <?php else: ?>
          <span class="tag tag--soft"><?= \App\Core\__('task.incomplete') ?></span>
        <?php endif; ?>
      </div>
    </div>
    <?php
};
?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('nav.tasks') ?></span></nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('profile.task_center') ?></h1>
      <p class="lead"><?= \App\Core\__('ui2.ui_0706e79e') ?></p>
    </div>
    <div class="act"><a class="btn btn--primary" href="<?= url('/checkin') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_2d9843a4') ?></a></div>
  </div>
</div>
  <div class="wrap">
    <div class="panel reveal" style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;margin-bottom:20px">
      <div style="flex:1;min-width:200px">
        <div class="mono" style="color:var(--faint)"><?= \App\Core\__('task.my_iron_balance') ?></div>
        <div style="font-family:var(--font-display);font-size:1.9rem;font-weight:800;letter-spacing:-.03em;color:var(--iron);display:flex;align-items:center;gap:9px;margin-top:4px">
          <img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" style="width:26px;height:26px" /><?= (int)$ironBalance ?>
        </div>
      </div>
      <div style="display:flex;gap:26px;flex-wrap:wrap">
        <div><div class="mono" style="color:var(--faint)"><?= \App\Core\__('ui2.ui_2fb19b0c') ?></div><div style="font-family:var(--font-display);font-size:1.3rem;font-weight:800"><?= $pendingIron ?></div></div>
        <div><div class="mono" style="color:var(--faint)"><?= \App\Core\__('ui2.ui_bba37ae4') ?></div><div style="font-family:var(--font-display);font-size:1.3rem;font-weight:800"><?= $claimedCount ?> / <?= $totalTasks ?></div></div>
      </div>
    </div>

    <?php if (empty($allTasks)): ?>
    <div class="empty reveal">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <h3><?= \App\Core\__('task.no_tasks') ?></h3>
    </div>
    <?php else: ?>

      <?php if (!empty($daily)): ?>
      <h2 style="font-size:1.15rem;margin:0 0 14px"><?= \App\Core\__('task.daily_refresh') ?></h2>
      <div class="tgrid">
        <?php foreach ($daily as $t) { $renderTask($t); } ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($oneTime)): ?>
      <h2 style="font-size:1.15rem;margin:28px 0 14px"><?= \App\Core\__('task.one_time_tasks') ?></h2>
      <div class="tgrid">
        <?php foreach ($oneTime as $t) { $renderTask($t); } ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($thirdParty)): ?>
      <h2 style="font-size:1.15rem;margin:28px 0 14px;display:flex;align-items:center;justify-content:space-between">
        <span><?= \App\Core\__('ui2.ui_ccbbc668') ?></span>
        <a href="<?= url('/tasks/third-party') ?>" style="font-size:.9rem;font-weight:600"><?= \App\Core\__('ui2.ui_52063b1d') ?></a>
      </h2>
      <?php require __DIR__ . '/_third_party_cards.php'; ?>
      <?php endif; ?>

    <?php endif; ?>
  </div>
</section>

<script>
document.addEventListener('click', function (ev) {
  var card = ev.target.closest('[data-task-go]');
  if (!card) return;
  if (ev.target.closest('a, button, input, label, form')) return;
  window.location.href = card.getAttribute('data-task-go');
});
</script>
