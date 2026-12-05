<?php /** 搜索 —— heiziyuan search.html 结构 + PHP 数据绑定
 *  本页承载「高级搜索」：关键词 + 分类 / 类型 / MC 版本文档 / 运行平台 / 评分 / 价格区间 / 排序。
 *  资源市场页（/resources）只保留最基本的关键词搜索。 */
use App\Core\View;
use App\Services\MinecraftVersionService;
use function App\Core\{e, url, thread_url, time_ago, __};

$q = $q ?? '';
$results = $results ?? [];
$threads = $threads ?? [];
$total = $total ?? 0;
$categories = $categories ?? [];
$filters = $filters ?? [];

$mcPlatforms = $mcPlatforms ?? MinecraftVersionService::getPlatforms();
$mcPlatforms = $mcPlatforms ?: MinecraftVersionService::getPlatforms();
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;

// 当前选中的 MC 筛选值（统一转为数组便于 checkbox 判断）
$selVersions = is_array($filters['mc_version'] ?? null) ? $filters['mc_version'] : [];
$selPlatforms = is_array($filters['mc_platform'] ?? null) ? $filters['mc_platform'] : [];
$sort = $filters['sort'] ?? 'newest';

// 除关键词外是否还有高级条件（决定「高级搜索」面板是否默认展开 / 是否已处于检索态）
$advancedKeys = ['category_id', 'price_type', 'min_rating', 'min_price', 'max_price', 'mc_edition', 'mc_version', 'mc_platform'];
$hasAdvanced = false;
foreach ($advancedKeys as $k) {
    $v = $filters[$k] ?? '';
    if (is_array($v) ? !empty($v) : ($v !== '' && $v !== null)) { $hasAdvanced = true; break; }
}
$hasQuery = $q !== '' || $hasAdvanced;

// 分页链接保留全部查询串
$queryStr = http_build_query(array_filter($filters, function ($v) {
    if (is_array($v)) return !empty($v);
    return $v !== '' && $v !== null;
}));

// 热搜入口：取站内分类（优先子分类）作为可点击关键词
$hotCats = [];
foreach ($categories as $c) {
    foreach (($c['children'] ?? []) as $ch) { $hotCats[] = $ch; }
    if (empty($c['children'])) { $hotCats[] = $c; }
}
$hotCats = array_slice($hotCats, 0, 8);

// 页面专属样式：MC 具体版本多选盒（资源市场页迁入，heiziyuan 原页无此组件）


