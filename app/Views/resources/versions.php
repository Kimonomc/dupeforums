<?php /** 版本历史 —— heiziyuan versions.html 结构（1:1 布局）+ PHP 数据绑定 */
use App\Core\Auth;
use App\Services\MinecraftVersionService;
use function App\Core\{__, e, url, resource_url, price, csrf_field};

$r = $r ?? null;
$versions = $versions ?? [];
$subscribed = $subscribed ?? false;
$subscriberCount = $subscriberCount ?? 0;
$me = Auth::user();
$isAdmin = $me && Auth::isAdmin();
$isOwner = $me && $r && (int)$me['id'] === (int)$r['user_id'];
// 作者/管理员无需购买即可下载；其他用户需已购买（前端仅展示链接，后端会校验）
$canDownload = $isAdmin || $isOwner;
if (!$canDownload && $me && $r) {
    $canDownload = (bool)(new \App\Models\Resource())->isPurchased((int)$r['id'], (int)$me['id']);
}

if (!$r) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('resource.not_found')) . '</h3></div></div></section>';
    return;
}

$latest = !empty($versions) ? $versions[0] : null;
$mcVers = MinecraftVersionService::compactVersions($r['mc_version'] ?? null, $r['mc_edition'] ?? null);
$mcVerText = !empty($mcVers) ? implode(' – ', $mcVers) : '—';
$initial = mb_strtoupper(mb_substr((string)$r['title'], 0, 2, 'UTF-8'), 'UTF-8');

// 页面专属样式（heiziyuan versions.html 页 <style> 原样迁移）

?>
<section class="page">
<div class="wrap">
  <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
    <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <a href="<?= url('/resources') ?>"><?= \App\Core\__('resource.market') ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <a href="<?= resource_url($r) ?>"><?= e($r['title']) ?></a>
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span><?= \App\Core\__('resource.versions_history') ?></span>
  </nav>
  <div class="pagehead">
    <div>
      <h1><?= \App\Core\__('resource.versions_history') ?><span class="cnt"><?= \App\Core\__('ui2b.0118') ?><?= count($versions) ?><?= \App\Core\__('ui2b.0025') ?></span></h1>
      <p class="lead"><?= e($r['title']) ?><?= \App\Core\__('ui2b.0079') ?></p>
    </div>
    <div class="act">
      <a class="btn btn--outline" href="<?= resource_url($r) ?>"><?= \App\Core\__('resource.back_to_resource') ?></a>
      <?php if (\App\Core\Auth::check()): ?>
      <form method="post" action="<?= url('/resources/' . (int)$r['id'] . '/subscribe') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button class="btn <?= !empty($subscribed) ? 'btn--outline' : 'btn--primary' ?>" type="submit"><?= !empty($subscribed) ? __('resource.unsubscribe_updates') : __('resource.subscribe_updates') ?><?php if (!empty($subscriberCount)): ?> · <?= (int)$subscriberCount ?><?php endif; ?></button>
      </form>
      <?php else: ?>
      <a class="btn btn--primary" href="<?= url('/login') ?>"><?= \App\Core\__('resource.subscribe_updates') ?></a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="wrap">
  <?php if ($latest): ?>
  <div class="pnl vf-note reveal"><?= \App\Core\__('ui2.ui_b09b21bf') ?> <b>v<?= e($latest['version']) ?></b><?= \App\Core\__('ui2b.0190') ?><?= e(date('Y-m-d', strtotime($latest['created_at']))) ?><?php if (!empty($latest['original_filename'])): ?><?= \App\Core\__('ui2b.0193') ?><code><?= e($latest['original_filename']) ?></code><?php endif; ?></div>
  <?php endif; ?>

  <div class="layout">
    <aside class="side">
      <div class="panel reveal">
        <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_ef57d18a') ?></div>
        <div class="vf-rcv">
          <?php if (!empty($r['cover_image'])): ?>
          <img src="<?= e(url('/' . ltrim($r['cover_image'], '/'))) ?>" alt="<?= e($r['title']) ?>" />
          <?php else: ?>
          <b><?= e($initial) ?></b>
          <?php endif; ?>
        </div>
        <div class="vf-info">
          <div><span><?= \App\Core\__('ui2.ui_3da354e9') ?></span><b><?= e($r['title']) ?></b></div>
          <div><span><?= \App\Core\__('ui2.ui_f38ee499') ?></span><b><a href="<?= url('/member/' . (int)$r['user_id']) ?>" style="color:var(--brand)"><?= e($r['author_name'] ?? __('common.unknown')) ?></a></b></div>
          <div><span><?= \App\Core\__('ui2.ui_a494f915') ?></span><b class="gold"><?= !empty($r['is_free']) ? __('common.free') : price((float)$r['price'], $r['currency'] ?? 'gold') ?></b></div>
          <div><span><?= \App\Core\__('ui2.ui_13b3cbaf') ?></span><b><?= (int)($r['sales_count'] ?? 0) ?></b></div>
          <div><span><?= \App\Core\__('ui2.ui_faf6e5c1') ?></span><b><?= e(number_format((float)($r['rating_avg'] ?? 0), 1)) ?></b></div>
          <div><span><?= \App\Core\__('ui2.ui_bb5883b8') ?></span><b><?= e($r['category_name'] ?? __('common.category')) ?></b></div>
        </div>
      </div>

      <div class="panel reveal">
        <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_e1f2eb9d') ?></div>
        <div class="vf-swt">
          <span><?= \App\Core\__('ui2.ui_a2e54383') ?></span>
          <label class="sw"><input type="checkbox" checked /><i></i><?= \App\Core\__('ui2.ui_fae310e0') ?></label>
        </div>
        <p class="ahint"><?= \App\Core\__('ui2.ui_0fcdb137') ?></p>
        <a class="btn btn--outline" href="<?= url('/settings') ?>" style="display:flex;width:100%;margin-top:14px"><?= \App\Core\__('ui2.ui_7eb28816') ?></a>
      </div>
    </aside>

    <div>
      <?php if (empty($versions)): ?>
      <div class="empty reveal">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v18M5 8h14M5 16h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        <h3><?= \App\Core\__('resource.no_versions') ?></h3>
        <p><?= \App\Core\__('ui2.ui_d3efbea9') ?></p>
      </div>
      <?php else: ?>
      <?php if ($canDownload): ?>
      <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap">
        <button id="vf-start-sort" class="btn btn--outline btn--sm" type="button"><?= \App\Core\__('ui2.ui_84f0eeee') ?></button>
        <button id="vf-save-sort" class="btn btn--primary btn--sm" type="button" hidden><?= \App\Core\__('ui2.ui_f902925c') ?></button>
        <span style="font-size:.78rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_59eb2386') ?></span>
      </div>
      <?php endif; ?>
      <div class="dtable reveal" id="vf-table">
        <div class="drow drow--h vf-vrow">
          <span><?= \App\Core\__('ui2.ui_c5262d18') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_ba1fd909') ?></span><span><?= \App\Core\__('ui2.ui_f32ce9f9') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_27af89ca') ?></span><span><?= \App\Core\__('ui2.ui_117327f5') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span>
        </div>
        <?php foreach ($versions as $i => $v): ?>
        <div class="drow vf-vrow" data-vid="<?= (int)$v['id'] ?>">
          <span class="vf-ver"><?php if ($i === 0): ?><span class="tag tag--mint"><?= \App\Core\__('ui2.ui_cca446b5') ?></span><?php endif; ?><b>v<?= e($v['version']) ?></b></span>
          <span class="d hide-s"><?= e($v['original_filename'] ?: '—') ?></span>
          <span class="vf-mono">—</span>
          <span class="hide-s vf-mono"><?= e($mcVerText) ?></span>
          <span class="vf-mono"><?= e(date('Y-m-d H:i', strtotime($v['created_at']))) ?></span>
          <span class="vf-vact">
            <span class="vf-sort-btns" style="display:none;gap:4px">
              <button type="button" class="vf-up btn btn--outline btn--sm" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_29d1e5df')) ?>">↑</button>
              <button type="button" class="vf-down btn btn--outline btn--sm" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_83de9454')) ?>">↓</button>
            </span>
            <?php if ($canDownload): ?>
            <a class="btn btn--outline btn--sm" href="<?= url('/resources/' . $r['id'] . '/download-version/' . (int)$v['id']) ?>"><?= \App\Core\__('common.download') ?></a>
            <?php else: ?>
            <span class="vf-mono"><?= \App\Core\__('resource.need_buy') ?></span>
            <?php endif; ?>
            <?php if (!empty($v['changelog'])): ?><span class="vf-log" title="<?= e($v['changelog']) ?>"><?= e($v['changelog']) ?></span><?php endif; ?>
          </span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <p class="mutedx" style="font-size:.76rem;color:var(--faint);margin-top:12px"><?= \App\Core\__('resource.embed_user_note') ?></p>
    </div>
  </div>
