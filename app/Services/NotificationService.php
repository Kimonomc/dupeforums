<?php
namespace App\Services;

use App\Core\DB;

/**
 * 通知服务：统一发送站内通知。
 */
class NotificationService
{
    /** 给单个用户发送通知 */
    public static function notify(int $userId, string $type, array $data = []): void
    {
        DB::insert(
            "INSERT INTO notifications (user_id, type, data) VALUES (?, ?, ?)",
            [$userId, $type, json_encode($data, JSON_UNESCAPED_UNICODE)]
        );
    }

    /** 给多个用户发送相同通知 */
    public static function notifyMany(array $userIds, string $type, array $data = []): void
    {
        foreach ($userIds as $userId) {
            self::notify((int)$userId, $type, $data);
        }
    }
}
