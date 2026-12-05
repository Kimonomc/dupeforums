<?php /** 版主管理面板 —— heiziyuan moderator.html 结构 + PHP 数据绑定（负责版块 / 主题管理） */
use function App\Core\{__, e, url, csrf_field, time_ago, thread_url};
$boards = $boards ?? [];

// 版块图标
$fmIcon = static function (string $slug, string $name): string {
    $key = mb_strtolower($slug . ' ' . $name, 'UTF-8');
    foreach (['plugin' => 'fm-plugin.png', \App\Core\__('ui2c.0140') => 'fm-plugin.png', 'build' => 'fm-build.png', \App\Core\__('ui2c.0118') => 'fm-build.png',
              'help' => 'fm-help.png', \App\Core\__('ui2c.0169') => 'fm-help.png', 'notice' => 'fm-notice.png', \App\Core\__('ui2c.0056') => 'fm-notice.png',
              'rule' => 'fm-rules.png', \App\Core\__('ui2c.0214') => 'fm-rules.png', 'staff' => 'fm-staff.png', \App\Core\__('ui2c.0183') => 'fm-staff.png'] as $needle => $file) {
        if (mb_strpos($key, $needle) !== false) return $file;
    }
    return 'fm-discuss.png';
};

$totalTopics = 0;
$totalPosts = 0;
$totalRecent = 0;
foreach ($boards as $b) {
    $totalTopics += (int)($b['topics_count'] ?? 0);
    $totalPosts += (int)($b['posts_count'] ?? 0);
    $totalRecent += count($b['recent_threads'] ?? []);
}


