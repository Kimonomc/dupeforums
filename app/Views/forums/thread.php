<?php /** 主题详情 —— heiziyuan thread.html 结构 + PHP 数据绑定（帖子列表 / 喜欢 / 引用 / 回复 / 举报 / 富文本 / 附件） */
use App\Core\Auth;
use function App\Core\{__, e, url, csrf_field, time_ago, pager, money, iron, level_label, role_label, sanitize_html, render_hide_content, thread_url};

$thread = $thread ?? null;
$posts = $posts ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;
$me = Auth::user();
$isLocked = $thread && (int)$thread['is_locked'] === 1;
$canMod = $thread && Auth::isModeratorOf((int)$thread['board_id']);
$attachmentPurchased = $attachmentPurchased ?? [];
?>
<?php if (!$thread): ?><section class="page"><div class="wrap"><div class="empty"><h3><?= \App\Core\__('forum.thread_not_found') ?></h3></div></div></section><?php return; endif; ?>

<?php


// ===== 页面脚本（页面级，注册到 body 末尾；含 PHP 文案注入，用输出缓冲保留原逻辑）=====
ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/tinymce@5.4.2/tinymce.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
<script>
function replyPost(postId, authorName) {
  var replyBox = document.getElementById('reply-box');
  if (!replyBox) return;
  replyBox.scrollIntoView({behavior:'smooth'});
  document.getElementById('reply-parent-id').value = postId;
  var preview = document.getElementById('quote-preview');
  var previewText = document.getElementById('quote-preview-text');
  previewText.textContent = <?= json_encode(__('thread.reply_anchor')) ?>.replace('{name}', authorName).replace('{floor}', postId);
  preview.style.display = 'block';
  if (typeof tinymce !== 'undefined' && tinymce.get('reply-body')) {
    tinymce.get('reply-body').execCommand('mceInsertContent', false,
      <?= json_encode(__('thread.quote_reply')) ?>.replace('{name}', authorName).replace('{floor}', postId));
  }
}
function clearQuote() {
  document.getElementById('reply-parent-id').value = '';
  document.getElementById('quote-preview').style.display = 'none';
}
function syncEditorBeforeSubmit(form) {
  if (typeof tinymce === 'undefined') return true;
  var editor = tinymce.get('reply-body');
  if (editor) { editor.save(); }
  tinymce.editors.forEach(function(ed) {
    if (ed.mode && ed.mode.get() !== 'readonly') { ed.save(); }
  });
  var ta = form.querySelector('textarea[name="body"]');
  if (ta && !ta.value.trim()) { alert(<?= json_encode(__('forum.reply_required')) ?>); return false; }
  return true;
}
function showReport(postId) {
  document.getElementById('report-post-id').value = postId;
  document.getElementById('report-form').action = '/forums/posts/' + postId + '/report';
  document.getElementById('report-modal').style.display = 'flex';
}
function closeReport() {
  document.getElementById('report-modal').style.display = 'none';
  document.getElementById('report-post-id').value = '';
}
function initEditor(selector) {
  if (typeof tinymce === 'undefined') return;
  tinymce.init({
    selector: selector || 'textarea#reply-body',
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
    height: 300,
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
                mdTargetEditorId = editor.id;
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
        editor.on('change keyup', function() { editor.save(); });
    }
  });
}
function bootReplyEditor() { initEditor('textarea#reply-body'); }
/* 静默导航（PJAX）后 DOMContentLoaded 已过，需直接初始化 */
if (document.readyState === 'loading') {
  window.addEventListener('DOMContentLoaded', bootReplyEditor);
} else {
  bootReplyEditor();
}

