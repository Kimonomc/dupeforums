<?php /** 资源表单（创建/编辑）—— heiziyuan new-resource.html 结构（1:1 布局）+ PHP 数据绑定 */
use App\Core\View;
use App\Services\MinecraftVersionService;
use function App\Core\{__, e, url, csrf_field, resource_url};
$r = $r ?? null;
$categories = $categories ?? [];
$tags = $tags ?? [];
$mcPlatforms = $mcPlatforms ?? MinecraftVersionService::getPlatforms();
$isEdit = $r !== null;
$tagNames = array_map(fn($t) => $t['name'], $tags);

// 已选中的兼容版本（编辑态回填；仅大版本号）
$selectedVersions = MinecraftVersionService::decodeVersions($r['mc_version'] ?? null);
$mcEditionVal = $r['mc_edition'] ?? '';

// 预设标签
$presets = [\App\Core\__('ui2c.0252'), 'RPG', \App\Core\__('ui2c.0177'), \App\Core\__('ui2c.0065'), 'PVP', \App\Core\__('ui2c.0207'), \App\Core\__('ui2c.0240'), \App\Core\__('ui2c.0235'), \App\Core\__('ui2c.0140'), \App\Core\__('ui2c.0118'), \App\Core\__('ui2c.0161'), \App\Core\__('ui2c.0165'), \App\Core\__('ui2c.0210'), \App\Core\__('ui2c.0209'), \App\Core\__('ui2c.0072')];

// 判断当前分类是否为 Minecraft 类型（含二级、三级分类）
$catId = (int)($r['category_id'] ?? 0);
$mcCatIds = [];
foreach ($categories as $root) {
    if (($root['type'] ?? '') !== 'minecraft') continue;
    $mcCatIds[] = (int)$root['id'];
    foreach ($root['children'] ?? [] as $ch) {
        $mcCatIds[] = (int)$ch['id'];
        foreach ($ch['children'] ?? [] as $gc) {
            $mcCatIds[] = (int)$gc['id'];
        }
    }
}
$isMcCategory = $catId !== 0 && in_array($catId, $mcCatIds, true);

// 页面专属样式（heiziyuan new-resource.html 页 <style> 原样迁移）


