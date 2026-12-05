<?php
/**
 * 路由表
 * $router->get(path, 'Controller@method', [Middleware::class, ...]);
 */
use App\Middleware\AdminMiddleware;
use App\Middleware\ApiAuthMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ModMiddleware;

// ===== 首页 =====
$router->get('/', 'HomeController@index');
$router->get('/ranks', 'HomeController@ranks');
// 系统信息页（页脚入口，公开）
$router->get('/system', 'HomeController@system');
// 漏洞赏金范围页（页脚入口，公开）
$router->get('/security', 'HomeController@security');

// ===== 语言切换 =====
$router->get('/lang/{code}', 'LangController@switch');

// ===== SEO 前端输出（sitemap / robots） =====
$router->get('/sitemap.xml', 'SeoController@sitemap');
$router->get('/sitemap-{slug}.xml', 'SeoController@sitemapPage');
$router->get('/robots.txt', 'SeoController@robots');

// ===== 外部链接跳转提示 =====
$router->get('/redirect/go', 'RedirectController@go');
// 确认跳转：GET 为提示页链接（首选，不受 CSP form-action 限制）；POST 兼容历史页面
$router->get('/redirect/confirm', 'RedirectController@confirm');
$router->post('/redirect/confirm', 'RedirectController@confirm');

// ===== 验证码（Minecraft 合成验证码，纯 PHP 实现） =====
$router->get('/captcha/generate', 'CaptchaController@generate');
$router->post('/captcha/verify', 'CaptchaController@verify');

// ===== 认证 =====
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->get('/register/send-code', 'AuthController@sendRegisterCode');
$router->get('/my/resources', 'UserController@myResources', [AuthMiddleware::class]);
$router->get('/shop', 'ShopController@index', [AuthMiddleware::class]);
$router->get('/shop/buy', 'ShopController@confirm', [AuthMiddleware::class]);
$router->post('/shop/buy', 'ShopController@buy', [AuthMiddleware::class]);
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');

// ===== 忘记密码 / 重置密码 =====
$router->get('/forgot-password', 'PasswordResetController@showRequest');
$router->post('/forgot-password', 'PasswordResetController@send');
$router->get('/reset-password/{token}', 'PasswordResetController@showReset');
$router->post('/reset-password', 'PasswordResetController@reset');

// ===== 用户系统 =====
$router->get('/profile/{id}', 'UserController@show');
$router->get('/profile/{id}/edit', 'UserController@edit', [AuthMiddleware::class]);
$router->post('/profile/{id}/edit', 'UserController@update', [AuthMiddleware::class]);
$router->post('/profile/{id}/avatar', 'UserController@uploadAvatar', [AuthMiddleware::class]);
$router->post('/profile/{id}/bg', 'UserController@uploadProfileBg', [AuthMiddleware::class]);
$router->get('/profile/{id}/badges', 'UserController@badges');
$router->get('/settings', 'UserController@settings', [AuthMiddleware::class]);
$router->post('/settings', 'UserController@saveSettings', [AuthMiddleware::class]);
$router->post('/settings/password', 'UserController@changePassword', [AuthMiddleware::class]);
$router->post('/settings/qq-bind-code', 'UserController@qqBindCode', [AuthMiddleware::class]);
$router->post('/settings/qq-unbind', 'UserController@qqUnbind', [AuthMiddleware::class]);
$router->post('/api/qq/bind', 'UserController@qqBindCallback');
$router->post('/api/qq/checkin', 'UserController@qqCheckin');
$router->post('/api/qq/checkout', 'UserController@qqCheckout');
$router->get('/api/qq/resource/{id}', 'UserController@qqResourceInfo');
$router->post('/api/qq/ai-chat', 'AiController@apiChat');
$router->get('/api/qq/search', 'UserController@qqSearch');
$router->post('/users/{id}/follow', 'UserController@follow', [AuthMiddleware::class]);
$router->post('/users/{id}/unfollow', 'UserController@unfollow', [AuthMiddleware::class]);
$router->get('/users/{id}/followers', 'UserController@followers');
$router->get('/users/{id}/following', 'UserController@following');
$router->get('/users/{id}/purchases', 'UserController@purchases', [AuthMiddleware::class]);
$router->get('/users/{id}/sales', 'UserController@sales', [AuthMiddleware::class]);
$router->get('/members', 'UserController@members');
$router->get('/users/{id}/level-progress', 'UserController@levelProgress', [AuthMiddleware::class]);

