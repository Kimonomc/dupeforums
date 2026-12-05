<?php /** 我买到的（订单列表）—— heiziyuan orders.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{e, url, price, resource_url, pager, __};

$orders = $orders ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;

// 账户中心导航身份
$currentUser = Auth::user();
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

// 订单状态 → heiziyuan 标签体系
$statusTag = static function (string $s): array {
    return match ($s) {
        'paid'        => ['tag--mint', __('order.paid')],
        'pending'     => ['tag--plat', __('order.pending')],
        'refunded'    => ['tag--plat', __('order.refunded')],
        'cancelled'   => ['tag--soft', __('order.cancelled')],
        'unavailable' => ['tag--hot',  __('order.unavailable')],
        default       => ['tag--soft', $s],
    };
};
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_c3cad19c') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_c3cad19c') ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= (int)$total ?><?= \App\Core\__('ui2b.0029') ?></span></h1><p class="lead"><?= \App\Core\__('ui2.ui_055889f5') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4c915630') ?></a></div>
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
      <div>
        <?php if (empty($orders)): ?>
        <div class="empty reveal">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
          <h3><?= \App\Core\__('order.no_orders') ?></h3>
          <p><?= \App\Core\__('ui2.ui_070ab2db') ?></p>
          <p style="margin-top:16px"><a class="btn btn--primary" href="<?= url('/resources') ?>"><?= \App\Core\__('order.go_market') ?></a></p>
        </div>
        <?php else: ?>
        <div class="dtable reveal">
          <div class="drow drow--h orow">
            <span class="c-no"><?= \App\Core\__('ui2.ui_a56915cb') ?></span><span><?= \App\Core\__('ui2.ui_fc89b373') ?></span><span class="c-seller"><?= \App\Core\__('ui2.ui_ae48dddc') ?></span><span><?= \App\Core\__('ui2.ui_4329d421') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span class="c-time"><?= \App\Core\__('ui2.ui_4501711c') ?></span><span></span>
          </div>
          <?php foreach ($orders as $o): $st = $statusTag($o['status']); ?>
          <div class="drow orow">
            <span class="num c-no">#<?= (int)$o['id'] ?></span>
            <span class="t"><a href="<?= resource_url($o['resource_id'], $o['slug'] ?? '') ?>"><?= e($o['title']) ?></a></span>
            <span class="d c-seller"><?= e($o['seller_name']) ?></span>
            <span class="num"><?= $o['amount'] > 0 ? price((float)$o['amount'], $o['currency'] ?? 'gold') : '<span class="pill free">' . e(__('order.free')) . '</span>' ?></span>
            <span><span class="tag <?= e($st[0]) ?>"><?= e($st[1]) ?></span></span>
            <span class="num c-time"><?= e(date('Y-m-d H:i', strtotime($o['created_at']))) ?></span>
            <a class="btn btn--outline btn--sm c-detail" href="<?= url('/orders/' . (int)$o['id']) ?>"><?= \App\Core\__('order.detail') ?></a>
          </div>
          <?php endforeach; ?>
        </div>
        <?= pager('/orders', $page, $totalPages) ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
