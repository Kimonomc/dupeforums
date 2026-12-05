<?php /** 论坛首页 —— heiziyuan forums.html 结构 + PHP 数据绑定（轮播 / 精选内容 / 分区版块） */
use App\Core\Auth;
use function App\Core\{__, e, url, time_ago, thread_url};

$forums = $forums ?? [];
$carousels = $carousels ?? [];
$recommended = $recommended ?? [];
$me = Auth::user();

// 版块图标：按 slug / 名称关键词映射 heiziyuan assets/blocks/fm-*.png，取不到用 fm-discuss.png
$fmIcon = static function (string $slug, string $name): string {
    $key = mb_strtolower($slug . ' ' . $name, 'UTF-8');
    $map = [
        'plugin' => 'fm-plugin.png', \App\Core\__('ui2c.0140') => 'fm-plugin.png',
        'build'  => 'fm-build.png',  \App\Core\__('ui2c.0118') => 'fm-build.png',
        'help'   => 'fm-help.png',   \App\Core\__('ui2c.0169') => 'fm-help.png',
        'notice' => 'fm-notice.png', \App\Core\__('ui2c.0056') => 'fm-notice.png',
        'rule'   => 'fm-rules.png',  \App\Core\__('ui2c.0214') => 'fm-rules.png',
        'staff'  => 'fm-staff.png',  \App\Core\__('ui2c.0183') => 'fm-staff.png',
    ];
    foreach ($map as $needle => $file) {
        if (mb_strpos($key, $needle) !== false) return $file;
    }
    return 'fm-discuss.png';
};

$boardCount = 0;
$firstBoardSlug = '';
$announceBoardSlug = '';
foreach ($forums as $f) {
    foreach (($f['boards'] ?? []) as $b) {
        $boardCount++;
        if ($firstBoardSlug === '') $firstBoardSlug = (string)$b['slug'];
        $bn = (string)$b['name'];
        if ($announceBoardSlug === '' && (mb_strpos($bn, \App\Core\__('ui2c.0214')) !== false || mb_strpos($bn, \App\Core\__('ui2c.0056')) !== false)) {
            $announceBoardSlug = (string)$b['slug'];
        }
    }
}

// 轮播图数据：优先读库；仅当 forum_carousels 表完全没有记录时才回退到设计稿内置的 2 张 slide
$carouselTableEmpty = $carouselTableEmpty ?? empty($carousels);
$carouselSlides = [];
if (!empty($carousels)) {
    foreach ($carousels as $c) {
        $carouselSlides[] = [
            'label'       => (string)($c['label'] ?? ''),
            'title'       => (string)($c['title'] ?? ''),
            'description' => (string)($c['description'] ?? ''),
            'image'       => (string)($c['image'] ?? ''),
            'link'        => (string)($c['link'] ?? ''),
            'link_text'   => (string)($c['link_text'] ?? ''),
        ];
    }
} elseif (!$carouselTableEmpty) {
    // 表里有记录但全部停用：以表为准，不输出轮播图
    $carouselSlides = [];
} else {
    $fbBoard = $announceBoardSlug !== '' ? $announceBoardSlug : $firstBoardSlug;
    $carouselSlides = [
        ['label' => \App\Core\__('ui2c.0056'), 'title' => \App\Core\__('ui2c.0180'), 'description' => \App\Core\__('ui2c.0228'), 'image' => 'assets/carousels/forum-01.jpg', 'link' => '/forums/boards/' . $fbBoard, 'link_text' => \App\Core\__('ui2c.0163')],
        ['label' => \App\Core\__('ui2c.0172'), 'title' => \App\Core\__('ui2c.0064'), 'description' => \App\Core\__('ui2c.0028'), 'image' => 'assets/carousels/forum-02.jpg', 'link' => '/resources/create', 'link_text' => \App\Core\__('ui2c.0078')],
    ];
}

// 轮播链接归一化：http://、https://、// 原样输出，其余视为站内路径走 url()
$carouselUrl = static function (string $link): string {
    $link = trim($link);
    if ($link === '') return '';
    if (preg_match('#^(https?:)?//#i', $link)) return $link;
    return url($link);
};



