<?php /** DMCA 详情 —— heiziyuan admin-dmca-show.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, resource_url, __};
use App\Core\DB;
use App\Core\View;

$d = $d ?? null;

$statusMeta = [
    'submitted'       => [\App\Core\__('ui2c.0121'), 'abadge--wait'],
    'under_review'    => [\App\Core\__('ui2c.0092'), 'abadge--wait'],
    'content_removed' => [\App\Core\__('ui2c.0060'), 'abadge--off'],
    'counter_notice'  => [\App\Core\__('ui2c.0080'), 'abadge--info'],
    'restored'        => [\App\Core\__('ui2c.0105'), 'abadge--on'],
    'rejected'        => [\App\Core\__('ui2c.0115'), 'abadge--gray'],
];


?>
<?php if (!$d): ?>
<div class="adm__page">
  <div class="acard"><div class="acard__b"><div class="aempty">
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
    <h3><?= \App\Core\__('ui2.ui_5ed770ab') ?></h3><p><?= e(__('admin.complaint_not_found')) ?></p>
  </div></div></div>
</div>
<?php return; endif; ?>
<?php
$meta = $statusMeta[$d['status']] ?? [(string)$d['status'], 'abadge--gray'];
$ts = strtotime((string)($d['created_at'] ?? ''));
$yr = $ts ? date('Y', $ts) : date('Y');
$no = '#DMCA-' . $yr . '-' . str_pad((string)(int)$d['id'], 4, '0', STR_PAD_LEFT);
$isResolved = !empty($d['resolved_at']);

// 处理时限（收到材料后 72 小时首响）
$deadline = '';
if ($isResolved) {
    $deadline = \App\Core\__('ui2c.0102');
} elseif ($ts) {
    $left = (int)ceil(($ts + 72 * 3600 - time()) / 86400);
    $deadline = $left >= 0 ? \App\Core\__('ui2c.0067') . $left . \App\Core\__('ui2c.0013') : \App\Core\__('ui2c.0113') . abs($left) . \App\Core\__('ui2c.0013');
} else {
    $deadline = '—';
}

// 资源作者名（只读查询）
$sellerName = '';
try {
    if (!empty($d['seller_id'])) {
        $sellerName = (string)DB::scalar("SELECT username FROM users WHERE id=?", [(int)$d['seller_id']]);
    }
} catch (\Throwable $ex) {
    $sellerName = '';
}

// 历史同类投诉（同资源，只读查询）
$history = [];
try {
    $history = DB::query(
        "SELECT id, status, created_at, resource_title FROM (
            SELECT d.id, d.status, d.created_at, r.title AS resource_title
            FROM dmca_notices d JOIN resources r ON r.id = d.resource_id
            WHERE d.resource_id = ? AND d.id <> ?
            ORDER BY d.created_at DESC LIMIT 3
         ) t",
        [(int)$d['resource_id'], (int)$d['id']]
    );
} catch (\Throwable $ex) {
    $history = [];
}
$statusOptions = [
    'under_review'    => __('admin.status_under_review'),
    'content_removed' => __('admin.status_content_removed_action'),
    'restored'        => __('admin.status_restored'),
    'rejected'        => __('admin.reject_complaint'),
];
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/admin/dmca') ?>"><?= \App\Core\__('ui2.ui_1231babf') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= e($no) ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2b.0143') ?><?= e($no) ?></h1><p><?= \App\Core\__('ui2b.0147') ?><?= e(substr((string)$d['created_at'], 0, 16)) ?><?= \App\Core\__('ui2b.0191') ?><?= e($meta[0]) ?>。</p></div>
    <div class="act">
      <a class="abtn abtn--outline" href="<?= url('/admin/dmca') ?>"><?= \App\Core\__('ui2.ui_3c3f0902') ?></a>
      <a class="abtn abtn--outline" href="<?= e(url('/dmca/' . (int)$d['id'] . '/materials')) ?>"><?= \App\Core\__('ui2.ui_5f1b5b8d') ?></a>
    </div>
  </div>

  <div class="acols">
    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_aaddfb07') ?></h3></div>
        <div class="acard__b">
          <dl class="akv akv--1">
            <div><dt><?= \App\Core\__('ui2.ui_2f9ce5ec') ?></dt><dd><?= e($d['complainant_name'] ?? __('admin.anonymous')) ?></dd></div>
            <?php if (!empty($d['complainant_email'])): ?>
            <div><dt><?= \App\Core\__('ui2.ui_d4c1e026') ?></dt><dd><?= e($d['complainant_email']) ?></dd></div>
            <?php endif; ?>
            <div><dt><?= \App\Core\__('ui2.ui_1d2c0813') ?></dt><dd><a href="<?= resource_url((int)$d['resource_id']) ?>"><?= e($d['resource_title']) ?></a></dd></div>
            <?php if ($sellerName !== ''): ?>
            <div><dt><?= \App\Core\__('ui2.ui_899d8263') ?></dt><dd><?= e($sellerName) ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($d['evidence_url'])): ?>
            <div><dt><?= \App\Core\__('ui2.ui_2c945b95') ?></dt><dd><a href="<?= e($d['evidence_url']) ?>" target="_blank" rel="noopener"><?= e($d['evidence_url']) ?></a></dd></div>
            <?php endif; ?>
            <div><dt><?= \App\Core\__('ui2.ui_dea59cd9') ?></dt><dd><?= e($d['admin_name'] ?? __('admin.unassigned')) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_4450f930') ?></dt><dd><?= e(substr((string)$d['created_at'], 0, 16)) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_1e7d2f91') ?></dt><dd><?= e($deadline) ?></dd></div>
          </dl>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_898cb346') ?></h3></div>
        <div class="acard__b">
          <p><?= nl2br(e($d['reason'])) ?></p>
          <?php if (!empty($d['evidence_url'])): ?>
          <blockquote class="vf-quote"><?= e(__('admin.evidence_link')) ?>：<a href="<?= e($d['evidence_url']) ?>" target="_blank" rel="noopener"><?= e($d['evidence_url']) ?></a></blockquote>
          <?php endif; ?>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_72a325ea') ?></h3></div>
        <div class="acard__b">
          <div class="atl">
            <div class="atl__i is-ok">
              <span class="atl__d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
              <div class="atl__b"><b><?= \App\Core\__('ui2.ui_bc0a3940') ?></b><em><?= e(substr((string)$d['created_at'], 0, 16)) ?></em></div>
            </div>
            <div class="atl__i <?= $isResolved ? 'is-ok' : 'is-on' ?>">
              <span class="atl__d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="currentColor"/></svg></span>
              <div class="atl__b"><b><?= $isResolved ? \App\Core\__('ui2c.0088') : \App\Core\__('ui2c.0086') ?></b><em><?= $isResolved ? e(substr((string)$d['resolved_at'], 0, 16)) : \App\Core\__('ui2c.0192') ?></em></div>
            </div>
          </div>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_83872846') ?></h3></div>
        <div class="acard__b">
          <form method="post" action="<?= url('/admin/dmca/' . (int)$d['id'] . '/action') ?>">
            <?= csrf_field() ?>
            <div class="afield">
              <label><?= e(__('admin.status')) ?></label>
              <select class="aselect" name="status">
                <?php foreach ($statusOptions as $val => $label): ?>
                <option value="<?= e($val) ?>" <?= $d['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="vf-row">
              <button class="abtn abtn--primary" type="submit"><?= e(__('admin.submit')) ?></button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_899d8263') ?></h3></div>
        <div class="acard__b">
          <div class="vf-user">
            <span class="av av--lg"><?= e(mb_strtoupper(mb_substr($sellerName !== '' ? $sellerName : '?', 0, 1))) ?></span>
            <div class="vf-body">
              <div class="vf-nm"><b><?= e($sellerName !== '' ? $sellerName : '—') ?></b><span class="arole"><?= \App\Core\__('ui2.ui_899d8263') ?></span></div>
              <div class="vf-meta"><?= \App\Core\__('ui2b.0160') ?><?= e($d['resource_title']) ?></div>
            </div>
          </div>
          <div class="vf-btns">
            <a class="abtn abtn--soft abtn--sm" href="<?= resource_url((int)$d['resource_id']) ?>"><?= \App\Core\__('ui2.ui_857f8cb5') ?></a>
          </div>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_436d4271') ?></h3></div>
        <div class="acard__b">
          <?php if (empty($history)): ?>
          <p style="margin:0;color:var(--dim);font-size:.85rem"><?= \App\Core\__('ui2.ui_2814b9bc') ?></p>
          <?php else: ?>
          <div class="vf-hist">
            <?php foreach ($history as $h): ?>
            <?php
                $hts = strtotime((string)($h['created_at'] ?? ''));
                $hyr = $hts ? date('Y', $hts) : date('Y');
                $hno = '#DMCA-' . $hyr . '-' . str_pad((string)(int)$h['id'], 4, '0', STR_PAD_LEFT);
                $hmeta = $statusMeta[$h['status']] ?? [(string)$h['status'], 'abadge--gray'];
            ?>
            <a href="<?= url('/admin/dmca/' . (int)$h['id']) ?>"><span class="id"><?= e($hno) ?></span><span class="rs"><?= e($h['resource_title']) ?></span><span class="abadge <?= e($hmeta[1]) ?>"><?= e($hmeta[0]) ?></span></a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>