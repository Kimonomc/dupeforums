<?php /** 第三方任务独立页 */
use function App\Core\{e, url, __};
$thirdParty = $thirdParty ?? [];
$ironBalance = $ironBalance ?? 0;
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/tasks') ?>"><?= \App\Core\__('profile.task_center') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= \App\Core\__('ui2.ui_ccbbc668') ?></span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('ui2.ui_ccbbc668') ?></h1>
        <p class="lead"><?= \App\Core\__('ui2.ui_50b383e3') ?></p>
      </div>
      <div class="act"><a class="btn btn--primary" href="<?= url('/tasks') ?>"><?= \App\Core\__('ui2.ui_06d546bf') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="panel reveal" style="display:flex;align-items:center;gap:14px;margin-bottom:20px">
      <img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" style="width:24px;height:24px" />
      <div><div class="mono" style="color:var(--faint)"><?= \App\Core\__('task.my_iron_balance') ?></div>
        <div style="font-family:var(--font-display);font-size:1.35rem;font-weight:800"><?= (int)$ironBalance ?><?= \App\Core\__('ui2b.0093') ?></div>
      </div>
    </div>

    <?php if (empty($thirdParty)): ?>
    <div class="empty reveal">
      <h3><?= \App\Core\__('ui2.ui_71712a44') ?></h3>
      <p><?= \App\Core\__('ui2.ui_a96675b5') ?></p>
    </div>
    <?php else: ?>
      <?php require __DIR__ . '/_third_party_cards.php'; ?>
    <?php endif; ?>
  </div>
</section>

<script>
document.addEventListener('click', function (ev) {
  var card = ev.target.closest('[data-task-go]');
  if (!card) return;
  if (ev.target.closest('a, button, input, label, form')) return;
  window.location.href = card.getAttribute('data-task-go');
});
</script>
