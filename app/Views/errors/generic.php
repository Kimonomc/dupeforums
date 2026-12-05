<?php /** 错误页（403 / 404 / 419 / 429 / 500）—— heiziyuan 风格：按错误码配色 + 大图标 + 操作引导 */
use function App\Core\{e, url, __};
$code = (int)($code ?? 404);
$message = (string)($message ?? '');

// 按错误码定义：标题 / 主题类 / 默认提示
$codes = [
    403 => ['t' => \App\Core\__('ui2c.0170'),   'cls' => 'err--hot',   'm' => \App\Core\__('ui2c.0042')],
    404 => ['t' => \App\Core\__('ui2c.0250'),     'cls' => 'err--brand', 'm' => \App\Core\__('ui2c.0128')],
    419 => ['t' => \App\Core\__('ui2c.0038'),     'cls' => 'err--brand', 'm' => \App\Core\__('ui2c.0039')],
    429 => ['t' => \App\Core\__('ui2c.0142'),   'cls' => 'err--gold',  'm' => \App\Core\__('ui2c.0220')],
    500 => ['t' => \App\Core\__('ui2c.0153'), 'cls' => 'err--hot',   'm' => \App\Core\__('ui2c.0154')],
];
$c = $codes[$code] ?? ['t' => \App\Core\__('ui2c.0062'), 'cls' => 'err--brand', 'm' => \App\Core\__('ui2c.0203')];
$titleText = $c['t'];
$msg = ($message !== '') ? $message : $c['m'];

// 每个错误码对应的内联 SVG 图标（stroke=2.4，与站点线性图标一致）
$icons = [
    403 => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 10V8a6 6 0 0 1 12 0v2" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><rect x="4.5" y="10" width="15" height="10.5" rx="2.2" stroke="currentColor" stroke-width="2.2"/><circle cx="12" cy="15.2" r="1.6" fill="currentColor"/></svg>',
    404 => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.4" stroke="currentColor" stroke-width="2.2"/><path d="m15.4 8.6-2.1 4.8-4.8 2.1 2.1-4.8 4.8-2.1Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>',
    419 => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.4" stroke="currentColor" stroke-width="2.2"/><path d="M12 7.2V12l3.2 2" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    429 => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 13.5a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><path d="M12 13.5l4.2-3.3" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="13.5" r="1.7" fill="currentColor"/></svg>',
    500 => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14.8 6.2a4 4 0 0 0-6 4.9L4.6 15.3a1.9 1.9 0 0 0 2.7 2.7L11.5 13.8a4 4 0 0 0 4.9-6l-2.5 2.4-2.1-.5-.5-2.1 2.5-2.4Z" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round"/></svg>',
];
$icon = $icons[$code] ?? $icons[500];
?>

<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= $code ?></span>
    </nav>

    <div class="errbox reveal <?= $c['cls'] ?>">
      <span class="errghost" aria-hidden="true"><?= $code ?></span>

      <div class="erricon"><?= $icon ?></div>
      <div class="errcode">HTTP <?= $code ?></div>

      <h1><?= e($titleText) ?></h1>
      <p class="errmsg"><?= e($msg) ?></p>

      <form class="bigsearch" action="<?= url('/search') ?>" method="get" role="search">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <input type="search" name="q" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_5fa1331c')) ?>" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_0b37be92')) ?>" />
      </form>

      <div class="erract">
        <?php if ($code === 419): ?>
          <button type="button" class="btn btn--primary btn--lg" onclick="location.reload()">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="17" height="17"><path d="M20 8A7.6 7.6 0 0 0 6 8v3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M20 5v6h-6M4 16a7.6 7.6 0 0 0 14 0v-3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 19v-6h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_36809884') ?>
          </button>
        <?php endif; ?>

        <a class="btn <?= $code === 419 ? 'btn--outline' : 'btn--primary' ?> btn--lg" href="<?= url('/') ?>">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="17" height="17"><path d="M3 11 12 3l9 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.5 9.5V20h13V9.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_29824909') ?>
        </a>
        <a class="btn btn--outline btn--lg" href="<?= url('/search') ?>">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="17" height="17"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_49a42b06') ?>
        </a>
      </div>

      <div class="errlinks">
        <a href="<?= url('/resources') ?>"><?= \App\Core\__('ui2.ui_e986fa49') ?></a>
        <a href="<?= url('/categories') ?>"><?= \App\Core\__('ui2.ui_5180bc86') ?></a>
        <a href="<?= url('/forums') ?>"><?= \App\Core\__('ui2.ui_507c307c') ?></a>
        <a href="<?= url('/members') ?>"><?= \App\Core\__('ui2.ui_9767987d') ?></a>
        <a href="<?= url('/badges') ?>"><?= \App\Core\__('ui2.ui_7a1aa2ba') ?></a>
      </div>
    </div>
  </div>
</section>