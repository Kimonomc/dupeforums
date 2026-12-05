/* DupeForums —— 全站公共脚本：导航滚动态 / 滚动揭示 / 数字滚动 / 命令面板
   为配合「静默导航」（app.js 的 PJAX），把「每次换页都要重跑」的部分
   抽成可重入函数并挂到 window.dfPageInit，替换主内容区后由 app.js 调用。 */
(function(){
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------------- 导航滚动态 ---------------- */
  var nav = document.getElementById('nav');
  function initNav(){
    if (!nav) return;
    nav.classList.toggle('is-stuck', window.scrollY > 8);
  }
  if (nav) window.addEventListener('scroll', initNav, {passive:true});

  /* ---------------- 滚动揭示 ---------------- */
  var revealRo = null;
  var revealSeen = (typeof WeakSet === 'function') ? new WeakSet() : null;
  function initReveal(){
    var els = document.querySelectorAll('.reveal');
    if (reduce || !('IntersectionObserver' in window)) {
      els.forEach(function(el){ el.classList.add('in'); });
      return;
    }
    if (!revealRo) {
      revealRo = new IntersectionObserver(function(entries){
        entries.forEach(function(e){
          if (!e.isIntersecting) return;
          var el = e.target;
          var sibs = Array.prototype.slice.call(el.parentElement.children)
            .filter(function(n){ return n.classList.contains('reveal'); });
          var idx = Math.min(Math.max(sibs.indexOf(el), 0), 6);
          el.style.transitionDelay = (idx * 70) + 'ms';
          el.classList.add('in');
          revealRo.unobserve(el);
        });
      }, {threshold:.12, rootMargin:'0px 0px -50px 0px'});
    }
    els.forEach(function(el){
      if (el.classList.contains('in')) return;
      if (revealSeen) { if (revealSeen.has(el)) return; revealSeen.add(el); }
      revealRo.observe(el);
    });
  }

  /* ---------------- 数字滚动 ---------------- */
  function fmt(n, dec){
    return n.toLocaleString('en-US', {minimumFractionDigits:dec, maximumFractionDigits:dec});
  }
  function runCount(el){
    var target = parseFloat(el.dataset.count) || 0;
    var dec = parseInt(el.dataset.decimals || '0', 10);
    var suffix = el.dataset.suffix || '';
    el.textContent = fmt(target, dec) + suffix; return; // M3：统计数字直接呈现，不做装饰性滚动
    var tick = function(t){
      var p = Math.min(1, (t - t0) / dur);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(target * eased, dec) + suffix;
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }
  function showFinal(el){
    el.textContent = fmt(parseFloat(el.dataset.count) || 0, parseInt(el.dataset.decimals || '0', 10)) + (el.dataset.suffix || '');
  }
  var countRo = null;
  var countSeen = (typeof WeakSet === 'function') ? new WeakSet() : null;
  function initCounters(){
    var counters = document.querySelectorAll('[data-count]');
    if (reduce || !('IntersectionObserver' in window)) {
      counters.forEach(showFinal);
      return;
    }
    if (!countRo) {
      countRo = new IntersectionObserver(function(entries){
        entries.forEach(function(e){
          if (!e.isIntersecting) return;
          countRo.unobserve(e.target);
          runCount(e.target);
        });
      }, {threshold:.5});
    }
    counters.forEach(function(el){
      if (el.dataset.dfCounted === '1') return;
      if (countSeen) { if (countSeen.has(el)) return; countSeen.add(el); }
      el.dataset.dfCounted = '1';
      countRo.observe(el);
    });
  }

  /* ---------------- 进度条：元素带 data-load="百分比" 时进入视口后填充 ---------------- */
  function showLoad(el){ el.style.width = (parseFloat(el.dataset.load) || 0) + '%'; }
  var loadRo = null;
  var loadSeen = (typeof WeakSet === 'function') ? new WeakSet() : null;
  function initLoaders(){
    var loaders = document.querySelectorAll('[data-load]');
    if (reduce || !('IntersectionObserver' in window)) {
      loaders.forEach(showLoad);
      return;
    }
    if (!loadRo) {
      loadRo = new IntersectionObserver(function(entries){
        entries.forEach(function(e){
          if (!e.isIntersecting) return;
          loadRo.unobserve(e.target);
          var el = e.target;
          setTimeout(function(){ showLoad(el); }, 120);
        });
      }, {threshold:.4});
    }
    loaders.forEach(function(el){
      if (loadSeen) { if (loadSeen.has(el)) return; loadSeen.add(el); }
      loadRo.observe(el);
    });
  }

  /* ---------------- 命令面板（页面未放置 #cmdk 时跳过） ---------------- */
  function initCmdk(){
    var cmdk = document.getElementById('cmdk');
    var input = document.getElementById('cmdkInput');
    if (!cmdk || !input || cmdk.dataset.dfBound === '1') return;
    cmdk.dataset.dfBound = '1';
    var lastFocus = null;

    function openCmdk(){
      lastFocus = document.activeElement;
      cmdk.classList.add('is-open');
      document.body.style.overflow = 'hidden';
      setTimeout(function(){ input.focus(); }, 30);
    }
    function closeCmdk(){
      cmdk.classList.remove('is-open');
      document.body.style.overflow = '';
      input.value = '';
      filter('');
      if (lastFocus) lastFocus.focus();
    }
    function filter(q){
      q = q.trim().toLowerCase();
      cmdk.querySelectorAll('.cmdk__l a').forEach(function(a){
        a.style.display = (!q || a.textContent.toLowerCase().indexOf(q) > -1) ? '' : 'none';
      });
    }
    var openBtn = document.getElementById('cmdkOpen');
    if (openBtn) openBtn.addEventListener('click', openCmdk);
    cmdk.addEventListener('click', function(e){ if (e.target.hasAttribute('data-close')) closeCmdk(); });
    cmdk.querySelectorAll('.cmdk__l a').forEach(function(a){ a.addEventListener('click', closeCmdk); });
    input.addEventListener('input', function(){ filter(input.value); });

    document.addEventListener('keydown', function(e){
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        cmdk.classList.contains('is-open') ? closeCmdk() : openCmdk();
      }
      if (e.key === 'Escape' && cmdk.classList.contains('is-open')) closeCmdk();
    });
  }

  /* ---------------- 账户中心导航：移动端网格 + 折叠 ---------------- */
  function initAcctNav(){
    var nav = document.querySelector('.acctnav');
    if (!nav) return;
    if (window.innerWidth > 1000) return;

    var anchors = Array.prototype.filter.call(nav.children, function(el){
      return el.tagName === 'A';
    });
    if (!anchors.length) return;

    // 已处理过则只保证按钮状态一致
    if (nav.dataset.acctReady === '1') return;

    function rank(a){
      var path = '';
      try { path = new URL(a.getAttribute('href'), window.location.href).pathname; } catch(e) { path = a.getAttribute('href') || ''; }
      if (path.indexOf('/profile/') === 0) return 0;          // 个人主页
      if (path === '/notifications') return 1;                // 通知
      if (path === '/wallet') return 2;                       // 钱包
      if (path === '/orders' || path.indexOf('/orders/') === 0) return 3; // 我买到的
      if (/\/sales$/.test(path)) return 4;                    // 我卖出的
      if (path === '/my/resources') return 5;                  // 我发布的
      return 100;                                             // 其它
    }

    var list = anchors.map(function(a, i){ return {a:a, r:rank(a), i:i}; });
    list.sort(function(x, y){
      if (x.r !== y.r) return x.r - y.r;
      return x.i - y.i;
    });

    list.forEach(function(item){
      nav.appendChild(item.a);
      if (item.r >= 100) {
        item.a.setAttribute('data-acct-extra', '1');
      } else {
        item.a.removeAttribute('data-acct-extra');
      }
    });

    if (!list.some(function(x){ return x.r >= 100; })) {
      nav.dataset.acctReady = '1';
      return;
    }

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'acctnav__more';
    btn.innerHTML = '<span>更多功能</span><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 10 5 5 5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    nav.appendChild(btn);

    btn.addEventListener('click', function(){
      var open = nav.classList.toggle('is-more-open');
      btn.querySelector('span').textContent = open ? '收起' : '更多功能';
    });

    nav.dataset.acctReady = '1';
  }

  /* 换页后重跑：静默导航替换主内容区后由 app.js 调用 */
  window.dfPageInit = function(){
    initNav();
    initReveal();
    initCounters();
    initLoaders();
    initCmdk();
    initAcctNav();
  };

  window.dfPageInit();
})();