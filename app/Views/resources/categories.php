<?php /** 分类总览 —— heiziyuan categories.html 结构（1:1 布局）+ PHP 数据绑定 */
use function App\Core\{__, e, url};
$tree = $tree ?? [];
$stats = $stats ?? ['resources' => 0, 'versions' => 0, 'categories' => 0, 'purchases' => 0];

// 分类图标：后台可自定义，未设置时回退内置映射（App\Core\category_icon_url）

// 页面专属样式：三级子分类标签独立成区块，避免其作为 .kids 的网格项独占一列导致卡片被拉高错位

?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('nav.categories') ?></span></nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('resource.categories_title') ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= count($tree) ?><?= \App\Core\__('ui2b.0013') ?></span></h1>
      <p class="lead"><?= \App\Core\__('ui2.ui_b2fd0969') ?></p>
    </div>
    <div class="act"><a class="btn btn--outline" href="<?= url('/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_3ad2fa79') ?></a></div>
  </div>
</div>
  <div class="wrap">
    <div class="tree">
      <?php foreach ($tree as $cat): ?>
      <div class="tnode reveal">
        <div class="tnode__h">
          <span class="tnode__i"><img src="<?= e(\App\Core\category_icon_url($cat)) ?>" alt="<?= e($cat['slug']) ?>" /></span>
          <div>
            <h3><?= e($cat['name']) ?> <span class="n">（<?= (int)($cat['res_count'] ?? 0) ?><?= \App\Core\__('ui2b.0031') ?></span></h3>
          </div>
          <a class="more" href="<?= url('/categories/' . e($cat['slug'])) ?>"><?= \App\Core\__('ui2.ui_3c36af6c') ?></a>
        </div>
        <?php if (!empty($cat['description'])): ?><p style="margin:0 0 14px;font-size:.85rem;color:var(--dim)"><?= e($cat['description']) ?></p><?php endif; ?>
        <?php if (!empty($cat['children'])): ?>
        <div class="kids">
          <?php foreach ($cat['children'] as $ch): ?>
          <a class="kid" href="<?= url('/categories/' . e($ch['slug'])) ?>"><b><?= e($ch['name']) ?></b><span><?= (int)($ch['res_count'] ?? 0) ?></span></a>
          <?php endforeach; ?>
        </div>
        <?php
        // 三级子分类：脱离 .kids 网格，按所属二级分类独立成块展示，保证二级卡片整齐成行
        $kidGroups = [];
        foreach ($cat['children'] as $ch) {
            if (!empty($ch['children'])) $kidGroups[] = $ch;
        }
        ?>
        <?php if ($kidGroups): ?>
        <div class="kidgroups">
          <?php foreach ($kidGroups as $ch): ?>
          <div class="ktgroup">
            <div class="ktgroup__h"><b><?= e($ch['name']) ?></b><span><?= \App\Core\__('ui2b.0134') ?><?= count($ch['children']) ?><?= \App\Core\__('ui2b.0009') ?></span></div>
            <div class="kidtags">
              <?php foreach ($ch['children'] as $gc): ?>
              <a class="kid kid--sm" href="<?= url('/categories/' . e($gc['slug'])) ?>"><b><?= e($gc['name']) ?></b><span><?= (int)($gc['res_count'] ?? 0) ?></span></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <p style="margin:0;font-size:.84rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_2400e715') ?></p>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="mstat reveal" style="margin-top:22px">
      <div><b data-count="<?= (int)$stats['resources'] ?>">0</b><span><?= \App\Core\__('ui2.ui_ac799b80') ?></span></div>
      <div><b data-count="<?= (int)$stats['versions'] ?>">0</b><span><?= \App\Core\__('ui2.ui_d8fedee8') ?></span></div>
      <div><b data-count="<?= (int)$stats['categories'] ?>">0</b><span><?= \App\Core\__('ui2.ui_b5bdfb09') ?></span></div>
      <div><b data-count="<?= (int)$stats['purchases'] ?>">0</b><span><?= \App\Core\__('ui2.ui_0dc0c14d') ?></span></div>
    </div>
  </div>
</section>