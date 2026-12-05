<?php /** 注册页 —— heiziyuan register.html 两步式结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, __};
use App\Core\View;
$errors = $errors ?? [];
$old = $old ?? [];
$fieldErr = static function (array $errors, string $key): string {
    return !empty($errors[$key]) ? (string)$errors[$key][0] : '';
};
// 服务端校验失败时定位到对应步骤：账号信息类错误回到第 1 步
$startStep = 1;
foreach (['password', 'password_confirmation', 'captcha_token'] as $k) {
    if (!empty($errors[$k])) { $startStep = 2; break; }
}
// 注册后要返回的页面：来自 ?redirect=（受限页面跳转时带上），失败的提交从 POST 回传
$redirectTarget = App\Core\safe_redirect_target($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$redirectTarget = $redirectTarget === '/' ? '' : $redirectTarget;
$authQuery = $redirectTarget !== '' ? '?redirect=' . urlencode($redirectTarget) : '';
?>
<section class="page">
  <div class="wrap">
    <div class="authwrap reveal">
      <div class="authbrand">
        <span class="lb">DupeForums</span>
        <h2><?= \App\Core\__('ui2.ui_a637f004') ?><br><?= \App\Core\__('ui2.ui_0727d999') ?></h2>
        <p><?= \App\Core\__('ui2.ui_62583777') ?></p>
        <ul class="authfeat">
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_14772380') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_cd8abae5') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_3e85f742') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f9f77142') ?></li>
        </ul>
      </div>
      <div class="authform">
        <h1><?= \App\Core\__('ui2.ui_e98abd64') ?></h1>
        <p class="sub"><?= \App\Core\__('ui2.ui_0a5ad160') ?></p>
        <ol class="steps">
          <li class="steps__i on" data-n="1"><?= \App\Core\__('ui2.ui_d94f73ee') ?></li>
          <li class="steps__i" data-n="2"><?= \App\Core\__('ui2.ui_07d7a2f8') ?></li>
        </ol>
        <form class="aform" method="post" action="<?= url('/register') ?>" data-start-step="<?= $startStep ?>" data-lbl="<?= \App\Core\e(json_encode(['user'=>\App\Core\__('auth.req_username'),'mail'=>\App\Core\__('auth.req_email'),'code'=>\App\Core\__('auth.req_email_code'),'pwd'=>\App\Core\__('auth.req_password'),'pwd2'=>\App\Core\__('auth.req_password2'),'robot'=>\App\Core\__('auth.req_captcha'),'complete'=>\App\Core\__('auth.req_complete')], JSON_UNESCAPED_UNICODE)) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="reg_fp" id="reg-fp" value="" />
          <?php if ($redirectTarget !== ''): ?><input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>" /><?php endif; ?>
          <div class="astep" data-step="1"<?= $startStep === 1 ? '' : ' hidden' ?>>
            <div>
              <label class="alabel" for="rg-user"><?= \App\Core\__('ui2.ui_f5e0a7e3') ?> <span class="req">*</span></label>
              <input class="ainput" id="rg-user" type="text" name="username" value="<?= e($old['username'] ?? '') ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_dc1546b3')) ?>" required />
              <?php if ($fieldErr($errors, 'username') !== ''): ?><p class="aerr"><?= e($fieldErr($errors, 'username')) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="alabel" for="rg-email"><?= \App\Core\__('ui2.ui_aa0c515b') ?> <span class="req">*</span></label>
              <input class="ainput" id="rg-email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>" placeholder="you@example.com" required />
              <?php if ($fieldErr($errors, 'email') !== ''): ?><p class="aerr"><?= e($fieldErr($errors, 'email')) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="alabel" for="rg-code"><?= \App\Core\__('ui2.ui_4b8147ef') ?> <span class="req">*</span></label>
              <div style="display:flex;gap:8px">
                <input class="ainput" id="rg-code" type="text" name="email_code" value="<?= e($old['email_code'] ?? '') ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_74fa0bbe')) ?>" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required style="flex:1" />
                <button class="btn btn--outline" type="button" id="rg-send-code" style="white-space:nowrap"><?= \App\Core\__('ui2.ui_607ea504') ?></button>
              </div>
              <?php if ($fieldErr($errors, 'email_code') !== ''): ?><p class="aerr"><?= e($fieldErr($errors, 'email_code')) ?></p><?php endif; ?>
              <p class="aerr" id="rg-code-msg" style="display:none"></p>
            </div>
            <p class="ahint"><?= \App\Core\__('ui2.ui_eed0edfc') ?></p>
          </div>

          <div class="astep" data-step="2"<?= $startStep === 2 ? '' : ' hidden' ?>>
            <div>
              <label class="alabel" for="rg-pwd"><?= \App\Core\__('ui2.ui_d32328c7') ?> <span class="req">*</span></label>
              <input class="ainput" id="rg-pwd" type="password" name="password" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_44e25d58')) ?>" required />
              <?php if ($fieldErr($errors, 'password') !== ''): ?><p class="aerr"><?= e($fieldErr($errors, 'password')) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="alabel" for="rg-pwd2"><?= \App\Core\__('ui2.ui_8de3daa8') ?> <span class="req">*</span></label>
              <input class="ainput" id="rg-pwd2" type="password" name="password_confirmation" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_44fbd1c5')) ?>" required />
            </div>
            <div>
              <label class="alabel"><?= \App\Core\__('ui2.ui_9f5f863f') ?> <span class="req">*</span></label>
              <?= View::partial('mc_captcha', ['captchaErr' => $fieldErr($errors, 'captcha_token')]) ?>
            </div>
            <p class="ahint"><?= \App\Core\__('ui2.ui_83de4074') ?></p>
          </div>

          <div class="astep__nav">
            <button class="btn btn--outline btn--lg" type="button" data-back<?= $startStep === 1 ? ' hidden' : '' ?>><?= \App\Core\__('ui2.ui_8e68d375') ?></button>
            <button class="btn btn--primary btn--lg" type="button" data-next<?= $startStep === 2 ? ' hidden' : '' ?>><?= \App\Core\__('ui2.ui_2e1bcf18') ?></button>
            <button class="btn btn--primary btn--lg" type="submit" data-submit<?= $startStep === 2 ? '' : ' hidden' ?>><?= \App\Core\__('ui2.ui_8ffd8ee4') ?></button>
          </div>
          <p class="aerr" id="rg-submit-msg" style="display:none;margin:8px 0 0"></p>
        </form>
        <div class="authfoot"><?= \App\Core\__('ui2.ui_0c3562e4') ?><a href="<?= url('/login' . $authQuery) ?>"><?= \App\Core\__('auth.go_login') ?></a></div>
      </div>
    </div>
  </div>
</section>
<?php
View::pushScript(<<<'HTML'
<script>
(function(){
  // 采集浏览器指纹（仅用于反作弊多开判定，随注册表单一并提交）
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
    // canvas 指纹：绘制图文后取内容散列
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
    // WebGL 显卡渲染器
    try {
      var g = document.createElement('canvas').getContext('webgl');
      var ext = g && g.getExtension('WEBGL_debug_renderer_info');
      if (ext) { fp.webgl = String(g.getParameter(ext.UNMASKED_RENDERER_WEBGL) || '').slice(0, 120); }
    } catch (e) {}
    var el = document.getElementById('reg-fp');
    if (el) { el.value = JSON.stringify(fp); }
  } catch (e) {}
})();
</script>
<script>
(function(){
  var form = document.querySelector('.aform[data-start-step]');
  if (!form) return;
  var steps = [].slice.call(form.querySelectorAll('.astep'));
  var dots  = [].slice.call(document.querySelectorAll('.steps__i'));
  var back  = form.querySelector('[data-back]');
  var next  = form.querySelector('[data-next]');
  var send  = form.querySelector('[data-submit]');
  var robot = form.querySelector('[data-mc-captcha]');
  var user  = form.querySelector('[name="username"]');
  var mail  = form.querySelector('[name="email"]');
  var pwd   = form.querySelector('[name="password"]');
  var pwd2  = form.querySelector('[name="password_confirmation"]');
  var code  = form.querySelector('[name="email_code"]');
  var sendBtn = document.getElementById('rg-send-code');
  var codeMsg = document.getElementById('rg-code-msg');
  var cur   = parseInt(form.getAttribute('data-start-step'), 10) === 2 ? 2 : 1;

  function verified(){ return !!(robot && robot.classList.contains('is-ok')); }
  var submitMsg = document.getElementById('rg-submit-msg');
  var LBL = JSON.parse(form.getAttribute('data-lbl') || '{}');
  function missing(){
    var m = [];
    if (user.value.trim() === '') m.push(LBL.user);
    if (mail.value.trim() === '') m.push(LBL.mail);
    if (code.value.trim() === '') m.push(LBL.code);
    if (pwd.value === '') m.push(LBL.pwd);
    if (pwd2.value === '') m.push(LBL.pwd2);
    if (!verified()) m.push(LBL.robot);
    return m;
  }
  function refresh(){
    var m = missing();
    send.classList.toggle('is-wait', m.length > 0);
    send.style.opacity = m.length ? '.55' : '';
    send.style.cursor = m.length ? 'not-allowed' : '';
    send.dataset.missing = m.join(' / ');
    if (m.length === 0 && submitMsg) submitMsg.style.display = 'none';
  }
  send.addEventListener('click', function(e){
    if (send.classList.contains('is-wait')) {
      e.preventDefault();
      if (submitMsg) { submitMsg.textContent = (LBL.complete || '') + send.dataset.missing; submitMsg.style.display = 'block'; }
    }
  });
  function go(n){
    if (n === 2 && (user.value.trim() === '' || mail.value.trim() === '')) { return; }
    cur = Math.min(Math.max(n, 1), steps.length);
    steps.forEach(function(s){ s.hidden = (+s.dataset.step !== cur); });
    dots.forEach(function(d){ d.classList.toggle('on', +d.dataset.n <= cur); });
    back.hidden = cur === 1;
    next.hidden = cur === steps.length;
    send.hidden = cur !== steps.length;
    refresh();
  }
  next.addEventListener('click', function(){ go(cur + 1); });
  back.addEventListener('click', function(){ go(cur - 1); });
  [user, mail, code, pwd, pwd2].forEach(function(i){ i.addEventListener('input', refresh); });
  if (robot) {
    new MutationObserver(refresh).observe(robot, { attributes: true, attributeFilter: ['class'] });
  }
  var cdTimer = null;
  function showCodeMsg(t){ if(!codeMsg) return; codeMsg.textContent = t||''; codeMsg.style.display = t ? 'block' : 'none'; }
  function startCd(sec){ sendBtn.disabled = true; sendBtn.textContent = sec + 's 后重发'; cdTimer = setInterval(function(){ sec--; if(sec<=0){ clearInterval(cdTimer); sendBtn.disabled=false; sendBtn.textContent='重新获取验证码'; } else { sendBtn.textContent = sec + 's 后重发'; } }, 1000); }
  if (sendBtn) {
    sendBtn.addEventListener('click', function(){
      var email = mail.value.trim();
      showCodeMsg('');
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showCodeMsg('请先填写正确的邮箱地址'); return; }
      sendBtn.disabled = true; sendBtn.textContent = '发送中…';
      fetch('/register/send-code?email=' + encodeURIComponent(email)).then(function(r){ return r.json(); }).then(function(d){
        if (d && d.ok) { showCodeMsg('验证码已发送至 ' + email + '，10 分钟内有效'); startCd(60); }
        else {
          var map = { rate_limited: '操作过于频繁，请稍后再试', region_blocked: '当前网络所在地区不支持注册', invalid_email: '邮箱不存在或无法接收邮件，请检查后重试', disposable_email: '不支持临时邮箱注册', email_taken: '该邮箱已被注册', cooldown: '请求过于频繁，请稍后再试', send_failed: '发送失败，请稍后再试' };
          showCodeMsg((d && d.error && map[d.error]) || '发送失败，请稍后再试');
          sendBtn.disabled = false; sendBtn.textContent = '获取验证码';
        }
      }).catch(function(){ showCodeMsg('网络异常，请稍后再试'); sendBtn.disabled = false; sendBtn.textContent = '获取验证码'; });
    });
  }
  go(cur);
})();
</script>
HTML
);