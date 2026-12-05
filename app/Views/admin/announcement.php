<?php /** 站点公告 —— heiziyuan admin-announcement.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, excerpt};
use App\Core\View;

$notice = (string)($notice ?? '');
$versions = $versions ?? [];
$hasNotice = trim($notice) !== '';
$firstLine = trim((string)strtok($notice, "\n"));


?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_91564347') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_91564347') ?></h1><p><?= \App\Core\__('ui2.ui_a7c1cd7d') ?></p></div>
    <div class="act">
      <a class="abtn abtn--outline" href="<?= url('/') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.6-6.5 9.5-6.5S21.5 12 21.5 12s-3.6 6.5-9.5 6.5S2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.6" stroke="currentColor" stroke-width="1.9"/></svg><?= \App\Core\__('ui2.ui_0a9fda93') ?></a>
      <button class="abtn abtn--primary" type="submit" form="announcementForm"><?= \App\Core\__('ui2.ui_587a9f8a') ?></button>
    </div>
  </div>

  <div class="atip">
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 8h.01M11 12h1v5h1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span><?= \App\Core\__('ui2.ui_d658b3de') ?></span>
  </div>

  <div class="acols">
    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_d2f4b373') ?></h3></div>
      <div class="acard__b">
        <form id="announcementForm" method="post" action="<?= url('/admin/announcement') ?>">
          <?= csrf_field() ?>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_67fe7c2d') ?></label><input class="ainput" type="text" value="<?= \App\Core\e(\App\Core\__('ui2.ui_a93efb53')) ?>" /></div>
          <div class="afield">
            <label><?= \App\Core\__('ui2.ui_a757afad') ?></label>
            <textarea class="atextarea" name="notice" style="min-height:320px" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_068eb19d')) ?>"><?= e($notice) ?></textarea>
          </div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_07d65430') ?></label>
            <div>
              <label class="acheck"><input type="checkbox" checked /><?= \App\Core\__('ui2.ui_1a792854') ?></label>
              <label class="acheck"><input type="checkbox" /><?= \App\Core\__('ui2.ui_87e6a10d') ?></label>
              <label class="acheck"><input type="checkbox" /><?= \App\Core\__('ui2.ui_86f7d883') ?></label>
            </div>
          </div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_06e097df') ?></label><input class="ainput" type="text" value="2026-07-01 16:26" /></div>
          <label class="acheck"><input type="checkbox" checked /><?= \App\Core\__('ui2.ui_9daa4644') ?></label>
          <label class="acheck"><input type="checkbox" checked /><?= \App\Core\__('ui2.ui_5721163d') ?></label>
        </form>
      </div>
    </div>

    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_55e9b01b') ?></h3><span class="sp"><?= count($versions) ?><?= \App\Core\__('ui2b.0025') ?></span></div>
        <div class="acard__b">
          <?php if (empty($versions)): ?>
          <p style="margin:0;font-size:.82rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_195f2808') ?></p>
          <?php else: ?>
          <?php foreach ($versions as $vi => $v): ?>
          <div class="vf-hist">
            <div class="vf-hist__b">
              <b><?= \App\Core\__('ui2b.0168') ?><?= count($versions) - $vi ?><?= \App\Core\__('ui2b.0075') ?><?php if ($vi === 0): ?> <span class="abadge abadge--on"><?= \App\Core\__('ui2.ui_f02abc5c') ?></span><?php endif; ?></b>
              <em><?= e(date('Y-m-d H:i', strtotime((string)$v['created_at']))) ?><?php if (!empty($v['editor'])): ?> · <?= e($v['editor']) ?><?php endif; ?> · <?= e(mb_substr(trim((string)$v['content']), 0, 30)) ?><?= mb_strlen(trim((string)$v['content'])) > 30 ? '…' : '' ?></em>
            </div>
            <?php if ($vi > 0): ?>
            <form method="post" action="<?= url('/admin/announcement/rollback/' . (int)$v['id']) ?>" onsubmit="return confirm('确定回滚到<?= \App\Core\__('ui2b.0168') ?><?= count($versions) - $vi ?><?= \App\Core\__('ui2b.0075') ?>？')" style="margin:0">
              <?= csrf_field() ?>
              <button class="abtn abtn--ghost abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_cb46c55e') ?></button>
            </form>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_808d506a') ?></h3></div>
        <div class="acard__b">
          <div class="vf-banner">
            <span class="vf-banner__i"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 10v4h3l6 4V6l-6 4H5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M18 9.5a3.5 3.5 0 0 1 0 5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
            <div class="vf-banner__b">
              <b><?= e($hasNotice ? mb_substr($firstLine, 0, 60) : \App\Core\__('ui2c.0184')) ?></b>
              <p><?= $hasNotice ? excerpt($notice, 120) : \App\Core\__('ui2c.0150') ?></p>
              <a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_5447f855') ?></a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>