<?php /** 第三方任务提交审核（后台） */
use function App\Core\{e, url, csrf_field, time_ago};
use App\Core\View;

$pending = $pending ?? [];
$processed = $processed ?? [];
$rewardText = static function (array $s): string {
    if ((int)($s['reward_voucher'] ?? 0) > 0) return (int)$s['reward_voucher'] . \App\Core\__('ui2c.0018');
    if ((float)($s['reward_gold'] ?? 0) > 0) return rtrim(rtrim(number_format((float)$s['reward_gold'], 2, '.', ''), '0'), '.') . \App\Core\__('ui2c.0024');
    return (int)($s['reward_iron'] ?? 0) . \App\Core\__('ui2c.0025');
};
$approved = 0;
$rejected = 0;
foreach ($processed as $p) {
    if ($p['status'] === 'approved') $approved++;
    elseif ($p['status'] === 'rejected') $rejected++;
}



View::pushScript(<<<'HTML'
<script>
document.addEventListener('click', function (ev) {
  var b = ev.target.closest('[data-copy]');
  if (!b) return;
  var text = b.getAttribute('data-copy') || '';
  function done(){ var old=b.textContent; b.textContent='已复制'; setTimeout(function(){b.textContent=old;},1200); }
  if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(done); }
});
</script>
HTML);
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_a4178a08') ?></span></nav>

  <div class="admhead">
    <div>
      <h1><?= \App\Core\__('ui2.ui_9b6ee4ba') ?></h1>
      <p><?= \App\Core\__('ui2.ui_e5459b5f') ?></p>
    </div>
  </div>

  <div class="astats">
    <div class="astat">
      <span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.9"/><path d="M12 7.5V12l3 1.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= count($pending) ?></b><span><?= \App\Core\__('ui2.ui_4fc13953') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= $approved ?></b><span><?= \App\Core\__('ui2.ui_1cbcc03c') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--paper-2);color:var(--dim)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></span>
      <b><?= $rejected ?></b><span><?= \App\Core\__('ui2.ui_a6ed5893') ?></span>
    </div>
  </div>

  <div class="acard">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_e937c23c') ?><span class="cnt"><?= count($pending) ?><?= \App\Core\__('ui2b.0060') ?></span></h3></div>
    <?php if (empty($pending)): ?>
    <div class="acard__b"><div class="aempty"><h3><?= \App\Core\__('ui2.ui_49d813cc') ?></h3><p><?= \App\Core\__('ui2.ui_76258b8a') ?></p></div></div>
    <?php else: ?>
    <div class="atbl atbl--card">
      <div class="atbl__h a-tsubs"><span><?= \App\Core\__('ui2.ui_48cccec0') ?></span><span><?= \App\Core\__('ui2.ui_4450f930') ?></span><span><?= \App\Core\__('ui2.ui_0b9c2817') ?></span><span><?= \App\Core\__('ui2.ui_c79d696c') ?></span><span><?= \App\Core\__('ui2.ui_d994e0b9') ?></span></div>
      <?php foreach ($pending as $s): ?>
      <div class="atr a-tsubs">
        <span>
          <a href="<?= url('/admin/users') ?>" style="font-weight:600"><?= e($s['username']) ?></a>
          <span class="d" style="display:block;font-size:.78rem;color:var(--faint)"><?= e($s['task_name']) ?> · ID <?= (int)$s['user_id'] ?></span>
        </span>
        <span class="num"><?= e(time_ago($s['created_at'])) ?></span>
        <span class="keycell"><?php if (!empty($s['consent'])): ?><span class="abadge abadge--on" style="margin-right:6px"><?= \App\Core\__('ui2.ui_a69b3a5f') ?></span><?php endif; ?><?php if (($s['verify_state'] ?? '') === 'valid'): ?><span class="abadge abadge--on" style="margin-right:6px"><?= \App\Core\__('ui2.ui_f021f768') ?></span><?php elseif (($s['verify_state'] ?? '') === 'error'): ?><span class="abadge abadge--gray" style="margin-right:6px"><?= \App\Core\__('ui2.ui_7d528c5b') ?></span><?php endif; ?><?= e($s['payload']) ?>
          <button class="abtn abtn--ghost abtn--sm" type="button" style="margin-left:6px" data-copy="<?= e($s['payload']) ?>"><?= \App\Core\__('ui2.ui_c89e561b') ?></button>
        </span>
        <span class="num"><?= e($rewardText($s)) ?></span>
        <span class="acts">
          <form method="post" action="<?= url('/admin/task-submissions/' . (int)$s['id'] . '/action') ?>" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:0">
            <?= csrf_field() ?>
            <input class="ainput" type="text" name="note" maxlength="255" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_b1c071a6')) ?>" />
            <button class="abtn abtn--primary abtn--sm" type="submit" name="action" value="approve"><?= \App\Core\__('ui2.ui_5bccd391') ?></button>
            <button class="abtn abtn--ghost abtn--sm" type="submit" name="action" value="reject" style="color:var(--hot,#ef4444)"><?= \App\Core\__('ui2.ui_dddd496d') ?></button>
          </form>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="acard" style="margin-top:18px">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_d0dbda7a') ?><span class="cnt"><?= count($processed) ?><?= \App\Core\__('ui2b.0060') ?></span></h3></div>
    <?php if (empty($processed)): ?>
    <div class="acard__b"><div class="aempty"><h3><?= \App\Core\__('ui2.ui_dfe73849') ?></h3></div></div>
    <?php else: ?>
    <div class="atbl atbl--card">
      <div class="atbl__h a-tsubs2"><span><?= \App\Core\__('ui2.ui_48cccec0') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span><?= \App\Core\__('ui2.ui_c79d696c') ?></span><span><?= \App\Core\__('ui2.ui_252c1fb8') ?></span><span><?= \App\Core\__('ui2.ui_0fc8475b') ?></span><span><?= \App\Core\__('ui2.ui_3cef778b') ?></span></div>
      <?php foreach ($processed as $s): ?>
      <div class="atr a-tsubs2">
        <span>
          <span style="font-weight:600"><?= e($s['username']) ?></span>
          <span class="d" style="display:block;font-size:.78rem;color:var(--faint)"><?= e($s['task_name']) ?> · <?= (int)$s['user_id'] ?></span>
        </span>
        <span>
          <?php if ($s['status'] === 'approved'): ?><span class="abadge abadge--on"><?= \App\Core\__('ui2.ui_1cbcc03c') ?></span>
          <?php else: ?><span class="abadge abadge--gray"><?= \App\Core\__('ui2.ui_a6ed5893') ?></span><?php endif; ?>
        </span>
        <span class="num"><?= e($rewardText($s)) ?></span>
        <span class="d"><?= e($s['admin_note'] ?: '—') ?></span>
        <span class="d"><?= e($s['reviewer'] ?: '—') ?></span>
        <span class="num"><?= e($s['reviewed_at'] ? time_ago($s['reviewed_at']) : '—') ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
