<?php /** 铁锭详情：签到/任务获取与铁锭流水 */
use function App\Core\{e, url, iron, __};

$ironBalance = $ironBalance ?? 0;
$ironTransactions = $ironTransactions ?? [];
$ironReasonMap = [
    'checkin' => __('nav.checkin'), 'review' => __('resource.review_tab'), 'task_claim' => __('task.reward'),
    'become_creator' => __('profile.become_creator'), 'exchange' => \App\Core\__('ui2c.0246'), 'purchase' => \App\Core\__('ui2c.0175'), 'sale' => \App\Core\__('ui2c.0248'),
];
$ironReasonText = static fn(string $reason): string => $ironReasonMap[$reason] ?? $reason;
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><span>›</span><a href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_c37654b2') ?></a><span>›</span><span><?= \App\Core\__('ui2.ui_7d63467c') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_bb5fa50c') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_d1f1a4ca') ?></p></div>
      <div class="act"><a class="btn btn--primary" href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_9a7e5374') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <?php require __DIR__ . '/../partials/acct_nav.php'; ?>
      <div>
        <div class="bal iron reveal">
          <div class="lb"><?= \App\Core\__('ui2.ui_58f82218') ?></div>
          <div class="v"><?= iron($ironBalance) ?></div>
          <p class="note"><?= \App\Core\__('ui2.ui_1bab3fae') ?></p>
          <div class="acts">
            <a class="btn btn--primary btn--sm" href="<?= url('/checkin') ?>"><?= \App\Core\__('ui2.ui_2d9843a4') ?></a>
            <a class="btn btn--outline btn--sm" href="<?= url('/tasks') ?>"><?= \App\Core\__('ui2.ui_79b4a6b2') ?></a>
            <a class="btn btn--outline btn--sm" href="<?= url('/wallet/exchange') ?>"><img class="ingot" src="<?= url('/assets/icons/gold_ingot.png') ?>" alt="" style="width:15px;height:15px;vertical-align:-3px"><?= \App\Core\__('ui2.ui_85ff3b0f') ?></a>
          </div>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_eca0ca0d') ?></h3></div>
          <?php if (empty($ironTransactions)): ?>
          <div class="empty"><h3><?= \App\Core\__('wallet.no_iron_records') ?></h3></div>
          <?php else: ?>
          <div class="feed">
            <?php foreach ($ironTransactions as $t): $isGain = $t['amount'] > 0; ?>
            <div class="fitem">
              <span class="fitem__i" style="background:<?= $isGain ? 'var(--java-soft);color:var(--java)' : 'var(--hot-soft);color:var(--hot)' ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
              <div class="fitem__b"><b><?= $isGain ? \App\Core\__('ui2c.0213') : \App\Core\__('ui2c.0174') ?></b><p><?= e($ironReasonText((string)$t['reason'])) ?><?= $t['note'] ? ' · ' . e($t['note']) : '' ?></p><em><?= e(date('Y-m-d H:i', strtotime($t['created_at']))) ?></em></div>
              <div class="fitem__r <?= $isGain ? 'up' : 'down' ?>"><?= $isGain ? '+' : '' ?><?= e(number_format((float)$t['amount'], 0)) ?><em><?= \App\Core\__('ui2.ui_7d63467c') ?></em></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
