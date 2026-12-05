<?php /** 纠纷详情 —— heiziyuan admin-dispute-show.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, money, resource_url, __};
use App\Core\DB;
use App\Core\View;

$d = $d ?? null;

$statusMeta = [
    'opened'           => [\App\Core\__('ui2c.0070'), 'abadge--info'],
    'seller_countered' => [\App\Core\__('ui2c.0070'), 'abadge--info'],
    'buyer_countered'  => [\App\Core\__('ui2c.0070'), 'abadge--info'],
    'seller_responded' => [\App\Core\__('ui2c.0070'), 'abadge--info'],
    'admin_review'     => [\App\Core\__('ui2c.0125'), 'abadge--wait'],
    'resolved_refund'  => [\App\Core\__('ui2c.0110'), 'abadge--off'],
    'resolved_partial' => [\App\Core\__('ui2c.0110'), 'abadge--off'],
    'resolved_denied'  => [\App\Core\__('ui2c.0115'), 'abadge--gray'],
];
$actionable = ['admin_review', 'opened', 'seller_countered', 'buyer_countered', 'seller_responded'];


?>
<?php if (!$d): ?>
<div class="adm__page">
  <div class="acard"><div class="acard__b"><div class="aempty">
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
    <h3><?= \App\Core\__('ui2.ui_52d1beb2') ?></h3><p><?= e(__('admin.dispute_not_found')) ?></p>
  </div></div></div>
</div>
<?php return; endif; ?>
<?php
$pricePaid = (float)($d['price_paid'] ?? 0);
$sellerAmount = (float)($d['seller_amount'] ?? $pricePaid);
$platformFee = (float)($d['platform_fee'] ?? 0);
$proposedAmount = $d['proposed_amount'] !== null ? (float)$d['proposed_amount'] : null;
$isResolved = in_array($d['status'], ['resolved_refund', 'resolved_denied', 'resolved_partial'], true);
$isPartyResolved = $isResolved && empty($d['admin_id']);
$isActionable = in_array($d['status'], $actionable, true);
$meta = $statusMeta[$d['status']] ?? [(string)$d['status'], 'abadge--gray'];
$ts = strtotime((string)($d['created_at'] ?? ''));
$yr = $ts ? date('Y', $ts) : date('Y');
$no = '#DS-' . $yr . '-' . str_pad((string)(int)$d['id'], 4, '0', STR_PAD_LEFT);

// 已持续天数
$ongoingDays = null;
if ($ts) {
    $end = !empty($d['resolved_at']) ? strtotime((string)$d['resolved_at']) : time();
    if ($end) $ongoingDays = max(0, (int)floor(($end - $ts) / 86400));
}

// 同类工单（同资源，只读展示）
$siblings = [];
try {
    $siblings = DB::query(
        "SELECT dp.id, dp.status, dp.created_at, r.title AS resource_title
         FROM disputes dp
         JOIN resource_purchases p ON p.id = dp.purchase_id
         JOIN resources r ON r.id = p.resource_id
         WHERE p.resource_id = ? AND dp.id <> ?
         ORDER BY dp.created_at DESC LIMIT 3",
        [(int)$d['resource_id'], (int)$d['id']]
    );
} catch (\Throwable $ex) {
    $siblings = [];
}
$avatar = static function (string $name): string {
    return e(mb_strtoupper(mb_substr($name, 0, 1)));
};
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_5f66ffeb') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= e($no) ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2b.0138') ?><?= e($no) ?></h1><p><?= \App\Core\__('ui2b.0176') ?><?= (int)($d['order_id'] ?? 0) ?> · <?= e($d['resource_title']) ?> · <?= e($meta[0]) ?></p></div>
    <div class="act">
      <a class="abtn abtn--outline" href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_3c3f0902') ?></a>
      <?php if (!empty($d['order_id'])): ?><a class="abtn abtn--outline" href="<?= url('/orders/' . (int)$d['order_id']) ?>"><?= \App\Core\__('ui2.ui_b2b26ca1') ?></a><?php endif; ?>
    </div>
  </div>

  <div class="astats">
    <div class="astat">
      <span class="ico vf-i-b"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 9h7M8.5 13h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= money($pricePaid) ?></b><span><?= \App\Core\__('ui2.ui_21b1cc65') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 7H5v4M5 11a8 8 0 1 1 .6 6.6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= $proposedAmount !== null ? money($proposedAmount) : '—' ?></b><span><?= \App\Core\__('ui2.ui_93b6bca7') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.3-5.6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18 3v4h-4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= money($platformFee) ?></b><span><?= \App\Core\__('ui2.ui_906f0d21') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-g"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.9"/><path d="M12 8v4.5l3 1.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= $ongoingDays !== null ? (int)$ongoingDays . \App\Core\__('ui2c.0013') : '—' ?></b><span><?= \App\Core\__('ui2.ui_894336e0') ?></span>
    </div>
  </div>

  <div class="acols">
    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_04a5a65a') ?></h3></div>
        <div class="acard__b">
          <div class="atl">
            <div class="atl__i is-ok">
              <span class="atl__d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
              <div class="atl__b"><b><?= \App\Core\__('ui2.ui_71055fc5') ?></b><em><?= e(substr((string)$d['created_at'], 0, 16)) ?></em><?php if (trim((string)$d['reason']) !== ''): ?><p><?= nl2br(e($d['reason'])) ?></p><?php endif; ?></div>
            </div>
            <?php if ($proposedAmount !== null): ?>
            <div class="atl__i is-ok">
              <span class="atl__d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
              <div class="atl__b"><b><?= \App\Core\__('ui2.ui_93b6bca7') ?></b><em><?= \App\Core\__('ui2.ui_b029d808') ?></em><p><?= \App\Core\__('ui2b.0150') ?><?= e(number_format($proposedAmount, 2)) ?><?= \App\Core\__('ui2b.0091') ?></p></div>
            </div>
            <?php endif; ?>
            <?php if ($isResolved): ?>
            <div class="atl__i is-ok">
              <span class="atl__d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
              <div class="atl__b"><b><?= \App\Core\__('ui2b.0131') ?><?= e($meta[0]) ?></b><?php if (!empty($d['resolved_at'])): ?><em><?= e(substr((string)$d['resolved_at'], 0, 16)) ?></em><?php endif; ?><p><?= $isPartyResolved ? e(__('admin.negotiated_resolution')) : e(__('admin.admin_resolution')) ?><?php if ($d['refund_amount'] !== null): ?><?= \App\Core\__('ui2b.0197') ?><?= e(number_format((float)$d['refund_amount'], 2)) ?><?= \App\Core\__('ui2b.0089') ?><?php endif; ?>。</p></div>
            </div>
            <?php else: ?>
            <div class="atl__i is-on">
              <span class="atl__d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="currentColor"/></svg></span>
              <div class="atl__b"><b><?= \App\Core\__('ui2.ui_484bf950') ?></b><em><?= \App\Core\__('ui2.ui_fa049b92') ?></em><p><?= \App\Core\__('ui2b.0137') ?><?= !empty($d['admin_name']) ? ' ' . e($d['admin_name']) : '' ?><?= \App\Core\__('ui2b.0175') ?></p></div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if ($isActionable): ?>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_1009ff77') ?></h3></div>
        <div class="acard__b">
          <form method="post" action="<?= url('/admin/disputes/' . (int)$d['id'] . '/resolve') ?>">
            <?= csrf_field() ?>
            <div class="afield">
              <label><?= e(__('admin.decision_method')) ?></label>
              <select class="aselect" name="action" id="admin-dispute-action">
                <option value="refund"><?= e(__('admin.full_refund', ['amount' => number_format($pricePaid, 2)])) ?></option>
                <option value="partial"><?= e(__('admin.partial_refund')) ?></option>
                <option value="deny"><?= e(__('admin.reject_dispute')) ?></option>
              </select>
            </div>
            <div class="afield" id="admin-partial-amount" style="display:none">
              <label><?= e(__('admin.refund_amount_max', ['amount' => number_format($pricePaid, 2)])) ?></label>
              <input class="ainput" type="number" name="refund_amount" step="0.01" min="0.01" max="<?= e($pricePaid) ?>" placeholder="0.00">
            </div>
            <div class="vf-row">
              <button class="abtn abtn--primary" type="submit"><?= e(__('admin.submit_decision')) ?></button>
            </div>
          </form>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_2fe9156c') ?></h3></div>
        <div class="acard__b">
          <dl class="akv akv--1">
            <div><dt><?= \App\Core\__('ui2.ui_6d5a15aa') ?></dt><dd>#<?= (int)($d['order_id'] ?? 0) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_fc89b373') ?></dt><dd><a href="<?= resource_url((int)$d['resource_id']) ?>"><?= e($d['resource_title']) ?></a></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_4329d421') ?></dt><dd><?= money($pricePaid) ?><?= \App\Core\__('ui2b.0089') ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_906f0d21') ?></dt><dd><?= money($platformFee) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_df110153') ?></dt><dd><?= money($sellerAmount) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_1d58b87a') ?></dt><dd><?= e(substr((string)$d['created_at'], 0, 16)) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_67440fb5') ?></dt><dd><?= e($meta[0]) ?></dd></div>
          </dl>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_e9988595') ?></h3></div>
        <div class="acard__b">
          <div class="vf-ucard">
            <span class="av av--lg"><?= $avatar((string)$d['buyer_name']) ?></span>
            <div class="vf-body">
              <div class="vf-nm"><b><?= e($d['buyer_name']) ?></b><span class="arole"><?= \App\Core\__('ui2.ui_cc969ea6') ?></span></div>
              <div class="vf-meta"><?= \App\Core\__('ui2.ui_5cfeaee2') ?></div>
            </div>
            <a class="abtn abtn--soft abtn--sm" href="<?= url('/admin/users') ?>"><?= \App\Core\__('ui2.ui_95b4d039') ?></a>
          </div>
          <div class="vf-ucard">
            <span class="av av--lg"><?= $avatar((string)$d['seller_name']) ?></span>
            <div class="vf-body">
              <div class="vf-nm"><b><?= e($d['seller_name']) ?></b><span class="arole"><?= \App\Core\__('ui2.ui_ae48dddc') ?></span></div>
              <div class="vf-meta"><?= \App\Core\__('ui2.ui_899d8263') ?></div>
            </div>
            <a class="abtn abtn--soft abtn--sm" href="<?= url('/admin/users') ?>"><?= \App\Core\__('ui2.ui_95b4d039') ?></a>
          </div>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_31c6c354') ?></h3></div>
        <div class="acard__b">
          <?php if (empty($siblings)): ?>
          <p style="margin:0;color:var(--dim);font-size:.85rem"><?= \App\Core\__('ui2.ui_0fa6e7f5') ?></p>
          <?php else: ?>
          <div class="vf-hist">
            <?php foreach ($siblings as $s): ?>
            <?php
                $sts = strtotime((string)($s['created_at'] ?? ''));
                $syr = $sts ? date('Y', $sts) : date('Y');
                $sno = '#DS-' . $syr . '-' . str_pad((string)(int)$s['id'], 4, '0', STR_PAD_LEFT);
                $smeta = $statusMeta[$s['status']] ?? [(string)$s['status'], 'abadge--gray'];
            ?>
            <a href="<?= url('/admin/disputes/' . (int)$s['id']) ?>"><span class="id"><?= e($sno) ?></span><span class="rs"><?= e($s['resource_title']) ?></span><span class="abadge <?= e($smeta[1]) ?>"><?= e($smeta[0]) ?></span></a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php if ($isActionable): ?>
<?php View::pushScript(<<<'HTML'
<script>
(function(){
  var sel = document.getElementById('admin-dispute-action');
  var box = document.getElementById('admin-partial-amount');
  if (!sel || !box) return;
  sel.addEventListener('change', function(){ box.style.display = this.value === 'partial' ? '' : 'none'; });
})();
</script>
HTML); ?>
<?php endif; ?>