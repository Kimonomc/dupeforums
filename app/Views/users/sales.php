<?php /** 我卖出的 —— heiziyuan sales.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, price, resource_url, __};

$user = $user ?? null;
$sales = $sales ?? [];

// 账户中心导航身份
$currentUser = Auth::user();
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

// 页面专属样式（heiziyuan sales.html <style>）

?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_4991e142') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_4991e142') ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= count($sales) ?><?= \App\Core\__('ui2b.0080') ?></span></h1><p class="lead"><?= \App\Core\__('ui2.ui_0839894c') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_634e82b5') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <aside class="acctnav">
        <div class="acctnav__u">
          <span class="av av--lg" style="padding:0;overflow:hidden;background:none"><img src="<?= e($acctAvatar) ?>" alt="<?= e($acctName) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <span><b><?= e($acctName) ?></b><em><?= e($acctMeta) ?></em></span>
        </div>
        <a href="<?= url('/profile/' . $acctId) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_05167277') ?></a>
        <a href="<?= url('/notifications') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0185') ?><?php if (\App\Core\notif_unread() > 0): ?><span class="n"><?= \App\Core\notif_unread() ?></span><?php endif; ?></a>
        <a href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_b59a4d48') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c37654b2') ?></a>
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a><a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a>
        <a href="<?= url('/users/' . $acctId . '/sales') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_01849b8e') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <?php if (empty($sales)): ?>
        <div class="empty reveal">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
          <h3><?= \App\Core\__('profile.no_sales') ?></h3>
          <p><?= \App\Core\__('ui2.ui_7fe18081') ?></p>
          <p style="margin-top:16px"><a class="btn btn--primary" href="<?= url('/resources/create') ?>"><?= \App\Core\__('ui2.ui_bbb5f607') ?></a></p>
        </div>
        <?php else: ?>
        <div class="dtable reveal">
          <div class="drow drow--h srow">
            <span class="c-no"><?= \App\Core\__('ui2.ui_e0caeda2') ?></span><span><?= \App\Core\__('ui2.ui_fc89b373') ?></span><span class="c-buyer"><?= \App\Core\__('ui2.ui_cc969ea6') ?></span><span><?= \App\Core\__('ui2.ui_14941786') ?></span><span class="c-fee"><?= \App\Core\__('ui2.ui_906f0d21') ?></span><span><?= \App\Core\__('ui2.ui_c1b8049e') ?></span><span class="c-time"><?= \App\Core\__('ui2.ui_4501711c') ?></span>
          </div>
          <?php foreach ($sales as $s): $initial = mb_strtoupper(mb_substr((string)$s['title'], 0, 2, 'UTF-8')); ?>
          <div class="drow srow">
            <span class="num c-no">#<?= (int)$s['id'] ?></span>
            <span class="sres"><span class="sthumb"><?php if (!empty($s['cover_image'])): ?><img src="<?= e(url('/' . ltrim($s['cover_image'], '/'))) ?>" alt="<?= e($s['title']) ?><?= \App\Core\__('ui2b.0048') ?>" loading="lazy" /><?php else: ?><b><?= e($initial) ?></b><?php endif; ?></span><span class="sres__t"><b><a href="<?= resource_url($s['resource_id'], $s['slug'] ?? '') ?>"><?= e($s['title']) ?></a></b><?php if (!empty($s['version'])): ?><em>v<?= e($s['version']) ?></em><?php endif; ?></span></span>
            <span class="d c-buyer"><a href="<?= url('/member/' . (int)$s['buyer_id']) ?>"><?= e($s['buyer_name']) ?></a></span>
            <span class="num money"><?= price((float)$s['price_paid'], $s['currency'] ?? 'gold') ?></span>
            <span class="num money c-fee"><?= isset($s['platform_fee']) ? price((float)$s['platform_fee'], $s['currency'] ?? 'gold') : '—' ?></span>
            <span class="num money income"><?= isset($s['seller_amount']) ? price((float)$s['seller_amount'], $s['currency'] ?? 'gold') : '—' ?></span>
            <span class="num c-time"><?= e(date('Y-m-d H:i', strtotime($s['created_at']))) ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="pnl reveal" style="margin-top:16px">
          <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><h3><?= \App\Core\__('ui2.ui_148e37db') ?></h3></div>
          <div class="payout">
            <div class="li"><i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></i><span><?= \App\Core\__('ui2.ui_fc181cd8') ?></span></div>
            <div class="li"><i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></i><span><?= \App\Core\__('ui2.ui_75d976b1') ?><b><?= \App\Core\__('ui2.ui_436e9f61') ?></b><?= \App\Core\__('ui2.ui_504dff87') ?></span></div>
            <div class="li"><i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></i><span><?= \App\Core\__('ui2.ui_0e127a28') ?> <b><?= \App\Core\__('ui2.ui_4cf87ff2') ?></b><?= \App\Core\__('ui2.ui_7a216b00') ?></span></div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
