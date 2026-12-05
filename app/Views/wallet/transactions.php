<?php /** 交易流水 —— heiziyuan transactions.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, money, pager, __};

$wallet = $wallet ?? null;
$transactions = $transactions ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;
$sumDeposit = $sumDeposit ?? ['total' => 0, 'count' => 0];
$sumSpend = $sumSpend ?? ['total' => 0, 'count' => 0];
$sumIncome = $sumIncome ?? ['total' => 0, 'count' => 0];

// 当前筛选条件（保留在分页/导出链接中）
$filters = $filters ?? [];
$fReason = (string)($filters['reason'] ?? '');
$fFrom = (string)($filters['from'] ?? '');
$fTo = (string)($filters['to'] ?? '');
$fQ = (string)($filters['q'] ?? '');
$exportQs = http_build_query(array_filter(['reason' => $fReason, 'from' => $fFrom, 'to' => $fTo, 'q' => $fQ], fn($v) => $v !== ''));
$listQs = http_build_query(array_filter(['reason' => $fReason, 'from' => $fFrom, 'to' => $fTo, 'q' => $fQ], fn($v) => $v !== ''));

// 账户中心导航身份
$currentUser = Auth::user();
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

// 流水类型 → 标签
$txTag = static function (array $t): array {
    $r = strtolower((string)$t['reason']);
    if (str_contains($r, 'deposit') || str_contains($r, 'recharge') || str_contains($r, 'cdk')) return ['tag--mint', \App\Core\__('ui2c.0048')];
    if (str_contains($r, 'sale')) return ['tag--gold', \App\Core\__('ui2c.0248')];
    if (str_contains($r, 'purchase') || str_contains($r, 'buy')) return ['tag--soft', \App\Core\__('ui2c.0175')];
    if (str_contains($r, 'adjust')) return ['tag--plat', \App\Core\__('ui2c.0221')];

    if (str_contains($r, 'exchange') || str_contains($r, 'convert')) return ['tag--gold', \App\Core\__('ui2c.0052')];
    return $t['type'] === 'credit' ? ['tag--mint', \App\Core\__('ui2c.0145')] : ['tag--soft', \App\Core\__('ui2c.0143')];
};


?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_c37654b2') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_38069d41') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_38069d41') ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= (int)$total ?><?= \App\Core\__('ui2b.0063') ?></span></h1><p class="lead"><?= \App\Core\__('ui2.ui_4abc6b35') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_9a7e5374') ?></a><button class="btn btn--outline" type="button" onclick="location.href='<?= e(url('/wallet/transactions/export' . ($exportQs !== '' ? '?' . $exportQs : ''))) ?>'"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_bdcab41a') ?></button></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <aside class="acctnav">
        <div class="acctnav__u">
          <span class="av av--lg" style="padding:0;overflow:hidden;background:none"><img src="<?= e($acctAvatar) ?>" alt="<?= e($acctName) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <span><b><?= e($acctName) ?></b><em><?= e($acctMeta) ?></em></span>
        </div>
        <a href="<?= url('/profile/' . $acctId) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_05167277') ?></a>
        <a href="<?= url('/notifications') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0185') ?><?php if (\App\Core\notif_unread() > 0): ?><span class="n"><?= \App\Core\notif_unread() ?></span><?php endif; ?></a>
        <a href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_b59a4d48') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/wallet') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c37654b2') ?></a>
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a><a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a>
        <a href="<?= url('/users/' . $acctId . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_01849b8e') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <div class="st4 reveal" style="margin-bottom:16px">
          <div><span class="ico" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><b><?= money($wallet['balance'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_61adc5b8') ?></span></div>
          <div><span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v16M6 8h9a3 3 0 0 1 0 6H8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><b><?= e(number_format((float)$sumDeposit['total'], 2)) ?></b><span><?= \App\Core\__('ui2b.0171') ?><?= (int)$sumDeposit['count'] ?><?= \App\Core\__('ui2b.0080') ?></span></div>
          <div><span class="ico" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 7h12l-1 12H7L6 7Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 7a3 3 0 0 1 6 0" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><b><?= e(number_format((float)$sumSpend['total'], 2)) ?></b><span><?= \App\Core\__('ui2b.0173') ?><?= (int)$sumSpend['count'] ?><?= \App\Core\__('ui2b.0080') ?></span></div>
          <div><span class="ico" style="background:var(--paper-2);color:var(--dim)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><b><?= e(number_format((float)$sumIncome['total'], 2)) ?></b><span><?= \App\Core\__('ui2b.0172') ?><?= (int)$sumIncome['count'] ?><?= \App\Core\__('ui2b.0080') ?></span></div>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_859a0e7d') ?></h3></div>
          <form class="toolbar" method="get" action="<?= url('/wallet/transactions') ?>">
            <select class="select vf-ta" name="reason" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_25d4149f')) ?>">
              <option value=""><?= \App\Core\__('ui2.ui_993c2568') ?></option>
              <option value="deposit" <?= $fReason === 'deposit' ? 'selected' : '' ?>><?= \App\Core\__('ui2.ui_5d3e3abc') ?></option>
              <option value="purchase" <?= $fReason === 'purchase' ? 'selected' : '' ?>><?= \App\Core\__('ui2.ui_354039b8') ?></option>
              <option value="sale" <?= $fReason === 'sale' ? 'selected' : '' ?>><?= \App\Core\__('ui2.ui_b218dcbe') ?></option>
              <option value="adjustment" <?= $fReason === 'adjustment' ? 'selected' : '' ?>><?= \App\Core\__('ui2.ui_d141aa0b') ?></option>

              <option value="exchange" <?= $fReason === 'exchange' ? 'selected' : '' ?>><?= \App\Core\__('ui2.ui_ce9a8633') ?></option>
            </select>
            <input class="input vf-tb" type="date" name="from" value="<?= e($fFrom) ?>" placeholder="2026-01-01" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_04a6a31c')) ?>" />
            <span style="color:var(--faint);font-size:.82rem"><?= \App\Core\__('ui2.ui_96f52225') ?></span>
            <input class="input vf-tb" type="date" name="to" value="<?= e($fTo) ?>" placeholder="2026-09-29" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_b010e6c7')) ?>" />
            <input class="input vf-tc" type="text" name="q" value="<?= e($fQ) ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_84431062')) ?>" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_8e58efad')) ?>" />
            <div class="sp" style="display:flex;gap:9px">
              <a class="btn btn--ghost btn--sm" href="<?= url('/wallet/transactions') ?>"><?= \App\Core\__('ui2.ui_66fa5965') ?></a>
              <button class="btn btn--primary btn--sm" type="submit"><?= \App\Core\__('ui2.ui_9d6bf766') ?></button>
            </div>
          </form>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_52ccf855') ?></h3><span class="sp"><?= \App\Core\__('ui2.ui_45b11f24') ?></span></div>
          <?php if (empty($transactions)): ?>
          <div class="empty"><h3><?= \App\Core\__('wallet.no_transactions') ?></h3></div>
          <?php else: ?>
          <div class="dtable">
            <div class="drow drow--h vf-txrow">
              <span><?= \App\Core\__('ui2.ui_ecdbce41') ?></span><span><?= \App\Core\__('ui2.ui_fcf0e784') ?></span><span><?= \App\Core\__('ui2.ui_4329d421') ?></span><span><?= \App\Core\__('ui2.ui_5eb1c5f9') ?></span><span><?= \App\Core\__('ui2.ui_92f0ef4c') ?></span><span><?= \App\Core\__('ui2.ui_4501711c') ?></span>
            </div>
            <?php foreach ($transactions as $t): $tag = $txTag($t); $isCredit = $t['type'] === 'credit'; ?>
            <div class="drow vf-txrow">
              <span class="num hide-s">#<?= (int)$t['id'] ?></span>
              <span><span class="tag <?= e($tag[0]) ?>"><?= e($tag[1]) ?></span></span>
              <span class="num"><img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= e(__('common.gold')) ?>" /><span style="color:<?= $isCredit ? 'var(--mint)' : 'var(--hot)' ?>;font-weight:700"><?= $isCredit ? '+' : '−' ?><?= e(number_format((float)$t['amount'], 2)) ?></span></span>
              <span class="num hide-s"><?= e(number_format((float)$t['balance_after'], 2)) ?></span>
              <span class="d"><?= e($t['reason']) ?><?= $t['note'] ? ' · ' . e($t['note']) : '' ?></span>
              <span class="num hide-s"><?= e(date('Y-m-d H:i', strtotime($t['created_at']))) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <?= pager('/wallet/transactions' . ($listQs !== '' ? '?' . $listQs : ''), $page, $totalPages) ?>
      </div>
    </div>
  </div>
</section>
