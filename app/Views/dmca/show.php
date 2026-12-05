<?php /** DMCA 投诉详情 —— heiziyuan dmca-thread.html 结构 + PHP 数据绑定（处理流程 / 管理员处理） */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, csrf_field, resource_url, __};

$d = $d ?? null;
$others = $others ?? [];
$supplements = $supplements ?? [];

// 状态 → [标签样式, 文案]（对照 heiziyuan dmca-thread.html 的状态标签配色）
$statusMap = [
    'submitted'       => ['tag--plat', __('dmca.submitted')],
    'under_review'    => ['tag--gold', __('dmca.reviewing')],
    'content_removed' => ['tag--hot', __('dmca.content_removed')],
    'counter_notice'  => ['tag--gold', __('dmca.counter_notice')],
    'restored'        => ['tag--mint', __('dmca.restored')],
    'rejected'        => ['tag--soft', __('dmca.rejected')],
];

// 页面专属样式（heiziyuan dmca-thread.html <style>）


if (!$d) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('dmca.not_found')) . '</h3><p><a class="btn btn--outline" href="' . e(url('/dmca')) . '">' . e(__('dmca.back_list')) . '</a></p></div></div></section>';
    return;
}

$st = $statusMap[$d['status']] ?? ['tag--soft', $d['status']];
$createdTs = strtotime((string)$d['created_at']);
$deadline = $createdTs ? date('Y-m-d H:i', $createdTs + 72 * 3600) : '—';
$complainant = $d['complainant_name'] ?? ($d['complainant_email'] ?? __('common.anonymous'));
$terminal = in_array($d['status'], ['content_removed', 'restored', 'rejected'], true);

// 处理状态提示
$statusMsg = match ($d['status']) {
    'submitted'       => \App\Core\__('ui2c.0136'),
    'under_review'    => \App\Core\__('ui2c.0159') . $deadline . \App\Core\__('ui2c.0011'),
    'content_removed' => \App\Core\__('ui2c.0108'),
    'counter_notice'  => \App\Core\__('ui2c.0107') . $deadline . '）。',
    'restored'        => \App\Core\__('ui2c.0089'),
    'rejected'        => \App\Core\__('ui2c.0206'),
    default           => '',
};

