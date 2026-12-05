<?php /** 催更申请 —— heiziyuan update-request.html 结构（1:1 布局）+ PHP 数据绑定 */
use function App\Core\{__, e, url, csrf_field, resource_url, price};

$r = $r ?? null;
$totalReq = $totalReq ?? 0;
$myReq = $myReq ?? null;
$canRequest = $canRequest ?? true;
$remainHours = $remainHours ?? 0;
$cooldownHours = $cooldownHours ?? 24;
$recentRequests = $recentRequests ?? [];

if (!$r) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('resource.not_found')) . '</h3></div></div></section>';
    return;
}
$initial = mb_strtoupper(mb_substr((string)$r['title'], 0, 2, 'UTF-8'), 'UTF-8');

// 页面专属样式（heiziyuan update-request.html 页 <style> 原样迁移）

?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
    <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <a href="<?= url('/resources') ?>"><?= \App\Core\__('resource.market') ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <a href="<?= resource_url($r) ?>"><?= e($r['title']) ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span><?= \App\Core\__('ui2.ui_45149a98') ?></span>
  </nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('ui2.ui_45149a98') ?></h1>
      <p class="lead"><?= \App\Core\__('ui2.ui_1f0b528b') ?></p>
    </div>
  </div>
</div>

<div class="wrap">
  <div class="layout vf-rev">
    <div>
      <div class="pnl reveal">
        <div class="pnl__h">
          <h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_ef57d18a') ?></h3>
        </div>
        <div class="vf-rcard">
          <span class="vf-rcov">
            <?php if (!empty($r['cover_image'])): ?>
            <img src="<?= e(url('/' . ltrim($r['cover_image'], '/'))) ?>" alt="<?= e($r['title']) ?>" />
            <?php else: ?>
            <b><?= e($initial) ?></b>
            <?php endif; ?>
          </span>
          <div class="vf-rmain">
            <div class="vf-rtitle"><?= e($r['title']) ?> <span class="tag tag--soft">v<?= e($r['version']) ?></span><?php if (!empty($r['category_name'])): ?> <span class="tag tag--plat"><?= e($r['category_name']) ?></span><?php endif; ?></div>
            <div class="vf-rmeta"><?= \App\Core\__('resource.author_label') ?> <a href="<?= url('/member/' . (int)$r['user_id']) ?>"><?= e($r['author_name'] ?? '') ?></a> · <?= \App\Core\__('resource.price') ?> <span class="vf-price"><?= !empty($r['is_free']) ? __('common.free') : price((float)$r['price'], $r['currency'] ?? 'gold') ?></span> · <?= \App\Core\__('resource.sales') ?> <?= (int)($r['sales_count'] ?? 0) ?></div>
          </div>
        </div>
      </div>

      <div class="pnl reveal">
        <div class="pnl__h">
          <h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 14 14 4l6 6L10 20l-6-6Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m8 10 2 2M11 7l2 2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_f1449807') ?></h3>
        </div>
        <form method="post" action="<?= url('/resources/' . (int)$r['id'] . '/update-request') ?>">
          <?= csrf_field() ?>
          <div class="field">
            <label for="vf-target"><?= \App\Core\__('ui2.ui_6dc7b5f6') ?></label>
            <input class="input" id="vf-target" type="text" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_b22ce3ef')) ?>" />
          </div>
          <div class="field">
            <label for="vf-reason"><?= \App\Core\__('ui2.ui_2b0f7730') ?></label>
            <textarea class="vf-ta" id="vf-reason" name="message" rows="5" maxlength="500" placeholder="<?= e(__('resource.urge_reason_placeholder')) ?>"><?= e($myReq['message'] ?? '') ?></textarea>
          </div>
          <div class="field">
            <label class="check"><input type="checkbox" checked /> <?= \App\Core\__('ui2.ui_b03482a5') ?></label>
          </div>
          <p class="ahint"><?= \App\Core\__('ui2b.0128') ?><?= (int)$cooldownHours ?><?= \App\Core\__('ui2b.0050') ?><?php if ($myReq && !$canRequest): ?><?= \App\Core\__('ui2b.0196') ?><?= (int)$remainHours ?><?= \App\Core\__('ui2b.0049') ?><?php endif; ?><?= \App\Core\__('ui2b.0104') ?><?= (int)$totalReq ?><?= \App\Core\__('ui2b.0073') ?></p>
          <div class="vf-frow">
            <?php if ($canRequest): ?>
            <button class="btn btn--primary" type="submit"><?= \App\Core\__('ui2.ui_334e5d1d') ?></button>
            <?php else: ?>
            <span class="tag tag--hot"><?= \App\Core\__('ui2.ui_addb05a2') ?></span>
            <?php endif; ?>
            <a class="btn btn--outline" href="<?= resource_url($r) ?>"><?= \App\Core\__('ui2.ui_7ef68b35') ?></a>
          </div>
        </form>
      </div>
    </div>

    <aside class="side">
      <div class="panel reveal">
        <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.9"/><path d="M12 8h.01M11.6 11.6h.8v4.4h.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_18b92395') ?></div>
        <ul class="vf-tips">
          <li><?= \App\Core\__('ui2.ui_5f19c273') ?></li>
          <li><?= \App\Core\__('ui2.ui_3d423686') ?></li>
          <li><?= \App\Core\__('ui2.ui_e8309a69') ?></li>
        </ul>
      </div>

      <div class="panel reveal">
        <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_429a922e') ?></div>
        <?php if (empty($recentRequests)): ?>
        <p class="ahint" style="margin:0"><?= \App\Core\__('ui2.ui_4926e03f') ?></p>
        <?php else: ?>
        <div class="feed">
          <?php foreach ($recentRequests as $req): ?>
          <div class="fitem">
            <span class="fitem__i" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span>
            <div class="fitem__b">
              <b><?= e($req['username'] ?? __('common.unknown')) ?></b>
              <p><?= !empty($req['message']) ? e($req['message']) : \App\Core\__('ui2c.0157') ?></p>
              <em><?= e(date('Y-m-d H:i', strtotime($req['created_at']))) ?></em>
            </div>
            <div class="fitem__r"><span class="tag tag--gold"><?= \App\Core\__('ui2.ui_5e011020') ?></span></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</div>
</section>
