<?php
/** 数据库连接配置（实际值来自 .env，由 DB::pdo() 读取） */
return [
    'host' => env('DB_HOST') ?: '127.0.0.1',
    'port' => (int)(env('DB_PORT') ?: 3306),
    'name' => env('DB_NAME') ?: 'forum_db',
    'user' => env('DB_USER') ?: 'root',
    'pass' => env('DB_PASS') ?: '',
    'charset' => env('DB_CHARSET') ?: 'utf8mb4',
];
