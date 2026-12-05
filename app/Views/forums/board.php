<?php /** 板块主题列表 —— heiziyuan board.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{__, e, url, time_ago, pager, thread_url, csrf_field};

$board = $board ?? null;
$threads = $threads ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;
$me = Auth::user();

if (!$board) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('forum.board_not_found')) . '</h3></div></div></section>';
    return;
}

// 版块图标（与论坛首页一致）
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

$stickyThreads = [];
$normalThreads = [];
foreach ($threads as $t) {
    if ((int)$t['is_sticky'] === 1) { $stickyThreads[] = $t; } else { $normalThreads[] = $t; }
}

$lockSvg = '<svg class="lockico" viewBox="0 0 24 24" fill="none" aria-label="' . e(__('forum.lock')) . '"><rect x="4.5" y="10.5" width="15" height="9.5" rx="2" stroke="currentColor" stroke-width="1.9"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" stroke="currentColor" stroke-width="1.9"/></svg>';


?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums') ?>"><?= \App\Core\__('nav.forums') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums') ?>"><?= e($board['forum_name'] ?? '') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= e($board['name']) ?></span>
    </nav>

    <!-- 版块头 -->
    <div class="bhead reveal">
      <span class="bhead__i"><img src="<?= e(url('/assets/blocks/' . $fmIcon((string)$board['slug'], (string)$board['name']))) ?>" alt="<?= e($board['name']) ?><?= \App\Core\__('ui2b.0161') ?>" /></span>
      <div class="bhead__t">
        <h1><?= e($board['name']) ?><span class="cnt"><?= \App\Core\__('forum.total_threads', ['n' => (int)$total]) ?></span></h1>
        <p><?= e(($board['description'] ?? '') !== '' ? $board['description'] : __('forum.no_description')) ?></p>
      </div>
      <div class="bhead__act">
        <a class="btn btn--outline" href="<?= url('/moderator/panel') ?>"><?= \App\Core\__('forum.mod_panel') ?></a>
        <?php if ($me): ?>
          <a class="btn btn--primary" href="<?= url('/forums/boards/' . $board['slug'] . '/new-thread') ?>">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20V8m0 0 4 4m-4-4-4 4M5 5h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?= \App\Core\__('forum.new_thread') ?>
          </a>
        <?php else: ?>
          <span class="mutedx"><a href="<?= url('/login') ?>"><?= \App\Core\__('forum.login_to_post') ?></a> <?= \App\Core\__('forum.after_can_post') ?></span>
        <?php endif; ?>
        <?php if ($me): ?>
          <?php $isFollowing = !empty($isFollowingBoard); ?>
          <form method="post" action="<?= url('/forums/boards/' . $board['slug'] . ($isFollowing ? '/unfollow' : '/follow')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn <?= $isFollowing ? 'btn--ghost' : 'btn--outline' ?> btn--sm">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="14" height="14"><path d="M12 21s-6-4.35-8.5-7.9C1.7 10.6 3 7 6.1 7c1.9 0 3.4 1.1 4.9 3.2C12.5 8.1 14 7 15.9 7 19 7 20.3 10.6 20.5 13.1 18 16.65 12 21 12 21Z" fill="currentColor"/></svg>
              <?= $isFollowing ? __('forum.btn_unfollow_board') : __('forum.btn_follow_board') ?>
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if (empty($threads)): ?>
      <div class="empty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        <h3><?= \App\Core\__('forum.no_threads') ?></h3>
      </div>
    <?php else: ?>

      <?php if (!empty($stickyThreads)): ?>
      <!-- 置顶主题 -->
      <div class="subhead reveal">
        <h2><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v9M9 6l3-3 3 3M6 21l6-4 6 4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.sticky') ?><?= \App\Core\__('ui2b.0112') ?></h2>
      </div>
      <div class="board reveal">
        <?php foreach ($stickyThreads as $t): $initial = mb_strtoupper(mb_substr((string)($t['author_name'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8'); ?>
        <a class="trow sticky" href="<?= thread_url($t) ?>">
          <span class="av av--lg"><?= e($initial) ?></span>
          <div class="trow__t">
            <b><span class="tag tag--hot"><?= \App\Core\__('forum.sticky') ?></span> <?= e($t['title']) ?><?php if ((int)$t['is_locked'] === 1): ?> <?= $lockSvg ?><?php endif; ?></b>
            <em><?= e($board['name']) ?> · <?= e($t['author_name'] ?? __('common.unknown')) ?> · <?= e(date('Y-m-d', strtotime($t['created_at']))) ?></em>
          </div>
          <div class="trow__n">
            <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= (int)$t['posts_count'] ?></i>
            <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.9"/><circle cx="12" cy="12" r="2.4" stroke="currentColor" stroke-width="1.9"/></svg> <?= (int)$t['views'] ?></i>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- 主题列表 -->
      <div class="subhead reveal">
        <h2><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M4 6h.01M4 12h.01M4 18h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg> <?= \App\Core\__('forum.thread') ?><?= \App\Core\__('ui2b.0124') ?></h2>
        <span style="margin-left:auto;font-family:var(--font-mono);font-size:.74rem;color:var(--faint)"><?= \App\Core\__('forum.thread') ?> / <?= \App\Core\__('forum.author') ?> / <?= \App\Core\__('forum.replies') ?> / <?= \App\Core\__('forum.views') ?> / <?= \App\Core\__('forum.last_reply') ?></span>
      </div>

      <?php if (empty($normalThreads)): ?>
        <div class="empty">
          <h3><?= \App\Core\__('forum.no_threads') ?></h3>
        </div>
      <?php else: ?>
      <div class="board reveal">
        <?php foreach ($normalThreads as $t): $initial = mb_strtoupper(mb_substr((string)($t['author_name'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8'); ?>
        <a class="trow" href="<?= thread_url($t) ?>">
          <span class="av av--lg"><?= e($initial) ?></span>
          <div class="trow__t">
            <b>
              <?php if ((int)$t['is_featured'] === 1): ?><span class="tag tag--hot"><?= \App\Core\__('forum.featured') ?></span> <?php endif; ?>
              <?= e($t['title']) ?>
              <?php if ((int)$t['is_locked'] === 1): ?> <?= $lockSvg ?><?php endif; ?>
            </b>
            <em>
              <?= e($t['author_name'] ?? __('common.unknown')) ?>
              · <?= e(date('Y-m-d', strtotime($t['created_at']))) ?>
              <?php if (!empty($t['last_post_at']) && !empty($t['last_post_name'])): ?> · <?= \App\Core\__('forum.by') ?> <?= e($t['last_post_name']) ?> <?= \App\Core\__('forum.reply') ?><?php endif; ?>
            </em>
          </div>
          <div class="trow__n">
            <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= (int)$t['posts_count'] ?></i>
            <i><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.9"/><circle cx="12" cy="12" r="2.4" stroke="currentColor" stroke-width="1.9"/></svg> <?= (int)$t['views'] ?></i>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

    <?php endif; ?>

    <?= pager('/forums/boards/' . $board['slug'], $page, $totalPages) ?>
  </div>
</section>