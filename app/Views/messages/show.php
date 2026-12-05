<?php /** 私信会话详情 —— heiziyuan messages-thread.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, csrf_field, time_ago, __};

$thread = $thread ?? null;
$messages = $messages ?? [];
$participants = $participants ?? [];
$currentUser = Auth::user();
$currentId = (int)($currentUser['id'] ?? 0);

// 账户中心导航身份
$acctId = $currentId;
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');



if (!$thread) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('message.not_found')) . '</h3></div></div></section>';
    return;
}

// 对方参与者名称
$otherNames = [];
foreach ($participants as $p) {
    if ((int)$p['id'] !== $currentId) { $otherNames[] = (string)$p['username']; }
}
$otherLabel = !empty($otherNames) ? implode('、', $otherNames) : __('message.you');
$msgCount = count($messages);
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/messages') ?>"><?= \App\Core\__('message.title') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= e($thread['subject']) ?></span>
    </nav>
    <div class="pagehead">
      <div><h1><?= e($thread['subject']) ?></h1><p class="lead"><?= \App\Core\__('ui2b.0110') ?><?= e($otherLabel) ?><?= \App\Core\__('ui2b.0078') ?><?= $msgCount ?><?= \App\Core\__('ui2b.0062') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M19 12H5m5-6-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('message.back_list') ?></a></div>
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
        <a href="<?= url('/messages') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_b59a4d48') ?></a>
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
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_08ceb9ba') ?></h3><span class="sp"><?= count($participants) ?><?= \App\Core\__('ui2b.0035') ?></span>
            <a class="btn btn--outline btn--sm" style="margin-left:auto" href="<?= url('/messages') ?>"><?= \App\Core\__('message.back_list') ?></a>
          </div>
          <p style="margin:0;font-size:.87rem;color:var(--ink-2)">
            <?php foreach ($participants as $pi => $p): $pInit = mb_strtoupper(mb_substr((string)($p['username'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8'); ?>
              <?php if ($pi > 0): ?><span style="color:var(--faint)"> · </span><?php endif; ?><span class="av" style="display:inline-grid;vertical-align:middle;margin-right:5px"><?= e($pInit) ?></span><?= e($p['username']) ?><?= (int)$p['id'] === $currentId ? '（' . __('message.you') . '）' : '' ?>
            <?php endforeach; ?>
          </p>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_fac77f1e') ?></h3><span class="sp"><?= \App\Core\__('ui2b.0118') ?><?= $msgCount ?><?= \App\Core\__('ui2b.0062') ?></span></div>
          <?php if (empty($messages)): ?>
          <div class="empty" style="border:0;padding:44px 20px;background:transparent">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="38" height="38"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>
            <h3><?= \App\Core\__('message.no_messages_yet') ?></h3>
            <p><?= \App\Core\__('ui2.ui_1a635fa2') ?></p>
          </div>
          <?php else: ?>
          <div class="msgbubbles threadbox">
            <?php foreach ($messages as $m):
                $isMine = (int)$m['sender_id'] === $currentId;
                $canDelete = $isMine || Auth::isAdmin();
                $isDeleted = $m['body'] === __('message.msg_deleted');
                $sInit = $isMine ? \App\Core\__('ui2c.0131') : mb_strtoupper(mb_substr((string)($m['sender_name'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8');
            ?>
            <div class="bub<?= $isMine ? ' bub--me' : '' ?>">
              <span class="bub__a"><?= e($sInit) ?></span>
              <div class="bub__c"><?= nl2br(e($m['body'])) ?><em><?= e(time_ago((string)$m['created_at'])) ?><?php if ($canDelete && !$isDeleted): ?>
                <form method="post" action="<?= url('/messages/message/' . (int)$m['id'] . '/delete') ?>" style="display:inline" onsubmit="return confirm('<?= e(__('message.confirm_delete_msg')) ?>')">
                  <?= csrf_field() ?>
                  <button type="submit" style="background:none;border:none;color:inherit;opacity:.7;cursor:pointer;padding:0 0 0 6px;font-size:12px" title="<?= e(__('message.delete')) ?>">✕</button>
                </form>
              <?php endif; ?></em></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_fa27cb88') ?></h3></div>
          <form class="aform" method="post" action="<?= url('/messages/' . (int)$thread['id'] . '/reply') ?>">
            <?= csrf_field() ?>
            <div>
              <label class="alabel" for="msg-reply"><?= \App\Core\__('message.reply') ?> <span class="req">*</span></label>
              <textarea class="ainput" id="msg-reply" name="body" rows="3" style="height:auto;padding:12px 14px;resize:vertical" placeholder="<?= e(__('message.reply_placeholder')) ?>" required></textarea>
            </div>
            <?php if ($captchaRequired ?? false): ?>
            <div>
              <label class="alabel"><?= \App\Core\__('message.captcha') ?></label>
              <button type="button" class="btn btn--outline btn--sm mc-captcha-trigger" data-mc-captcha><?= \App\Core\__('message.captcha_btn') ?></button>
              <input type="hidden" name="captcha_token" value="">
              <p class="ahint"><?= \App\Core\__('message.captcha_required') ?></p>
            </div>
            <?php endif; ?>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
              <button class="btn btn--primary" type="submit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('message.send_btn') ?></button>
              <a class="btn btn--outline" href="<?= url('/messages') ?>"><?= \App\Core\__('message.back_list') ?></a>
            </div>
          </form>
          <p class="ahint"><?= \App\Core\__('ui2.ui_aec764bd') ?></p>
          <form method="post" action="<?= url('/messages/' . (int)$thread['id'] . '/leave') ?>" style="margin-top:10px" onsubmit="return confirm('<?= e(__('message.confirm_delete_conv')) ?>')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--danger btn--sm"><?= \App\Core\__('message.delete_conv') ?></button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
