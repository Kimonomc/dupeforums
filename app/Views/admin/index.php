<?php /** 管理后台首页 —— heiziyuan admin.html 结构 + PHP 数据绑定 */
use function App\Core\{e, url, csrf_field, money, time_ago};
use App\Core\DB;
use App\Core\View;

$stats = $stats ?? [];
$recentOrders = $recentOrders ?? [];
$recentAudit = $recentAudit ?? [];

// 审计操作 → 图标（照抄 heiziyuan admin.html 的 .vf-fitem__i 图标）
$auditIcons = [
    'moderation_action' => '<path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>',
    'impersonate'       => '<circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>',
    'adjust_balance'    => '<circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.9"/><path d="M12 7v10M9.5 9.5h5M9.5 14.5h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>',
    'approve_resource'  => '<path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>',
];
$auditIconDefault = '<path d="M6 3h9l4 4v14H6V3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 12h7M9 16h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>';



// 分类分布 / 论坛活跃度：只读展示数据（不改控制器）
$catDist = [];
$catMax = 0;
$forumAct = ['threads' => 0, 'posts' => 0, 'boards' => 0, 'views' => 0, 'top' => []];
try {
    $catDist = DB::query(
        "SELECT c.name, COUNT(r.id) AS cnt
         FROM resource_categories c
         LEFT JOIN resources r ON r.category_id=c.id AND r.status='approved' AND r.deleted_at IS NULL
         GROUP BY c.id, c.name
         ORDER BY cnt DESC, c.sort_order, c.id
         LIMIT 3"
    );
    foreach ($catDist as $c) { $catMax = max($catMax, (int)$c['cnt']); }
    $forumAct['threads'] = (int)DB::scalar("SELECT COUNT(*) FROM threads WHERE deleted_at IS NULL");
    $forumAct['posts'] = (int)DB::scalar("SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL");
    $forumAct['boards'] = (int)DB::scalar("SELECT COUNT(*) FROM forum_boards");
    $forumAct['views'] = (int)DB::scalar("SELECT COALESCE(SUM(views),0) FROM threads WHERE deleted_at IS NULL");
    $forumAct['top'] = DB::query(
        "SELECT b.name, COUNT(t.id) AS cnt
         FROM forum_boards b
         LEFT JOIN threads t ON t.board_id=b.id AND t.deleted_at IS NULL
         GROUP BY b.id, b.name
         ORDER BY cnt DESC, b.sort_order, b.id
         LIMIT 4"
    );
} catch (\Throwable $ex) {
    // 展示数据失败不阻塞页面
}
?>
<div class="adm__page">
  <nav class="crumbs2" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/admin') ?>"><?= \App\Core\__('ui2.ui_95509f18') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_8820cffd') ?></span></nav>

  <div class="admhead">
    <div><h1><?= \App\Core\__('ui2.ui_8820cffd') ?></h1><p><?= \App\Core\__('ui2.ui_b7085446') ?></p></div>
    <div class="act">
      <button class="abtn abtn--outline" type="button"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v10M8 10l4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_5c4934b0') ?></button>
      <a class="abtn abtn--ink" href="<?= url('/') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 11 12 4l8 7v9H4v-9Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_a87b9e5e') ?></a>
    </div>
  </div>

  <div class="astats">
    <div class="astat">
      <span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= (int)($stats['users'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_8fcb6d20') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--mint-soft);color:var(--mint)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 21 8v8l-9 5-9-5V8l9-5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3 8l9 5 9-5M12 13v8" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span>
      <b><?= (int)($stats['resources'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_2ff92d84') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= (int)($stats['orders'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_82abf8d1') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.9"/><path d="M12 7v10M9.5 9.5h5M9.5 14.5h5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= money($stats['revenue'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_c9d2eece') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--hot-soft);color:var(--hot)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= (int)($stats['pending'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_1325bd9d') ?></span>
      <?php if ((int)($stats['pending'] ?? 0) > 0): ?><span class="dlt down"><?= \App\Core\__('ui2.ui_79284c44') ?></span><?php endif; ?>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--hot-soft);color:var(--hot)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 21V4M6 5h11l-2 4 2 4H6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <b><?= (int)($stats['moderation_pending'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_0a1f910b') ?></span>
      <?php if ((int)($stats['moderation_pending'] ?? 0) > 0): ?><span class="dlt down"><?= \App\Core\__('ui2.ui_79284c44') ?></span><?php endif; ?>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--brand-soft);color:var(--brand)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= (int)($stats['dmca_pending'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_26116d3c') ?></span>
    </div>
    <div class="astat">
      <span class="ico" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>
      <b><?= (int)($stats['transactions'] ?? 0) ?></b><span><?= \App\Core\__('ui2.ui_0a9fa932') ?></span>
    </div>
  </div>

  <div class="acols">
    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_8bb8b473') ?><span class="cnt"><?= count($recentOrders) ?><?= \App\Core\__('ui2b.0060') ?></span></h3></div>
      <?php if (empty($recentOrders)): ?>
      <div class="acard__b">
        <div class="aempty">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          <h3><?= \App\Core\__('ui2.ui_ce5c8451') ?></h3><p><?= \App\Core\__('ui2.ui_449a595a') ?></p>
        </div>
      </div>
      <?php else: ?>
      <div class="atbl atbl--card">
        <div class="atbl__h vf-ordrow"><span><?= \App\Core\__('ui2.ui_6d5a15aa') ?></span><span><?= \App\Core\__('ui2.ui_fc89b373') ?></span><span><?= \App\Core\__('ui2.ui_cc969ea6') ?></span><span><?= \App\Core\__('ui2.ui_4329d421') ?></span><span><?= \App\Core\__('ui2.ui_4501711c') ?></span></div>
        <?php foreach ($recentOrders as $o): ?>
        <div class="atr vf-ordrow">
          <span class="num">#<?= (int)$o['id'] ?></span>
          <span class="t"><?= e($o['title']) ?></span>
          <span class="d"><?= e($o['buyer_name']) ?></span>
          <span class="num"><?= money($o['amount'] ?? 0) ?></span>
          <span class="num"><?= e(time_ago($o['created_at'])) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="acard__f"><a class="abtn abtn--ghost abtn--sm" href="<?= url('/orders') ?>"><?= \App\Core\__('ui2.ui_663e1ea2') ?></a></div>
      <?php endif; ?>
    </div>

    <div>
      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_cdacb49f') ?></h3></div>
        <div class="acard__b">
          <div class="vf-todo"><span class="vf-todo__b"><?= \App\Core\__('ui2.ui_1325bd9d') ?></span><span class="abadge <?= (int)($stats['pending'] ?? 0) > 0 ? 'abadge--wait' : 'abadge--gray' ?>"><?= (int)($stats['pending'] ?? 0) ?></span><a class="abtn abtn--soft abtn--sm" href="<?= url('/admin/resources') ?>"><?= \App\Core\__('ui2.ui_e37dfbe0') ?></a></div>
          <div class="vf-todo"><span class="vf-todo__b"><?= \App\Core\__('ui2.ui_0a1f910b') ?></span><span class="abadge <?= (int)($stats['moderation_pending'] ?? 0) > 0 ? 'abadge--off' : 'abadge--gray' ?>"><?= (int)($stats['moderation_pending'] ?? 0) ?></span><a class="abtn abtn--soft abtn--sm" href="<?= url('/admin/moderation') ?>"><?= \App\Core\__('ui2.ui_e37dfbe0') ?></a></div>
          <div class="vf-todo"><span class="vf-todo__b"><?= \App\Core\__('ui2.ui_26116d3c') ?></span><span class="abadge <?= (int)($stats['dmca_pending'] ?? 0) > 0 ? 'abadge--wait' : 'abadge--gray' ?>"><?= (int)($stats['dmca_pending'] ?? 0) ?></span><a class="abtn abtn--soft abtn--sm" href="<?= url('/admin/dmca') ?>"><?= \App\Core\__('ui2.ui_e37dfbe0') ?></a></div>
          <div class="vf-todo"><span class="vf-todo__b"><?= \App\Core\__('ui2.ui_5f66ffeb') ?></span><span class="abadge <?= (int)($stats['disputes_open'] ?? 0) > 0 ? 'abadge--wait' : 'abadge--gray' ?>"><?= (int)($stats['disputes_open'] ?? 0) ?></span><a class="abtn abtn--soft abtn--sm" href="<?= url('/admin/disputes') ?>"><?= \App\Core\__('ui2.ui_e37dfbe0') ?></a></div>
        </div>
      </div>

      <div class="acard">
        <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_a880f7a2') ?><span class="cnt"><?= count($recentAudit) ?><?= \App\Core\__('ui2b.0060') ?></span></h3></div>
        <div class="acard__b">
          <?php if (empty($recentAudit)): ?>
          <p style="margin:0;color:var(--dim);font-size:.85rem"><?= \App\Core\__('ui2.ui_2a626be2') ?></p>
          <?php else: ?>
          <div class="vf-feed">
            <?php foreach ($recentAudit as $l): $icon = $auditIcons[$l['action']] ?? $auditIconDefault; ?>
            <div class="vf-fitem">
              <span class="vf-fitem__i"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><?= $icon ?></svg></span>
              <div class="vf-fitem__b"><b><?= e($l['action']) ?></b><p><?= \App\Core\__('ui2b.0165') ?><?= e($l['target_type'] ?? '—') ?> / <?= $l['target_id'] !== null ? '#' . (int)$l['target_id'] : '—' ?><?php if ((string)($l['detail'] ?? '') !== ''): ?> · <?= e($l['detail']) ?><?php endif; ?></p><em><?= \App\Core\__('ui2b.0151') ?><?= e($l['admin_name'] ?? '—') ?> · <?= e(time_ago($l['created_at'])) ?></em></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="acols acols--even" style="margin-top:16px">
    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_ae252624') ?></h3></div>
      <div class="acard__b">
        <?php if (empty($catDist)): ?>
        <p style="margin:0;color:var(--dim);font-size:.85rem"><?= \App\Core\__('ui2.ui_2a68e423') ?></p>
        <?php else: ?>
        <?php foreach ($catDist as $i => $c): ?>
        <div class="vf-bar"><span><?= e($c['name']) ?></span><span class="abar<?= $i === 1 ? ' mint' : ($i === 2 ? ' gold' : '') ?>"><i style="width:<?= $catMax > 0 ? (int)round((int)$c['cnt'] / $catMax * 100) : 0 ?>%"></i></span><b><?= (int)$c['cnt'] ?></b></div>
        <?php endforeach; ?>
        <div class="vf-mini"><span><?= \App\Core\__('ui2b.0181') ?><?= (int)($stats['resources'] ?? 0) ?></span><span><?= \App\Core\__('ui2b.0140') ?><?= (int)($stats['pending'] ?? 0) ?></span></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="acard">
      <div class="acard__h"><h3><?= \App\Core\__('ui2.ui_0a142fff') ?></h3></div>
      <div class="acard__b">
        <div class="vf-g4">
          <div><b><?= (int)$forumAct['threads'] ?></b><span><?= \App\Core\__('ui2.ui_5c18d909') ?></span></div>
          <div><b><?= (int)$forumAct['posts'] ?></b><span><?= \App\Core\__('ui2.ui_87047297') ?></span></div>
          <div><b><?= (int)$forumAct['boards'] ?></b><span><?= \App\Core\__('ui2.ui_b36bbe54') ?></span></div>
          <div><b><?= (int)$forumAct['views'] ?></b><span><?= \App\Core\__('ui2.ui_da1aa040') ?></span></div>
        </div>
        <?php foreach ($forumAct['top'] as $b): ?>
        <div class="vf-brow"><span><?= e($b['name']) ?></span><em><?= (int)$b['cnt'] ?><?= \App\Core\__('ui2b.0033') ?></em></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>