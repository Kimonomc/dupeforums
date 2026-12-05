<?php /** 等级与权限说明 —— heiziyuan ranks.html 结构 + PHP 数据绑定 */
use App\Core\View;
use function App\Core\{e, url, __};


?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_d5f9a8db') ?></span></nav>
  <div class="pagehead">
    <div><h1><?= \App\Core\__('ui2.ui_d5f9a8db') ?><span class="cnt">Lv.1 – Lv.10</span></h1><p class="lead"><?= \App\Core\__('ui2.ui_76707098') ?></p></div>
    <div class="act"><a class="btn btn--outline" href="<?= url('/badges') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_7a1aa2ba') ?></a></div>
  </div>
</div>
  <div class="wrap">

    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_5b97f98f') ?></h3></div>
      <p style="margin:0 0 14px;color:var(--dim);font-size:.87rem"><?= \App\Core\__('ui2.ui_4b6c3a3f') ?></p>
      <div class="dtable">
        <div class="drow drow--h t-roles"><span><?= \App\Core\__('ui2.ui_69cb2a19') ?></span><span><?= \App\Core\__('ui2.ui_eafc4797') ?></span><span><?= \App\Core\__('ui2.ui_92f0ef4c') ?></span></div>
        <div class="drow t-roles">
          <span><span class="rbadge" style="--c:#E53935"><?= \App\Core\__('ui2.ui_525d3939') ?></span></span>
          <span class="t"><?= \App\Core\__('ui2.ui_525d3939') ?></span>
          <span class="d"><?= \App\Core\__('ui2.ui_8778c7ba') ?></span>
        </div>
        <div class="drow t-roles">
          <span><span class="rbadge" style="--c:#1565C0"><?= \App\Core\__('ui2.ui_396b63fb') ?></span></span>
          <span class="t"><?= \App\Core\__('ui2.ui_396b63fb') ?></span>
          <span class="d"><?= \App\Core\__('ui2.ui_de40cb28') ?></span>
        </div>
      </div>
    </div>

    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_88e667ec') ?></h3></div>
      <p style="margin:0 0 14px;color:var(--dim);font-size:.87rem"><?= \App\Core\__('ui2.ui_7b63e050') ?></p>
      <div class="dtable">
        <div class="drow drow--h t-tiers"><span><?= \App\Core\__('ui2.ui_69cb2a19') ?></span><span><?= \App\Core\__('ui2.ui_e2d2fa33') ?></span><span><?= \App\Core\__('ui2.ui_cc5a4d30') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_1e831eab') ?></span></div>
        <div class="drow t-tiers">
          <span><span class="rbadge" style="--c:#9e9e9e"><?= \App\Core\__('ui2.ui_c68a62d9') ?></span></span>
          <span class="t"><?= \App\Core\__('ui2.ui_c68a62d9') ?></span>
          <span class="num">Lv.1 - Lv.2</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_aa5ebbef') ?></span>
        </div>
        <div class="drow t-tiers">
          <span><span class="rbadge" style="--c:#2196f3"><?= \App\Core\__('ui2.ui_617fa76e') ?></span></span>
          <span class="t"><?= \App\Core\__('ui2.ui_617fa76e') ?></span>
          <span class="num">Lv.3 - Lv.4</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_10bde7cd') ?></span>
        </div>
        <div class="drow t-tiers">
          <span><span class="rbadge" style="--c:#ff9800"><?= \App\Core\__('ui2.ui_e5f3ddcd') ?></span></span>
          <span class="t"><?= \App\Core\__('ui2.ui_e5f3ddcd') ?></span>
          <span class="num">Lv.5 - Lv.6</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_d5f23421') ?></span>
        </div>
        <div class="drow t-tiers">
          <span><span class="rbadge" style="--c:#9c27b0"><?= \App\Core\__('ui2.ui_94f94c92') ?></span></span>
          <span class="t"><?= \App\Core\__('ui2.ui_94f94c92') ?></span>
          <span class="num">Lv.7 - Lv.8</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_ecf04fc9') ?></span>
        </div>
        <div class="drow t-tiers">
          <span><span class="rbadge" style="--c:#ffd700"><?= \App\Core\__('ui2.ui_41eab48d') ?></span></span>
          <span class="t"><?= \App\Core\__('ui2.ui_41eab48d') ?></span>
          <span class="num">Lv.9+</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_52c3a64a') ?></span>
        </div>
      </div>
    </div>

    <div class="pnl reveal" id="levels">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_e74dc8dd') ?></h3><span class="sp"><?= \App\Core\__('ui2.ui_0f56a135') ?></span></div>
      <p style="margin:0 0 14px;color:var(--dim);font-size:.87rem"><?= \App\Core\__('ui2.ui_8208bdd6') ?></p>
      <div class="dtable">
        <div class="drow drow--h t-levels"><span><?= \App\Core\__('ui2.ui_48a3cd02') ?></span><span><?= \App\Core\__('ui2.ui_02e39891') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_1291164c') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_02468f28') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_a2edb823') ?></span><span><?= \App\Core\__('ui2.ui_4886cd50') ?></span></div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#9e9e9e">Lv.1</span></span>
          <span class="num">0</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#9e9e9e"></span>#9e9e9e</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#4caf50">Lv.2</span></span>
          <span class="num">100</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#4caf50"></span>#4caf50</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#2196f3">Lv.3</span></span>
          <span class="num">300</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#2196f3"></span>#2196f3</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#ff9800">Lv.4</span></span>
          <span class="num">700</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#ff9800"></span>#ff9800</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#9c27b0">Lv.5</span></span>
          <span class="num">1,500</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#9c27b0"></span>#9c27b0</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#f44336">Lv.6</span></span>
          <span class="num">3,000</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#f44336"></span>#f44336</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#00bcd4">Lv.7</span></span>
          <span class="num">6,000</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#00bcd4"></span>#00bcd4</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#795548">Lv.8</span></span>
          <span class="num">12,000</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#795548"></span>#795548</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#607d8b">Lv.9</span></span>
          <span class="num">25,000</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#607d8b"></span>#607d8b</span>
        </div>
        <div class="drow t-levels">
          <span><span class="rbadge" style="--c:#ffd700">Lv.10</span></span>
          <span class="num">50,000</span>
          <span class="num hide-s">0</span><span class="num hide-s">0</span><span class="num hide-s">0</span>
          <span class="num"><span class="lvdot" style="background:#ffd700"></span>#ffd700</span>
        </div>
      </div>
    </div>

    <div class="pnl reveal" id="experience">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_a89438b6') ?></h3></div>
      <p style="margin:0 0 14px;color:var(--dim);font-size:.87rem"><?= \App\Core\__('ui2.ui_00f7f3b7') ?></p>
      <div class="dtable">
        <div class="drow drow--h t-xp"><span><?= \App\Core\__('ui2.ui_008c8f47') ?></span><span><?= \App\Core\__('ui2.ui_917409fb') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_92f0ef4c') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_9672e312') ?></span></div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_bbb5f607') ?></span>
          <span class="xpnum">+50</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_9b11bad7') ?></span>
          <span class="num hide-s"><a style="color:var(--brand)" href="<?= url('/resources/create') ?>"><?= \App\Core\__('ui2.ui_e986fa49') ?></a></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_ecc7748d') ?></span>
          <span class="xpnum">+10</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_105bcc7b') ?></span>
          <span class="num hide-s"><?= \App\Core\__('ui2.ui_79806f8d') ?></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_08b61050') ?></span>
          <span class="xpnum">+10</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_c2af68e4') ?></span>
          <span class="num hide-s"><?= \App\Core\__('ui2.ui_79806f8d') ?></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_f5b354f0') ?></span>
          <span class="xpnum">+5</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_8b4f3db8') ?></span>
          <span class="num hide-s"><a style="color:var(--brand)" href="<?= url('/checkin') ?>"><?= \App\Core\__('ui2.ui_2d9843a4') ?></a></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_6ffdb1d1') ?></span>
          <span class="xpnum">+5</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_b3664e8b') ?></span>
          <span class="num hide-s"><a style="color:var(--brand)" href="<?= url('/resources') ?>"><?= \App\Core\__('ui2.ui_e986fa49') ?></a></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_bc39b657') ?></span>
          <span class="xpnum">+5</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_04b0ffdf') ?></span>
          <span class="num hide-s"><?= \App\Core\__('ui2.ui_8112cbfc') ?></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_155cb26d') ?></span>
          <span class="xpnum">+5</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_cb5e918b') ?></span>
          <span class="num hide-s"><a style="color:var(--brand)" href="<?= url('/forums') ?>"><?= \App\Core\__('ui2.ui_507c307c') ?></a></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_7bffbb0c') ?></span>
          <span class="xpnum">+5</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_e806a04d') ?></span>
          <span class="num hide-s"><a style="color:var(--brand)" href="<?= url('/forums') ?>"><?= \App\Core\__('ui2.ui_507c307c') ?></a></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_503eca5c') ?></span>
          <span class="xpnum">+2</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_ea13632e') ?></span>
          <span class="num hide-s"><?= \App\Core\__('ui2.ui_79806f8d') ?></span>
        </div>
        <div class="drow t-xp">
          <span class="t"><?= \App\Core\__('ui2.ui_8d0a867b') ?></span>
          <span class="xpnum">+2</span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_ed30785b') ?></span>
          <span class="num hide-s"><?= \App\Core\__('ui2.ui_79806f8d') ?></span>
        </div>
      </div>
      <p style="margin:14px 0 0;font-size:.78rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_dc9a3bf7') ?></p>
    </div>

    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_7e6bd906') ?></h3></div>
      <p style="margin:0 0 14px;color:var(--dim);font-size:.87rem"><?= \App\Core\__('ui2.ui_6aa24efc') ?></p>
      <div class="dtable">
        <div class="drow drow--h t-perm"><span><?= \App\Core\__('ui2.ui_d6d8c85b') ?></span><span><?= \App\Core\__('ui2.ui_e238314a') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_92f0ef4c') ?></span></div>
        <div class="drow t-perm">
          <span><span class="rbadge" style="--c:#1E7A44"><?= \App\Core\__('ui2.ui_43764a3d') ?></span></span>
          <span class="d"><?= \App\Core\__('ui2.ui_6ab584e2') ?><br /><?= \App\Core\__('ui2.ui_28ca5a5a') ?></span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_977567d3') ?></span>
        </div>
        <div class="drow t-perm">
          <span><span class="rbadge" style="--c:#7A5AF8"><?= \App\Core\__('ui2.ui_235d2c29') ?></span></span>
          <span class="d"><?= \App\Core\__('ui2.ui_91d9244f') ?></span>
          <span class="d hide-s"><?= \App\Core\__('ui2.ui_41c969a5') ?></span>
        </div>
      </div>
    </div>

    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_1070f7ad') ?></h3></div>
      <div class="dtable">
        <div class="drow drow--h t-post"><span><?= \App\Core\__('ui2.ui_937f384f') ?></span><span><?= \App\Core\__('ui2.ui_92f0ef4c') ?></span></div>
        <div class="drow t-post">
          <span><span class="rbadge" style="--c:#1565C0"><?= \App\Core\__('ui2.ui_4eea43db') ?></span></span>
          <span class="d"><?= \App\Core\__('ui2.ui_eedc7647') ?></span>
        </div>
        <div class="drow t-post">
          <span><span class="rbadge" style="--c:#E53935"><?= \App\Core\__('ui2.ui_ed9e36fd') ?></span></span>
          <span class="d"><?= \App\Core\__('ui2.ui_d3974214') ?></span>
        </div>
        <div class="drow t-post">
          <span><span class="rbadge" style="--c:#D99400"><?= \App\Core\__('ui2.ui_524f2427') ?></span></span>
          <span class="d"><?= \App\Core\__('ui2.ui_04f18111') ?></span>
        </div>
      </div>
    </div>

    <div class="pnl reveal">
      <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_c424aa7f') ?></h3></div>
      <div class="feed">
        <div class="fitem">
          <span class="fitem__i" style="background:var(--iron-soft);color:var(--iron)"><img src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" width="16" height="16" /></span>
          <div class="fitem__b"><b><?= \App\Core\__('ui2.ui_9a0aa040') ?></b><p><?= \App\Core\__('ui2.ui_3ec1b2c8') ?></p></div>
        </div>
        <div class="fitem">
          <span class="fitem__i" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
          <div class="fitem__b"><b><?= \App\Core\__('ui2.ui_3d3176b0') ?></b><p><?= \App\Core\__('ui2.ui_e0b12705') ?></p></div>
        </div>
        <div class="fitem">
          <span class="fitem__i" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>
          <div class="fitem__b"><b><?= \App\Core\__('ui2.ui_d135f3fd') ?></b><p><?= \App\Core\__('ui2.ui_c7177935') ?><a style="color:var(--brand)" href="<?= url('/badges') ?>"><?= \App\Core\__('ui2.ui_7a1aa2ba') ?></a><?= \App\Core\__('ui2.ui_73ead624') ?></p></div>
        </div>
      </div>
      <p style="margin:14px 0 0;font-size:.78rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_78cd3a95') ?></p>
    </div>

  </div>
</section>