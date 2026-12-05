<?php /** 编辑资料 —— heiziyuan settings.html 结构 + PHP 数据绑定 */
use function App\Core\{__, e, url, csrf_field};

$profile = $profile ?? null;

if (!$profile) {
    echo '<section class="page"><div class="wrap"><div class="empty reveal"><h3>' . e(__('profile.not_found')) . '</h3></div></div></section>';
    return;
}

$uid = (int)$profile['id'];
$acctName = (string)$profile['username'];
$acctAvatar = !empty($profile['avatar']) ? url('/' . ltrim($profile['avatar'], '/')) : url('/uploads/avatars/default.png');
$acctMeta = trim((string)($profile['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

// 用户名修改冷却（24 小时一次）
$cooldown = 86400;
$canChange = true;
$remainHours = 0;
if (!empty($profile['username_changed_at'])) {
    $elapsed = time() - strtotime($profile['username_changed_at']);
    if ($elapsed < $cooldown) {
        $canChange = false;
        $remainHours = (int)ceil(($cooldown - $elapsed) / 3600);
    }
}
$g = $profile['gender'] ?? 'secret';

// 邮箱换绑：仅本人可操作，换绑前必须先用新邮箱完成验证
$isSelf = \App\Core\Auth::id() === $uid;
$emailVerified = ($profile['email_verified_at'] ?? null) !== null;
$pendingEmail = (string)\App\Core\Flash::get('bind_email_pending', '');
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/profile/' . $uid) ?>"><?= e($acctName) ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('profile.edit_title') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('profile.edit_title') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_45981d09') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/profile/' . $uid) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('profile.back_home') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <aside class="acctnav">
        <div class="acctnav__u">
          <span class="av av--lg" style="padding:0;overflow:hidden;background:none"><img src="<?= e($acctAvatar) ?>" alt="<?= e($acctName) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <span><b><?= e($acctName) ?></b><em><?= e($acctMeta) ?></em></span>
        </div>
        <a href="<?= url('/profile/' . $uid) ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('user.profile') ?></a>
        <a href="<?= url('/notifications') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('user.notifications') ?><?php if (\App\Core\notif_unread() > 0): ?><span class="n"><?= \App\Core\notif_unread() ?></span><?php endif; ?></a>
        <a href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('user.messages') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('user.wallet') ?></a>
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a><a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.my_purchases') ?></a>
        <a href="<?= url('/users/' . $uid . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.my_sales') ?></a>
        <a href="<?= \App\Core\url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.my_disputes') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('profile.settings_title') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_7a734645') ?></h3><span class="sp"><?= \App\Core\__('ui2.ui_6d754b99') ?></span></div>
          <form class="aform" method="post" action="<?= url('/profile/' . $uid . '/edit') ?>">
            <?= csrf_field() ?>
            <div>
              <label class="alabel" for="st-user"><?= \App\Core\__('profile.username') ?></label>
              <input class="ainput" id="st-user" type="text" name="username" value="<?= e($profile['username']) ?>" maxlength="32" pattern="[A-Za-z0-9_\u4e00-\u9fa5]{3,32}" required />
              <?php if ($canChange): ?>
                <p class="ahint"><?= \App\Core\__('profile.username_rule') ?></p>
              <?php else: ?>
                <p class="ahint" style="color:var(--hot)"><?= \App\Core\__('profile.username_cooldown', ['n' => $remainHours]) ?></p>
              <?php endif; ?>
            </div>
            <div>
              <label class="alabel" for="st-bio"><?= \App\Core\__('profile.bio') ?></label>
              <textarea class="ainput" id="st-bio" name="bio" rows="4" style="height:auto;padding:12px 14px;resize:vertical" placeholder="<?= e(__('profile.bio_placeholder')) ?>"><?= e($profile['bio'] ?? '') ?></textarea>
            </div>
            <div class="frow">
              <div>
                <label class="alabel" for="st-loc"><?= \App\Core\__('profile.location_label') ?></label>
                <input class="ainput" id="st-loc" type="text" name="location" value="<?= e($profile['location'] ?? '') ?>" placeholder="<?= e(__('profile.location_placeholder')) ?>" />
                <p class="ahint"><?= \App\Core\__('profile.location_hint') ?></p>
              </div>
              <div>
                <label class="alabel" for="st-bd"><?= \App\Core\__('profile.birthday_label') ?></label>
                <input class="ainput" id="st-bd" type="date" name="birthday" value="<?= e($profile['birthday'] ?? '') ?>" />
              </div>
            </div>
            <div>
              <label class="alabel" for="st-gender"><?= \App\Core\__('profile.gender_label') ?></label>
              <select class="select" id="st-gender" name="gender">
                <option value="secret"<?= $g === 'secret' ? ' selected' : '' ?>><?= \App\Core\__('profile.not_set') ?></option>
                <option value="male"<?= $g === 'male' ? ' selected' : '' ?>><?= \App\Core\__('profile.male') ?></option>
                <option value="female"<?= $g === 'female' ? ' selected' : '' ?>><?= \App\Core\__('profile.female') ?></option>
                <option value="other"<?= $g === 'other' ? ' selected' : '' ?>><?= \App\Core\__('profile.other') ?></option>
              </select>
            </div>
            <div><button class="btn btn--primary" type="submit"><?= \App\Core\__('profile.save') ?></button></div>
          </form>
        </div>

        <!-- 邮箱换绑：必须先用新邮箱收到的验证码完成验证，验证通过才实际换绑 -->
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('email_verify.panel_title') ?></h3><span class="sp"><?= \App\Core\__('email_verify.change_hint') ?></span></div>
          <form class="aform" method="post" action="<?= url('/email/change') ?>">
            <?= csrf_field() ?>
            <div>
              <label class="alabel" for="st-email"><?= \App\Core\__('email_verify.current') ?></label>
              <input class="ainput" id="st-email" type="email" value="<?= e($profile['email']) ?>" disabled />
              <p class="ahint">
                <?php if ($emailVerified): ?>
                  <span style="color:var(--mint);font-weight:600"><?= \App\Core\__('email_verify.verified_badge') ?></span>
                <?php else: ?>
                  <span style="color:var(--hot);font-weight:600"><?= \App\Core\__('email_verify.unverified_badge') ?></span> · <a href="<?= url('/notifications') ?>"><?= \App\Core\__('email_verify.go_verify') ?></a>
                <?php endif; ?>
              </p>
            </div>
            <?php if ($isSelf): ?>
            <div>
              <label class="alabel" for="ch-email"><?= \App\Core\__('email_verify.new_email') ?></label>
              <input class="ainput" id="ch-email" type="email" name="new_email" value="<?= e($pendingEmail) ?>" maxlength="190" placeholder="new@example.com" required />
              <p class="ahint"><?= \App\Core\__('email_verify.code_hint', ['minutes' => (int)App\Services\EmailVerificationService::CODE_TTL_MINUTES]) ?></p>
            </div>
            <div class="frow">
              <div>
                <label class="alabel" for="ch-code"><?= \App\Core\__('email_verify.code_label') ?></label>
                <input class="ainput" id="ch-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="<?= e(__('email_verify.code_placeholder')) ?>" />
              </div>
              <div style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap">
                <button class="btn btn--outline" type="submit" name="step" value="send"><?= \App\Core\__('email_verify.send_code') ?></button>
                <button class="btn btn--primary" type="submit" name="step" value="confirm" formnovalidate><?= \App\Core\__('email_verify.confirm_change') ?></button>
              </div>
            </div>
            <?php endif; ?>
          </form>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('profile.change_avatar') ?></h3></div>
          <form class="aform" method="post" action="<?= url('/profile/' . $uid . '/avatar') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
              <span style="width:72px;height:72px;border-radius:20px;overflow:hidden;flex-shrink:0;border:1px solid var(--line)"><img src="<?= e($acctAvatar) ?>" alt="<?= e($acctName) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
              <div style="flex:1;min-width:0">
                <label class="alabel" for="av-file"><?= \App\Core\__('ui2.ui_25ba9b25') ?></label>
                <input class="ainput" id="av-file" type="file" name="avatar" accept="image/*" required />
                <p class="ahint"><?= \App\Core\__('ui2.ui_037115de') ?></p>
              </div>
            </div>
            <div><button class="btn btn--primary" type="submit"><?= \App\Core\__('profile.upload_avatar') ?></button></div>
          </form>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('profile.profile_bg') ?></h3></div>
          <form class="aform" method="post" action="<?= url('/profile/' . $uid . '/bg') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <?php if (!empty($profile['profile_bg'])): ?>
            <div style="border-radius:12px;overflow:hidden;border:1px solid var(--line);max-height:180px">
              <img src="<?= e(url('/' . ltrim($profile['profile_bg'], '/'))) ?>" alt="<?= \App\Core\__('profile.current_bg') ?>" style="width:100%;max-height:180px;object-fit:cover;display:block" />
            </div>
            <?php endif; ?>
            <div>
              <label class="alabel" for="bg-file"><?= \App\Core\__('ui2.ui_831b03c9') ?></label>
              <input class="ainput" id="bg-file" type="file" name="profile_bg" accept="image/*" required />
              <p class="ahint"><?= \App\Core\__('profile.bg_hint') ?></p>
            </div>
            <div><button class="btn btn--primary" type="submit"><?= \App\Core\__('profile.upload_bg') ?></button></div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
