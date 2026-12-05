<?php /** 论坛与版块 —— heiziyuan admin-forums.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field};
use App\Core\View;

$forums = $forums ?? [];
$carousels = $carousels ?? [];

$boardImg = static function (array $b): string {
    $key = (string)($b['name'] ?? '') . ' ' . (string)($b['slug'] ?? '');
    $kw = [\App\Core\__('ui2c.0056') => 'fm-notice.png', 'notice' => 'fm-notice.png', \App\Core\__('ui2c.0214') => 'fm-rules.png', 'rule' => 'fm-rules.png',
           \App\Core\__('ui2c.0140') => 'fm-plugin.png', 'plugin' => 'fm-plugin.png', \App\Core\__('ui2c.0118') => 'fm-build.png', 'build' => 'fm-build.png',
           \App\Core\__('ui2c.0093') => 'fm-build.png', \App\Core\__('ui2c.0169') => 'fm-help.png', 'help' => 'fm-help.png', \App\Core\__('ui2c.0216') => 'fm-discuss.png',
           'discuss' => 'fm-discuss.png', \App\Core\__('ui2c.0183') => 'fm-staff.png', 'staff' => 'fm-staff.png'];
    foreach ($kw as $k => $f) {
        if (str_contains($key, $k)) return $f;
    }
    return 'fm-discuss.png';
};

$bCount = 0;
$allMods = [];
foreach ($forums as $f) {
    foreach ($f['boards'] as $b) {
        $bCount++;
        foreach ($b['moderators'] as $m) {
            $allMods[] = ['board' => $b['name'], 'user' => $m['user_name'], 'id' => (int)$m['id']];
        }
    }
}


?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_8353ae97') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_8353ae97') ?></h1><p><?= count($forums) ?><?= \App\Core\__('ui2b.0017') ?><?= $bCount ?><?= \App\Core\__('ui2b.0024') ?><?= count($carousels) ?><?= \App\Core\__('ui2b.0055') ?><?= count($allMods) ?><?= \App\Core\__('ui2b.0040') ?></p></div>
  </div>

  <div class="acard">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_f0b1dc53') ?></h3></div>
    <div class="acard__b">
      <form method="post" action="<?= url('/admin/forums/carousels/create') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="aformrow" style="margin-bottom:14px">
          <div class="afield"><label><?= \App\Core\__('ui2.ui_b7447f84') ?></label><input class="ainput" type="text" name="label" maxlength="32" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_9e5bffb9')) ?>" /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_3da354e9') ?></label><input class="ainput" type="text" name="title" maxlength="128" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_e531a8af')) ?>" /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_7650d0b0') ?></label><input class="ainput" type="text" name="link" maxlength="255" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_28aacb9a')) ?>" /></div>
        </div>
        <div class="aformrow" style="margin-bottom:14px">
          <div class="afield"><label><?= \App\Core\__('ui2.ui_99973db1') ?></label><input class="ainput" type="text" name="description" maxlength="255" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_c6ae2d98')) ?>" /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_500f3c4d') ?></label><input class="ainput" type="text" name="link_text" maxlength="64" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_5c21445c')) ?>" /></div>
        </div>
        <label class="adrop" style="display:block;cursor:pointer;margin-bottom:14px">
          <input type="file" name="image" accept="image/png,image/jpeg,image/gif,image/webp" required style="display:none" />
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 16V4M8 8l4-4 4 4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 16v3h14v-3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <b><?= \App\Core\__('ui2.ui_e0c938c0') ?></b>
          <p><?= \App\Core\__('ui2.ui_9565a85a') ?></p>
        </label>
        <button class="abtn abtn--primary abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_d7d01b1a') ?></button>
      </form>
    </div>
  </div>

  <?php if (empty($carousels)): ?>
  <div class="acard">
    <div class="acard__b">
      <div class="aempty">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.8"/><path d="m7 15 3-3 2 2 3-4 3 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <h3><?= \App\Core\__('ui2.ui_d33738e2') ?></h3><p><?= \App\Core\__('ui2.ui_8d381e37') ?></p>
      </div>
    </div>
  </div>
  <?php else: ?>
  <?php foreach ($carousels as $c): $cid = (int)$c['id']; ?>
  <div class="acard">
    <div class="acard__b">
      <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
        <span class="vf-thumb"><img src="<?= e(url('/' . ltrim((string)$c['image'], '/'))) ?>" alt="<?= e($c['title'] ?: '轮播图') ?>" /></span>
        <div style="flex:1;min-width:280px">
          <form method="post" action="<?= url('/admin/forums/carousels/' . $cid . '/update') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="aformrow" style="margin-bottom:14px">
              <div class="afield"><label><?= \App\Core\__('ui2.ui_b7447f84') ?></label><input class="ainput" type="text" name="label" maxlength="32" value="<?= e((string)$c['label']) ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_4ac26d99')) ?>" /></div>
              <div class="afield"><label><?= \App\Core\__('ui2.ui_3da354e9') ?></label><input class="ainput" type="text" name="title" maxlength="128" value="<?= e((string)$c['title']) ?>" /></div>
              <div class="afield"><label><?= \App\Core\__('ui2.ui_7c08c815') ?></label><input class="ainput" type="number" name="sort_order" value="<?= (int)$c['sort_order'] ?>" style="width:110px" /></div>
            </div>
            <div class="afield" style="margin-bottom:14px"><label><?= \App\Core\__('ui2.ui_99973db1') ?></label><textarea class="atextarea" name="description" maxlength="255" rows="2"><?= e((string)$c['description']) ?></textarea></div>
            <div class="aformrow" style="margin-bottom:14px">
              <div class="afield"><label><?= \App\Core\__('ui2.ui_394a010b') ?></label><input class="ainput" type="text" name="link" maxlength="255" value="<?= e((string)$c['link']) ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_0d201f52')) ?>" /></div>
              <div class="afield"><label><?= \App\Core\__('ui2.ui_500f3c4d') ?></label><input class="ainput" type="text" name="link_text" maxlength="64" value="<?= e((string)$c['link_text']) ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_411b23b2')) ?>" /></div>
            </div>
            <div class="afield" style="margin-bottom:14px">
              <label><?= \App\Core\__('ui2.ui_8fca71c7') ?></label>
              <input class="ainput" type="file" name="image" accept="image/*" />
              <span class="hint"><?= \App\Core\__('ui2.ui_5b4de50a') ?></span>
            </div>
            <button class="abtn abtn--primary abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_72773f9a') ?></button>
          </form>
          <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:14px;padding-top:14px;border-top:1px solid var(--line)">
            <form method="post" action="<?= url('/admin/forums/carousels/' . $cid . '/toggle') ?>" style="margin:0">
              <?= csrf_field() ?>
              <label class="asw"><input type="checkbox" <?= (int)$c['is_active'] === 1 ? 'checked' : '' ?> onchange="this.form.submit()" /><i></i><span><?= \App\Core\__('ui2.ui_155048c2') ?></span></label>
            </form>
            <form method="post" action="<?= url('/admin/forums/carousels/' . $cid . '/delete') ?>" style="margin:0" onsubmit="return confirm(<?= e(json_encode('确定删除该轮播图？')) ?>)">
              <?= csrf_field() ?>
              <button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_9686ce83') ?></button>
            </form>
            <em style="font-style:normal;margin-left:auto;font-size:.72rem;color:var(--faint);font-family:var(--font-mono);word-break:break-all"><?= \App\Core\__('ui2b.0144') ?><?= (int)$c['sort_order'] ?><?= \App\Core\__('ui2b.0006') ?><?= e((string)$c['image']) ?></em>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>

  <div class="acols" style="margin-top:16px">
    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_8d91a61b') ?></h3></div>
      <div class="acard__b">
        <?php if (empty($forums)): ?>
        <p style="margin:0;color:var(--dim);font-size:.85rem"><?= \App\Core\__('ui2.ui_e9d2ef9c') ?></p>
        <?php else: ?>
        <?php foreach ($forums as $f): ?>
        <div class="vf-group">
          <div class="vf-group__h" style="display:flex;align-items:center;gap:8px">
            <span><?= e($f['name']) ?> · <?= e($f['slug']) ?></span>
            <form method="post" action="<?= url('/admin/forums/' . (int)$f['id'] . '/delete') ?>" style="margin-left:auto" onsubmit="return confirm(<?= e(json_encode('确定删除该分区及其下所有版块？')) ?>)">
              <?= csrf_field() ?>
              <button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_e815dc41') ?></button>
            </form>
          </div>
          <?php if (empty($f['boards'])): ?>
          <p style="margin:0;font-size:.8rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_772aab3a') ?></p>
          <?php else: ?>
          <?php foreach ($f['boards'] as $b): ?>
          <div class="vf-board">
            <img src="<?= e(url('/assets/blocks/' . $boardImg($b))) ?>" alt="<?= e($b['name']) ?>" />
            <div class="vf-board__b"><b><?= e($b['name']) ?></b><span><?= e($b['slug']) ?></span></div>
            <span class="vf-board__n"><?= (int)$b['topics_count'] ?><?= \App\Core\__('ui2b.0034') ?><?= (int)$b['posts_count'] ?><?= \App\Core\__('ui2b.0052') ?></span>
            <div class="vf-board__acts">
              <details>
                <summary class="abtn abtn--soft abtn--sm" style="list-style:none;cursor:pointer"><?= \App\Core\__('ui2.ui_5db683f8') ?></summary>
                <form method="post" action="<?= url('/admin/forums/boards/' . (int)$b['id'] . '/moderator') ?>" style="margin-top:6px;display:flex;gap:6px">
                  <?= csrf_field() ?>
                  <input class="ainput" type="text" name="username" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_f5e0a7e3')) ?>" style="width:120px;padding:6px 9px" />
                  <button type="submit" class="abtn abtn--primary abtn--sm"><?= \App\Core\__('ui2.ui_0a8e595e') ?></button>
                </form>
              </details>
              <form method="post" action="<?= url('/admin/forums/boards/' . (int)$b['id'] . '/delete') ?>" style="display:inline" onsubmit="return confirm(<?= e(json_encode('确定删除该版块？')) ?>)">
                <?= csrf_field() ?>
                <button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_9686ce83') ?></button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <div class="vf-sub">
          <?php if (empty($forums)): ?>
          <p style="margin:0;font-size:.8rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_71a42bb0') ?></p>
          <?php else: ?>
          <form method="post" action="<?= url('/admin/forums/boards/create') ?>">
            <?= csrf_field() ?>
            <div class="aformrow">
              <div class="afield"><label><?= \App\Core\__('ui2.ui_8f05cd9e') ?></label>
                <select class="aselect" name="forum_id" required>
                  <?php foreach ($forums as $f): ?>
                  <option value="<?= (int)$f['id'] ?>"><?= e($f['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="afield"><label><?= \App\Core\__('ui2.ui_e2126f4a') ?></label><input class="ainput" type="text" name="name" required placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_2022baa4')) ?>" /></div>
              <div class="afield"><label><?= \App\Core\__('ui2.ui_99973db1') ?></label><input class="ainput" type="text" name="description" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_2ed222aa')) ?>" /></div>
              <button class="abtn abtn--primary abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_6944b686') ?></button>
            </div>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_fbf65b97') ?><span class="cnt"><?= count($allMods) ?><?= \App\Core\__('ui2b.0038') ?></span></h3></div>
      <div class="acard__b">
        <?php if (empty($allMods)): ?>
        <p style="margin:0;color:var(--dim);font-size:.85rem"><?= \App\Core\__('ui2.ui_19ff2f91') ?></p>
        <?php else: ?>
        <?php foreach ($allMods as $m): ?>
        <div class="vf-mod">
          <div class="vf-mod__b"><?= e($m['board']) ?> · <?= e($m['user']) ?></div>
          <form method="post" action="<?= url('/admin/forums/moderators/' . $m['id'] . '/remove') ?>" style="margin:0">
            <?= csrf_field() ?>
            <button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_6786e8dd') ?></button>
          </form>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
        <div class="vf-sub">
          <p style="margin:0;font-size:.75rem;color:var(--faint)"><?= \App\Core\__('ui2.ui_2ec38de5') ?></p>
        </div>
      </div>
    </div>
  </div>

  <div class="acard" style="margin-top:16px">
    <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_3936150b') ?></h3></div>
    <div class="acard__b">
      <form method="post" action="<?= url('/admin/forums/create') ?>">
        <?= csrf_field() ?>
        <div class="aformrow">
          <div class="afield"><label><?= \App\Core\__('ui2.ui_ef9634ab') ?></label><input class="ainput" type="text" name="name" required placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_1a6fce78')) ?>" /></div>
          <button class="abtn abtn--primary abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_7ce4d3aa') ?></button>
        </div>
      </form>
    </div>
  </div>
</div>