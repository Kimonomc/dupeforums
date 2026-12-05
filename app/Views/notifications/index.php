<?php /** 通知列表 —— heiziyuan notifications.html 结构 + PHP 数据绑定 */
use App\Core\Auth;
use function App\Core\{e, url, csrf_field, __};

$notifications = $notifications ?? [];
$unreadCount = (int)($unreadCount ?? 0);
$total = count($notifications);

// QQ 绑定卡片芯片样式（tkchip 原在设置页内推送，卡片迁移后此处补充）


// 账户中心导航身份
$currentUser = Auth::user();
$acctId = (int)($currentUser['id'] ?? 0);
$acctName = (string)($currentUser['username'] ?? '');
$acctAvatar = url('/uploads/avatars/default.png');
if (!empty($currentUser['avatar'])) { $acctAvatar = url('/' . ltrim($currentUser['avatar'], '/')); }
$acctMeta = trim((string)($currentUser['level_name'] ?? '')) ?: \App\Core\__('ui2c.0037');

// 邮箱验证：未验证时在列表顶部常驻一条验证通知，验证成功后自动消失
$emailVerified = ($currentUser['email_verified_at'] ?? null) !== null;
$userEmail = (string)($currentUser['email'] ?? '');

// 通知类型 -> 文案
$typeLabels = [
    'new_message'      => __('notification.type_message'),
    'new_sale'         => __('notification.type_new_sale'),
    'new_order'        => __('notification.type_new_order'),
    'order_paid'       => __('notification.type_order_paid'),
    'resource_approved'=> __('notification.type_resource_approved'),
    'resource_rejected'=> __('notification.type_resource_rejected'),
    'resource_auto_rejected'=> __('notification.type_resource_auto_rejected'),
    'upload_blocked'=> __('notification.type_upload_blocked'),
    'new_review'       => __('notification.type_new_review'),
    'new_follow'       => __('notification.type_new_follower'),
    'level_up'         => __('notification.type_level_up'),
    'badge_awarded'    => __('notification.type_badge_earned'),
    'deposit'          => __('notification.type_recharge'),
    'aftersales_created'   => __('notification.type_dispute_apply'),
    'aftersales_countered' => __('notification.type_dispute_counter'),
    'aftersales_resolved'  => __('notification.type_dispute_resolved'),
    'aftersales_withdrawn' => __('notification.type_dispute_withdrawn'),
    'aftersales_escalated' => __('notification.type_dispute_escalated'),
    'resource_new_version' => __('notification.type_new_version'),
    'post_liked'           => __('notification.type_post_liked'),
    'resource_update_request' => __('notification.type_urge_update'),
    'mention'              => __('notification.type_mention'),
    'checkin'              => __('notification.type_checkin'),
    'login_security'       => __('notification.type_login_security'),
    'account_security'     => __('notification.type_account_security'),
    'follow_new_thread'    => __('notification.type_follow_new_thread'),
    'board_new_thread'     => __('notification.type_board_new_thread'),
];

