<?php /** 资源兑换券 —— 独立页面（原邀请页升级，带账户侧栏） */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, __, csrf_field};

$vouchers = $vouchers ?? [];
$stats = $stats ?? [];
$qqBound = $qqBound ?? false;

// 账户中心导航身份
$currentUser = Auth::user();
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

$sourceMap = [
    'register'       => \App\Core\__('ui2c.0171'),
    'qq_bind'        => \App\Core\__('ui2c.0027'),
    'admin'          => \App\Core\__('ui2c.0197'),
    'task'           => \App\Core\__('ui2c.0036'),
    'invite_signup'  => \App\Core\__('ui2c.0077'),
    'invite_reward'  => \App\Core\__('ui2c.0077'),
    'qq_bind_invite' => \App\Core\__('ui2c.0077'),
    'activity_reward' => \App\Core\__('ui2c.0173'),
    'redeem_code'     => \App\Core\__('ui2c.0053'),
];
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><span><?= \App\Core\__('ui2.ui_eaf353aa') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_eaf353aa') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_bf6cbb24') ?></p></div>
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
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-1.5a2.5 2.5 0 0 0 0-5V8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M13 8.6v6.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-dasharray="1.6 2.2"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:22px">
          <div class="pnl" style="text-align:center;padding:18px"><b style="font-size:1.6rem"><?= (int)($stats['usable'] ?? 0) ?></b><br><span style="color:var(--dim)"><?= \App\Core\__('ui2.ui_509f9e68') ?></span></div>
          <div class="pnl" style="text-align:center;padding:18px"><b style="font-size:1.6rem"><?= (int)($stats['used'] ?? 0) ?></b><br><span style="color:var(--dim)"><?= \App\Core\__('ui2.ui_e2c7b747') ?></span></div>
          <div class="pnl" style="text-align:center;padding:18px"><b style="font-size:1.6rem"><?= (int)($stats['expired'] ?? 0) ?></b><br><span style="color:var(--dim)"><?= \App\Core\__('ui2.ui_963c405c') ?></span></div>
        </div>

        <div class="pnl" style="padding:18px;margin-bottom:22px">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_3331940e') ?></h3></div>
          <p style="margin:6px 0 12px;font-size:.84rem;color:var(--dim)"><?= \App\Core\__('ui2.ui_04ac9aec') ?></p>
          <form method="post" action="<?= url('/invite/redeem-code') ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <?= csrf_field() ?>
            <input name="code" data-redeem="1" required maxlength="14" autocomplete="off" spellcheck="false" placeholder="XXXX-XXXX-XXXX"
                   style="flex:1;min-width:200px;padding:11px 13px;border-radius:11px;border:1px solid var(--line);background:var(--paper);color:var(--ink);font-family:var(--font-mono,monospace);letter-spacing:.08em;text-transform:uppercase;font-size:.9rem" />
            <button class="btn btn--primary" type="submit"><?= \App\Core\__('ui2.ui_72432fa9') ?></button>
          </form>
        </div>

        <div class="pnl" style="padding:18px;margin-bottom:22px">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_952576d8') ?></h3></div>
          <ul style="margin:6px 0 0;padding-left:18px;color:var(--dim);line-height:1.9">
            <li><?= \App\Core\__('ui2.ui_d8590a8e') ?><a href="<?= url('/notifications') ?>"><?= \App\Core\__('ui2.ui_a162e7f3') ?></a><?= \App\Core\__('ui2.ui_155a1455') ?></li>
            <li><?= \App\Core\__('ui2.ui_3e6a56ef') ?><a href="<?= url('/tasks') ?>"><?= \App\Core\__('ui2.ui_3e8c6c8d') ?></a><?= \App\Core\__('ui2.ui_6088f7e6') ?></li>
          </ul>
        </div>

        <div class="pnl" style="padding:18px">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_7244728f') ?></h3></div>
          <?php if (empty($vouchers)): ?>
          <div class="empty"><h3><?= \App\Core\__('ui2.ui_7a639a6f') ?></h3><p style="color:var(--dim)"><?= \App\Core\__('ui2.ui_c7341020') ?></p></div>
          <?php else: ?>
          <table style="width:100%;border-collapse:collapse;font-size:.9rem">
            <thead>
              <tr style="text-align:left;color:var(--dim)">
                <th style="padding:8px 6px;border-bottom:1px solid var(--line,#333)"><?= \App\Core\__('ui2.ui_7e31d836') ?></th>
                <th style="padding:8px 6px;border-bottom:1px solid var(--line,#333)"><?= \App\Core\__('ui2.ui_9c12a418') ?></th>
                <th style="padding:8px 6px;border-bottom:1px solid var(--line,#333)"><?= \App\Core\__('ui2.ui_28a8502d') ?></th>
                <th style="padding:8px 6px;border-bottom:1px solid var(--line,#333)"><?= \App\Core\__('ui2.ui_01205f53') ?></th>
                <th style="padding:8px 6px;border-bottom:1px solid var(--line,#333)"><?= \App\Core\__('ui2.ui_2d5e2861') ?></th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($vouchers as $v): ?>
              <tr>
                <td style="padding:9px 6px;border-bottom:1px solid var(--line,#262626)">#<?= (int)$v['id'] ?></td>
                <td style="padding:9px 6px;border-bottom:1px solid var(--line,#262626)"><?= e($sourceMap[$v['source']] ?? (string)$v['source']) ?></td>
                <td style="padding:9px 6px;border-bottom:1px solid var(--line,#262626)"><?= $v['status'] === 'used' ? \App\Core\__('ui2c.0097') : (strtotime((string)$v['expires_at']) <= time() ? \App\Core\__('ui2c.0109') : \App\Core\__('ui2c.0081')) ?></td>
                <td style="padding:9px 6px;border-bottom:1px solid var(--line,#262626)"><?= e(substr((string)$v['expires_at'], 0, 10)) ?></td>
                <td style="padding:9px 6px;border-bottom:1px solid var(--line,#262626)"><?= !empty($v['used_at']) ? e(substr((string)$v['used_at'], 0, 10)) : '—' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php
View::pushScript(<<<'JS'
<script>
/* 兑换码输入自动加横杠：XXXX-XXXX-XXXX */
(function(){
  function fmt(raw){
    raw = String(raw).toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 12);
    var parts = [];
    for (var i = 0; i < raw.length; i += 4) parts.push(raw.substr(i, 4));
    return parts.join('-');
  }
  document.addEventListener('input', function(ev){
    var el = ev.target;
    if (!el || el.getAttribute('data-redeem') !== '1') return;
    var pos = el.selectionStart;
    var oldLen = el.value.length;
    var v = fmt(el.value);
    if (v !== el.value) {
      el.value = v;
      // 尽量保持光标位置合理（仅在中间插入时右移）
      try {
        var delta = v.length - oldLen;
        el.setSelectionRange(Math.max(0, pos + delta), Math.max(0, pos + delta));
      } catch (e) {}
    }
  });
  // 首次获得焦点时若为空不做处理；粘贴内容也走同一条路径
})();
</script>
JS);
?>
