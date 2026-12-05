<?php /** 每日签到 —— heiziyuan checkin.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, __};

$todayCheckin = $todayCheckin ?? null;
$recent = $recent ?? [];
$totalDays = $totalDays ?? 0;
$streak = $streak ?? 0;
$ironBalance = $ironBalance ?? 0;

$today = date('Y-m-d');

// 近 40 天签到日历：以近期签到记录构建日期集合
$checkedMap = [];
foreach ($recent as $c) {
    $checkedMap[substr((string)$c['checkin_date'], 0, 10)] = true;
}
$cells = [];
for ($i = 39; $i >= 0; $i--) {
    $ts = strtotime('-' . $i . ' day');
    $d = date('Y-m-d', $ts);
    $cells[] = [
        'date'  => $d,
        'day'   => (int)date('j', $ts),
        'on'    => isset($checkedMap[$d]),
        'today' => $d === $today,
    ];
}

$hasToday = !empty($todayCheckin);
?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('checkin.title') ?></span></nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('checkin.title') ?></h1>
      <p class="lead"><?= \App\Core\__('ui2.ui_ce4a96d4') ?></p>
    </div>
    <div class="act"><a class="btn btn--outline" href="<?= url('/tasks') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('task.do_tasks') ?></a></div>
  </div>
</div>
  <div class="wrap">
    <div class="ckhero">
      <div class="ckcard ckcard--main reveal">
        <div class="lb"><?= \App\Core\__('ui2.ui_8c607200') ?></div>
        <div class="big"><?= $hasToday ? __('task.checked_in') : __('task.not_checked_today') ?></div>
        <?php if ($hasToday): ?>
        <p><?= \App\Core\__('task.streak_col') ?> <b><?= (int)$todayCheckin['streak'] ?><?= \App\Core\__('ui2b.0044') ?></b> · <?= \App\Core\__('task.today_earn') ?> <b>+<?= (int)$todayCheckin['iron_earned'] ?><?= \App\Core\__('ui2b.0093') ?></b></p>
        <?php else: ?>
        <p><?= \App\Core\__('ui2.ui_c425bf4f') ?> <b><?= \App\Core\__('ui2.ui_eae02695') ?></b><?= \App\Core\__('ui2.ui_a7dd0efa') ?> <b><?= \App\Core\__('ui2.ui_42a148a9') ?></b><?= \App\Core\__('ui2.ui_f4d14dce') ?></p>
        <?php endif; ?>
        <div class="rules">
          <span class="ckrule"><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" /> <?= \App\Core\__('ui2.ui_f8194516') ?></span>
          <span class="ckrule"><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" /> <?= \App\Core\__('ui2.ui_2df88939') ?></span>
          <span class="ckrule"><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" /> <?= \App\Core\__('task.current_streak') ?> <?= (int)$streak ?><?= \App\Core\__('ui2b.0044') ?></span>
        </div>
        <?php if (!$hasToday): ?>
        <div style="margin-top:20px"><form method="post" action="<?= url('/checkin') ?>"><?= csrf_field() ?>
          <button class="btn btn--ink btn--lg" type="submit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('task.checkin_now') ?></button>
        </form></div>
        <?php else: ?>
        <div style="margin-top:20px"><span class="ckrule"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('task.tomorrow_tip') ?></span></div>
        <?php endif; ?>
      </div>

      <div class="ckstats">
        <div class="ckstat reveal">
          <span class="ckstat__i" style="background:var(--iron-soft);color:var(--iron)"><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" style="width:20px;height:20px" /></span>
          <div><b><?= (int)$ironBalance ?></b><span><?= \App\Core\__('task.my_iron_balance') ?></span></div>
        </div>
        <div class="ckstat reveal">
          <span class="ckstat__i" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3c1.5 3 4.5 4.2 4.5 8a4.5 4.5 0 0 1-9 0c0-1.6.8-2.6 1.5-3.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
          <div><b><?= (int)$streak ?><?= \App\Core\__('ui2b.0044') ?></b><span><?= \App\Core\__('task.current_streak') ?></span></div>
        </div>
        <div class="ckstat reveal">
          <span class="ckstat__i" style="background:var(--java-soft);color:var(--java)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
          <div><b><?= (int)$totalDays ?><?= \App\Core\__('ui2b.0044') ?></b><span><?= \App\Core\__('task.total_checkin') ?></span></div>
        </div>
      </div>
    </div>

    <div class="panel reveal">
      <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_d45d73a8') ?></div>
      <div class="cal">
        <?php foreach ($cells as $c): ?>
        <div class="calcell<?= $c['today'] ? ' calcell--today' : ($c['on'] ? ' calcell--on' : (strtotime($c['date']) < strtotime($today) ? ' calcell--miss' : '')) ?>" title="<?= e($c['date']) ?>"><?= (int)$c['day'] ?></div>
        <?php endforeach; ?>
      </div>
      <div class="legend">
        <span><i style="background:var(--brand)"></i><?= \App\Core\__('ui2.ui_ab322276') ?></span>
        <span><i style="background:var(--brand-soft);border:1px solid var(--brand)"></i><?= \App\Core\__('ui2.ui_4549e5e6') ?></span>
        <span><i style="background:var(--paper);border:1px dashed var(--line-2)"></i><?= \App\Core\__('ui2.ui_6215f99f') ?></span>
        <span><i style="background:var(--paper);border:1px solid var(--line)"></i><?= \App\Core\__('ui2.ui_ac6b9869') ?></span>
      </div>
    </div>

    <h2 style="font-size:1.15rem;margin:28px 0 14px"><?= \App\Core\__('task.recent_records') ?></h2>
    <?php if (empty($recent)): ?>
    <div class="empty reveal">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>
      <h3><?= \App\Core\__('ui2.ui_3d27a2b2') ?></h3>
    </div>
    <?php else: ?>
    <div class="dtable reveal">
      <div class="drow drow--h" style="grid-template-columns:1.4fr 1fr 1fr">
        <span><?= \App\Core\__('task.date') ?></span><span><?= \App\Core\__('task.streak_col') ?></span><span><?= \App\Core\__('task.iron_col') ?></span>
      </div>
      <?php foreach (array_slice($recent, 0, 6) as $c): ?>
      <div class="drow" style="grid-template-columns:1.4fr 1fr 1fr">
        <span class="t"><?= e(substr((string)$c['checkin_date'], 0, 10)) ?></span>
        <span class="num"><?= (int)$c['streak'] ?><?= \App\Core\__('ui2b.0044') ?></span>
        <span class="num" style="color:var(--iron);font-weight:700">+ <?= (int)$c['iron_earned'] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>