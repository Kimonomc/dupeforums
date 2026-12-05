<?php /** 重置密码 —— 设置新密码 */
use function App\Core\{e, url, csrf_field};
$errors = $errors ?? [];
$token = $token ?? '';
$valid = $valid ?? false;
$email = $email ?? '';
$fieldErr = static function (array $errors, string $key): string {
    return !empty($errors[$key]) ? (string)$errors[$key][0] : '';
};
?>
<section class="page">
  <div class="wrap">
    <div class="authwrap reveal">
      <div class="authbrand">
        <span class="lb">DupeForums</span>
        <h2><?= \App\Core\__('ui2.ui_cb2c0fb6') ?><br><?= \App\Core\__('ui2.ui_a5c902cf') ?></h2>
        <p><?= \App\Core\__('ui2.ui_0f86fecf') ?></p>
        <ul class="authfeat">
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_1bf843b2') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f9f82f5d') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_e8a88e0a') ?></li>
        </ul>
      </div>
      <div class="authform">
        <?php if (!$valid): ?>
          <h1><?= \App\Core\__('ui2.ui_2e656ed8') ?></h1>
          <p class="sub"><?= \App\Core\__('ui2.ui_cdd17450') ?></p>
          <div class="aform">
            <p style="font-size:.86rem;color:var(--dim);line-height:1.8;margin:0;">
              <?= \App\Core\__('ui2.ui_35e26c1b') ?>
            </p>
            <a class="btn btn--primary btn--lg" href="<?= url('/forgot-password') ?>" style="justify-content:center;"><?= \App\Core\__('ui2.ui_56321532') ?></a>
            <p style="font-size:.82rem;color:var(--dim);margin:0;text-align:center;">
              <a href="<?= url('/login') ?>"><?= \App\Core\__('ui2.ui_0a487ba1') ?></a>
            </p>
          </div>
        <?php else: ?>
          <h1><?= \App\Core\__('ui2.ui_4218917e') ?></h1>
          <p class="sub"><?= \App\Core\__('ui2b.0158') ?><?= e($email) ?><?= \App\Core\__('ui2b.0083') ?></p>
          <form class="aform" method="post" action="<?= url('/reset-password') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>" />
            <div>
              <label class="alabel" for="rp-pwd"><?= \App\Core\__('ui2.ui_4cb50007') ?> <span class="req">*</span></label>
              <input class="ainput" id="rp-pwd" type="password" name="password" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_9916960c')) ?>" minlength="8" maxlength="64" required autofocus />
              <?php if ($fieldErr($errors, 'password') !== ''): ?><p class="aerr"><?= e($fieldErr($errors, 'password')) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="alabel" for="rp-pwd2"><?= \App\Core\__('ui2.ui_c3d8d5fe') ?> <span class="req">*</span></label>
              <input class="ainput" id="rp-pwd2" type="password" name="password_confirmation" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_c8dc5bd1')) ?>" minlength="8" maxlength="64" required />
            </div>
            <button class="btn btn--primary btn--lg" type="submit"><?= \App\Core\__('ui2.ui_273a71eb') ?></button>
            <p style="font-size:.82rem;color:var(--dim);margin:0;text-align:center;">
              <a href="<?= url('/login') ?>"><?= \App\Core\__('ui2.ui_0a487ba1') ?></a>
            </p>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
