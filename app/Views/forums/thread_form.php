<?php /** 发新主题表单 —— heiziyuan new-thread.html 结构 + PHP 数据绑定（富文本编辑器 + Markdown 导入 + 附件） */
use function App\Core\{__, e, url, csrf_field};
$board = $board ?? null;
$captchaRequired = $captchaRequired ?? false;
$err = $err ?? '';
?>
<?php if (!$board): ?><section class="page"><div class="wrap"><div class="empty"><h3><?= \App\Core\__('forum.board_not_found') ?></h3></div></div></section><?php return; endif; ?>

<?php
// 版块图标
$fmIcon = 'fm-discuss.png';
$iconKey = mb_strtolower((string)$board['slug'] . ' ' . (string)$board['name'], 'UTF-8');
foreach (['plugin' => 'fm-plugin.png', \App\Core\__('ui2c.0140') => 'fm-plugin.png', 'build' => 'fm-build.png', \App\Core\__('ui2c.0118') => 'fm-build.png',
          'help' => 'fm-help.png', \App\Core\__('ui2c.0169') => 'fm-help.png', 'notice' => 'fm-notice.png', \App\Core\__('ui2c.0056') => 'fm-notice.png',
          'rule' => 'fm-rules.png', \App\Core\__('ui2c.0214') => 'fm-rules.png', 'staff' => 'fm-staff.png', \App\Core\__('ui2c.0183') => 'fm-staff.png'] as $needle => $file) {
    if (mb_strpos($iconKey, $needle) !== false) { $fmIcon = $file; break; }
}



ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/tinymce@5.4.2/tinymce.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
<script>
// ===== Markdown 转 HTML（与资源表单共享逻辑） =====
// 代码块（```lang）转成 <pre class="language-x"><code class="language-x">，与前台 Prism.js 兼容
function convertMarkdownToHtml(mdText, keepMdInCode) {
    if (typeof marked === 'undefined') {
        alert(<?= json_encode(__('editor.md_not_loaded')) ?>);
        return null;
    }
    marked.setOptions({ gfm: true, breaks: false, headerIds: false, mangle: false });
    var langMap = {
        'js':'javascript','ts':'typescript','py':'python','rb':'ruby',
        'sh':'bash','shell':'bash','yml':'yaml','toml':'ini',
        'html':'markup','xml':'markup','svg':'markup',
        'cs':'csharp','cpp':'cpp','cc':'cpp','cxx':'cpp',
        'kt':'kotlin','rs':'rust','go':'go','pl':'perl','lua':'lua',
        'sql':'sql','json':'json','css':'css','php':'php','java':'java',
        'c':'c','swift':'swift','dart':'dart','scala':'scala','r':'r',
        'powershell':'powershell','ps1':'powershell','dockerfile':'docker',
        'makefile':'makefile','gradle':'gradle','groovy':'groovy',
        'properties':'properties','ini':'ini','conf':'ini'
    };
    var html = marked.parse(mdText);
    html = html.replace(/<pre><code class="([^"]+)">/g, function(_, cls) {
        var lang = (cls.match(/language-([\w-]+)/) || [,''])[1];
        var prismLang = langMap[lang] || lang || 'none';
        return '<pre class="language-' + prismLang + '"><code class="language-' + prismLang + '">';
    });
    if (keepMdInCode) {
        html = html.replace(/<pre class="language-([^"]+)"><code class="language-\1">([\s\S]*?)<\/code><\/pre>/g, function(_, lang, code) {
            return '<!--MD-CODE:' + lang + '-->\n<pre class="language-' + lang + '"><code class="language-' + lang + '">' + code + '</code></pre>';
        });
    }
    return html;
}
if (typeof tinymce !== 'undefined') {
  tinymce.init({
    selector: 'textarea#thread-body',
    menubar: 'edit insert view format table tools help',
    plugins: 'lists link image table code wordcount fullscreen preview paste searchreplace codesample',
    toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | bullist numlist outdent indent | alignleft aligncenter alignright alignjustify | link image table | codesample importmarkdown | hidecontent | removeformat code fullscreen | pastetext',
    paste_data_images: false,
    paste_retain_style_properties: 'all',
    paste_word_valid_elements: '@[style],b,strong,i,em,h1,h2,h3,h4,h5,h6,p,table,thead,tbody,tr,td,th,ul,ol,li,a,img,figure,figcaption,blockquote,code,pre,br,hr,span,div,sub,sup,small,mark,del,ins,s,strike',
    paste_webkit_styles: 'all',
    paste_merge_formats: true,
    paste_enable_default_filters: false,
    paste_remove_styles_if_webkit: false,
    paste_postprocess: function(plugin, args) {
        var html = args.node.innerHTML;
        html = html.replace(/<(\/?)font[^>]*>/gi, '<$1span>');
        html = html.replace(/<(\/?)o:p[^>]*>/gi, '');
        html = html.replace(/<(\/?)st1:[^>]*>/gi, '');
        html = html.replace(/class="?Mso[^"]*"?/gi, '');
        html = html.replace(/\s*mso-[a-z-]+\s*:\s*[^;]+;?/gi, '');
        args.node.innerHTML = html;
    },
    image_advtab: true,
    image_uploadtab: false,
    image_title: true,
    content_style: 'body { font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; font-size: 14px; line-height: 1.75; color: #2c3e50; } img { max-width: 100%; height: auto; } pre code { font-family: Consolas, "Courier New", monospace; } h1,h2,h3,h4,h5,h6 { font-weight: 700; line-height: 1.3; } blockquote { border-left: 4px solid #1565c0; margin: 14px 0; padding: 10px 16px; background: #f5f9ff; color: #37474f; border-radius: 0 6px 6px 0; } table { border-collapse: collapse; width: 100%; } table td, table th { border: 1px solid #ddd; padding: 8px 12px; } table thead th { background: #1565c0; color: #fff; }',
    height: 450,
    branding: false,
    promotion: false,
    language: 'zh_CN',
    codesample_languages: [
        {text: 'Plain Text', value: 'none'},
        {text: 'Bash', value: 'bash'},
        {text: 'C', value: 'c'},
        {text: 'C#', value: 'csharp'},
        {text: 'C++', value: 'cpp'},
        {text: 'CSS', value: 'css'},
        {text: 'Dockerfile', value: 'docker'},
        {text: 'Go', value: 'go'},
        {text: 'Gradle', value: 'gradle'},
        {text: 'Groovy', value: 'groovy'},
        {text: 'HTML/XML', value: 'markup'},
        {text: 'INI/Properties', value: 'ini'},
        {text: 'Java', value: 'java'},
        {text: 'JavaScript', value: 'javascript'},
        {text: 'JSON', value: 'json'},
        {text: 'Kotlin', value: 'kotlin'},
        {text: 'Lua', value: 'lua'},
        {text: 'Makefile', value: 'makefile'},
        {text: 'Perl', value: 'perl'},
        {text: 'PHP', value: 'php'},
        {text: 'PowerShell', value: 'powershell'},
        {text: 'Python', value: 'python'},
        {text: 'Ruby', value: 'ruby'},
        {text: 'Rust', value: 'rust'},
        {text: 'Scala', value: 'scala'},
        {text: 'SQL', value: 'sql'},
        {text: 'Swift', value: 'swift'},
        {text: 'TypeScript', value: 'typescript'},
        {text: 'YAML', value: 'yaml'}
    ],
    codesample_global_prismjs: false,
    setup: function(editor) {
        editor.ui.registry.addButton('importmarkdown', {
            text: <?= json_encode(__('editor.import_md')) ?>,
            tooltip: <?= json_encode(__('editor.import_md_tooltip')) ?>,
            onAction: function() {
                var area = document.getElementById('md-import-area');
                if (area) {
                    area.style.display = area.style.display === 'none' ? 'block' : 'none';
                    if (area.style.display === 'block') {
                        var ta = document.getElementById('md-input');
                        if (ta) { ta.focus(); }
                    }
                }
            }
        });
        var hideLevels = [
            { value: 0, text: <?= json_encode(__('editor.login_visible')) ?>, icon: '🔓' },
            { value: 1, text: <?= json_encode(__('editor.lv1_visible')) ?>, icon: '🥉' },
            { value: 2, text: <?= json_encode(__('editor.lv2_visible')) ?>, icon: '🥈' },
            { value: 3, text: <?= json_encode(__('editor.lv3_visible')) ?>, icon: '🥇' },
            { value: 4, text: <?= json_encode(__('editor.lv4_visible')) ?>, icon: '💎' },
            { value: 5, text: <?= json_encode(__('editor.lv5_visible')) ?>, icon: '👑' },
            { value: 6, text: <?= json_encode(__('editor.lv6_visible')) ?>, icon: '🔥' },
            { value: 7, text: <?= json_encode(__('editor.lv7_visible')) ?>, icon: '⚡' },
            { value: 8, text: <?= json_encode(__('editor.lv8_visible')) ?>, icon: '🌟' },
            { value: 9, text: <?= json_encode(__('editor.lv9_visible')) ?>, icon: '🏆' },
            { value: 10, text: <?= json_encode(__('editor.lv10_visible')) ?>, icon: '🎖' }
        ];
        var hideItems = hideLevels.map(function(l) {
            return {
                type: 'menuitem',
                text: l.icon + ' ' + l.text,
                onAction: function() {
                    var selected = editor.selection.getContent();
                    if (!selected.trim()) {
                        editor.insertContent('<div class="hide-content" data-level="' + l.value + '" style="border:2px dashed #dcdfe6;border-radius:8px;padding:16px;margin:12px 0;background:#f5f7fa;text-align:center;color:#909399;">🔒 ' + l.text + <?= json_encode(__('editor.hide_content_placeholder')) ?> + '</div><p></p>');
                    } else {
                        editor.execCommand('mceInsertContent', false, '<div class="hide-content" data-level="' + l.value + '" style="border:2px dashed #dcdfe6;border-radius:8px;padding:12px 16px;margin:12px 0;background:#f5f7fa;">' + selected + '</div>');
                    }
                }
            };
        });
        hideItems.push({ type: 'separator' });
        hideItems.push({
            type: 'menuitem',
            text: '❌ ' + <?= json_encode(__('editor.unhide')) ?>,
            onAction: function() {
                var node = editor.selection.getNode();
                var hideDiv = node.closest('.hide-content');
                if (hideDiv) {
                    var inner = hideDiv.innerHTML;
                    hideDiv.outerHTML = inner;
                } else {
                    alert(<?= json_encode(__('editor.cursor_in_hide')) ?>);
                }
            }
        });
        editor.ui.registry.addMenuButton('hidecontent', {
            text: '🔒 ' + <?= json_encode(__('editor.hide_btn')) ?>,
            tooltip: <?= json_encode(__('editor.hide_tooltip')) ?>,
            fetch: function(callback) { callback(hideItems); }
        });
        editor.on('change', function() { editor.save(); });
    }
  });
}
// ===== Markdown 导入区域交互 =====
(function() {
    function getEditor() {
        return (typeof tinymce !== 'undefined') ? tinymce.get('thread-body') : null;
    }
    function insertMarkdown(mode) {
        var ta = document.getElementById('md-input');
        if (!ta) return;
        var md = ta.value;
        if (!md.trim()) { alert(<?= json_encode(__('editor.paste_md_first')) ?>); return; }
        var keepMd = document.getElementById('md-keep-md');
        var keepMdChecked = keepMd ? keepMd.checked : false;
        var html = convertMarkdownToHtml(md, keepMdChecked);
        if (!html) return;
        var editor = getEditor();
        if (!editor) { alert(<?= json_encode(__('editor.editor_loading')) ?>); return; }
        if (mode === 'replace') {
            editor.setContent(html);
        } else {
            editor.insertContent(html);
        }
        var area = document.getElementById('md-import-area');
        if (area) area.style.display = 'none';
        if (ta) ta.value = '';
    }
    function bind() {
        var applyBtn = document.getElementById('md-apply-btn');
        var replaceBtn = document.getElementById('md-replace-btn');
        var cancelBtn = document.getElementById('md-cancel-btn');
        if (applyBtn) applyBtn.addEventListener('click', function(){ insertMarkdown('insert'); });
        if (replaceBtn) replaceBtn.addEventListener('click', function(){ insertMarkdown('replace'); });
        if (cancelBtn) cancelBtn.addEventListener('click', function() {
            var area = document.getElementById('md-import-area');
            if (area) area.style.display = 'none';
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind);
    } else {
        bind();
    }
})();

function handleAttachmentPricing(input) {
  var area = document.getElementById('att-pricing-area');
  area.innerHTML = '';
  if (!input.files || input.files.length === 0) return;
  var numFiles = Math.min(input.files.length, 5);
  for (var i = 0; i < numFiles; i++) {
    var fname = input.files[i].name;
    var row = document.createElement('div');
    row.style.cssText = 'display:flex;align-items:center;gap:8px;padding:8px;margin-top:8px;background:var(--paper-2);border-radius:8px;flex-wrap:wrap;';
    row.innerHTML =
      '<span style="flex:1;min-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.8rem;color:var(--ink-2)" title="' + fname.replace(/"/g,'&quot;') + '">' + escapeHtml(fname) + '</span>' +
      '<label style="display:flex;align-items:center;gap:4px;cursor:pointer;font-size:.78rem"><input type="checkbox" name="att_free[' + i + ']" value="1" checked onchange="toggleAttPrice(this,' + i + ')"> ' + <?= json_encode(__('editor.free')) ?> + '</label>' +
      '<div id="att-price-wrap-' + i + '" style="display:none;align-items:center;gap:4px">' +
        '<select name="att_currency[' + i + ']" style="width:70px"><option value="gold">' + <?= json_encode(__('editor.gold')) ?> + '</option><option value="iron">' + <?= json_encode(__('editor.iron')) ?> + '</option></select>' +
        '<input type="number" name="att_price[' + i + ']" min="0.01" step="0.01" value="1" placeholder="' + <?= json_encode(__('editor.price_placeholder')) ?> + '" style="width:80px">' +
      '</div>';
    area.appendChild(row);
  }
}
function toggleAttPrice(cb, idx) {
  var wrap = document.getElementById('att-price-wrap-' + idx);
  if (cb.checked) {
    wrap.style.display = 'none';
  } else {
    wrap.style.display = 'flex';
  }
}
function escapeHtml(s) {
  var d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}
</script>
<?php App\Core\View::pushScript((string)ob_get_clean()); ?>

<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums') ?>"><?= \App\Core\__('nav.forums') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums') ?>"><?= e($board['forum_name'] ?? '') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums/boards/' . $board['slug']) ?>"><?= e($board['name']) ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= \App\Core\__('forum.new_thread') ?></span>
    </nav>

    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('forum.new_thread') ?></h1>
        <p class="lead"><?= \App\Core\__('ui2.ui_ccb08b63') ?></p>
      </div>
    </div>

    <form class="nform" method="post" action="<?= url('/forums/boards/' . $board['slug'] . '/new-thread') ?>" enctype="multipart/form-data" onsubmit="if(typeof tinymce!='undefined'){tinymce.triggerSave();}var b=document.getElementById('thread-body');if(!b.value.trim()){alert(<?= e(json_encode(__('forum.thread_content_required'))) ?>);return false;}">
      <?= csrf_field() ?>

      <!-- 版块与标题 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_f978b5f1') ?></h3></div>

        <div class="field">
          <label><?= \App\Core\__('forum.board_label') ?></label>
          <div class="input" style="display:flex;align-items:center;gap:9px;color:var(--ink-2)">
            <img src="<?= e(url('/assets/blocks/' . $fmIcon)) ?>" alt="<?= e($board['name']) ?>" style="width:24px;height:24px;object-fit:contain" />
            <a href="<?= url('/forums/boards/' . $board['slug']) ?>" style="color:var(--brand);font-weight:600"><?= e($board['name']) ?></a>
          </div>
        </div>

        <div class="field" style="margin-bottom:0">
          <label for="title"><?= \App\Core\__('forum.title_required') ?></label>
          <input class="input" id="title" name="title" type="text" maxlength="128" required placeholder="<?= e(__('forum.title_placeholder')) ?>" />
        </div>
      </div>

      <!-- 正文 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 11h16M4 16h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('forum.content_required') ?></h3><span class="sp">Markdown</span></div>

        <div class="edt">
          <textarea id="thread-body" name="body" placeholder="<?= e(__('forum.content_placeholder')) ?>"></textarea>
        </div>

        <!-- Markdown 导入区 -->
        <div class="mdbox" id="md-import-area" style="display:none">
          <div class="mdbox__h">
            <b><?= \App\Core\__('editor.md_import') ?></b>
            <div class="acts">
              <button class="btn btn--primary btn--sm" type="button" id="md-apply-btn"><?= \App\Core\__('editor.convert_insert') ?></button>
              <button class="btn btn--outline btn--sm" type="button" id="md-replace-btn"><?= \App\Core\__('editor.replace_all') ?></button>
              <label class="mdchk"><input type="checkbox" id="md-keep-md" checked /> <?= \App\Core\__('editor.keep_md') ?></label>
              <button class="btn btn--ghost btn--sm" type="button" id="md-cancel-btn"><?= \App\Core\__('editor.cancel') ?></button>
            </div>
          </div>
          <textarea id="md-input" placeholder="<?= e(__('editor.md_placeholder')) ?>"></textarea>
          <p class="mutedx"><?= \App\Core\__('editor.md_note') ?></p>
        </div>

        <p class="mutedx"><?= \App\Core\__('editor.editor_hint') ?></p>
      </div>

      <!-- 附件 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20V8m0 0 4 4m-4-4-4 4M5 5h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.attachment_label') ?></h3></div>
        <div class="field" style="margin-bottom:0">
          <div class="filebox">
            <input type="file" name="attachments[]" multiple id="thread-attachments" onchange="handleAttachmentPricing(this)" />
          </div>
          <div id="att-pricing-area"></div>
          <p class="mutedx"><?= \App\Core\__('forum.attachment_desc') ?></p>
        </div>
      </div>

      <?php if ($captchaRequired): ?>
      <div class="pnl reveal">
        <div class="pnl__h"><h3><?= \App\Core\__('auth.captcha') ?> <span class="req">*</span></h3></div>
        <?= App\Core\View::partial('mc_captcha', ['captchaErr' => $err]) ?>
        <p class="mutedx"><?= \App\Core\__('forum.captcha_required') ?></p>
      </div>
      <?php endif; ?>

      <div class="acts reveal">
        <button class="btn btn--primary" type="submit"><?= \App\Core\__('forum.publish_thread') ?></button>
        <a class="btn btn--ghost" href="<?= url('/forums/boards/' . $board['slug']) ?>"><?= \App\Core\__('forum.back_board') ?></a>
      </div>
    </form>
  </div>
</section>