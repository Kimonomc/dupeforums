<?php /** 资源详情 —— heiziyuan resource.html 结构（1:1 布局）+ PHP 数据绑定 */
use App\Core\Auth;
use App\Core\View;
use App\Services\MinecraftVersionService;
use App\Services\FreeResourceQuotaService;
use function App\Core\{__, e, url, csrf_field, money, iron, price, time_ago, sanitize_html, render_hide_content};
$r = $r ?? null;
$repliesByReview = $repliesByReview ?? [];
$tags = $tags ?? [];
$versions = $versions ?? [];
$reviews = $reviews ?? [];
$isPurchased = $isPurchased ?? false;
$hasAccess = $hasAccess ?? false;
$accessExpired = $accessExpired ?? false;
$myReview = $myReview ?? null;
$related = $related ?? [];
$me = Auth::user();
$isAuthor = $me && $r && $me['id'] == $r['user_id'];

$mcEditionLabel = ['java' => __('resource.java_edition'), 'bedrock' => __('resource.bedrock_edition')];
$mcEdition = $r['mc_edition'] ?? null;
$mcVersionList = MinecraftVersionService::compactVersions($r['mc_version'] ?? null, $mcEdition);
$mcPlatformList = MinecraftVersionService::decodeVersions($r['mc_platform'] ?? null);
$hasMcInfo = $r && (!empty($r['mc_edition']) || !empty($mcVersionList) || !empty($mcPlatformList));

$dur = (int)($r['license_duration'] ?? 30);
$currency = $r['currency'] ?? 'gold';

// 分享文本：优先用简介（brief），否则取描述正文摘要
$shareText = trim(strip_tags((string)($r['brief'] ?? '')));
if ($shareText === '') {
    $shareText = trim(strip_tags((string)($r['description'] ?? '')));
}
$shareText = preg_replace('/\s+/u', ' ', $shareText);
if (mb_strlen($shareText, 'UTF-8') > 150) {
    $shareText = mb_substr($shareText, 0, 150, 'UTF-8') . '…';
}

// 分享链接：优先使用规范 slug 形式（/resources/{slug}.{id}），避免重定向且与 og:url 一致
$shareSlug = trim((string)($r['slug'] ?? ''));
$shareUrl = url('/resources/' . ($shareSlug !== '' ? $shareSlug . '.' : '') . (int)$r['id']);

// 页面专属样式（heiziyuan resource.html 页 <style> 原样迁移）


if (!$r) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('resource.not_found')) . '</h3></div></div></section>';
    return;
}

// 状态标签映射（.bstats 状态列）
$statusMap = [
    'approved' => ['tag--mint', __('resource.listed')],
    'pending'  => ['tag--soft', __('resource.pending_review')],
    'draft'    => ['tag--soft', __('resource.draft')],
    'rejected' => ['tag--hot', __('resource.rejected')],
    'delisted' => ['tag--hot', __('resource.delisted')],
];
$st = $statusMap[$r['status']] ?? ['tag--soft', $r['status']];