// 类型 -> 图标（沿用 heiziyuan 内联 SVG 风格）
$icons = [
    'coin'   => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>',
    'chat'   => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>',
    'check'  => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    'x'      => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
    'star'   => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8L12 3Z"/></svg>',
    'bell'   => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
    'user'   => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>',
    'shield' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4 6.5v6c0 4.5 3.4 7.6 8 8.5 4.6-.9 8-4 8-8.5v-6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>',
    'trophy' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 4h10v4a5 5 0 0 1-10 0V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8 21h8M12 17v4M7 5H5a2 2 0 0 0 2 4M17 5h2a2 2 0 0 1-2 4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>',
    'badge'  => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="9" r="5" stroke="currentColor" stroke-width="1.9"/><path d="m8.5 13.5-1 6.5 4.5-2.5 4.5 2.5-1-6.5" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>',
    'thumb'  => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 10v10H4V10h3Zm0 0 4-7a2 2 0 0 1 3.8.9V10H20a2 2 0 0 1 2 2.3l-1.2 6A2 2 0 0 1 18.8 20H7" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>',
    'refresh'=> '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 12a8 8 0 0 1 13.7-5.7L20 8M20 4v4h-4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/><path d="M20 12a8 8 0 0 1-13.7 5.7L4 16M4 20v-4h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    'alert'  => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>',
];
$typeIcon = static function (string $type) use ($icons): array {
    return match ($type) {
        'new_order', 'order_paid'                 => ['var(--gold-soft)', 'var(--gold)', $icons['coin']],
        'new_message'                             => ['var(--brand-soft)', 'var(--brand)', $icons['chat']],
        'new_review'                              => ['var(--gold-soft)', 'var(--gold)', $icons['star']],
        'new_follow'                              => ['var(--brand-soft)', 'var(--brand)', $icons['user']],
        'post_liked'                              => ['var(--mint-soft)', 'var(--mint)', $icons['thumb']],
        'resource_approved', 'aftersales_resolved'=> ['var(--mint-soft)', 'var(--mint)', $icons['check']],
        'resource_rejected'                       => ['var(--hot-soft)', 'var(--hot)', $icons['x']],
    'resource_auto_rejected'                  => ['var(--hot-soft)', 'var(--hot)', $icons['x']],
    'upload_blocked'                          => ['var(--hot-soft)', 'var(--hot)', $icons['x']],
        'level_up'                                => ['var(--gold-soft)', 'var(--gold)', $icons['trophy']],
        'badge_awarded'                           => ['var(--gold-soft)', 'var(--gold)', $icons['badge']],
        'deposit'                                 => ['var(--mint-soft)', 'var(--mint)', $icons['coin']],
        'aftersales_escalated'                    => ['var(--hot-soft)', 'var(--hot)', $icons['alert']],
        'aftersales_created'                      => ['var(--iron-soft)', 'var(--iron)', $icons['alert']],
        'aftersales_countered'                    => ['var(--brand-soft)', 'var(--brand)', $icons['chat']],
        'aftersales_withdrawn'                    => ['var(--iron-soft)', 'var(--iron)', $icons['x']],
        'resource_new_version'                    => ['var(--brand-soft)', 'var(--brand)', $icons['refresh']],
        'resource_update_request'                 => ['var(--brand-soft)', 'var(--brand)', $icons['bell']],
        'mention'                                 => ['var(--brand-soft)', 'var(--brand)', $icons['chat']],
        'checkin'                                 => ['var(--mint-soft)', 'var(--mint)', $icons['check']],
        'login_security'                          => ['var(--hot-soft)', 'var(--hot)', $icons['shield']],
        'account_security'                        => ['var(--gold-soft)', 'var(--gold)', $icons['shield']],
        'follow_new_thread'                       => ['var(--brand-soft)', 'var(--brand)', $icons['user']],
        'board_new_thread'                        => ['var(--brand-soft)', 'var(--brand)', $icons['chat']],
        default                                   => ['var(--brand-soft)', 'var(--brand)', $icons['bell']],
    };
};

// 分区：系统类通知（审核 / 等级 / 徽章 / 售后等）与销售互动类通知
$systemTypes = [
    'resource_approved', 'resource_rejected', 'resource_auto_rejected', 'upload_blocked', 'level_up', 'badge_awarded', 'deposit',
    'aftersales_created', 'aftersales_countered', 'aftersales_resolved',
    'aftersales_withdrawn', 'aftersales_escalated', 'resource_new_version',
    'resource_update_request', 'checkin', 'login_security', 'account_security',
];
$activityNotifs = [];
$systemNotifs = [];
foreach ($notifications as $n) {
    if (in_array((string)$n['type'], $systemTypes, true)) {
        $systemNotifs[] = $n;
    } else {
        $activityNotifs[] = $n;
    }
}

