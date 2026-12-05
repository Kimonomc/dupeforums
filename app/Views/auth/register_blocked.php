<?php /** 注册地区限制页：非中国大陆 / 地区无法识别 */ ?>
<?php use function App\Core\{e, url, __}; ?>
<section class="page">
  <div class="wrap">
    <div class="authwrap reveal">
      <div class="authform" style="max-width:560px;margin:0 auto;text-align:center">
        <div style="width:64px;height:64px;margin:8px auto 18px;border-radius:50%;display:grid;place-items:center;background:#fff4e5;color:#c46a00;font-size:30px;line-height:1">!</div>
        <h1><?= \App\Core\__('ui2.ui_e1a925c3') ?></h1>
        <p class="sub"><?= \App\Core\__('ui2.ui_0423647f') ?></p>
        <div style="margin:18px 0 0;padding:14px 16px;border:1px solid rgba(0,0,0,.08);border-radius:12px;background:rgba(255,255,255,.55);text-align:left;line-height:1.75;font-size:14px">
          <?php if (!empty($known) && $country !== ''): ?>
            <p style="margin:0"><?= \App\Core\__('ui2.ui_35111149') ?> <strong><?= e($country) ?></strong><?= \App\Core\__('ui2.ui_3c99eb75') ?></p>
          <?php else: ?>
            <p style="margin:0"><?= \App\Core\__('ui2.ui_4ae9fabb') ?></p>
          <?php endif; ?>
          <p style="margin:8px 0 0;color:#777"><?= \App\Core\__('ui2.ui_5e92050b') ?></p>
        </div>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:22px">
          <a class="btn btn--primary" href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_29824909') ?></a>
          <a class="btn btn--outline" href="<?= url('/login') ?>"><?= \App\Core\__('ui2.ui_7d8fa57f') ?></a>
        </div>
      </div>
    </div>
  </div>
</section>
