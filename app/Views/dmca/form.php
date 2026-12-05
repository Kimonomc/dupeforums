<?php /** 提交 DMCA 投诉 —— heiziyuan dmca.html「提交 DMCA 投诉」表单结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{e, url, csrf_field, resource_url, __};

$r = $r ?? null;
$user = $user ?? null;

// 账户中心导航身份
$currentUser = Auth::user();
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

if (!$r) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('dmca.resource_not_found')) . '</h3><p><a class="btn btn--outline" href="' . e(url('/resources')) . '">' . e(__('nav.resources')) . '</a></p></div></div></section>';
    return;
}
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/dmca') ?>"><?= \App\Core\__('ui2.ui_1231babf') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('dmca.create_title') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('dmca.create_title') ?> · <?= e($r['title']) ?></h1><p class="lead"><?= \App\Core\__('dmca.resource_id') ?> <?= (int)$r['id'] ?><?= \App\Core\__('ui2b.0005') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= resource_url($r) ?>"><?= \App\Core\__('dmca.view_resource') ?></a></div>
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
        <a href="<?= url('/users/' . $acctId . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_01849b8e') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <div class="pnl reveal" id="form">
          <div class="pnl__h"><h3><?= \App\Core\__('dmca.create_title') ?></h3></div>
          <div style="padding:14px 16px;border-radius:var(--r);background:var(--paper);border:1px solid var(--line);margin-bottom:16px">
            <b style="font-family:var(--font-display);font-size:1rem"><?= e($r['title']) ?></b>
            <p style="margin:5px 0 0;font-size:.79rem;color:var(--faint)"><?= \App\Core\__('dmca.resource_id') ?> <?= (int)$r['id'] ?> · <a style="color:var(--brand)" href="<?= resource_url($r) ?>"><?= \App\Core\__('dmca.view_resource') ?></a></p>
          </div>
          <form class="aform" method="post" action="<?= url('/resources/' . (int)$r['id'] . '/dmca') ?>">
            <?= csrf_field() ?>
            <div>
              <label class="alabel" for="dm-reason"><?= \App\Core\__('dmca.reason_required') ?> <span class="req">*</span> <span style="font-weight:400;color:var(--faint);font-size:.75rem"><?= \App\Core\__('dmca.reason_hint') ?></span></label>
              <textarea class="ainput" id="dm-reason" name="reason" rows="8" required minlength="10" style="height:auto;padding:12px 14px;resize:vertical" placeholder="<?= e(__('dmca.reason_placeholder')) ?>"></textarea>
            </div>
            <div>
              <label class="alabel" for="dm-evidence"><?= \App\Core\__('dmca.evidence_link') ?> <span style="font-weight:400;color:var(--faint);font-size:.75rem"><?= \App\Core\__('dmca.evidence_hint') ?></span></label>
              <input class="ainput" id="dm-evidence" name="evidence_url" type="url" placeholder="https://example.com/your-original-work" />
            </div>
            <div>
              <label class="alabel" for="dm-email"><?= \App\Core\__('dmca.contact_email_label') ?> <span style="font-weight:400;color:var(--faint);font-size:.75rem"><?= $user ? __('dmca.email_optional') : __('dmca.email_required') ?></span></label>
              <input class="ainput" id="dm-email" name="complainant_email" type="email" value="<?= e($user['email'] ?? '') ?>" placeholder="you@example.com" <?= $user ? '' : 'required' ?> />
            </div>
            <div>
              <button class="btn btn--primary" type="submit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 8v5M12 16h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('dmca.submit_complaint') ?></button>
              <a class="btn btn--outline" href="<?= resource_url($r) ?>"><?= \App\Core\__('dmca.cancel') ?></a>
            </div>
          </form>
          <p class="ahint"><?= \App\Core\__('dmca.tip') ?></p>
        </div>
      </div>
    </div>
  </div>
</section>
