<?php /** 个人设置（隐私可见性）—— heiziyuan settings.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{__, e, url, csrf_field};

$settings = $settings ?? [];
$apiTokens = $apiTokens ?? [];
$me = Auth::user();
// 新建令牌的明文只在本次跳转展示一次（在 Controller::view 渲染 content 阶段取走，不会被 flash 区重复输出）
$newToken = \App\Core\Flash::get('api_new_token');

// 页面级样式（pushStyle 内容需自带 <style> 标签）


$uid = (int)($me['id'] ?? 0);
$acctName = (string)($me['username'] ?? '');
$acctAvatar = !empty($me['avatar']) ? url('/' . ltrim($me['avatar'], '/')) : url('/uploads/avatars/default.png');
$acctMeta = trim((string)($me['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('profile.settings_title') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('profile.settings_title') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_66f68931') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/tasks') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('profile.task_center') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <aside class="acctnav">
        <div class="acctnav__u">
          <span class="av av--lg" style="padding:0;overflow:hidden;background:none"><img src="<?= e($acctAvatar) ?>" alt="<?= e($acctName) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <span><b><?= e($acctName) ?></b><em><?= e($acctMeta) ?></em></span>
        </div>
        <a href="<?= url('/profile/' . $uid) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('user.profile') ?></a>
        <a href="<?= url('/notifications') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('user.notifications') ?><?php if (\App\Core\notif_unread() > 0): ?><span class="n"><?= \App\Core\notif_unread() ?></span><?php endif; ?></a>
        <a href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('user.messages') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('user.wallet') ?></a>
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a><a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.my_purchases') ?></a>
        <a href="<?= url('/users/' . $uid . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.my_sales') ?></a>
        <a href="<?= \App\Core\url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.my_disputes') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('profile.settings_title') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('profile.privacy_settings') ?></h3></div>
          <p class="ahint" style="margin:-8px 0 12px"><?= \App\Core\__('profile.privacy_desc') ?></p>
          <form method="post" action="<?= url('/settings') ?>">
            <?= csrf_field() ?>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_followers') ?></b><span><?= \App\Core\__('profile.show_followers_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_followers" value="1"<?= !empty($settings['show_followers']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_following') ?></b><span><?= \App\Core\__('profile.show_following_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_following" value="1"<?= !empty($settings['show_following']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_badges') ?></b><span><?= \App\Core\__('profile.show_badges_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_badges" value="1"<?= !empty($settings['show_badges']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_resources') ?></b><span><?= \App\Core\__('profile.show_resources_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_resources" value="1"<?= !empty($settings['show_resources']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_stats') ?></b><span><?= \App\Core\__('profile.show_stats_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_stats" value="1"<?= !empty($settings['show_stats']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_location') ?></b><span><?= \App\Core\__('profile.show_location_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_location" value="1"<?= !empty($settings['show_location']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_gender') ?></b><span><?= \App\Core\__('profile.show_gender_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_gender" value="1"<?= !empty($settings['show_gender']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div class="fblock">
              <div><b><?= \App\Core\__('profile.show_birthday') ?></b><span><?= \App\Core\__('profile.show_birthday_desc') ?></span></div>
              <label class="sw"><input type="checkbox" name="show_birthday" value="1"<?= !empty($settings['show_birthday']) ? ' checked' : '' ?> /><i></i><?= \App\Core\__('profile.show') ?></label>
            </div>
            <div style="margin-top:18px;display:flex;gap:9px;flex-wrap:wrap">
              <button class="btn btn--primary" type="submit"><?= \App\Core\__('profile.save_settings') ?></button>
              <a class="btn btn--outline" href="<?= url('/profile/' . $uid) ?>"><?= \App\Core\__('profile.back_home') ?></a>
            </div>
          </form>
        </div>

        <details class="pnl reveal adv-settings" style="border:1px solid var(--line);border-radius:var(--r-lg);overflow:hidden">
          <summary style="cursor:pointer;padding:16px 18px;font-weight:600;list-style:none;display:flex;align-items:center;gap:8px">
            <svg viewBox="0 0 24 24" fill="none" width="16" height="16" style="transition:transform .2s"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?= \App\Core\__('ui2.ui_0608c1f2') ?>
          </summary>
          <div style="padding:0 18px 18px">

          <div class="pnl__h" style="margin-top:0"><h3><?= \App\Core\__('api.panel_title') ?></h3></div>
          <p class="ahint" style="margin:-8px 0 12px"><?= \App\Core\__('api.panel_desc') ?></p>

          <?php if ($newToken): ?>
          <div class="apinew">
            <b><?= \App\Core\__('api.new_token_title') ?></b>
            <code id="apiNewToken"><?= e($newToken['token']) ?></code>
            <button class="btn btn--outline btn--sm" type="button" data-copy-api="<?= e($newToken['token']) ?>" data-done="<?= e(__('api.copied')) ?>"><?= \App\Core\__('api.copy_btn') ?></button>
            <p><?= \App\Core\__('api.new_token_warning') ?></p>
            <p><?= \App\Core\__('api.new_token_expires') ?> <?= e($newToken['expires_at']) ?> · <?= \App\Core\__('api.new_token_scope') ?> <?= e(implode(' · ', $newToken['scopes'])) ?></p>
          </div>
          <?php \App\Core\View::pushScript(<<<'JS'
<script>
document.addEventListener('click', function (ev) {
  var el = ev.target.closest('[data-copy-api]');
  if (!el) return;
  var text = el.getAttribute('data-copy-api') || '';
  var old = el.textContent;
  var done = function () { el.textContent = el.getAttribute('data-done') || 'OK'; setTimeout(function () { el.textContent = old; }, 1500); };
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(done, done);
  } else {
    var ta = document.createElement('textarea');
    ta.value = text; document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(ta); done();
  }
});
</script>
JS); ?>
          <?php endif; ?>

          <form class="aform" method="post" action="<?= url('/settings/api-tokens') ?>">
            <?= csrf_field() ?>
            <div class="frow">
              <div><label class="alabel" for="tk-name"><?= \App\Core\__('api.name_label') ?></label><input class="ainput" id="tk-name" name="name" maxlength="64" required placeholder="<?= e(__('api.name_placeholder')) ?>" /></div>
              <div><label class="alabel" for="tk-ttl"><?= \App\Core\__('api.ttl_label') ?></label>
                <select class="ainput" id="tk-ttl" name="ttl">
                  <option value="30"><?= \App\Core\__('api.ttl_30') ?></option>
                  <option value="90"><?= \App\Core\__('api.ttl_90') ?></option>
                  <option value="365"><?= \App\Core\__('api.ttl_365') ?></option>
                </select>
              </div>
            </div>
            <div style="margin-top:14px">
              <label class="alabel"><?= \App\Core\__('api.scope_label') ?></label>
              <div class="scopepick">
                <label><input type="checkbox" name="scopes[]" value="read" checked /><b>read</b><span><?= \App\Core\__('api.scope_read_desc') ?></span></label>
                <label><input type="checkbox" name="scopes[]" value="upload" /><b>upload</b><span><?= \App\Core\__('api.scope_upload_desc') ?></span></label>
                <label><input type="checkbox" name="scopes[]" value="delete" /><b>delete</b><span><?= \App\Core\__('api.scope_delete_desc') ?></span></label>
                <label><input type="checkbox" name="scopes[]" value="all" /><b>all</b><span><?= \App\Core\__('api.scope_all_desc') ?></span></label>
              </div>
            </div>
            <div style="margin-top:18px;display:flex;gap:9px;flex-wrap:wrap">
              <button class="btn btn--primary" type="submit"><?= \App\Core\__('api.create_btn') ?></button>
              <a class="btn btn--outline" href="<?= url('/api') ?>"><?= \App\Core\__('api.view_docs') ?></a>
            </div>
          </form>

          <div class="pnl__h" style="margin-top:24px"><h3><?= \App\Core\__('api.list_title') ?></h3></div>
          <?php if (empty($apiTokens)): ?>
            <p class="ahint"><?= \App\Core\__('api.empty') ?></p>
          <?php else: ?>
            <div class="tkl">
              <?php foreach ($apiTokens as $t): ?>
                <div class="tkrow">
                  <div class="tkrow__i">
                    <b><?= e($t['name']) ?></b>
                    <em><?= e($t['created_at']) ?><?= \App\Core\__('ui2b.0087') ?><?= e($t['expires_at']) ?></em>
                    <?php foreach (explode(',', $t['scopes'] ?? '') as $s): if (trim($s)): ?><span class="tkchip"><?= e(trim($s)) ?></span><?php endif; endforeach; ?>
                  </div>
                  <form method="post" action="<?= url('/settings/api-tokens/' . (int)$t['id'] . '/revoke') ?>" onsubmit="return confirm('<?= e(__('api.revoke_confirm')) ?>')">
                    <?= csrf_field() ?>
                    <button class="btn btn--outline btn--sm" type="submit"><?= \App\Core\__('api.revoke_btn') ?></button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          </div>
        </details>
      </div>
    </div>
  </div>
</section>
