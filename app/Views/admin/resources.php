<?php /** 资源审核 —— heiziyuan admin-resources.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, money, time_ago, resource_url};
use App\Core\DB;
use App\Core\View;

$resources = $resources ?? [];
$status = $status ?? 'pending';
$statusLabels = [
    'pending'  => \App\Core\__('ui2c.0123'),
    'approved' => \App\Core\__('ui2c.0112'),
    'rejected' => \App\Core\__('ui2c.0115'),
    'delisted' => \App\Core\__('ui2c.0096'),
    'draft'    => \App\Core\__('ui2c.0212'),
];



// 各状态资源数（只读展示数据）
$counts = [];
$total = 0;
try {
    foreach (DB::query("SELECT status, COUNT(*) AS c FROM resources WHERE deleted_at IS NULL GROUP BY status") as $row) {
        $counts[$row['status']] = (int)$row['c'];
        $total += (int)$row['c'];
    }
} catch (\Throwable $ex) {
    // 忽略
}
$badgeClass = [
    'draft'    => 'abadge--gray',
    'pending'  => 'abadge--wait',
    'approved' => 'abadge--on',
    'rejected' => 'abadge--off',
    'delisted' => 'abadge--info',
];
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_b2f2ea72') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_b2f2ea72') ?></h1><p><?= \App\Core\__('ui2b.0118') ?><?= $total ?><?= \App\Core\__('ui2b.0032') ?><?= (int)($counts['pending'] ?? 0) ?><?= \App\Core\__('ui2b.0022') ?><?= (int)($counts['approved'] ?? 0) ?><?= \App\Core\__('ui2b.0020') ?><?= (int)($counts['rejected'] ?? 0) ?><?= \App\Core\__('ui2b.0021') ?></p></div>
  </div>

  <div class="abtoolbar">
    <div class="apills">
      <?php foreach ($statusLabels as $s => $label): ?>
      <a href="<?= url('/admin/resources?status=' . $s) ?>"<?= $status === $s ? ' class="on"' : '' ?>><?= e($label) ?><span class="n"><?= (int)($counts[$s] ?? 0) ?></span></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="acard">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_2f33d808') ?></h3></div>
    <div class="acard__b">
      <ul class="vf-checks">
        <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 12h7M9 16h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_a28cd146') ?></li>
        <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v14H4z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8 9h8M8 13h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_ab383ac7') ?></li>
        <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_0fef2f15') ?></li>
        <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m8.5 12.2 2.4 2.4 4.6-4.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_1f1ab26d') ?></li>
      </ul>
    </div>
  </div>

  <div class="acard">
    <?php if (empty($resources)): ?>
    <div class="acard__b">
      <div class="aempty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        <h3><?= \App\Core\__('ui2.ui_af1cb3eb') ?></h3><p><?= \App\Core\__('ui2.ui_4bdf151f') ?></p>
      </div>
    </div>
    <?php else: ?>
    <div class="atbl atbl--card">
      <div class="atbl__h a-res"><span><?= \App\Core\__('ui2.ui_fc89b373') ?></span><span><?= \App\Core\__('ui2.ui_f38ee499') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_bb5883b8') ?></span><span><?= \App\Core\__('ui2.ui_a494f915') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_4450f930') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>
      <?php foreach ($resources as $r): ?>
      <?php
        $cover = !empty($r['cover_image']) ? url('/' . ltrim($r['cover_image'], '/')) : url('/assets/covers/3395442c5a883117d10740d1.png');
        $st = (string)$r['status'];
      ?>
      <div class="atr a-res">
        <span class="acellu vf-res">
          <img src="<?= e($cover) ?>" alt="<?= e($r['title']) ?><?= \App\Core\__('ui2b.0048') ?>" />
          <span><b><?= e($r['title']) ?></b><em>v<?= e($r['version'] ?? '1.0.0') ?></em></span>
        </span>
        <span class="d"><?= e($r['author_name']) ?></span>
        <span class="d hide-s"><?= e($r['category_name'] ?? '—') ?></span>
        <span class="num"><?= $r['is_free'] ? '<span class="abadge abadge--on">免费</span>' : money($r['price']) ?></span>
        <span class="num hide-s"><?= e(time_ago($r['created_at'])) ?></span>
        <span class="acts">
          <?php if ($st === 'pending'): ?>
          <form method="post" action="<?= url('/admin/resources/' . (int)$r['id'] . '/approve') ?>" style="display:inline"><?= csrf_field() ?><button type="submit" class="abtn abtn--ok abtn--sm"><?= \App\Core\__('ui2.ui_5bccd391') ?></button></form>
          <form method="post" action="<?= url('/admin/resources/' . (int)$r['id'] . '/reject') ?>" style="display:inline"><?= csrf_field() ?><button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_dddd496d') ?></button></form>
          <?php elseif ($st === 'rejected' || $st === 'draft'): ?>
          <form method="post" action="<?= url('/admin/resources/' . (int)$r['id'] . '/approve') ?>" style="display:inline"><?= csrf_field() ?><button type="submit" class="abtn abtn--ok abtn--sm"><?= \App\Core\__('ui2.ui_5bccd391') ?></button></form>
          <?php elseif ($st === 'approved'): ?>
          <form method="post" action="<?= url('/admin/resources/' . (int)$r['id'] . '/reject') ?>" style="display:inline"><?= csrf_field() ?><button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_88f4c581') ?></button></form>
          <?php endif; ?>
          <a class="abtn abtn--outline abtn--sm" href="<?= resource_url($r) ?>"><?= \App\Core\__('ui2.ui_808d506a') ?></a>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>