function handleReplyAttachmentPricing(input) {
  var area = document.getElementById('reply-att-pricing-area');
  area.innerHTML = '';
  if (!input.files || input.files.length === 0) return;
  var numFiles = Math.min(input.files.length, 5);
  for (var i = 0; i < numFiles; i++) {
    var fname = input.files[i].name;
    var row = document.createElement('div');
    row.style.cssText = 'display:flex;align-items:center;gap:8px;padding:8px;margin-bottom:6px;background:var(--paper-2);border-radius:6px;flex-wrap:wrap;';
    row.innerHTML =
      '<span style="flex:1;min-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + fname.replace(/"/g,'&quot;') + '">' + escapeHtml(fname) + '</span>' +
      '<label style="display:flex;align-items:center;gap:4px;cursor:pointer"><input type="checkbox" name="att_free[' + i + ']" value="1" checked onchange="toggleReplyAttPrice(this,' + i + ')"> ' + <?= json_encode(__('editor.free')) ?> + '</label>' +
      '<div id="reply-att-price-wrap-' + i + '" style="display:none;align-items:center;gap:4px">' +
        '<select name="att_currency[' + i + ']" style="width:70px"><option value="gold">' + <?= json_encode(__('editor.gold')) ?> + '</option><option value="iron">' + <?= json_encode(__('editor.iron')) ?> + '</option></select>' +
        '<input type="number" name="att_price[' + i + ']" min="0.01" step="0.01" value="1" placeholder="' + <?= json_encode(__('editor.price_placeholder')) ?> + '" style="width:80px">' +
      '</div>';
    area.appendChild(row);
  }
}
function toggleReplyAttPrice(cb, idx) {
  var wrap = document.getElementById('reply-att-price-wrap-' + idx);
  wrap.style.display = cb.checked ? 'none' : 'flex';
}
function escapeHtml(s) {
  var d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}