App\Core\View::pushScript(<<<'HTML'
<script>
(function(){
  var root = document.getElementById('fcar');
  if (!root) return;
  var track = root.querySelector('.fcar__track');
  var slides = root.querySelectorAll('.fcar__slide');
  var dots = root.querySelectorAll('.fcar__dot');
  var n = slides.length, i = 0, timer = null;
  if (n <= 1) return;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function go(k){
    i = (k + n) % n;
    track.style.transform = 'translateX(-' + (i * 100) + '%)';
    for (var d = 0; d < dots.length; d++) dots[d].classList.toggle('on', d === i);
  }
  function stop(){ if (timer) { clearInterval(timer); timer = null; } }
  function play(){ if (reduce) return; stop(); timer = setInterval(function(){ go(i + 1); }, 5000); }

  root.querySelector('.fcar__nav--p').addEventListener('click', function(){ go(i - 1); play(); });
  root.querySelector('.fcar__nav--n').addEventListener('click', function(){ go(i + 1); play(); });
  for (var d = 0; d < dots.length; d++) (function(k){
    dots[k].addEventListener('click', function(){ go(k); play(); });
  })(d);
  root.addEventListener('mouseenter', stop);
  root.addEventListener('mouseleave', play);

  var x0 = null;
  root.addEventListener('touchstart', function(e){ x0 = e.touches[0].clientX; stop(); }, {passive:true});
  root.addEventListener('touchend', function(e){
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1));
    x0 = null; play();
  }, {passive:true});

  go(0);
  play();
  /* 静默导航离场时停掉轮播定时器，避免在已移除的节点上一直空转 */
  if (typeof window.dfOnLeave === 'function') window.dfOnLeave(stop);
})();
</script>
HTML);
?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
    <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span><?= \App\Core\__('nav.forums') ?></span>
  </nav>

  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('forum.title') ?><span class="cnt"><?= \App\Core\__('forum.total_sections', ['n' => count($forums)]) ?> · <?= (int)$boardCount ?><?= \App\Core\__('ui2b.0023') ?></span></h1>
      <p class="lead"><?= \App\Core\__('ui2.ui_b4dcadcb') ?></p>
    </div>
    <div class="act">
      <a class="btn btn--outline" href="<?= url('/forums/boards/' . ($announceBoardSlug !== '' ? $announceBoardSlug : $firstBoardSlug)) ?>"><?= \App\Core\__('ui2.ui_845b1fca') ?></a>
      <a class="btn btn--outline" href="<?= url('/moderator/panel') ?>"><?= \App\Core\__('ui2.ui_d2e6ffd4') ?></a>
      <?php if ($me && $firstBoardSlug !== ''): ?>
        <a class="btn btn--primary" href="<?= url('/forums/boards/' . $firstBoardSlug . '/new-thread') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20V8m0 0 4 4m-4-4-4 4M5 5h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.new_thread') ?></a>
      <?php else: ?>
        <a class="btn btn--primary" href="<?= url('/login') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20V8m0 0 4 4m-4-4-4 4M5 5h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.new_thread') ?></a>
      <?php endif; ?>
    </div>
  </div>

  <!-- ===== 邀新广告 ===== -->

  <!-- ===== 轮播图（读 php 数据；表为空时回退到设计稿自带的 2 张图与文案） ===== -->
  <?php if (!empty($carouselSlides)): ?>
  <div class="fcar reveal" id="fcar" aria-roledescription="carousel" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_ed80de51')) ?>">
    <div class="fcar__track">
      <?php foreach ($carouselSlides as $c):
        $cLink = $carouselUrl($c['link']);
        $cTag  = $cLink !== '' ? 'a' : 'span';
        $cMore = $c['link_text'] !== '' ? $c['link_text'] : \App\Core\__('ui2c.0164');
      ?>
      <<?= $cTag ?> class="fcar__slide"<?= $cTag === 'a' ? ' href="' . e($cLink) . '"' : '' ?>>
        <img src="<?= e(url('/' . ltrim($c['image'], '/'))) ?>" alt="<?= e($c['title']) ?>" />
        <span class="fcar__cap">
          <?php if ($c['label'] !== ''): ?><span class="fcar__k"><?= e($c['label']) ?></span><?php endif; ?>
          <b class="fcar__t"><?= e($c['title']) ?></b>
          <?php if ($c['description'] !== ''): ?><span class="fcar__d"><?= e($c['description']) ?></span><?php endif; ?>
          <span class="fcar__more"><?= e($cMore) ?></span>
        </span>
      </<?= $cTag ?>>
      <?php endforeach; ?>
    </div>
    <button class="fcar__nav fcar__nav--p" type="button" aria-label="<?= \App\Core\__('forum.prev_slide') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 6-6 6 6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    <button class="fcar__nav fcar__nav--n" type="button" aria-label="<?= \App\Core\__('forum.next_slide') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    <div class="fcar__dots">
      <?php foreach ($carouselSlides as $di => $dc): ?>
      <button class="fcar__dot<?= $di === 0 ? ' on' : '' ?>" type="button" aria-label="<?= e(__('forum.slide_num', ['n' => $di + 1])) ?>"></button>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($recommended)): ?>
  <!-- ===== 精选内容 ===== -->
  <div class="pnl reveal" style="margin-bottom:20px">
    <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3c1.5 3 4.5 4.2 4.5 8a4.5 4.5 0 0 1-9 0c0-1.6.8-2.6 1.5-3.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.featured_content') ?></h3><span class="sp"><?= \App\Core\__('forum.featured_desc') ?></span></div>
    <div class="feed" style="gap:0">
      <?php foreach ($recommended as $t):
        $initial = mb_strtoupper(mb_substr((string)($t['author_name'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8');
      ?>
      <a class="trow" href="<?= thread_url($t) ?>">
        <span class="av av--lg"><?= e($initial) ?></span>
        <div class="trow__t">
          <b>
            <?php if ((int)$t['is_featured'] === 1): ?><span class="tag tag--hot"><?= \App\Core\__('forum.featured') ?></span><?php endif; ?>
            <?php if ((int)$t['is_sticky'] === 1): ?><span class="tag tag--soft"><?= \App\Core\__('forum.sticky') ?></span><?php endif; ?>
            <?= e($t['title']) ?>
          </b>
          <em><?= e($t['board_name']) ?> · <?= e($t['author_name'] ?? __('common.unknown')) ?> · <?= time_ago($t['created_at']) ?></em>
        </div>
        <div class="trow__n">
          <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= (int)$t['posts_count'] ?></i>
          <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.9"/><circle cx="12" cy="12" r="2.4" stroke="currentColor" stroke-width="1.9"/></svg> <?= (int)$t['views'] ?></i>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (empty($forums)): ?>
    <div class="empty">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
      <h3><?= \App\Core\__('forum.no_sections') ?></h3>
    </div>
  <?php else: ?>
  <div style="display:grid;gap:18px">
    <?php foreach ($forums as $forum): ?>
    <div class="board reveal">
      <div class="board__h"><i><img src="<?= e(url('/assets/blocks/' . $fmIcon((string)$forum['slug'], (string)$forum['name']))) ?>" alt="<?= e($forum['name']) ?>" /></i><b><?= e($forum['name']) ?></b><span><?= count($forum['boards'] ?? []) ?><?= \App\Core\__('ui2b.0023') ?></span></div>
      <?php if (empty($forum['boards'])): ?>
        <div class="bcard"><div class="bcard__t"><p><?= \App\Core\__('forum.no_boards') ?></p></div></div>
      <?php else: foreach ($forum['boards'] as $board): ?>
        <a class="bcard" href="<?= url('/forums/boards/' . $board['slug']) ?>">
          <span class="bcard__i"><img src="<?= e(url('/assets/blocks/' . $fmIcon((string)$board['slug'], (string)$board['name']))) ?>" alt="<?= e($board['name']) ?>" /></span>
          <div class="bcard__t"><b><?= e($board['name']) ?></b><p><?= e(($board['description'] ?? '') !== '' ? $board['description'] : __('forum.no_description')) ?></p></div>
          <div class="bcard__n">
            <div><b><?= (int)$board['topics_count'] ?></b><span><?= \App\Core\__('forum.thread') ?></span></div>
            <div><b><?= (int)($board['posts_count'] ?? 0) ?></b><span><?= \App\Core\__('forum.replies') ?></span></div>
          </div>
        </a>
      <?php endforeach; endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</section>