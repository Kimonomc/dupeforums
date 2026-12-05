<?php
namespace App\Services;

use App\Core\DB;

/**
 * 一次性下载令牌服务
 *
 * 站内下载入口只负责权限校验，校验通过后签发一次性令牌并跳转到独立下载服务：
 *   https://downloadserver.dupeforums.net/{token}
 *
 * 令牌在下载服务首次启动任务时原子消费，只能使用一次；有效期 10 分钟。
 */
class DownloadTokenService
{
    /** 独立下载服务地址 */
    private const BASE_URL = 'https://downloadserver.dupeforums.net';

    /** 令牌有效期（秒） */
    private const TTL = 600;

    /**
     * 签发下载令牌，返回跳转地址
     */
    public static function create(int $resourceId, ?int $versionId, ?int $userId): string
    {
        $token = bin2hex(random_bytes(24));
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = isset($_SERVER['HTTP_USER_AGENT'])
            ? mb_substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 255)
            : null;

        DB::execute(
            "INSERT INTO download_tokens (token, resource_id, version_id, user_id, ip, user_agent, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL " . self::TTL . " SECOND))",
            [hash('sha256', $token), $resourceId, $versionId, $userId, $ip, $ua]
        );

        return self::BASE_URL . '/' . $token;
    }
}
