<?php /** 我的钱包 —— 只展示金锭/铁锭两张卡片，点击进入详情 */
use App\Core\Auth;
use function App\Core\{e, url, csrf_field, money, iron};

$wallet = $wallet ?? null;
$ironBalance = $ironBalance ?? 0;
$goldBalance = (float)($wallet['balance'] ?? 0);
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_c37654b2') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_d88248eb') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_4dbe8fb3') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <?php require __DIR__ . '/../partials/acct_nav.php'; ?>
      <div>
        <div class="bal2 reveal">
          <div class="bal gold bal--quick">
            <div class="bal-top"><div class="lb"><?= \App\Core\__('ui2.ui_e6829ec4') ?></div><a class="bal-more" href="<?= url('/wallet/gold') ?>"><?= \App\Core\__('ui2.ui_5447f855') ?></a></div>
            <div class="v"><?= money($goldBalance) ?></div>
            <p class="note"><?= \App\Core\__('ui2.ui_c2d791e6') ?></p>
            <form class="bal-quick" method="post" action="<?= url('/wallet/deposit') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="back" value="/wallet">
              <input class="ainput" type="text" name="code" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_1167c1e9')) ?>" autocomplete="off" required>
              <button class="btn btn--primary btn--sm" type="submit"><?= \App\Core\__('ui2.ui_76338a30') ?></button>
            </form>
            <p class="bal-help"><a href="<?= url('/wallet/recharge') ?>"><?= \App\Core\__('ui2.ui_2570edb4') ?></a><?= \App\Core\__('ui2.ui_22cc7fc3') ?></p>
          </div>
          <a class="bal bal--link iron" href="<?= url('/wallet/iron') ?>">
            <div class="lb"><?= \App\Core\__('ui2.ui_58f82218') ?></div>
            <div class="v"><?= iron($ironBalance) ?></div>
            <p class="note"><?= \App\Core\__('ui2.ui_16db0f3b') ?></p>
            <span class="go"><?= \App\Core\__('ui2.ui_134252d3') ?> <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="13" height="13"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
