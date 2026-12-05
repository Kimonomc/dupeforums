<?php /** 外链跳转安全提示 —— heiziyuan redirect.html 结构 + PHP 数据绑定 */
use App\Core\View;
use function App\Core\{e, url, csrf_field, __};

$appName = env('APP_NAME') ?: 'DupeForums';

// 「返回上一页」目标：有同站来源页时直接链接回去（新标签打开外链的场景 history 无法回退）；
// 没有来源页时链接到首页，并由脚本在可回退时改用 history.back()。
$backTarget  = !empty($backUrl) ? $backUrl : url('/');
$backViaHistory = empty($backUrl);

// 页面专属样式（heiziyuan redirect.html 页 <style> 原样迁移）

?>
<section class="page">
  <div class="wrap">
    <div class="vf-wrap">
      <div class="vf-card reveal">
        <span class="vf-ico"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5 21.5 20h-19L12 3.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v4M12 17h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>
        <h1><?= \App\Core\__('ui2b.0127') ?><?= e($appName) ?></h1>
        <p><?= \App\Core\__('ui2b.0116') ?><?= e($appName) ?><?= \App\Core\__('ui2b.0008') ?></p>

        <div class="vf-url">
          <div class="lb"><?= \App\Core\__('ui2.ui_d2ed8214') ?></div>
          <div class="u"><?= e($targetUrl ?? '') ?></div>
        </div>
        <?php $safety = $safety ?? ['level' => 'unknown', 'label' => 'redirect.risk_unknown', 'reason' => 'redirect.risk_reason_unknown', 'params' => []]; ?>
        <p class="vf-src"><?= \App\Core\__('redirect.source_label') ?><?= e($domain ?? __('redirect.unknown_site')) ?><span
            class="vf-risk vf-risk--<?= e($safety['level']) ?>"><?= e(__($safety['label'], $safety['params'])) ?></span></p>
        <p class="vf-risk-note"><?= e(__($safety['reason'], $safety['params'])) ?></p>

        <ul class="vf-tips">
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_85050a4d') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2b.0109') ?><?= e($appName) ?><?= \App\Core\__('ui2b.0084') ?></li>
          <li><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_56b98311') ?></li>
        </ul>

        <div class="vf-acts">
          <?php /* 用链接而非表单 POST：站点 CSP 含 form-action 'self'，表单提交后 302 跳站外会被浏览器拦截 */ ?>
          <a class="btn btn--primary" rel="noopener" href="<?= e($confirmUrl ?? url('/redirect/confirm?url=' . rawurlencode((string)($targetUrl ?? '')))) ?>"><?= \App\Core\__('redirect.confirm_continue') ?></a>
          <?php /* 返回上一页：优先回到同站来源页（新标签打开时 history 无法回退）；无来源页时由脚本在可回退时改用 history.back() */ ?>
          <a class="btn btn--outline" id="vfBack" href="<?= e($backTarget) ?>" rel="noopener"><?= \App\Core\__('redirect.go_back') ?></a>
        </div>
        <p class="vf-auto"><?= \App\Core\__('ui2.ui_a3d1f17d') ?></p>
<?php if ($backViaHistory): ?>
<?php View::pushScript(<<<'JS'
<script>
(function () {
  var a = document.getElementById('vfBack');
  if (!a) return;
  a.addEventListener('click', function (ev) {
    if (window.history.length > 1) { ev.preventDefault(); window.history.back(); }
  });
})();
</script>
JS); ?>
<?php endif; ?>
      </div>
    </div>
  </div>
</section>