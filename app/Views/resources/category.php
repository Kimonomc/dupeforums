<?php /** 单个分类页 —— heiziyuan category.html 结构（1:1 布局）+ PHP 数据绑定
 *  侧栏「筛选」按资源市场口径改为最基本的关键词搜索；资源列表使用资源市场同一套分页。 */
use App\Core\View;
use function App\Core\{__, e, url, pager};
$category = $category ?? null;
$children = $children ?? [];
$navChildren = $navChildren ?? $children;
$resources = $resources ?? [];
$stats = $stats ?? ['resources' => 0, 'authors' => 0, 'avg_rating' => 0, 'weekly' => 0];
$q = $q ?? '';
$total = $total ?? (int)($stats['resources'] ?? 0);
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;

if (!$category) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('resource.category_not_found')) . '</h3></div></div></section>';
    return;
}

// 分类图标：后台可自定义，未设置时回退内置映射（App\Core\category_icon_url）
$parent = $category['parent'] ?? null;

// 页面专属样式（heiziyuan category.html 页 <style> 原样迁移）

?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
    <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <a href="<?= url('/categories') ?>"><?= \App\Core\__('nav.categories') ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span><?= e($category['name']) ?></span>
  </nav>
  <div class="pagehead">
    <div>
      <h1><img class="vf-catic" src="<?= e(\App\Core\category_icon_url($category)) ?>" alt="<?= e($category['name']) ?><?= \App\Core\__('ui2b.0129') ?>" /><?= e($category['name']) ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= (int)$stats['resources'] ?><?= \App\Core\__('ui2b.0030') ?></span></h1>
      <p class="lead"><?= \App\Core\__('ui2b.0123') ?><?= e($category['description'] ?: __('resource.no_summary')) ?></p>
    </div>
    <div class="act">
      <button class="btn btn--outline" type="button"><?= \App\Core\__('ui2.ui_ae732e79') ?></button>
      <a class="btn btn--primary" href="<?= url('/resources/create') ?>"><?= \App\Core\__('ui2.ui_dc298c03') ?></a>
    </div>
  </div>
</div>

<div class="wrap">
  <div class="layout">
    <aside class="side">
      <div class="panel reveal">
        <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h7v7H4zM13 6h7v7h-7zM4 15h7v4H4zM13 15h7v4h-7z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_ed70ad4b') ?></div>
        <?php if ($parent): ?>
        <div class="vf-catblk">
          <b><?= \App\Core\__('ui2.ui_f60ea592') ?></b>
          <a class="kid" href="<?= url('/categories/' . e($parent['slug'])) ?>"><b><?= e($parent['name']) ?></b><span><?= (int)($parent['res_count'] ?? 0) ?></span></a>
        </div>
        <?php endif; ?>
        <?php if (!empty($navChildren)): ?>
        <div class="vf-catblk">
          <b><?= \App\Core\__('ui2.ui_9389ad8d') ?></b>
          <div class="checks">
            <?php foreach ($navChildren as $ch): ?>
            <a class="kid<?= (int)$ch['id'] === (int)$category['id'] ? ' on' : '' ?>" href="<?= url('/categories/' . e($ch['slug'])) ?>"><b><?= e($ch['name']) ?></b><span><?= (int)($ch['res_count'] ?? 0) ?></span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <form class="panel reveal" method="get" action="<?= url('/categories/' . $category['slug']) ?>" data-ajax-form>
        <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.9"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_609f8170') ?></div>
        <div class="field">
          <label for="c-q"><?= \App\Core\__('resource.keyword') ?></label>
          <input class="input" id="c-q" type="text" name="q" value="<?= e($q) ?>" placeholder="<?= \App\Core\__('resource.search_placeholder') ?>" />
          <p class="hint" style="margin:7px 0 0;line-height:1.6"><?= \App\Core\__('ui2.ui_6c181ae2') ?> <a href="<?= url('/search') ?>" style="color:var(--brand)"><?= \App\Core\__('ui2.ui_ca3dc38d') ?></a>。</p>
        </div>
        <div style="display:flex;gap:9px;margin-top:16px">
          <button class="btn btn--primary" style="flex:1" type="submit"><?= \App\Core\__('search.search_btn') ?></button>
          <a class="btn btn--outline" href="<?= url('/categories/' . $category['slug']) ?>"><?= \App\Core\__('resource.reset') ?></a>
        </div>
      </form>

      <div class="panel reveal">
        <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_1a47e3bd') ?></div>
        <div class="vf-stats">
          <div><span><?= \App\Core\__('ui2.ui_fc89b373') ?></span><b><?= (int)$stats['resources'] ?></b></div>
          <div><span><?= \App\Core\__('ui2.ui_43764a3d') ?></span><b><?= (int)$stats['authors'] ?></b></div>
          <div><span><?= \App\Core\__('ui2.ui_813d673a') ?></span><b><?= e(number_format((float)$stats['avg_rating'], 1)) ?></b></div>
          <div><span><?= \App\Core\__('ui2.ui_0c0b5831') ?></span><b><?= (int)$stats['weekly'] ?></b></div>
        </div>
      </div>
    </aside>

    <div>
      <div data-ajax-results>
      <div class="toolbar reveal">
        <span class="n"><?php if ($q !== ''): ?>「<b><?= e($q) ?></b>」<?php endif; ?><?= \App\Core\__('ui2b.0118') ?><b><?= (int)$total ?></b> <?= \App\Core\__('ui2.ui_7d8133d1') ?></span>
        <?php if ($q !== ''): ?>
        <a class="chip" href="<?= url('/categories/' . $category['slug']) ?>"><?= \App\Core\__('ui2b.0119') ?><?= e($q) ?> <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="13" height="13"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></a>
        <?php else: ?>
        <span class="chip"><?= e($category['name']) ?> <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="13" height="13"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>
        <?php endif; ?>
        <div class="seg sp">
          <button class="on" type="button"><?= \App\Core\__('ui2.ui_b253e95c') ?></button>
          <button type="button"><?= \App\Core\__('ui2.ui_395d75a2') ?></button>
        </div>
      </div>

      <?php if (empty($resources)): ?>
      <div class="empty reveal">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h7v7H4zM13 6h7v7h-7zM4 15h7v4H4zM13 15h7v4h-7z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
        <h3><?= $q !== '' ? __('resource.no_match') : __('resource.no_resources_in_category') ?></h3>
        <p><?= $q !== '' ? \App\Core\__('ui2c.0218') : \App\Core\__('ui2c.0219') ?></p>
      </div>
      <?php else: ?>
      <div class="rlist">
        <?php foreach ($resources as $r): ?>
          <?= View::partial('resource_card', ['r' => $r, 'variant' => 'row']) ?>
        <?php endforeach; ?>
      </div>
      <?= pager('/categories/' . $category['slug'] . ($q !== '' ? '?q=' . urlencode($q) : ''), $page, $totalPages) ?>
      <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</section>