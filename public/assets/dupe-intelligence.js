/*! Dupe Intelligence —— 站内 AI 助手交互
 *
 * 原站（Lolia FRP）由 Vue 的 <Transition>（ai-fab / ai-overlay / ai-edge）+ v-if 驱动，
 * 这里用原生 JS 复刻同一套 class 时序与时长；时长逐条对应 dupe-intelligence.css 的原始条目。
 *
 * 与站点 PJAX 的兼容（关键）：
 *   本站 public/app.js 的静默换页会「跳过已加载过的 <script src>」（loadedSrc 去重），
 *   换页后本脚本不会再次执行，而内容区的 DOM 已被整块替换 → 旧监听随旧节点失效，
 *   表现为「切过导航后按钮点不动，必须整页刷新」。因此本脚本：
 *     1) 把所有交互改为 document 级事件委托，事件发生时按 id 现场取当前节点（不缓存引用）；
 *     2) 导出 window.dfPageInit —— 站点每次换页结束都会调用它（app.js 的 reinit()），
 *        在其中清理残留状态并重新挂载监听（幂等，不会重复绑定）；
 *     3) 通过 window.dfOnLeave 注册离开前清理，避免面板/光效状态跨页残留。
 *
 * 数据流：POST 表单编码到 /ai/chat（同源、带 _csrf），服务端代理调用 Ark，
 *        返回 {"code":0,"data":{"text":"…"}}
 */
