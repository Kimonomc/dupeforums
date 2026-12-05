<?php /** 分类管理 —— heiziyuan admin-categories.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field};
use App\Core\View;

$cats = $cats ?? [];
$rootCats = array_filter($cats, fn($c) => $c['parent_id'] === null);
$cRoot = count($rootCats);
$cChild = count($cats) - $cRoot;



View::pushScript(<<<'HTML'
<script>
function toggleEdit(id){var row=document.getElementById('edit-row-'+id);if(row)row.style.display=(row.style.display==='none')?'':'none';}
function toggleDelete(id,count){var row=document.getElementById('del-row-'+id);var span=document.getElementById('del-count-'+id);if(span)span.textContent=count;if(row)row.style.display=(row.style.display==='none')?'':'none';}
</script>
HTML);
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_0d1666ac') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_0d1666ac') ?></h1><p><?= \App\Core\__('ui2b.0118') ?><?= count($cats) ?><?= \App\Core\__('ui2b.0018') ?><?= $cRoot ?><?= \App\Core\__('ui2b.0010') ?><?= $cChild ?><?= \App\Core\__('ui2b.0012') ?></p></div>
  </div>

  <div class="acols vf-cols-left">
    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_f3d105e8') ?></h3></div>
      <div class="acard__b">
        <form method="post" action="<?= url('/admin/categories/create') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_0a753cde') ?></label><input class="ainput" type="text" name="name" required maxlength="64" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_afd38c1a')) ?>" /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_f60ea592') ?></label>
            <select class="aselect" name="parent_id">
              <option value=""><?= \App\Core\__('ui2.ui_dced7df0') ?></option>
              <?php foreach ($rootCats as $r): ?>
              <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_cbf3310a') ?></label><input class="ainput" type="text" name="slug" required maxlength="64" pattern="[A-Za-z0-9-]+" placeholder="minecraft-datapacks" /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_7c08c815') ?></label><input class="ainput" type="number" name="sort_order" value="0" min="0" /></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_99973db1') ?></label><textarea class="atextarea" name="description" maxlength="255" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_ff3174e2')) ?>"></textarea></div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_e7401bae') ?></label>
            <input class="ainput" type="text" name="icon" maxlength="255" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_92c6896b')) ?>" />
            <span class="hint"><?= \App\Core\__('ui2.ui_8ed8464a') ?></span>
          </div>
          <div class="afield"><label><?= \App\Core\__('ui2.ui_78f22e0e') ?></label><input class="ainput" type="file" name="icon_file" accept="image/*" /></div>
          <button class="abtn abtn--primary" type="submit"><?= \App\Core\__('ui2.ui_182e51d7') ?></button>
        </form>
      </div>
    </div>

    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_bb8e9e55') ?><span class="cnt"><?= count($cats) ?><?= \App\Core\__('ui2b.0009') ?></span></h3></div>
      <?php if (empty($cats)): ?>
      <div class="acard__b">
        <div class="aempty">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h7v7H4zM13 6h7v7h-7zM4 15h7v4H4zM13 15h7v4h-7z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
          <h3><?= \App\Core\__('ui2.ui_7d47bf2d') ?></h3><p><?= \App\Core\__('ui2.ui_3a4971af') ?></p>
        </div>
      </div>
      <?php else: ?>
      <div class="atbl atbl--card">
        <div class="atbl__h a-cats"><span><?= \App\Core\__('ui2.ui_bb5883b8') ?></span><span><?= \App\Core\__('ui2.ui_f60ea592') ?></span><span><?= \App\Core\__('ui2.ui_42f48252') ?></span><span><?= \App\Core\__('ui2.ui_7c08c815') ?></span><span><?= \App\Core\__('ui2.ui_fcf0e784') ?></span><span><?= \App\Core\__('ui2.ui_09f3acbc') ?></span></div>

        <?php foreach ($cats as $c): ?>
        <?php $cid = (int)$c['id']; $resCount = (int)$c['res_count']; ?>
        <div class="atr a-cats">
          <span class="acellu">
            <img src="<?= e(\App\Core\category_icon_url($c)) ?>" alt="<?= e($c['name']) ?>" />
            <span><b><?= e($c['name']) ?></b><em><?= e($c['slug']) ?></em></span>
          </span>
          <span class="d"><?= e($c['parent_name'] ?? '—') ?></span>
          <span class="num"><?= $resCount ?></span>
          <span class="num"><?= (int)$c['sort_order'] ?></span>
          <span class="num"><?= e($c['type']) ?></span>
          <span class="acts">
            <button type="button" class="abtn abtn--outline abtn--sm" onclick="toggleEdit(<?= $cid ?>)"><?= \App\Core\__('ui2.ui_e2426dd6') ?></button>
            <a class="abtn abtn--ghost abtn--sm" href="<?= url('/categories/' . e($c['slug'])) ?>" target="_blank"><?= \App\Core\__('ui2.ui_36352a08') ?></a>
            <?php if ($resCount > 0): ?>
            <button type="button" class="abtn abtn--ghost abtn--sm vf-danger" onclick="toggleDelete(<?= $cid ?>, <?= $resCount ?>)"><?= \App\Core\__('ui2.ui_9686ce83') ?></button>
            <?php else: ?>
            <form method="post" action="<?= url('/admin/categories/' . $cid . '/delete') ?>" style="display:inline" onsubmit="return confirm(<?= e(json_encode('确定删除分类「' . $c['name'] . '」？')) ?>)">
              <?= csrf_field() ?>
              <button type="submit" class="abtn abtn--ghost abtn--sm vf-danger"><?= \App\Core\__('ui2.ui_9686ce83') ?></button>
            </form>
            <?php endif; ?>
          </span>
        </div>

        <div id="edit-row-<?= $cid ?>" style="display:none;border-top:1px solid var(--line);background:var(--paper)">
          <div class="acard__b">
            <form method="post" action="<?= url('/admin/categories/' . $cid . '/update') ?>" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <div class="aformrow">
                <div class="afield"><label><?= \App\Core\__('ui2.ui_eef16f23') ?></label><input class="ainput" type="text" name="name" value="<?= e($c['name']) ?>" required maxlength="64" /></div>
                <div class="afield"><label>Slug</label><input class="ainput" type="text" name="slug" value="<?= e($c['slug']) ?>" required maxlength="64" pattern="[A-Za-z0-9-]+" /></div>
                <div class="afield"><label><?= \App\Core\__('ui2.ui_f60ea592') ?></label>
                  <select class="aselect" name="parent_id">
                    <option value=""><?= \App\Core\__('ui2.ui_dced7df0') ?></option>
                    <?php foreach ($rootCats as $r): ?>
                    <?php if ((int)$r['id'] === $cid) continue; ?>
                    <option value="<?= (int)$r['id'] ?>" <?= (int)$c['parent_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="afield"><label><?= \App\Core\__('ui2.ui_7c08c815') ?></label><input class="ainput" type="number" name="sort_order" value="<?= (int)$c['sort_order'] ?>" min="0" /></div>
                <div class="afield"><label><?= \App\Core\__('ui2.ui_99973db1') ?></label><input class="ainput" type="text" name="description" value="<?= e($c['description'] ?? '') ?>" maxlength="255" /></div>
                <div class="afield"><label><?= \App\Core\__('ui2.ui_e7401bae') ?></label>
                  <input class="ainput" type="text" name="icon" value="<?= e($c['icon'] ?? '') ?>" maxlength="255" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_92c6896b')) ?>" />
                  <span class="hint"><?= \App\Core\__('ui2.ui_8ed8464a') ?></span>
                </div>
                <div class="afield"><label><?= \App\Core\__('ui2.ui_78f22e0e') ?></label><input class="ainput" type="file" name="icon_file" accept="image/*" /></div>
                <div class="afield" style="flex:0 0 auto"><label><?= \App\Core\__('ui2.ui_a9f47b80') ?></label>
                  <img src="<?= e(\App\Core\category_icon_url($c)) ?>" alt="<?= e($c['name']) ?>" style="width:32px;height:32px;border-radius:8px;object-fit:cover" />
                </div>
                <?php if (!empty($c['icon'])): ?>
                <div class="afield" style="flex:0 0 auto">
                  <label class="acheck"><input type="checkbox" name="icon_clear" value="1" /> <?= \App\Core\__('ui2.ui_1eaf7d95') ?></label>
                </div>
                <?php endif; ?>
                <button class="abtn abtn--primary abtn--sm" type="submit"><?= \App\Core\__('ui2.ui_91861781') ?></button>
                <button class="abtn abtn--ghost abtn--sm" type="button" onclick="toggleEdit(<?= $cid ?>)"><?= \App\Core\__('ui2.ui_831a09aa') ?></button>
              </div>
            </form>
          </div>
        </div>

        <div id="del-row-<?= $cid ?>" style="display:none;border-top:1px solid var(--line);background:var(--hot-soft)">
          <div class="acard__b">
            <form method="post" action="<?= url('/admin/categories/' . $cid . '/delete') ?>">
              <?= csrf_field() ?>
              <p style="margin:0 0 12px;font-size:.85rem"><?= \App\Core\__('ui2.ui_13d0ad00') ?> <b id="del-count-<?= $cid ?>"><?= $resCount ?></b> <?= \App\Core\__('ui2.ui_12fb87b8') ?></p>
              <div class="aformrow">
                <div class="afield" style="flex:1"><label><?= \App\Core\__('ui2.ui_290450d1') ?></label>
                  <select class="aselect" name="move_to" required>
                    <option value=""><?= \App\Core\__('ui2.ui_2300e019') ?></option>
                    <?php foreach ($cats as $t): ?>
                    <?php if ((int)$t['id'] === $cid) continue; ?>
                    <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?> (<?= e($t['slug']) ?>) — <?= (int)$t['res_count'] ?><?= \App\Core\__('ui2b.0085') ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button class="abtn abtn--primary abtn--sm" type="submit" onclick="return confirm(<?= e(json_encode('确定迁移并删除该分类？')) ?>)"><?= \App\Core\__('ui2.ui_a8117df2') ?></button>
                <button class="abtn abtn--ghost abtn--sm" type="button" onclick="toggleDelete(<?= $cid ?>, 0)"><?= \App\Core\__('ui2.ui_831a09aa') ?></button>
              </div>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="acard__f"><span class="ahint2" style="margin:0"><?= \App\Core\__('ui2.ui_8448297b') ?></span></div>
      <?php endif; ?>
    </div>
  </div>
</div>