// 页面专属脚本（TinyMCE 富文本 + Markdown 导入 + 价格/标签/版本联动），沿用原视图逻辑
ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/tinymce@5.4.2/tinymce.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
<script>
// 根据选择的分类显示/隐藏 Minecraft 版本字段
function toggleMcFields() {
    var sel = document.getElementById('category_id');
    if (!sel) return;
    var opt = sel.options[sel.selectedIndex];
    var type = opt ? (opt.getAttribute('data-type') || opt.parentNode.getAttribute('data-type') || '') : '';
    var mcBox = document.getElementById('mcFields');
    if (mcBox) mcBox.style.display = (type === 'minecraft') ? 'block' : 'none';
}
// 版本号统一扁平列表，无需 Java/基岩版切换；保留空实现以兼容内联调用
function toggleMcVersion() {}
// 兼容版本号改为扁平大版本网格，无需大版本/小版本同步，保留空实现以兼容内联调用
function updateAllMajorState() {}
// ===== 免费资源联动价格 =====
function togglePriceField() {
    var isFree = document.getElementById('is_free');
    var price = document.getElementById('price');
    var priceGroup = document.getElementById('priceGroup');
    var durGroup = document.getElementById('licenseDurationGroup');
    if (!price) return;
    if (isFree && isFree.checked) {
        price.value = 0;
        price.disabled = true;
        if (priceGroup) priceGroup.style.opacity = '0.5';
        if (durGroup) durGroup.style.opacity = '0.5';
    } else {
        price.disabled = false;
        if (priceGroup) priceGroup.style.opacity = '1';
        if (durGroup) durGroup.style.opacity = '1';
    }
    syncPriceStep();
}
// ===== 货币切换联动价格精度：金锭允许 0.01，铁锭仅整数 =====
function syncPriceStep() {
    var price = document.getElementById('price');
    if (!price) return;
    // 图标预览：粘贴链接或选中本地图片时即时预览
    (function () {
      var u = document.getElementById('cover_image_url');
      var f = document.getElementById('cover_image');
      var img = document.getElementById('iconPreview');
      if (!u || !img) return;
      function show(src) { if (src) { img.src = src; img.style.display = 'block'; } else { img.style.display = 'none'; } }
      function fromUrl() {
        var v = u.value.trim();
        if (/^https?:\/\//i.test(v) || /^\/uploads\//.test(v)) { show(v); } else if (f && f.files && f.files[0]) { preview(); } else { show(''); }
      }
      function preview() {
        if (f && f.files && f.files[0]) {
          try { show(URL.createObjectURL(f.files[0])); } catch (e) {}
        } else { fromUrl(); }
      }
      u.addEventListener('input', fromUrl);
      if (f) f.addEventListener('change', preview);
      fromUrl();
    })();

    var ironChecked = document.querySelector('input[name="currency"][value="iron"]');
    if (ironChecked && ironChecked.checked) {
        price.step = '1';
        if (price.value && price.value.indexOf('.') >= 0) {
            price.value = Math.floor(parseFloat(price.value));
        }
    } else {
        price.step = '0.01';
    }
}
// ===== 预设标签切换 =====
function togglePresetTag(btn) {
    var input = document.getElementById('tagsInput');
    if (!input) return;
    var tag = btn.textContent.trim();
    var tags = input.value.split(',').map(function(t){return t.trim();}).filter(function(t){return t!=='';});
    var idx = tags.indexOf(tag);
    if (idx >= 0) {
        tags.splice(idx, 1);
        btn.classList.remove('on');
    } else {
        tags.push(tag);
        btn.classList.add('on');
    }
    input.value = tags.join(', ');
}
// ===== TinyMCE 富文本编辑器初始化（含代码块高亮 + Markdown 导入） =====
// 全局 Markdown 转换工具函数：把 md 文本转成可插入 TinyMCE 的 HTML
// 代码块（```lang）转成 <pre class="language-x"><code class="language-x">，与前台 Prism.js 兼容
function convertMarkdownToHtml(mdText, keepMdInCode) {
    if (typeof marked === 'undefined') {
        alert(<?= json_encode(__('editor.md_not_loaded'), JSON_UNESCAPED_UNICODE) ?>);
        return null;
    }
    // 配置 marked：与 GitHub 风格一致，代码块加 language-xxx class
    marked.setOptions({
        gfm: true,
        breaks: false,
        headerIds: false,
        mangle: false
    });
    // 用正则提取 ```lang ... ``` 代码块，自定义为 Prism 兼容格式
    // lang 别名映射到 Prism 支持的语言名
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
    // marked 默认已生成 <pre><code class="language-xxx">...；统一规范化 class 名
    // 把 <pre><code class="language-xxx"> 转成 <pre class="language-xxx"><code class="language-xxx">
    html = html.replace(/<pre><code class="([^"]+)">/g, function(_, cls) {
        // 提取语言名（language-xxx 或 raw）
        var lang = (cls.match(/language-([\w-]+)/) || [,''])[1];
        var prismLang = langMap[lang] || lang || 'none';
        return '<pre class="language-' + prismLang + '"><code class="language-' + prismLang + '">';
    });
    // 若用户勾选"保留原 Markdown 在代码块中"，在每个代码块前作为注释附上原始 md（不影响显示，便于二次编辑）
    if (keepMdInCode) {
        html = html.replace(/<pre class="language-([^"]+)"><code class="language-\1">([\s\S]*?)<\/code><\/pre>/g, function(_, lang, code) {
            return '<!--MD-CODE:' + lang + '-->\n<pre class="language-' + lang + '"><code class="language-' + lang + '">' + code + '</code></pre>';
        });
    }
    return html;
}
// 注册 TinyMCE 自定义按钮：导入 Markdown
function registerMarkdownImportButton(editor) {
    editor.ui.registry.addButton('importmarkdown', {
        text: <?= json_encode(__('editor.import_md'), JSON_UNESCAPED_UNICODE) ?>,
        tooltip: <?= json_encode(__('editor.import_md_tooltip'), JSON_UNESCAPED_UNICODE) ?>,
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
}
// 注册 TinyMCE 自定义按钮：隐藏内容（等级可见）
function registerHideContentButton(editor) {
    var levels = [
        { value: 0, text: <?= json_encode(__('editor.login_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🔓' },
        { value: 1, text: <?= json_encode(__('editor.lv1_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🥉' },
        { value: 2, text: <?= json_encode(__('editor.lv2_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🥈' },
        { value: 3, text: <?= json_encode(__('editor.lv3_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🥇' },
        { value: 4, text: <?= json_encode(__('editor.lv4_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '💎' },
        { value: 5, text: <?= json_encode(__('editor.lv5_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '👑' },
        { value: 6, text: <?= json_encode(__('editor.lv6_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🔥' },
        { value: 7, text: <?= json_encode(__('editor.lv7_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '⚡' },
        { value: 8, text: <?= json_encode(__('editor.lv8_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🌟' },
        { value: 9, text: <?= json_encode(__('editor.lv9_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🏆' },
        { value: 10, text: <?= json_encode(__('editor.lv10_visible'), JSON_UNESCAPED_UNICODE) ?>, icon: '🎖' }
    ];
    var hidePlaceholder = <?= json_encode(__('editor.hide_content_placeholder'), JSON_UNESCAPED_UNICODE) ?>;
    var items = levels.map(function(l) {
        return {
            type: 'menuitem',
            text: l.icon + ' ' + l.text,
            onAction: function() {
                var selected = editor.selection.getContent();
                if (!selected.trim()) {
                    editor.insertContent('<div class="hide-content" data-level="' + l.value + '" style="border:2px dashed #dcdfe6;border-radius:8px;padding:16px;margin:12px 0;background:#f5f7fa;text-align:center;color:#909399;">🔒 ' + l.text + hidePlaceholder + '</div><p></p>');
                } else {
                    editor.execCommand('mceInsertContent', false, '<div class="hide-content" data-level="' + l.value + '" style="border:2px dashed #dcdfe6;border-radius:8px;padding:12px 16px;margin:12px 0;background:#f5f7fa;">' + selected + '</div>');
                }
            }
        };
    });
    items.push({ type: 'separator' });
    items.push({
        type: 'menuitem',
        text: '❌ ' + <?= json_encode(__('editor.unhide'), JSON_UNESCAPED_UNICODE) ?>,
        onAction: function() {
            var node = editor.selection.getNode();
            var hideDiv = node.closest('.hide-content');
            if (hideDiv) {
                var inner = hideDiv.innerHTML;
                hideDiv.outerHTML = inner;
            } else {
                alert(<?= json_encode(__('editor.cursor_in_hide'), JSON_UNESCAPED_UNICODE) ?>);
            }
        }
    });
    editor.ui.registry.addMenuButton('hidecontent', {
        text: '🔒 ' + <?= json_encode(__('editor.hide_btn'), JSON_UNESCAPED_UNICODE) ?>,
        tooltip: <?= json_encode(__('editor.hide_tooltip'), JSON_UNESCAPED_UNICODE) ?>,
        fetch: function(callback) {
            callback(items);
        }
    });
}
// 提交时把 TinyMCE 内容同步到 textarea
function triggerSaveEditor() {
    if (typeof tinymce !== 'undefined' && tinymce.get('description')) {
        tinymce.get('description').save();
    }
}
if (typeof tinymce !== 'undefined') {
    tinymce.init({
        selector: 'textarea#description',
        menubar: 'file edit view insert format tools table help',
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
        images_upload_url: '<?= e(url('/resources/upload-image')) ?>',
        images_upload_credentials: true,
        content_style: 'body { font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; font-size: 14px; line-height: 1.75; color: #2c3e50; } img { max-width: 100%; height: auto; } pre code { font-family: Consolas, "Courier New", monospace; } h1,h2,h3,h4,h5,h6 { font-weight: 700; line-height: 1.3; } blockquote { border-left: 4px solid #1565c0; margin: 14px 0; padding: 10px 16px; background: #f5f9ff; color: #37474f; border-radius: 0 6px 6px 0; } table { border-collapse: collapse; width: 100%; } table td, table th { border: 1px solid #ddd; padding: 8px 12px; } table thead th { background: #1565c0; color: #fff; }',
        height: 500,
        branding: false,
        promotion: false,
        language: 'zh_CN',
        // codesample 配置：默认语言列表（与 Prism.js 一致）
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
        // codesample 用 Prism.js 默认主题（编辑器内即高亮）
        codesample_global_prismjs: false,
        setup: function(editor) {
            registerMarkdownImportButton(editor);
            registerHideContentButton(editor);
            // 提交表单时保存
            editor.on('change', function() { editor.save(); });
        }
    });
}
// ===== Markdown 导入区域交互 =====
(function() {
    function getEditor() {
        return (typeof tinymce !== 'undefined') ? tinymce.get('description') : null;
    }
    function insertMarkdown(mode) {
        var ta = document.getElementById('md-input');
        if (!ta) return;
        var md = ta.value;
        if (!md.trim()) { alert(<?= json_encode(__('editor.paste_md_first'), JSON_UNESCAPED_UNICODE) ?>); return; }
        var keepMd = document.getElementById('md-keep-md');
        var keepMdChecked = keepMd ? keepMd.checked : false;
        var html = convertMarkdownToHtml(md, keepMdChecked);
        if (!html) return;
        var editor = getEditor();
        if (!editor) { alert(<?= json_encode(__('editor.editor_loading'), JSON_UNESCAPED_UNICODE) ?>); return; }
        if (mode === 'replace') {
            editor.setContent(html);
        } else {
            // 在光标处插入
            editor.insertContent(html);
        }
        // 关闭导入区
        var area = document.getElementById('md-import-area');
        if (area) area.style.display = 'none';
        if (ta) ta.value = '';
    }
    // 监听按钮（DOMContentLoaded 后绑定）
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
    // 表单提交前确保同步
    var form = document.querySelector('form');
    if (form) form.addEventListener('submit', function() {
        var ed = getEditor();
        if (ed) ed.save();
    });
})();
// 页面加载时初始化
(function() {
    toggleMcFields();
    togglePriceField();
    syncPriceStep();
    <?php if ($isMcCategory): ?>
    var mcBox = document.getElementById('mcFields');
    if (mcBox) mcBox.style.display = 'block';
    <?php endif; ?>
})();
</script>
<?php App\Core\View::pushScript((string)ob_get_clean()); ?>

<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/resources') ?>"><?= \App\Core\__('resource.market') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <?php if ($isEdit): ?>
      <a href="<?= resource_url($r) ?>"><?= e($r['title']) ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <?php endif; ?>
      <span><?= $isEdit ? __('resource.edit_title') : __('resource.publish_title') ?></span>
    </nav>

    <div class="pagehead">
      <div>
        <h1><?= $isEdit ? __('resource.edit_title') : __('resource.publish_title') ?></h1>
        <p class="lead"><?= $isEdit ? '修改资源信息并保存，已上架资源修改后将重新进入审核流程。' : '填写资源信息并提交审核，通过后将上架资源市场。支持金币 / 铁锭双货币定价与 60 天更新保障。' ?></p>
      </div>
    </div>

    <form class="nform" method="post" action="<?= $isEdit ? url('/resources/' . $r['id'] . '/edit') : url('/resources') ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <!-- 基本信息 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8 10h8M8 14h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_f9cfe1ea') ?></h3></div>
        <div class="field">
          <label for="title"><?= \App\Core\__('ui2.ui_3da354e9') ?> <span class="req">*</span></label>
          <input class="input" id="title" name="title" type="text" value="<?= e($r['title'] ?? '') ?>" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_b49c5f1d')) ?>" required />
        </div>
        <div class="field" style="margin-bottom:0">
          <label for="category_id"><?= \App\Core\__('ui2.ui_bb5883b8') ?> <span class="req">*</span></label>
          <select class="select" name="category_id" id="category_id" required onchange="toggleMcFields()">
            <option value=""><?= \App\Core\__('resource.select_category') ?></option>
            <?php foreach ($categories as $c): ?>
              <optgroup label="<?= e($c['name']) ?>" data-type="<?= e($c['type']) ?>">
                <?php foreach ($c['children'] ?? [] as $ch): ?>
                  <option value="<?= (int)$ch['id'] ?>" data-type="<?= e($c['type']) ?>" <?= ($r && (int)$r['category_id'] === (int)$ch['id']) ? 'selected' : '' ?>><?= e($ch['name']) ?></option>
                  <?php foreach ($ch['children'] ?? [] as $gc): ?>
                  <option value="<?= (int)$gc['id'] ?>" data-type="<?= e($c['type']) ?>" <?= ($r && (int)$r['category_id'] === (int)$gc['id']) ? 'selected' : '' ?>><?= "\u{00A0}\u{00A0}\u{00A0}└ " . e($gc['name']) ?></option>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="cover_image_url"><?= \App\Core\__('ui2.ui_e3b4f665') ?> <span class="hint"><?= \App\Core\__('ui2.ui_62eab8c6') ?></span></label>
          <input class="input" id="cover_image_url" name="cover_image_url" type="text"
                 value="<?= $isEdit ? e($r['cover_image'] ?? '') : '' ?>" placeholder="https://example.com/icon.png" />
          <div class="filebox" style="margin-top:8px">
            <input id="cover_image" name="cover_image" type="file" accept="image/*" />
          </div>
          <p class="mutedx" style="margin-top:8px"><?= \App\Core\__('ui2.ui_8cba0d2a') ?></p>
          <img id="iconPreview" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_6b0cf14e')) ?>" style="display:none;margin-top:10px;max-width:280px;border-radius:12px;border:1px solid var(--line)" />
        </div>
        <div class="field" style="margin-bottom:0">
          <label for="brief"><?= \App\Core\__('resource.summary') ?> <span class="hint"><?= \App\Core\__('resource.summary_hint') ?></span></label>
          <input class="input" id="brief" name="brief" type="text" value="<?= e($r['brief'] ?? '') ?>" maxlength="255" placeholder="<?= e(__('resource.summary_placeholder')) ?>" />
        </div>
      </div>

      <!-- Minecraft 版本信息 -->
      <div class="pnl reveal" id="mcFields">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('resource.mc_version_info') ?></h3><span class="sp"><?= \App\Core\__('ui2.ui_5d9a2ac9') ?></span></div>
        <div class="field" id="mcVersionGroup">
          <label><?= \App\Core\__('resource.compat_versions') ?> <span class="hint"><?= \App\Core\__('resource.multi_select') ?></span></label>
          <div class="vgrid">
            <?php foreach (MinecraftVersionService::getVersions() as $v): ?>
            <label><input type="checkbox" name="mc_version[]" value="<?= e($v) ?>" <?= in_array($v, $selectedVersions, true) ? 'checked' : '' ?> /> <?= e($v) ?></label>
            <?php endforeach; ?>
          </div>
          <p class="mc-hint">
            <a href="#" onclick="document.querySelectorAll('input[name=\'mc_version[]\']').forEach(c=>c.checked=true);return false"><?= \App\Core\__('resource.select_all') ?></a> ·
            <a href="#" onclick="document.querySelectorAll('input[name=\'mc_version[]\']').forEach(c=>c.checked=false);return false"><?= \App\Core\__('resource.clear') ?></a>
          </p>
          <p class="mutedx"><?= \App\Core\__('ui2.ui_00de9f96') ?></p>
        </div>
        <div class="field" style="margin-bottom:0">
          <label><?= \App\Core\__('resource.mc_platform') ?> <span class="hint"><?= \App\Core\__('resource.multi_select') ?></span></label>
          <div class="platforms">
            <?php
            $selPlatforms = $r ? array_filter(array_map('trim', explode(',', $r['mc_platform'] ?? ''))) : [];
            foreach ($mcPlatforms as $key => $name):
            ?>
            <label><input type="checkbox" name="mc_platform[]" value="<?= e($key) ?>" <?= in_array($key, $selPlatforms, true) ? 'checked' : '' ?> /> <?= e($name) ?></label>
            <?php endforeach; ?>
          </div>
          <p class="mc-hint">
            <a href="#" onclick="document.querySelectorAll('input[name=\'mc_platform[]\']').forEach(c=>c.checked=true);return false"><?= \App\Core\__('resource.select_all') ?></a> ·
            <a href="#" onclick="document.querySelectorAll('input[name=\'mc_platform[]\']').forEach(c=>c.checked=false);return false"><?= \App\Core\__('resource.clear') ?></a>
          </p>
        </div>
      </div>

      <!-- 描述与简介 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 11h16M4 16h10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_012132cf') ?></h3></div>
        <div class="field">
          <label for="description"><?= \App\Core\__('ui2.ui_99973db1') ?> <span class="req">*</span></label>
          <div id="md-import-area" style="display:none;margin-bottom:8px;border:1px solid var(--brand);border-radius:12px;padding:10px;background:var(--brand-soft)">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;flex-wrap:wrap;gap:6px">
              <b style="font-size:13px"><?= \App\Core\__('editor.md_import') ?></b>
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                <button type="button" id="md-apply-btn" class="btn btn--primary btn--sm"><?= \App\Core\__('editor.convert_insert') ?></button>
                <button type="button" id="md-replace-btn" class="btn btn--outline btn--sm"><?= \App\Core\__('editor.replace_all') ?></button>
                <label style="display:flex;align-items:center;gap:4px;font-size:12px;cursor:pointer">
                  <input type="checkbox" id="md-keep-md" checked> <?= \App\Core\__('editor.keep_md') ?>
                </label>
                <button type="button" id="md-cancel-btn" class="btn btn--ghost btn--sm"><?= \App\Core\__('editor.cancel') ?></button>
              </div>
            </div>
            <textarea id="md-input" rows="10" placeholder="<?= e(__('editor.md_placeholder')) ?>" style="width:100%;font-family:var(--font-mono);font-size:13px"></textarea>
            <p class="mutedx"><?= \App\Core\__('editor.md_note') ?></p>
          </div>
          <textarea class="input" name="description" id="description" rows="10" style="height:auto;padding:12px;line-height:1.7" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_83bcbc08')) ?>"><?= e($r['description'] ?? '') ?></textarea>
          <p class="mutedx"><?= \App\Core\__('editor.editor_hint') ?> <b><?= \App\Core\__('editor.import_md_btn') ?></b> <?= \App\Core\__('editor.import_md_btn2') ?></p>
        </div>
      </div>

      <!-- 定价与授权 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_acbb772c') ?></h3></div>
        <div class="field">
          <label class="check" style="font-weight:600;color:var(--ink-2)"><input type="checkbox" name="is_free" id="is_free" value="1" <?= ($r && $r['is_free']) ? 'checked' : '' ?> <?= $isEdit ? 'disabled' : '' ?> onchange="togglePriceField()" /> <?= \App\Core\__('resource.free_resource') ?></label>
        </div>
        <div class="field" id="priceGroup">
          <label for="price"><?= \App\Core\__('resource.price') ?><?= $isEdit ? ' <span class="hint">' . __('resource.price_hint') . '</span>' : '' ?></label>
          <div class="pricehint">
            <input class="input" id="price" name="price" type="number" min="0" step="0.01" value="<?= e($r['price'] ?? '0') ?>" style="width:140px" oninput="syncPriceStep()" />
            <label class="radio"><input type="radio" name="currency" value="gold" <?= (!$r || ($r['currency'] ?? 'gold') === 'gold') ? 'checked' : '' ?> onchange="syncPriceStep()" /> <?= \App\Core\__('editor.gold') ?></label>
            <label class="radio"><input type="radio" name="currency" value="iron" <?= ($r && ($r['currency'] ?? '') === 'iron') ? 'checked' : '' ?> onchange="syncPriceStep()" /> <?= \App\Core\__('editor.iron') ?></label>
          </div>
          <p class="mutedx"><?= \App\Core\__('resource.price_rule') ?></p>
        </div>
        <div class="field" id="licenseDurationGroup" style="margin-bottom:0">
          <label for="license_duration"><?= \App\Core\__('resource.license_days') ?> <span class="hint"><?= \App\Core\__('resource.license_days_hint') ?></span></label>
          <input class="input" id="license_duration" name="license_duration" type="number" value="<?= (int)($r['license_duration'] ?? 30) ?>" min="0" max="3650" step="1" style="width:140px" />
          <p class="mutedx"><?= \App\Core\__('resource.license_days_desc') ?></p>
        </div>
      </div>

      <!-- 版本与标签 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 14 14 4l6 6L10 20l-6-6Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m8 10 2 2M11 7l2 2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_da975c57') ?></h3></div>
        <div class="field">
          <label for="version"><?= \App\Core\__('resource.resource_version') ?></label>
          <input class="input" id="version" name="version" type="text" value="<?= e($r['version'] ?? '1.0.0') ?>" style="width:220px" />
          <p class="mutedx"><?= \App\Core\__('resource.resource_version_hint') ?></p>
        </div>
        <div class="field" style="margin-bottom:0">
          <label for="tagsInput"><?= \App\Core\__('resource.tags') ?></label>
          <div class="tagrow" id="presetTags">
            <?php foreach ($presets as $pt): $active = in_array($pt, $tagNames, true); ?>
            <button type="button" class="ptag<?= $active ? ' on' : '' ?>" onclick="togglePresetTag(this)"><?= e($pt) ?></button>
            <?php endforeach; ?>
          </div>
          <input class="input" id="tagsInput" name="tags" type="text" value="<?= e(implode(', ', $tagNames)) ?>" placeholder="<?= e(__('resource.tags')) ?>" />
          <p class="mutedx"><?= \App\Core\__('resource.tag_presets_hint') ?></p>
        </div>
      </div>

      <!-- 文件与封面 -->
      <div class="pnl reveal">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20V8m0 0 4 4m-4-4-4 4M5 5h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_ab623d3e') ?></h3></div>
        <div>
          <div class="field" style="margin-bottom:0">
            <label for="file"><?= \App\Core\__('resource.file_upload') ?></label>
            <div class="filebox">
              <?php if (!$isEdit): ?>
              <input id="file" name="file" type="file" accept=".zip,.rar,.7z,.gz,.tar,.jar" />
              <p class="mutedx" style="margin-top:8px"><?= \App\Core\__('ui2.ui_88ceb037') ?></p>
              <?php else: ?>
              <p class="mutedx" style="margin:0"><?= \App\Core\__('resource.embed_user_note') ?><?= \App\Core\__('ui2b.0194') ?><?= \App\Core\__('resource.versions_tab') ?><?= \App\Core\__('ui2b.0105') ?></p>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php if (!$isEdit && ($captchaRequired ?? false)): ?>
        <div class="field" style="margin:14px 0 0">
          <label><?= \App\Core\__('auth.captcha') ?></label>
          <button type="button" class="btn btn--outline btn--sm mc-captcha-trigger" data-mc-captcha><?= \App\Core\__('auth.captcha_btn') ?></button>
          <input type="hidden" name="captcha_token" value="">
          <p class="hint"><?= \App\Core\__('auth.captcha_required') ?></p>
        </div>
        <?php endif; ?>
      </div>

      <div class="acts reveal">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? __('common.save') : __('resource.publish_submit') ?></button>
        <?php if (!$isEdit): ?>
        <button class="btn btn--outline" type="submit" name="save_draft" value="1"><?= \App\Core\__('resource.save_draft') ?></button>
        <a class="btn btn--ghost" href="<?= url('/resources') ?>"><?= \App\Core\__('common.cancel') ?></a>
        <?php else: ?>
        <a class="btn btn--ghost" href="<?= resource_url($r) ?>"><?= \App\Core\__('common.cancel') ?></a>
        <?php endif; ?>
      </div>
      <?php if (!$isEdit): ?>
      <p class="mutedx"><?= \App\Core\__('resource.save_draft_hint') ?></p>
      <?php endif; ?>
    </form>
  </div>
</section>
<script src="/js/upload-progress.js?v=1" data-df-reexec="1"></script>
