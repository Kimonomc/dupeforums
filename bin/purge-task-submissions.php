<?php
require __DIR__ . '/../app/Core/autoload.php';
App\Core\App::bootstrap(dirname(__DIR__))->init();
$n = App\Core\DB::execute("DELETE FROM task_submissions WHERE reviewed_at IS NOT NULL AND reviewed_at < DATE_SUB(NOW(), INTERVAL 180 DAY)");
echo "purged=" . $n . PHP_EOL;