// ===== 邮箱验证 =====
$router->post('/email/verify/send', 'EmailVerificationController@send', [AuthMiddleware::class]);
$router->get('/email/verify/{token}', 'EmailVerificationController@verify');
$router->post('/email/change', 'EmailVerificationController@change', [AuthMiddleware::class]);

// ===== 邀请好友 / 资源兑换券 =====
$router->get('/invite', 'VoucherController@index', [AuthMiddleware::class]);
$router->post('/invite/redeem-code', 'VoucherController@redeemCode', [AuthMiddleware::class]);

// ===== 签到 / 任务 =====
$router->get('/checkin', 'CheckinController@index', [AuthMiddleware::class]);
$router->post('/checkin', 'CheckinController@checkin', [AuthMiddleware::class]);
$router->get('/tasks', 'TaskController@index', [AuthMiddleware::class]);
$router->post('/tasks/{id}/claim', 'TaskController@claim', [AuthMiddleware::class]);
$router->get('/tasks/third-party', 'TaskController@thirdParty', [AuthMiddleware::class]);
$router->get('/tasks/{id}', 'TaskController@detail', [AuthMiddleware::class]);
$router->get('/tasks/{id}/go', 'TaskController@go', [AuthMiddleware::class]);
$router->post('/tasks/{id}/submit', 'TaskController@submit', [AuthMiddleware::class]);

// ===== 徽章图鉴 =====
$router->get('/badges', 'BadgesController@index');

// ===== 账户升级 =====

// ===== 会员个人主页（公开版）=====
// 「看别人」的入口统一走这里；个人主页 /profile/{id} 仅本人与管理员可访问（他人 302 到此）
$router->get('/member/{id}', 'UserController@memberPublic');
$router->get('/member/{id}/badges', 'UserController@badgesPublic');

// ===== 分类 =====
$router->get('/categories', 'CategoryController@index');
$router->get('/categories/{slug}', 'CategoryController@show');

// ===== 资源 =====
$router->get('/resources', 'ResourceController@index');
$router->get('/resources/create', 'ResourceController@create', [AuthMiddleware::class]);
$router->post('/resources', 'ResourceController@store', [AuthMiddleware::class]);
$router->get('/resources/{id}', 'ResourceController@show');
$router->get('/resources/{id}/edit', 'ResourceController@edit', [AuthMiddleware::class]);
$router->post('/resources/{id}/edit', 'ResourceController@update', [AuthMiddleware::class]);
$router->post('/resources/{id}/delete', 'ResourceController@delete', [AuthMiddleware::class]);
$router->post('/resources/{id}/destroy', 'ResourceController@destroy', [AuthMiddleware::class]);
$router->post('/resources/{id}/republish', 'ResourceController@republish', [AuthMiddleware::class]);
$router->post('/resources/{id}/new-version', 'ResourceController@newVersion', [AuthMiddleware::class]);
$router->post('/resources/upload-image', 'ResourceController@uploadDescriptionImage', [AuthMiddleware::class]);
$router->post('/resources/upload-stage', 'ResourceController@uploadStage', [AuthMiddleware::class]);
$router->get('/resources/{id}/download', 'ResourceController@download', [AuthMiddleware::class]);
$router->get('/resources/{id}/download-version/{versionId}', 'ResourceController@downloadVersion', [AuthMiddleware::class]);
$router->get('/resources/{id}/versions', 'ResourceController@versions');
$router->post('/resources/{id}/versions/reorder', 'ResourceController@reorderVersions', [AuthMiddleware::class]);
$router->post('/resources/{id}/subscribe', 'ResourceController@subscribe', [AuthMiddleware::class]);