// ==================== 购买卡（桌面侧栏） ====================
ob_start();
?>
  <div class="bprice"><?= $r['is_free'] ? e(__('common.free')) : price((float)$r['price'], $currency) ?></div>
  <p class="bnote"><?= $r['is_free'] ? \App\Core\__('ui2c.0051') : (($currency === 'iron' ? __('resource.iron') : __('resource.gold')) . \App\Core\__('ui2c.0208') . ($dur > 0 ? $dur . \App\Core\__('ui2c.0014') : \App\Core\__('ui2c.0249'))) ?></p>

  <?php if ($isAuthor): ?>
    <a class="btn btn--primary" href="<?= url('/resources/' . $r['id'] . '/edit') ?>" style="display:flex;width:100%;margin-top:14px"><?= \App\Core\__('resource.continue_edit') ?></a>
    <?php if ($r['file_path']): ?>
    <a class="btn btn--ghost" href="<?= url('/resources/' . $r['id'] . '/download') ?>" style="display:flex;width:100%;margin-top:4px"><?= \App\Core\__('resource.download_resource') ?></a>
    <?php endif; ?>
  <?php elseif ($isPurchased && $hasAccess): ?>
    <?php if ($r['file_path']): ?>
    <a class="btn btn--primary" href="<?= url('/resources/' . $r['id'] . '/download') ?>" style="display:flex;width:100%;margin-top:14px"><?= \App\Core\__('resource.download_resource') ?></a>
    <?php else: ?>
    <p class="bnote" style="color:var(--mint);font-weight:600"><?= \App\Core\__('resource.owned') ?></p>
    <?php endif; ?>
  <?php elseif ($isPurchased && $accessExpired): ?>
    <a class="btn btn--primary" href="<?= url('/resources/' . $r['id'] . '/buy') ?>" style="display:flex;width:100%;margin-top:14px"><?= \App\Core\__('resource.rebuy') ?></a>
    <p class="bnote"><?= \App\Core\__('resource.access_expired_desc') ?></p>
  <?php elseif ($me): ?>
    <a class="btn btn--primary" href="<?= url('/resources/' . $r['id'] . '/buy') ?>" style="display:flex;width:100%;margin-top:14px"><?= $r['is_free'] ? __('resource.get_free') : __('resource.buy_now') ?></a>
    <?php if ($r['is_free']): ?>
    <?php $fq = FreeResourceQuotaService::summary((int)$me['id']); if ($fq['limited']): ?>
    <p class="bnote" style="<?= $fq['left'] <= 0 ? 'color:var(--hot);font-weight:600' : '' ?>"><?= $fq['left'] <= 0
      ? e(__('resource.free_quota_empty', ['limit' => $fq['limit'], 'time' => $fq['next_text']]))
      : e(__('resource.free_quota_left', ['left' => $fq['left'], 'limit' => $fq['limit']])) ?></p>
    <?php endif; ?>
    <?php endif; ?>
    <?php if (!$r['is_free']): ?>
    <p class="bnote"><?= $currency === 'iron' ? __('resource.iron_balance') : __('resource.wallet_balance') ?>: <?= $currency === 'iron' ? iron((int)$me['iron_balance']) : money($me['balance']) ?></p>
    <?php endif; ?>
  <?php else: ?>
    <a class="btn btn--primary" href="<?= url('/login') ?>" style="display:flex;width:100%;margin-top:14px"><?= \App\Core\__('resource.login_to') ?> <?= $r['is_free'] ? __('resource.get') : __('resource.buy') ?></a>
  <?php endif; ?>

  <?php if (!$isAuthor): ?>
  <a class="btn btn--outline" data-urge="1" href="<?= url('/resources/' . (int)$r['id'] . '/update-request') ?>" style="display:flex;width:100%;margin-top:8px">
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    <?= \App\Core\__('resource.urge_update') ?>
  </a>
  <?php endif; ?>

  <?php if (!$r['is_free']): ?>
  <details class="lic">
    <summary><?= \App\Core\__('resource.access_validity') ?> <b><?= $dur > 0 ? $dur . ' ' . __('common.days') : __('resource.permanent') ?></b> <span class="q">?</span></summary>
    <div class="c"><?php if ($dur > 0): ?><b><?= $dur ?><?= \App\Core\__('common.days') ?></b><?= \App\Core\__('resource.access_validity_desc') ?><?php else: ?><?= \App\Core\__('resource.permanent_desc') ?><?php endif; ?></div>
  </details>
  <details class="lic">
    <summary><?= \App\Core\__('resource.usage_agreement') ?> <b>DupeForums EULA</b> <span class="q">?</span></summary>
    <div class="c"><?php if ($dur > 0): ?><b>DupeForums EULA</b><?= \App\Core\__('resource.usage_agreement_desc') ?><?php else: ?><?= \App\Core\__('resource.eula_note') ?><?php endif; ?></div>
  </details>
  <?php endif; ?>

  <div class="bstats">
    <div><span><?= \App\Core\__('resource.version') ?></span><b>v<?= e($r['version']) ?></b></div>
    <div><span><?= \App\Core\__('resource.sales') ?></span><b><?= (int)$r['sales_count'] ?></b></div>
    <div><span><?= \App\Core\__('resource.rating') ?></span><b><?= e(number_format((float)$r['rating_avg'], 1)) ?> (<?= (int)$r['rating_count'] ?>)</b></div>
    <div><span><?= \App\Core\__('resource.status') ?></span><span class="tag <?= e($st[0]) ?>"><?= e($st[1]) ?></span></div>
  </div>

  <div class="blinks">
    <a href="<?= url('/resources/' . $r['id'] . '/dmca') ?>"><?= \App\Core\__('resource.dmca_report') ?></a>
    <?php if ($me): ?><span>·</span><a href="#" onclick="document.getElementById('reportFormSide').style.display='block';return false;"><?= \App\Core\__('resource.report') ?></a><?php endif; ?>
  </div>
  <?php if ($me): ?>
  <div id="reportFormSide" style="display:none;margin-top:10px">
    <form method="post" action="<?= url('/moderation/report') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="item_type" value="resource">
      <input type="hidden" name="item_id" value="<?= (int)$r['id'] ?>">
      <div class="field"><input class="input" type="text" name="reason" placeholder="<?= \App\Core\__('resource.report_reason') ?>" required></div>
      <button class="btn btn--outline btn--sm" type="submit"><?= \App\Core\__('resource.submit_report') ?></button>
    </form>
  </div>
  <?php endif; ?>
