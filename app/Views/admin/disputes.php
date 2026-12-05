<?php /** 交易纠纷 —— heiziyuan admin-disputes.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, money, __};
use App\Core\DB;
use App\Core\View;

$list = $list ?? [];

// 状态 → 文案 / 徽章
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
$statusGroup = [
    'opened' => 'negotiating', 'seller_countered' => 'negotiating', 'buyer_countered' => 'negotiating',
    'seller_responded' => 'negotiating', 'admin_review' => 'pending',
    'resolved_refund' => 'refunded', 'resolved_partial' => 'refunded', 'resolved_denied' => 'denied',
];

// 统计（只读展示数据）
$total = 0; $sumAmount = 0.0; $refundAmount = 0.0; $avgDays = null;
$groupCounts = ['pending' => 0, 'negotiating' => 0, 'refunded' => 0, 'denied' => 0];
try {
    $total = (int)DB::scalar("SELECT COUNT(*) FROM disputes");
    $sumAmount = (float)DB::scalar("SELECT COALESCE(SUM(p.price_paid),0) FROM disputes dp JOIN resource_purchases p ON p.id=dp.purchase_id");
    $refundAmount = (float)DB::scalar("SELECT COALESCE(SUM(refund_amount),0) FROM disputes WHERE refund_amount IS NOT NULL");
    $avgRaw = DB::scalar("SELECT AVG(TIMESTAMPDIFF(SECOND, created_at, resolved_at))/86400 FROM disputes WHERE resolved_at IS NOT NULL");
    $avgDays = $avgRaw !== null ? (float)$avgRaw : null;
    foreach (DB::query("SELECT status, COUNT(*) AS c FROM disputes GROUP BY status") as $row) {
        $g = $statusGroup[$row['status']] ?? null;
        if ($g !== null) $groupCounts[$g] += (int)$row['c'];
    }
} catch (\Throwable $ex) {
    // 忽略
}


?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_5f66ffeb') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_5f66ffeb') ?></h1><p><?= \App\Core\__('ui2.ui_404e0b50') ?></p></div>
    <div class="act"><a class="abtn abtn--outline" href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_211fcad8') ?></a></div>
  </div>

  <div class="astats">
    <div class="astat">
      <span class="ico vf-i-b"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3v18M6 4h11l-1.6 4L17 12H6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= (int)$total ?></b><span><?= \App\Core\__('ui2.ui_23027dce') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.9"/><path d="M12 8v8M9.5 10h5M9.5 14h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
      <b><?= money($sumAmount) ?></b><span><?= \App\Core\__('ui2.ui_1f147ed5') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-g"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6H5v4M5 10a9 9 0 1 1 1 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= money($refundAmount) ?></b><span><?= \App\Core\__('ui2.ui_53f19be2') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.9"/><path d="M12 8v4.5l3 1.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= $avgDays !== null ? number_format($avgDays, 1) . \App\Core\__('ui2c.0013') : '—' ?></b><span><?= \App\Core\__('ui2.ui_691c363e') ?></span>
    </div>
  </div>

  <div class="abtoolbar">
    <div class="apills">
      <a href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_5763bf41') ?><span class="n"><?= (int)$groupCounts['pending'] ?></span></a>
      <a href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_5284d41a') ?><span class="n"><?= (int)$groupCounts['negotiating'] ?></span></a>
      <a href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_718400a4') ?><span class="n"><?= (int)$groupCounts['refunded'] ?></span></a>
      <a href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_a6ed5893') ?><span class="n"><?= (int)$groupCounts['denied'] ?></span></a>
      <a class="on" href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_c1a42655') ?><span class="n"><?= (int)$total ?></span></a>
    </div>
  </div>

  <div class="acard">
    <?php if (empty($list)): ?>
    <div class="acard__b">
      <div class="aempty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <h3><?= \App\Core\__('ui2.ui_45249f33') ?></h3><p><?= \App\Core\__('ui2.ui_add019ab') ?></p>
      </div>
    </div>
    <?php else: ?>
    <div class="atbl atbl--card">
      <div class="atbl__h a-disp"><span><?= \App\Core\__('ui2.ui_351a2eef') ?></span><span><?= \App\Core\__('ui2.ui_1d2c0813') ?></span><span><?= \App\Core\__('ui2.ui_e9596ab2') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_4329d421') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>

      <?php foreach ($list as $d): ?>
      <?php
        $ts = strtotime((string)($d['created_at'] ?? ''));
        $yr = $ts ? date('Y', $ts) : date('Y');
        $no = '#DS-' . $yr . '-' . str_pad((string)(int)$d['id'], 4, '0', STR_PAD_LEFT);
        $meta = $statusMeta[$d['status']] ?? [(string)$d['status'], 'abadge--gray'];
        $resolved = in_array($d['status'], ['resolved_refund', 'resolved_denied', 'resolved_partial'], true);
      ?>
      <div class="atr a-disp">
        <span class="vf-col"><span class="vf-id"><?= e($no) ?></span><em class="vf-sub"><?= e(substr((string)$d['created_at'], 0, 10)) ?></em></span>
        <span class="d"><?= e($d['resource_title']) ?></span>
        <span class="vf-bs"><?= e($d['buyer_name']) ?> → <?= e($d['seller_name']) ?></span>
        <span class="num hide-s"><?= money($d['price_paid'] ?? 0) ?></span>
        <span><span class="abadge <?= e($meta[1]) ?>"><?= e($meta[0]) ?></span></span>
        <span class="acts"><a class="abtn <?= $resolved ? 'abtn--outline' : 'abtn--primary' ?> abtn--sm" href="<?= url('/admin/disputes/' . (int)$d['id']) ?>"><?= \App\Core\__('ui2.ui_36352a08') ?></a></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>