<?php
/**
 * 默认布局 —— heiziyuan 主题外壳
 * 结构与 css/site/base.css 完全对齐：header.nav + main + footer.foot + .cmdk
 * 仅把 heiziyuan 静态页中的固定文案/链接替换为 PHP 动态输出，不改动任何视觉结构。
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
$__mcHour = (int)(new \DateTime('now', new \DateTimeZone('Asia/Shanghai')))->format('G');
$bodyClass = trim(($bodyClass ?? '') . ($currentUser ? ' is-auth' : '') . ((($layoutTemplate ?? '') === 'home/index') ? ' mc-home' . (($__mcHour >= 6 && $__mcHour < 18) ? ' mc-day' : '') : ''));
$currentLang = Lang::current();

// 导航高亮：当前路径前缀匹配
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navActive = function (string $prefix) use ($currentPath): string {
    if ($prefix === '/') {
        return ($currentPath === '/' || $currentPath === '') ? ' is-on' : '';
    }
    return strpos($currentPath, $prefix) === 0 ? ' is-on' : '';
};

// 当前用户头像
$currentAvatar = url('/uploads/avatars/default.png');
if ($currentUser && !empty($currentUser['avatar'])) {
    $currentAvatar = url('/' . ltrim($currentUser['avatar'], '/'));
}

// 未读计数（仅登录用户）
$notifUnread = 0;
$msgUnread = 0;
if ($currentUser) {
    try {
        $notifUnread = (int)DB::scalar("SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL", [$currentUser['id']]);
        $msgUnread = (int)DB::scalar(
            "SELECT COUNT(*) FROM messages m
             JOIN message_thread_participants mtp ON mtp.thread_id = m.thread_id
             WHERE mtp.user_id = ? AND m.sender_id != ? AND m.created_at > COALESCE(mtp.last_read_at, '1970-01-01')",
            [$currentUser['id'], $currentUser['id']]
        );
    } catch (\Throwable $e) {
        $notifUnread = 0; $msgUnread = 0;
    }
}

// 用户名渐变铭牌注册表：全站出现这些用户名的地方由前端添加流动渐变样式
$nameplates = [];
try {
    foreach (DB::query("SELECT id, username, nameplate FROM users WHERE nameplate <> '' LIMIT 50") as $np) {
        $nameplates[] = ['id' => (int)$np['id'], 'username' => (string)$np['username'], 'style' => (string)$np['nameplate']];
    }
} catch (\Throwable $e) {
    $nameplates = [];
}

// SEO：标题策略 —— 首页用「站点名 - 副标题」，内页用「页面标题 - 站点名」
$seoTitle = SeoService::titleValue() ?? ($title ?? null);
if ($seoTitle && $seoTitle !== $appName) {
    // 若 seo_title 文案本身已以「 - 站点名」结尾，或页面要求精确标题，则不再追加站点名
    if (str_ends_with(trim($seoTitle), ' - ' . $appName) || !SeoService::shouldAppendSiteName()) {
        $pageTitle = e($seoTitle);
    } else {
        $pageTitle = e($seoTitle) . ' - ' . e($appName);
    }
} else {
    $siteDesc = SeoService::g('seo_default_description');
    $pageTitle = e($appName) . ($siteDesc ? ' - ' . e(mb_substr($siteDesc, 0, 40, 'UTF-8')) : '');
}
?>
<!DOCTYPE html>
<html lang="<?= e(Lang::htmlLang()) ?>">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= $pageTitle ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@400;500;600&family=Noto+Sans+SC:wght@400;500;700;900&display=swap" rel="stylesheet" />
<link rel="icon" type="image/png" href="<?= e(url('/favicon.png')) ?>" />
<link rel="stylesheet" href="<?= e(asset_ver('css/site/base.css')) ?>" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/themes/prism.min.css" />
<link rel="stylesheet" href="<?= e(asset_ver('css/site/app.css')) ?>" />
<link rel="stylesheet" href="<?= e(asset_ver('css/site/layout.css')) ?>" />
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
<?php \App\Core\View::pushScript('<script src="' . e(asset_ver('js/mc-mast.js')) . '" data-df-reexec="1"></script>'); ?>
<body class="<?= e($bodyClass) ?>" data-df-layout="site">


<!-- ===== 顶部 QQ 群公告 ===== -->
<a class="df-ticker" id="df-ticker" href="https://qm.qq.com/q/TOGLCZG1WO" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_696075b6')) ?>">
  <div class="df-ticker__viewport">
    <div class="df-ticker__track">
      <span><?= \App\Core\__('ui2.ui_386f89a4') ?><b>1040409281</b> <?= \App\Core\__('ui2.ui_66f7e86c') ?></span>
      <span aria-hidden="true"><?= \App\Core\__('ui2.ui_386f89a4') ?><b>1040409281</b> <?= \App\Core\__('ui2.ui_66f7e86c') ?></span>
    </div>
  </div>
</a>
<script>
(function () {
  var ticker = document.getElementById('df-ticker');
  if (!ticker) return;
  function sync() {
    var h = ticker.getBoundingClientRect().height;
    if (h) document.documentElement.style.setProperty('--df-ticker-h', h + 'px');
  }
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(sync);
  sync();
  window.addEventListener('resize', sync);
})();
</script>

<!-- ===== 导航 ===== -->
<header class="nav" id="nav">
  <div class="nav__in">
    <a class="brand" href="<?= url('/') ?>">
      <span class="brand__t"><b>Dupe<i>Forums</i></b><em><?= \App\Core\__('ui2.ui_d33fef7a') ?></em></span>
    </a>

    <nav class="nav__links" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_8193feea')) ?>">
      <a href="<?= url('/') ?>"<?= $navActive('/') ?>><?= \App\Core\__('nav.home') ?></a>
      <a href="<?= url('/resources') ?>"<?= $navActive('/resources') ?>><?= \App\Core\__('nav.resources') ?></a>
      <a href="<?= url('/categories') ?>"<?= $navActive('/categories') ?>><?= \App\Core\__('nav.categories') ?></a>
      <a href="<?= url('/forums') ?>"<?= $navActive('/forums') ?>><?= \App\Core\__('nav.forums') ?></a>
      <a href="<?= url('/search') ?>"<?= $navActive('/search') ?>><?= \App\Core\__('nav.search') ?></a>
      <a href="<?= url('/members') ?>"<?= $navActive('/members') ?>><?= \App\Core\__('nav.members') ?></a>
      <a href="<?= url('/badges') ?>"<?= $navActive('/badges') ?>><?= \App\Core\__('nav.badges') ?></a>
      <a href="<?= url('/tasks') ?>"<?= $navActive('/tasks') ?>><?= \App\Core\__('nav.tasks') ?></a>
      <a href="<?= url('/checkin') ?>"<?= $navActive('/checkin') ?>><?= \App\Core\__('nav.checkin') ?></a>
      <a href="<?= url('/ranks') ?>"<?= $navActive('/ranks') ?>><?= \App\Core\__('nav.ranks') ?></a>
    </nav>

    <div class="nav__act">
      <?php if ($currentUser): ?>
        <a class="iconbtn js-bell" href="<?= url('/notifications') ?>" aria-label="<?= \App\Core\__('user.notifications') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?php if ($notifUnread > 0): ?><i class="dot"></i><?php endif; ?></a>
        <a class="iconbtn" href="<?= url('/messages') ?>" aria-label="<?= e(__('user.messages')) ?>"<?= $msgUnread > 0 ? ' title="' . (int)$msgUnread . ' ' . e(__('message.unread')) . '"' : '' ?>><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5" stroke="currentColor" stroke-width="1.9"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?php if ($msgUnread > 0): ?><i class="dot"></i><?php endif; ?></a>
        <button class="langpill js-langpill" type="button"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M3.5 9h17M3.5 15h17M12 3c-2.5 3-2.5 15 0 18M12 3c2.5 3 2.5 15 0 18" stroke="currentColor" stroke-width="2"/></svg><?= e(Lang::currentName()) ?></button>
        <?php if (Auth::isAdmin()): ?>
          <a class="iconbtn" href="<?= url('/admin') ?>" aria-label="<?= \App\Core\__('user.admin') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4 6v6c0 4.4 3.4 7.6 8 9 4.6-1.4 8-4.6 8-9V6l-8-3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
        <?php endif; ?>
        <a class="userchip" href="<?= url('/profile/' . $currentUser['id']) ?>"><img src="<?= e($currentAvatar) ?>" alt="<?= e($currentUser['username']) ?>" /><span><?= e($currentUser['username']) ?></span></a>
        <form method="post" action="<?= url('/logout') ?>" style="margin:0;display:inline-flex">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--outline btn--sm"><?= \App\Core\__('user.logout') ?></button>
        </form>
      <?php else: ?>
        <a class="iconbtn js-bell" href="<?= url('/search') ?>" aria-label="<?= \App\Core\__('nav.search') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></a>
        <button class="langpill js-langpill" type="button"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M3.5 9h17M3.5 15h17M12 3c-2.5 3-2.5 15 0 18M12 3c2.5 3 2.5 15 0 18" stroke="currentColor" stroke-width="2"/></svg><?= e(Lang::currentName()) ?></button>
        <a class="btn btn--outline btn--sm" href="<?= url('/login') ?>"><?= \App\Core\__('user.login') ?></a>
        <a class="btn btn--primary btn--sm" href="<?= url('/register') ?>"><?= \App\Core\__('home.register_now') ?></a>
      <?php endif; ?>
      <button class="burger" id="mnavBurger" type="button" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_ae5a33bc')) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
    </div>
  </div>
</header>

<!-- ===== 移动端导航抽屉 ===== -->
<div class="mnav" id="mnav">
  <div class="mnav__veil" data-close></div>
  <div class="mnav__p">
    <div class="mnav__top">
      <a class="brand" href="<?= url('/') ?>"><span class="brand__t"><b>Dupe<i>Forums</i></b></span></a>
      <button class="mnav__x" id="mnavClose" type="button" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_d060c272')) ?>">&times;</button>
    </div>
    <nav class="mnav__links" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_bfb61b76')) ?>">
      <a href="<?= url('/') ?>"<?= $navActive('/') ?>><i class="fas fa-house"></i><?= \App\Core\__('nav.home') ?></a>
      <a href="<?= url('/resources') ?>"<?= $navActive('/resources') ?>><i class="fas fa-cube"></i><?= \App\Core\__('nav.resources') ?></a>
      <a href="<?= url('/categories') ?>"<?= $navActive('/categories') ?>><i class="fas fa-table-cells-large"></i><?= \App\Core\__('nav.categories') ?></a>
      <a href="<?= url('/forums') ?>"<?= $navActive('/forums') ?>><i class="fas fa-comments"></i><?= \App\Core\__('nav.forums') ?></a>
      <a href="<?= url('/search') ?>"<?= $navActive('/search') ?>><i class="fas fa-magnifying-glass"></i><?= \App\Core\__('nav.search') ?></a>
      <a href="<?= url('/members') ?>"<?= $navActive('/members') ?>><i class="fas fa-users"></i><?= \App\Core\__('nav.members') ?></a>
      <a href="<?= url('/badges') ?>"<?= $navActive('/badges') ?>><i class="fas fa-award"></i><?= \App\Core\__('nav.badges') ?></a>
      <a href="<?= url('/tasks') ?>"<?= $navActive('/tasks') ?>><i class="fas fa-list-check"></i><?= \App\Core\__('nav.tasks') ?></a>
      <a href="<?= url('/checkin') ?>"<?= $navActive('/checkin') ?>><i class="fas fa-calendar-check"></i><?= \App\Core\__('nav.checkin') ?></a>
      <a href="<?= url('/ranks') ?>"<?= $navActive('/ranks') ?>><i class="fas fa-layer-group"></i><?= \App\Core\__('nav.ranks') ?></a>
      <?php if ($currentUser): ?>
        <a href="<?= url('/wallet') ?>"><i class="fas fa-wallet"></i><?= \App\Core\__('user.wallet') ?></a>
        <a href="<?= url('/orders') ?>"><i class="fas fa-receipt"></i><?= \App\Core\__('user.orders') ?></a>
        <a href="<?= url('/messages') ?>"><i class="fas fa-envelope"></i><?= \App\Core\__('user.messages') ?><?php if ($msgUnread > 0): ?><em style="display:inline-block;min-width:18px;margin-left:6px;padding:1px 5px;border-radius:9px;background:var(--hot);color:#fff;font-size:.68rem;font-weight:700;font-style:normal;text-align:center"><?= $msgUnread > 99 ? '99+' : (int)$msgUnread ?></em><?php endif; ?></a>
        <a href="<?= url('/notifications') ?>"><i class="fas fa-bell"></i><?= \App\Core\__('user.notifications') ?></a>
        <a href="<?= url('/settings') ?>"><i class="fas fa-gear"></i><?= \App\Core\__('user.settings') ?></a>
        <a href="<?= url('/profile/' . $currentUser['id']) ?>"><i class="fas fa-user"></i><?= e($currentUser['username']) ?></a>
        <?php if (Auth::isAdmin()): ?><a href="<?= url('/admin') ?>"><i class="fas fa-shield-halved"></i><?= \App\Core\__('user.admin') ?></a><?php endif; ?>
      <?php endif; ?>
    </nav>
    <div class="mnav__bar">
      <?php if ($currentUser): ?>
        <form method="post" action="<?= url('/logout') ?>" style="flex:1;margin:0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--outline btn--sm" style="width:100%"><?= \App\Core\__('user.logout') ?></button>
        </form>
      <?php else: ?>
        <a class="btn btn--outline btn--sm" href="<?= url('/login') ?>"><?= \App\Core\__('user.login') ?></a>
        <a class="btn btn--primary btn--sm" href="<?= url('/register') ?>"><?= \App\Core\__('home.register_now') ?></a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($flash): ?>
<div class="flashwrap" data-df-flash>
  <?php if (!empty($flash['success'])): ?><div class="flash success"><?= e($flash['success']) ?></div><?php endif; ?>
  <?php if (!empty($flash['error'])): ?><div class="flash error"><?= e($flash['error']) ?></div><?php endif; ?>
  <?php if (!empty($flash['info'])): ?><div class="flash info"><?= e($flash['info']) ?></div><?php endif; ?>
</div>
<?php endif; ?>

<?php if (Auth::isImpersonating()): ?>
<?php
  $impersonatedUser = $currentUser;
  $origAdmin = DB::queryOne("SELECT username FROM users WHERE id=?", [Auth::impersonatingFromId()]);
?>
<div class="flashwrap">
  <div class="flash info" style="align-items:center">
    <span style="flex:1"><?= \App\Core\__('impersonate.warning', ['username' => $impersonatedUser['username'] ?? 'Unknown', 'admin' => $origAdmin['username'] ?? 'Unknown']) ?></span>
    <form method="post" action="<?= url('/admin/stop-impersonating') ?>" style="margin:0">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn--primary btn--sm"><?= \App\Core\__('impersonate.stop') ?></button>
    </form>
  </div>
</div>
<?php endif; ?>

<main id="top" data-df-content>
<?= $content ?? '' ?>
</main>

<!-- ===== 页脚 ===== -->
<footer class="foot" id="legal">
  <div class="wrap">
    <div class="foot__grid">
      <div class="foot__brand">
        <a class="brand" href="<?= url('/') ?>">
          <span class="brand__t"><b>Dupe<i>Forums</i></b><em><?= \App\Core\__('ui2.ui_d33fef7a') ?></em></span>
        </a>
        <p><?= \App\Core\__('ui2.ui_9f5ed4d2') ?></p>
        <p><?= \App\Core\__('ui2.ui_c773dd1e') ?></p>
      </div>

      <div>
        <h4><?= \App\Core\__('ui2.ui_fc89b373') ?></h4>
        <ul>
          <li><a href="<?= url('/resources') ?>"><?= \App\Core\__('ui2.ui_e986fa49') ?></a></li>
          <li><a href="<?= url('/categories') ?>"><?= \App\Core\__('ui2.ui_5180bc86') ?></a></li>
          <li><a href="<?= url('/search') ?>"><?= \App\Core\__('ui2.ui_49a42b06') ?></a></li>
          <li><a href="<?= url('/resources') ?>"><?= \App\Core\__('ui2.ui_18b42e0d') ?></a></li>
        </ul>
      </div>

      <div>
        <h4><?= \App\Core\__('ui2.ui_a45f71f4') ?></h4>
        <ul>
          <li><a href="<?= url('/forums') ?>"><?= \App\Core\__('ui2.ui_507c307c') ?></a></li>
          <li><a href="<?= url('/members') ?>"><?= \App\Core\__('ui2.ui_9767987d') ?></a></li>
          <li><a href="<?= url('/tasks') ?>"><?= \App\Core\__('ui2.ui_3e8c6c8d') ?></a></li>
          <li><a href="https://dupeforums.net/forums/threads/chang-jian-wen-ti-e99bec.14"><?= \App\Core\__('ui2.ui_19cb40f6') ?></a></li>
        </ul>
      </div>

      <div>
        <h4><?= \App\Core\__('ui2.ui_a9738ee2') ?></h4>
        <ul>
          <li><a href="<?= url('/forums') ?>"><?= \App\Core\__('ui2.ui_b4f0377a') ?></a></li>
          <li><a href="<?= url('/dmca') ?>"><?= \App\Core\__('ui2.ui_561cfcb1') ?></a></li>
          <li><a href="<?= url('/security') ?>"><?= \App\Core\__('bounty.footer_link') ?></a></li>
          <li><a href="<?= url('/disputes') ?>"><?= \App\Core\__('ui2.ui_42777e10') ?></a></li>
        </ul>
      </div>
    </div>

    <div class="foot__note">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 8h.01M11 12h1v5h1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= \App\Core\__('ui2.ui_cfd4cf51') ?></span>
    </div>

    <div class="foot__bar">
      <span>© <?= date('Y') ?><?= \App\Core\__('ui2b.0002') ?><b>Kimonomc</b> · <a href="<?= url('/system') ?>"><?= \App\Core\__('system.footer_link') ?></a> · <a href="<?= url('/admin') ?>" style="color:var(--brand);font-weight:600"><?= \App\Core\__('ui2.ui_721da96c') ?></a></span>
      <div class="socials">
        <a href="<?= url('/forums') ?>" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a45f71f4')) ?>"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3c3.3 0 5.4 2.4 5.4 6 0 1.4.5 2 1.2 3.2.7 1.2.4 2.6-.9 2.9-1 .2-1.6-.2-2-.9-.5 1.3-2 2.3-3.7 2.3s-3.2-1-3.7-2.3c-.4.7-1 1.1-2 .9-1.3-.3-1.6-1.7-.9-2.9C5.1 11 5.6 10.4 5.6 9c0-3.6 2.1-6 5.4-6h1Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></a>
        <a href="<?= url('/sitemap.xml') ?>" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_c6327ff4')) ?>"><svg viewBox="0 0 24 24" fill="none"><path d="M5 19a1 1 0 1 0 0-2 1 1 0 0 0 0 2ZM4 11a9 9 0 0 1 9 9M4 5a15 15 0 0 1 15 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></a>
        <a href="<?= url('/messages') ?>" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_aa0c515b')) ?>"><svg viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="14" rx="2.5" stroke="currentColor" stroke-width="1.9"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
      </div>
    </div>

    <canvas class="mast" aria-hidden="true"></canvas>
  </div>
</footer>

<!-- ===== 命令面板 ===== -->
<div class="cmdk" id="cmdk" role="dialog" aria-modal="true" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_344a75cd')) ?>">
  <div class="cmdk__veil" data-close></div>
  <div class="cmdk__p">
    <div class="cmdk__f">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="18" height="18"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      <input id="cmdkInput" type="text" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_5fa1331c')) ?>" />
      <kbd>ESC</kbd>
    </div>
    <div class="cmdk__l">
      <a href="<?= url('/resources') ?>"><span class="ci"><svg viewBox="0 0 24 24" fill="none" width="15" height="15"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span><span class="ct"><?= \App\Core\__('ui2.ui_e986fa49') ?><em><?= \App\Core\__('ui2.ui_0975e85a') ?></em></span><span class="ck">↵</span></a>
      <a href="<?= url('/categories') ?>"><span class="ci"><svg viewBox="0 0 24 24" fill="none" width="15" height="15"><rect x="3" y="3" width="7.5" height="7.5" rx="2" stroke="currentColor" stroke-width="2"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2" stroke="currentColor" stroke-width="2"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2" stroke="currentColor" stroke-width="2"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2" stroke="currentColor" stroke-width="2"/></svg></span><span class="ct"><?= \App\Core\__('ui2.ui_5180bc86') ?><em><?= \App\Core\__('ui2.ui_323040f0') ?></em></span><span class="ck">↵</span></a>
      <a href="<?= url('/forums') ?>"><span class="ci"><svg viewBox="0 0 24 24" fill="none" width="15" height="15"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span><span class="ct"><?= \App\Core\__('ui2.ui_507c307c') ?><em><?= \App\Core\__('ui2.ui_638cf915') ?></em></span><span class="ck">↵</span></a>
      <a href="<?= url('/badges') ?>"><span class="ci"><svg viewBox="0 0 24 24" fill="none" width="15" height="15"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span><span class="ct"><?= \App\Core\__('ui2.ui_7a1aa2ba') ?><em><?= \App\Core\__('ui2.ui_d5450a12') ?></em></span><span class="ck">↵</span></a>
      <a href="<?= url('/tasks') ?>"><span class="ci"><svg viewBox="0 0 24 24" fill="none" width="15" height="15"><path d="M9 6h10M9 12h10M9 18h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="m3.5 6 1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="ct"><?= \App\Core\__('ui2.ui_3e8c6c8d') ?><em><?= \App\Core\__('ui2.ui_90fd390d') ?></em></span><span class="ck">↵</span></a>
      <a href="<?= url('/checkin') ?>"><span class="ci"><svg viewBox="0 0 24 24" fill="none" width="15" height="15"><rect x="3.5" y="5" width="17" height="16" rx="2.6" stroke="currentColor" stroke-width="2"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span><span class="ct"><?= \App\Core\__('ui2.ui_f5b354f0') ?><em><?= \App\Core\__('ui2.ui_634f0ad5') ?></em></span><span class="ck">↵</span></a>
    </div>
  </div>
</div>

<!-- ===== 语言切换浮层 ===== -->
<div class="lang-pop" id="langDropdown">
  <?php foreach (Lang::supported() as $code => $name): ?>
    <a href="<?= url('/lang/' . $code) ?>"<?= $code === $currentLang ? ' class="on"' : '' ?>><?= e($name) ?></a>
  <?php endforeach; ?>
</div>

<script src="<?= e(asset_ver('assets/site.js')) ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/prism.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
<script>window.DF_NAMEPLATES=<?= json_encode($nameplates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]' ?>;</script>
<script src="<?= e(asset_ver('app.js')) ?>"></script>
<!--dfjs:start--><?= View::scripts() ?><!--dfjs:end-->
<?php if (\App\Core\Lang::current() === 'en'): ?>
<script>window.DF_EN=<?= json_encode(\App\Core\Lang::exportExact(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;window.DF_EN_P=<?= json_encode(\App\Core\Lang::exportJsPatterns(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/assets/i18n-en.js?v=20261128b" defer></script>
<?php endif; ?>
</body>
</html>