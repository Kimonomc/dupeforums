/* 资源文件后台上传 + 进度条 + 安全扫描状态（不阻塞表单填写） */
(function () {
  var lang = (document.documentElement.lang || 'zh').toLowerCase().indexOf('zh') === 0 ? 'zh' : 'en';
  var L = {
    zh: { up: '上传中', scan: '上传完成，安全扫描中…', ok: '已上传并通过安全扫描', err: '上传失败', wait: '文件仍在上传，请稍候…', big: '文件超过 200MB 上限', net: '网络错误，请重试' },
    en: { up: 'Uploading', scan: 'Uploaded, security scanning…', ok: 'Uploaded & security scan passed', err: 'Upload failed', wait: 'File still uploading, please wait…', big: 'File exceeds the 200MB limit', net: 'Network error, please retry' }
  }[lang];

  function init(input) {
    var form = input.closest('form');
    if (!form) return;
    var wrap = document.createElement('div');
    wrap.style.cssText = 'margin-top:8px;display:none';
    wrap.innerHTML = '<div style="height:8px;border-radius:6px;background:rgba(127,127,127,.22);overflow:hidden"><div class="upbar" style="height:100%;width:0;background:#3b82f6;transition:width .15s"></div></div><p class="upmsg mutedx" style="margin:6px 0 0;font-size:.8rem"></p>';
    input.parentNode.insertBefore(wrap, input.nextSibling);
    var bar = wrap.querySelector('.upbar'), msg = wrap.querySelector('.upmsg');
    var state = 'idle', pending = false, xhr = null;

    function show(pct, text, color) {
      wrap.style.display = '';
      bar.style.width = pct + '%';
      bar.style.background = color;
      msg.textContent = text;
    }
    function csrf() { var t = form.querySelector('[name=_csrf]'); return t ? t.value : ''; }
    function doSubmit() { if (form.requestSubmit) form.requestSubmit(); else form.submit(); }

    input.addEventListener('change', function () {
      if (xhr) { try { xhr.abort(); } catch (e) {} xhr = null; }
      var f = input.files && input.files[0];
      if (!f) {
        state = 'idle'; wrap.style.display = 'none';
        var fd0 = new FormData(); fd0.append('clear', '1'); fd0.append('_csrf', csrf());
        fetch('/resources/upload-stage', { method: 'POST', body: fd0, credentials: 'same-origin' });
        return;
      }
      if (f.size > 200 * 1024 * 1024) { state = 'error'; show(100, L.big + ': ' + f.name, '#ef4444'); return; }
      state = 'uploading'; show(0, L.up + ' 0%', '#3b82f6');
      var fd = new FormData(); fd.append('file', f); fd.append('_csrf', csrf());
      var x = new XMLHttpRequest();
      xhr = x;
      x.open('POST', '/resources/upload-stage');
      x.withCredentials = true;
      x.upload.onprogress = function (e) {
        if (!e.lengthComputable || state !== 'uploading') return;
        var p = Math.round(e.loaded / e.total * 100);
        show(p, L.up + ' ' + p + '%', '#3b82f6');
        if (p >= 100) { state = 'scanning'; show(100, L.scan, '#f59e0b'); }
      };
      x.onload = function () {
        xhr = null;
        var j = null; try { j = JSON.parse(x.responseText); } catch (e) {}
        if (j && j.ok) { state = 'ok'; show(100, L.ok + ' · ' + j.name + ' (' + (j.size / 1048576).toFixed(1) + 'MB)', '#22c55e'); }
        else { state = 'error'; show(100, L.err + ': ' + ((j && j.error) || L.net), '#ef4444'); }
        if (pending) { pending = false; doSubmit(); }
      };
      x.onerror = function () { xhr = null; state = 'error'; show(100, L.err + ': ' + L.net, '#ef4444'); pending = false; };
      x.send(fd);
    });

    form.addEventListener('submit', function (e) {
      if (state === 'uploading' || state === 'scanning') { e.preventDefault(); pending = true; msg.textContent = L.wait; }
      else if (state === 'error') { e.preventDefault(); msg.textContent = L.err; }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var a = document.getElementById('file');
    if (a) init(a);
    var list = document.querySelectorAll('form[action*="/new-version"] input[name=file]');
    Array.prototype.forEach.call(list, init);
  });
})();