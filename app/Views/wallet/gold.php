<?php /** 金锭详情：充值与金锭流水 */
use function App\Core\{e, url, money, __};

$wallet = $wallet ?? null;
$transactions = $transactions ?? [];
$goldBalance = (float)($wallet['balance'] ?? 0);
$goldReasonMap = [
    'deposit' => \App\Core\__('ui2c.0245'), 'purchase' => \App\Core\__('ui2c.0224'), 'sale' => \App\Core\__('ui2c.0231'),
    'refund' => \App\Core\__('ui2c.0241'), 'commission' => \App\Core\__('ui2c.0117'), 'adjustment' => \App\Core\__('ui2c.0201'), 'exchange' => \App\Core\__('ui2c.0054'),
];
$goldReasonText = static fn(string $reason): string => $goldReasonMap[$reason] ?? $reason;
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><span>›</span><a href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_c37654b2') ?></a><span>›</span><span><?= \App\Core\__('ui2.ui_482c2218') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_8cdccc2a') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_70b69c4d') ?></p></div>
      <div class="act"><a class="btn btn--primary" href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_9a7e5374') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <?php require __DIR__ . '/../partials/acct_nav.php'; ?>
      <div>
        <div class="bal gold reveal">
          <div class="lb"><?= \App\Core\__('ui2.ui_e6829ec4') ?></div>
          <div class="v"><?= money($goldBalance) ?></div>
          <p class="note"><?= \App\Core\__('ui2.ui_c3a6340e') ?></p>
          <div class="acts">
            <a class="btn btn--primary btn--sm" href="<?= url('/wallet/recharge') ?>"><?= \App\Core\__('ui2.ui_dce4dc26') ?></a>
            <a class="btn btn--outline btn--sm" href="<?= url('/wallet/exchange') ?>"><img class="ingot" src="<?= url('/assets/icons/gold_ingot.png') ?>" alt="" style="width:15px;height:15px;vertical-align:-3px"><?= \App\Core\__('ui2.ui_d1dcc2e9') ?><img class="ingot" src="<?= url('/assets/icons/iron_ingot.png') ?>" alt="" style="width:15px;height:15px;vertical-align:-3px"></a>
          </div>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_85a44cc4') ?></h3><span class="sp"><a style="color:var(--brand)" href="<?= url('/wallet/transactions') ?>"><?= \App\Core\__('ui2.ui_52063b1d') ?></a></span></div>
          <?php if (empty($transactions)): ?>
          <div class="empty"><h3><?= \App\Core\__('wallet.no_transactions') ?></h3></div>
          <?php else: ?>
          <div class="feed">
            <?php foreach ($transactions as $t): $isCredit = $t['type'] === 'credit'; ?>
            <div class="fitem">
              <span class="fitem__i" style="background:<?= $isCredit ? 'var(--java-soft);color:var(--java)' : 'var(--hot-soft);color:var(--hot)' ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
              <div class="fitem__b"><b><?= $isCredit ? \App\Core\__('ui2c.0055') : \App\Core\__('ui2c.0133') ?></b><p><?= e($goldReasonText((string)$t['reason'])) ?><?= $t['note'] ? ' · ' . e($t['note']) : '' ?></p><em><?= e(date('Y-m-d H:i', strtotime($t['created_at']))) ?></em></div>
              <div class="fitem__r <?= $isCredit ? 'up' : 'down' ?>"><?= $isCredit ? '+' : '-' ?><?= e(number_format((float)$t['amount'], 2)) ?><em><?= \App\Core\__('ui2.ui_482c2218') ?></em></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