// ===== 购买 =====
$router->get('/resources/{id}/buy', 'PurchaseController@confirm', [AuthMiddleware::class]);
$router->post('/resources/{id}/buy', 'PurchaseController@buy', [AuthMiddleware::class]);

// ===== 资源催更 =====
$router->get('/resources/{id}/update-request', 'ResourceController@updateRequestForm', [AuthMiddleware::class]);
$router->post('/resources/{id}/update-request', 'ResourceController@submitUpdateRequest', [AuthMiddleware::class]);

// ===== 评论 =====
$router->post('/resources/{id}/reviews', 'ReviewController@store', [AuthMiddleware::class]);
$router->post('/reviews/{id}/edit', 'ReviewController@update', [AuthMiddleware::class]);
$router->post('/reviews/{id}/delete', 'ReviewController@delete', [AuthMiddleware::class]);
$router->post('/reviews/{id}/reply', 'ReviewController@reply', [AuthMiddleware::class]);

// ===== Dupe Intelligence（站内 AI 助手）=====
// 悬浮入口出现在「个人主页」与「资源市场」；POST 走全局 CSRF 校验（路径不在 /api/* 豁免名单内）
$router->post('/ai/chat', 'AiController@chat');

// ===== 钱包 =====
$router->get('/wallet', 'WalletController@show', [AuthMiddleware::class]);
$router->get('/wallet/gold', 'WalletController@gold', [AuthMiddleware::class]);
$router->get('/wallet/iron', 'WalletController@iron', [AuthMiddleware::class]);
$router->post('/wallet/deposit', 'WalletController@deposit', [AuthMiddleware::class]);
$router->get('/wallet/exchange', 'WalletController@exchangeForm', [AuthMiddleware::class]);
$router->post('/wallet/exchange', 'WalletController@exchange', [AuthMiddleware::class]);
$router->get('/wallet/transactions', 'WalletController@transactions', [AuthMiddleware::class]);
$router->get('/wallet/transactions/export', 'WalletController@exportTransactions', [AuthMiddleware::class]);

// ===== 支付宝充值 =====
$router->get('/wallet/recharge', 'AlipayController@recharge', [AuthMiddleware::class]);
$router->post('/alipay/create', 'AlipayController@create', [AuthMiddleware::class]);
$router->post('/alipay/notify', 'AlipayController@notify');
$router->get('/alipay/return', 'AlipayController@return');
$router->get('/alipay/wap', 'AlipayController@wapPay', [AuthMiddleware::class]);
$router->post('/alipay/status', 'AlipayController@status', [AuthMiddleware::class]);

// ===== 订单 =====
$router->get('/orders', 'OrderController@index', [AuthMiddleware::class]);
$router->get('/orders/{id}', 'OrderController@show', [AuthMiddleware::class]);

// ===== 搜索 =====
$router->get('/search', 'SearchController@index');

