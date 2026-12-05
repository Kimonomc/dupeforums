<?php
/**
 * 管理后台布局 —— heiziyuan 主题（css/site/admin.css）
 * 结构对齐 heiziyuan/admin*.html：.adm > .adm__side + .adm__body(.adm__top + .adm__page)
 * 视图只需输出 .adm__page 内部内容。
 */
use function App\Core\{e, url, csrf_field, __, asset_ver};
use App\Core\Lang;
use App\Core\Auth;
use App\Core\DB;
use App\Core\View;
use App\Services\SeoService;

$currentUser = $currentUser ?? null;
$flash = $flash ?? [];
$appName = env('APP_NAME') ?: 'DupeForums';
$currentLang = Lang::current();

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$admActive = function (string $path) use ($currentPath): string {
    return rtrim($currentPath, '/') === rtrim($path, '/') ? ' class="on"' : '';
};

$currentAvatar = url('/uploads/avatars/default.png');
if ($currentUser && !empty($currentUser['avatar'])) {
    $currentAvatar = url('/' . ltrim($currentUser['avatar'], '/'));
}

// 侧边栏待办计数
$cPendingResources = 0; $cReports = 0; $cDmca = 0; $cDisputes = 0; $cMsg = 0; $cTaskSubs = 0;
try {
    $cPendingResources = (int)DB::scalar("SELECT COUNT(*) FROM resources WHERE status='pending'");
    $cReports = (int)DB::scalar("SELECT COUNT(*) FROM moderation_queue WHERE status='pending'");
    $cDmca = (int)DB::scalar("SELECT COUNT(*) FROM dmca_notices WHERE status='pending'");
    $cDisputes = (int)DB::scalar("SELECT COUNT(*) FROM disputes WHERE status NOT IN ('resolved','closed','cancelled')");
    $cMsg = (int)DB::scalar("SELECT COUNT(*) FROM message_threads mt JOIN message_thread_participants p ON p.thread_id=mt.id WHERE p.user_id=? AND mt.last_message_at > COALESCE(p.last_read_at,'1970-01-01')", [$currentUser['id'] ?? 0]);
    $cTaskSubs = (int)DB::scalar("SELECT COUNT(*) FROM task_submissions WHERE status='pending'");
} catch (\Throwable $e) {
    // 忽略：后台计数失败不阻塞页面
}

$seoTitle = SeoService::titleValue() ?? ($title ?? null);
if (!$seoTitle || $seoTitle === '管理后台') {
    $pageTitle = \App\Core\__('ui2c.0195') . e($appName);
} else {
    $pageTitle = e($seoTitle) . \App\Core\__('ui2c.0001') . e($appName);
}
$topTitle = $seoTitle ?: '管理后台';
?>
<!DOCTYPE html>
<html lang="<?= e(Lang::htmlLang()) ?>">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= $pageTitle ?></title>
<meta name="robots" content="noindex,nofollow" />
<link rel="icon" type="image/png" href="<?= e(url('/favicon.png')) ?>" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@400;500;600&family=Noto+Sans+SC:wght@400;500;700;900&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="<?= e(asset_ver('css/site/admin.css')) ?>" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
<link rel="stylesheet" href="<?= e(asset_ver('css/site/app.css')) ?>" />
<link rel="stylesheet" href="<?= e(asset_ver('css/site/admin-layout.css')) ?>" />
<?= SeoService::renderHead() ?>
<!-- 顶部加载进度条（静默导航 PJAX 用）。放在布局内联而不是 app.css：
     前置 CDN 按路径缓存 CSS 且忽略 ?v= 查询串，改 app.css 无法即时生效；布局是动态 HTML，永远最新。 -->

