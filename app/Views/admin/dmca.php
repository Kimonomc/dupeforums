<?php /** DMCA 投诉 —— heiziyuan admin-dmca.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, resource_url, __};
use App\Core\DB;
use App\Core\View;

$list = $list ?? [];
$status = $status ?? '';

$statusMeta = [
    'submitted'       => [\App\Core\__('ui2c.0121'), 'abadge--wait'],
    'under_review'    => [\App\Core\__('ui2c.0092'), 'abadge--wait'],
    'content_removed' => [\App\Core\__('ui2c.0060'), 'abadge--off'],
    'counter_notice'  => [\App\Core\__('ui2c.0080'), 'abadge--info'],
    'restored'        => [\App\Core\__('ui2c.0105'), 'abadge--on'],
    'rejected'        => [\App\Core\__('ui2c.0115'), 'abadge--gray'],
];
// 过滤 Pill：状态 => 文案
$pills = [
    'submitted'       => \App\Core\__('ui2c.0121'),
    'under_review'    => \App\Core\__('ui2c.0092'),
    'content_removed' => \App\Core\__('ui2c.0060'),
    'counter_notice'  => \App\Core\__('ui2c.0080'),
    'rejected'        => \App\Core\__('ui2c.0115'),
];

$counts = [];
$total = 0;
try {
    foreach (DB::query("SELECT status, COUNT(*) AS c FROM dmca_notices GROUP BY status") as $row) {
        $counts[$row['status']] = (int)$row['c'];
        $total += (int)$row['c'];
    }
} catch (\Throwable $ex) {
    // 忽略
}


?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_1231babf') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_1231babf') ?></h1><p><?= \App\Core\__('ui2.ui_53e83882') ?></p></div>
    <div class="act"><a class="abtn abtn--outline" href="<?= url('/admin/dmca') ?>"><?= \App\Core\__('ui2.ui_83ed2bec') ?></a></div>
  </div>

  <div class="abtoolbar">
    <div class="apills">
      <?php foreach ($pills as $s => $label): ?>
      <a href="<?= url('/admin/dmca?status=' . $s) ?>"<?= $status === $s ? ' class="on"' : '' ?>><?= e($label) ?><span class="n"><?= (int)($counts[$s] ?? 0) ?></span></a>
      <?php endforeach; ?>
      <a href="<?= url('/admin/dmca') ?>"<?= $status === '' ? ' class="on"' : '' ?>><?= \App\Core\__('ui2.ui_c1a42655') ?><span class="n"><?= (int)$total ?></span></a>
    </div>
  </div>

  <div class="atip warn">
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>
    <span><?= \App\Core\__('ui2.ui_acd6ec7c') ?></span>
  </div>

  <div class="acard">
    <?php if (empty($list)): ?>
    <div class="acard__b">
      <div class="aempty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <h3><?= \App\Core\__('ui2.ui_b3b5dde4') ?></h3><p><?= \App\Core\__('ui2.ui_1c634d86') ?></p>
      </div>
    </div>
    <?php else: ?>
    <div class="atbl atbl--card">
      <div class="atbl__h a-dmca"><span><?= \App\Core\__('ui2.ui_bd03fe48') ?></span><span><?= \App\Core\__('ui2.ui_2f9ce5ec') ?></span><span><?= \App\Core\__('ui2.ui_1d2c0813') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_4450f930') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>

      <?php foreach ($list as $d): ?>
      <?php
        $ts = strtotime((string)($d['created_at'] ?? ''));
        $yr = $ts ? date('Y', $ts) : date('Y');
        $no = '#DMCA-' . $yr . '-' . str_pad((string)(int)$d['id'], 4, '0', STR_PAD_LEFT);
        $meta = $statusMeta[$d['status']] ?? [(string)$d['status'], 'abadge--gray'];
        $complainant = $d['complainant_name'] ?? $d['complainant_email'] ?? __('admin.anonymous');
        $pending = in_array($d['status'], ['submitted', 'under_review'], true);
      ?>
      <div class="atr a-dmca">
        <span class="vf-id"><?= e($no) ?></span>
        <span class="t"><?= e($complainant) ?></span>
        <span class="d"><a href="<?= resource_url((int)$d['resource_id']) ?>"><?= e($d['resource_title']) ?></a></span>
        <span><span class="abadge <?= e($meta[1]) ?>"><?= e($meta[0]) ?></span></span>
        <span class="num hide-s"><?= e(substr((string)$d['created_at'], 0, 16)) ?></span>
        <span class="acts"><a class="abtn <?= $pending ? 'abtn--primary' : 'abtn--outline' ?> abtn--sm" href="<?= url('/admin/dmca/' . (int)$d['id']) ?>"><?= $pending ? \App\Core\__('ui2c.0085') : \App\Core\__('ui2c.0162') ?></a></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="acard">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_6a98d72a') ?></h3></div>
    <div class="acard__b">
      <ol class="vf-steps">
        <li><?= \App\Core\__('ui2.ui_912fb4e0') ?></li>
        <li><?= \App\Core\__('ui2.ui_5735a6c8') ?></li>
        <li><?= \App\Core\__('ui2.ui_ca13c28d') ?></li>
        <li><?= \App\Core\__('ui2.ui_c6b374b8') ?></li>
        <li><?= \App\Core\__('ui2.ui_fa82e91f') ?></li>
      </ol>
    </div>
  </div>
</div>