<?php
$buyCardContent = ob_get_clean();
?>
<?php if ($r && $r['status'] === 'draft' && $isAuthor): ?>
<div class="wrap">
<div class="draft-banner" style="background:linear-gradient(135deg,#ff9800,#ff5722);color:#fff;padding:12px 20px;text-align:center;font-weight:bold;margin:20px auto 0;border-radius:8px">
  ⚠️ <?= \App\Core\__('resource.draft_preview') ?>
  <a href="<?= url('/resources/' . (int)$r['id'] . '/edit') ?>" class="btn btn--sm" style="background:#fff;color:#ff5722;margin-left:12px"><?= \App\Core\__('resource.continue_edit') ?></a>
  <form method="post" action="<?= url('/resources/' . (int)$r['id'] . '/republish') ?>" style="display:inline;margin-left:8px">
    <?= csrf_field() ?>
    <button class="btn btn--sm" style="background:#fff;color:#ff5722"><?= \App\Core\__('resource.republish') ?></button>
  </form>
</div>
</div>
<?php endif; ?>

<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/resources') ?>"><?= \App\Core\__('resource.market') ?></a>
      <?php if (!empty($r['category_name'])): ?>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/categories/' . e($r['category_slug'])) ?>"><?= e($r['category_name']) ?></a>
      <?php endif; ?>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= e($r['title']) ?></span>
    </nav>

    <div class="detailgrid">
      <!-- ============ 主栏 ============ -->
      <div class="detailmain">
        <article class="pnl reveal">
          <?php if (!empty($r['cover_image'])): ?>
          <figure class="dcover"><img src="<?= e(url('/' . ltrim($r['cover_image'], '/'))) ?>" alt="<?= e($r['title']) ?><?= \App\Core\__('ui2b.0086') ?>" /></figure>
          <?php endif; ?>

          <h1 class="dtitle"><span><?= e($r['title']) ?></span> <span class="dv">v<?= e($r['version']) ?></span>
            <button type="button" class="share-btn" data-share-title="<?= e($r['title']) ?>"
              data-share-text="<?= e($shareText) ?>"
              data-share-url="<?= e($shareUrl) ?>" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_fd89afe4')) ?>">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M12 16V4m0 0-4 4m4-4 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_fd89afe4') ?>
            </button>
          </h1>
          <?php if (!empty($r['brief'])): ?>
          <div class="dbrief"><p><?= e($r['brief']) ?></p></div>
          <?php endif; ?>
          <p class="dmeta">
            <?php if (!empty($r['category_name'])): ?><?= \App\Core\__('resource.category_label') ?> <a href="<?= url('/categories/' . e($r['category_slug'])) ?>"><?= e($r['category_name']) ?></a> · <?php endif; ?>
            <?= \App\Core\__('resource.uploaded_by', ['name' => '<a href="' . e(url('/member/' . $r['user_id'])) . '">' . e($r['author_name']) . '</a>']) ?>
          </p>
          <p class="dmeta"><?= \App\Core\__('resource.published_at') ?> <?= time_ago($r['created_at']) ?> · <?= \App\Core\__('resource.sales') ?> <?= (int)$r['sales_count'] ?> · <?= \App\Core\__('resource.rating') ?> <?= e(number_format((float)$r['rating_avg'], 1)) ?> (<?= (int)$r['rating_count'] ?>)</p>

          <?php if ($hasMcInfo): ?>
          <div class="mccompat">
            <b><?= \App\Core\__('resource.mc_compat') ?></b>
            <?php if (!empty($r['mc_edition'])): ?><span class="tag <?= $mcEdition === 'bedrock' ? 'tag--bedrock' : 'tag--java' ?>"><?= e($mcEditionLabel[$r['mc_edition']] ?? $r['mc_edition']) ?></span><?php endif; ?>
            <?php foreach ($mcVersionList as $mv): ?><span class="tag tag--soft">MC <?= e($mv) ?></span><?php endforeach; ?>
            <?php foreach ($mcPlatformList as $mp): ?><span class="tag tag--plat"><?= e(MinecraftVersionService::platformName($mp)) ?></span><?php endforeach; ?>
          </div>
          <?php endif; ?>

          <?php if (!empty($tags)): ?>
          <p style="margin:12px 0 0"><?php foreach ($tags as $t): ?><a href="<?= url('/resources?tag=' . e($t['slug'])) ?>" class="tag"><?= e($t['name']) ?></a><?php endforeach; ?></p>
          <?php endif; ?>

          <h2 class="dsect"><?= \App\Core\__('resource.description_tab') ?></h2>
          <div class="rich rich-content"><?= render_hide_content(sanitize_html($r['description'])) ?></div>
        </article>

        <?php if ($isAuthor || Auth::isAdmin()): ?>
        <section class="pnl reveal">
          <div class="pnl__h">
            <h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_56f6f745') ?></h3>
            <span class="sp"><span class="tag <?= e($st[0]) ?>"><?= e($st[1]) ?></span></span>
          </div>
          <div style="display:flex;gap:9px;flex-wrap:wrap">
            <a href="<?= url('/resources/' . $r['id'] . '/edit') ?>" class="btn btn--outline btn--sm"><?= \App\Core\__('common.edit') ?></a>
            <a href="<?= url('/resources/' . $r['id'] . '/versions') ?>" class="btn btn--outline btn--sm"><?= \App\Core\__('resource.versions_tab') ?></a>
            <?php if ($r['status'] !== 'draft'): ?>
            <form method="post" action="<?= url('/resources/' . $r['id'] . '/delete') ?>" style="display:inline" onsubmit="return confirm('<?= \App\Core\__('resource.confirm_delist') ?>')">
              <?= csrf_field() ?>
              <button class="btn btn--danger btn--sm"><?= \App\Core\__('resource.delist') ?></button>
            </form>
            <?php else: ?>
            <form method="post" action="<?= url('/resources/' . $r['id'] . '/destroy') ?>" style="display:inline" onsubmit="return confirm('<?= \App\Core\__('resource.confirm_delete_draft') ?>')">
              <?= csrf_field() ?>
              <button class="btn btn--danger btn--sm"><?= \App\Core\__('resource.delete_draft') ?></button>
            </form>
            <?php endif; ?>
          </div>

          <details style="margin-top:14px">
            <summary><b><?= \App\Core\__('resource.new_version') ?></b></summary>
            <form method="post" action="<?= url('/resources/' . $r['id'] . '/new-version') ?>" enctype="multipart/form-data" style="margin-top:12px">
              <?= csrf_field() ?>
              <div class="field"><label><?= \App\Core\__('resource.version_number') ?></label><input class="input" type="text" name="version" placeholder="<?= \App\Core\__('resource.version_placeholder') ?>" required></div>
              <div class="field"><label><?= \App\Core\__('resource.changelog') ?></label><textarea name="changelog" rows="3" style="width:100%;padding:10px 12px;border-radius:11px;border:1px solid var(--line);background:var(--paper);color:var(--ink);font-family:inherit;font-size:.84rem;resize:vertical"></textarea></div>
              <div class="field"><label><?= \App\Core\__('resource.resource_file') ?></label><input type="file" name="file" required></div>
              <button class="btn btn--primary"><?= \App\Core\__('resource.publish_version') ?></button>
            </form>
          </details>
        </section>
        <?php endif; ?>

        <!-- 版本历史 -->
        <?php if (!empty($versions)): ?>
        <section class="pnl reveal">
          <div class="pnl__h">
            <h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v18M5 8h14M5 16h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('resource.versions_tab') ?></h3>
            <span class="sp"><a style="color:var(--brand)" href="<?= url('/resources/' . $r['id'] . '/versions') ?>"><?= \App\Core\__('ui2.ui_1d8a0d8f') ?></a></span>
          </div>
          <?php foreach ($versions as $i => $v): ?>
          <div class="vrow">
            <div>
              <div class="vno">v<?= e($v['version']) ?></div>
              <div class="vnote"><?= $i === 0 ? \App\Core\__('ui2c.0152') : '' ?><?= time_ago($v['created_at']) ?> · <?= \App\Core\__('resource.changelog') ?>：<?= !empty($v['changelog']) ? e($v['changelog']) : '—' ?></div>
            </div>
            <?php if (($isAuthor || ($isPurchased && $hasAccess)) && $r['file_path']): ?>
            <a class="btn btn--outline btn--sm" href="<?= url('/resources/' . $r['id'] . '/download-version/' . $v['id']) ?>"><?= \App\Core\__('common.download') ?></a>
            <?php else: ?>
            <span class="vneed"><?= \App\Core\__('ui2.ui_f9c4b315') ?></span>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- 评论 -->
        <section class="pnl reveal" id="reviews">
          <div class="pnl__h">
            <h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('resource.review_tab') ?></h3>
            <span class="sp"><?= count($reviews) ?></span>
          </div>

          <?php if ($me && $isPurchased && !$myReview): ?>
          <form method="post" action="<?= url('/resources/' . $r['id'] . '/reviews') ?>" style="margin-bottom:16px">
            <?= csrf_field() ?>
            <div class="field">
              <label><?= \App\Core\__('resource.rating_label') ?></label>
              <select class="select" name="rating">
                <option value="5">★★★★★ <?= \App\Core\__('resource.5star') ?></option>
                <option value="4">★★★★ <?= \App\Core\__('resource.4star') ?></option>
                <option value="3">★★★ <?= \App\Core\__('resource.3star') ?></option>
                <option value="2">★★ <?= \App\Core\__('resource.2star') ?></option>
                <option value="1">★ <?= \App\Core\__('resource.1star') ?></option>
              </select>
            </div>
            <div class="field">
              <label><?= \App\Core\__('resource.review_label') ?></label>
              <textarea name="comment" rows="3" placeholder="<?= \App\Core\__('resource.review_placeholder') ?>" style="width:100%;padding:10px 12px;border-radius:11px;border:1px solid var(--line);background:var(--paper);color:var(--ink);font-family:inherit;font-size:.84rem;resize:vertical"></textarea>
            </div>
            <?php if ($captchaRequired ?? false): ?>
            <div class="field">
              <label><?= \App\Core\__('auth.captcha') ?></label>
              <button type="button" class="btn btn--outline btn--sm mc-captcha-trigger" data-mc-captcha><?= \App\Core\__('auth.captcha_btn') ?></button>
              <input type="hidden" name="captcha_token" value="">
              <p class="hint"><?= \App\Core\__('auth.captcha_required') ?></p>
            </div>
            <?php endif; ?>
            <button class="btn btn--primary"><?= \App\Core\__('resource.post_review') ?></button>
          </form>
          <?php elseif ($me && !$isPurchased): ?>
          <p style="margin:0 0 10px;font-size:.82rem;color:var(--dim)"><?= \App\Core\__('resource.buy_to_review') ?></p>
          <?php elseif (!$me): ?>
          <p style="margin:0 0 10px;font-size:.82rem;color:var(--dim)"><?= \App\Core\__('ui2.ui_33b6d6da') ?></p>
          <?php endif; ?>

          <?php if (empty($reviews)): ?>
          <p style="margin:0;font-size:.88rem;color:var(--faint)"><?= \App\Core\__('resource.no_reviews') ?></p>
          <?php else: foreach ($reviews as $rv):
              $canEditReview = $me && ((int)$rv['user_id'] === (int)$me['id'] || Auth::isAdmin());
              $rvReplies = $repliesByReview[(int)$rv['id']] ?? [];
              $canReplyReview = $me && ((int)$r['user_id'] === (int)$me['id'] || $isPurchased || Auth::isAdmin());
          ?>
          <div class="dreview" id="review-<?= (int)$rv['id'] ?>">
            <p style="margin:0;display:flex;align-items:center;gap:9px;flex-wrap:wrap">
              <?php if (!empty($rv['avatar'])): ?>
              <img class="av" src="<?= e(url('/' . ltrim($rv['avatar'], '/'))) ?>" alt="<?= e($rv['username']) ?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover" />
              <?php else: ?>
              <img class="av" src="<?= e(url('/uploads/avatars/default.png')) ?>" alt="<?= e($rv['username']) ?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover" />
              <?php endif; ?>
              <b><?= e($rv['username']) ?></b>
              <span class="rate" aria-label="<?= (int)$rv['rating'] ?><?= \App\Core\__('ui2b.0059') ?>"><?php for ($s = 0; $s < (int)$rv['rating']; $s++): ?><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z"/></svg><?php endfor; ?></span>
              <span style="font-size:.75rem;color:var(--faint)"><?= time_ago($rv['created_at']) ?></span>
              <?php if ($canEditReview): ?>
              <span style="margin-left:auto;display:inline-flex;gap:10px">
                <a href="#" class="small" onclick="document.getElementById('editReview<?= (int)$rv['id'] ?>').style.display='block';return false;"><?= \App\Core\__('common.edit') ?></a>
                <form method="post" action="<?= url('/reviews/' . (int)$rv['id'] . '/delete') ?>" style="display:inline" onsubmit="return confirm('<?= \App\Core\__('resource.confirm_delete_review') ?>')">
                  <?= csrf_field() ?>
                  <button type="submit" style="background:none;border:none;color:var(--hot);cursor:pointer;padding:0;font-size:.78rem"><?= \App\Core\__('common.delete') ?></button>
                </form>
              </span>
              <?php endif; ?>
            </p>
            <p style="margin:7px 0 0;font-size:.86rem;color:var(--ink-2)"><?= e($rv['comment'] ?: __('resource.no_review_text')) ?></p>
            <?php if ($canEditReview): ?>
            <div id="editReview<?= (int)$rv['id'] ?>" style="display:none;margin-top:10px">
              <form method="post" action="<?= url('/reviews/' . (int)$rv['id'] . '/edit') ?>">
                <?= csrf_field() ?>
                <div class="field">
                  <textarea name="comment" rows="3" required style="width:100%;padding:10px 12px;border-radius:11px;border:1px solid var(--line);background:var(--paper);color:var(--ink);font-family:inherit;font-size:.84rem;resize:vertical"><?= e($rv['comment']) ?></textarea>
                </div>
                <button type="submit" class="btn btn--primary btn--sm"><?= \App\Core\__('common.save') ?></button>
                <a href="#" onclick="document.getElementById('editReview<?= (int)$rv['id'] ?>').style.display='none';return false;" class="btn btn--outline btn--sm"><?= \App\Core\__('common.cancel') ?></a>
              </form>
            </div>
            <?php endif; ?>

            <?php if (!empty($rvReplies) || $canReplyReview): ?>
            <div class="dreplies">
              <?php foreach ($rvReplies as $rep): ?>
              <div class="dreply">
                <div class="dreply__h">
                  <b><?= e($rep['username']) ?></b>
                  <?php if ((int)$rep['user_id'] === (int)$r['user_id']): ?><span class="dreply__tag"><?= \App\Core\__('ui2.ui_f38ee499') ?></span><?php elseif (($rep['role'] ?? '') === 'admin'): ?><span class="dreply__tag"><?= \App\Core\__('ui2.ui_525d3939') ?></span><?php else: ?><span class="dreply__tag" style="color:var(--dim);background:var(--paper-2)"><?= \App\Core\__('ui2.ui_e076f2af') ?></span><?php endif; ?>
                  <span><?= time_ago($rep['created_at']) ?></span>
                </div>
                <p class="dreply__c"><?= e($rep['content']) ?></p>
              </div>
              <?php endforeach; ?>
              <?php if ($canReplyReview): ?>
              <form method="post" action="<?= url('/reviews/' . (int)$rv['id'] . '/reply') ?>" class="dreply__form">
                <?= csrf_field() ?>
                <textarea name="content" rows="2" maxlength="500" required placeholder="<?= ((int)$r['user_id'] === (int)$me['id']) ? '以作者身份回复这条评论…' : '以已购用户身份回复这条评论…' ?>"></textarea>
                <button class="btn btn--outline btn--sm"><?= \App\Core\__('ui2.ui_fa27cb88') ?></button>
              </form>
              <?php endif; ?>
            </div>
            <?php endif; ?>
          </div>
          <?php endforeach; endif; ?>
        </section>
      </div>

      <!-- ============ 侧栏：购买 / 下载 ============ -->
      <aside class="dside">
        <div class="pnl buycard reveal" style="position:sticky;top:86px">
          <?= $buyCardContent ?>
        </div>
      </aside>
    </div>

    <!-- 相关资源 -->
    <?php if (!empty($related)): ?>
    <header class="sechead reveal" style="margin-top:34px">
      <div>
        <h2 style="font-size:1.3rem"><?= \App\Core\__('resource.related') ?></h2>
        <p><?= \App\Core\__('resource.related_sub') ?></p>
      </div>
      <a class="more" href="<?= url('/resources') ?>"><?= \App\Core\__('ui2.ui_52063b1d') ?></a>
    </header>

    <div class="rgrid">
      <?php foreach ($related as $rl): ?>
        <?= View::partial('resource_card', ['r' => $rl]) ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?= View::partial('qq_group_modal') ?>
