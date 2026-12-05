/* ============================================================
   DupeForums —— 应用功能层脚本（heiziyuan 主题）
   移动导航 / 语言切换 / 合成验证码 / 等级进度 / 代码块增强 / 揭示兜底
   ============================================================ */
(function () {
  'use strict';

  /* ============================ 移动端导航抽屉 ============================ */
  (function () {
    var mnav = document.getElementById('mnav');
    var burger = document.getElementById('mnavBurger');
    if (!mnav || !burger) return;
    function open() { mnav.classList.add('open'); document.body.style.overflow = 'hidden'; }
    function close() { mnav.classList.remove('open'); document.body.style.overflow = ''; }
    burger.addEventListener('click', open);
    var x = document.getElementById('mnavClose');
    if (x) x.addEventListener('click', close);
    var veil = mnav.querySelector('[data-close]');
    if (veil) veil.addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  })();

  /* ============================ 语言切换浮层 ============================ */
  (function () {
    var pop = document.getElementById('langDropdown');
    if (!pop) return;
    function close() { pop.classList.remove('show'); }
    document.addEventListener('click', function (e) {
      var pill = e.target.closest('.js-langpill');
      if (pill) {
        e.preventDefault();
        if (pop.classList.contains('show')) { close(); return; }
        var r = pill.getBoundingClientRect();
        pop.style.left = Math.max(8, Math.min(window.innerWidth - 148, r.right - 132)) + 'px';
        pop.style.top = (r.bottom + 8) + 'px';
        pop.classList.add('show');
        return;
      }
      if (!pop.contains(e.target)) close();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  })();

  /* ============================ 等级进度弹层 ============================ */
  (function () {
    var modal = null, body = null, loading = false;

    function build() {
      if (modal) return;
      modal = document.createElement('div');
      modal.className = 'lv-modal';
      modal.innerHTML = '<div class="lv-modal__p">' +
        '<button class="lv-modal__x" type="button" aria-label="关闭">&times;</button>' +
        '<h3 class="lv-modal__t">等级进度</h3>' +
        '<div class="lv-modal__body"><div class="lv-modal__load">加载中…</div></div>' +
        '</div>';
      document.body.appendChild(modal);
      body = modal.querySelector('.lv-modal__body');
      modal.querySelector('.lv-modal__x').addEventListener('click', close);
      modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    }
    function open() {
      build();
      modal.classList.add('open');
      body.innerHTML = '<div class="lv-modal__load">加载中…</div>';
    }
    function close() { if (modal) modal.classList.remove('open'); }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function render(data) {
      var p = data.progress, u = data.user, lv = p.level_number;
      var have = p.xp - p.prev_min_xp, need = p.next_min_xp - p.prev_min_xp, isMax = !p.next_level_name;
      var html = '<div class="lv-modal__cur">' +
        '<img src="/rank-medals/lvl/Lv.' + (lv > 10 ? 10 : lv) + '.png" alt="Lv.' + lv + '" style="height:40px">' +
        '<div><div style="font-size:.95rem;font-weight:600">' + esc(u.username) + '</div>' +
        '<div class="lv-modal__xp">' + esc(p.level_name) + ' · ' + p.xp + ' XP</div></div></div>';
      html += '<div class="lv-modal__barwrap"><div class="lv-modal__bar" style="width:' + p.progress + '%"></div></div>';
      html += '<div class="lv-modal__nums">';
      html += isMax
        ? '<span>已达最高等级</span><span>' + p.xp + ' XP</span>'
        : '<span>' + have + ' / ' + need + ' XP</span><span>' + p.progress + '% → ' + esc(p.next_level_name) + '</span>';
      html += '</div>';
      body.innerHTML = html;
    }

    document.addEventListener('click', function (e) {
      var el = e.target.closest('[data-level-user-id]');
      if (!el) return;
      e.preventDefault();
      var uid = parseInt(el.getAttribute('data-level-user-id'), 10);
      if (!(uid > 0) || loading) return;
      loading = true;
      open();
      fetch('/users/' + uid + '/level-progress')
        .then(function (r) { return r.json(); })
        .then(function (d) {
          loading = false;
          if (d.success) render(d);
          else body.innerHTML = '<div class="lv-modal__err">' + esc(d.error || '加载失败') + '</div>';
        })
        .catch(function () {
          loading = false;
          body.innerHTML = '<div class="lv-modal__err">网络错误，请稍后再试</div>';
        });
    });
  })();

  /* ============================ Minecraft 合成验证码 ============================
     全局监听走 document 事件委托，这里不要按「当前页面有无触发元素」提前 return，
     否则静默导航（PJAX）切到带验证码的页面（如注册页）后验证码会失效。 */
  (function () {
    var panel = null, capEl = null, statEl = null, outImg = null, outCount = null;
    var puzzle = null, grid = [], inv = [], sel = null;
    var activeTrigger = null, busy = false, ghost = null, drag = null;
    var checkTimer = null, lastSig = '', inflight = false;

    var COPY = {
      instr: '把材料摆进合成格，右侧产物正确即可通过（有序合成看位置，无序合成只看材料）。',
      idle: '拖动材料到任意格子，也可以点选物品后再点目标格子',
      ok: '合成成功，验证通过',
      wrong: '配方不正确，可调整后重试',
      expired: '验证已过期，正在重新出题…',
      max: '尝试次数过多，正在重新出题…',
      net: '网络错误，请稍后再试',
      fail: '出题失败'
    };

    function build() {
      if (panel) return;
      panel = document.createElement('div');
      panel.className = 'mccap-panel';
      panel.hidden = true;
      panel.innerHTML =
        '<div class="mccap-panel__hd"><h3>合成验证</h3><button class="mccap-panel__x" type="button" aria-label="关闭">&times;</button></div>' +
        '<p class="mccap__hint">' + COPY.instr + '</p>' +
        '<div class="mccap-body">' +
          '<span class="mcui mcui-Crafting_Table pixel-image">' +
            '<span class="mcui-input">' +
              '<span class="mcui-row" data-row="0"></span>' +
              '<span class="mcui-row" data-row="1"></span>' +
              '<span class="mcui-row" data-row="2"></span>' +
            '</span>' +
            '<span class="mcui-arrow"><br></span>' +
            '<span class="mcui-output"><span class="invslot invslot-large"><span class="invslot-item"><img data-out alt="产物"></span><span data-outcount style="position:absolute;right:-4px;bottom:-4px;color:#fff;font-size:13px;font-weight:700;text-shadow:2px 2px 0 #3f3f3f"></span></span></span>' +
            '<span class="mcui-row mcui-row-inventory" data-inv></span>' +
          '</span>' +
        '</div>' +
        '<p class="mcstat"></p>';
      capEl = panel.querySelector('.mcui-Crafting_Table');
      statEl = panel.querySelector('.mcstat');
      outImg = panel.querySelector('[data-out]');
      outCount = panel.querySelector('[data-outcount]');
      panel.querySelector('.mccap-panel__x').addEventListener('click', close);
      bind();
    }

    function close() {
      if (!panel) return;
      panel.hidden = true;
      cancelDrag();
    }

    function itemHtml(cell) {
      return cell ? '<span class="invslot-item"><img src="' + cell.texture + '" alt=""></span>' : '';
    }

    function renderGrid() {
      for (var r = 0; r < 3; r++) {
        var row = capEl.querySelector('.mcui-row[data-row="' + r + '"]');
        var html = '';
        for (var c = 0; c < 3; c++) {
          var i = r * 3 + c, cell = grid[i];
          var on = sel && sel.t === 'grid' && sel.i === i;
          html += '<span class="invslot ' + (cell ? 'is-fill' : 'is-empty') + (on ? ' is-sel' : '') + '" data-g="' + i + '">' + itemHtml(cell) + '</span>';
        }
        row.innerHTML = html;
      }
    }

    function renderInv() {
      var html = '';
      for (var k = 0; k < inv.length; k++) {
        var on = sel && sel.t === 'inv' && sel.i === k;
        html += '<span class="invslot ' + (inv[k] ? 'is-fill' : 'is-empty') + (on ? ' is-sel' : '') + '" data-i="' + k + '">' + itemHtml(inv[k]) + '</span>';
      }
      capEl.querySelector('[data-inv]').innerHTML = html;
    }

    function render() { renderGrid(); renderInv(); }

    function setStat(text, kind) {
      statEl.textContent = text || '';
      statEl.className = 'mcstat' + (kind ? ' ' + kind : '');
    }

    function arr(t) { return t === 'grid' ? grid : inv; }

    /* 任意格之间自由移动/交换：合成格↔合成格、合成格↔物品栏 */
    function moveItem(from, to) {
      if (!from || !to) return false;
      if (from.t === to.t && from.i === to.i) return false;
      var a = arr(from.t), b = arr(to.t);
      var tmp = b[to.i] || null;
      b[to.i] = a[from.i] || null;
      a[from.i] = tmp;
      return true;
    }

    function tap(t, i) {
      if (sel && (sel.t !== t || sel.i !== i) && moveItem(sel, { t: t, i: i })) { after(); return; }
      if (!arr(t)[i]) { sel = null; render(); return; }
      sel = (sel && sel.t === t && sel.i === i) ? null : { t: t, i: i };
      render();
    }

    function after() {
      sel = null;
      render();
      setStat('');
      scheduleCheck();
    }

    function flatGrid() {
      var out = [];
      for (var i = 0; i < 9; i++) out.push(grid[i] ? grid[i].item : null);
      return out;
    }

    function hasAny() {
      for (var i = 0; i < 9; i++) if (grid[i]) return true;
      return false;
    }

    function scheduleCheck() {
      if (checkTimer) clearTimeout(checkTimer);
      checkTimer = setTimeout(sendCheck, 420);
    }

    /* 只认结果：把整张 3x3 交给服务端判定，正确即通过 */
    function sendCheck() {
      if (!puzzle || !hasAny()) return;
      var flat = flatGrid();
      var sig = flat.join('|');
      if (sig === lastSig || inflight) return;
      lastSig = sig;
      inflight = true;
      fetch('/captcha/verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ puzzle_id: puzzle.puzzle_id, grid: flat })
      }).then(function (r) { return r.json(); }).then(function (d) {
        inflight = false;
        if (d.success) {
          setStat(COPY.ok, 'ok');
          setTimeout(function () { finish(d.token); }, 420);
          return;
        }
        if (d.code === 'expired' || d.code === 'max_attempts' || d.code === 'wrong_reset') {
          setStat(d.code === 'max_attempts' ? COPY.max : COPY.expired, 'err');
          lastSig = '';
          setTimeout(load, 900);
        } else if (d.code === 'wrong') {
          setStat(COPY.wrong, 'err');
        } else {
          setStat(d.error || COPY.fail, 'err');
        }
        // 请求期间玩家又调整过，则对新局面继续判定
        if (flatGrid().join('|') !== lastSig) scheduleCheck();
      }).catch(function () {
        inflight = false;
        lastSig = '';
        setStat(COPY.net, 'err');
      });
    }

    function finish(token) {
      close();
      if (activeTrigger) {
        activeTrigger.classList.add('is-ok');
        var b = activeTrigger.querySelector('.robot__b');
        if (b) b.textContent = '已完成';
        var form = activeTrigger.closest('form');
        if (form) {
          var f = form.querySelector('input[name="captcha_token"]');
          if (f) f.value = token || '';
        }
      }
    }

    function load() {
      if (busy) return;
      busy = true;
      sel = null; lastSig = '';
      setStat('正在出题…');
      fetch('/captcha/generate').then(function (r) { return r.json(); }).then(function (d) {
        busy = false;
        if (!d.success) { setStat(COPY.fail, 'err'); return; }
        puzzle = d.puzzle;
        grid = [];
        for (var r2 = 0; r2 < 3; r2++) {
          for (var c = 0; c < 3; c++) {
            grid[r2 * 3 + c] = puzzle.grid[r2][c] || null;
          }
        }
        inv = puzzle.inventory.map(function (it) { return { item: it.item, texture: it.texture }; });
        outImg.src = puzzle.result.texture;
        outCount.textContent = puzzle.result.count > 1 ? puzzle.result.count : '';
        var hintEl = panel.querySelector('.mccap__hint');
        if (hintEl) hintEl.innerHTML = '<b>' + (puzzle.shaped ? '有序合成' : '无序合成') + '</b> · ' + COPY.instr;
        render();
        setStat(COPY.idle);
      }).catch(function () { busy = false; setStat(COPY.net, 'err'); });
    }

    /* 局部弹出：面板插在「我不是机器人」按钮之后，不做全屏遮罩、不锁页面滚动 */
    function open(t) {
      if (panel && !panel.hidden && activeTrigger === t) { close(); return; }
      build();
      if (panel.parentNode !== t.parentNode || panel.previousSibling !== t) {
        t.parentNode.insertBefore(panel, t.nextSibling);
      }
      activeTrigger = t;
      panel.hidden = false;
      load();
    }

    function slotAt(x, y) {
      var el = document.elementFromPoint(x, y);
      if (!el || !el.closest || !capEl.contains(el)) return null;
      var gs = el.closest('[data-g]');
      if (gs) return { t: 'grid', i: +gs.dataset.g };
      var is = el.closest('[data-i]');
      if (is) return { t: 'inv', i: +is.dataset.i };
      return null;
    }

    function markOver(t) {
      if (!capEl) return;
      capEl.querySelectorAll('.is-over').forEach(function (s) { s.classList.remove('is-over'); });
      if (!t) return;
      var el = capEl.querySelector(t.t === 'grid' ? '[data-g="' + t.i + '"]' : '[data-i="' + t.i + '"]');
      if (el) el.classList.add('is-over');
    }

    function cancelDrag() {
      drag = null;
      markOver(null);
      if (ghost) ghost.classList.remove('active');
    }

    /* 指针事件统一鼠标与触摸：拖动中跟手，松手落到指针下的格子 */
    function bind() {
      capEl.addEventListener('pointerdown', function (e) {
        if (e.button !== undefined && e.button !== 0) return;
        var el = e.target.closest ? e.target.closest('[data-g],[data-i]') : null;
        if (!el) return;
        e.preventDefault();
        var t = el.hasAttribute('data-g') ? { t: 'grid', i: +el.dataset.g } : { t: 'inv', i: +el.dataset.i };
        drag = { from: t, x: e.clientX, y: e.clientY, moved: false, cell: arr(t.t)[t.i] || null };
        try { capEl.setPointerCapture(e.pointerId); } catch (err) {}
      });

      capEl.addEventListener('pointermove', function (e) {
        if (!drag || !drag.cell) return;
        if (!drag.moved) {
          if (Math.abs(e.clientX - drag.x) < 6 && Math.abs(e.clientY - drag.y) < 6) return;
          drag.moved = true;
          if (!ghost) { ghost = document.createElement('img'); ghost.className = 'mc-drag-ghost'; document.body.appendChild(ghost); }
          ghost.src = drag.cell.texture;
          ghost.classList.add('active');
        }
        e.preventDefault();
        if (ghost) { ghost.style.left = e.clientX + 'px'; ghost.style.top = e.clientY + 'px'; }
        markOver(slotAt(e.clientX, e.clientY));
      });

      capEl.addEventListener('pointerup', function (e) {
        if (!drag) return;
        var d = drag;
        drag = null;
        try { capEl.releasePointerCapture(e.pointerId); } catch (err) {}
        if (!d.moved) { cancelDrag(); tap(d.from.t, d.from.i); return; }
        var to = slotAt(e.clientX, e.clientY);
        cancelDrag();
        if (to && moveItem(d.from, to)) after();
      });

      capEl.addEventListener('pointercancel', function () { cancelDrag(); });
    }

    document.addEventListener('click', function (e) {
      var t = e.target.closest ? e.target.closest('[data-mc-captcha]') : null;
      if (!t) return;
      e.preventDefault();
      if (t.classList.contains('is-ok')) return;
      open(t);
    });

    /* 点击面板与触发按钮以外的区域则收起 */
    document.addEventListener('click', function (e) {
      if (!panel || panel.hidden) return;
      if (panel.contains(e.target)) return;
      if (e.target.closest && e.target.closest('[data-mc-captcha]')) return;
      close();
    });

    document.addEventListener('submit', function (e) {
      var forms = e.target.querySelectorAll ? e.target.querySelectorAll('[data-mc-captcha]') : [];
      if (!forms.length) return;
      var t = forms[0];
      if (t.classList.contains('is-ok')) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      var f = e.target.querySelector('input[name="captcha_token"]');
      if (f) f.value = '';
      open(t);
    }, true);
  })();

  /* ============================ Prism 代码块增强 ============================
     可重入（window.dfInitPrism）：静默导航替换内容后，给新的代码块补行号 / 复制按钮
     并重新高亮。 */
  (function () {
    function enhance() {
      var boxes = document.querySelectorAll('.rich-content pre');
      if (!boxes.length) return;
      if (window.Prism && Prism.plugins && Prism.plugins.autoloader) {
        Prism.plugins.autoloader.languages_path = 'https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/';
      }
      boxes.forEach(function (pre) {
        var code = pre.querySelector('code');
        if (!code) return;
        var m = (code.className || '').match(/language-([\w-]+)/);
        if (m && pre.className.indexOf('language-') === -1) pre.className += ' language-' + m[1];
        if (m) pre.setAttribute('data-language', m[1].toUpperCase());
        var text = code.textContent || '';
        var lines = text.split('\n');
        if (lines.length && lines[lines.length - 1] === '') lines.pop();
        if (lines.length > 1 && !pre.querySelector('.line-numbers')) {
          var n = document.createElement('div');
          n.className = 'line-numbers';
          var h = '';
          for (var i = 1; i <= lines.length; i++) h += '<span>' + i + '</span>';
          n.innerHTML = h;
          pre.insertBefore(n, code);
          pre.addEventListener('scroll', function () { n.style.transform = 'translateY(' + (-pre.scrollTop) + 'px)'; });
        }
        if (!pre.querySelector('.copy-btn')) {
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'copy-btn';
          btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg><span>复制</span>';
          btn.addEventListener('click', function () {
            var t = code.textContent || '';
            var done = function () {
              var s = btn.querySelector('span');
              btn.classList.add('copied');
              if (s) s.textContent = '已复制';
              setTimeout(function () { btn.classList.remove('copied'); if (s) s.textContent = '复制'; }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
              navigator.clipboard.writeText(t).then(done).catch(function () {});
            } else {
              var ta = document.createElement('textarea');
              ta.value = t; ta.style.position = 'fixed'; ta.style.opacity = '0';
              document.body.appendChild(ta); ta.select();
              try { document.execCommand('copy'); done(); } catch (e) {}
              document.body.removeChild(ta);
            }
          });
          pre.appendChild(btn);
        }
      });
      if (window.Prism) { try { Prism.highlightAllUnder(document.querySelector('.rich-content') || document.body); } catch (e) {} }
    }
    window.dfInitPrism = enhance;
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhance); else enhance();
  })();
})();

/* ============================ 滚动揭示（.reveal）兜底 ============================
   设计稿 assets/site.js 用 IntersectionObserver(threshold:.12) 做揭示动画：
   要求元素「面积的 12%」进入视口才加 .in（.reveal 初始 opacity:0）。
   当某个区块比视口高很多时（资源详情的长正文、论坛帖子正文等），12% 的比例可能
   永远达不到，或要滚动很久才触发 —— 表现为「正文一直不显示，滚一下才出来」。
   这里只做兜底：任何「已有一点点进入视口」的 .reveal 元素直接补上 .in。
   不动 site.js、不覆盖它设置的 transitionDelay（保留原有错峰动画）。 */
(function () {
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function sweep() {
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var els = document.querySelectorAll('.reveal:not(.in)');
    for (var i = 0; i < els.length; i++) {
      var r = els[i].getBoundingClientRect();
      // 已与视口相交（哪怕只露出一部分），或元素高于视口导致阈值永远达不到
      if ((r.bottom > 0 && r.top < vh) || r.height > vh) els[i].classList.add('in');
    }
  }
  window.dfRevealSweep = sweep;

  if (reduce) {
    sweep();
    return;
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', sweep);
  else sweep();
  window.addEventListener('load', sweep);
  window.addEventListener('scroll', sweep, { passive: true });
  window.addEventListener('resize', sweep);
  [200, 600, 1500].forEach(function (t) { setTimeout(sweep, t); });
})();

/* ============================ 结果区 AJAX 局部刷新 ============================
   目标：/search、/resources、/categories/{slug} 的 搜索 / 筛选 / 排序 / 翻页
   只替换结果容器（[data-ajax-results]）的内部节点，不整页重载，从而保持滚动位置。
   任何异常、非 2xx、找不到目标容器，都回退为 location.href 原生跳转；无 JS 时
   表单与链接本身即原生提交 / 跳转，功能不丢。 */
(function () {
  'use strict';

  var SEL = '[data-ajax-results]';

  function container() { return document.querySelector(SEL); }

  // 统一成相对地址用于 pushState（地址栏简洁，且保证同源）
  function relUrl(u) {
    try { var x = new URL(u, location.href); return x.pathname + x.search + x.hash; }
    catch (e) { return u; }
  }

  /* 拿不到结果容器时（例如目标是另一类页面），优先转交全站静默导航，其次才原生跳转 */
  function navFallback(u) {
    if (typeof window.dfNavigate === 'function') { window.dfNavigate(u); return; }
    location.href = u;
  }

  function load(url, push) {
    var el = container();
    if (!el) { navFallback(url); return; }
    var y = window.scrollY || window.pageYOffset || 0;
    el.classList.add('is-loading');
    fetch(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    }).then(function (res) {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var fresh = doc.querySelector(SEL);
      if (!fresh) { navFallback(url); return; }
      el.innerHTML = fresh.innerHTML;
      if (push) { try { history.pushState({ dfAjax: 1 }, '', relUrl(url)); } catch (e) {} }
      window.scrollTo(0, y);
      if (typeof window.dfRevealSweep === 'function') window.dfRevealSweep();
      el.classList.remove('is-loading');
    }).catch(function () {
      navFallback(url);
    });
  }

  window.dfLoadResults = load;

  /* 表单提交拦截：仅 method=get 的 [data-ajax-form] */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.nodeType !== 1 || !form.hasAttribute || !form.hasAttribute('data-ajax-form')) return;
    var method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method !== 'get') return;
    e.preventDefault();
    var qs = new URLSearchParams(new FormData(form)).toString();
    var base = form.action || location.href;
    var url = base + (qs ? (base.indexOf('?') >= 0 ? '&' : '?') + qs : '');
    load(url, true);
  }, false);

  /* 链接点击拦截：只处理「结果容器内、且指向当前页」的链接（翻页 / 清除关键词等），
     其余结果容器内的链接（如资源卡片跳到详情页）交给全站静默导航处理。 */
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var t = e.target;
    var a = t && t.closest ? t.closest('a[href]') : null;
    if (!a) return;
    if (!a.closest(SEL)) return;
    if (a.hasAttribute('target') || a.hasAttribute('download')) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;
    var u;
    try { u = new URL(a.href, location.href); } catch (err) { return; }
    if (u.origin !== location.origin) return;
    if (u.pathname !== location.pathname) return;
    e.preventDefault();
    load(u.href, true);
  }, false);

  /* 浏览器前进 / 后退：仅处理由结果区局部刷新写入的历史条目（dfAjax 标记）。
     全站静默导航写入的历史条目（dfNav 标记）由下方 PJAX 模块负责，两者互不抢。 */
  window.addEventListener('popstate', function () {
    var st = history.state;
    if (!st || !st.dfAjax) return;
    if (container()) load(location.href, false);
  });
})();

