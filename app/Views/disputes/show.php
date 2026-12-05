<?php /** 售后工单详情 —— heiziyuan dispute.html 结构 + PHP 数据绑定（含全部协商/裁决动作） */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, csrf_field, price, resource_url, __};

$d = $d ?? null;

// 状态 → [标签样式, 文案]（对照 heiziyuan dispute.html 的状态标签配色）
$statusMap = [
    'opened'           => ['tag--gold', __('dispute.wait_seller')],
    'seller_countered' => ['tag--plat', __('dispute.seller_countered')],
    'buyer_countered'  => ['tag--plat', __('dispute.buyer_countered')],
    'seller_responded' => ['tag--plat', __('dispute.seller_responded')],
    'admin_review'     => ['tag--soft', __('dispute.admin_review')],
    'resolved_refund'  => ['tag--mint', __('dispute.full_refund')],
    'resolved_partial' => ['tag--plat', __('dispute.partial_refund')],
    'resolved_denied'  => ['tag--soft', __('dispute.withdrawn_rejected')],
];

// 页面专属样式（heiziyuan dispute.html <style>）


if (!$d) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('dispute.not_found')) . '</h3><p><a class="btn btn--outline" href="' . e(url('/disputes')) . '">' . e(__('dispute.back_list')) . '</a></p></div></div></section>';
    return;
}

$currency = $d['currency'] ?? 'gold';
$pricePaid = (float)($d['price_paid'] ?? 0);
$sellerAmount = (float)($d['seller_amount'] ?? $pricePaid);
$platformFee = (float)($d['platform_fee'] ?? 0);
$proposedAmount = ($d['proposed_amount'] ?? null) !== null ? (float)$d['proposed_amount'] : null;
$refundAmount = ($d['refund_amount'] ?? null) !== null ? (float)$d['refund_amount'] : null;
$proposedPlain = $proposedAmount !== null ? number_format($proposedAmount, 2) . ' ' . __('common.gold') : '';
$isResolved = in_array($d['status'], ['resolved_refund', 'resolved_denied', 'resolved_partial'], true);
$orderNo = !empty($d['order_id']) ? '#' . (int)$d['order_id'] : '#' . (int)$d['purchase_id'];
$purchaseCreatedAt = $d['purchase_created_at'] ?? $d['created_at'];
$createdTs = strtotime((string)$d['created_at']);
$daysOpen = $createdTs ? max(0, (int)floor((time() - $createdTs) / 86400)) : 0;
$st = $statusMap[$d['status']] ?? ['tag--soft', $d['status']];

// 当前身份与可操作性（与控制器一致）
$uid = (int)Auth::id();
$isSeller = $uid === (int)$d['seller_id'];
$isBuyer = $uid === (int)$d['buyer_id'];
$isParty = $isSeller || $isBuyer;
$canNegotiate = in_array($d['status'], ['opened', 'seller_countered', 'buyer_countered', 'seller_responded'], true);
$buyerName = (string)($d['buyer_name'] ?? '');
$sellerName = (string)($d['seller_name'] ?? '');

// 协商过程时间线（由工单记录字段派生）
$tl = [];
$buyerTag = $isBuyer
    ? '<span class="tag tag--plat">买家（我）</span>'
    : '<span class="tag tag--soft">买家 ' . e($buyerName) . '</span>';
$tl[] = [
    'cls'   => 'is-ok',
    'icon'  => 'check',
    'title' => $buyerTag . \App\Core\__('ui2c.0012'),
    'desc'  => e((string)$d['reason']),
    'meta'  => date('Y-m-d H:i', strtotime((string)$d['created_at'])) . \App\Core\__('ui2c.0003'),
];
if ($d['status'] === 'seller_countered' && $proposedAmount !== null) {
    $tl[] = [
        'cls'   => 'is-ok',
        'icon'  => 'check',
        'title' => '<span class="tag tag--soft">卖家 ' . e($sellerName) . '</span> 反提议',
        'desc'  => \App\Core\__('ui2c.0076') . price($proposedAmount, $currency) . '。',
        'meta'  => date('Y-m-d H:i', strtotime((string)$d['created_at'])) . \App\Core\__('ui2c.0005'),
    ];
} elseif ($d['status'] === 'buyer_countered' && $proposedAmount !== null) {
    $tl[] = [
        'cls'   => 'is-ok',
        'icon'  => 'check',
        'title' => '<span class="tag tag--plat">买家</span> 还价',
        'desc'  => \App\Core\__('ui2c.0034') . price($proposedAmount, $currency) . '。',
        'meta'  => date('Y-m-d H:i', strtotime((string)$d['created_at'])) . \App\Core\__('ui2c.0003'),
    ];
}

