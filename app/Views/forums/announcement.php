<?php /** 官方公告页 —— heiziyuan announcement.html 结构 + PHP 数据绑定
 * 保留：标题、发布/更新时间、浏览量、正文、免费附件下载、管理员编辑入口
 * 去除：用户头像、用户名、等级、金币、徽章、喜欢/回复/举报按钮、回复表单
 */
use App\Core\Auth;
use function App\Core\{__, e, url, csrf_field, sanitize_html, render_hide_content, thread_url};

$thread = $thread ?? null;
$posts = $posts ?? [];
$siblings = $siblings ?? [];
$me = Auth::user();
$canMod = $thread && Auth::isModeratorOf((int)$thread['board_id']);
$attachmentPurchased = $attachmentPurchased ?? [];

// 取首帖（公告类板块每个主题通常只有 1 个首帖）
$firstPost = null;
foreach ($posts as $p) {
    if ((int)$p['is_first'] === 1) { $firstPost = $p; break; }
}
if (!$firstPost && !empty($posts)) { $firstPost = $posts[0]; }
?>
<?php if (!$thread): ?><section class="page"><div class="wrap"><div class="empty"><h3><?= \App\Core\__('forum.thread_not_found') ?></h3></div></div></section><?php return; endif; ?>
<?php if (!$firstPost): ?><section class="page"><div class="wrap"><div class="empty"><h3><?= \App\Core\__('forum.content_not_found') ?></h3></div></div></section><?php return; endif; ?>

