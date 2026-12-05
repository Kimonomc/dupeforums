<?php /** 审计日志 —— heiziyuan admin-audit-logs.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url};
use App\Core\DB;
use App\Core\View;

$logs = $logs ?? [];

// 当前筛选条件
$filters = $filters ?? [];
$fQ = (string)($filters['q'] ?? '');
$fAction = (string)($filters['action'] ?? '');
$fFrom = (string)($filters['from'] ?? '');
$fTo = (string)($filters['to'] ?? '');
$exportQs = http_build_query(array_filter(['q' => $fQ, 'action' => $fAction, 'from' => $fFrom, 'to' => $fTo], fn($v) => $v !== ''));



// 操作 → 文案 / 徽章样式
$actionMeta = [
    'approve_resource'  => [\App\Core\__('ui2c.0230'), 'abadge--on'],
    'reject_resource'   => [\App\Core\__('ui2c.0232'), 'abadge--off'],
    'impersonate'       => [\App\Core\__('ui2c.0234'), 'abadge--info'],
    'adjust_balance'    => [\App\Core\__('ui2c.0040'), 'abadge--wait'],
    'moderation_action' => [\App\Core\__('ui2c.0032'), 'abadge--gray'],
    'grant_creator'     => [\App\Core\__('ui2c.0063'), 'abadge--info'],
    'revoke_creator'    => [\App\Core\__('ui2c.0141'), 'abadge--gray'],
    'set_role'          => [\App\Core\__('ui2c.0215'), 'abadge--info'],
    'dmca_action'       => [\App\Core\__('ui2c.0026'), 'abadge--wait'],
    'dispute_resolve'   => [\App\Core\__('ui2c.0205'), 'abadge--wait'],
];

// 操作计数（只读展示数据）
$counts = [];
$total = 0;
try {
    foreach (DB::query("SELECT action, COUNT(*) AS c FROM audit_logs GROUP BY action") as $row) {
        $counts[$row['action']] = (int)$row['c'];
        $total += (int)$row['c'];
    }
} catch (\Throwable $ex) {
    // 忽略
}
$pillGroups = [
    ['label' => \App\Core\__('ui2c.0229'), 'keys' => ['approve_resource', 'reject_resource']],
    ['label' => \App\Core\__('ui2c.0234'), 'keys' => ['impersonate']],
    ['label' => \App\Core\__('ui2c.0040'), 'keys' => ['adjust_balance']],
    ['label' => \App\Core\__('ui2c.0032'), 'keys' => ['moderation_action']],
    ['label' => \App\Core\__('ui2c.0063'), 'keys' => ['grant_creator', 'revoke_creator']],
];
// 筛选下拉可选操作（覆盖全部已知操作 + 库中出现过的操作）
$actionKeys = array_keys($actionMeta);
foreach (array_keys($counts) as $k) {
    if (!in_array($k, $actionKeys, true)) { $actionKeys[] = $k; }
}
$sumKeys = static function (array $keys) use ($counts): int {
    $n = 0;
    foreach ($keys as $k) { $n += (int)($counts[$k] ?? 0); }
    return $n;
};

// 操作者
$operators = [];
foreach ($logs as $l) {
    $u = (string)($l['admin_name'] ?? '');
    if ($u !== '') $operators[$u] = true;
}
$operators = array_keys($operators);
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_5b39c55e') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_5b39c55e') ?></h1><p><?= \App\Core\__('ui2b.0169') ?><?= (int)$total ?><?= \App\Core\__('ui2b.0063') ?><?php if ($operators): ?><?= \App\Core\__('ui2b.0192') ?><?= e(implode('、', array_slice($operators, 0, 5))) ?><?= count($operators) > 5 ? \App\Core\__('ui2c.0023') : '' ?><?php endif; ?>。</p></div>
    <div class="act"><button class="abtn abtn--outline" type="button" onclick="location.href='<?= e(url('/admin/audit-logs/export' . ($exportQs !== '' ? '?' . $exportQs : ''))) ?>'"><?= \App\Core\__('ui2.ui_bdcab41a') ?></button></div>
  </div>

  <div class="abtoolbar">
    <div class="apills">
      <a class="<?= $fAction === '' ? 'on' : '' ?>" href="<?= url('/admin/audit-logs') ?>"><?= \App\Core\__('ui2.ui_c1a42655') ?><span class="n"><?= (int)$total ?></span></a>
      <?php foreach ($pillGroups as $g): $gKey = implode(',', $g['keys']); ?>
      <a class="<?= $fAction === $gKey ? 'on' : '' ?>" href="<?= url('/admin/audit-logs?action=' . urlencode($gKey)) ?>"><?= e($g['label']) ?><span class="n"><?= $sumKeys($g['keys']) ?></span></a>
      <?php endforeach; ?>
    </div>
  </div>

  <form class="abtoolbar" id="auditFilter" method="get" action="<?= url('/admin/audit-logs') ?>">
    <span class="admsearch">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      <input type="text" name="q" value="<?= e($fQ) ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_2452980e')) ?>" />
    </span>
    <select class="aselect vf-wa" name="action">
      <option value=""><?= \App\Core\__('ui2.ui_c1a42655') ?></option>
      <?php foreach ($actionKeys as $ak): ?>
      <option value="<?= e($ak) ?>" <?= $fAction === $ak ? 'selected' : '' ?>><?= e($ak) ?></option>
      <?php endforeach; ?>
    </select>
    <input class="ainput vf-wd" type="date" name="from" value="<?= e($fFrom) ?>" placeholder="2026-06-29" />
    <span class="vf-sep"><?= \App\Core\__('ui2.ui_96f52225') ?></span>
    <input class="ainput vf-wd" type="date" name="to" value="<?= e($fTo) ?>" placeholder="2026-09-29" />
    <button class="abtn abtn--primary abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_9d6bf766') ?></button>
    <button class="abtn abtn--ghost abtn--sm" type="reset"><?= \App\Core\__('ui2.ui_66fa5965') ?></button>
  </form>

  <div class="acard">
    <?php if (empty($logs)): ?>
    <div class="acard__b">
      <div class="aempty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 12h7M9 16h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <h3><?= \App\Core\__('ui2.ui_00f9626b') ?></h3><p><?= \App\Core\__('ui2.ui_15dc396e') ?></p>
      </div>
    </div>
    <?php else: ?>
    <div class="atbl atbl--card">
      <div class="atbl__h a-audit"><span><?= \App\Core\__('ui2.ui_4501711c') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span><span><?= \App\Core\__('ui2.ui_02c73e44') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_688ab00f') ?></span><span><?= \App\Core\__('ui2.ui_88b060bc') ?></span></div>

      <?php foreach ($logs as $l): ?>
      <?php
        $meta = $actionMeta[$l['action']] ?? [(string)$l['action'], 'abadge--gray'];
        $tgtType = (string)($l['target_type'] ?? '—');
        $tgtId = $l['target_id'] !== null ? '#' . (int)$l['target_id'] : '—';
        $detail = (string)($l['detail'] ?? '—');
      ?>
      <div class="atr a-audit">
        <span class="num"><?= e(substr((string)$l['created_at'], 0, 16)) ?></span>
        <span><span class="abadge <?= e($meta[1]) ?>"><?= e($meta[0]) ?></span></span>
        <span class="d"><?= e($tgtType) ?> / <?= e($tgtId) ?></span>
        <span class="d hide-s" title="<?= e($detail) ?>"><?= e($detail) ?></span>
        <span class="d"><?= e($l['admin_name'] ?? '—') ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="acard">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_8ca63b07') ?></h3></div>
    <div class="acard__b">
      <ol class="vf-steps">
        <li><?= \App\Core\__('ui2.ui_06d38888') ?></li>
        <li><?= \App\Core\__('ui2.ui_77042f67') ?></li>
        <li><?= \App\Core\__('ui2.ui_dbda6fa8') ?></li>
      </ol>
    </div>
  </div>
</div>