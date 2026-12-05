<?php /** 购买订单详情 —— heiziyuan order.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, price, resource_url, __};

$currentUser = Auth::user();
$order = $order ?? null;
$purchase = $purchase ?? null;
$justPurchased = !empty($justPurchased);

// 账户中心导航身份
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

// 页面专属样式（heiziyuan order.html <style>）


if (!$order) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('order.not_found')) . '</h3><p><a class="btn btn--outline" href="' . e(url('/orders')) . '">' . e(__('order.back_orders')) . '</a></p></div></div></section>';
    return;
}

$isUnavailable = $order['status'] === 'unavailable';
$isPaid = in_array($order['status'], ['paid'], true);
// 下载有效期：为空表示永久有效
$accessExpiresAt = $purchase['expires_at'] ?? null;
$accessActive = $purchase && (empty($accessExpiresAt) || strtotime((string)$accessExpiresAt) > time());
$downloadable = !$isUnavailable && !empty($order['file_path']);

// 状态标签
$statusTag = match ($order['status']) {
    'paid'        => ['tag--mint', __('order.paid')],
    'pending'     => ['tag--plat', __('order.pending')],
    'refunded'    => ['tag--plat', __('order.refunded')],
    'cancelled'   => ['tag--soft', __('order.cancelled')],
    'unavailable' => ['tag--hot',  __('order.unavailable')],
    default       => ['tag--soft', $order['status']],
};
$initial = mb_strtoupper(mb_substr((string)$order['title'], 0, 2, 'UTF-8'));
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/orders') ?>"><?= \App\Core\__('ui2.ui_c3cad19c') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2b.0178') ?><?= (int)$order['id'] ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2b.0178') ?><?= (int)$order['id'] ?><span class="cnt"><?= e(date('Y-m-d H:i', strtotime($order['created_at']))) ?></span></h1><p class="lead"><?= \App\Core\__('ui2.ui_2478f001') ?></p></div>
      <div class="act">
        <?php if ($downloadable): ?><?php endif; ?>
        <a class="btn btn--outline" href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('order.back_orders') ?></a>
      </div>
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
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a><a href="<?= url('/orders') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a>
        <a href="<?= url('/users/' . $acctId . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_01849b8e') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div class="od">
        <div>
          <div class="pnl reveal">
            <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_ef57d18a') ?></h3></div>
            <div class="ohead">
              <span class="othumb"><?php if (!empty($order['cover_image'])): ?><img src="<?= e(url('/' . ltrim($order['cover_image'], '/'))) ?>" alt="<?= e($order['title']) ?>" /><?php else: ?><b><?= e($initial) ?></b><?php endif; ?></span>
              <div class="ohead__t">
                <b><?= e($order['title']) ?></b>
                <em><?= \App\Core\__('ui2b.0162') ?><?= e($order['version'] ?: '—') ?><?= \App\Core\__('ui2b.0003') ?><?= e($order['seller_name']) ?></em>
                <div class="ohead__m">
                  <?php if (!empty($order['is_free'])): ?><span class="tag tag--mint"><?= \App\Core\__('ui2.ui_a1cc4f70') ?></span><?php endif; ?>
                  <span class="tag tag--soft">v<?= e($order['version'] ?: '—') ?></span>
                </div>
              </div>
            </div>
            <div style="margin-top:14px"><a class="btn btn--outline btn--sm" href="<?= resource_url($order['resource_id'], $order['slug'] ?? '') ?>"><?= \App\Core\__('ui2.ui_72b1c9a4') ?></a></div>
          </div>

          <div class="pnl reveal">
            <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><h3><?= \App\Core\__('ui2.ui_2fe9156c') ?></h3><span class="sp"><?= \App\Core\__('ui2b.0179') ?><?= (int)$order['id'] ?></span></div>
            <div class="kv">
              <div class="r"><span class="k"><?= \App\Core\__('ui2.ui_6d5a15aa') ?></span><span class="v">#<?= (int)$order['id'] ?></span></div>
              <div class="r"><span class="k"><?= \App\Core\__('ui2.ui_fc89b373') ?></span><span class="v"><b><?= e($order['title']) ?></b> </span></div>
              <div class="r"><span class="k"><?= \App\Core\__('ui2.ui_ae48dddc') ?></span><span class="v"><?= e($order['seller_name']) ?></span></div>
              <div class="r"><span class="k"><?= \App\Core\__('ui2.ui_4329d421') ?></span><span class="v"><?php if ($order['amount'] > 0): ?><span class="money"><?= price((float)$order['amount'], $order['currency'] ?? 'gold') ?></span><?php elseif (($order['pay_method'] ?? '') === 'voucher'): ?><span class="tag tag--mint"><?= \App\Core\__('ui2.ui_45f323e7') ?></span><?php else: ?><span class="tag tag--mint"><?= \App\Core\__('order.free') ?></span><?php endif; ?></span></div>
              <?php if ($order['amount'] > 0): ?>
              <div class="r"><span class="k"><?= \App\Core\__('order.platform_fee') ?></span><span class="v"><span class="money"><?= price((float)$order['platform_fee'], $order['currency'] ?? 'gold') ?></span></span></div>
              <div class="r"><span class="k"><?= \App\Core\__('order.seller_income') ?></span><span class="v"><span class="money"><?= price((float)$order['seller_amount'], $order['currency'] ?? 'gold') ?></span></span></div>
              <?php endif; ?>
              <div class="r"><span class="k"><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span class="v"><span class="tag <?= e($statusTag[0]) ?>"><?= e($statusTag[1]) ?></span></span></div>
              <div class="r"><span class="k"><?= \App\Core\__('order.order_time') ?></span><span class="v"><?= e(date('Y-m-d H:i:s', strtotime($order['created_at']))) ?></span></div>
              <?php if (!empty($order['paid_at'])): ?><div class="r"><span class="k"><?= \App\Core\__('order.pay_time') ?></span><span class="v"><?= e(date('Y-m-d H:i:s', strtotime($order['paid_at']))) ?></span></div><?php endif; ?>
              <div class="r"><span class="k"><?= \App\Core\__('ui2.ui_01205f53') ?></span><span class="v"><?= !empty($accessExpiresAt) ? e(date('Y-m-d H:i', strtotime((string)$accessExpiresAt))) : __('order.permanent_valid') ?></span></div>
            </div>

            <?php if ($isUnavailable): ?><p style="margin:12px 0 0;font-size:.8rem;color:var(--hot)"><?= \App\Core\__('order.resource_unavailable_warn') ?></p><?php endif; ?>

          </div>

          <div class="pnl reveal">
            <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.9"/><path d="M12 7.5V12l3 2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_86e15159') ?></h3></div>
            <div class="tl">
              <div class="step step--done"><b><?= \App\Core\__('ui2.ui_555e518b') ?></b><em><?= e(date('Y-m-d H:i:s', strtotime($order['created_at']))) ?></em></div>
              <div class="step<?= $isPaid ? ' step--done' : '' ?>"><b><?= \App\Core\__('ui2b.0153') ?><?= ($isPaid && $order['amount'] > 0) ? \App\Core\__('ui2c.0009') . e(number_format((float)$order['amount'], 2)) : (($isPaid && ($order['pay_method'] ?? '') === 'voucher') ? \App\Core\__('ui2c.0004') : '') ?></b><em><?= !empty($order['paid_at']) ? e(date('Y-m-d H:i:s', strtotime($order['paid_at']))) : \App\Core\__('ui2c.0124') ?></em></div>
              <?php if ($purchase && !$isUnavailable): ?><div class="step step--done"><b><?= \App\Core\__('ui2.ui_fdcecf90') ?></b><em><?= $firstDownload ? e(date('Y-m-d H:i:s', strtotime($firstDownload))) : \App\Core\__('ui2c.0120') ?></em></div><?php endif; ?>
            </div>
          </div>
        </div>

        <div>
          <div class="pnl reveal">
            <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_c63a2ea6') ?></h3></div>
            <p style="margin:0 0 13px;font-size:.83rem;color:var(--dim)"><?= \App\Core\__('ui2.ui_cceaad94') ?></p>
            <?php if ($isUnavailable): ?>
              <p style="margin:0;font-size:.83rem;color:var(--dim)"><?= \App\Core\__('order.download_disabled') ?></p>
            <?php elseif (!empty($order['file_path'])): ?>
              <a class="btn btn--primary" href="<?= url('/resources/' . (int)$order['resource_id'] . '/download') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('order.download_file') ?></a>
            <?php else: ?>
              <p style="margin:0;font-size:.83rem;color:var(--dim)"><?= \App\Core\__('order.no_file') ?></p>
            <?php endif; ?>
          </div>


          <div class="pnl reveal">
            <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_2909c1a5') ?></h3></div>
            <p style="margin:0 0 13px;font-size:.83rem;color:var(--dim)"><?= \App\Core\__('ui2.ui_9a3884a6') ?></p>
            <div class="actcol">
              <a class="btn btn--outline" href="<?= $purchase ? url('/purchases/' . (int)$purchase['id'] . '/disputes') : url('/disputes') ?>"><?= \App\Core\__('ui2.ui_5008e310') ?></a>
              <a class="btn btn--ghost" href="<?= url('/messages') ?>"><?= \App\Core\__('ui2.ui_07347e6d') ?></a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?= View::partial('qq_group_modal', [
  'qqAuto' => $justPurchased,
  'qqTitle' => \App\Core\__('ui2c.0223'),
  'qqText' => '加入官方 QQ 群 <b>1040409281</b>，可第一时间获取资源更新、获得更快的售后与技术支持响应。<br>群内还可领取 2 张资源兑换券。',
  'qqConfirmLabel' => \App\Core\__('ui2c.0179'),
  'qqSkipLabel' => \App\Core\__('ui2c.0233'),
]) ?>
