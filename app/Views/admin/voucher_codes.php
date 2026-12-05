<?php /** 资源兑换券兑换码管理（后台） */
use function App\Core\{e, url, csrf_field, time_ago};
use App\Core\View;

$codes = $codes ?? [];
$stat  = $stat ?? [];
$total = (int)($stat['total'] ?? 0);
$unused = (int)($stat['unused'] ?? 0);
$used = (int)($stat['used'] ?? 0);
$disabled = (int)($stat['disabled'] ?? 0);



View::pushScript(<<<'HTML'
<script>
document.addEventListener('click', function (ev) {
  var b = ev.target.closest('[data-copy]');
  if (!b) return;
  var text = b.getAttribute('data-copy') || '';
  function done(){
    var old = b.textContent;
    b.textContent = '已复制';
    setTimeout(function () { b.textContent = old; }, 1200);
  }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(done);
  } else {
    var t = document.createElement('textarea'); t.value = text;
    t.style.cssText='position:fixed;opacity:0'; document.body.appendChild(t); t.select();
    try { document.execCommand('copy'); done(); } catch (e) {}
    document.body.removeChild(t);
  }
});
</script>
HTML);
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_3b0316b2') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_ff3409da') ?></h1><p><?= \App\Core\__('ui2b.0118') ?><?= $total ?><?= \App\Core\__('ui2b.0016') ?><?= $unused ?><?= \App\Core\__('ui2b.0099') ?><?= $used ?><?= \App\Core\__('ui2b.0100') ?><?= $disabled ?><?= \App\Core\__('ui2b.0102') ?></p></div>
  </div>

  <div class="astats">
    <div class="astat">
      <span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-1.5a2.5 2.5 0 0 0 0-5V8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span>
      <b><?= $total ?></b><span><?= \App\Core\__('ui2.ui_92cac0dd') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= $unused ?></b><span><?= \App\Core\__('ui2.ui_a22e688d') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--paper-2);color:var(--dim)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v14H4z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m8.5 12.2 2.4 2.4 4.6-4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= $used ?></b><span><?= \App\Core\__('ui2.ui_e2c7b747') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.9"/><path d="M8 12h8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= $disabled ?></b><span><?= \App\Core\__('ui2.ui_c2ddfb40') ?></span>
    </div>
  </div>

  <div class="acols">
    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_e72fcd34') ?></h3></div>
      <div class="acard__b">
        <form method="post" action="<?= url('/admin/voucher-codes') ?>">
          <?= csrf_field() ?>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_f4596255') ?></label><input class="ainput" type="number" name="count" value="10" min="1" max="200" required /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_5c8cae51') ?></label><input class="ainput" type="number" name="days" value="90" min="1" max="3650" required /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_f155bba7') ?></label><input class="ainput" type="number" name="voucher_count" value="1" min="1" max="50" required /></div>
          <button class="abtn abtn--primary" type="submit"><?= \App\Core\__('ui2.ui_d8b451ce') ?></button>
          <div class="atip" style="margin:16px 0 0">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.9"/><path d="M12 8v4.6M12 15.6v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>
            <span><?= \App\Core\__('ui2.ui_a4f4ca09') ?></span>
          </div>
        </form>
      </div>
    </div>

    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_4641bf70') ?><span class="cnt"><?= count($codes) ?><?= \App\Core\__('ui2b.0060') ?></span></h3></div>
      <?php if (empty($codes)): ?>
      <div class="acard__b">
        <div class="aempty">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-1.5a2.5 2.5 0 0 0 0-5V8Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
          <h3><?= \App\Core\__('ui2.ui_1af4aab5') ?></h3><p><?= \App\Core\__('ui2.ui_e0d01eec') ?></p>
        </div>
      </div>
      <?php else: ?>
      <div class="atbl atbl--card">
        <div class="atbl__h a-vcodes"><span><?= \App\Core\__('ui2.ui_09b7158d') ?></span><span><?= \App\Core\__('ui2.ui_abb27c75') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span><?= \App\Core\__('ui2.ui_01205f53') ?></span><span><?= \App\Core\__('ui2.ui_f3f71aa6') ?></span><span><?= \App\Core\__('ui2.ui_409707ab') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>
        <?php foreach ($codes as $cd):
            $st = $cd['status'];
            $expired = strtotime((string)$cd['expires_at']) <= time();
        ?>
        <div class="atr a-vcodes">
          <span class="vcode"><span class="num"><?= e($cd['code']) ?></span><button class="abtn abtn--ghost abtn--sm" type="button" data-copy="<?= e($cd['code']) ?>"><?= \App\Core\__('ui2.ui_c89e561b') ?></button></span>
          <span class="num"><?= (int)($cd['voucher_count'] ?? 1) ?><?= \App\Core\__('ui2b.0053') ?></span>
          <span>
            <?php if ($st === 'used'): ?><span class="abadge abadge--gray"><?= \App\Core\__('ui2.ui_e2c7b747') ?></span>
            <?php elseif ($st === 'disabled'): ?><span class="abadge abadge--gray"><?= \App\Core\__('ui2.ui_c2ddfb40') ?></span>
            <?php elseif ($expired): ?><span class="abadge abadge--gray"><?= \App\Core\__('ui2.ui_963c405c') ?></span>
            <?php else: ?><span class="abadge abadge--on"><?= \App\Core\__('ui2.ui_a22e688d') ?></span><?php endif; ?>
          </span>
          <span class="num"><?= e(substr((string)$cd['expires_at'], 0, 10)) ?></span>
          <span class="d"><?= e($cd['used_by_name'] ?: '—') ?></span>
          <span class="num"><?= e(time_ago($cd['created_at'])) ?></span>
          <span style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            <a class="abtn abtn--outline abtn--sm" target="_blank" rel="noopener"
               href="<?= url('/admin/voucher-codes/card') ?>?code=<?= rawurlencode($cd['code']) ?>&count=<?= (int)($cd['voucher_count'] ?? 1) ?>&expires=<?= e(substr((string)$cd['expires_at'], 0, 10)) ?>"><?= \App\Core\__('ui2.ui_89e6a5a6') ?></a>
            <?php if ($st !== 'used'): ?>
            <form method="post" action="<?= url('/admin/voucher-codes/' . (int)$cd['id'] . '/toggle') ?>" style="display:inline">
              <?= csrf_field() ?>
              <button class="abtn abtn--ghost abtn--sm" type="submit"><?= $st === 'disabled' ? \App\Core\__('ui2c.0082') : \App\Core\__('ui2c.0047') ?></button>
            </form>
            <form method="post" action="<?= url('/admin/voucher-codes/' . (int)$cd['id'] . '/delete') ?>" style="display:inline" onsubmit="return confirm('确认删除该兑换码？')">
              <?= csrf_field() ?>
              <button class="abtn abtn--ghost abtn--sm" type="submit" style="color:var(--hot,#ef4444)"><?= \App\Core\__('ui2.ui_9686ce83') ?></button>
            </form>
            <?php else: ?>—
            <?php endif; ?>
          </span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