switch ($d['status']) {
    case 'opened':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => \App\Core\__('ui2c.0187'), 'desc' => \App\Core\__('ui2c.0073'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'seller_countered':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => $isBuyer ? \App\Core\__('ui2c.0186') : \App\Core\__('ui2c.0185'), 'desc' => \App\Core\__('ui2c.0075'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'buyer_countered':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => $isSeller ? \App\Core\__('ui2c.0188') : \App\Core\__('ui2c.0187'), 'desc' => \App\Core\__('ui2c.0033'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'seller_responded':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => $isBuyer ? \App\Core\__('ui2c.0186') : \App\Core\__('ui2c.0185'), 'desc' => \App\Core\__('ui2c.0074'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'admin_review':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => \App\Core\__('ui2c.0191'), 'desc' => \App\Core\__('ui2c.0079'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'resolved_refund':
        $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0071') . __('dispute.full_refund'), 'desc' => $refundAmount !== null ? \App\Core\__('ui2c.0100') . price($refundAmount, $currency) . \App\Core\__('ui2c.0253') : '', 'meta' => \App\Core\__('ui2c.0103')];
        break;
    case 'resolved_partial':
        $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0071') . __('dispute.partial_refund'), 'desc' => $refundAmount !== null ? \App\Core\__('ui2c.0100') . price($refundAmount, $currency) . '。' : '', 'meta' => \App\Core\__('ui2c.0103')];
        break;
    case 'resolved_denied':
        $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0083'), 'desc' => \App\Core\__('ui2c.0094'), 'meta' => \App\Core\__('ui2c.0103')];
        break;
    default:
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => \App\Core\__('ui2c.0086'), 'desc' => '', 'meta' => \App\Core\__('ui2c.0238')];
}

$tlIcon = static function (string $icon): string {
    if ($icon === 'clock') {
        return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 7.5v5l3.2 1.9" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }
    if ($icon === 'check') {
        return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>';
};
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/disputes') ?>"><?= \App\Core\__('dispute.title') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>#<?= (int)$d['id'] ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_5e5e9b25') ?><span class="cnt">#<?= (int)$d['id'] ?></span></h1><p class="lead"><?= \App\Core\__('ui2b.0177') ?><?= e($orderNo) ?> · <?= e($d['resource_title']) ?></p></div>
      <div class="act">
        <a class="btn btn--outline" href="<?= url('/disputes') ?>"><?= \App\Core\__('dispute.back_list') ?></a>
        <a class="btn btn--outline" href="<?= url('/orders/' . (int)($d['order_id'] ?? $d['purchase_id'])) ?>"><?= \App\Core\__('ui2.ui_b2b26ca1') ?></a>
      </div>
    </div>
  </div>
  <div class="wrap">
    <div class="st4 reveal" style="margin-bottom:16px">
      <div><span class="ico" style="background:var(--gold-soft);color:var(--gold)"><img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= e(__('common.gold')) ?>" /></span><b><?= number_format($pricePaid, 2) ?></b><span><?= \App\Core\__('ui2.ui_07f28d65') ?></span></div>
      <div><span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 12H5m5-6-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span><b><?= $proposedAmount !== null ? number_format($proposedAmount, 2) : ($refundAmount !== null ? number_format($refundAmount, 2) : '—') ?></b><span><?= \App\Core\__('ui2.ui_a1bfc5c2') ?></span></div>
      <div><span class="ico" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><b><?= number_format($sellerAmount, 2) ?></b><span><?= \App\Core\__('ui2.ui_91dbdbcd') ?></span></div>
      <div><span class="ico" style="background:var(--hot-soft);color:var(--hot)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.2" stroke="currentColor" stroke-width="1.9"/><path d="M12 7.5V12l3 1.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span><b><?= (int)$daysOpen ?></b><span><?= \App\Core\__('ui2.ui_3e3f99b2') ?></span></div>
    </div>

    <div class="layout">
      <aside class="side">
        <div class="panel reveal">
          <div class="pnl__h" style="margin-bottom:6px"><h3><?= \App\Core\__('ui2.ui_2fe9156c') ?></h3><span class="sp"><?= e($orderNo) ?></span></div>
          <div class="vf-kv">
            <div><span class="k"><?= \App\Core\__('ui2.ui_a56915cb') ?></span><span class="v"><?= e($orderNo) ?></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_fc89b373') ?></span><span class="v"><a href="<?= resource_url($d['resource_id']) ?>"><?= e($d['resource_title']) ?></a></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_ae48dddc') ?></span><span class="v"><?= e($sellerName) ?></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_4329d421') ?></span><span class="v"><span class="vf-money"><?= price($pricePaid, $currency) ?></span></span></div>
            <?php if ($platformFee > 0): ?>
            <div><span class="k"><?= \App\Core\__('ui2.ui_906f0d21') ?></span><span class="v"><span class="vf-money"><?= price($platformFee, $currency) ?></span></span></div>
            <?php endif; ?>
            <div><span class="k"><?= \App\Core\__('ui2.ui_df110153') ?></span><span class="v"><span class="vf-money"><?= price($sellerAmount, $currency) ?></span></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_d6d7fc1c') ?></span><span class="v"><span class="num"><?= e(date('Y-m-d H:i', strtotime((string)$purchaseCreatedAt))) ?></span></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_67440fb5') ?></span><span class="v"><span class="tag <?= e($st[0]) ?>"><?= e($st[1]) ?></span></span></div>
            <?php if (!empty($d['admin_name'])): ?>
            <div><span class="k"><?= \App\Core\__('dmca.handle_admin') ?></span><span class="v"><?= e($d['admin_name']) ?></span></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel reveal">
          <div class="pnl__h" style="margin-bottom:0"><h3><?= \App\Core\__('ui2.ui_5fa8d2c6') ?></h3></div>
          <ul class="vf-list" style="margin-top:12px">
            <li><?= \App\Core\__('ui2.ui_ae374b59') ?></li>
            <li><?= \App\Core\__('ui2.ui_83e78f25') ?></li>
            <li><?= \App\Core\__('ui2.ui_54791ff2') ?></li>
            <li><?= \App\Core\__('ui2.ui_ab64ff0f') ?></li>
          </ul>
        </div>
      </aside>

      <div>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_a74da51d') ?></h3><span class="sp"><?= \App\Core\__('ui2b.0118') ?><?= count($tl) ?><?= \App\Core\__('ui2b.0060') ?></span></div>
          <div class="vf-tl">
            <?php foreach ($tl as $item): ?>
            <div class="vf-tl__i<?= $item['cls'] !== '' ? ' ' . e($item['cls']) : '' ?>">
              <span class="vf-tl__d"><?= $tlIcon($item['icon']) ?></span>
              <div class="vf-tl__b">
                <b><?= $item['title'] ?></b>
                <?php if ($item['desc'] !== ''): ?><p><?= $item['desc'] ?></p><?php endif; ?>
                <em><?= e($item['meta']) ?></em>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <?php
        // ===== 我的操作（保留各动作原有 form action / name / csrf）=====
        $hasSellerOps = $isSeller && in_array($d['status'], ['opened', 'buyer_countered', 'seller_responded'], true) && $proposedAmount !== null;
        $hasBuyerOps = $isBuyer && $d['status'] === 'seller_countered' && $proposedAmount !== null;
        $hasWithdraw = $isBuyer && $canNegotiate;
        $hasEscalate = $isParty && $canNegotiate;
        ?>
        <?php if ($hasSellerOps || $hasBuyerOps || $hasWithdraw || $hasEscalate): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_8c339e0d') ?></h3></div>

          <?php if ($hasSellerOps): ?>
          <div class="vf-op">
            <p style="margin:0 0 10px;font-size:.85rem;color:var(--ink-2)"><?= \App\Core\__('dispute.buyer_refund_request', ['amount' => '<b>' . price($proposedAmount, $currency) . '</b>', 'max' => price($sellerAmount, $currency)]) ?></p>
            <form method="post" action="<?= url('/disputes/' . (int)$d['id'] . '/seller-agree') ?>" class="vf-acts" style="margin-bottom:12px">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--primary" onclick="return confirm('<?= e(__('dispute.confirm_agree_refund', ['amount' => $proposedPlain])) ?>')"><?= \App\Core\__('dispute.agree_refund', ['amount' => price($proposedAmount, $currency)]) ?></button>
            </form>
            <form method="post" action="<?= url('/disputes/' . (int)$d['id'] . '/seller-counter') ?>">
              <?= csrf_field() ?>
              <div class="field">
                <label for="ds-amount"><?= \App\Core\__('dispute.counter') ?></label>
                <input class="input" id="ds-amount" type="number" name="counter_amount" step="0.01" min="0.01" max="<?= e($sellerAmount) ?>" placeholder="0.00" required style="max-width:200px" />
                <span class="hint"><?= \App\Core\__('dispute.counter_wait_buyer') ?></span>
              </div>
              <div class="vf-acts"><button type="submit" class="btn btn--outline"><?= \App\Core\__('dispute.submit_counter') ?></button></div>
            </form>
          </div>
          <?php endif; ?>

          <?php if ($hasBuyerOps): ?>
          <div class="vf-op">
            <p style="margin:0 0 10px;font-size:.85rem;color:var(--ink-2)"><?= \App\Core\__('dispute.seller_propose_refund', ['amount' => '<b>' . price($proposedAmount, $currency) . '</b>']) ?></p>
            <form method="post" action="<?= url('/disputes/' . (int)$d['id'] . '/buyer-accept') ?>" class="vf-acts" style="margin-bottom:12px">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--ok" onclick="return confirm('<?= e(__('dispute.confirm_accept_refund', ['amount' => $proposedPlain])) ?>')"><?= \App\Core\__('dispute.accept_refund', ['amount' => price($proposedAmount, $currency)]) ?></button>
            </form>
            <form method="post" action="<?= url('/disputes/' . (int)$d['id'] . '/buyer-counter') ?>">
              <?= csrf_field() ?>
              <div class="field">
                <label for="ds-amount"><?= \App\Core\__('dispute.counter') ?></label>
                <input class="input" id="ds-amount" type="number" name="counter_amount" step="0.01" min="0.01" max="<?= e($sellerAmount) ?>" placeholder="0.00" required style="max-width:200px" />
                <span class="hint"><?= \App\Core\__('dispute.counter_wait_seller') ?></span>
              </div>
              <div class="vf-acts"><button type="submit" class="btn btn--outline"><?= \App\Core\__('dispute.submit_counter') ?></button></div>
            </form>
          </div>
          <?php endif; ?>

          <?php if ($hasWithdraw || $hasEscalate): ?>
          <div class="vf-op">
            <div class="vf-acts">
              <?php if ($hasWithdraw): ?>
              <form method="post" action="<?= url('/disputes/' . (int)$d['id'] . '/withdraw') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--outline" onclick="return confirm('<?= e(__('dispute.confirm_withdraw')) ?>')"><?= \App\Core\__('dispute.withdraw') ?></button>
              </form>
              <?php endif; ?>
              <?php if ($hasEscalate): ?>
              <form method="post" action="<?= url('/disputes/' . (int)$d['id'] . '/escalate') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--outline vf-danger"><?= \App\Core\__('dispute.escalate_admin') ?></button>
              </form>
              <?php endif; ?>
            </div>
            <?php if ($hasEscalate): ?><p class="vf-muted"><?= \App\Core\__('dispute.escalate_desc') ?><?= \App\Core\__('ui2b.0101') ?></p><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (Auth::isAdmin() && in_array($d['status'], ['admin_review', 'opened', 'seller_countered', 'buyer_countered', 'seller_responded'], true)): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4 6v6c0 4.4 3.4 7.6 8 9 4.6-1.4 8-4.6 8-9V6l-8-3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('dispute.admin_arbitration') ?></h3></div>
          <form method="post" action="<?= url('/admin/disputes/' . (int)$d['id'] . '/resolve') ?>">
            <?= csrf_field() ?>
            <div class="field">
              <label for="dispute-action"><?= \App\Core\__('dispute.arbitration_method') ?></label>
              <select class="select" name="action" id="dispute-action">
                <option value="refund"><?= \App\Core\__('dispute.full_refund_option', ['amount' => price($pricePaid, $currency)]) ?></option>
                <option value="partial"><?= \App\Core\__('dispute.partial_refund_option') ?></option>
                <option value="deny"><?= \App\Core\__('dispute.reject_dispute') ?></option>
              </select>
            </div>
            <div class="field" id="partial-amount" style="display:none">
              <label for="dispute-refund-amount"><?= \App\Core\__('dispute.refund_amount', ['max' => price($pricePaid, $currency)]) ?></label>
              <input class="input" id="dispute-refund-amount" type="number" name="refund_amount" step="0.01" min="0.01" max="<?= e($pricePaid) ?>" placeholder="0.00">
            </div>
            <div class="vf-acts"><button type="submit" class="btn btn--danger"><?= \App\Core\__('dispute.submit_arbitration') ?></button></div>
          </form>
        </div>
        <?php endif; ?>

        <?php if ($isResolved): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('dispute.dispute_resolved') ?></h3></div>
          <?php if ($d['status'] === 'resolved_refund'): ?><p style="margin:0;font-size:.85rem;color:var(--ink-2)"><?= \App\Core\__('dispute.full_refund_done') ?></p>
          <?php elseif ($d['status'] === 'resolved_partial'): ?><p style="margin:0;font-size:.85rem;color:var(--ink-2)"><?= \App\Core\__('dispute.partial_refund_done') ?></p>
          <?php else: ?><p style="margin:0;font-size:.85rem;color:var(--ink-2)"><?= \App\Core\__('dispute.withdrawn_rejected') ?></p><?php endif; ?>
          <p class="vf-muted"><?= \App\Core\__('dispute.no_re_dispute') ?></p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php
// 管理员裁决：切换「部分退款」时显示金额输入（保留原有 JS 行为）
View::pushScript(<<<'HTML'
<script>
(function(){
  var sel = document.getElementById('dispute-action');
  var box = document.getElementById('partial-amount');
  if (sel && box) {
    sel.addEventListener('change', function(){ box.style.display = this.value === 'partial' ? '' : 'none'; });
  }
})();
</script>
HTML);