// 单条通知渲染（供两处分区复用）
$renderItem = function (array $n) use ($typeLabels, $typeIcon, $acctId): void {
    $type = (string)$n['type'];
    $label = $typeLabels[$type] ?? __('notification.title');
    $data = !empty($n['data']) ? (json_decode((string)$n['data'], true) ?: []) : [];
    $isUnread = ($n['read_at'] === null);
    $icon = $typeIcon($type);

    // 通知类型 -> 对应页面链接
    $rid = (int)($data['resource_id'] ?? 0);
    $tid = (int)($data['thread_id'] ?? 0);
    $did = (int)($data['dispute_id'] ?? 0);
    $link = '';
    switch ($type) {
        case 'new_message':
            if ($tid > 0) $link = url('/messages/' . $tid);
            break;
        case 'new_sale':
            $link = url('/users/' . $acctId . '/sales');
            break;
        case 'new_order':
        case 'order_paid':
            $oid = (int)($data['order_id'] ?? 0);
            $link = $oid > 0 ? url('/orders/' . $oid) : url('/orders');
            break;
        case 'new_review':
            if ($rid > 0) $link = url('/resources/' . $rid) . '#reviews';
            break;
        case 'new_follow':
            $fid = (int)($data['follower_id'] ?? 0);
            if ($fid > 0) $link = url('/profile/' . $fid);
            break;
        case 'resource_approved':
            $link = $rid > 0 ? url('/resources/' . $rid) : url('/my/resources');
            break;
        case 'resource_rejected':
        case 'upload_blocked':
        case 'resource_auto_rejected':
            $link = url('/my/resources');
            break;
        case 'resource_new_version':
            if ($rid > 0) $link = url('/resources/' . $rid);
            break;
        case 'resource_update_request':
            if ($rid > 0) $link = url('/resources/' . $rid . '/update-request');
            break;
        case 'level_up':
            $link = url('/ranks');
            break;
        case 'badge_awarded':
            $link = url('/profile/' . $acctId . '/badges');
            break;
        case 'deposit':
            $link = url('/wallet');
            break;
        case 'checkin':
            $link = url('/checkin');
            break;
        case 'login_security':
        case 'account_security':
            $link = url('/settings');
            break;
        case 'aftersales_created':
        case 'aftersales_countered':
        case 'aftersales_resolved':
        case 'aftersales_withdrawn':
        case 'aftersales_escalated':
            if ($did > 0) $link = url('/disputes/' . $did);
            break;
        case 'post_liked':
        case 'mention':
            if ($tid > 0) {
                $link = url('/forums/threads/' . $tid)
                    . (!empty($data['post_id']) ? '#post-' . (int)$data['post_id'] : '');
            }
            break;
        case 'follow_new_thread':
        case 'board_new_thread':
            if ($tid > 0) $link = url('/forums/threads/' . $tid);
            break;
    }

    $title = $label;
    if (!empty($data['subject'])) { $title .= '：' . $data['subject']; }

    $descParts = [];
    $fromName = (string)($data['from_username'] ?? $data['follower_name'] ?? '');
    if ($fromName !== '') { $descParts[] = __('notification.from') . ' ' . $fromName; }
    if (!empty($data['message'])) {
        $descParts[] = $data['message'];
    } elseif (!empty($data['resource_title'])) {
        $descParts[] = __('notification.resource_label', ['title' => $data['resource_title']]);
    }
    if (isset($data['amount']) && $data['amount'] !== '') {
        $descParts[] = __('notification.amount_label', ['amount' => $data['amount']]);
    }
    if (!empty($data['rating'])) {
        $descParts[] = __('notification.rating_label', ['rating' => (int)$data['rating']]);
    }
    ?>
    <div class="fitem<?= $isUnread ? ' fitem--unread' : '' ?>">
      <span class="fitem__i" style="background:<?= e($icon[0]) ?>;color:<?= e($icon[1]) ?>"><?= $icon[2] ?></span>
      <div class="fitem__b">
        <b><?php if ($link !== ''): ?><a href="<?= e($link) ?>"><?= e($title) ?></a><?php else: ?><?= e($title) ?><?php endif; ?></b>
        <?php if (!empty($descParts)): ?><p><?= e(implode(' · ', $descParts)) ?></p><?php endif; ?>
        <em><?= e(date('Y-m-d H:i', strtotime((string)$n['created_at']))) ?></em>
      </div>
      <div class="fitem__r" style="font-weight:400;display:flex;gap:6px;align-items:center;justify-content:flex-end">
        <?php if ($link !== ''): ?>
        <a href="<?= e($link) ?>" class="btn btn--outline btn--sm"><?= \App\Core\__('notification.view') ?></a>
        <?php endif; ?>
        <?php if ($isUnread): ?>
        <form method="post" action="<?= url('/notifications/' . (int)$n['id'] . '/read') ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--outline btn--sm"><?= \App\Core\__('notification.read') ?></button>
        </form>
        <?php endif; ?>
        <form method="post" action="<?= url('/notifications/' . (int)$n['id'] . '/delete') ?>" onsubmit="return confirm('<?= e(__('notification.confirm_delete')) ?>')">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--danger btn--sm"><?= \App\Core\__('notification.delete') ?></button>
        </form>
      </div>
    </div>
    <?php
};
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= \App\Core\__('notification.title') ?></span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('notification.title') ?><span class="cnt"><?= $unreadCount > 0 ? __('notification.unread_count', ['n' => $unreadCount]) : \App\Core\__('ui2c.0057') . $total . \App\Core\__('ui2c.0021') ?></span></h1>
        <p class="lead"><?= \App\Core\__('ui2.ui_251ca954') ?></p>
      </div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/settings') ?>"><?= \App\Core\__('ui2.ui_2426c6a3') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <aside class="acctnav">
        <div class="acctnav__u">
          <span class="av av--lg" style="padding:0;overflow:hidden;background:none"><img src="<?= e($acctAvatar) ?>" alt="<?= e($acctName) ?>" style="width:100%;height:100%;object-fit:cover" /></span>
          <span><b><?= e($acctName) ?></b><em><?= e($acctMeta) ?></em></span>
        </div>
        <a href="<?= url('/profile/' . $acctId) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6" stroke="currentColor" stroke-width="1.9"/><path d="M5 20c.9-3.4 3.6-5.3 7-5.3s6.1 1.9 7 5.3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_05167277') ?></a>
        <a href="<?= url('/notifications') ?>" class="on"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?= \App\Core\__('ui2b.0185') ?><?php if ($unreadCount > 0): ?><span class="n"><?= $unreadCount ?></span><?php endif; ?></a>
        <a href="<?= url('/messages') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16v11H8l-4 4V5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_b59a4d48') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c37654b2') ?></a>
        <a href="<?= url('/shop') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5v9A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-9M4 9.5h16M9.5 20v-6h5v6" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_61770325') ?></a><a href="<?= url('/orders') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a1 1 0 0 1-1 .8H7.3a1 1 0 0 1-1-.8L5 8Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 8V6.4a3 3 0 0 1 6 0V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_c3cad19c') ?></a>
        <a href="<?= url('/users/' . $acctId . '/sales') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 18V9M9.3 18V5M14.7 18v-6M20 18v-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_4991e142') ?></a>
        <a href="<?= url('/my/resources') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 7.6v8.8L12 21l-8.5-4.6V7.6L12 3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M3.5 7.6 12 12.2l8.5-4.6M12 12.2V21" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 9.6V6.2M10.2 7.9 12 6.2l1.8 1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_dc4df9d7') ?></a>
        <a href="<?= url('/disputes') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4.5 20 19H4l8-14.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10v3.6M12 16.4v.1" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_01849b8e') ?></a>
        <div class="sep"></div>
        <a href="<?= url('/settings') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.9"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2 2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><?= \App\Core\__('ui2.ui_f50fe816') ?></a><a href="<?= url('/dmca') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('profile.dmca_records') ?></a><a href="<?= url('/invite') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.4" r="3.4" stroke="currentColor" stroke-width="1.9"/><path d="M3.5 19c.8-3.1 3.2-4.8 5.5-4.8s4.7 1.7 5.5 4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M18.5 6v6M15.5 9h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('invite.title') ?></a>
      </aside>
      <div>
        <!-- QQ 账号绑定（始终置顶） -->
        <div class="pnl reveal">
          <div class="pnl__h" style="margin-top:0"><h3><?= \App\Core\__('ui2.ui_561a1afc') ?></h3></div>
          <p class="ahint" style="margin:-8px 0 12px"><?= \App\Core\__('ui2.ui_f9629ed8') ?></p>
          <?php if (!empty($currentUser['qq_openid'])): ?>
          <div class="fblock"><div><b><?= \App\Core\__('ui2.ui_0b63bd85') ?></b><span><?= \App\Core\__('ui2.ui_e4d51592') ?></span></div><span class="tkchip" style="background:#e8f5e9;color:#2e7d32"><?= \App\Core\__('ui2.ui_0890be6b') ?></span></div>
          <form method="post" action="<?= url('/settings/qq-unbind') ?>" style="margin-top:12px" onsubmit="return confirm('确定解除当前 QQ 绑定吗？解绑后该 QQ 可重新绑定其他账号，但不会重复发放绑定奖励。');">
            <?= csrf_field() ?>
            <button class="btn btn--ghost btn--sm" type="submit"><?= \App\Core\__('ui2.ui_41aa292c') ?></button>
          </form>
          <?php else: ?>
          <p style="margin:0 0 12px;font-size:.86rem"><a href="<?= url('/forums/threads/qq-bang-ding-shuo-ming-yu-an-quan-ji-zhi-c96910.18') ?>"><?= \App\Core\__('ui2.ui_b1db381b') ?></a></p>
          <div id="qq-bind-area">
            <button class="btn btn--primary" id="qq-bind-btn" type="button"><?= \App\Core\__('ui2.ui_e36a49f6') ?></button>
            <div id="qq-bind-result" style="display:none;margin-top:14px;padding:14px;border:1px dashed var(--line);border-radius:var(--r-lg);background:var(--card)">
              <b style="display:block;margin-bottom:6px"><?= \App\Core\__('ui2.ui_aedf6fcc') ?></b>
              <code id="qq-bind-code" style="font-size:1.3rem;letter-spacing:3px;font-family:var(--font-mono);color:var(--brand);user-select:all;cursor:pointer" title="<?= \App\Core\e(\App\Core\__('ui2.ui_b5f80f7e')) ?>"></code>
              <div id="qq-bind-countdown" style="font-size:.78rem;color:var(--dim);margin-top:4px"></div>
              <p style="margin:10px 0 0;font-size:.82rem;color:var(--dim)"><?= \App\Core\__('ui2.ui_363596fe') ?></p>
              <img src="/images/qq-bind-example.png" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_6eb5db51')) ?>" style="margin-top:12px;width:100%;border-radius:var(--r-md,10px);border:1px solid var(--line);display:block" />
            </div>
          </div>
          <?php endif ?>
        </div>

        <?php if (!$emailVerified): ?>
        <!-- 常驻：邮箱验证通知（验证成功后自动消失） -->
        <div class="pnl reveal" style="border-color:#F0D9A8">
          <div class="pnl__h">
            <h3><?= \App\Core\__('email_verify.page_title') ?></h3>
            <span class="sp"><?= \App\Core\__('email_verify.pending') ?></span>
          </div>
          <div class="feed">
            <div class="fitem fitem--unread">
              <span class="fitem__i" style="background:var(--gold-soft);color:var(--gold)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5" stroke="currentColor" stroke-width="1.9"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
              <div class="fitem__b">
                <b><?= \App\Core\__('email_verify.unverified_title') ?></b>
                <p><?= \App\Core\__('email_verify.unverified_desc', ['email' => $userEmail]) ?></p>
                <em><?= \App\Core\__('email_verify.token_valid', ['hours' => (int)App\Services\EmailVerificationService::TOKEN_TTL_HOURS]) ?></em>
              </div>
              <div class="fitem__r" style="font-weight:400;display:flex;gap:6px;align-items:center;justify-content:flex-end">
                <form method="post" action="<?= url('/email/verify/send') ?>">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn--primary btn--sm"><?= \App\Core\__('email_verify.send') ?></button>
                </form>
              </div>
            </div>
          </div>
          <p style="margin:10px 0 0;font-size:.76rem;color:var(--faint)"><?= \App\Core\__('email_verify.voucher_gate_hint') ?></p>
        </div>
        <?php endif; ?>

        <?php if ($total === 0): ?>
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_6e5ee683') ?></h3><span class="sp"><?= \App\Core\__('ui2.ui_a8b4eaf2') ?></span></div>
          <div class="empty" style="border:0;padding:44px 20px;background:transparent">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="38" height="38"><path d="M18 15v-4a6 6 0 1 0-12 0v4l-1.5 3h15L18 15Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <h3><?= \App\Core\__('notification.no_notifications') ?></h3>
            <p><?= \App\Core\__('ui2.ui_ed41bdd4') ?></p>
          </div>
        </div>

        <?php else: ?>
        <?php if (!empty($activityNotifs)): ?>
        <div class="pnl reveal">
          <div class="pnl__h">
            <h3><?= \App\Core\__('ui2.ui_6e5ee683') ?></h3>
            <span class="sp"><?= \App\Core\__('ui2b.0118') ?><?= $total ?><?= \App\Core\__('ui2b.0060') ?><?= $unreadCount > 0 ? ' · ' . $unreadCount . \App\Core\__('ui2c.0022') : '' ?></span>
            <?php if ($unreadCount > 0): ?>
            <form method="post" action="<?= url('/notifications/read-all') ?>">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--outline btn--sm"><?= \App\Core\__('notification.read_all') ?></button>
            </form>
            <?php endif; ?>
            <form method="post" action="<?= url('/notifications/clear-read') ?>" onsubmit="return confirm('<?= e(__('notification.confirm_clear_read')) ?>')">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--outline btn--sm"><?= \App\Core\__('notification.clear_read') ?></button>
            </form>
          </div>
          <div class="feed">
            <?php foreach ($activityNotifs as $n) { $renderItem($n); } ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($systemNotifs)): ?>
        <div class="pnl reveal">
          <div class="pnl__h">
            <h3><?= \App\Core\__('ui2.ui_1d1028ea') ?></h3>
            <span class="sp"><?= \App\Core\__('ui2b.0118') ?><?= count($systemNotifs) ?><?= \App\Core\__('ui2b.0060') ?></span>
            <?php if (empty($activityNotifs) && $unreadCount > 0): ?>
            <form method="post" action="<?= url('/notifications/read-all') ?>">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--outline btn--sm"><?= \App\Core\__('notification.read_all') ?></button>
            </form>
            <?php endif; ?>
            <?php if (empty($activityNotifs)): ?>
            <form method="post" action="<?= url('/notifications/clear-read') ?>" onsubmit="return confirm('<?= e(__('notification.confirm_clear_read')) ?>')">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--outline btn--sm"><?= \App\Core\__('notification.clear_read') ?></button>
            </form>
            <?php endif; ?>
          </div>
          <div class="feed">
            <?php foreach ($systemNotifs as $n) { $renderItem($n); } ?>
          </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script>