// ===== 论坛（阶段5） =====
$router->get('/forums', 'ForumController@index');
$router->get('/forums/boards/{slug}', 'ForumController@board');
$router->post('/forums/boards/{slug}/follow', 'ForumController@followBoard', [AuthMiddleware::class]);
$router->post('/forums/boards/{slug}/unfollow', 'ForumController@unfollowBoard', [AuthMiddleware::class]);
$router->get('/forums/boards/{slug}/new-thread', 'ForumController@createThread', [AuthMiddleware::class]);
$router->post('/forums/boards/{slug}/new-thread', 'ForumController@storeThread', [AuthMiddleware::class]);
$router->get('/forums/threads/{id}', 'ThreadController@show');
$router->post('/forums/threads/{id}/reply', 'ThreadController@reply', [AuthMiddleware::class]);
$router->post('/forums/posts/{id}/edit', 'ThreadController@editPost', [AuthMiddleware::class]);
$router->post('/forums/posts/{id}/delete', 'ThreadController@deletePost', [AuthMiddleware::class]);
$router->post('/forums/posts/{id}/like', 'ThreadController@like', [AuthMiddleware::class]);
$router->post('/forums/posts/{id}/report', 'ThreadController@report', [AuthMiddleware::class]);
$router->get('/forums/attachments/{id}/download', 'ThreadController@downloadAttachment', [AuthMiddleware::class]);
$router->post('/forums/attachments/{id}/purchase', 'ThreadController@purchaseAttachment', [AuthMiddleware::class]);
$router->post('/forums/threads/{id}/sticky', 'ThreadController@sticky', [ModMiddleware::class]);
$router->post('/forums/threads/{id}/lock', 'ThreadController@lock', [ModMiddleware::class]);
$router->post('/forums/threads/{id}/feature', 'ThreadController@feature', [ModMiddleware::class]);

// 版主管理面板
$router->get('/moderator/panel', 'ForumController@moderatorPanel', [AuthMiddleware::class]);

// ===== DMCA（阶段6） =====
$router->get('/resources/{id}/dmca', 'DmcaController@create');
$router->post('/resources/{id}/dmca', 'DmcaController@store');
$router->get('/dmca', 'DmcaController@list');
$router->get('/dmca/{id}', 'DmcaController@show');
$router->get('/dmca/{id}/materials', 'DmcaController@materials');
$router->post('/dmca/{id}/supplements', 'DmcaController@storeSupplement', [AuthMiddleware::class]);

// ===== 售后 =====
$router->get('/purchases/{id}/disputes', 'DisputeController@create', [AuthMiddleware::class]);
$router->post('/purchases/{id}/disputes', 'DisputeController@store', [AuthMiddleware::class]);
$router->get('/disputes', 'DisputeController@list', [AuthMiddleware::class]);
$router->get('/disputes/{id}', 'DisputeController@show', [AuthMiddleware::class]);
$router->post('/disputes/{id}/seller-agree', 'DisputeController@sellerAgree', [AuthMiddleware::class]);
$router->post('/disputes/{id}/seller-counter', 'DisputeController@sellerCounter', [AuthMiddleware::class]);
$router->post('/disputes/{id}/buyer-accept', 'DisputeController@buyerAccept', [AuthMiddleware::class]);
$router->post('/disputes/{id}/buyer-counter', 'DisputeController@buyerCounter', [AuthMiddleware::class]);
$router->post('/disputes/{id}/withdraw', 'DisputeController@withdraw', [AuthMiddleware::class]);
$router->post('/disputes/{id}/escalate', 'DisputeController@escalate', [AuthMiddleware::class]);

// ===== 举报（阶段6） =====
$router->post('/moderation/report', 'ModerationController@report', [AuthMiddleware::class]);

// ===== 通知（阶段7） =====
$router->get('/notifications', 'NotificationController@index', [AuthMiddleware::class]);
$router->post('/notifications/{id}/read', 'NotificationController@read', [AuthMiddleware::class]);
$router->post('/notifications/read-all', 'NotificationController@readAll', [AuthMiddleware::class]);
$router->post('/notifications/{id}/delete', 'NotificationController@delete', [AuthMiddleware::class]);
$router->post('/notifications/clear-read', 'NotificationController@clearRead', [AuthMiddleware::class]);

// ===== 私信（阶段7） =====
$router->get('/messages', 'MessageController@index', [AuthMiddleware::class]);
$router->get('/messages/create', 'MessageController@create', [AuthMiddleware::class]);
$router->post('/messages', 'MessageController@store', [AuthMiddleware::class]);
$router->post('/messages/drafts', 'MessageController@saveDraft', [AuthMiddleware::class]);
$router->post('/messages/drafts/{id}/delete', 'MessageController@deleteDraft', [AuthMiddleware::class]);
$router->get('/messages/{id}', 'MessageController@show', [AuthMiddleware::class]);
$router->post('/messages/{id}/reply', 'MessageController@reply', [AuthMiddleware::class]);
$router->post('/messages/message/{id}/delete', 'MessageController@deleteMessage', [AuthMiddleware::class]);
$router->post('/messages/{id}/leave', 'MessageController@leave', [AuthMiddleware::class]);

