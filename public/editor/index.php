<?php
/**
 * 站内文件编辑器入口（tinyfilemanager）
 * 复用主站管理员登录；tinyfilemanager 必须在本文件顶层作用域运行，
 * 否则其内部的 global 变量（如 $CONFIG）会取不到值。
 */
require '/var/www/dupeforums_test/app/Core/autoload.php';

App\Core\App::bootstrap('/var/www/dupeforums_test')->init();

if (!\App\Core\Auth::check() || !\App\Core\Auth::isAdmin()) {
    header('Location: /login?redirect=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/editor/'));
    exit;
}

// 确保 tinyfilemanager 生成 https 链接
$_SERVER['HTTPS'] = 'on';
@set_time_limit(300); // 全文搜索可能较慢

require '/var/www/tfm/tinyfilemanager.php';
