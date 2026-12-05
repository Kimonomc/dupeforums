<?php /** 用户管理 —— heiziyuan admin-users.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, money, pager, level_name_cn};
use App\Core\DB;
use App\Core\View;

$users = $users ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;



// 用户分组计数（只读展示数据）
$cAdmin = $cUser = $cBanned = 0;
try {
    $cAdmin = (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND role='admin'");
    $cUser = (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND role='user'");
    $cBanned = (int)DB::scalar("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status='banned'");
} catch (\Throwable $ex) {
    // 忽略
}
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_cc3347aa') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_cc3347aa') ?></h1><p><?= \App\Core\__('ui2b.0118') ?><?= (int)$total ?><?= \App\Core\__('ui2b.0027') ?><?= $cAdmin ?><?= \App\Core\__('ui2b.0036') ?><?= $cUser ?><?= \App\Core\__('ui2b.0037') ?></p></div>
    <div class="act">
      <button class="abtn abtn--outline" type="button"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v10M8 10l4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_d4588bff') ?></button>
    </div>
  </div>

  <div class="abtoolbar">
    <div class="apills">
      <a href="<?= url('/admin/users') ?>" class="on"><?= \App\Core\__('ui2.ui_c1a42655') ?><span class="n"><?= (int)$total ?></span></a>
      <a href="<?= url('/admin/users') ?>"><?= \App\Core\__('ui2.ui_525d3939') ?><span class="n"><?= $cAdmin ?></span></a>
      <a href="<?= url('/admin/users') ?>"><?= \App\Core\__('ui2.ui_56d922c1') ?><span class="n"><?= $cUser ?></span></a>
      <a href="<?= url('/admin/users') ?>"><?= \App\Core\__('ui2.ui_c21068a8') ?><span class="n"><?= $cBanned ?></span></a>
    </div>
  </div>

  <div class="abtoolbar">
    <form class="admsearch" id="user-search" action="<?= url('/admin/users') ?>" method="get">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      <input type="text" name="q" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_8c0a45d8')) ?>" />
    </form>
    <select class="aselect" style="width:auto;min-width:140px">
      <option><?= \App\Core\__('ui2.ui_a7db6001') ?></option>
      <option>Lv.1</option><option>Lv.2</option><option>Lv.3</option><option>Lv.4</option><option>Lv.5</option>
      <option>Lv.6</option><option>Lv.7</option><option>Lv.8</option><option>Lv.9</option><option>Lv.10</option>
    </select>
    <button class="abtn abtn--primary abtn--sm" type="submit" form="user-search"><?= \App\Core\__('ui2.ui_9d6bf766') ?></button>
  </div>

  <div class="acard">
    <div class="atbl atbl--card">
      <div class="atbl__h a-users"><span><?= \App\Core\__('ui2.ui_eb7d625d') ?></span><span><?= \App\Core\__('ui2.ui_eafc4797') ?></span><span><?= \App\Core\__('ui2.ui_48a3cd02') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_5eb1c5f9') ?></span><span class="hide-s"><?= \App\Core\__('ui2.ui_bbb5f607') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>

      <?php foreach ($users as $u): ?>
      <?php
        $av = !empty($u['avatar']) ? url('/' . ltrim($u['avatar'], '/')) : '';
        $isAdmin = $u['role'] === 'admin';
      ?>
      <div class="atr a-users">
        <span class="acellu">
          <?php if ($av !== ''): ?>
          <span class="av" style="padding:0;overflow:hidden;background:none"><img src="<?= e($av) ?>" alt="<?= e($u['username']) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <?php else: ?>
          <span class="av vf-av"><?= e(mb_strtoupper(mb_substr((string)$u['username'], 0, 1))) ?></span>
          <?php endif; ?>
          <span><b><?= e($u['username']) ?></b><em><?= \App\Core\__('ui2b.0159') ?><?= e(substr((string)$u['created_at'], 0, 10)) ?></em></span>
        </span>
        <span>
          <form method="post" action="<?= url('/admin/users/' . (int)$u['id'] . '/role') ?>" style="display:inline">
            <?= csrf_field() ?>
            <select class="aselect" name="role" onchange="this.form.submit()" style="min-width:96px;padding:6px 26px 6px 10px;font-size:.76rem">
              <?php foreach (['user', 'admin'] as $rr): ?>
              <option value="<?= $rr ?>" <?= $u['role'] === $rr ? 'selected' : '' ?>><?= $rr === 'admin' ? \App\Core\__('ui2c.0196') : \App\Core\__('ui2c.0178') ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </span>
        <span>
          <?php if (!empty($u['level_number'])): ?>
          <span class="alv">Lv.<?= (int)$u['level_number'] ?></span>
          <?php elseif (!empty($u['level_name'])): ?>
          <span class="d"><?= e(level_name_cn($u['level_name'])) ?></span>
          <?php else: ?>
          <span class="d">—</span>
          <?php endif; ?>
        </span>
        <span class="num hide-s"><?= money($u['balance']) ?></span>
        <span class="num hide-s"><?= (int)($u['resources_count'] ?? 0) ?></span>
        <span class="acts">
          <details>
            <summary class="abtn abtn--outline abtn--sm" style="list-style:none;cursor:pointer"><?= \App\Core\__('ui2.ui_d3e43506') ?></summary>
            <form method="post" action="<?= url('/admin/users/' . (int)$u['id'] . '/balance') ?>" style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
              <?= csrf_field() ?>
              <input class="ainput" type="number" step="0.01" name="amount" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_4329d421')) ?>" style="width:88px;padding:6px 9px" />
              <input class="ainput" type="text" name="note" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_252c1fb8')) ?>" style="width:110px;padding:6px 9px" />
              <button class="abtn abtn--primary abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_9d038db1') ?></button>
            </form>
          </details>
          <form method="post" action="<?= url('/admin/users/' . (int)$u['id'] . '/impersonate') ?>" style="display:inline" onsubmit="return confirm(<?= e(json_encode('确定以 ' . $u['username'] . ' 的身份登录？')) ?>)">
            <?= csrf_field() ?>
            <button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_ab8f21dc') ?></button>
          </form>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <?= pager('/admin/users', $page, $totalPages) ?>
  </div>
</div>