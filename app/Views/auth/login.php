<?php /** 登录页 —— heiziyuan login.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, __};
$errors = $errors ?? [];
$old = $old ?? [];
$captchaRequired = $captchaRequired ?? false;
$fieldErr = static function (array $errors, string $key): string {
    return !empty($errors[$key]) ? (string)$errors[$key][0] : '';
};
// 登录后要返回的页面：来自 ?redirect=（受限页面跳转时带上），失败的提交从 POST 回传
$redirectTarget = App\Core\safe_redirect_target($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$redirectTarget = $redirectTarget === '/' ? '' : $redirectTarget;
$authQuery = $redirectTarget !== '' ? '?redirect=' . urlencode($redirectTarget) : '';
?>
<section class="page">
  <div class="wrap">
    <div class="authwrap reveal">
      <div class="authbrand">
        <span class="lb">DupeForums</span>
        <h2><?= \App\Core\__('ui2.ui_1399d1f6') ?><br><?= \App\Core\__('ui2.ui_6fa8ab9b') ?></h2>
        <p><?= \App\Core\__('ui2.ui_3566afa7') ?></p>
        <ul class="authfeat">
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_0b116e23') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_b791fe07') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_7e15f369') ?></li>
        </ul>
      </div>
      <div class="authform">
        <h1><?= \App\Core\__('auth.login_title') ?></h1>
        <p class="sub"><?= \App\Core\__('ui2.ui_fd5299b3') ?></p>
        <form class="aform" method="post" action="<?= url('/login') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="login_fp" id="login-fp" value="" />
          <?php if ($redirectTarget !== ''): ?><input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>" /><?php endif; ?>
          <div>
            <label class="alabel" for="lg-email"><?= \App\Core\__('auth.username_email') ?> <span class="req">*</span></label>
            <input class="ainput" id="lg-email" type="text" name="identifier" value="<?= e($old['identifier'] ?? '') ?>" placeholder="you@example.com" required autofocus />
            <?php if ($fieldErr($errors, 'identifier') !== ''): ?><p class="aerr"><?= e($fieldErr($errors, 'identifier')) ?></p><?php endif; ?>
          </div>
          <div>
            <label class="alabel" for="lg-pwd"><?= \App\Core\__('auth.password') ?> <span class="req">*</span></label>
            <input class="ainput" id="lg-pwd" type="password" name="password" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_3716bd9a')) ?>" required />
          </div>
          <?php if ($captchaRequired): ?>
          <div>
            <label class="alabel"><?= \App\Core\__('auth.captcha') ?> <span class="req">*</span></label>
            <?= App\Core\View::partial('mc_captcha', ['captchaErr' => $fieldErr($errors, 'captcha_token')]) ?>
          </div>
          <?php endif; ?>
          <div class="arow">
            <label><input type="checkbox" name="remember" value="1" checked /> <?= \App\Core\__('user.remember_me') ?></label>
            <a href="<?= url('/forgot-password') ?>"><?= \App\Core\__('user.forgot_password') ?></a>
          </div>
          <button class="btn btn--primary btn--lg" type="submit"><?= \App\Core\__('auth.login_title') ?></button>
        </form>
        <div class="authfoot"><?= \App\Core\__('ui2.ui_d47580a0') ?><a href="<?= url('/register' . $authQuery) ?>"><?= \App\Core\__('auth.go_register') ?></a></div>
      </div>
    </div>
  </div>
</section>
<?php
App\Core\View::pushScript(<<<'HTML'
<script>
(function(){
  // 采集浏览器指纹（用于登录反作弊审查，随登录表单一并提交）
  try {
    var fp = {
      screen: (window.screen ? screen.width + 'x' + screen.height : ''),
      colorDepth: (window.screen && screen.colorDepth) || 0,
      tz: (new Date()).getTimezoneOffset(),
      lang: navigator.language || '',
      langs: (navigator.languages || []).slice(0, 4),
      platform: navigator.platform || '',
      cores: navigator.hardwareConcurrency || 0,
      mem: navigator.deviceMemory || 0,
      touch: navigator.maxTouchPoints || 0,
      canvas: '',
      webgl: ''
    };
    try {
      var c = document.createElement('canvas'); c.width = 220; c.height = 32;
      var cx = c.getContext('2d');
      cx.textBaseline = 'top'; cx.font = '14px Arial';
      cx.fillStyle = '#f60'; cx.fillRect(2, 2, 60, 20);
      cx.fillStyle = '#069'; cx.fillText('DupeForums,指纹', 4, 6);
      var data = c.toDataURL(), h = 0;
      for (var i = 0; i < data.length; i++) { h = ((h << 5) - h + data.charCodeAt(i)) | 0; }
      fp.canvas = (h >>> 0).toString(16);
    } catch (e) {}
    try {
      var g = document.createElement('canvas').getContext('webgl');
      var ext = g && g.getExtension('WEBGL_debug_renderer_info');
      if (ext) { fp.webgl = String(g.getParameter(ext.UNMASKED_RENDERER_WEBGL) || '').slice(0, 120); }
    } catch (e) {}
    var el = document.getElementById('login-fp');
    if (el) { el.value = JSON.stringify(fp); }
  } catch (e) {}
})();
</script>
HTML);
?>