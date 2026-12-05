/* DupeForums —— heiziyuan 主题公共脚本：导航滚动态 / 移动菜单 / 滚动揭示 / 数字滚动 */
(function(){
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 导航滚动态 */
  var nav = document.getElementById('nav');
  if (nav) {
    var onScroll = function(){ nav.classList.toggle('is-stuck', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, {passive:true});
  }

  /* 移动端菜单 */
  var mnav = document.getElementById('mnav');
  var burger = document.getElementById('mnavBurger');
  var mnavClose = document.getElementById('mnavClose');
  if (mnav && burger) {
    var openMnav = function(){
      mnav.classList.add('open');
      document.body.style.overflow = 'hidden';
    };
    var closeMnav = function(){
      mnav.classList.remove('open');
      document.body.style.overflow = '';
    };
    burger.addEventListener('click', openMnav);
    if (mnavClose) mnavClose.addEventListener('click', closeMnav);
    mnav.addEventListener('click', function(e){ if (e.target === mnav) closeMnav(); });
    mnav.querySelectorAll('a').forEach(function(a){ a.addEventListener('click', closeMnav); });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeMnav(); });
  }

  /* 滚动揭示 */
  var revealEls = document.querySelectorAll('.reveal');
  if (reduce || !('IntersectionObserver' in window)) {
    revealEls.forEach(function(el){ el.classList.add('in'); });
  } else {
    var ro = new IntersectionObserver(function(entries){
      entries.forEach(function(e){
        if (!e.isIntersecting) return;
        var el = e.target;
        var sibs = Array.prototype.slice.call(el.parentElement.children)
          .filter(function(n){ return n.classList.contains('reveal'); });
        var idx = Math.min(Math.max(sibs.indexOf(el), 0), 6);
        el.style.transitionDelay = (idx * 70) + 'ms';
        el.classList.add('in');
        ro.unobserve(el);
      });
    }, {threshold:.12, rootMargin:'0px 0px -50px 0px'});
    revealEls.forEach(function(el){ ro.observe(el); });
  }

  /* 数字滚动 */
  function fmt(n, dec){
    return n.toLocaleString('en-US', {minimumFractionDigits:dec, maximumFractionDigits:dec});
  }
  function runCount(el){
    var target = parseFloat(el.dataset.count) || 0;
    var dec = parseInt(el.dataset.decimals || '0', 10);
    var suffix = el.dataset.suffix || '';
    var dur = 1300, t0 = performance.now();
    var tick = function(t){
      var p = Math.min(1, (t - t0) / dur);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(target * eased, dec) + suffix;
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }
  var counters = document.querySelectorAll('[data-count]');
  var showFinal = function(el){
    el.textContent = fmt(parseFloat(el.dataset.count) || 0, parseInt(el.dataset.decimals || '0', 10)) + (el.dataset.suffix || '');
  };
  if (reduce || !('IntersectionObserver' in window)) {
    counters.forEach(showFinal);
  } else {
    var co = new IntersectionObserver(function(entries){
      entries.forEach(function(e){
        if (!e.isIntersecting) return;
        co.unobserve(e.target);
        runCount(e.target);
      });
    }, {threshold:.5});
    counters.forEach(function(el){ co.observe(el); });
  }

  /* 进度条：元素带 data-load="百分比" 时进入视口后填充 */
  var loaders = document.querySelectorAll('[data-load]');
  var showLoad = function(el){ el.style.width = (parseFloat(el.dataset.load) || 0) + '%'; };
  if (reduce || !('IntersectionObserver' in window)) {
    loaders.forEach(showLoad);
  } else {
    var lo = new IntersectionObserver(function(entries){
      entries.forEach(function(e){
        if (!e.isIntersecting) return;
        lo.unobserve(e.target);
        setTimeout(function(){ showLoad(e.target); }, 120);
      });
    }, {threshold:.4});
    loaders.forEach(function(el){ lo.observe(el); });
  }
})();