<?php
// 上一篇 / 下一篇（按发布时间）
$prevSib = null; $nextSib = null;
$createdTs = strtotime($thread['created_at']);
foreach ($siblings as $s) {
    $ts = strtotime($s['created_at']);
    if ($ts < $createdTs && ($prevSib === null || $ts > strtotime($prevSib['created_at']))) { $prevSib = $s; }
    if ($ts > $createdTs && ($nextSib === null || $ts < strtotime($nextSib['created_at']))) { $nextSib = $s; }
}



ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/tinymce@5.4.2/tinymce.min.js"></script>
<script>
function syncEditorBeforeSubmit(form) {
    if (typeof tinymce === 'undefined') return true;
    tinymce.editors.forEach(function(ed) {
        if (ed.mode && ed.mode.get() !== 'readonly') { ed.save(); }
    });
    var ta = form.querySelector('textarea[name="body"]');
    if (ta && !ta.value.trim()) { alert(<?= json_encode(__('forum.content_required_alert')) ?>); return false; }
    return true;
}
function initEditor(selector) {
    if (typeof tinymce === 'undefined') return;
    tinymce.init({
        selector: selector,
        menubar: 'edit insert view format table tools help',
        plugins: 'lists link image table code wordcount fullscreen preview paste searchreplace codesample',
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | bullist numlist outdent indent | alignleft aligncenter alignright alignjustify | link image table | codesample | removeformat code fullscreen | pastetext',
        paste_data_images: false,
        image_advtab: true,
        image_uploadtab: false,
        content_style: 'body { font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; font-size: 15px; line-height: 1.85; color: #2c3e50; } img { max-width: 100%; height: auto; } h1,h2,h3 { color: #0d47a1; } blockquote { border-left: 4px solid #1565c0; padding: 12px 18px; background: #f5f9ff; }',
        height: 400,
        branding: false,
        promotion: false,
        language: 'zh_CN'
    });
}
// 公告目录：从正文 h2 / h3 自动生成锚点导航
(function() {
    function build() {
        var doc = document.getElementById('vf-doc-body');
        var toc = document.getElementById('vf-toc');
        if (!doc || !toc) return;
        var heads = doc.querySelectorAll('h2, h3');
        var html = '';
        for (var i = 0; i < heads.length; i++) {
            var h = heads[i];
            if (!h.id) { h.id = 'sec-' + (i + 1); }
            var tag = h.tagName.toLowerCase();
            var indent = tag === 'h3' ? 'padding-left:22px;' : '';
            html += '<li><a href="#' + h.id + '" style="' + indent + '">' + h.textContent + '</a></li>';
        }
        toc.innerHTML = html;
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', build);
    } else { build(); }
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
      <a href="<?= url('/forums/boards/' . $thread['board_slug']) ?>"><?= e($thread['board_name'] ?? __('forum.board_label')) ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= e($thread['title']) ?></span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= e($thread['title']) ?></h1>
        <div class="vf-meta">
          <span class="tag tag--plat"><?= \App\Core\__('forum.official_announce') ?></span>
          <?php if ((int)$thread['is_sticky'] === 1): ?><span class="tag tag--soft"><?= \App\Core\__('forum.sticky') ?></span><?php endif; ?>
          <span class="dot">·</span>
          <span><?= \App\Core\__('ui2.ui_f9329de0') ?> <b><?= e($thread['author_name'] ?? 'admin') ?></b></span>
          <span class="dot">·</span>
          <span><?= \App\Core\__('resource.published_at') ?> <?= e(date('Y-m-d H:i', strtotime($thread['created_at']))) ?></span>
          <span class="dot">·</span>
          <span><?= \App\Core\__('forum.last_update') ?> <?= e(date('Y-m-d', strtotime($firstPost['created_at'] ?? $thread['created_at']))) ?></span>
          <span class="dot">·</span>
          <span><?= \App\Core\__('forum.views') ?> <b><?= (int)$thread['views'] ?></b></span>
          <span class="dot">·</span>
          <span><?= \App\Core\__('forum.board_label') ?>「<?= e($thread['board_name'] ?? '') ?>」</span>
        </div>
      </div>
      <div class="act">
        <a class="btn btn--outline" href="<?= url('/forums') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('forum.back_forum') ?></a>
        <a class="btn btn--primary" href="<?= url('/forums/boards/' . $thread['board_slug']) ?>"><?= e($thread['board_name'] ?? __('forum.board_label')) ?></a>
      </div>
    </div>
  </div>

  <div class="wrap">
    <div class="layout">
      <aside class="side">
        <div class="panel reveal">
          <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 6h14M5 12h14M5 18h9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_652c9974') ?></div>
          <ul class="vf-toc" id="vf-toc"></ul>
        </div>

        <?php if (!empty($siblings)): ?>
        <div class="panel reveal">
          <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_22c22df1') ?></div>
          <div class="feed">
            <?php foreach ($siblings as $s): ?>
            <a class="fitem" href="<?= thread_url($s) ?>">
              <span class="fitem__i" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 12h7M9 16h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
              <div class="fitem__b"><b><?= e($s['title']) ?></b><em><?= e(date('Y-m-d H:i', strtotime($s['created_at']))) ?></em></div>
              <div class="vf-fviews"><?= (int)$s['views'] ?><em><?= \App\Core\__('forum.views') ?></em></div>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="panel reveal">
          <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.9"/><path d="M12 8h.01M11 12h1v5h1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_129861f1') ?></div>
          <p style="margin:0 0 14px;font-size:.83rem;color:var(--dim);line-height:1.7"><?= \App\Core\__('ui2.ui_7a487b40') ?></p>
          <a class="btn btn--outline" style="width:100%" href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_36858d58') ?></a>
        </div>
      </aside>

      <div>
        <div class="pnl vf-doc reveal">
          <div class="rich-content" id="vf-doc-body">
            <?= render_hide_content(sanitize_html((string)$firstPost['body'])) ?>
          </div>

          <?php // 免费附件下载（公告类内容附件默认应为免费） ?>
          <?php if (!empty($firstPost['attachments'])): ?>
            <div class="ann-att">
              <?php foreach ($firstPost['attachments'] as $att):
                $attId = (int)$att['id'];
                $isFree = (int)$att['is_free'] === 1;
                $isOwner = $me && ((int)$att['user_id'] === (int)$me['id']);
                $hasPurchased = $me && isset($attachmentPurchased[$attId]);
                $canDownload = $isFree || $isOwner || $canMod || $hasPurchased;
              ?>
                <?php if ($canDownload): ?>
                  <span class="attach-item">
                    📎 <?= e($att['filename']) ?>
                    <span class="small muted">(<?= number_format((int)$att['file_size'] / 1024, 1) ?>KB)</span>
                    <a href="<?= url('/forums/attachments/' . $attId . '/download') ?>" class="btn-mini"><?= \App\Core\__('common.download') ?></a>
                  </span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php // 管理员/版主：编辑/锁定/置顶/删除入口 ?>
          <?php if ($canMod): ?>
          <div class="ann-acts">
            <details style="display:inline">
              <summary class="btn-mini" style="cursor:pointer;list-style:none;display:inline-block">✎ <?= \App\Core\__('forum.edit_content') ?></summary>
              <form method="post" action="<?= url('/forums/posts/' . (int)$firstPost['id'] . '/edit') ?>" style="margin-top:10px;background:var(--paper-2);padding:12px;border-radius:10px;text-align:left;display:block;" onsubmit="return syncEditorBeforeSubmit(this);">
                <?= csrf_field() ?>
                <textarea name="body" rows="10" required class="edit-textarea-<?= (int)$firstPost['id'] ?>" style="width:100%;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font:inherit;background:var(--card);color:var(--ink);outline:none;"><?= e($firstPost['body']) ?></textarea>
                <div style="margin-top:6px;text-align:right">
                  <button type="submit" class="btn-mini"><?= \App\Core\__('common.save') ?></button>
                  <button type="button" class="btn-mini" onclick="initEditor('.edit-textarea-<?= (int)$firstPost['id'] ?>')"><?= \App\Core\__('common.enable_richtext') ?></button>
                </div>
              </form>
            </details>
            <form method="post" action="<?= url('/forums/threads/' . (int)$thread['id'] . '/lock') ?>">
              <?= csrf_field() ?>
              <button type="submit" class="btn-mini"><?= (int)$thread['is_locked'] === 1 ? '🔓 ' . __('forum.unlock') : '🔒 ' . __('forum.lock') ?></button>
            </form>
            <form method="post" action="<?= url('/forums/threads/' . (int)$thread['id'] . '/sticky') ?>">
              <?= csrf_field() ?>
              <button type="submit" class="btn-mini"><?= (int)$thread['is_sticky'] === 1 ? __('forum.unsticky') : '📌 ' . __('forum.sticky') ?></button>
            </form>
            <form method="post" action="<?= url('/forums/posts/' . (int)$firstPost['id'] . '/delete') ?>" onsubmit="return confirm('<?= e(__('forum.confirm_delete_announce')) ?>')">
              <?= csrf_field() ?>
              <button type="submit" class="btn-mini danger">🗑 <?= \App\Core\__('common.delete') ?></button>
            </form>
          </div>
          <?php endif; ?>
        </div>

        <?php if ($prevSib || $nextSib): ?>
        <div class="vf-pn reveal">
          <?php if ($prevSib): ?>
            <a class="btn btn--outline btn--sm" href="<?= thread_url($prevSib) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="14" height="14"><path d="M15 6 9 12l6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2b.0106') ?><?= e($prevSib['title']) ?></a>
          <?php else: ?><span></span><?php endif; ?>
          <?php if ($nextSib): ?>
            <a class="btn btn--outline btn--sm" href="<?= thread_url($nextSib) ?>"><?= \App\Core\__('ui2b.0108') ?><?= e($nextSib['title']) ?><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="14" height="14"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
          <?php else: ?><span></span><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>