/* ============================ 顶部进度条 + 全站静默导航（PJAX） ============================
   目标：站内跳转不再整页刷新，改为 fetch + 局部替换主内容区，顶部显示进度条。
   要点：
   - 只接管同源 GET 链接（含 method=get 的表单）；POST 表单保持原生提交，CSRF / 会话逻辑不动。
   - **只在前台布局内部接管**：前台（layouts/default.php）与后台（layouts/admin.php）的
     <head> 基线与页面外壳都不同（见下方 layoutOf/sameLayout），跨布局一律整页跳转，
     否则会出现「前台导航 + 后台内容」这类错位页面。
   - 替换范围：主内容区 [data-df-content]、<title> / description / JSON-LD，
     页面级样式（<head> 里 <!--dfcss:start-->…<!--dfcss:end--> 之间）、
     页面级脚本（<!--dfjs:start-->…<!--dfjs:end--> 之间，重新执行）、
     内容区里的内联 <script>（重新执行）。
   - 任何异常（非 2xx / 非 HTML / 解析不到内容区）都回退 location.href 原生跳转；
     禁用 JS 时链接本身就是原生跳转，功能不丢。
   - 换页时清理上一页登记的定时器（window.dfOnLeave）、DOM 编辑器实例与页面级监听，
     避免验证码轮询 / 轮播定时器在离场后继续跑。 */