// ===== 管理（阶段0-3） =====
$router->get('/admin', 'AdminController@index', [AdminMiddleware::class]);
$router->get('/admin/recharge-codes', 'AdminController@rechargeCodes', [AdminMiddleware::class]);
$router->post('/admin/recharge-codes', 'AdminController@createRechargeCode', [AdminMiddleware::class]);
$router->get('/admin/voucher-codes', 'AdminController@voucherCodes', [AdminMiddleware::class]);
$router->get('/admin/voucher-codes/card', 'AdminController@voucherCardPng', [AdminMiddleware::class]);
$router->post('/admin/voucher-codes', 'AdminController@createVoucherCodes', [AdminMiddleware::class]);
$router->post('/admin/voucher-codes/{id}/toggle', 'AdminController@toggleVoucherCode', [AdminMiddleware::class]);
$router->post('/admin/voucher-codes/{id}/delete', 'AdminController@deleteVoucherCode', [AdminMiddleware::class]);
$router->get('/admin/task-submissions', 'AdminController@taskSubmissions', [AdminMiddleware::class]);
$router->post('/admin/task-submissions/{id}/action', 'AdminController@taskSubmissionAction', [AdminMiddleware::class]);
$router->get('/admin/users', 'AdminController@users', [AdminMiddleware::class]);
$router->post('/admin/users/{id}/role', 'AdminController@setRole', [AdminMiddleware::class]);
$router->post('/admin/users/{id}/balance', 'AdminController@adjustBalance', [AdminMiddleware::class]);
$router->post('/admin/users/{id}/impersonate', 'AdminController@impersonate', [AdminMiddleware::class]);
$router->post('/admin/stop-impersonating', 'AdminController@stopImpersonating', [AuthMiddleware::class]);
$router->get('/admin/resources', 'AdminController@resources', [AdminMiddleware::class]);
$router->post('/admin/resources/{id}/approve', 'AdminController@approveResource', [AdminMiddleware::class]);
$router->post('/admin/resources/{id}/reject', 'AdminController@rejectResource', [AdminMiddleware::class]);

// ===== 管理（阶段5：论坛与公告） =====
$router->get('/admin/forums', 'AdminController@forums', [AdminMiddleware::class]);
$router->post('/admin/forums/create', 'AdminController@createForum', [AdminMiddleware::class]);
$router->post('/admin/forums/{id}/delete', 'AdminController@deleteForum', [AdminMiddleware::class]);
$router->post('/admin/forums/boards/create', 'AdminController@createBoard', [AdminMiddleware::class]);
$router->post('/admin/forums/boards/{id}/delete', 'AdminController@deleteBoard', [AdminMiddleware::class]);
$router->post('/admin/forums/boards/{id}/moderator', 'AdminController@setModerator', [AdminMiddleware::class]);
$router->post('/admin/forums/moderators/{id}/remove', 'AdminController@removeModerator', [AdminMiddleware::class]);
// 论坛轮播图管理
$router->post('/admin/forums/carousels/create', 'AdminController@createCarousel', [AdminMiddleware::class]);
$router->post('/admin/forums/carousels/{id}/update', 'AdminController@updateCarousel', [AdminMiddleware::class]);
$router->post('/admin/forums/carousels/{id}/toggle', 'AdminController@toggleCarousel', [AdminMiddleware::class]);
$router->post('/admin/forums/carousels/{id}/delete', 'AdminController@deleteCarousel', [AdminMiddleware::class]);
$router->get('/admin/announcement', 'AdminController@announcement', [AdminMiddleware::class]);
$router->post('/admin/announcement', 'AdminController@saveAnnouncement', [AdminMiddleware::class]);
$router->post('/admin/announcement/rollback/{id}', 'AdminController@rollbackAnnouncement', [AdminMiddleware::class]);

