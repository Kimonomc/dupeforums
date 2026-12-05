<?php
/**
 * 合成验证码触发器
 * 与 heiziyuan 注册页的「我不是机器人」入口完全一致；
 * 交互逻辑由 /app.js 的 [data-mc-captcha] 处理（弹窗内不含任何按钮）。
 * 用法：放在 <form> 内，提交前需 data-mc-captcha 进入 is-ok 状态。
 */
use function App\Core\{e, __};
$captchaErr = $captchaErr ?? '';
?>
<button class="robot" type="button" data-mc-captcha>
  <span class="robot__t"><?= \App\Core\__('ui2.ui_d7ec2419') ?></span>
  <span class="robot__b"><?= \App\Core\__('ui2.ui_e3b142e3') ?></span>
</button>
<input type="hidden" name="captcha_token" value="" />
<?php if ($captchaErr !== ''): ?>
  <p class="aerr"><?= e($captchaErr) ?></p>
<?php endif; ?>