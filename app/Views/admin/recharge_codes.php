<?php /** 充值码管理 —— heiziyuan admin-recharge-codes.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, money, time_ago};
use App\Core\DB;
use App\Core\View;

$codes = $codes ?? [];



View::pushScript(<<<'HTML'
<script>
document.addEventListener('click', function (ev) {
  var b = ev.target.closest('[data-copy]');
  if (!b) return;
  var text = b.getAttribute('data-copy') || '';
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(function () {
      var old = b.textContent;
      b.textContent = '已复制';
      setTimeout(function () { b.textContent = old; }, 1200);
    });
  }
});
</script>
HTML);

// 充值码统计（只读展示数据）
$total = $unused = $used = 0;
$sumUsed = 0.0;
try {
    $row = DB::queryOne(
        "SELECT COUNT(*) AS total,
                SUM(used_by IS NULL) AS unused,
                SUM(used_by IS NOT NULL) AS used,
                COALESCE(SUM(CASE WHEN used_by IS NOT NULL THEN amount ELSE 0 END), 0) AS sum_used
         FROM recharge_codes"
    ) ?: [];
    $total = (int)($row['total'] ?? 0);
    $unused = (int)($row['unused'] ?? 0);
    $used = (int)($row['used'] ?? 0);
    $sumUsed = (float)($row['sum_used'] ?? 0);
} catch (\Throwable $ex) {
    // 忽略
}
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_7f08bf28') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_7f08bf28') ?></h1><p><?= \App\Core\__('ui2b.0118') ?><?= $total ?><?= \App\Core\__('ui2b.0015') ?><?= $used ?><?= \App\Core\__('ui2b.0011') ?><?= $unused ?><?= \App\Core\__('ui2b.0012') ?></p></div>
    <div class="act">
      <button class="abtn abtn--outline" type="button"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v10M8 10l4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_1c82b027') ?></button>
    </div>
  </div>

  <div class="astats">
    <div class="astat">
      <span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= $total ?></b><span><?= \App\Core\__('ui2.ui_c10737f2') ?></span>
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
      <span class="ico" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.9"/><path d="M12 7v10M9.5 9.5h5M9.5 14.5h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= money($sumUsed) ?></b><span><?= \App\Core\__('ui2.ui_7bac18f2') ?></span>
    </div>
  </div>

  <div class="acols vf-cols-left">
    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_468cba8c') ?></h3></div>
      <div class="acard__b">
        <form method="post" action="<?= url('/admin/recharge-codes') ?>">
          <?= csrf_field() ?>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_51803517') ?></label><input class="ainput" type="number" name="amount" step="0.01" min="0.01" required placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_6593e3c8')) ?>" /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_bb525a8d') ?></label><input class="ainput" type="number" name="count" value="1" min="1" max="50" /></div>
          <button class="abtn abtn--primary" type="submit"><?= \App\Core\__('ui2.ui_468cba8c') ?></button>
          <div class="atip warn" style="margin:16px 0 0">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>
            <span><?= \App\Core\__('ui2.ui_8ed1af6d') ?></span>
          </div>
        </form>
      </div>
    </div>

    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_990dd2a5') ?><span class="cnt"><?= count($codes) ?><?= \App\Core\__('ui2b.0060') ?></span></h3></div>
      <?php if (empty($codes)): ?>
      <div class="acard__b">
        <div class="aempty">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.8"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          <h3><?= \App\Core\__('ui2.ui_53f79d4d') ?></h3><p><?= \App\Core\__('ui2.ui_4e345385') ?></p>
        </div>
      </div>
      <?php else: ?>
      <div class="atbl atbl--card">
        <div class="atbl__h a-codes"><span><?= \App\Core\__('ui2.ui_7f08bf28') ?></span><span><?= \App\Core\__('ui2.ui_51803517') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span><?= \App\Core\__('ui2.ui_f3f71aa6') ?></span><span><?= \App\Core\__('ui2.ui_2d5e2861') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_409707ab') ?></span></div>
        <?php foreach ($codes as $c): ?>
        <div class="atr a-codes">
          <span class="vf-code"><span class="num"><?= e($c['code']) ?></span><button class="abtn abtn--ghost abtn--sm" type="button" data-copy="<?= e($c['code']) ?>"><?= \App\Core\__('ui2.ui_c89e561b') ?></button></span>
          <span class="num"><?= money($c['amount']) ?></span>
          <span><?= $c['used_by'] ? '<span class="abadge abadge--gray">已使用</span>' : '<span class="abadge abadge--on">未使用</span>' ?></span>
          <span class="d"><?= e($c['used_by_name'] ?: '—') ?></span>
          <span class="num"><?= $c['used_at'] ? e(time_ago($c['used_at'])) : '—' ?></span>
          <span class="num hide-s"><?= e(time_ago($c['created_at'])) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>