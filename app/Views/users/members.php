<?php /** 会员列表 —— heiziyuan members.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{__, e, url, time_ago, pager, level_label, level_name_cn, role_label};

$members = $members ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;
$resourceCount = $resourceCount ?? 0;
$purchaseCount = $purchaseCount ?? 0;
$me = Auth::user();

// 等级档位中文名（对齐 heiziyuan members.html：新手 / 学徒 / 进阶 / 专家 / 大师）
$levelTier = static function (?int $n): string {
    if ($n === null || $n <= 0) return '';
    // 档位表与 heiziyuan/ranks.html 一致：Lv.1-2 新手 / Lv.3-4 学徒 / Lv.5-6 进阶 / Lv.7-8 专家 / Lv.9+ 大师
    if ($n <= 2) return \App\Core\__('ui2c.0147');
    if ($n <= 4) return \App\Core\__('ui2c.0091');
    if ($n <= 6) return \App\Core\__('ui2c.0239');
    if ($n <= 8) return \App\Core\__('ui2c.0031');
    return \App\Core\__('ui2c.0090');
};
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('nav.members') ?></span></nav>
    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('profile.members_title') ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= (int)$total ?><?= \App\Core\__('ui2b.0035') ?></span></h1>
        <p class="lead"><?= \App\Core\__('ui2.ui_4be9b73b') ?></p>
      </div>
      <div class="act">
        <a class="btn btn--outline" href="<?= url('/badges') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_7a1aa2ba') ?></a>
        <?php if (!$me): ?>
        <a class="btn btn--primary" href="<?= url('/register') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_788d16b4') ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="wrap">
    <div class="mstat reveal">
      <div><b data-count="<?= (int)$total ?>">0</b><span><?= \App\Core\__('ui2.ui_91d9e4d3') ?></span></div>
      <div><b data-count="<?= (int)$resourceCount ?>">0</b><span><?= \App\Core\__('ui2.ui_ac799b80') ?></span></div>
      <div><b data-count="<?= (int)$purchaseCount ?>">0</b><span><?= \App\Core\__('ui2.ui_0dc0c14d') ?></span></div>
    </div>

    <?php if (empty($members)): ?>
    <div class="empty reveal">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.7"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
      <h3><?= \App\Core\__('profile.no_members') ?></h3>
    </div>
    <?php else: ?>
    <div class="mgrid">
      <?php foreach ($members as $m):
        $initial = mb_strtoupper(mb_substr((string)$m['username'], 0, 1, 'UTF-8'), 'UTF-8');
        $lv = isset($m['level_number']) && $m['level_number'] !== null ? (int)$m['level_number'] : null;
        $lvColor = !empty($m['level_color']) ? (string)$m['level_color'] : '#9e9e9e';
        $isAdmin = ($m['role'] ?? 'user') === 'admin';
      ?>
      <a class="mcard reveal" href="<?= url('/member/' . (int)$m['id']) ?>">
        <div class="mcard__t">
          <span class="av av--lg"><?= e($initial) ?></span>
          <span class="nm"><b><?= e($m['username']) ?></b><em><?= \App\Core\__('ui2b.0126') ?><?= e(time_ago((string)$m['created_at'])) ?></em></span>
        </div>
        <div class="mcard__m">
          <?php if ($lv): ?><span class="lvchip" style="--lv:<?= e($lvColor) ?>"><?= e(level_label($lv)) ?></span><?php endif; ?>
          <?php if ($isAdmin): ?>
            <span class="tag tag--hot"><?= e(role_label('admin')) ?></span>
          <?php elseif (!empty($m['level_name'])): ?>
            <span class="tag tag--soft"><?= e($levelTier($lv) !== '' ? $levelTier($lv) : level_name_cn((string)$m['level_name'])) ?></span>
          <?php endif; ?>
          <span class="sp"><?= $isAdmin ? \App\Core\__('ui2c.0202') : \App\Core\__('ui2c.0130') ?></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?= pager('/members', (int)$page, (int)$totalPages) ?>
    <?php endif; ?>
  </div>
</section>