<!--dfcss:start--><?= View::styles() ?><?= View::pageStyle($layoutTemplate ?? '') ?><link rel="stylesheet" href="<?= e(asset_ver('css/site/m3.css')) ?>"><!--dfcss:end-->
        <!-- 置前：CDN 图片容灾。放在布局内联以便在图片加载前生效 -->
        <script>
        /* CDN 图片容灾：CDN 节点故障时自动切换备用节点，最后回退源站直连，
           避免 DNS 只解析出一个节点且该节点不通导致图片全部加载失败。 */
        (function(){
            /* 候选 CDN 节点 hostname（按优先级）。若你有多个节点，在此追加，如 "node2.cdn.example.com" */
            var NODES = ["cdn.dupeforums.net"];
            var ORIGIN = "dupeforums.net";   /* 兜底：源站直连（源站同路径可服务静态资源） */
            var DONE = {};
            function nextURL(u){
                if (u.protocol !== "http:" && u.protocol !== "https:") return null;
                if (u.hostname === ORIGIN) return null;              /* 已是源站，不再处理 */
                var i = NODES.indexOf(u.hostname);
                if (i < 0) return null;                              /* 非 CDN 域名，不干预 */
                try {
                    var v = new URL(u.href);
                    v.hostname = (i + 1 < NODES.length) ? NODES[i + 1] : ORIGIN;
                    return v.href;
                } catch (e) { return null; }
            }
            function fix(el){
                var s = el.currentSrc || el.getAttribute("src") || "";
                if (!s || DONE[s]) return;
                var u; try { u = new URL(s, location.origin); } catch (e) { return; }
                var nx = nextURL(u);
                if (!nx) return;
                DONE[s] = DONE[nx] = 1;
                el.setAttribute("src", nx);
                /* 同步改写 srcset，保证多分辨率候选一致 */
                var ss = el.getAttribute("srcset");
                if (ss) {
                    var parts = [];
                    ss.split(",").forEach(function (part) {
                        var m = part.trim().split(/\s+/);
                        if (!m[0]) { parts.push(part); return; }
                        var uu; try { uu = new URL(m[0], location.origin); } catch (e) { parts.push(part); return; }
                        var nn = nextURL(uu);
                        parts.push(nn ? (nn + (m[1] ? " " + m[1] : "")) : part);
                    });
                    el.setAttribute("srcset", parts.join(", "));
                }
                try { el.src = nx; } catch (e) {}
            }
            document.addEventListener("error", function (ev) {
                var el = ev.target;
                if (!el || el.tagName !== "IMG") return;
                fix(el);
            }, true);
        })();
        </script>
