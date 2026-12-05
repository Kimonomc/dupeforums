<?php
/** 全局配置常量 */
return [
    'app_name' => env('APP_NAME') ?: 'DupeForums',
    'app_url' => env('APP_URL') ?: 'https://dupeforums.net',
    'debug' => env('APP_DEBUG') === 'true',
    'platform_fee_rate' => (float)(env('PLATFORM_FEE_RATE') ?: 0.10),
    'max_upload_size' => (int)(env('MAX_UPLOAD_SIZE') ?: 209715200),
    'upload_allowed_archive' => ['zip', 'rar', '7z', 'gz', 'tar'],
    'upload_allowed_image' => ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'],
    'per_page' => 20,
];