<script>
(function(){
  function toast(msg){
    var el=document.createElement('div');
    el.textContent=msg;
    el.style.cssText='position:fixed;left:50%;bottom:28px;transform:translateX(-50%);z-index:9999;background:#1f2937;color:#fff;padding:10px 18px;border-radius:999px;font-size:.85rem;box-shadow:0 8px 24px rgba(0,0,0,.25);opacity:0;transition:opacity .25s;pointer-events:none';
    document.body.appendChild(el);
    requestAnimationFrame(function(){el.style.opacity='1';});
    setTimeout(function(){el.style.opacity='0';setTimeout(function(){el.remove();},300);},2000);
  }
  function copyUrl(url){
    function fallback(){
      var t=document.createElement('textarea');
      t.value=url;t.style.cssText='position:fixed;opacity:0';
      document.body.appendChild(t);t.select();
      try{document.execCommand('copy');toast('链接已复制');}catch(e){toast('请手动复制链接');}
      document.body.removeChild(t);
    }
    if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(url).then(function(){toast('链接已复制');}).catch(fallback);}else{fallback();}
  }
  // 催更前置提示：先问「去 QQ 群」还是「跳过」
  function onUrgeClick(ev){
    var entry=ev.target.closest('[data-urge]');
    if(!entry)return;
    ev.preventDefault();
    var href=entry.getAttribute('href');
    if(window.dfQQModal){window.dfQQModal.open(href);}
    else if(href){location.href=href;}
  }
  document.addEventListener('click',onUrgeClick);
  if(typeof window.dfOnLeave==='function'){window.dfOnLeave(function(){document.removeEventListener('click',onUrgeClick);});}

  function onShareClick(ev){
    var btn=ev.target.closest('.share-btn');
    if(!btn)return;
    ev.preventDefault();
    var cleanUrl=btn.getAttribute('data-share-url')||location.href;
    var data={
      title:btn.getAttribute('data-share-title')||document.title,
      text:btn.getAttribute('data-share-text')||''
    };
    // 附上时间戳作为缓存版本参数：同一 URL 在 QQ/微信会命中缓存，
    // 每分享一次都换一个 URL 键，强制重抓，拿到「标题+简介+封面」的新卡片。
    // navigator.share 在微信内置浏览器通常不可用，会走 copyUrl 兜底，
    // 因此共享的必须是带时间戳的 URL，否则粘贴的是旧 URL，命中旧缓存卡片。
    var sep=(cleanUrl.indexOf('?')>=0?'&':'?');
    var shareUrl=cleanUrl+sep+'share='+Date.now();
    if(navigator.share){
      navigator.share({title:data.title,text:data.text,url:shareUrl})
        .then(function(){}).catch(function(){});
    }else{
      copyUrl(shareUrl);
    }
  }
  document.addEventListener('click',onShareClick);
  // 静默导航离场时移除该监听，避免多次进出详情页后重复触发分享
  if(typeof window.dfOnLeave==='function'){window.dfOnLeave(function(){document.removeEventListener('click',onShareClick);});}
})();
</script>
<script src="/js/upload-progress.js?v=1" data-df-reexec="1"></script>
