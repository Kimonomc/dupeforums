<?php /** 私信会话列表 —— heiziyuan messages.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{e, url, csrf_field, excerpt, time_ago, __};

$threads = $threads ?? [];
$drafts = $drafts ?? [];
$currentUser = Auth::user();
$currentId = (int)($currentUser['id'] ?? 0);
$totalThreads = count($threads);

// 账户中心导航身份
$acctId = $currentId;
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

// 未读合计
$totalUnread = 0;
foreach ($threads as $t) { $totalUnread += (int)($t['unread_count'] ?? 0); }
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= \App\Core\__('message.title') ?></span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('message.title') ?><span class="cnt"><?= $totalThreads ?><?= \App\Core\__('ui2b.0014') ?></span></h1>
        <p class="lead"><?= \App\Core\__('ui2.ui_9a11f1d4') ?></p>
      </div>
      <div class="act"><a class="btn btn--primary" href="<?= url('/messages/create') ?>"><?= \App\Core\__('message.send') ?></a></div>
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
        <a href="<?= url('/messages') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2b.0166') ?><?php if ($totalUnread > 0): ?><span class="n"><?= $totalUnread ?></span><?php endif; ?></a>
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
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_7d2bbf6e') ?></h3><span class="sp"><?= \App\Core\__('ui2b.0118') ?><?= $totalThreads ?><?= \App\Core\__('ui2b.0014') ?></span><a class="btn btn--primary btn--sm" href="<?= url('/messages/create') ?>"><?= \App\Core\__('message.send') ?></a></div>
          <?php if (empty($threads)): ?>
          <div class="empty" style="border:0;padding:44px 20px;background:transparent">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="38" height="38"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>
            <h3><?= \App\Core\__('message.no_messages') ?></h3>
            <p><?= \App\Core\__('ui2.ui_916a3e92') ?></p>
          </div>
          <?php else: ?>
          <div class="feed">
            <?php foreach ($threads as $t):
                $unread = (int)($t['unread_count'] ?? 0);
                $subject = (string)($t['subject'] ?? '');
                $initial = mb_strtoupper(mb_substr($subject !== '' ? $subject : \App\Core\__('ui2c.0181'), 0, 1, 'UTF-8'), 'UTF-8');
            ?>
            <div class="fitem<?= $unread > 0 ? ' fitem--unread' : '' ?>">
              <span class="av"><?= e($initial) ?></span>
              <div class="fitem__b">
                <b><a href="<?= url('/messages/' . (int)$t['id']) ?>"><?= e($subject !== '' ? $subject : __('message.no_subject')) ?></a></b>
                <p><?= excerpt((string)($t['last_message'] ?? ''), 60) ?></p>
                <em><?= !empty($t['last_message_at']) ? e(time_ago((string)$t['last_message_at'])) : '—' ?></em>
              </div>
              <span class="fitem__r" style="font-weight:400;display:flex;gap:6px;align-items:center;justify-content:flex-end">
                <?php if ($unread > 0): ?><span class="tag tag--hot"><?= $unread ?> <?= \App\Core\__('message.unread') ?></span><?php endif; ?>
                <a class="btn btn--outline btn--sm" href="<?= url('/messages/' . (int)$t['id']) ?>"><?= \App\Core\__('notification.view') ?></a>
              </span>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <?php if (!empty($drafts)): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('message.drafts') ?></h3><span class="sp"><?= \App\Core\__('ui2b.0118') ?><?= count($drafts) ?><?= \App\Core\__('ui2b.0028') ?></span></div>
          <div class="feed">
            <?php foreach ($drafts as $d):
                $dTitle = trim((string)($d['subject'] ?? '')) !== '' ? (string)$d['subject'] : __('message.draft_untitled');
                $dTo = trim((string)($d['recipient'] ?? ''));
                $dInitial = mb_strtoupper(mb_substr($dTitle, 0, 1, 'UTF-8'), 'UTF-8');
            ?>
            <div class="fitem">
              <span class="av"><?= e($dInitial) ?></span>
              <div class="fitem__b">
                <b><?= e($dTitle) ?></b>
                <p><?= $dTo !== '' ? e(\App\Core\__('ui2c.0144') . $dTo) : e(__('message.recipient_placeholder')) ?></p>
                <em><?= \App\Core\__('message.draft_updated_at') ?> <?= e(time_ago((string)$d['updated_at'])) ?></em>
              </div>
              <span class="fitem__r" style="font-weight:400;display:flex;gap:6px;align-items:center;justify-content:flex-end">
                <a class="btn btn--outline btn--sm" href="<?= url('/messages/create?draft=' . (int)$d['id']) ?>"><?= \App\Core\__('message.draft_continue') ?></a>
                <form method="post" action="<?= url('/messages/drafts/' . (int)$d['id'] . '/delete') ?>" onsubmit="return confirm('<?= e(__('message.draft_delete')) ?>？')" style="margin:0">
                  <?= csrf_field() ?>
                  <button class="btn btn--ghost btn--sm" type="submit"><?= \App\Core\__('message.draft_delete') ?></button>
                </form>
              </span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="pnl reveal" id="compose">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_9822f78c') ?></h3></div>
          <form class="aform" method="post" action="<?= url('/messages') ?>">
            <?= csrf_field() ?>
            <div class="frow">
              <div>
                <label class="alabel" for="ms-to"><?= \App\Core\__('message.recipient') ?></label>
                <input class="ainput" id="ms-to" name="recipient" type="text" placeholder="<?= e(__('message.recipient_placeholder')) ?>" required />
              </div>
              <div>
                <label class="alabel" for="ms-sub"><?= \App\Core\__('message.topic') ?></label>
                <input class="ainput" id="ms-sub" name="subject" type="text" placeholder="<?= e(__('message.topic_placeholder')) ?>" />
              </div>
            </div>
            <div>
              <label class="alabel" for="ms-body"><?= \App\Core\__('message.content') ?></label>
              <textarea class="ainput" id="ms-body" name="body" rows="6" style="height:auto;padding:12px 14px;resize:vertical" placeholder="<?= e(__('message.content_placeholder')) ?>" required></textarea>
            </div>
            <?php if ($captchaRequired ?? false): ?>
            <div>
              <label class="alabel"><?= \App\Core\__('message.captcha') ?></label>
              <button type="button" class="btn btn--outline btn--sm mc-captcha-trigger" data-mc-captcha><?= \App\Core\__('message.captcha_btn') ?></button>
              <input type="hidden" name="captcha_token" value="">
              <p class="ahint"><?= \App\Core\__('message.captcha_required') ?></p>
            </div>
            <?php endif; ?>
            <div><button class="btn btn--primary" type="submit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('message.send') ?></button></div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