var qqTimer = null;
document.getElementById('qq-bind-btn')?.addEventListener('click', async function(){
  this.disabled = true;
  try {
    const r = await fetch('<?= url('/settings/qq-bind-code') ?>', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'_csrf=<?= \App\Core\Csrf::token() ?>'});
    const d = await r.json();
    if(d.success){
      document.getElementById('qq-bind-result').style.display='block';
      document.getElementById('qq-bind-code').textContent = d.code;
      this.textContent = '重新获取';
      if(qqTimer) clearInterval(qqTimer);
      var remain = d.expires_in || 600;
      function tick(){
        if(remain <= 0){
          clearInterval(qqTimer);
          document.getElementById('qq-bind-countdown').innerHTML = '<span style="color:#e53935">绑定码已过期，请重新获取</span>';
          return;
        }
        var m = Math.floor(remain/60), s = remain%60;
        document.getElementById('qq-bind-countdown').textContent = '有效期 ' + m + ':' + (s<10?'0':'') + s;
        remain--;
      }
      tick();
      qqTimer = setInterval(tick, 1000);
    }
  } catch(e){ alert('获取失败，请重试'); }
  this.disabled = false;
});
document.getElementById('qq-bind-code')?.addEventListener('click', function(){
  var code = this.textContent.trim();
  navigator.clipboard.writeText('绑定' + code).then(()=>{
    var old = this.textContent;
    this.textContent = '已复制!';
    setTimeout(()=>{ this.textContent = old; }, 1200);
  });
});
</script>
