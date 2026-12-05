<?php
declare(strict_types=1);

namespace App\Services;

/**
 * 主站 → authserver 的内部调用客户端。
 * 只走 127.0.0.1 回环端口；X-Auth-Key 共享密钥；真实用户 IP/UA 透传。
 */
final class AuthServerClient
{
    public static function post(string $path, array $data, int $timeout = 30): array
    {
        [$status, $body] = self::request($path, $data, $timeout);
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'code' => 'auth_unavailable', 'status' => 503, 'errors' => []];
        }
        $decoded['_status'] = $status;
        return $decoded;
    }

    public static function postRaw(string $path, array $data, int $timeout = 30): array
    {
        return self::request($path, $data, $timeout);
    }

    private static function request(string $path, array $data, int $timeout): array
    {
        $base = rtrim((string)(env('AUTH_SERVER_URL') ?: 'http://127.0.0.1:8081'), '/');
        $key = (string)(env('AUTH_SERVER_KEY') ?: '');
        if ($key === '') {
            return [503, json_encode(['ok' => false, 'error' => 'auth_not_configured'], JSON_UNESCAPED_UNICODE)];
        }

        $headers = [
            'Content-Type: application/json',
            'X-Auth-Key: ' . $key,
            'X-Client-IP: ' . IpLocationService::clientIp(),
            'X-Captcha-Uid: ' . substr(preg_replace('/[^a-f0-9]/', '', (string)($_COOKIE['df_captcha_uid'] ?? '')), 0, 32),
        ];

        $ch = curl_init($base . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => max(5, $timeout),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'DupeForums/1.0'), 0, 255),
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $status === 0) {
            error_log('[authserver-client] ' . $path . ' ' . $err);
            return [503, json_encode(['ok' => false, 'code' => 'auth_unavailable', 'errors' => []], JSON_UNESCAPED_UNICODE)];
        }
        return [$status, (string)$body];
    }
}
