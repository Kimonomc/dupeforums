<?php
/**
 * 资源卡片（heiziyuan 组件）
 *   variant = card  → .rc   （用于 .rgrid 网格）
 *   variant = row   → .rrow （用于 .rlist 列表）
 * 数据来源：resources 表行 + author_name
 */
use App\Services\MinecraftVersionService;
use function App\Core\{__, e, url, price, resource_url, money, iron};

$r = $r ?? [];
$variant = $variant ?? 'card';
$reveal = $reveal ?? true;

$href = resource_url($r);
$currency = $r['currency'] ?? 'gold';
$isFree = !empty($r['is_free']);

$mcEdition = $r['mc_edition'] ?? null;
$mcVersionList = MinecraftVersionService::compactVersions($r['mc_version'] ?? null, $mcEdition);
$mcPlatformList = MinecraftVersionService::decodeVersions($r['mc_platform'] ?? null);

$cover = '';
if (!empty($r['cover_image'])) {
    $cover = url('/' . ltrim($r['cover_image'], '/'));
}
$title = (string)($r['title'] ?? '');
// 无封面时的占位字母（取标题首个词的首字母 / 前两位）
$initials = '';
if (preg_match_all('/[A-Za-z0-9]/', $title, $m) && !empty($m[0])) {
    $initials = strtoupper(implode('', array_slice($m[0], 0, 2)));
} elseif (mb_strlen($title) > 0) {
    $initials = mb_substr($title, 0, 2, 'UTF-8');
}
$author = (string)($r['author_name'] ?? __('common.unknown'));
$authorInitial = mb_strtoupper(mb_substr($author, 0, 1, 'UTF-8'), 'UTF-8');

$platTags = '';
foreach ($mcPlatformList as $mp) {
    $platTags .= '<span class="tag tag--plat">' . e(MinecraftVersionService::platformName($mp)) . '</span>';
}
$editionTag = $mcEdition === 'bedrock'
    ? '<span class="tag tag--bedrock">' . e(__('resource.bedrock_edition')) . '</span>'
    : ($mcEdition === 'java' ? '<span class="tag tag--java">Java</span>' : '');
$verText = !empty($mcVersionList) ? 'MC ' . e(implode(' / ', $mcVersionList)) : '';
$rate = number_format((float)($r['rating_avg'] ?? 0), 1) . ' (' . (int)($r['rating_count'] ?? 0) . ')';

if ($variant === 'row'):
?>
<a class="rrow<?= $reveal ? ' reveal' : '' ?>" href="<?= $href ?>">
  <div class="rres">
    <span class="rcover" style="position:relative">
      <?php if ($cover !== ''): ?>
        <img src="<?= e($cover) ?>" alt="<?= e($title) ?>" loading="lazy" />
      <?php else: ?>
        <span class="rc__ph"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg><b><?= e($initials) ?></b></span>
      <?php endif; ?>
    </span>
    <div class="rres__t">
      <b><?= e($title) ?></b>
      <em><?= !empty($r['brief']) ? e($r['brief']) : e(__('resource.no_summary')) ?></em>
      <div class="rres__m">
        <?= $editionTag ?>
        <?php if ($verText !== ''): ?><span class="ver"><?= $verText ?></span><?php endif; ?>
        <?= $platTags ?>
      </div>
    </div>
  </div>
  <div class="rmeta"><b>v<?= e($r['version'] ?? '-') ?></b><span><?= \App\Core\__('ui2.ui_c5262d18') ?></span></div>
  <div class="rmeta"><b><?= (int)($r['sales_count'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_13b3cbaf') ?></span></div>
  <div class="ract">
    <?php if ($isFree): ?>
      <span class="pill free"><?= \App\Core\__('common.free') ?></span>
    <?php elseif ($currency === 'iron'): ?>
      <span class="pill iron"><?= iron((float)$r['price']) ?></span>
    <?php else: ?>
      <span class="pill gold"><?= money((float)$r['price']) ?></span>
    <?php endif; ?>
    <span class="btn btn--outline btn--sm"><?= \App\Core\__('ui2.ui_36352a08') ?></span>
  </div>
</a>
<?php else: ?>
<a class="rc<?= $reveal ? ' reveal' : '' ?>" href="<?= $href ?>">
  <div class="rc__cover">
    <?php if ($cover !== ''): ?>
      <img src="<?= e($cover) ?>" alt="<?= e($title) ?>" loading="lazy" />
    <?php else: ?>
      <span class="rc__ph"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg><b><?= e($initials) ?></b></span>
    <?php endif; ?>
    <?php if ($isFree): ?>
      <span class="rc__price free"><?= \App\Core\__('common.free') ?></span>
    <?php elseif ($currency === 'iron'): ?>
      <span class="rc__price iron"><?= iron((float)$r['price']) ?></span>
    <?php else: ?>
      <span class="rc__price"><?= money((float)$r['price']) ?></span>
    <?php endif; ?>
  </div>
  <div class="rc__b">
    <div class="rc__meta"><?= $editionTag ?><?php if (!empty($r['version'])): ?><span class="ver">v<?= e($r['version']) ?></span><?php endif; ?></div>
    <h3 class="rc__t"><?= e($title) ?></h3>
    <p class="rc__d"><?= !empty($r['brief']) ? e($r['brief']) : e(__('resource.no_summary')) ?></p>
    <div class="rc__tags"><?= $platTags ?></div>
    <div class="rc__f">
      <span class="rc__au"><span class="av"><?= e($authorInitial) ?></span><span><?= e($author) ?></span></span>
      <span class="rc__rate"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z"/></svg><?= e($rate) ?></span>
    </div>
  </div>
</a>
<?php endif; ?>