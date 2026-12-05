<?php
/**
 * Dupe Intelligence —— 站内 AI 助手（悬浮入口 + 开屏动效 + 对话面板）
 *
 * 用法：
 *   <?= View::partial('ai_assistant', ['aiPage' => 'market', 'aiQuery' => $q]) ?>
 *   <?= View::partial('ai_assistant', ['aiPage' => 'profile', 'aiUserId' => $uid, 'aiUserName' => $username]) ?>
 *
 * 样式/脚本用 View::pushStyle / pushScript 按页面注入，只在引入本 partial 的页面加载。
 * 开关：.env 里 AI_ENABLED=0 关闭；AI_ALLOW_GUEST=1 允许未登录访客使用（默认只对登录用户开放）。
 */
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use function App\Core\{__, e, url, asset_ver, csrf_field, login_url};

if ((string)(env('AI_ENABLED') ?: '1') === '0') {
    return;
}

$aiPage   = (string)($aiPage ?? 'default');
$aiUserId = isset($aiUserId) ? (int)$aiUserId : 0;
$aiQuery  = (string)($aiQuery ?? '');
$aiName   = (string)($aiUserName ?? '');

$user    = Auth::user();
$canChat = $user || (string)(env('AI_ALLOW_GUEST') ?: '0') === '1';

View::pushStyle('<link rel="stylesheet" href="' . e(asset_ver('css/site/dupe-intelligence.css')) . '">');
View::pushScript('<script src="' . e(asset_ver('assets/dupe-intelligence.js')) . '"></script>');

// 建议问题：按页面给（文案走语言包，见 lang/{zh,en}.xml 的 ai 分组）
$chips = [];
if ($aiPage === 'market') {
    $chips = [
        __('ai.chip_market_search'),
        __('ai.chip_market_1'),
        __('ai.chip_market_2'),
        __('ai.chip_market_3'),
        __('ai.chip_market_4'),
    ];
} elseif ($aiPage === 'profile') {
    $chips = [
        $aiName !== '' ? __('ai.chip_profile_1', ['name' => $aiName]) : __('ai.chip_profile_2'),
        __('ai.chip_profile_3'),
        __('ai.chip_profile_4'),
    ];
}
$chips = array_values(array_filter($chips, fn($c) => $c !== '' && $c !== null && strpos((string)$c, 'ai.') !== 0));

$cfg = [
    'endpoint' => url('/ai/chat'),
    'csrf'     => Csrf::token(),
    'page'     => $aiPage,
    'userId'   => $aiUserId,
    'query'    => $aiQuery,
    'canChat'  => (bool)$canChat,
    'i18n'     => [
        'thinking'       => __('ai.thinking'),
        'error'          => __('ai.error'),
        'limit'          => __('ai.limit'),
        'login_required' => __('ai.login_required'),
        'see_all'        => __('ai.see_all'),
    ],
];
?>
<div class="di-scope" id="di-assistant" data-config="<?= e(json_encode($cfg, JSON_UNESCAPED_UNICODE)) ?>">

  <!-- 开屏光效：全屏彩色走边光 + 爆闪（原站 AiScreenGlow 的 CSS 分支） -->
  <span id="di-burst" class="di-burst di-burst--lite" aria-hidden="true" hidden></span>
  <div id="di-edge" class="di-edge" aria-hidden="true" hidden><div class="di-edge__spin"></div></div>

  <!-- 悬浮入口：环形彩色描边 + 光晕 + 白底圆按钮（原站 AiGlow） -->
  <div id="di-fab-wrap" class="di-fab-wrap">
    <div class="di-glow">
      <span class="di-halo" aria-hidden="true"></span>
      <span class="di-ring" aria-hidden="true"></span>
      <button id="di-fab" class="di-fab" type="button" title="<?= e(__('ai.assistant')) ?>" aria-label="<?= e(__('ai.assistant')) ?>">
        <span class="di-icon" aria-hidden="true"></span>
      </button>
    </div>
  </div>

  <!-- 对话面板（原站 Transition name="ai-overlay" 的 Teleport 层） -->
  <div id="di-overlay" class="di-overlay" role="dialog" aria-modal="true" aria-label="<?= e(__('ai.brand')) ?>" hidden>
    <div class="di-panel">

      <div class="di-head">
        <span class="di-brand">
          <span class="di-icon di-icon--sm" aria-hidden="true"></span>
          <?= e(__('ai.brand')) ?>
          <small><?= e(__('ai.brand_sub')) ?></small>
        </span>
        <button id="di-close" class="di-close" type="button"><?= e(__('ai.close')) ?> <span class="di-kbd">esc</span></button>
      </div>

      <div id="di-body" class="di-body">
        <?php if ($canChat): ?>
          <div id="di-empty" class="di-empty">
            <h3><?= e(__('ai.title')) ?></h3>
            <?php if ($chips): ?>
              <div class="di-chips">
                <?php foreach ($chips as $c): ?>
                  <button class="di-chip" type="button" data-q="<?= e($c) ?>"><?= e($c) ?></button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="di-gate">
            <span class="di-icon di-icon--lg" aria-hidden="true"></span>
            <p><?= e(__('ai.login_required')) ?></p>
            <a href="<?= e(login_url()) ?>"><?= e(__('ai.go_login')) ?></a>
          </div>
        <?php endif; ?>
      </div>

      <div class="di-foot">
        <?php if ($canChat): ?>
          <form id="di-form" class="di-form" method="post" action="<?= e(url('/ai/chat')) ?>">
            <?= csrf_field() ?>
            <textarea id="di-input" class="di-input" rows="1" maxlength="600" placeholder="<?= e(__('ai.placeholder')) ?>"></textarea>
            <button id="di-send" class="di-send" type="submit"><?= e(__('ai.send')) ?></button>
          </form>
        <?php endif; ?>
        <div class="di-disclaimer"><?= e(__('ai.disclaimer')) ?></div>
      </div>

    </div>
  </div>
</div>