</div>
<?php if ($canDownload): ?>
<script>
(function(){
  var startBtn=document.getElementById('vf-start-sort');
  var saveBtn=document.getElementById('vf-save-sort');
  if(!startBtn) return;
  var table=document.getElementById('vf-table');
  var sorting=false;
  function rows(){ return table.querySelectorAll('.drow[data-vid]'); }
  startBtn.addEventListener('click',function(){
    sorting=!sorting;
    document.querySelectorAll('.vf-sort-btns').forEach(function(b){ b.style.display=sorting?'inline-flex':'none'; });
    startBtn.textContent=sorting?'完成排序':'⇅ 排序版本';
    saveBtn.hidden=!sorting;
  });
  table.addEventListener('click',function(e){
    var up=e.target.closest('.vf-up'), down=e.target.closest('.vf-down');
    if(!up && !down) return;
    e.preventDefault();
    var row=e.target.closest('.drow[data-vid]');
    if(!row) return;
    if(up && row.previousElementSibling && row.previousElementSibling.classList.contains('drow')){
      row.parentNode.insertBefore(row, row.previousElementSibling);
    } else if(down && row.nextElementSibling && row.nextElementSibling.classList.contains('drow')){
      row.parentNode.insertBefore(row.nextElementSibling, row);
    }
  });
  saveBtn.addEventListener('click',function(){
    var ids=[];
    rows().forEach(function(r){ ids.push(r.getAttribute('data-vid')); });
    var fd=new FormData();
    fd.append('_csrf','<?= e(\App\Core\Csrf::token()) ?>');
    fd.append('order',ids.join(','));
    saveBtn.disabled=true; saveBtn.textContent='保存中…';
    fetch('<?= url('/resources/' . (int)$r['id'] . '/versions/reorder') ?>',{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){return r.json();})
      .then(function(j){ saveBtn.textContent=j.code===0?'已保存':'失败'; setTimeout(function(){location.reload();},800); })
      .catch(function(){ saveBtn.textContent='网络错误'; saveBtn.disabled=false; });
  });
})();
</script>
<?php endif; ?>
</section>