?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums') ?>"><?= \App\Core\__('nav.forums') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= \App\Core\__('forum.mod_panel') ?></span>
    </nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('forum.mod_panel') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_031fbc60') ?></p></div>
    </div>
  </div>

  <div class="wrap">
    <?php if (empty($boards)): ?>
      <div class="empty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        <h3><?= \App\Core\__('forum.no_mod_assigned') ?></h3>
      </div>
    <?php else: ?>

    <div class="st4 reveal" style="margin-bottom:16px">
      <div><span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span><b><?= count($boards) ?></b><span><?= \App\Core\__('ui2.ui_717214ca') ?></span></div>
      <div><span class="ico" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span><b><?= (int)$totalTopics ?></b><span><?= \App\Core\__('ui2.ui_c47410e5') ?></span></div>
      <div><span class="ico" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 11h16M4 16h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><b><?= (int)$totalPosts ?></b><span><?= \App\Core\__('ui2.ui_890e873d') ?></span></div>
      <div><span class="ico" style="background:var(--hot-soft);color:var(--hot)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.2" stroke="currentColor" stroke-width="1.9"/><path d="M12 7.5V12l3 1.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span><b><?= (int)$totalRecent ?></b><span><?= \App\Core\__('ui2.ui_9dc56d33') ?></span></div>
    </div>

    <div class="pnl reveal">
      <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><h3><?= \App\Core\__('ui2.ui_717214ca') ?></h3><span class="sp"><?= count($boards) ?><?= \App\Core\__('ui2b.0023') ?></span></div>
      <?php foreach ($boards as $b): ?>
      <div class="bcard">
        <span class="bcard__i"><img src="<?= e(url('/assets/blocks/' . $fmIcon((string)$b['slug'], (string)$b['name']))) ?>" alt="<?= e($b['name']) ?>" /></span>
        <div class="bcard__t"><b><a href="<?= url('/forums/boards/' . $b['slug']) ?>"><?= e($b['name']) ?></a></b><p><?= e(($b['description'] ?? '') !== '' ? $b['description'] : __('forum.no_description')) ?> · <?= e($b['slug']) ?> · <?= \App\Core\__('forum.mod_threads', ['n' => (int)($b['topics_count'] ?? 0), 'm' => (int)($b['posts_count'] ?? 0)]) ?></p></div>
        <div class="vf-binfo"><span><?= e($b['forum_name'] ?? '') ?></span><em><?= e($b['slug']) ?></em></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="pnl reveal">
      <div class="pnl__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 11h16M4 16h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><h3><?= \App\Core\__('ui2.ui_eb9e1cb7') ?></h3><span class="sp"><?= \App\Core\__('forum.mod_assigned') ?> <?= count($boards) ?> <?= \App\Core\__('forum.mod_assigned2') ?></span></div>
      <div class="dtable">
        <div class="drow drow--h vf-throw">
          <span><?= \App\Core\__('forum.thread') ?></span><span class="hide-s"><?= \App\Core\__('forum.board_label') ?></span><span><?= \App\Core\__('forum.author') ?></span><span><?= \App\Core\__('common.status') ?></span><span style="text-align:right"><?= \App\Core\__('forum.manage_action') ?></span>
        </div>
        <?php
          $hasRows = false;
          foreach ($boards as $b):
            foreach (($b['recent_threads'] ?? []) as $t):
              $hasRows = true;
              $sticky = (int)$t['is_sticky'] === 1;
              $locked = (int)$t['is_locked'] === 1;
              $featured = (int)$t['is_featured'] === 1;
              $deleted = !empty($t['deleted_at']);
        ?>
        <div class="drow vf-throw">
          <span class="t"><a href="<?= thread_url($t) ?>"><?= e($t['title']) ?></a><em class="vf-browse"><?= (int)$t['views'] ?> <?= \App\Core\__('forum.views') ?><?php if ($deleted): ?> · <span class="vf-danger"><?= \App\Core\__('forum.deleted') ?></span><?php endif; ?></em></span>
          <span class="d hide-s"><?= e($b['name']) ?></span>
          <span class="d"><?= e($t['author_name'] ?? __('common.unknown')) ?></span>
          <span>
            <?php if ($sticky): ?><span class="tag tag--plat"><?= \App\Core\__('forum.sticky') ?></span><?php endif; ?>
            <?php if ($featured): ?><span class="tag tag--gold"><?= \App\Core\__('forum.feature') ?></span><?php endif; ?>
            <?php if ($locked): ?><span class="tag tag--soft"><?= \App\Core\__('forum.lock') ?></span><?php endif; ?>
            <?php if (!$sticky && !$featured && !$locked && !$deleted): ?><span class="tag tag--mint"><?= \App\Core\__('ui2.ui_7c816036') ?></span><?php endif; ?>
          </span>
          <span class="vf-acts">
            <form method="post" action="<?= url('/forums/threads/' . (int)$t['id'] . '/sticky') ?>">
              <?= csrf_field() ?>
              <button class="btn btn--ghost btn--sm" type="submit"><?= $sticky ? __('forum.unsticky') : __('forum.sticky') ?></button>
            </form>
            <form method="post" action="<?= url('/forums/threads/' . (int)$t['id'] . '/feature') ?>">
              <?= csrf_field() ?>
              <button class="btn btn--ghost btn--sm" type="submit"><?= $featured ? __('forum.unfeature') : __('forum.feature') ?></button>
            </form>
            <form method="post" action="<?= url('/forums/threads/' . (int)$t['id'] . '/lock') ?>">
              <?= csrf_field() ?>
              <button class="btn btn--ghost btn--sm" type="submit"><?= $locked ? __('forum.unlock') : __('forum.lock') ?></button>
            </form>
          </span>
        </div>
        <?php
            endforeach;
          endforeach;
        ?>
        <?php if (!$hasRows): ?>
        <div class="drow vf-throw"><span class="d" style="grid-column:1 / -1"><?= \App\Core\__('forum.no_threads_mod') ?></span></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel reveal" style="margin-top:16px">
      <p class="vf-note"><?= \App\Core\__('ui2.ui_0bef9d73') ?></p>
    </div>
    <?php endif; ?>
  </div>
</section>