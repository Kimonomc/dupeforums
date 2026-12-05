<?php /** 账户升级 —— 包月资源下载卡等 */
use App\Core\Auth;
use function App\Core\{e, url, csrf_field, __};

$items = $items ?? [];
$cardExpires = $cardExpires ?? null;
$active = $cardExpires !== null && $cardExpires !== '' && strtotime((string)$cardExpires) > time();
$leftDays = $active ? (int)ceil((strtotime((string)$cardExpires) - time()) / 86400) : 0;
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><span><?= \App\Core\__('ui2.ui_61770325') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_61770325') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_2e1a94f0') ?></p></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <aside class="acctnav">
        <div class="acctnav__u">
          <?php $me = Auth::user(); $myId = (int)($me['id'] ?? 0); $myName = (string)($me['username'] ?? ''); $myAvatar = url('/uploads/avatars/default.png'); if (!empty($me['avatar'])) { $myAvatar = url('/' . ltrim($me['avatar'], '/')); } $myMeta = trim((string)($me['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037'); ?>
          <span class="av av--lg" style="padding:0;overflow:hidden;background:none"><img src="<?= e($myAvatar) ?>" alt="<?= e($myName) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <span><b><?= e($myName) ?></b><em><?= e($myMeta) ?></em></span>
        </div>
        <a href="<?= url('/profile/' . $myId) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_05167277') ?></a>
        <a href="<?= url('/notifications') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0185') ?><?php if (\App\Core\notif_unread() > 0): ?><span class="n"><?= \App\Core\notif_unread() ?></span><?php endif; ?></a>
        <a href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_b59a4d48') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c37654b2') ?></a>
        <a href="<?= url('/shop') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a>
        <a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a>
        <a href="<?= url('/users/' . $myId . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= \App\Core\url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_01849b8e') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-1.5a2.5 2.5 0 0 0 0-5V8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M13 8.6v6.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-dasharray="1.6 2.2"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <div class="pnl" style="padding:18px;margin-bottom:22px">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_577ba7b9') ?></h3></div>
          <?php if ($active): ?>
            <p style="margin:8px 0 0;font-size:.95rem"><b style="color:var(--brand)"><?= \App\Core\__('ui2.ui_75990024') ?></b><?= \App\Core\__('ui2.ui_2c9863b0') ?> <b><?= e(substr((string)$cardExpires, 0, 10)) ?></b>（ <?= $leftDays ?><?= \App\Core\__('ui2b.0046') ?></p>
          <?php else: ?>
            <p style="margin:8px 0 0;color:var(--dim)"><?= \App\Core\__('ui2.ui_19f5f7c2') ?></p>
          <?php endif; ?>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px">
          <?php foreach ($items as $it): ?>
          <div class="pnl" style="padding:20px;display:flex;flex-direction:column;gap:10px">
            <div class="pnl__h" style="margin:0"><h3><?= e((string)$it['name']) ?></h3></div>
            <p style="margin:0;color:var(--dim);font-size:.9rem;line-height:1.7"><?= e((string)$it['description']) ?></p>
            <div style="margin-top:auto;display:flex;align-items:center;justify-content:space-between">
              <b style="font-size:1.15rem"><?= e(rtrim(rtrim((string)$it['price'], '0'), '.')) ?> <?= $it['currency'] === 'iron' ? '<img class="ingot" src="https://cdn.dupeforums.net/assets/icons/iron_ingot.png" alt="铁锭">' : '<img class="ingot" src="https://cdn.dupeforums.net/assets/icons/gold_ingot.png" alt="金锭">' ?></b>
              <a class="btn btn--primary btn--sm" href="<?= url('/resources/-999/buy') ?>"><?= \App\Core\__('ui2.ui_81a6eda6') ?></a>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (empty($items)): ?><div class="pnl" style="padding:24px"><p style="margin:0;color:var(--dim)"><?= \App\Core\__('ui2.ui_25cbf418') ?></p></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
