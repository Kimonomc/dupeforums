<?php /** 我发布的 —— 本人全部资源管理列表（独立页） */
use App\Core\Auth;
use function App\Core\{e, url, price, resource_url, __};

$resources = $resources ?? [];
$page = (int)($page ?? 1);
$totalPages = (int)($totalPages ?? 1);
$total = (int)($total ?? 0);

$currentUser = Auth::user();
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');
$canEdit = true; // 列表仅含本人资源，编辑/删除权限由控制器校验

$statusMap = [
    'approved' => [\App\Core\__('ui2c.0095'), 'tag--mint'],
    'delisted' => [\App\Core\__('ui2c.0212'), 'tag--gray'],
    'pending'  => [\App\Core\__('ui2c.0123'), 'tag--gold'],
];
if (!isset($tag_gray_css)) {  }
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_dc4df9d7') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_dc4df9d7') ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= $total ?><?= \App\Core\__('ui2b.0030') ?></span></h1><p class="lead"><?= \App\Core\__('ui2.ui_75acacd1') ?></p></div>
      <div class="act"><a class="btn btn--primary" href="<?= url('/resources/create') ?>"><?= \App\Core\__('ui2.ui_22ccf525') ?></a></div>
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
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a>
        <a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a>
        <a href="<?= url('/users/' . $acctId . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= url('/my/resources') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_01849b8e') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-1.5a2.5 2.5 0 0 0 0-5V8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M13 8.6v6.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-dasharray="1.6 2.2"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div class="myr">
        <?php if (empty($resources)): ?>
        <div class="empty reveal">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
          <h3><?= \App\Core\__('ui2.ui_b0c9f7a5') ?></h3>
          <p><?= \App\Core\__('ui2.ui_ad44824e') ?></p>
          <p style="margin-top:16px"><a class="btn btn--primary" href="<?= url('/resources/create') ?>"><?= \App\Core\__('ui2.ui_22ccf525') ?></a></p>
        </div>
        <?php else: ?>
        <div class="pnl reveal">
          <div class="dtable">
            <div class="drow drow--h"><span><?= \App\Core\__('ui2.ui_fc89b373') ?></span><span><?= \App\Core\__('ui2.ui_28a8502d') ?></span><span><?= \App\Core\__('ui2.ui_a494f915') ?></span><span style="text-align:right"><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>
            <?php foreach ($resources as $r): $st = $statusMap[$r['status']] ?? [$r['status'], 'tag--gray']; ?>
            <div class="drow prow">
              <span class="pres">
                <span class="pthumb">
                  <?php if (!empty($r['cover_image'])): ?><img src="<?= e(url('/' . ltrim((string)$r['cover_image'], '/'))) ?>" alt="" /><?php else: ?><b><?= e(mb_strtoupper(mb_substr((string)$r['title'], 0, 2, 'UTF-8'))) ?></b><?php endif; ?>
                </span>
                <span class="pres__t">
                  <b><a href="<?= e(resource_url($r)) ?>"><?= e((string)$r['title']) ?></a></b>
                  <em><?= e((string)($r['category_name'] ?? \App\Core\__('ui2c.0155'))) ?><?= \App\Core\__('ui2b.0004') ?><?= e(date('Y-m-d', strtotime((string)$r['created_at']))) ?><?= \App\Core\__('ui2b.0007') ?><?= (int)$r['sales_count'] ?></em>
                </span>
              </span>
              <span><span class="tag <?= e($st[1]) ?>"><?= e($st[0]) ?></span></span>
              <span><?= $r['is_free'] ? \App\Core\__('ui2c.0050') : e(price((float)$r['price'], (string)$r['currency'])) ?></span>
              <span class="pact">
                <a class="btn btn--outline btn--sm" href="<?= e(resource_url($r)) ?>"><?= \App\Core\__('ui2.ui_36352a08') ?></a>
                <?php if ($canEdit): ?><a class="btn btn--outline btn--sm" href="<?= url('/resources/' . (int)$r['id'] . '/edit') ?>"><?= \App\Core\__('ui2.ui_e2426dd6') ?></a><?php endif; ?>
              </span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php if ($totalPages > 1): ?>
        <div style="display:flex;gap:8px;justify-content:center;margin:18px 0;flex-wrap:wrap">
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a class="btn <?= $p === $page ? 'btn--primary' : 'btn--outline' ?> btn--sm" href="<?= url('/my/resources') ?>?page=<?= $p ?>"><?= $p ?></a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