(function () {
  'use strict';

  /* 时长（逐条对应 dupe-intelligence.css 里的原始条目） */
  var FAB_MS      = 200; /* .di-fab-enter-active / -leave-active : opacity .2s ease, transform .2s ease */
  var OVERLAY_MS  = 450; /* .di-overlay-enter-active / -leave-active : opacity .35s, backdrop-filter .45s */
  var EDGE_IN_MS  = 600; /* .di-edge-enter-active : di-edge-fade .6s ease-out both */
  var EDGE_OUT_MS = 350; /* .di-edge-leave-active : di-edge-fade .35s ease-in reverse both */
  var BURST_MS    = 950; /* .di-burst : di-edge-burst .95s cubic-bezier(.22,1,.36,1) both */

  var state = { isOpen: false, busy: false, history: [], timers: {}, rootRef: null };
  var bound = false;

  /* ---------- 现场取节点（换页后 DOM 会被替换，一律不缓存） ---------- */

  function byId(id) { return document.getElementById(id); }
  function rootEl()    { return byId('di-assistant'); }
  function fabWrapEl() { return byId('di-fab-wrap'); }
  function overlayEl() { return byId('di-overlay'); }
  function edgeEl()    { return byId('di-edge'); }
  function burstEl()   { return byId('di-burst'); }
  function bodyEl()    { return byId('di-body'); }
  function emptyEl()   { return byId('di-empty'); }
  function inputEl()   { return byId('di-input'); }
  function sendBtnEl() { return byId('di-send'); }

  function cfg() {
    var r = rootEl();
    if (!r) return {};
    try { return JSON.parse(r.getAttribute('data-config') || '{}'); } catch (e) { return {}; }
  }
  function i18n() { return cfg().i18n || {}; }

  /* ---------- 过渡时序（对应 Vue Transition 的两步语义） ---------- */

  function later(key, ms, fn) {
    clearTimeout(state.timers[key]);
    state.timers[key] = setTimeout(fn, ms);
  }
  function clearTimers() {
    for (var k in state.timers) { if (state.timers.hasOwnProperty(k)) clearTimeout(state.timers[k]); }
    state.timers = {};
  }

  /* enter：enter-from → enter-active 两步。
     起始类在强制 reflow 落位后「同一 tick 内」摘掉，不依赖 requestAnimationFrame——
     标签页被切到后台/渲染被节流时 rAF 不触发，会导致元素卡在 opacity:0 的起始态。 */
  function enter(el, name, ms) {
    if (!el) return;
    clearTimeout(state.timers[name]);
    clearTimeout(state.timers[name + ':from']);
    el.hidden = false;
    el.classList.remove(name + '-leave-active', name + '-leave-to');
    el.classList.add(name + '-enter-from');
    void el.offsetWidth;                        /* 强制提交起始状态，作为过渡的起点值 */
    el.classList.add(name + '-enter-active');
    el.classList.remove(name + '-enter-from');
    /* 兜底：极端情况下若起始类仍在，60ms 后再摘一次，保证不会永久停在起点态 */
    state.timers[name + ':from'] = setTimeout(function () {
      el.classList.remove(name + '-enter-from');
    }, 60);
    later(name, ms, function () { el.classList.remove(name + '-enter-active'); });
  }

  /* leave：leave-active → leave-to 两步 */
  function leave(el, name, ms) {
    if (!el) return;
    clearTimeout(state.timers[name]);
    el.classList.remove(name + '-enter-active', name + '-enter-from');
    el.classList.add(name + '-leave-active');
    void el.offsetWidth;
    el.classList.add(name + '-leave-to');
    later(name, ms, function () {
      el.hidden = true;
      el.classList.remove(name + '-leave-active', name + '-leave-to');
    });
  }

  function fireBurst() {
    var burst = burstEl();
    if (!burst) return;
    burst.hidden = false;
    later('burst', BURST_MS, function () { if (burst) burst.hidden = true; });
  }

  function open() {
    if (state.isOpen || !rootEl()) return;
    state.isOpen = true;
    leave(fabWrapEl(), 'di-fab', FAB_MS);
    enter(overlayEl(), 'di-overlay', OVERLAY_MS);
    enter(edgeEl(), 'di-edge', EDGE_IN_MS);
    fireBurst();
    var input = inputEl();
    if (input) later('focus', OVERLAY_MS * 0.4, function () { try { input.focus(); } catch (e) {} });
  }

  function close() {
    if (!state.isOpen) return;
    state.isOpen = false;
    leave(overlayEl(), 'di-overlay', OVERLAY_MS);
    leave(edgeEl(), 'di-edge', EDGE_OUT_MS);
    var burst = burstEl();
    if (burst) burst.hidden = true;
    enter(fabWrapEl(), 'di-fab', FAB_MS);
  }

  /* ---------- 消息渲染（全部走 textContent，避免 XSS） ---------- */

  function scrollDown() {
    var b = bodyEl();
    if (b) b.scrollTop = b.scrollHeight;
  }

  function appendMsg(kind, text) {
    var b = bodyEl();
    if (!b) return null;
    var div = document.createElement('div');
    div.className = 'di-msg di-msg--' + kind;
    div.textContent = text;
    b.appendChild(div);
    scrollDown();
    return div;
  }

  function appendThinking() {
    var b = bodyEl();
    if (!b) return null;
    var div = document.createElement('div');
    div.className = 'di-msg di-msg--ai';
    var span = document.createElement('span');
    span.className = 'di-thinking-shimmer';
    span.textContent = i18n().thinking || '…';
    div.appendChild(span);
    b.appendChild(div);
    scrollDown();
    return div;
  }

  function hideEmpty() {
    var box = emptyEl();
    if (box && !box.hidden) box.hidden = true;
  }

  /* ---------- 检索结果卡片 ---------- */

  function initialsOf(title) {
    var t = String(title || '');
    var m = t.match(/[A-Za-z0-9]/g);
    if (m && m.length) return m.slice(0, 2).join('').toUpperCase();
    return t.slice(0, 2);
  }

  /* 数据全部来自本站后端（已本地化），一律用 textContent 渲染，不做 HTML 注入 */
  function appendResults(list, query) {
    var b = bodyEl();
    if (!b || !list || !list.length) return;
    var wrap = document.createElement('div');
    wrap.className = 'di-results';

    for (var i = 0; i < list.length; i++) {
      var r = list[i];
      if (!r || !r.url) continue;
      var a = document.createElement('a');
      a.className = 'di-res';
      a.setAttribute('href', r.url);

      var cov = document.createElement('span');
      cov.className = 'di-res__cov';
      if (r.cover) {
        var img = document.createElement('img');
        img.src = r.cover;
        img.alt = '';
        img.loading = 'lazy';
        cov.appendChild(img);
      } else {
        cov.textContent = initialsOf(r.title);
      }
      a.appendChild(cov);

      var bd = document.createElement('span');
      bd.className = 'di-res__bd';
      var t = document.createElement('b');
      t.textContent = r.title || '';
      bd.appendChild(t);
      if (r.brief) {
        var em = document.createElement('em');
        em.textContent = r.brief;
        bd.appendChild(em);
      }
      var metas = [r.category, r.edition, r.mc, r.platform];
      var meta = document.createElement('span');
      meta.className = 'di-res__meta';
      for (var k = 0; k < metas.length; k++) {
        if (!metas[k]) continue;
        var chip = document.createElement('i');
        chip.textContent = metas[k];
        meta.appendChild(chip);
      }
      if (meta.childNodes.length) bd.appendChild(meta);
      a.appendChild(bd);

      var price = document.createElement('span');
      price.className = 'di-res__price' + (r.is_free ? ' is-free' : (r.iron ? ' is-iron' : ' is-gold'));
      price.textContent = r.price || '';
      a.appendChild(price);

      wrap.appendChild(a);
    }

    /* 用同一关键词去资源市场看全部（站内链接，站点 PJAX 会接管） */
    if (query) {
      var all = document.createElement('a');
      all.className = 'di-seeall';
      all.setAttribute('href', '/resources?q=' + encodeURIComponent(query));
      all.textContent = (i18n().see_all || '') + ' →';
      wrap.appendChild(all);
    }

    b.appendChild(wrap);
    scrollDown();
  }

  function setBusy(v) {
    state.busy = v;
    var sb = sendBtnEl(); if (sb) sb.disabled = v;
    var i = inputEl();   if (i) i.disabled = v;
  }

  function autoGrow() {
    var i = inputEl();
    if (!i) return;
    i.style.height = 'auto';
    i.style.height = Math.min(i.scrollHeight, 132) + 'px';
  }

  /* ---------- 发送 ---------- */

  function send(text) {
    text = (text || '').trim();
    var c = cfg();
    if (!text || state.busy || !c.canChat || !c.endpoint) return;

    hideEmpty();
    appendMsg('user', text);
    setBusy(true);
    var i = inputEl();
    if (i) { i.value = ''; autoGrow(); }

    var thinking = appendThinking();
    var payload = new URLSearchParams();
    payload.set('_csrf', c.csrf || '');
    payload.set('message', text);
    payload.set('page', c.page || '');
    if (c.userId) payload.set('user_id', String(c.userId));
    if (c.query)  payload.set('q', String(c.query));
    payload.set('history', JSON.stringify(state.history.slice(-6)));  /* 只带最近 6 条已完成轮次 */

    fetch(c.endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
      },
      body: payload.toString()
    })
      .then(function (res) {
        var T = i18n();
        // 错误分支（限流/未登录/会话过期等在开流前返回 JSON）
        if (!res.ok || !res.body || !res.body.getReader) {
          return res.json().catch(function () { return { code: res.status }; }).then(function (j) {
            if (thinking) { thinking.remove(); thinking = null; }
            if (j.code === 401) appendMsg('err', j.message || T.login_required || '');
            else if (j.code === 429) appendMsg('err', j.message || T.limit || '');
            else if (j.code === 419) appendMsg('err', T.session_expired || T.error || '');
            else appendMsg('err', (j && j.message) || T.error || '');
          });
        }
        // 流式：逐帧渲染
        var reader = res.body.getReader();
        var decoder = new TextDecoder('utf-8');
        var buf = '', full = '', aiDiv = null;
        function bubble() {
          if (thinking) { thinking.remove(); thinking = null; }
          if (!aiDiv) aiDiv = appendMsg('ai', '');
          return aiDiv;
        }
        function pump() {
          return reader.read().then(function (r) {
            if (r.done) return;
            buf += decoder.decode(r.value, { stream: true });
            var idx;
            while ((idx = buf.indexOf('\n\n')) >= 0) {
              var raw = buf.slice(0, idx); buf = buf.slice(idx + 2);
              if (raw.indexOf('data: ') !== 0) continue;
              var ev;
              try { ev = JSON.parse(raw.slice(6)); } catch (e) { continue; }
              if (ev.type === 'delta') {
                full += ev.text || '';
                bubble().textContent = full;
                scrollDown();
              } else if (ev.type === 'cards') {
                appendResults(ev.items || [], ev.query || '');
              } else if (ev.type === 'status') {
                bubble().textContent = full + (ev.text ? ('\n' + ev.text) : '');
                scrollDown();
              } else if (ev.type === 'error') {
                throw new Error(ev.detail || i18n().error || '');
              }
            }
            return pump();
          });
        }
        return pump().then(function () {
          if (thinking) { thinking.remove(); thinking = null; }
          if (full) {
            if (!aiDiv) appendMsg('ai', full);
            state.history.push({ role: 'user', content: text });
            state.history.push({ role: 'assistant', content: full });
            if (state.history.length > 12) state.history = state.history.slice(-12);
          }
        }).catch(function (err) {
          if (thinking) { thinking.remove(); thinking = null; }
          appendMsg('err', (err && err.message) || i18n().error || '');
        });
      })
      .then(function () {
        setBusy(false);
        var i2 = inputEl();
        try { if (i2) i2.focus(); } catch (e) {}
      });
  }

  /* ---------- 事件委托：换页后节点被替换也能命中 ---------- */

  /* 兜底自愈：若当前 DOM 上的入口根不是我们初始化过的那一个（说明内容区被换过，
     而站点钩子没走到），先按新 DOM 重新初始化，再继续处理这次事件。 */
  function ensureBound() {
    var r = rootEl();
    if (r && r !== state.rootRef) init();
  }

  function onDocClick(e) {
    var t = e.target;
    if (!t || !t.closest) return;
    if (t.closest('#di-fab') || t.closest('#di-close') || t.closest('.di-chip')) ensureBound();
    if (t.closest('#di-fab')) { open(); return; }
    if (t.closest('#di-close')) { close(); return; }
    var ov = overlayEl();
    if (ov && !ov.hidden && t === ov) { close(); return; }   /* 对应原源码的 @click.self */
    var chip = t.closest('.di-chip');
    if (chip) {
      var q = chip.getAttribute('data-q') || chip.textContent || '';
      var i = inputEl();
      if (i) { i.value = q; autoGrow(); }
      send(q);
    }
  }

  function onDocSubmit(e) {
    var f = e.target;
    if (!f || f.id !== 'di-form') return;
    e.preventDefault();
    var i = inputEl();
    send(i ? i.value : '');
  }

  function onDocInput(e) {
    if (e.target && e.target.id === 'di-input') autoGrow();
  }

  function onDocKeydown(e) {
    if (e.key === 'Escape' && state.isOpen) { close(); return; }
    /* 对应原组件注册的快捷键 meta_i */
    if ((e.metaKey || e.ctrlKey) && String(e.key).toLowerCase() === 'i' && rootEl()) {
      e.preventDefault();
      ensureBound();
      if (state.isOpen) close(); else open();
      return;
    }
    if (e.key === 'Enter' && !e.shiftKey && e.target && e.target.id === 'di-input') {
      e.preventDefault();
      send(e.target.value);
    }
  }

  function bind() {
    if (bound) return;
    document.addEventListener('click', onDocClick, false);
    document.addEventListener('submit', onDocSubmit, false);
    document.addEventListener('input', onDocInput, false);
    document.addEventListener('keydown', onDocKeydown, false);
    bound = true;
  }

  function unbind() {
    if (!bound) return;
    document.removeEventListener('click', onDocClick, false);
    document.removeEventListener('submit', onDocSubmit, false);
    document.removeEventListener('input', onDocInput, false);
    document.removeEventListener('keydown', onDocKeydown, false);
    bound = false;
  }

  /* ---------- 初始化 / 换页重挂 / 离开清理 ---------- */

  /* 幂等：首次加载、以及站点每次 PJAX 换页结束后（window.dfPageInit）都会调用 */
  function init() {
    unbind();                 /* 旧监听先摘掉，避免重复绑定导致重复触发 */
    clearTimers();
    state.isOpen = false;
    state.busy = false;
    state.history = [];

    if (!rootEl()) { state.rootRef = null; return; }    /* 当前页面没有助手入口 */

    /* 异常情况下同一页若残留多个入口根，只保留第一个 */
    var roots = document.querySelectorAll('#di-assistant');
    for (var k = 1; k < roots.length; k++) {
      if (roots[k].parentNode) roots[k].parentNode.removeChild(roots[k]);
    }

    /* 归位到「关闭态」，避免上一页的状态残留到新页 */
    var fw = fabWrapEl(); if (fw) { fw.hidden = false; if (fw.className !== 'di-fab-wrap') fw.className = 'di-fab-wrap'; }
    var ov = overlayEl(); if (ov) { ov.hidden = true;  if (ov.className !== 'di-overlay') ov.className = 'di-overlay'; }
    var eg = edgeEl();    if (eg) { eg.hidden = true;  if (eg.className !== 'di-edge') eg.className = 'di-edge'; }
    var bd = burstEl();   if (bd) { bd.hidden = true;  if (bd.className !== 'di-burst di-burst--lite') bd.className = 'di-burst di-burst--lite'; }

    bind();
    state.rootRef = rootEl();   /* 记住本次初始化对应的入口根，供 ensureBound() 判断是否被换过 */
  }

  /* 离开当前页前：停掉未完成的过渡与定时器，防止跨页残留 */
  function cleanup() {
    clearTimers();
    unbind();
    state.isOpen = false;
    state.busy = false;
  }

  if (typeof window.dfOnLeave === 'function') {
    try { window.dfOnLeave(cleanup); } catch (e) {}
  }

  /* 站点 PJAX 换页结束后会调用 dfPageInit；若已有其它页面脚本定义过，先链式调用再执行自己 */
  var prevPageInit = window.dfPageInit;
  window.dfPageInit = function () {
    if (typeof prevPageInit === 'function') { try { prevPageInit(); } catch (e) {} }
    init();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