// 处理流程时间线（由工单状态派生）
$tl = [];
$tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0106'), 'desc' => '', 'meta' => date('Y-m-d H:i', $createdTs ?: time())];
$stage = ['submitted' => 0, 'under_review' => 1, 'counter_notice' => 2, 'content_removed' => 2, 'rejected' => 2, 'restored' => 3][$d['status']] ?? 0;
if ($stage >= 1) {
    $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0160'), 'desc' => '', 'meta' => date('Y-m-d H:i', $createdTs ?: time())];
}
if ($stage >= 2) {
    $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0111'), 'desc' => '', 'meta' => date('Y-m-d H:i', $createdTs ?: time())];
}
switch ($d['status']) {
    case 'submitted':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => \App\Core\__('ui2c.0189'), 'desc' => \App\Core\__('ui2c.0199'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'under_review':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => \App\Core\__('ui2c.0198'), 'desc' => \App\Core\__('ui2c.0166'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'counter_notice':
        $tl[] = ['cls' => 'is-on', 'icon' => 'clock', 'title' => \App\Core\__('ui2c.0190'), 'desc' => \App\Core\__('ui2c.0226'), 'meta' => \App\Core\__('ui2c.0238')];
        break;
    case 'content_removed':
        $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0060'), 'desc' => '', 'meta' => !empty($d['resolved_at']) ? e(date('Y-m-d H:i', strtotime((string)$d['resolved_at']))) : \App\Core\__('ui2c.0103')];
        break;
    case 'restored':
        $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0059'), 'desc' => '', 'meta' => !empty($d['resolved_at']) ? e(date('Y-m-d H:i', strtotime((string)$d['resolved_at']))) : \App\Core\__('ui2c.0103')];
        break;
    case 'rejected':
        $tl[] = ['cls' => 'is-ok', 'icon' => 'check', 'title' => \App\Core\__('ui2c.0135'), 'desc' => '', 'meta' => !empty($d['resolved_at']) ? e(date('Y-m-d H:i', strtotime((string)$d['resolved_at']))) : \App\Core\__('ui2c.0103')];
        break;
}
if (!$terminal) {
    $tl[] = ['cls' => '', 'icon' => 'dot', 'title' => \App\Core\__('ui2c.0200'), 'desc' => '', 'meta' => \App\Core\__('ui2c.0126')];
    $tl[] = ['cls' => '', 'icon' => 'dot', 'title' => \App\Core\__('ui2c.0134'), 'desc' => '', 'meta' => \App\Core\__('ui2c.0126')];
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
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/dmca') ?>"><?= \App\Core\__('ui2.ui_85b8fa7b') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>#DMCA-<?= (int)$d['id'] ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_20d6059b') ?><span class="cnt">#DMCA-<?= (int)$d['id'] ?></span></h1><p class="lead"><?= \App\Core\__('ui2.ui_caff1e15') ?></p></div>
      <div class="act">
        <a class="btn btn--outline" href="<?= url('/dmca') ?>"><?= \App\Core\__('dmca.back_list') ?></a>
        <a class="btn btn--outline" href="<?= url('/dmca/' . (int)$d['id'] . '/materials') ?>"><?= \App\Core\__('ui2.ui_5f1b5b8d') ?></a>
      </div>
    </div>
  </div>
  <div class="wrap">
    <div class="vf-status reveal"><span class="tag <?= e($st[0]) ?>"><?= e($st[1]) ?></span><span><?= e($statusMsg) ?></span></div>

    <div class="layout">
      <aside class="side">
        <div class="panel reveal">
          <div class="pnl__h" style="margin-bottom:0"><h3><?= \App\Core\__('ui2.ui_20f32e2f') ?></h3></div>
          <ul class="vf-list" style="margin-top:12px">
            <li><?= \App\Core\__('ui2.ui_7ab353f7') ?></li>
            <li><?= \App\Core\__('ui2.ui_6a081488') ?></li>
            <li><?= \App\Core\__('ui2.ui_b498a9b8') ?></li>
            <li><?= \App\Core\__('ui2.ui_4bcdb52c') ?></li>
          </ul>
        </div>

        <div class="panel reveal">
          <div class="pnl__h" style="margin-bottom:6px"><h3><?= \App\Core\__('ui2.ui_5a5d98ae') ?></h3><span class="sp"><?= count($others) ?><?= \App\Core\__('ui2b.0060') ?></span></div>
          <?php if (empty($others)): ?>
          <p style="margin:12px 0 0;font-size:.8rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_2754b3bb') ?></p>
          <?php else: ?>
          <div>
            <?php foreach ($others as $o): $ost = $statusMap[$o['status']] ?? ['tag--soft', $o['status']]; ?>
            <div class="vf-citem"><a href="<?= url('/dmca/' . (int)$o['id']) ?>"><b>#DMCA-<?= (int)$o['id'] ?></b><p><span class="tag <?= e($ost[0]) ?>"><?= e($ost[1]) ?></span><span class="num"><?= e(date('Y-m-d', strtotime($o['created_at']))) ?></span></p></a></div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </aside>

      <div>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><h3><?= \App\Core\__('ui2.ui_aaddfb07') ?></h3></div>
          <div class="vf-akv">
            <div><span class="k"><?= \App\Core\__('ui2.ui_2f9ce5ec') ?></span><span class="v"><?= e($complainant) ?></span></div>
            <div><span class="k"><?= \App\Core\__('dmca.contact_email') ?></span><span class="v"><?= e($d['complainant_email'] ?: '—') ?></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_1d2c0813') ?></span><span class="v"><a class="vf-link" href="<?= resource_url($d['resource_id']) ?>"><?= e($d['resource_title']) ?></a></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_899d8263') ?></span><span class="v"><?= e(!empty($d['seller_name']) ? $d['seller_name'] : '—') ?></span></div>
            <div><span class="k"><?= \App\Core\__('dmca.handle_admin') ?></span><span class="v"><?= e(!empty($d['admin_name']) ? $d['admin_name'] : '—') ?></span></div>
            <div><span class="k"><?= \App\Core\__('dmca.submit_time') ?></span><span class="v"><span class="num"><?= e(date('Y-m-d H:i', $createdTs ?: time())) ?></span></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_1e7d2f91') ?></span><span class="v"><?= \App\Core\__('ui2.ui_dccc6516') ?></span></div>
            <div><span class="k"><?= \App\Core\__('ui2.ui_e0ebd9ed') ?></span><span class="v"><span class="tag <?= e($st[0]) ?>"><?= e($st[1]) ?></span></span></div>
          </div>

          <p class="vf-sub"><?= \App\Core\__('ui2.ui_898cb346') ?></p>
          <div class="vf-quote">
            <p><?= nl2br(e($d['reason'])) ?></p>
          </div>

          <p class="vf-sub"><?= \App\Core\__('ui2.ui_2c945b95') ?></p>
          <p style="margin:0;display:grid;gap:7px;font-size:.85rem">
            <?php if (!empty($d['evidence_url'])): ?>
            <a class="vf-link" href="<?= e($d['evidence_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($d['evidence_url']) ?></a>
            <?php else: ?>
            <span style="color:var(--faint)"><?= \App\Core\__('ui2.ui_14686e0c') ?></span>
            <?php endif; ?>
          </p>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.2" stroke="currentColor" stroke-width="1.9"/><path d="M12 7.5V12l3 1.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_72a325ea') ?></h3></div>
          <div class="vf-tl">
            <?php foreach ($tl as $item): ?>
            <div class="vf-tl__i<?= $item['cls'] !== '' ? ' ' . e($item['cls']) : '' ?>">
              <span class="vf-tl__d"><?= $tlIcon($item['icon']) ?></span>
              <div class="vf-tl__b"><b><?= e($item['title']) ?></b><?php if ($item['desc'] !== ''): ?><p><?= e($item['desc']) ?></p><?php endif; ?><em><?= e($item['meta']) ?></em></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (Auth::isAdmin()): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4 6v6c0 4.4 3.4 7.6 8 9 4.6-1.4 8-4.6 8-9V6l-8-3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('dmca.admin_action') ?></h3></div>
          <form method="post" action="<?= url('/admin/dmca/' . (int)$d['id'] . '/action') ?>">
            <?= csrf_field() ?>
            <div class="field">
              <label for="dm-status"><?= \App\Core\__('dmca.change_status') ?></label>
              <select class="select" name="status" id="dm-status">
                <option value="under_review" <?= $d['status'] === 'under_review' ? 'selected' : '' ?>><?= \App\Core\__('dmca.reviewing') ?></option>
                <option value="content_removed" <?= $d['status'] === 'content_removed' ? 'selected' : '' ?>><?= \App\Core\__('dmca.remove_content') ?></option>
                <option value="restored" <?= $d['status'] === 'restored' ? 'selected' : '' ?>><?= \App\Core\__('dmca.restore_content') ?></option>
                <option value="rejected" <?= $d['status'] === 'rejected' ? 'selected' : '' ?>><?= \App\Core\__('dmca.reject_complaint') ?></option>
              </select>
            </div>
            <div style="margin-top:12px"><button type="submit" class="btn btn--danger"><?= \App\Core\__('dmca.submit') ?></button></div>
          </form>
        </div>
        <?php else: ?>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20V8m0 0 4 4m-4-4-4 4M5 5h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_c5c073b3') ?></h3></div>
          <form method="post" action="<?= url('/dmca/' . (int)$d['id'] . '/supplements') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="field">
              <label for="dmc-note"><?= \App\Core\__('ui2.ui_7fa55c35') ?></label>
              <textarea class="input" id="dmc-note" name="note" rows="6" style="height:auto;min-height:140px;padding:12px 14px;resize:vertical;line-height:1.7" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_bd3be699')) ?>"></textarea>
              <span class="hint"><?= \App\Core\__('ui2.ui_97741901') ?></span>
            </div>
            <div class="field">
              <label for="dmc-file"><?= \App\Core\__('ui2.ui_8c845749') ?></label>
              <div class="vf-drop">
                <span><?= \App\Core\__('ui2.ui_5005779b') ?></span>
                <span style="font-size:.72rem"><?= \App\Core\__('ui2.ui_22fd9307') ?></span>
                <input type="file" id="dmc-file" name="file" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx,.txt" />
              </div>
            </div>
            <button class="btn btn--primary" type="submit"><?= \App\Core\__('ui2.ui_eb976ccc') ?></button>
          </form>
        </div>
        <?php endif; ?>

        <?php if (!empty($supplements)): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><h3><?= \App\Core\__('ui2.ui_9bad8521') ?></h3><span class="sp"><?= count($supplements) ?><?= \App\Core\__('ui2b.0060') ?></span></div>
          <?php foreach ($supplements as $s): ?>
          <div class="vf-quote" style="margin-top:10px">
            <?php if (trim((string)($s['note'] ?? '')) !== ''): ?><p><?= nl2br(e($s['note'])) ?></p><?php endif; ?>
            <?php if (!empty($s['file_path'])): ?>
            <p style="margin:8px 0 0"><a class="vf-link" href="<?= e(url('/' . ltrim((string)$s['file_path'], '/'))) ?>" target="_blank" rel="noopener noreferrer"><?= \App\Core\__('ui2b.0186') ?><?= e($s['original_filename'] ?: \App\Core\__('ui2c.0029')) ?></a></p>
            <?php endif; ?>
            <p style="margin:8px 0 0;font-size:.76rem;color:var(--faint)"><?= e($s['username'] ?? '—') ?> · <?= e(date('Y-m-d H:i', strtotime((string)$s['created_at']))) ?></p>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>