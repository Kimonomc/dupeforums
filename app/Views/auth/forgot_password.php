<?php /** 忘记密码 —— 申请重置邮件 */
use function App\Core\{e, url, csrf_field, __};
$errors = $errors ?? [];
$old = $old ?? [];
$sent = $sent ?? false;
$fieldErr = static function (array $errors, string $key): string {
    return !empty($errors[$key]) ? (string)$errors[$key][0] : '';
};
?>
<section class="page">
  <div class="wrap">
    <div class="authwrap reveal">
      <div class="authbrand">
        <span class="lb">DupeForums</span>
        <h2><?= \App\Core\__('ui2.ui_d29621d0') ?><br><?= \App\Core\__('ui2.ui_cb0c1643') ?></h2>
        <p><?= \App\Core\__('ui2.ui_c1ee8c38') ?></p>
        <ul class="authfeat">
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_1b12fe4c') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_8888b328') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_bcd774ea') ?></li>
        </ul>
      </div>
      <div class="authform">
        <?php if ($sent): ?>
          <h1><?= \App\Core\__('ui2.ui_c67edecf') ?></h1>
          <p class="sub"><?= \App\Core\__('ui2.ui_42f9d3c6') ?></p>
          <div class="aform">
            <p style="font-size:.86rem;color:var(--dim);line-height:1.8;margin:0;">
              <?= \App\Core\__('ui2.ui_25650df4') ?> <strong><?= \App\Core\__('ui2.ui_cf2f036b') ?></strong><?= \App\Core\__('ui2.ui_a3fb7e0a') ?>
            </p>
            <a class="btn btn--primary btn--lg" href="<?= url('/login') ?>" style="justify-content:center;"><?= \App\Core\__('ui2.ui_0a487ba1') ?></a>
            <p style="font-size:.82rem;color:var(--dim);margin:0;text-align:center;">
              <?= \App\Core\__('ui2.ui_55ca919f') ?><a href="<?= url('/forgot-password') ?>"><?= \App\Core\__('ui2.ui_33c38088') ?></a>
            </p>
          </div>
        <?php else: ?>
          <h1><?= \App\Core\__('ui2.ui_5d2569f3') ?></h1>
          <p class="sub"><?= \App\Core\__('ui2.ui_a5e3b2f0') ?></p>
          <form class="aform" method="post" action="<?= url('/forgot-password') ?>">
            <?= csrf_field() ?>
            <div>
              <label class="alabel" for="fp-email"><?= \App\Core\__('ui2.ui_3127ff72') ?> <span class="req">*</span></label>
              <input class="ainput" id="fp-email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>" placeholder="you@example.com" required autofocus />
              <?php if ($fieldErr($errors, 'email') !== ''): ?><p class="aerr"><?= e($fieldErr($errors, 'email')) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="alabel"><?= \App\Core\__('ui2.ui_9f5f863f') ?> <span class="req">*</span></label>
              <?= App\Core\View::partial('mc_captcha', ['captchaErr' => $fieldErr($errors, 'captcha_token')]) ?>
            </div>
            <button class="btn btn--primary btn--lg" type="submit"><?= \App\Core\__('ui2.ui_1ee026c9') ?></button>
            <p style="font-size:.82rem;color:var(--dim);margin:0;text-align:center;">
              <?= \App\Core\__('ui2.ui_4033a6f4') ?><a href="<?= url('/login') ?>"><?= \App\Core\__('ui2.ui_0a487ba1') ?></a>
            </p>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
