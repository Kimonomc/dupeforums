<?php /** 资源市场列表 —— heiziyuan resources.html 结构 + PHP 数据绑定
 *  需求：本页「筛选」只保留最基本的关键词搜索；分类 / 类型 / 版本 / 平台 / 价格 / 评分等
 *  高级筛选统一放在搜索页 /search（见 Views/search/index.php）。 */
use App\Core\View;
use function App\Core\{__, e, url, pager};
$resources = $resources ?? [];
$filters = $filters ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;

// 当前排序（仅用于页头工具条的最新/销量/评分快捷切换）
$sort = $filters['sort'] ?? 'newest';

// 保留 q / sort 作为分页链接参数
$queryStr = http_build_query(array_filter([
    'q' => $filters['q'] ?? '',
    'sort' => $sort === 'newest' ? '' : $sort,
], fn($v) => $v !== '' && $v !== null));

// 页面专属脚本：工具条排序快捷切换（直接拼 URL，避免把空关键词序列化进地址）
View::pushScript(<<<'HTML'
<script>
function sortTo(v) {
    var q = document.getElementById('f-q');
    var kw = q ? q.value.trim() : '';
    var ff = document.getElementById('filterForm');
    var base = ff ? ff.action : (location.origin + '/resources');
    var u = base + '?';
    if (kw !== '') u += 'q=' + encodeURIComponent(kw) + '&';
    if (v !== 'newest') u += 'sort=' + encodeURIComponent(v);
    u = u.replace(/[?&]$/, '');
    if (typeof window.dfLoadResults === 'function') { window.dfLoadResults(u, true); return; }
    location.href = u;
}
</script>
HTML);
?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('resource.market') ?></span></nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('resource.market') ?><span class="cnt"><?= \App\Core\__('resource.total_count', ['n' => (int)$total]) ?></span></h1>
      <p class="lead"><?= \App\Core\__('ui2.ui_18db91e9') ?></p>
    </div>
    <div class="act">
      <a class="btn btn--outline" href="<?= url('/search') ?>"><?= \App\Core\__('ui2.ui_ca3dc38d') ?></a>
      <a class="btn btn--primary" href="<?= url('/resources/create') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20V8m0 0 4 4m-4-4-4 4M5 5h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_bbb5f607') ?></a>
    </div>
  </div>
</div>
  <div class="wrap">
    <div class="layout">
      <aside class="side">
        <form class="panel reveal" id="filterForm" method="get" action="<?= url('/resources') ?>" data-ajax-form>
          <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.9"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_609f8170') ?></div>

          <div class="field">
            <label for="f-q"><?= \App\Core\__('resource.keyword') ?></label>
            <input class="input" id="f-q" type="text" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= \App\Core\__('resource.search_placeholder') ?>" />
            <p class="hint" style="margin:7px 0 0;line-height:1.6"><?= \App\Core\__('ui2.ui_96f0fd0d') ?> <a href="<?= url('/search') ?>" style="color:var(--brand)"><?= \App\Core\__('ui2.ui_ca3dc38d') ?></a>。</p>
          </div>

          <input type="hidden" name="sort" id="f-sort" value="<?= e($sort) ?>" />

          <div style="display:flex;gap:9px;margin-top:16px">
            <button class="btn btn--primary" style="flex:1" type="submit"><?= \App\Core\__('search.search_btn') ?></button>
            <a class="btn btn--outline" href="<?= url('/resources') ?>"><?= \App\Core\__('resource.reset') ?></a>
          </div>
        </form>

        <div class="panel reveal">
          <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_a262dfdd') ?></div>
          <div style="display:grid;gap:10px;font-size:.82rem;color:var(--dim)">
            <div style="display:flex;align-items:center;gap:9px"><img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= \App\Core\__('resource.gold') ?>" /><b style="color:var(--ink)"><?= \App\Core\__('resource.gold') ?></b> <?= \App\Core\__('ui2.ui_f0a87a5c') ?></div>
            <div style="display:flex;align-items:center;gap:9px"><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('resource.iron') ?>" /><b style="color:var(--ink)"><?= \App\Core\__('resource.iron') ?></b> <?= \App\Core\__('ui2.ui_dd0f37e8') ?></div>
          </div>
        </div>
      </aside>

      <div>
        <div data-ajax-results>
        <div class="toolbar reveal">
          <span class="n"><?= \App\Core\__('ui2.ui_c097c20d') ?> <b><?= (int)$total ?></b> <?= \App\Core\__('ui2.ui_7d8133d1') ?></span>
          <div class="seg sp">
            <button class="<?= $sort === 'newest' ? 'on' : '' ?>" type="button" onclick="sortTo('newest')"><?= \App\Core\__('resource.sort_latest') ?></button>
            <button class="<?= $sort === 'popular' ? 'on' : '' ?>" type="button" onclick="sortTo('popular')"><?= \App\Core\__('resource.sort_sales') ?></button>
            <button class="<?= $sort === 'rating' ? 'on' : '' ?>" type="button" onclick="sortTo('rating')"><?= \App\Core\__('resource.sort_rating') ?></button>
          </div>
        </div>

        <?php if (empty($resources)): ?>
        <div class="empty reveal">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.7"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
          <h3><?= \App\Core\__('resource.no_match') ?></h3>
          <p><?= \App\Core\__('ui2.ui_b4b4f82f') ?><a href="<?= url('/search') ?>"><?= \App\Core\__('ui2.ui_ca3dc38d') ?></a><?= \App\Core\__('ui2.ui_75507c8b') ?></p>
        </div>
        <?php else: ?>
        <div class="rlist">
          <?php foreach ($resources as $r): ?>
            <?= View::partial('resource_card', ['r' => $r, 'variant' => 'row']) ?>
          <?php endforeach; ?>
        </div>
        <?= pager('/resources' . ($queryStr ? '?' . $queryStr : ''), $page, $totalPages) ?>
        <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php /* Dupe Intelligence：资源市场右下角的 AI 助手入口 */ ?>
<?= View::partial('ai_assistant', ['aiPage' => 'market', 'aiQuery' => (string)($filters['q'] ?? '')]) ?>