// ===== 分类管理 =====
$router->get('/admin/categories', 'AdminController@categories', [AdminMiddleware::class]);
$router->post('/admin/categories/create', 'AdminController@createCategory', [AdminMiddleware::class]);
$router->post('/admin/categories/{id}/update', 'AdminController@updateCategory', [AdminMiddleware::class]);
$router->post('/admin/categories/{id}/delete', 'AdminController@deleteCategory', [AdminMiddleware::class]);

// ===== 管理（阶段6：DMCA/争议/审核） =====
$router->get('/admin/dmca', 'ModerationAdminController@dmca', [AdminMiddleware::class]);
$router->get('/admin/dmca/{id}', 'ModerationAdminController@dmcaShow', [AdminMiddleware::class]);
$router->post('/admin/dmca/{id}/action', 'ModerationAdminController@dmcaAction', [AdminMiddleware::class]);
$router->get('/admin/disputes', 'ModerationAdminController@disputes', [AdminMiddleware::class]);
$router->get('/admin/disputes/{id}', 'ModerationAdminController@disputeShow', [AdminMiddleware::class]);
$router->post('/admin/disputes/{id}/resolve', 'ModerationAdminController@disputeResolve', [AdminMiddleware::class]);
$router->get('/admin/moderation', 'ModerationAdminController@moderation', [AdminMiddleware::class]);
$router->post('/admin/moderation/{id}/action', 'ModerationAdminController@moderationAction', [AdminMiddleware::class]);
$router->get('/admin/audit-logs', 'ModerationAdminController@auditLogs', [AdminMiddleware::class]);
$router->get('/admin/audit-logs/export', 'ModerationAdminController@exportAuditLogs', [AdminMiddleware::class]);

// ===== SEO 优化管理 =====
$router->get('/admin/seo', 'AdminController@seo', [AdminMiddleware::class]);
$router->post('/admin/seo/globals', 'AdminController@saveSeoGlobals', [AdminMiddleware::class]);
$router->post('/admin/seo/upsert', 'AdminController@upsertSeoMeta', [AdminMiddleware::class]);
$router->post('/admin/seo/delete/{id}', 'AdminController@deleteSeoMeta', [AdminMiddleware::class]);
$router->post('/admin/seo/ping', 'SeoController@ping', [AdminMiddleware::class]);

// ===== 对外 API（/api/v1/*）=====
// 鉴权：Bearer 令牌；令牌在「个人设置 → API 令牌」生成（POST /settings/api-tokens）
// 公开端点（无需令牌）：GET /api/v1/resources（资源市场列表）
$router->get('/api', 'ApiController@docs');
$router->post('/api/v1/login', 'ApiController@login');
$router->get('/api/v1/resources', 'ApiController@listResources');
$router->get('/api/v1/categories', 'ApiController@categories', [ApiAuthMiddleware::class]);
$router->post('/api/v1/logout', 'ApiController@logout', [ApiAuthMiddleware::class]);
$router->get('/api/v1/me', 'ApiController@me', [ApiAuthMiddleware::class]);
$router->get('/api/v1/resources/{id}', 'ApiController@showResource', [ApiAuthMiddleware::class]);
$router->post('/api/v1/resources', 'ApiController@storeResource', [ApiAuthMiddleware::class]);
$router->post('/api/v1/resources/{id}/delete', 'ApiController@deleteResource', [ApiAuthMiddleware::class]);

// ===== API 令牌管理（个人设置页） =====
$router->post('/settings/api-tokens', 'ApiTokenController@store', [AuthMiddleware::class]);
$router->post('/settings/api-tokens/{id}/revoke', 'ApiTokenController@revoke', [AuthMiddleware::class]);
