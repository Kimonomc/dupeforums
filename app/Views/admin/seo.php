<?php /** SEO 配置 —— heiziyuan admin-seo.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field};
use App\Core\View;

$globals = $globals ?? [];
$metas = $metas ?? [];
$sitemapStats = $sitemapStats ?? [];
$g = function (string $key, string $default = '') use ($globals): string {
    return e((string)($globals[$key] ?? $default));
};
$changefreqs = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];
$sitemapEnabled = ($globals['seo_sitemap_enabled'] ?? '1') === '1';
$sitemapTotal = array_sum($sitemapStats);
$descLen = mb_strlen(trim((string)($globals['seo_default_description'] ?? '')));
$siteNameLen = mb_strlen(trim((string)($globals['seo_site_name'] ?? '')));



$csrfToken = \App\Core\Csrf::token();
$pingUrl = url('/admin/seo/ping');
View::pushScript(<<<HTML
<script>
(function () {
  var result = document.getElementById('ping-result');
  var CSRF = "{$csrfToken}";
  var PING_URL = "{$pingUrl}";
  document.querySelectorAll('.js-ping').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!result) return;
      var orig = btn.getAttribute('data-label') || btn.textContent;
      btn.disabled = true;
      btn.textContent = '推送中…';
      result.style.display = 'none';
      var fd = new FormData();
      fd.append('_csrf', CSRF);
      fetch(PING_URL, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          result.style.display = 'block';
          result.style.padding = '12px';
          result.style.borderRadius = '10px';
          result.style.fontSize = '13px';
          if (data.ok) {
            result.style.background = 'var(--mint-soft)';
            result.style.border = '1px solid var(--mint)';
            var html = '<b>推送完成</b>，共提交 ' + (data.url_count || 0) + ' 条 URL<br>';
            var results = data.results || {};
            for (var k in results) {
              var r = results[k];
              var status = r.ok ? '✓' : '✗';
              var color = r.ok ? 'var(--mint)' : 'var(--hot)';
              html += '<span style="color:' + color + '">' + status + ' ' + k + '</span>';
              if (r.http_code) html += ' (HTTP ' + r.http_code + ')';
              if (r.message) html += ' — ' + r.message;
              if (r.error) html += ' — ' + r.error;
              html += '<br>';
            }
            result.innerHTML = html;
          } else {
            result.style.background = 'var(--hot-soft)';
            result.style.border = '1px solid var(--hot)';
            result.textContent = '推送失败：' + (data.error || '未知错误');
          }
        })
        .catch(function (err) {
          result.style.display = 'block';
          result.style.padding = '12px';
          result.style.background = 'var(--hot-soft)';
          result.style.border = '1px solid var(--hot)';
          result.style.fontSize = '13px';
          result.textContent = '请求失败：' + err.message;
        })
        .finally(function () {
          btn.disabled = false;
          btn.textContent = orig;
        });
    });
  });

  // 编辑覆盖 —— 填充到上方「单页覆盖配置」表单
  var form = document.getElementById('seo-upsert-form');
  if (form) {
    form.addEventListener('submit', function () { form.route_key.readOnly = false; });
  }
})();
function editMeta(m) {
  var form = document.getElementById('seo-upsert-form');
  if (!form) return;
  form.route_key.value = m.route_key || '';
  form.route_key.readOnly = true;
  form.label.value = m.label || '';
  form.title.value = m.title || '';
  form.description.value = m.description || '';
  form.keywords.value = m.keywords || '';
  form.og_image.value = m.og_image || '';
  form.canonical_override.value = m.canonical_override || '';
  form.robots.value = m.robots || 'index,follow';
  form.changefreq.value = m.changefreq || 'weekly';
  form.priority.value = m.priority || 0.5;
  form.include_in_sitemap.checked = m.include_in_sitemap == 1;
  form.scrollIntoView({ behavior: 'smooth', block: 'center' });
  form.route_key.style.background = '#fffde7';
}
</script>
HTML);
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_0b850b51') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_0b850b51') ?></h1><p><?= \App\Core\__('ui2.ui_75f6fa0f') ?></p></div>
    <div class="act">
      <a class="abtn abtn--outline" href="<?= url('/sitemap.xml') ?>" target="_blank" rel="noopener"><?= \App\Core\__('ui2.ui_b2935c6a') ?></a>
      <button class="abtn abtn--primary js-ping" type="button" id="ping-btn" data-label="<?= \App\Core\__('ui2c.0139') ?>"><?= \App\Core\__('ui2.ui_a9d350f6') ?></button>
    </div>
  </div>

  <div class="astats">
    <div class="astat">
      <span class="ico vf-i-b"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 12h17M12 3.5c-2.6 3-2.6 14 0 17M12 3.5c2.6 3 2.6 14 0 17" stroke="currentColor" stroke-width="1.7"/></svg></span>
      <b><?= (int)$sitemapTotal ?></b><span><?= \App\Core\__('ui2.ui_ac3b5c87') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-g"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 12h7M9 16h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= (int)($sitemapStats['resources'] ?? 0) ?></b><span><?= \App\Core\__('ui2b.0182') ?><?= (int)($sitemapStats['threads'] ?? 0) ?><?= \App\Core\__('ui2b.0034') ?><?= (int)($sitemapStats['boards'] ?? 0) ?><?= \App\Core\__('ui2b.0076') ?><?= (int)($sitemapStats['categories'] ?? 0) ?><?= \App\Core\__('ui2b.0042') ?><?= (int)($sitemapStats['static'] ?? 0) ?><?= \App\Core\__('ui2b.0096') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-d"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.4l6.1-.8L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span>
      <b><?= count($metas) ?></b><span><?= \App\Core\__('ui2.ui_50f57f58') ?></span>
    </div>
    <div class="astat">
      <span class="ico vf-i-h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.9"/><path d="M12 8v4.5l3 1.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b class="vf-sm"><?= $sitemapEnabled ? \App\Core\__('ui2c.0101') : \App\Core\__('ui2c.0156') ?></b><span><?= \App\Core\__('ui2.ui_4def8dbf') ?></span>
    </div>
  </div>

  <div class="acols">
    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_8b3cb140') ?></h3></div>
        <div class="acard__b">
          <form method="post" action="<?= url('/admin/seo/globals') ?>">
            <?= csrf_field() ?>
            <div class="aform2">
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_44968b4f') ?></label>
                <input class="ainput" type="text" name="seo_site_name" value="<?= $g('seo_site_name') ?>" maxlength="128" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_b45a4ff3') ?></label>
                <input class="ainput" type="text" name="seo_default_robots" value="<?= $g('seo_default_robots', 'index,follow') ?>" maxlength="64" />
              </div>
              <div class="afield full">
                <label><?= \App\Core\__('ui2.ui_b1892461') ?></label>
                <textarea class="atextarea" name="seo_default_description" maxlength="500"><?= $g('seo_default_description') ?></textarea>
              </div>
              <div class="afield full">
                <label><?= \App\Core\__('ui2.ui_36600a89') ?></label>
                <input class="ainput" type="text" name="seo_default_keywords" value="<?= $g('seo_default_keywords') ?>" maxlength="300" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_12b1da49') ?></label>
                <input class="ainput" type="text" name="seo_default_og_image" value="<?= $g('seo_default_og_image') ?>" maxlength="500" placeholder="/uploads/og-default.png" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_cf15e4b2') ?></label>
                <input class="ainput" type="text" name="seo_twitter_handle" value="<?= $g('seo_twitter_handle') ?>" maxlength="32" placeholder="@dupeforums" />
              </div>
              <div class="afield">
                <label>IndexNow Key</label>
                <input class="ainput" type="text" name="seo_indexnow_key" value="<?= $g('seo_indexnow_key') ?>" maxlength="64" />
                <span class="hint"><?= \App\Core\__('ui2.ui_e1dba6f1') ?></span>
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_6e766309') ?></label>
                <input class="ainput" type="text" name="seo_baidu_push_token" value="<?= $g('seo_baidu_push_token') ?>" maxlength="64" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_a265aea5') ?></label>
                <input class="ainput" type="text" name="seo_google_verification" value="<?= $g('seo_google_verification') ?>" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_a203731c') ?></label>
                <input class="ainput" type="text" name="seo_baidu_verification" value="<?= $g('seo_baidu_verification') ?>" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_c0a43e93') ?></label>
                <input class="ainput" type="text" name="seo_bing_verification" value="<?= $g('seo_bing_verification') ?>" />
              </div>
              <div class="afield">
                <label>sitemap</label>
                <label class="acheck"><input type="checkbox" name="seo_sitemap_enabled" value="1" <?= $sitemapEnabled ? 'checked' : '' ?> /><?= \App\Core\__('ui2.ui_39229bc0') ?></label>
              </div>
            </div>
            <div class="vf-row">
              <button class="abtn abtn--primary" type="submit"><?= \App\Core\__('ui2.ui_a3ac8cb8') ?></button>
            </div>
          </form>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_4d5e6c34') ?></h3></div>
        <div class="acard__b">
          <form id="seo-upsert-form" method="post" action="<?= url('/admin/seo/upsert') ?>">
            <?= csrf_field() ?>
            <div class="aform2">
              <div class="afield full">
                <label><?= \App\Core\__('ui2.ui_30fa6314') ?></label>
                <input class="ainput" type="text" name="route_key" required maxlength="128" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_bded9153')) ?>" pattern="[A-Za-z0-9_:/-]+" />
              </div>
              <div class="afield full">
                <label><?= \App\Core\__('ui2.ui_b7447f84') ?></label>
                <input class="ainput" type="text" name="label" maxlength="128" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_a38294a5')) ?>" />
              </div>
              <div class="afield full">
                <label><?= \App\Core\__('ui2.ui_3e140950') ?></label>
                <input class="ainput" type="text" name="title" maxlength="200" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_ebec8a50')) ?>" />
              </div>
              <div class="afield full">
                <label><?= \App\Core\__('ui2.ui_e5e8e436') ?></label>
                <textarea class="atextarea" name="description" maxlength="500" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_ebec8a50')) ?>"></textarea>
              </div>
              <div class="afield full">
                <label><?= \App\Core\__('ui2.ui_3d2af341') ?></label>
                <input class="ainput" type="text" name="keywords" maxlength="300" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_ebec8a50')) ?>" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_0ecd7eaf') ?></label>
                <input class="ainput" type="text" name="og_image" maxlength="500" placeholder="/uploads/xxx.png" />
              </div>
              <div class="afield">
                <label>Canonical</label>
                <input class="ainput" type="text" name="canonical_override" maxlength="500" placeholder="/custom-canonical" />
              </div>
              <div class="afield">
                <label>Robots</label>
                <input class="ainput" type="text" name="robots" value="index,follow" maxlength="64" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_609d5576') ?></label>
                <select class="aselect" name="changefreq">
                  <?php foreach ($changefreqs as $cf): ?>
                  <option value="<?= e($cf) ?>"><?= e($cf) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_b2e1eaab') ?></label>
                <input class="ainput" type="number" name="priority" value="0.5" min="0" max="1" step="0.1" />
              </div>
              <div class="afield">
                <label><?= \App\Core\__('ui2.ui_c2bb0434') ?></label>
                <label class="acheck"><input type="checkbox" name="include_in_sitemap" value="1" checked /><?= \App\Core\__('ui2.ui_0db34876') ?></label>
              </div>
            </div>
            <div class="vf-row">
              <button class="abtn abtn--primary" type="submit"><?= \App\Core\__('ui2.ui_f33f291d') ?></button>
            </div>
          </form>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_cbe69dc7') ?><span class="cnt"><?= count($metas) ?><?= \App\Core\__('ui2b.0060') ?></span></h3></div>
        <div class="acard__b">
          <?php if (empty($metas)): ?>
          <div class="aempty">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <h3><?= \App\Core\__('ui2.ui_058bc31a') ?></h3><p><?= \App\Core\__('ui2.ui_b2a8a32f') ?></p>
          </div>
          <?php else: ?>
          <?php foreach ($metas as $m): ?>
          <div class="vf-li">
            <span class="vf-code"><?= e($m['route_key']) ?></span>
            <span class="vf-name"><?= e($m['label'] ?: '—') ?></span>
            <span class="vf-m"><?= e($m['robots']) ?> · P<?= e($m['priority']) ?> · <?= (int)$m['include_in_sitemap'] ? \App\Core\__('ui2c.0146') : \App\Core\__('ui2c.0030') ?></span>
            <button class="abtn abtn--outline abtn--sm" type="button" onclick="editMeta(<?= htmlspecialchars(json_encode($m), ENT_QUOTES) ?>)"><?= \App\Core\__('ui2.ui_e2426dd6') ?></button>
            <form method="post" action="<?= url('/admin/seo/delete/' . (int)$m['id']) ?>" style="display:inline" onsubmit="return confirm(<?= htmlspecialchars(json_encode('确定删除该覆盖配置？路由：' . $m['route_key']), ENT_QUOTES) ?>)">
              <?= csrf_field() ?>
              <button type="submit" class="abtn abtn--ghost abtn--sm"><?= \App\Core\__('ui2.ui_9686ce83') ?></button>
            </form>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_3d617d55') ?></h3></div>
        <div class="acard__b">
          <div class="vf-li"><span class="vf-code">/sitemap.xml</span><span class="vf-m"><?= \App\Core\__('ui2.ui_a32ade59') ?></span><a class="abtn abtn--ghost abtn--sm" href="<?= url('/sitemap.xml') ?>" target="_blank" rel="noopener"><?= \App\Core\__('ui2.ui_4a08e363') ?></a></div>
          <div class="vf-li"><span class="vf-code">/sitemap-static.xml</span><span class="vf-m"><?= (int)($sitemapStats['static'] ?? 0) ?><?= \App\Core\__('ui2b.0060') ?></span><a class="abtn abtn--ghost abtn--sm" href="<?= url('/sitemap-static.xml') ?>" target="_blank" rel="noopener"><?= \App\Core\__('ui2.ui_4a08e363') ?></a></div>
          <div class="vf-li"><span class="vf-code">/sitemap-resources.xml</span><span class="vf-m"><?= (int)($sitemapStats['resources'] ?? 0) ?><?= \App\Core\__('ui2b.0060') ?></span><a class="abtn abtn--ghost abtn--sm" href="<?= url('/sitemap-resources.xml') ?>" target="_blank" rel="noopener"><?= \App\Core\__('ui2.ui_4a08e363') ?></a></div>
          <div class="vf-li"><span class="vf-code">/sitemap-threads.xml</span><span class="vf-m"><?= (int)($sitemapStats['threads'] ?? 0) ?><?= \App\Core\__('ui2b.0060') ?></span><a class="abtn abtn--ghost abtn--sm" href="<?= url('/sitemap-threads.xml') ?>" target="_blank" rel="noopener"><?= \App\Core\__('ui2.ui_4a08e363') ?></a></div>
          <div class="vf-li"><span class="vf-code">/sitemap-categories.xml</span><span class="vf-m"><?= (int)($sitemapStats['categories'] ?? 0) ?><?= \App\Core\__('ui2b.0060') ?></span><a class="abtn abtn--ghost abtn--sm" href="<?= url('/sitemap-categories.xml') ?>" target="_blank" rel="noopener"><?= \App\Core\__('ui2.ui_4a08e363') ?></a></div>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_cd68e2bc') ?></h3></div>
        <div class="acard__b">
          <div class="vf-li"><span class="vf-name">Google</span><span class="abadge <?= trim((string)($globals['seo_google_verification'] ?? '')) !== '' ? 'abadge--on' : 'abadge--gray' ?>"><?= trim((string)($globals['seo_google_verification'] ?? '')) !== '' ? \App\Core\__('ui2c.0114') : \App\Core\__('ui2c.0158') ?></span><button class="abtn abtn--soft abtn--sm js-ping" type="button" data-label="<?= \App\Core\__('ui2c.0137') ?>"><?= \App\Core\__('ui2.ui_a0e852d9') ?></button></div>
          <div class="vf-li"><span class="vf-name"><?= \App\Core\__('ui2.ui_d48ea533') ?></span><span class="abadge <?= trim((string)($globals['seo_baidu_push_token'] ?? '')) !== '' ? 'abadge--on' : 'abadge--gray' ?>"><?= trim((string)($globals['seo_baidu_push_token'] ?? '')) !== '' ? \App\Core\__('ui2c.0114') : \App\Core\__('ui2c.0158') ?></span><button class="abtn abtn--soft abtn--sm js-ping" type="button" data-label="<?= \App\Core\__('ui2c.0137') ?>"><?= \App\Core\__('ui2.ui_a0e852d9') ?></button></div>
          <div class="vf-li"><span class="vf-name">Bing</span><span class="abadge <?= trim((string)($globals['seo_bing_verification'] ?? '')) !== '' || trim((string)($globals['seo_indexnow_key'] ?? '')) !== '' ? 'abadge--on' : 'abadge--gray' ?>"><?= trim((string)($globals['seo_bing_verification'] ?? '')) !== '' || trim((string)($globals['seo_indexnow_key'] ?? '')) !== '' ? \App\Core\__('ui2c.0114') : \App\Core\__('ui2c.0158') ?></span><button class="abtn abtn--soft abtn--sm js-ping" type="button" data-label="<?= \App\Core\__('ui2c.0137') ?>"><?= \App\Core\__('ui2.ui_a0e852d9') ?></button></div>
          <div id="ping-result" style="margin-top:12px;display:none"></div>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_1d6efe5b') ?></h3></div>
        <div class="acard__b">
          <div class="vf-li"><span class="vf-name"><?= \App\Core\__('ui2b.0167') ?><?= (int)$siteNameLen ?><?= \App\Core\__('ui2b.0047') ?></span><span class="abadge <?= ($siteNameLen > 0 && $siteNameLen <= 60) ? 'abadge--on' : 'abadge--wait' ?>"><?= ($siteNameLen > 0 && $siteNameLen <= 60) ? \App\Core\__('ui2c.0167') : \App\Core\__('ui2c.0119') ?></span></div>
          <div class="vf-li"><span class="vf-name"><?= \App\Core\__('ui2b.0145') ?><?= (int)$descLen ?><?= \App\Core\__('ui2b.0047') ?></span><span class="abadge <?= ($descLen > 0 && $descLen <= 160) ? 'abadge--on' : 'abadge--wait' ?>"><?= ($descLen > 0 && $descLen <= 160) ? \App\Core\__('ui2c.0167') : \App\Core\__('ui2c.0119') ?></span></div>
          <div class="vf-li"><span class="vf-name"><?= count($metas) ?><?= \App\Core\__('ui2b.0061') ?></span><span class="abadge abadge--on"><?= \App\Core\__('ui2.ui_b85ed15c') ?></span></div>
          <div class="vf-li"><span class="vf-name"><?= \App\Core\__('ui2.ui_f928c5cf') ?></span><span class="abadge <?= $sitemapEnabled ? 'abadge--on' : 'abadge--off' ?>"><?= $sitemapEnabled ? \App\Core\__('ui2c.0101') : \App\Core\__('ui2c.0098') ?></span></div>
          <div class="vf-li"><span class="vf-name"><?= \App\Core\__('ui2.ui_4c54904d') ?></span><span class="abadge abadge--on"><?= \App\Core\__('ui2.ui_7c816036') ?></span></div>
        </div>
      </div>
    </div>
  </div>
</div>