// 页面专属脚本：面板折叠 + 大版本全选/展开
View::pushScript(<<<'HTML'
<script>
/* 高级搜索面板折叠 */
function toggleAdvanced() {
    var b = document.getElementById('advBody');
    var h = document.getElementById('advHead');
    if (!b || !h) return;
    var opening = b.hasAttribute('hidden');
    if (opening) { b.removeAttribute('hidden'); h.classList.add('open'); }
    else { b.setAttribute('hidden', ''); h.classList.remove('open'); }
    h.setAttribute('aria-expanded', opening ? 'true' : 'false');
}
/* 勾选大版本：全选/取消该大版本下的小版本 */
function filterToggleMajor(majorCb) {
    var major = majorCb.getAttribute('data-major');
    document.querySelectorAll('.filter-mc-version[data-major="' + major + '"]').forEach(function (c) {
        c.checked = majorCb.checked;
    });
}
/* 小版本变化时同步大版本三态 */
document.addEventListener('change', function (e) {
    if (e.target.classList && e.target.classList.contains('filter-mc-version')) {
        var major = e.target.getAttribute('data-major');
        var majorCb = document.querySelector('.filter-version-major[data-major="' + major + '"]');
        if (majorCb) {
            var minors = document.querySelectorAll('.filter-mc-version[data-major="' + major + '"]');
            var checked = 0;
            minors.forEach(function (m) { if (m.checked) checked++; });
            majorCb.checked = (minors.length > 0 && checked === minors.length);
            majorCb.indeterminate = (checked > 0 && checked < minors.length);
        }
    }
});
/* 展开/折叠单个大版本的版本列表 */
function filterToggleExpand(span) {
    var list = span.closest('.fv-major').parentElement.querySelector('.fv-list');
    if (!list) return;
    if (list.style.display === 'block') {
        list.style.display = 'none';
        span.innerHTML = span.innerHTML.replace('▼', '▶');
    } else {
        list.style.display = 'block';
        span.innerHTML = span.innerHTML.replace('▶', '▼');
    }
}
/* 工具条排序快捷切换 */
function sortTo(v) {
    var s = document.getElementById('f-sort');
    var f = document.getElementById('advForm');
    if (s) s.value = v;
    if (f) f.submit();
}
/* 结果类型切换：全部 / 资源 / 主题 */
function dfSeg(btn) {
    var wrap = btn.parentNode;
    wrap.querySelectorAll('button').forEach(function (b) { b.classList.remove('on'); });
    btn.classList.add('on');
    var kind = btn.getAttribute('data-seg-btn');
    document.querySelectorAll('[data-seg-panel]').forEach(function (el) {
        el.style.display = (kind === 'all' || el.getAttribute('data-seg-panel') === kind) ? '' : 'none';
    });
}
</script>
HTML);
?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('search.title') ?></span></nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('search.title') ?></h1>
      <p class="lead"><?= \App\Core\__('ui2.ui_224219e2') ?></p>
    </div>
    <div class="act">
      <a class="btn btn--outline" href="<?= url('/resources') ?>"><?= \App\Core\__('resource.market') ?></a>
    </div>
  </div>
