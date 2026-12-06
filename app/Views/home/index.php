<?php /** 首页 —— heiziyuan index.html 结构（1:1 布局）+ PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{e, url, excerpt, time_ago, thread_url, __, asset_ver};

$latest = $latest ?? [];
$popular = $popular ?? [];
$recentUpdates = $recentUpdates ?? [];
$featured = $featured ?? [];
$hotThreads = $hotThreads ?? [];
$categories = $categories ?? [];
$stats = $stats ?? ['resources' => 0, 'users' => 0, 'versions' => 0, 'purchases' => 0];

// 分类图标：后台可自定义，未设置时回退内置映射（App\Core\category_icon_url）

// 首页分类卡：优先取「我的世界」下的子分类，再补齐无子节点的独立分类
$catItems = [];
$minecraftRoot = null;
foreach ($categories as $c) {
    if (!empty($c['children'])) { $minecraftRoot = $c; break; }
}
if ($minecraftRoot) {
    foreach ($minecraftRoot['children'] as $ch) { $catItems[] = $ch; }
}
foreach ($categories as $c) {
    if (empty($c['children']) && (!$minecraftRoot || (int)$c['id'] !== (int)$minecraftRoot['id'])) {
        $catItems[] = $c;
    }
}

// 首页专属：Minecraft 世界背景（每次刷新随机种子）与页脚字符 mast
\App\Core\View::pushScript('<script src="' . e(asset_ver('js/mc-world.js')) . '" data-df-reexec="1"></script>');
?>
  <canvas class="world" aria-hidden="true"></canvas>
  <!-- ===== Hero ===== -->
  <section class="hero">
    <div class="hero__bg" aria-hidden="true">
      <div class="hero__grid"></div>
    </div>

    <div class="wrap hero__in">
      <div>
        <span class="eyebrow"><i></i><?= \App\Core\__('ui2.ui_abf6c807') ?></span>
        <h1><?= \App\Core\__('ui2.ui_7f1a110f') ?> <span class="mc">Minecraft</span><br><?= \App\Core\__('ui2.ui_723026bd') ?> <span class="hl"><?= \App\Core\__('ui2.ui_fcee190d') ?></span></h1>
        <p class="lede">
          <?= \App\Core\__('ui2.ui_c15e7bce') ?><b><?= \App\Core\__('ui2.ui_aa615713') ?></b><?= \App\Core\__('ui2.ui_ad99b76e') ?>
        </p>
        <div class="hero__cta">
          <?php if (!Auth::check()): ?>
            <a class="btn btn--primary btn--lg" href="<?= url('/register') ?>">
              <?= \App\Core\__('home.register_now') ?>
              <svg viewBox="0 0 24 24" width="17" height="17" fill="none" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a class="btn btn--outline btn--lg" href="<?= url('/login') ?>"><?= \App\Core\__('user.login') ?><?= \App\Core\__('ui2b.0163') ?></a>
          <?php else: ?>
            <a class="btn btn--primary btn--lg" href="<?= url('/resources') ?>">
              <?= \App\Core\__('nav.resources') ?>
              <svg viewBox="0 0 24 24" width="17" height="17" fill="none" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a class="btn btn--outline btn--lg" href="<?= url('/forums') ?>"><?= \App\Core\__('nav.forums') ?></a>
          <?php endif; ?>
        </div>

        <div class="hero__stats">
          <div><b data-count="<?= (int)$stats['resources'] ?>" data-suffix="+">0</b><span><?= \App\Core\__('ui2.ui_ac799b80') ?></span></div>
          <div><b data-count="<?= (int)$stats['users'] ?>">0</b><span><?= \App\Core\__('ui2.ui_0261cdd5') ?></span></div>
          <div><b data-count="<?= (int)$stats['versions'] ?>">0</b><span><?= \App\Core\__('ui2.ui_d8fedee8') ?></span></div>
          <div><b data-count="<?= (int)$stats['purchases'] ?>">0</b><span><?= \App\Core\__('ui2.ui_0dc0c14d') ?></span></div>
        </div>
      </div>

      <div class="hero__vis">
        <div class="hcard">
          <figure class="hcard__art">
            <img src="<?= e(url('/assets/hero.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_4dc38d8d')) ?>" />
          </figure>
          <div class="hcard__b">
            <div class="hcard__h">
              <b><?= \App\Core\__('ui2.ui_92cecdab') ?></b>
              <span><?= \App\Core\__('ui2.ui_0524a251') ?></span>
            </div>
            <ul class="hfeat">
              <li>
                <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></i>
                <div>
                  <b><?= \App\Core\__('ui2.ui_e7462361') ?></b>
                  <em><?= \App\Core\__('ui2.ui_8a750bd8') ?> <img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_8a750bd8')) ?>" /> <?= \App\Core\__('ui2.ui_0dbf1fbd') ?> <img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_7d63467c')) ?>" /> <?= \App\Core\__('ui2.ui_b9637f65') ?></em>
                </div>
              </li>
              <li>
                <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.5-5.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M20 3.6v5h-5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></i>
                <div><b><?= \App\Core\__('ui2.ui_4cf87ff2') ?></b><em><?= \App\Core\__('ui2.ui_f78d6765') ?></em></div>
              </li>
              <li>
                <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 3 7.6 12 12l9-4.4L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 12.4 12 17l9-4.6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></i>
                <div><b><?= \App\Core\__('ui2.ui_3e051ed8') ?></b><em><?= \App\Core\__('ui2.ui_f7984a9c') ?></em></div>
              </li>
              <li>
                <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></i>
                <div><b><?= \App\Core\__('ui2.ui_9b5fc454') ?></b><em><?= \App\Core\__('ui2.ui_d96809e5') ?></em></div>
              </li>
            </ul>
          </div>
        </div>

        <div class="vchip vchip--a">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <?= (int)$stats['versions'] ?><?= \App\Core\__('ui2b.0026') ?></div>
        <div class="vchip vchip--c">
          <img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_8a750bd8')) ?>" />
          <img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_7d63467c')) ?>" />
          <?= \App\Core\__('ui2.ui_5a112b93') ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== 邀新广告 ===== -->
  <section class="sec" style="padding-top:0">
  </section>

  <!-- ===== 分类 ===== -->
  <?php if (!empty($catItems)): ?>
  <section class="sec" id="cats">
    <div class="wrap">
      <header class="sechead reveal">
        <div>
          <h2><?= \App\Core\__('nav.categories') ?></h2>
          <p><?= \App\Core\__('ui2.ui_eaf48733') ?></p>
        </div>
        <a class="more" href="<?= url('/categories') ?>"><?= \App\Core\__('resource.categories_title') ?> →</a>
      </header>

      <div class="cats">
        <?php foreach ($catItems as $i => $cat):
            $isHero = ($i === 0);
            $isEmpty = (int)($cat['res_count'] ?? 0) === 0;
        ?>
        <a class="cat<?= $isHero ? ' cat--hero' : '' ?><?= (!$isHero && $isEmpty) ? ' cat--empty' : '' ?> reveal" href="<?= url('/categories/' . e($cat['slug'])) ?>">
          <span class="cat__ico"><img src="<?= e(\App\Core\category_icon_url($cat)) ?>" alt="<?= \App\Core\__('ui2b.0122') ?><?= e($cat['slug']) ?>" /></span>
          <span class="cat__n"><?= e($cat['name']) ?>
            <?php if ($isHero): ?><span class="tag" style="background:rgba(255,255,255,.2);color:#fff"><?= \App\Core\__('ui2.ui_a67ec5bb') ?></span><?php endif; ?>
          </span>
          <?php $catDesc = trim((string)($cat['description'] ?? '')); ?>
          <?php if ($catDesc !== '' && $catDesc !== trim((string)$cat['name'])): ?>
          <span class="cat__d"><?= e($catDesc) ?></span>
          <?php endif; ?>
          <span class="cat__f"><b data-count="<?= (int)($cat['res_count'] ?? 0) ?>">0</b><span><?= \App\Core\__('ui2b.0111') ?><?= $isEmpty ? \App\Core\__('ui2c.0006') : ($isHero ? \App\Core\__('ui2c.0007') : '') ?></span></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ===== 最新上架 ===== -->
  <?php if (!empty($latest)): ?>
  <section class="sec" id="latest">
    <div class="wrap">
      <header class="sechead reveal">
        <div>
          <h2><?= \App\Core\__('home.latest') ?></h2>
          <p><?= \App\Core\__('ui2.ui_dfb8112f') ?></p>
        </div>
        <a class="more" href="<?= url('/resources') ?>"><?= \App\Core\__('ui2.ui_f62030b0') ?></a>
      </header>

      <div class="rlist reveal">
        <?php foreach ($latest as $r): ?>
          <?= App\Core\View::partial('resource_card', ['r' => $r, 'variant' => 'row', 'reveal' => false]) ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ===== 热门资源 ===== -->
  <?php if (!empty($popular)): ?>
  <section class="sec">
    <div class="wrap">
      <header class="sechead reveal">
        <div>
          <h2><?= \App\Core\__('home.hot_resources') ?></h2>
          <p><?= \App\Core\__('ui2.ui_fcaaa443') ?></p>
        </div>
        <a class="more" href="<?= url('/resources?sort=popular') ?>"><?= \App\Core\__('ui2.ui_5db21652') ?></a>
      </header>

      <div class="rgrid">
        <?php foreach ($popular as $r): ?>
          <?= App\Core\View::partial('resource_card', ['r' => $r]) ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ===== 资源库精选 ===== -->
  <?php if (!empty($featured)): ?>
  <section class="sec" id="lib">
    <div class="wrap">
      <header class="sechead reveal">
        <div>
          <h2><?= \App\Core\__('ui2.ui_c6129271') ?></h2>
          <p><?= \App\Core\__('ui2.ui_2fd3e96d') ?></p>
        </div>
        <a class="more" href="<?= url('/categories/minecraft-plugins') ?>"><?= \App\Core\__('ui2.ui_0a393b4f') ?></a>
      </header>

      <div class="rgrid">
        <?php foreach ($featured as $r): ?>
          <?= App\Core\View::partial('resource_card', ['r' => $r]) ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ===== 参与讨论 ===== -->
  <?php if (!empty($hotThreads)): ?>
  <section class="sec" id="forums">
    <div class="wrap">
      <header class="sechead reveal">
        <div>
          <h2><?= \App\Core\__('home.join_discussion') ?></h2>
          <p><?= \App\Core\__('ui2.ui_5717e67f') ?></p>
        </div>
        <a class="more" href="<?= url('/forums') ?>"><?= \App\Core\__('ui2.ui_1ab5a96c') ?></a>
      </header>

      <div class="threads">
        <?php foreach ($hotThreads as $t):
            $bodyText = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($t['excerpt'] ?? ''))));
            $bodyText = mb_substr($bodyText, 0, 90, 'UTF-8');
            $authorInitial = mb_strtoupper(mb_substr((string)$t['author_name'], 0, 1, 'UTF-8'), 'UTF-8');
        ?>
        <a class="th reveal" href="<?= thread_url($t) ?>">
          <div class="th__top">
            <?php if (!empty($t['is_featured'])): ?><span class="tag tag--hot"><?= \App\Core\__('ui2.ui_b1f1aba0') ?></span><?php endif; ?>
            <span class="th__board">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>
              <?= e($t['board_name']) ?>
            </span>
          </div>
          <h3><?= e($t['title']) ?></h3>
          <p><?= e($bodyText) ?></p>
          <div class="th__f">
            <span class="n"><span class="av"><?= e($authorInitial) ?></span><?= e($t['author_name']) ?></span>
            <span class="n"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= (int)$t['posts_count'] ?><?= \App\Core\__('ui2b.0043') ?></span>
            <span class="n"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.9"/><circle cx="12" cy="12" r="2.4" stroke="currentColor" stroke-width="1.9"/></svg><?= (int)$t['views'] ?><?= \App\Core\__('ui2b.0074') ?></span>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ===== 上传激励计划 ===== -->
  <section class="sec" id="incentive">
    <div class="wrap">
      <header class="sechead reveal">
        <div>
          <h2><?= \App\Core\__('incentive.title') ?></h2>
          <p><?= \App\Core\__('incentive.sub') ?></p>
        </div>
        <a class="more" href="<?= url('/resources/create') ?>"><?= \App\Core\__('incentive.cta') ?></a>
      </header>

      <div class="inc__tiles">
        <div class="inc__t reveal">
          <span class="inc__n">1</span>
          <h3><?= \App\Core\__('incentive.t1') ?></h3>
          <p><?= \App\Core\__('incentive.d1') ?></p>
        </div>
        <div class="inc__t reveal">
          <span class="inc__n">2</span>
          <h3><?= \App\Core\__('incentive.t2') ?></h3>
          <p><?= \App\Core\__('incentive.d2') ?></p>
        </div>
        <div class="inc__t reveal">
          <span class="inc__n">3</span>
          <h3><?= \App\Core\__('incentive.t3') ?></h3>
          <p><?= \App\Core\__('incentive.d3') ?></p>
        </div>
      </div>

      <div class="inc__stats reveal">
        <div><b><?= number_format((int)$incentive['total_iron']) ?></b><span><?= \App\Core\__('incentive.stat_total') ?>（<?= \App\Core\__('incentive.unit') ?>）</span></div>
        <div><b><?= (int)$incentive['resources'] ?></b><span><?= \App\Core\__('incentive.stat_res') ?></span></div>
        <div><b><?= number_format((int)$incentive['yesterday']) ?></b><span><?= \App\Core\__('incentive.stat_yday') ?>（<?= \App\Core\__('incentive.unit') ?>）</span></div>
      </div>

      <?php if (!empty($incentive['top'])): ?>
      <div class="inc__top reveal">
        <h4><?= \App\Core\__('incentive.top') ?></h4>
        <ol>
          <?php foreach ($incentive['top'] as $t): ?>
          <li><a href="<?= url('/resources/' . (int)$t['resource_id']) ?>"><?= e($t['title']) ?></a><b>+<?= (int)$t['earned'] ?></b></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>

      <div class="inc__cta reveal">
        <a class="btn btn--primary" href="<?= url('/resources/create') ?>"><?= \App\Core\__('incentive.cta') ?></a>
        <a class="btn btn--outline" href="<?= url('/resources') ?>"><?= \App\Core\__('incentive.cta2') ?></a>
      </div>
    </div>
  </section>  <!-- ===== 社区体系 ===== -->
  <section class="sec" id="member">
    <div class="wrap">
      <header class="sechead reveal">
        <div>
          <h2><?= \App\Core\__('ui2.ui_2cfd1a7a') ?></h2>
          <p><?= \App\Core\__('ui2.ui_46626832') ?></p>
        </div>
        <a class="more" href="<?= url('/badges') ?>"><?= \App\Core\__('nav.badges') ?> →</a>
      </header>

      <div class="feats">
        <div class="feat reveal">
          <div class="feat__i"><img src="<?= e(url('/assets/blocks/feat-level.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_41d22ca9')) ?>" /></div>
          <h3><?= \App\Core\__('ui2.ui_7d4ef7f5') ?></h3>
          <p><?= \App\Core\__('ui2.ui_bfd1d853') ?></p>
        </div>

        <div class="feat reveal">
          <div class="feat__i"><img src="<?= e(url('/assets/blocks/feat-checkin.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_cbe17317')) ?>" /></div>
          <h3><?= \App\Core\__('nav.checkin') ?></h3>
          <p><?= \App\Core\__('ui2.ui_b56d9185') ?></p>
        </div>

        <div class="feat reveal">
          <div class="feat__i"><img src="<?= e(url('/assets/blocks/feat-task.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_43fdaa89')) ?>" /></div>
          <h3><?= \App\Core\__('nav.tasks') ?></h3>
          <p><?= \App\Core\__('ui2.ui_f89b7d62') ?></p>
        </div>

        <div class="feat reveal">
          <div class="feat__i"><img src="<?= e(url('/assets/blocks/feat-badge.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_b2010feb')) ?>" /></div>
          <h3><?= \App\Core\__('ui2.ui_55c7e685') ?></h3>
          <p><?= \App\Core\__('ui2.ui_d087c89f') ?></p>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== CTA ===== -->
  <section class="sec">
    <div class="wrap">
      <div class="cta__box reveal">
        <div>
          <span class="eyebrow" style="color:rgba(255,255,255,.86)"><i style="background:#fff"></i><?= \App\Core\__('ui2.ui_a637f004') ?></span>
          <h2 style="margin-top:13px"><?= \App\Core\__('ui2.ui_4cc251ee') ?><br><?= \App\Core\__('ui2b.0121') ?><?= (int)$stats['users'] ?><?= \App\Core\__('ui2b.0039') ?></h2>
          <p><?= \App\Core\__('ui2.ui_045e6db8') ?></p>
        </div>
        <div class="cta__act">
          <?php if (!Auth::check()): ?>
            <a class="btn btn--ink btn--lg" href="<?= url('/register') ?>"><?= \App\Core\__('ui2.ui_db472293') ?></a>
          <?php else: ?>
            <a class="btn btn--ink btn--lg" href="<?= url('/resources/create') ?>"><?= \App\Core\__('ui2.ui_bbb5f607') ?></a>
          <?php endif; ?>
          <a class="btn btn--outline btn--lg" href="<?= url('/resources') ?>"><?= \App\Core\__('ui2.ui_e722084e') ?></a>
        </div>
      </div>
    </div>
  </section>