// ===== Markdown 导入逻辑（回复/编辑共享） =====
var mdTargetEditorId = null;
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
(function() {
    function insertMarkdown(mode) {
        var ta = document.getElementById('md-input');
        if (!ta) return;
        var md = ta.value;
        if (!md.trim()) { alert(<?= json_encode(__('editor.paste_md_first')) ?>); return; }
        var keepMd = document.getElementById('md-keep-md');
        var keepMdChecked = keepMd ? keepMd.checked : false;
        var html = convertMarkdownToHtml(md, keepMdChecked);
        if (!html) return;
        var editor = mdTargetEditorId ? tinymce.get(mdTargetEditorId) : null;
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
</script>
<?php App\Core\View::pushScript((string)ob_get_clean()); ?>

<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums') ?>"><?= \App\Core\__('nav.forums') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums') ?>"><?= e($thread['forum_name'] ?? '') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/forums/boards/' . $thread['board_slug']) ?>"><?= e($thread['board_name'] ?? '') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= e($thread['title']) ?></span>
    </nav>

    <!-- 主题头 -->
    <div class="pnl reveal" style="margin-bottom:16px">
      <h1 style="font-size:clamp(1.25rem,2.4vw,1.7rem)">
        <?php if ((int)$thread['is_sticky'] === 1): ?><span class="tag tag--hot"><?= \App\Core\__('forum.sticky') ?></span><?php endif; ?>
        <?php if ($isLocked): ?><span class="tag tag--soft"><?= \App\Core\__('forum.lock') ?></span><?php endif; ?>
        <?php if ((int)$thread['is_featured'] === 1): ?><span class="tag tag--gold"><?= \App\Core\__('forum.featured') ?></span><?php endif; ?>
        <?= e($thread['title']) ?>
      </h1>
      <p style="margin:10px 0 0;font-size:.83rem;color:var(--dim)">
        <?= \App\Core\__('forum.author') ?>: <a href="<?= url('/member/' . (int)$thread['user_id']) ?>" style="color:var(--brand);font-weight:600"><?= e($thread['author_name'] ?? __('common.unknown')) ?></a>
        · <?= \App\Core\__('forum.posted_at') ?> <?= e(date('Y-m-d', strtotime($thread['created_at']))) ?>
        · <?= \App\Core\__('forum.views') ?> <?= (int)$thread['views'] ?>
        · <?= \App\Core\__('forum.replies') ?> <?= (int)$thread['posts_count'] ?>
      </p>

      <?php if ($canMod): ?>
        <div class="pact" style="margin-top:12px">
          <form method="post" action="<?= url('/forums/threads/' . (int)$thread['id'] . '/sticky') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="minibtns"><?= (int)$thread['is_sticky'] === 1 ? __('forum.unsticky') : __('forum.sticky') ?></button>
          </form>
          <form method="post" action="<?= url('/forums/threads/' . (int)$thread['id'] . '/lock') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="minibtns"><?= $isLocked ? __('forum.unlock') : __('forum.lock') ?></button>
          </form>
          <form method="post" action="<?= url('/forums/threads/' . (int)$thread['id'] . '/feature') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="minibtns"><?= (int)$thread['is_featured'] === 1 ? __('forum.unfeature') : __('forum.feature') ?></button>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <!-- 帖子列表 -->
    <?php if (empty($posts)): ?>
      <div class="empty"><h3><?= \App\Core\__('forum.no_posts') ?></h3></div>
    <?php else: foreach ($posts as $post):
      $canEdit = $me && ((int)$post['user_id'] === (int)$me['id'] || $canMod);
      $isFirst = (int)$post['is_first'] === 1;
      $authorLevelNumber = isset($post['author_level_number']) ? (int)$post['author_level_number'] : null;
      $authorBalance = (float)($post['author_balance'] ?? 0);
      $authorIron = (int)($post['author_iron_balance'] ?? 0);
      $authorPosts = (int)($post['author_posts_count'] ?? 0);
      $authorReg = $post['author_created_at'] ?? '';
      $authorRole = $post['author_role'] ?? 'user';
      $authorIsBoardMod = (int)($post['author_is_board_mod'] ?? 0) > 0;
      $authorAvatar = !empty($post['author_avatar']) ? url('/' . ltrim($post['author_avatar'], '/')) : url('/uploads/avatars/default.png');
      $authorLevelColor = !empty($post['author_level_color']) ? (string)$post['author_level_color'] : '#ff9800';
    ?>
    <article class="titem reveal" id="post-<?= (int)$post['id'] ?>">
      <div class="titem__h">
        <span class="ava"><img src="<?= e($authorAvatar) ?>" alt="<?= e($post['author_name'] ?? '') ?>" /></span>
        <span class="who">
          <b><a href="<?= url('/member/' . (int)$post['user_id']) ?>"><?= e($post['author_name'] ?? __('common.unknown')) ?></a></b>
          <em><?= \App\Core\__('forum.registered_label') ?> <?= $authorReg ? e(date('Y/m/d', strtotime($authorReg))) : '—' ?> · <?= \App\Core\__('forum.messages_label') ?> <?= $authorPosts ?> · <?= iron($authorIron) ?></em>
        </span>
        <span class="lvchip" style="--lv:<?= e($authorLevelColor) ?>"><?= e(level_label($authorLevelNumber)) ?></span>
        <?php if ($authorRole === 'admin'): ?><span class="tag tag--hot"><?= e(role_label($authorRole)) ?></span><?php endif; ?>
        <?php if ($authorIsBoardMod): ?><span class="tag tag--plat"><?= \App\Core\__('role.moderator') ?></span><?php endif; ?>
        <?php if ($isFirst): ?><span class="tag tag--hot"><?= \App\Core\__('ranks.op') ?></span><?php endif; ?>
        <span class="meta"><?= $isFirst ? __('forum.posted_at') : __('forum.replied_at') ?> <?= e(date('Y-m-d H:i', strtotime($post['created_at']))) ?><br><?= e(time_ago($post['created_at'])) ?></span>
      </div>

      <div class="titem__b">
        <?php if (!empty($post['author_badges'])): ?>
        <div class="badgerow">
          <span class="lbl"><?= \App\Core\__('ui2.ui_347aa47a') ?></span>
          <?php foreach ($post['author_badges'] as $b): ?>
            <img src="<?= e(url('/' . ltrim($b['icon'], '/'))) ?>" alt="<?= e($b['name']) ?>" title="<?= e($b['name'] . '：' . $b['description']) ?>" />
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php // 引用块：若 parent_id 不为空，展示被引用帖子的简短提示 ?>
        <?php if (!empty($post['parent_id']) && $post['parent_id']): ?>
          <div class="quote-block">
            <b><?= \App\Core\__('forum.quote') ?><?= (int)$post['parent_id'] ?></b> ·
            <a href="<?= thread_url($thread) . '?page=1#post-' . (int)$post['parent_id'] ?>"><?= \App\Core\__('forum.view_original') ?></a>
          </div>
        <?php endif; ?>

        <div class="pbody rich-content">
          <?= render_hide_content(sanitize_html((string)$post['body'])) ?>
        </div>

        <?php // 附件列表 ?>
        <?php if (!empty($post['attachments'])): ?>
          <div class="attach-list">
            <?php foreach ($post['attachments'] as $att):
              $attId = (int)$att['id'];
              $isFree = (int)$att['is_free'] === 1;
              $isOwner = $me && ((int)$att['user_id'] === (int)$me['id']);
              $hasPurchased = $me && isset($attachmentPurchased[$attId]);
              $canDownload = $isFree || $isOwner || $canMod || $hasPurchased;
              $priceTextHtml = '';
              $priceTextPlain = '';
              if (!$isFree) {
                if ($att['currency'] === 'iron') {
                  $priceTextHtml = iron((int)$att['price']);
                  $priceTextPlain = (int)$att['price'] . ' ' . __('common.iron');
                } else {
                  $priceTextHtml = money((float)$att['price']);
                  $priceTextPlain = number_format((float)$att['price'], 2) . ' ' . __('common.gold');
                }
              }
            ?>
              <span class="attach-item">
                📎 <?= e($att['filename']) ?>
                <?php if (!$isFree): ?>
                  <span class="attach-price"><?= $priceTextHtml ?></span>
                  <span class="attach-sold small">(<?= \App\Core\__('forum.sold') ?> <?= (int)($att['sales_count'] ?? 0) ?>)</span>
                <?php endif; ?>
                <span class="small muted">(<?= number_format((int)$att['file_size'] / 1024, 1) ?>KB · <?= \App\Core\__('forum.download_count') ?> <?= (int)$att['downloads'] ?> <?= \App\Core\__('forum.times') ?>)</span>
                <?php if ($canDownload): ?>
                  <a href="<?= url('/forums/attachments/' . $attId . '/download') ?>" class="btn-mini download"><?= \App\Core\__('common.download') ?></a>
                <?php elseif ($me && !$isFree): ?>
                  <form method="post" action="<?= url('/forums/attachments/' . $attId . '/purchase') ?>" style="display:inline" onsubmit="return confirm('<?= e(__('forum.confirm_buy_attachment', ['price' => $priceTextPlain])) ?>');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-mini buy"><?= \App\Core\__('common.buy') ?></button>
                  </form>
                <?php endif; ?>
              </span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- 操作按钮 -->
        <div class="pact">
          <?php // 喜欢 ?>
          <?php if ($me): ?>
            <form method="post" action="<?= url('/forums/posts/' . (int)$post['id'] . '/like') ?>">
              <?= csrf_field() ?>
              <button type="submit" class="minibtns <?= !empty($post['liked_by_me']) ? 'liked' : '' ?>" <?= (int)$post['user_id'] === (int)$me['id'] ? 'disabled title="' . e(__('forum.cannot_like_own')) . '"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20s-7-4.4-9-8.5A5 5 0 0 1 12 6a5 5 0 0 1 9 5.5C19 15.6 12 20 12 20Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>
                <?= \App\Core\__('forum.like') ?> (<?= (int)$post['likes'] ?>)
              </button>
            </form>
          <?php else: ?>
            <button type="button" class="minibtns" title="<?= e(__('forum.login_to_like')) ?>" disabled>
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20s-7-4.4-9-8.5A5 5 0 0 1 12 6a5 5 0 0 1 9 5.5C19 15.6 12 20 12 20Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>
              <?= \App\Core\__('forum.like') ?> (<?= (int)$post['likes'] ?>)
            </button>
          <?php endif; ?>

          <?php // 回复 ?>
          <?php if ($me && !$isLocked): ?>
            <button type="button" class="minibtns" onclick="replyPost(<?= (int)$post['id'] ?>, <?= e(json_encode($post['author_name'] ?? '')) ?>)">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.reply') ?>
            </button>
          <?php endif; ?>

          <?php // 举报 ?>
          <?php if ($me && (int)$post['user_id'] !== (int)$me['id']): ?>
            <button type="button" class="minibtns danger" onclick="showReport(<?= (int)$post['id'] ?>)">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 21V4m0 0h11l-1.6 4L16 12H5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.report') ?>
            </button>
          <?php endif; ?>

          <?php // 编辑/删除 ?>
          <?php if ($canEdit): ?>
            <details style="display:inline">
              <summary class="minibtns" style="list-style:none">✎ <?= \App\Core\__('common.edit') ?></summary>
              <form method="post" action="<?= url('/forums/posts/' . (int)$post['id'] . '/edit') ?>" style="margin-top:8px;min-width:300px;background:var(--paper-2);padding:10px;border-radius:10px;" onsubmit="return syncEditorBeforeSubmit(this);">
                <?= csrf_field() ?>
                <textarea name="body" rows="6" required class="edit-textarea-<?= (int)$post['id'] ?>" style="width:100%"><?= e($post['body']) ?></textarea>
                <div style="margin-top:4px">
                  <button type="submit" class="btn-mini"><?= \App\Core\__('common.save') ?></button>
                  <button type="button" class="btn-mini" onclick="initEditor('.edit-textarea-<?= (int)$post['id'] ?>')"><?= \App\Core\__('common.enable_richtext') ?></button>
                </div>
              </form>
            </details>
            <form method="post" action="<?= url('/forums/posts/' . (int)$post['id'] . '/delete') ?>" onsubmit="return confirm('<?= e(__('forum.confirm_delete_post') . ($isFirst ? __('forum.delete_post_warn') : '')) ?>')">
              <?= csrf_field() ?>
              <button type="submit" class="minibtns danger">🗑 <?= \App\Core\__('common.delete') ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php endforeach; endif; ?>

    <?php
      // 分页基础路径（含 slug 的 SEO 友好 URL，相对路径供 pager() 使用）
      $threadSlug = \App\Core\resource_slug_normalize((string)($thread['slug'] ?? ''));
      $threadPagerBase = '/forums/threads/' . ($threadSlug !== '' ? $threadSlug . '.' : '') . (int)$thread['id'];
    ?>
    <?= pager($threadPagerBase, $page, $totalPages) ?>

    <!-- 回复框 -->
    <?php if ($isLocked): ?>
      <section class="pnl reveal" style="margin-top:16px"><p class="muted" style="margin:0"><?= \App\Core\__('forum.thread_locked') ?></p></section>
    <?php elseif ($me): ?>
      <section class="pnl rbox reveal" id="reply-box" style="margin-top:16px">
        <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg> <?= \App\Core\__('forum.reply_topic') ?></h3></div>
        <form method="post" action="<?= url('/forums/threads/' . (int)$thread['id'] . '/reply') ?>" enctype="multipart/form-data" onsubmit="return syncEditorBeforeSubmit(this);">
          <?= csrf_field() ?>
          <input type="hidden" name="parent_id" id="reply-parent-id" value="">
          <div id="quote-preview" style="display:none;background:var(--paper-2);border-left:3px solid var(--brand);padding:6px 10px;margin-bottom:8px;font-size:.83rem;border-radius:0 8px 8px 0;">
            <b><?= \App\Core\__('forum.quote_label') ?></b> <span id="quote-preview-text"></span>
            <button type="button" class="btn-mini" style="float:right" onclick="clearQuote()"><?= \App\Core\__('forum.cancel_quote') ?></button>
          </div>
          <textarea name="body" id="reply-body" placeholder="<?= e(__('forum.reply_placeholder')) ?>" required></textarea>
          <div class="att">
            <label for="reply-attachments" style="display:block;font-size:.79rem;font-weight:600;color:var(--ink-2);margin-bottom:7px"><?= \App\Core\__('forum.attachment_label') ?></label>
            <input type="file" name="attachments[]" multiple id="reply-attachments" onchange="handleReplyAttachmentPricing(this)" />
            <div id="reply-att-pricing-area" style="margin-top:10px"></div>
            <p class="mutedx"><?= \App\Core\__('forum.attachment_desc') ?></p>
          </div>
          <?php if ($captchaRequired ?? false): ?>
          <div class="att">
            <label class="alabel"><?= \App\Core\__('auth.captcha') ?></label>
            <?= App\Core\View::partial('mc_captcha', ['captchaErr' => $err ?? '']) ?>
          </div>
          <?php endif; ?>
          <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
            <button type="submit" class="btn btn--primary"><?= \App\Core\__('forum.post_reply') ?></button>
            <a class="btn btn--ghost" href="<?= url('/forums/boards/' . $thread['board_slug']) ?>"><?= \App\Core\__('forum.back_board') ?></a>
          </div>
        </form>
      </section>
    <?php else: ?>
      <section class="pnl reveal" style="margin-top:16px"><p class="muted" style="margin:0"><a href="<?= url('/login') ?>"><?= \App\Core\__('forum.login_to_reply') ?></a> <?= \App\Core\__('forum.after_can_reply') ?></p></section>
    <?php endif; ?>
  </div>
</section>

<?php // 举报弹窗 ?>
<div id="report-modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:#fff;padding:20px;border-radius:12px;max-width:420px;width:90%;">
    <h3 style="margin:0 0 12px"><?= \App\Core\__('forum.report_thread') ?></h3>
    <form method="post" id="report-form" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="post_id" id="report-post-id" value="">
      <div class="field">
        <label><?= \App\Core\__('forum.report_reason_label') ?></label>
        <textarea name="reason" rows="4" required maxlength="255" placeholder="<?= e(__('forum.report_placeholder')) ?>" style="width:100%;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font:inherit;background:var(--paper);color:var(--ink);outline:none;"></textarea>
      </div>
      <div style="text-align:right">
        <button type="button" class="btn btn--outline btn--sm" onclick="closeReport()"><?= \App\Core\__('editor.cancel') ?></button>
        <button type="submit" class="btn btn--danger btn--sm"><?= \App\Core\__('forum.submit_report') ?></button>
      </div>
    </form>
  </div>
</div>

<!-- 共享 Markdown 导入区域（回复/编辑通用） -->
<div id="md-import-area" style="display:none;position:fixed;bottom:20px;right:20px;z-index:9998;width:560px;max-width:90vw;border:1px solid var(--brand);border-radius:12px;padding:12px;background:var(--card);box-shadow:0 4px 20px rgba(0,0,0,0.15);">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;flex-wrap:wrap;gap:6px">
    <b style="font-size:.83rem"><?= \App\Core\__('editor.md_import') ?></b>
    <span id="md-target-info" class="small muted" style="font-size:11px"></span>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <button type="button" id="md-apply-btn" class="btn btn--primary btn--sm"><?= \App\Core\__('editor.convert_insert') ?></button>
      <button type="button" id="md-replace-btn" class="btn btn--outline btn--sm"><?= \App\Core\__('editor.replace_all') ?></button>
      <label style="display:flex;align-items:center;gap:4px;font-size:12px;cursor:pointer">
        <input type="checkbox" id="md-keep-md" checked> <?= \App\Core\__('editor.keep_md') ?>
      </label>
      <button type="button" id="md-cancel-btn" class="btn btn--ghost btn--sm"><?= \App\Core\__('editor.cancel') ?></button>
    </div>
  </div>
  <textarea id="md-input" rows="10" placeholder="<?= e(__('editor.md_placeholder')) ?>" style="width:100%;font-family:Consolas,monospace;font-size:13px;border:1px solid var(--line);border-radius:10px;padding:11px 13px;background:var(--paper);color:var(--ink);outline:none;resize:vertical"></textarea>
  <p class="small muted" style="margin:4px 0 0"><?= \App\Core\__('editor.md_note') ?></p>
</div>