</div>
  <div class="wrap">
    <div class="searchhero reveal">
      <form class="bigsearch" method="get" action="<?= url('/search') ?>" data-ajax-form>
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_3e5123e1')) ?>" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_4d6b27ee')) ?>" />
        <button class="btn btn--ink" type="submit"><?= \App\Core\__('search.search_btn') ?></button>
      </form>
      <div class="hotwords" style="margin-top:16px">
        <b><?= \App\Core\__('ui2.ui_a6e1e891') ?></b>
        <?php foreach ($hotCats as $c): ?>
        <a class="chip" href="<?= url('/search?q=' . urlencode((string)$c['name'])) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ===== 高级搜索 ===== -->
    <div class="panel reveal" style="margin-top:14px">
      <div class="panel__h advhead<?= $hasAdvanced ? ' open' : '' ?>" id="advHead" onclick="toggleAdvanced()" role="button" tabindex="0" aria-controls="advBody" aria-expanded="<?= $hasAdvanced ? 'true' : 'false' ?>">
        <span style="display:inline-flex;align-items:center;gap:8px"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 14 14 4l6 6L10 20l-6-6Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m8 10 2 2M11 7l2 2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0097') ?><?= $hasAdvanced ? ' <em style="font-style:normal;color:var(--brand)">（已应用筛选）</em>' : '' ?></span>
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="14" height="14" style="color:var(--faint)"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </div>

      <form id="advForm" method="get" action="<?= url('/search') ?>" data-ajax-form>
        <div id="advBody"<?= $hasAdvanced ? '' : ' hidden' ?>>
          <div class="advgrid">
            <div class="field">
              <label for="f-q-adv"><?= \App\Core\__('resource.keyword') ?></label>
              <input class="input" id="f-q-adv" type="text" name="q" value="<?= e($q) ?>" placeholder="<?= \App\Core\__('resource.search_placeholder') ?>" />
            </div>

            <div class="field">
              <label for="f-cat"><?= \App\Core\__('common.category') ?></label>
              <select class="select" id="f-cat" name="category_id">
                <option value=""><?= \App\Core\__('resource.all_categories') ?></option>
                <?php foreach ($categories as $c): ?>
                  <?php $sel = (string)($filters['category_id'] ?? '') === (string)$c['id'] ? ' selected' : ''; ?>
                  <option value="<?= (int)$c['id'] ?>"<?= $sel ?>><?= e($c['name']) ?></option>
                  <?php foreach ($c['children'] ?? [] as $ch): ?>
                    <?php $sel2 = (string)($filters['category_id'] ?? '') === (string)$ch['id'] ? ' selected' : ''; ?>
                    <option value="<?= (int)$ch['id'] ?>"<?= $sel2 ?>>&nbsp;&nbsp;- <?= e($ch['name']) ?></option>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="f-type"><?= \App\Core\__('resource.type') ?></label>
              <select class="select" id="f-type" name="price_type">
                <option value=""><?= \App\Core\__('resource.all') ?></option>
                <option value="free"<?= ($filters['price_type'] ?? '') === 'free' ? ' selected' : '' ?>><?= \App\Core\__('common.free') ?></option>
                <option value="gold"<?= ($filters['price_type'] ?? '') === 'gold' ? ' selected' : '' ?>><?= \App\Core\__('resource.gold') ?></option>
                <option value="iron"<?= ($filters['price_type'] ?? '') === 'iron' ? ' selected' : '' ?>><?= \App\Core\__('resource.iron') ?></option>
              </select>
            </div>

            <div class="field">
              <label for="f-rating"><?= \App\Core\__('resource.min_rating') ?></label>
              <input class="input" id="f-rating" type="number" name="min_rating" value="<?= e($filters['min_rating'] ?? '') ?>" min="0" max="5" step="0.5" placeholder="0 - 5" />
            </div>

            <div class="field">
              <label><?= \App\Core\__('resource.price_range') ?></label>
              <div class="range2">
                <input class="input" type="number" name="min_price" value="<?= e($filters['min_price'] ?? '') ?>" placeholder="<?= \App\Core\__('resource.min_price') ?>" min="0" step="0.01" />
                <span>—</span>
                <input class="input" type="number" name="max_price" value="<?= e($filters['max_price'] ?? '') ?>" placeholder="<?= \App\Core\__('resource.max_price') ?>" min="0" step="0.01" />
              </div>
            </div>

            <div class="field">
              <label for="f-sort"><?= \App\Core\__('resource.sort') ?></label>
              <select class="select" id="f-sort" name="sort">
                <?php
                  $sorts = ['newest' => __('resource.sort_latest'), 'popular' => __('resource.sort_sales'), 'rating' => __('resource.sort_rating'), 'price_low' => __('resource.sort_price_asc'), 'price_high' => __('resource.sort_price_desc')];
                  foreach ($sorts as $k => $label):
                ?>
                <option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="field" style="margin-top:16px">
            <label><?= \App\Core\__('resource.mc_specific') ?> <span class="hint"><?= \App\Core\__('resource.multi_select') ?></span></label>
            <div class="fv-mcbox">
              <p class="fv-mchint">
                <a href="#" onclick="document.querySelectorAll('.filter-mc-version').forEach(c=>c.checked=true);return false"><?= \App\Core\__('resource.select_all') ?></a> ·
                <a href="#" onclick="document.querySelectorAll('.filter-mc-version').forEach(c=>c.checked=false);return false"><?= \App\Core\__('resource.clear') ?></a>
              </p>
              <div class="checks">
                <?php foreach (MinecraftVersionService::getVersions() as $v): ?>
                <label class="check"><input type="checkbox" name="mc_version[]" value="<?= e($v) ?>" class="filter-mc-version" <?= in_array($v, $selVersions, true) ? 'checked' : '' ?> /> <?= e($v) ?></label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="field" style="margin-top:16px">
            <label><?= \App\Core\__('resource.mc_platform') ?> <span class="hint"><?= \App\Core\__('resource.multi_select') ?></span></label>
            <div class="fv-platbox">
              <p class="fv-mchint">
                <a href="#" onclick="document.querySelectorAll('.filter-platform').forEach(c=>c.checked=true);return false"><?= \App\Core\__('resource.select_all') ?></a> ·
                <a href="#" onclick="document.querySelectorAll('.filter-platform').forEach(c=>c.checked=false);return false"><?= \App\Core\__('resource.clear') ?></a>
              </p>
              <div class="checks">
                <?php foreach ($mcPlatforms as $key => $name): ?>
                <label class="check"><input type="checkbox" name="mc_platform[]" value="<?= e($key) ?>" class="filter-platform" <?= in_array($key, $selPlatforms, true) ? 'checked' : '' ?> /> <?= e($name) ?></label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div style="display:flex;gap:9px;margin-top:16px">
            <button class="btn btn--primary" type="submit"><?= \App\Core\__('search.search_btn') ?></button>
            <a class="btn btn--outline" href="<?= url('/search') ?>"><?= \App\Core\__('resource.reset') ?></a>
          </div>
        </div>
      </form>
    </div>

    <div data-ajax-results>
    <?php if ($hasQuery): ?>
    <div class="toolbar reveal">
      <span class="n"><?php if ($q !== ''): ?>「<b><?= e($q) ?></b>」<?php else: ?><?= \App\Core\__('ui2b.0187') ?><?php endif; ?><?= \App\Core\__('ui2b.0041') ?><b><?= (int)$total ?></b> <?= \App\Core\__('ui2.ui_7bfeaf0c') ?></span>
      <div class="seg sp"><button class="on" type="button" data-seg-btn="all" onclick="dfSeg(this)"><?= \App\Core\__('search.tab_all') ?></button><button type="button" data-seg-btn="resources" onclick="dfSeg(this)"><?= \App\Core\__('search.tab_resources') ?> <?= (int)$total ?></button><button type="button" data-seg-btn="threads" onclick="dfSeg(this)"><?= \App\Core\__('search.tab_threads') ?> <?= count($threads) ?></button></div>
    </div>

    <div class="sres">
      <?php if (empty($results)): ?>
      <div class="empty reveal" data-seg-panel="resources">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.7"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
        <h3><?= \App\Core\__('search.no_result') ?></h3>
      </div>
      <?php else: ?>
      <div data-seg-panel="resources">
      <div class="rlist">
        <?php foreach ($results as $r): ?>
          <?= View::partial('resource_card', ['r' => $r, 'variant' => 'row']) ?>
        <?php endforeach; ?>
      </div>
      <?= \App\Core\pager('/search' . ($queryStr ? '?' . $queryStr : ''), $page, $totalPages) ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($threads)): ?>
      <div class="board reveal" data-seg-panel="threads">
        <div class="board__h"><i><img src="<?= e(url('/assets/blocks/fm-discuss.png')) ?>" alt="fm-discuss" /></i><b><?= \App\Core\__('ui2.ui_9804e4fc') ?></b><span><?= count($threads) ?><?= \App\Core\__('ui2b.0060') ?></span></div>
        <?php foreach ($threads as $t): $initial = mb_strtoupper(mb_substr((string)($t['author_name'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8'); ?>
        <a class="trow" href="<?= thread_url($t) ?>">
          <span class="av av--lg"><?= e($initial) ?></span>
          <div class="trow__t"><b><?= e($t['title']) ?></b><em><?= e($t['board_name']) ?> · <?= e($t['author_name'] ?? __('common.unknown')) ?> · <?= e(time_ago($t['created_at'])) ?></em></div>
          <div class="trow__n">
            <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= (int)$t['posts_count'] ?></i>
            <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.9"/><circle cx="12" cy="12" r="2.4" stroke="currentColor" stroke-width="1.9"/></svg> <?= (int)$t['views'] ?></i>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    </div>
  </div>
</section>