</head>
<body data-df-layout="admin">
<div class="adm">
  <aside class="adm__side">
    <a class="adm__logo" href="<?= url('/admin') ?>">
      <span class="mk"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="#fff" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="#fff" stroke-width="1.9" stroke-linejoin="round"/></svg></span>
      <span><b>Dupe<i>Forums</i></b><em>ADMIN CONSOLE</em></span>
    </a>

    <nav class="admnav" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_b4c6f12a')) ?>">
      <div class="admnav__g"><?= \App\Core\__('ui2.ui_f1e640e2') ?></div>
      <a href="<?= url('/admin') ?>"<?= $admActive('/admin') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.8" stroke="currentColor" stroke-width="1.9"/><rect x="13" y="4" width="7" height="7" rx="1.8" stroke="currentColor" stroke-width="1.9"/><rect x="4" y="13" width="7" height="7" rx="1.8" stroke="currentColor" stroke-width="1.9"/><rect x="13" y="13" width="7" height="7" rx="1.8" stroke="currentColor" stroke-width="1.9"/></svg><?= \App\Core\__('ui2.ui_8820cffd') ?></a>

      <div class="admnav__g"><?= \App\Core\__('ui2.ui_38826430') ?></div>
      <a href="<?= url('/admin/resources') ?>"<?= $admActive('/admin/resources') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2b.0180') ?><?php if ($cPendingResources > 0): ?><span class="n"><?= (int)$cPendingResources ?></span><?php endif; ?></a>
      <a href="<?= url('/admin/categories') ?>"<?= $admActive('/admin/categories') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h7v7H4zM13 6h7v7h-7zM4 15h7v4H4zM13 15h7v4h-7z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_0d1666ac') ?></a>
      <a href="<?= url('/admin/forums') ?>"<?= $admActive('/admin/forums') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_8353ae97') ?></a>
      <a href="<?= url('/admin/announcement') ?>"<?= $admActive('/admin/announcement') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 10v4h3l6 4V6l-6 4H5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M18 9.5a3.5 3.5 0 0 1 0 5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_91564347') ?></a>

      <div class="admnav__g"><?= \App\Core\__('ui2.ui_bc829e0b') ?></div>
      <a href="<?= url('/admin/recharge-codes') ?>"<?= $admActive('/admin/recharge-codes') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_7f08bf28') ?></a>
      <a href="<?= url('/admin/voucher-codes') ?>"<?= $admActive('/admin/voucher-codes') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-1.5a2.5 2.5 0 0 0 0-5V8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M13 8.6v6.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-dasharray="1.6 2.2"/></svg><?= \App\Core\__('ui2.ui_3b0316b2') ?></a>

      <div class="admnav__g"><?= \App\Core\__('ui2.ui_7f561091') ?></div>
      <a href="<?= url('/admin/moderation') ?>"<?= $admActive('/admin/moderation') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0136') ?><?php if ($cReports > 0): ?><span class="n"><?= (int)$cReports ?></span><?php endif; ?></a>
      <a href="<?= url('/admin/dmca') ?>"<?= $admActive('/admin/dmca') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0098') ?><?php if ($cDmca > 0): ?><span class="n"><?= (int)$cDmca ?></span><?php endif; ?></a>
      <a href="<?= url('/admin/disputes') ?>"<?= $admActive('/admin/disputes') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0113') ?><?php if ($cDisputes > 0): ?><span class="n"><?= (int)$cDisputes ?></span><?php endif; ?></a>

      <div class="admnav__g"><?= \App\Core\__('ui2.ui_eb7d625d') ?></div>
      <a href="<?= url('/admin/task-submissions') ?>"<?= $admActive('/admin/task-submissions') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2b.0114') ?><?php if ($cTaskSubs > 0): ?><span class="n"><?= (int)$cTaskSubs ?></span><?php endif; ?></a>
      <a href="<?= url('/admin/users') ?>"<?= $admActive('/admin/users') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_cc3347aa') ?></a>

      <div class="admnav__g"><?= \App\Core\__('ui2.ui_6c7b2f39') ?></div>
      <a href="<?= url('/admin/seo') ?>"<?= $admActive('/admin/seo') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.9"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_0b850b51') ?></a>
      <a href="<?= url('/admin/audit-logs') ?>"<?= $admActive('/admin/audit-logs') ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 12h7M9 16h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_5b39c55e') ?></a>
    </nav>

    <div class="adm__sideft">
      <a href="<?= url('/') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 11 12 4l8 7v9H4v-9Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_16f1f8e4') ?></a>
      <form method="post" action="<?= url('/logout') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button type="submit" style="display:flex;align-items:center;gap:9px;font-size:.83rem;color:inherit;padding:8px 6px;border-radius:9px;width:100%"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" style="width:14px;height:14px"><path d="M14 5h5v14h-5M9 8l-4 4 4 4M5 12h9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_3d26cd4d') ?></button>
      </form>
    </div>
  </aside>

  <div class="adm__body">
    <header class="adm__top">
      <div class="ttl"><b><?= e($topTitle) ?></b><em>ADMIN / CONSOLE</em></div>
      <div class="sp">
        <form class="admsearch" action="<?= url('/admin/users') ?>" method="get">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          <input type="text" name="q" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_5a98c101')) ?>" />
        </form>
        <a class="abtn abtn--outline" href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0166') ?><?php if ($cMsg > 0): ?> <?= (int)$cMsg ?><?php endif; ?></a>
        <?php if ($currentUser): ?>
          <a class="userchip" href="<?= url('/profile/' . $currentUser['id']) ?>"><img src="<?= e($currentAvatar) ?>" alt="<?= e($currentUser['username']) ?>" /><span><?= e($currentUser['username']) ?></span></a>
        <?php endif; ?>
      </div>
    </header>

    <?php if ($flash): ?>
      <div style="padding:16px 22px 0" data-df-flash>
        <?php if (!empty($flash['success'])): ?><div class="flash success"><?= e($flash['success']) ?></div><?php endif; ?>
        <?php if (!empty($flash['error'])): ?><div class="flash error"><?= e($flash['error']) ?></div><?php endif; ?>
        <?php if (!empty($flash['info'])): ?><div class="flash info"><?= e($flash['info']) ?></div><?php endif; ?>
      </div>
    <?php endif; ?>

<div style="display:contents" data-df-content><?= $content ?? '' ?></div>
  </div>
</div>

<script src="<?= e(asset_ver('assets/site.js')) ?>"></script>
<script src="<?= e(asset_ver('app.js')) ?>"></script>
<!--dfjs:start--><?= View::scripts() ?><!--dfjs:end-->
<?php if (\App\Core\Lang::current() === 'en'): ?>
<script>window.DF_EN=<?= json_encode(\App\Core\Lang::exportExact(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;window.DF_EN_P=<?= json_encode(\App\Core\Lang::exportJsPatterns(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/assets/i18n-en.js?v=20261128b" defer></script>
<?php endif; ?>
</body>
</html>