(function () {
  'use strict';

  var CONTENT_SEL = '[data-df-content]';
  var FLASH_SEL = '[data-df-flash]';
  var CSS_MARK = 'dfcss';
  var JS_MARK = 'dfjs';

  /* ---------------- 顶部进度条 ---------------- */
  var bar = document.createElement('div');
  bar.id = 'dfProgress';
  bar.setAttribute('aria-hidden', 'true');
  bar.appendChild(document.createElement('i'));
  document.body.appendChild(bar);
  var fill = bar.firstChild;
  var tickTimer = null, hideTimer = null, val = 0;

  function progStart() {
    if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
    if (tickTimer) { clearInterval(tickTimer); tickTimer = null; }
    bar.classList.add('on');
    bar.classList.remove('done');
    val = 8;
    fill.style.width = val + '%';
    tickTimer = setInterval(function () {
      val += Math.max(0.5, (88 - val) * 0.12);
      if (val > 88) val = 88;
      fill.style.width = val + '%';
    }, 110);
  }
  function progDone() {
    if (tickTimer) { clearInterval(tickTimer); tickTimer = null; }
    fill.style.width = '100%';
    bar.classList.add('done');
    hideTimer = setTimeout(function () {
      bar.classList.remove('on', 'done');
      fill.style.width = '0';
    }, 220);
  }

  /* ---------------- 标记区间解析（布局输出的 <!--dfxxx:start/end--> 注释） ---------------- */
  function markerRange(root, name) {
    var res = { start: null, end: null, nodes: [] };
    if (!root) return res;
    var kids = root.childNodes, inRange = false;
    for (var i = 0; i < kids.length; i++) {
      var n = kids[i];
      if (n.nodeType === 8) {
        var v = (n.nodeValue || '').trim();
        if (v === name + ':start') { inRange = true; res.start = n; continue; }
        if (v === name + ':end') { inRange = false; res.end = n; continue; }
      }
      if (inRange) res.nodes.push(n);
    }
    return res;
  }

  function swapStyles(newDoc) {
    var cur = markerRange(document.head, CSS_MARK);
    var next = markerRange(newDoc.head, CSS_MARK);
    if (!cur.start || !cur.end) return;
    for (var i = 0; i < cur.nodes.length; i++) {
      if (cur.nodes[i].parentNode) cur.nodes[i].parentNode.removeChild(cur.nodes[i]);
    }
    for (var j = 0; j < next.nodes.length; j++) {
      try { document.head.insertBefore(document.importNode(next.nodes[j], true), cur.end); } catch (e) {}
    }
  }

  /* ---------------- 页面级脚本：按顺序重新执行 ---------------- */
  var loadedSrc = {};
  (function () {
    var ss = document.querySelectorAll('script[src]');
    for (var i = 0; i < ss.length; i++) {
      try { loadedSrc[new URL(ss[i].src, location.href).href] = 1; } catch (e) {}
    }
  })();

  function collectScripts(nodes) {
    var out = [];
    for (var i = 0; i < nodes.length; i++) {
      var n = nodes[i];
      if (n.nodeType === 1 && n.tagName === 'SCRIPT') out.push(n);
    }
    return out;
  }

  /* <script src> 已加载过的直接跳过（全局变量还在）；未加载的先下载（等待 load）再继续；
     内联脚本同步执行。保证「库 → 用库的代码」的先后顺序。 */
  function runScripts(list, endNode, done) {
    function insert(node) {
      if (endNode && endNode.parentNode) endNode.parentNode.insertBefore(node, endNode);
      else document.body.appendChild(node);
    }
    var i = 0;
    (function next() {
      if (i >= list.length) { done(); return; }
      var orig = list[i++];
      var s = document.createElement('script');
      var attrs = orig.attributes || [];
      for (var a = 0; a < attrs.length; a++) {
        try { s.setAttribute(attrs[a].name, attrs[a].value); } catch (e) {}
      }
      var rawSrc = orig.getAttribute('src');
      if (rawSrc) {
        var abs;
        try { abs = new URL(rawSrc, location.href).href; } catch (e) { abs = rawSrc; }
        if (loadedSrc[abs] && !orig.hasAttribute('data-df-reexec')) { next(); return; }
        loadedSrc[abs] = 1;
        s.src = abs;
        s.async = false;
        s.onload = next;
        s.onerror = next;
        insert(s);
      } else {
        s.textContent = orig.textContent;
        insert(s);
        next();
      }
    })();
  }

  /* ---------------- 上一页清理 ---------------- */
  var tracked = [];
  function startTrack() {
    var origDoc = document.addEventListener, origWin = window.addEventListener;
    document.addEventListener = function (t, fn, o) { tracked.push([0, t, fn, o]); return origDoc.call(document, t, fn, o); };
    window.addEventListener = function (t, fn, o) { tracked.push([1, t, fn, o]); return origWin.call(window, t, fn, o); };
    return function stop() {
      document.addEventListener = origDoc;
      window.addEventListener = origWin;
    };
  }
  function untrack() {
    for (var i = 0; i < tracked.length; i++) {
      var r = tracked[i];
      try { (r[0] ? window : document).removeEventListener(r[1], r[2], r[3]); } catch (e) {}
    }
    tracked = [];
  }

  var leaveFns = [];
  window.dfOnLeave = function (fn) { if (typeof fn === 'function') leaveFns.push(fn); };

  function runLeave() {
    var list = leaveFns;
    leaveFns = [];
    for (var i = 0; i < list.length; i++) { try { list[i](); } catch (e) {} }
    /* TinyMCE 实例挂在全局注册表里，不销毁会导致再次初始化同 id 编辑器失败 */
    if (window.tinymce && typeof window.tinymce.remove === 'function') {
      try { window.tinymce.remove(); } catch (e) {}
    }
  }

  function reinit() {
    if (typeof window.dfPageInit === 'function') { try { window.dfPageInit(); } catch (e) {} }
    if (typeof window.dfInitPrism === 'function') { try { window.dfInitPrism(); } catch (e) {} }
    if (typeof window.dfRevealSweep === 'function') { try { window.dfRevealSweep(); } catch (e) {} }
  }

  /* ---------------- 是否接管该链接 ---------------- */
  var SCHEME_SKIP = /^(mailto:|tel:|javascript:|data:)/i;
  var FILE_SKIP = /\.(xml|json|txt|csv|zip|rar|7z|jar|png|jpe?g|gif|webp|svg|ico|pdf|mp4|mp3|css|js|woff2?)$/i;
  var PATH_SKIP = /^\/lang\//;

  /* ---------------- 布局判定 ----------------
     前台（layouts/default.php）与后台（layouts/admin.php）是两套互相独立的布局：
     <head> 里的基线样式不同（前台 inner/account.css，后台 admin.css），页面外壳也不同
     （前台是 .nav + .foot，后台是 .adm__side 侧栏 + .adm__top 顶栏），而且两边的外壳
     都在 [data-df-content] 之外。若跨布局只替换主内容区，就会留下上一页的外壳、又拿不到
     新布局的样式（实测：从首页点进后台会残留前台导航、后台内容裸奔）。
     因此：仅当两侧都是前台布局时才静默替换，其余一律交由浏览器整页跳转。 */
  function layoutOf(u) {
    try {
      var p = new URL(u, location.href).pathname;
      return (p === '/admin' || p.indexOf('/admin/') === 0) ? 'admin' : 'site';
    } catch (e) { return null; }
  }
  function currentLayout() {
    return (document.body && document.body.getAttribute('data-df-layout')) || 'site';
  }
  function sameLayout(u) {
    return currentLayout() === 'site' && layoutOf(u) === 'site';
  }

  function resolvable(a) {
    if (!a || !a.getAttribute) return false;
    if (a.hasAttribute('target') || a.hasAttribute('download')) return false;
    if ((a.getAttribute('rel') || '').toLowerCase().indexOf('external') > -1) return false;
    if (a.getAttribute('data-pjax') === 'off') return false;
    var raw = a.getAttribute('href') || '';
    if (!raw || raw.charAt(0) === '#') return false;
    if (SCHEME_SKIP.test(raw)) return false;
    var u;
    try { u = new URL(a.href, location.href); } catch (e) { return false; }
    if (u.origin !== location.origin) return false;
    if (u.protocol !== 'http:' && u.protocol !== 'https:') return false;
    if (a.closest('[data-ajax-results]') && u.pathname === location.pathname) return false;   /* 同页结果区内的翻页/清除等，走既有局部刷新（保滚动位置） */
    if (PATH_SKIP.test(u.pathname) || FILE_SKIP.test(u.pathname)) return false;
    if (u.pathname + u.search === location.pathname + location.search) return false;   /* 同页（含仅 hash 差异） */
    if (!sameLayout(u.href)) return false;   /* 跨布局：前台 ↔ 后台，整页跳转 */
    return true;
  }

  function relUrl(u) {
    try { var x = new URL(u, location.href); return x.pathname + x.search + x.hash; } catch (e) { return u; }
  }

  function rememberScroll() {
    try { history.replaceState({ dfNav: 1, y: window.scrollY || window.pageYOffset || 0 }, ''); } catch (e) {}
  }

  function closeOverlays() {
    var mnav = document.getElementById('mnav');
    if (mnav && mnav.classList.contains('open')) {
      mnav.classList.remove('open');
      document.body.style.overflow = '';
    }
    var pop = document.getElementById('langDropdown');
    if (pop) pop.classList.remove('show');
  }

  /* ---------------- 导航 ---------------- */
  var busy = false;

  /* 供既有「结果区局部刷新」在拿不到结果容器时转交过来 */
  window.dfNavigate = function (u) { navigate(u, { push: true }); };
  /* 程序化站内跳转统一走 PJAX，拿不到时兜底整页 */
  window.dfGo = function (u) { if (window.dfNavigate) window.dfNavigate(u); else location.href = u; };

  function navigate(url, opts) {
    opts = opts || {};
    if (busy) return;
    busy = true;
    progStart();
    fetch(url, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) {
      var ct = r.headers.get('content-type') || '';
      if (!r.ok || ct.indexOf('text/html') === -1) throw new Error('bad response');
      return r.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      /* 兜底：目标文档的布局与当前不同（将来新增布局也不会错位渲染），改走整页跳转 */
      var docLayout = (doc.body && doc.body.getAttribute('data-df-layout')) || 'site';
      if (!sameLayout(url) || docLayout !== currentLayout()) throw new Error('layout switch');
      var fresh = doc.querySelector(CONTENT_SEL);
      var cur = document.querySelector(CONTENT_SEL);
      if (!fresh || !cur) throw new Error('no content region');
      apply(doc, fresh, cur, url, opts, function () {
        busy = false;
        progDone();
      });
    }).catch(function () {
      busy = false;
      progDone();
      hardLoad(url, opts);    /* 兜底：原生跳转 */
    });
  }

  /* 兜底整页跳转。history 前进/后退进来的条目（popstate 传 push:false）不能再压一条历史，
     否则后退键会失效，此时直接 reload 当前地址。 */
  function hardLoad(url, opts) {
    if (opts && opts.push === false) location.reload();
    else location.href = url;
  }

  function apply(doc, fresh, cur, url, opts, done) {
    /* 1) 结束上一页 */
    runLeave();
    untrack();
    var curJs = markerRange(document.body, JS_MARK);
    for (var k = 0; k < curJs.nodes.length; k++) {
      if (curJs.nodes[k].parentNode) curJs.nodes[k].parentNode.removeChild(curJs.nodes[k]);
    }

    /* 2) 先摘掉新内容里的内联 <script>（innerHTML 插入的 script 不会执行） */
    var contentScripts = [];
    var sc = fresh.querySelectorAll('script');
    for (var i = 0; i < sc.length; i++) {
      contentScripts.push(sc[i]);
      sc[i].parentNode.removeChild(sc[i]);
    }

    /* 3) 替换主内容区 */
    cur.innerHTML = fresh.innerHTML;

    /* 4) 页面级样式与 SEO 信息 */
    swapStyles(doc);
    if (doc.title) document.title = doc.title;
    syncMeta(doc);
    syncFlash(doc, cur);

    /* 5) body class（登录态等由服务端决定，保持一致） */
    if (doc.body && doc.body.className !== document.body.className) {
      document.body.className = doc.body.className;
    }

    /* 6) 先内容脚本，后页面级脚本，保持原始先后语义 */
    var nextJs = collectScripts(markerRange(doc.body, JS_MARK).nodes);
    var files = contentScripts.concat(nextJs);
    var endNode = curJs.end || null;

    var stopTrack = startTrack();
    runScripts(files, endNode, function () {
      stopTrack();
      finishNav(url, opts);
      reinit();
      if (typeof done === 'function') done();
    });
  }

  function syncMeta(doc) {
    var nd = doc.querySelector('meta[name="description"]');
    var cd = document.querySelector('meta[name="description"]');
    if (nd && cd) cd.setAttribute('content', nd.getAttribute('content') || '');
    else if (nd && !cd) document.head.appendChild(document.importNode(nd, true));

    var olds = document.querySelectorAll('head script[type="application/ld+json"]');
    for (var i = 0; i < olds.length; i++) if (olds[i].parentNode) olds[i].parentNode.removeChild(olds[i]);
    var news = doc.querySelectorAll('head script[type="application/ld+json"]');
    for (var j = 0; j < news.length; j++) document.head.appendChild(document.importNode(news[j], true));
  }

  function syncFlash(doc, cur) {
    var olds = document.querySelectorAll(FLASH_SEL);
    for (var i = 0; i < olds.length; i++) if (olds[i].parentNode) olds[i].parentNode.removeChild(olds[i]);
    var nd = doc.querySelector(FLASH_SEL);
    if (nd && cur.parentNode) cur.parentNode.insertBefore(document.importNode(nd, true), cur);
  }

  function finishNav(url, opts) {
    if (opts.push !== false) {
      try { history.pushState({ dfNav: 1, y: 0 }, '', relUrl(url)); } catch (e) {}
    }
    var hash = '';
    try { hash = new URL(url, location.href).hash; } catch (e) {}
    if (hash && hash.length > 1) {
      var t = document.getElementById(hash.slice(1));
      if (t) { t.scrollIntoView(); return; }
    }
    window.scrollTo(0, (opts.restoreY != null) ? opts.restoreY : 0);
  }

  /* ---------------- 事件接管 ---------------- */
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = (e.target && e.target.closest) ? e.target.closest('a[href]') : null;
    if (!resolvable(a)) return;
    e.preventDefault();
    closeOverlays();
    rememberScroll();
    navigate(a.href, { push: true });
  }, false);

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.nodeType !== 1 || !form.getAttribute) return;
    if (form.hasAttribute('data-ajax-form')) return;          /* 结果区局部刷新 */
    var method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method !== 'get') return;                             /* POST 保持原生提交 */
    var action = form.getAttribute('action') || location.href;
    var u;
    try { u = new URL(action, location.href); } catch (err) { return; }
    if (u.origin !== location.origin) return;
    if (PATH_SKIP.test(u.pathname) || FILE_SKIP.test(u.pathname)) return;
    if (!sameLayout(u.href)) return;                          /* 跨布局：整页提交 */
    e.preventDefault();
    var qs;
    try { qs = new URLSearchParams(new FormData(form)).toString(); } catch (err) { return; }
    u.search = qs;
    u.hash = '';
    closeOverlays();
    rememberScroll();
    navigate(u.href, { push: true });
  }, false);

  window.addEventListener('popstate', function () {
    if (currentLayout() !== 'site') return;                   /* 后台布局：交给浏览器（bfcache 还原），不做静默替换 */
    var st = history.state;
    if (st && st.dfAjax) return;                              /* 结果区局部刷新条目，交给上方逻辑 */
    var y = (st && st.dfNav) ? (st.y || 0) : 0;
    navigate(location.href, { push: false, restoreY: y });
  });
})();
/* ===== 用户名渐变铭牌：全站文本节点级扫描，词边界匹配（防止 Kimonomc2/55 误染；PJAX 兼容） ===== */
(function () {
  var STYLE_ID = 'dfNameplateStyle';
  var SKIP_TAGS = { CODE: 1, PRE: 1, TEXTAREA: 1, INPUT: 1, SELECT: 1, SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, OPTION: 1 };
  function esc(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
  function injectStyle() {
    if (document.getElementById(STYLE_ID)) return;
    var st = document.createElement('style');
    st.id = STYLE_ID;
    st.textContent =
      '.df-grad-gold{background:linear-gradient(90deg,#FFD700,#B8860B,#FFD700) 0% center/200% auto;-webkit-background-clip:text;background-clip:text;color:transparent;-webkit-text-fill-color:transparent;animation:dfGradFlow 3s linear infinite;font-weight:inherit}' +
      'a.df-grad-gold,a:hover .df-grad-gold{color:transparent;-webkit-text-fill-color:transparent}' +
      '@keyframes dfGradFlow{from{background-position:0% center}to{background-position:200% center}}' +
      '@media (prefers-reduced-motion: reduce){.df-grad-gold{animation:none}}';
    document.head.appendChild(st);
  }
  function buildMatchers() {
    var list = window.DF_NAMEPLATES || [];
    var ms = [];
    for (var i = 0; i < list.length; i++) {
      var name = (list[i].username || '').trim();
      if (name.length < 2) continue;
      ms.push({ name: name, cls: 'df-grad-' + (list[i].style || 'gold'), re: new RegExp('\\b' + esc(name) + '\\b', 'gi') });
    }
    return ms;
  }
  function wrapNode(node, m) {
    var v = node.nodeValue;
    m.re.lastIndex = 0;
    if (!m.re.test(v)) return false;
    m.re.lastIndex = 0;
    var frag = document.createDocumentFragment();
    var last = 0, match, made = false;
    while ((match = m.re.exec(v)) !== null) {
      if (match.index > last) frag.appendChild(document.createTextNode(v.substring(last, match.index)));
      var sp = document.createElement('span');
      sp.className = m.cls;
      sp.textContent = match[0];
      frag.appendChild(sp);
      made = true;
      last = match.index + match[0].length;
      if (match[0].length === 0) m.re.lastIndex++;
    }
    if (last < v.length) frag.appendChild(document.createTextNode(v.substring(last)));
    if (made) node.parentNode.replaceChild(frag, node);
    return made;
  }
  function scan(root, matchers) {
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (!n.nodeValue || n.nodeValue.length < 2) return NodeFilter.FILTER_REJECT;
        var el = n.parentElement;
        if (!el) return NodeFilter.FILTER_REJECT;
        if (el.closest && el.closest('[class*="df-grad-"]')) return NodeFilter.FILTER_REJECT;
        if (SKIP_TAGS[el.tagName]) return NodeFilter.FILTER_REJECT;
        for (var i = 0; i < matchers.length; i++) {
          matchers[i].re.lastIndex = 0;
          if (matchers[i].re.test(n.nodeValue)) return NodeFilter.FILTER_ACCEPT;
        }
        return NodeFilter.FILTER_REJECT;
      }
    });
    var nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    for (var i = 0; i < nodes.length; i++) {
      for (var j = 0; j < matchers.length; j++) {
        if (wrapNode(nodes[i], matchers[j])) break;
      }
    }
  }
  function run() {
    var list = window.DF_NAMEPLATES || [];
    if (!list.length || !document.body) return;
    injectStyle();
    scan(document.body, buildMatchers());
  }
  var pending = false;
  function boot() {
    run();
    if (document.body && 'MutationObserver' in window) {
      new MutationObserver(function () {
        if (pending) return;
        pending = true;
        requestAnimationFrame(function () { pending = false; run(); });
      }).observe(document.body, { childList: true, subtree: true, characterData: true });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
