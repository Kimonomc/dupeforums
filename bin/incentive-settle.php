<?php
// 上传激励计划每日结算（systemd timer 03:10 触发；可手动补结算：php incentive-settle.php 2026-12-05）
require __DIR__ . '/../app/Core/autoload.php';
App\Core\App::bootstrap(dirname(__DIR__))->init();
$date = $argv[1] ?? date('Y-m-d', strtotime('-1 day'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    fwrite(STDERR, "bad date: {$date}\n");
    exit(1);
}
$res = App\Services\IncentiveService::settleDay($date);
echo "date={$date} settled={$res['resources']} iron={$res['iron']}" . PHP_EOL;