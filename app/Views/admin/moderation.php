<?php /** 审核队列 —— heiziyuan admin-moderation.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, resource_url, thread_url, __};
use App\Core\DB;
use App\Core\View;

$list = $list ?? [];

$typeMeta = [
    'resource' => [\App\Core\__('ui2c.0225'), 'abadge--info'],
    'thread'   => [\App\Core\__('ui2c.0116'), 'abadge--gray'],
    'post'     => [\App\Core\__('ui2c.0116'), 'abadge--gray'],
    'review'   => [\App\Core\__('ui2c.0217'), 'abadge--gray'],
];
$statusMeta = [
    'pending'  => [\App\Core\__('ui2c.0122'), 'abadge--wait'],
    'approved' => [\App\Core\__('ui2c.0112'), 'abadge--on'],
    'removed'  => [\App\Core\__('ui2c.0115'), 'abadge--off'],
    'ignored'  => [\App\Core\__('ui2c.0104'), 'abadge--gray'],
];

// 状态计数（只读展示数据）
$counts = ['pending' => 0, 'approved' => 0, 'removed' => 0, 'ignored' => 0];
$total = 0;
try {
    foreach (DB::query("SELECT status, COUNT(*) AS c FROM moderation_queue GROUP BY status") as $row) {
        $counts[$row['status']] = (int)$row['c'];
        $total += (int)$row['c'];
    }
} catch (\Throwable $ex) {
    // 忽略
}

// 审核记录（只读展示数据）
$records = [];
try {
    $records = DB::query(
        "SELECT al.created_at, al.detail, u.username AS admin_name
         FROM audit_logs al
         LEFT JOIN users u ON u.id = al.admin_id
         WHERE al.action = 'moderation_action'
         ORDER BY al.created_at DESC LIMIT 4"
    );
} catch (\Throwable $ex) {
    $records = [];
}
$actionLabel = ['approve' => \App\Core\__('ui2c.0242'), 'remove' => \App\Core\__('ui2c.0182'), 'ignore' => \App\Core\__('ui2c.0127')];


?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_85bbe2e4') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_85bbe2e4') ?></h1><p><?= \App\Core\__('ui2b.0156') ?><?= (int)$total ?><?= \App\Core\__('ui2b.0064') ?><?= (int)$counts['pending'] ?><?= \App\Core\__('ui2b.0065') ?></p></div>
    <div class="act">
      <button class="abtn abtn--ok" type="button"><?= \App\Core\__('ui2.ui_58160a33') ?></button>
      <button class="abtn abtn--ghost" type="button"><?= \App\Core\__('ui2.ui_c37d419d') ?></button>
    </div>
  </div>

  <div class="abtoolbar">
    <div class="apills">
      <a class="on" href="<?= url('/admin/moderation') ?>"><?= \App\Core\__('ui2.ui_5e011020') ?><span class="n"><?= (int)$counts['pending'] ?></span></a>
      <a href="<?= url('/admin/moderation') ?>"><?= \App\Core\__('ui2.ui_1cbcc03c') ?><span class="n"><?= (int)$counts['approved'] ?></span></a>
      <a href="<?= url('/admin/moderation') ?>"><?= \App\Core\__('ui2.ui_a6ed5893') ?><span class="n"><?= (int)$counts['removed'] ?></span></a>
      <a href="<?= url('/admin/moderation') ?>"><?= \App\Core\__('ui2.ui_c1a42655') ?><span class="n"><?= (int)$total ?></span></a>
    </div>
  </div>

  <div class="atip">
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.9"/><path d="M12 8h.01M11 12h1v5h1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span><?= \App\Core\__('ui2.ui_ba0939f1') ?><b><?= \App\Core\__('ui2.ui_5e011020') ?></b><?= \App\Core\__('ui2.ui_a50654d4') ?></span>
  </div>

  <div class="acard">
    <?php if (empty($list)): ?>
    <div class="acard__b">
      <div class="aempty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <h3><?= \App\Core\__('ui2.ui_8943c1f0') ?></h3><p><?= \App\Core\__('ui2.ui_180c980c') ?></p>
      </div>
    </div>
    <?php else: ?>
    <div class="atbl atbl--card">
      <div class="atbl__h a-mod"><span><?= \App\Core\__('ui2.ui_fcf0e784') ?></span><span><?= \App\Core\__('ui2.ui_02c73e44') ?></span><span><?= \App\Core\__('ui2.ui_6805062a') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_ca04c6c8') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>

      <?php foreach ($list as $m): ?>
      <?php
        $tm = $typeMeta[$m['item_type']] ?? [(string)$m['item_type'], 'abadge--gray'];
        $sm = $statusMeta[$m['status']] ?? [(string)$m['status'], 'abadge--gray'];
        $itemId = (int)$m['item_id'];
        $targetTitle = '#' . $itemId;
        $targetHref = url('/admin/moderation');
        try {
            if ($m['item_type'] === 'resource') {
                $t = DB::scalar("SELECT title FROM resources WHERE id=?", [$itemId]);
                if ($t) $targetTitle = '#' . $itemId . ' ' . $t;
                $targetHref = resource_url($itemId);
            } elseif ($m['item_type'] === 'thread') {
                $t = DB::scalar("SELECT title FROM threads WHERE id=?", [$itemId]);
                if ($t) $targetTitle = '#' . $itemId . ' ' . $t;
                $targetHref = thread_url($itemId);
            }
        } catch (\Throwable $ex) {
            // 忽略
        }
        $isPending = $m['status'] === 'pending';
      ?>
      <div class="atr a-mod">
        <span><span class="abadge <?= e($tm[1]) ?>"><?= e($tm[0]) ?></span></span>
        <span class="vf-col"><a class="t" href="<?= e($targetHref) ?>"><?= e($targetTitle) ?></a><em class="vf-sub"><?= e(substr((string)$m['created_at'], 0, 16)) ?></em></span>
        <span class="d"><?= e($m['reason'] ?? '—') ?></span>
        <span class="d hide-s"><?= e($m['reporter_name'] ?? __('admin.anonymous')) ?></span>
        <span><span class="abadge <?= e($sm[1]) ?>"><?= e($sm[0]) ?></span></span>
        <span class="acts">
          <?php if ($isPending): ?>
          <form method="post" action="<?= url('/admin/moderation/' . (int)$m['id'] . '/action') ?>" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="abtn abtn--ok abtn--sm"><?= e(__('admin.approve')) ?></button>
          </form>
          <form method="post" action="<?= url('/admin/moderation/' . (int)$m['id'] . '/action') ?>" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove">
            <button type="submit" class="abtn abtn--ghost abtn--sm"><?= e(__('admin.remove')) ?></button>
          </form>
          <form method="post" action="<?= url('/admin/moderation/' . (int)$m['id'] . '/action') ?>" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ignore">
            <button type="submit" class="abtn abtn--outline abtn--sm"><?= e(__('admin.ignore')) ?></button>
          </form>
          <?php endif; ?>
          <a class="abtn abtn--outline abtn--sm" href="<?= e($targetHref) ?>"><?= \App\Core\__('ui2.ui_36352a08') ?></a>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="acard">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_a530416d') ?></h3></div>
    <div class="acard__b">
      <?php if (empty($records)): ?>
      <p style="margin:0;color:var(--dim);font-size:.85rem"><?= \App\Core\__('ui2.ui_935f2859') ?></p>
      <?php else: ?>
      <div class="vf-hist">
        <?php foreach ($records as $r): ?>
        <?php
            $det = json_decode((string)($r['detail'] ?? ''), true);
            $det = is_array($det) ? $det : [];
            $aLabel = $actionLabel[$det['action'] ?? ''] ?? \App\Core\__('ui2c.0087');
            $detType = (string)($det['item_type'] ?? '');
            $tLabel = isset($typeMeta[$detType]) ? $typeMeta[$detType][0] : $detType;
            $iId = isset($det['item_id']) ? (int)$det['item_id'] : 0;
            $rs = $aLabel . ' · ' . $tLabel . ' #' . $iId;
        ?>
        <a href="<?= url('/admin/audit-logs') ?>"><span class="id"><?= e(substr((string)$r['created_at'], 0, 16)) ?></span><span class="rs"><?= e($rs) ?></span><span class="op"><?= e($r['admin_name'] ?? '—') ?></span></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>