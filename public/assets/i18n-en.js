/* DupeForums client-side EN translation layer.
 * Active only when window.DF_EN is injected (lang=en).
 * Translates DOM text nodes + common attributes, wraps alert/confirm/prompt.
 * Dictionary: lang/en_ui.php exact map (Chinese source -> English).
 */
(function () {
  'use strict';
  var D = window.DF_EN;
  if (!D || typeof D !== 'object') return;
  var P = (window.DF_EN_P || []).map(function (p) {
    try { return [new RegExp(p[0], 'g'), p[1]]; } catch (e) { return null; }
  }).filter(Boolean);

  var SKIP = { SCRIPT: 1, STYLE: 1, PRE: 1, CODE: 1, TEXTAREA: 1, NOSCRIPT: 1, SVG: 1, svg: 1 };
  var ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];
  var HAS_ZH = /[\u4e00-\u9fff]/;

  function tr(s) {
    if (!s || !HAS_ZH.test(s)) return s;
    var m = s.match(/^(\s*)([\s\S]*?)(\s*)$/);
    var lead = m[1], core = m[2], tail = m[3];
    if (!core) return s;
    var hit = D[core];
    if (hit === undefined) {
      var plain = core.replace(/\u00a0/g, ' ');
      hit = D[plain];
    }
    if (hit === undefined || hit === core) {
      for (var i = 0; i < P.length; i++) {
        var nv = core.replace(P[i][0], P[i][1]);
        if (nv !== core) return lead + nv + tail;
      }
      return s;
    }
    return lead + hit + tail;
  }
  window.dfT = tr;

  function skipNode(n) {
    for (var p = n.parentNode; p && p !== document.body; p = p.parentNode) {
      if (p.nodeType === 1 && (SKIP[p.nodeName] || p.isContentEditable)) return true;
    }
    return false;
  }

  function walkText(root) {
    if (!root) return;
    if (root.nodeType === 3) {
      if (!skipNode(root)) {
        var v = tr(root.nodeValue);
        if (v !== root.nodeValue) root.nodeValue = v;
      }
      return;
    }
    if (root.nodeType !== 1 && root.nodeType !== 9) return;
    if (root.nodeType === 1 && SKIP[root.nodeName]) return;
    var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
    var n;
    while ((n = w.nextNode())) {
      if (skipNode(n)) continue;
      var v2 = tr(n.nodeValue);
      if (v2 !== n.nodeValue) n.nodeValue = v2;
    }
  }

  function walkAttrs(el) {
    if (!el || el.nodeType !== 1) return;
    if (el.querySelectorAll) {
      for (var a = 0; a < ATTRS.length; a++) {
        var name = ATTRS[a];
        if (el.hasAttribute(name)) {
          var val = el.getAttribute(name);
          var nv = tr(val);
          if (nv !== val) el.setAttribute(name, nv);
        }
        var list = el.querySelectorAll('[' + name + ']');
        for (var i = 0; i < list.length; i++) {
          var old = list[i].getAttribute(name);
          var nn = tr(old);
          if (nn !== old) list[i].setAttribute(name, nn);
        }
      }
    }
  }

  function scan(root) {
    walkText(root);
    walkAttrs(root.nodeType === 1 ? root : document.body);
  }

  // alert / confirm / prompt wrappers
  var _alert = window.alert, _confirm = window.confirm, _prompt = window.prompt;
  window.alert = function (s) { return _alert.call(window, tr(String(s))); };
  window.confirm = function (s) { return _confirm.call(window, tr(String(s))); };
  window.prompt = function (s, d) { return _prompt.call(window, tr(String(s)), d); };

  var pending = false;
  var queue = [];
  function flush() {
    pending = false;
    var items = queue; queue = [];
    for (var i = 0; i < items.length; i++) scan(items[i]);
  }
  function schedule(root) {
    queue.push(root);
    if (!pending) { pending = true; setTimeout(flush, 30); }
  }

  function start() {
    scan(document.body);
    var mo = new MutationObserver(function (muts) {
      for (var i = 0; i < muts.length; i++) {
        var mu = muts[i];
        if (mu.type === 'childList') {
          for (var j = 0; j < mu.addedNodes.length; j++) schedule(mu.addedNodes[j]);
        } else if (mu.type === 'characterData') {
          schedule(mu.target);
        } else if (mu.type === 'attributes') {
          var el = mu.target;
          if (el.nodeType === 1) {
            var name = mu.attributeName;
            var val = el.getAttribute(name);
            var nv = tr(val);
            if (nv !== val) el.setAttribute(name, nv);
          }
        }
      }
    });
    mo.observe(document.body, {
      childList: true, subtree: true, characterData: true,
      attributes: true, attributeFilter: ATTRS
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();