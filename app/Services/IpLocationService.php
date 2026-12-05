<?php
namespace App\Services;

/**
 * IP 地理位置服务：通过免费 API 获取客户端所在地。
 * 使用 ip-api.com 免费 HTTP API（无需 key，每分钟 45 次限制）。
 */
class IpLocationService
{
    /**
     * 获取客户端 IP 地址（兼容代理）。
     */
    public static function clientIp(): string
    {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        // 公网直连时 REMOTE_ADDR 才是真实客户端。只有请求来自本机/内网反代时才信任
        // X-Forwarded-For / X-Real-IP，避免客户端伪造中国 IP 头绕过地区限制与限流。
        if (!self::isLocalIp($remote)) {
            return $remote;
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
            return trim($_SERVER['HTTP_X_REAL_IP']);
        }
        return $remote;
    }

    /** 本地/内网 IP（开发环境直接放行，同时作为可信任反代的来源） */
    private static function isLocalIp(string $ip): bool
    {
        if ($ip === '' || $ip === '::1' || str_starts_with($ip, '127.')) return true;
        if (str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) return true;
        if (preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./', $ip)) return true;
        if (str_starts_with($ip, 'fe80:')) return true;
        return false;
    }

    /**
     * 根据 IP 查询所在地（中文）。本地/内网 IP 返回 null。
     * @return array{country:string,countryCode:string,regionName:string,city:string}|null
     */
    private static function fetch(string $ip): ?array
    {
        if (self::isLocalIp($ip)) return null;
        $url = 'http://ip-api.com/json/' . urlencode($ip) . '?lang=zh-CN&fields=status,country,countryCode,regionName,city';
        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $body = @file_get_contents($url, false, $ctx);
        if (!$body) return null;
        $data = json_decode($body, true);
        if (!is_array($data) || ($data['status'] ?? '') !== 'success') return null;
        return [
            'country'     => trim((string)($data['country'] ?? '')),
            'countryCode' => strtoupper(trim((string)($data['countryCode'] ?? ''))),
            'regionName'  => trim((string)($data['regionName'] ?? '')),
            'city'        => trim((string)($data['city'] ?? '')),
        ];
    }

    /**
     * 注册地区检查：仅允许中国大陆（countryCode=CN；港澳台视为非大陆）。
     * 结果缓存：已知结果缓存 24 小时，未知结果缓存 10 分钟，避免频繁调用免费 API。
     * @return array{allowed:bool,known:bool,country:string,country_code:string,local:bool}
     */
    public static function mainlandCheck(string $ip): array
    {
        if (self::isLocalIp($ip)) {
            return ['allowed' => true, 'known' => true, 'country' => '本地网络', 'country_code' => 'LOCAL', 'local' => true];
        }

        $dir = dirname(__DIR__, 2) . '/storage/cache/ip-region';
        $file = $dir . '/' . hash('sha256', $ip) . '.json';
        if (is_file($file)) {
            $cache = json_decode((string)@file_get_contents($file), true);
            if (is_array($cache) && !empty($cache['cached_at']) && isset($cache['result']) && is_array($cache['result'])) {
                $ttl = !empty($cache['known']) ? 86400 : 600;
                if (time() - (int)$cache['cached_at'] < $ttl) {
                    return $cache['result'];
                }
            }
        }

        $data = self::fetch($ip);
        $known = $data !== null && ($data['countryCode'] ?? '') !== '';
        $result = [
            'allowed'      => $known && ($data['countryCode'] ?? '') === 'CN',
            'known'        => $known,
            'country'      => $data['country'] ?? '',
            'country_code' => $data['countryCode'] ?? '',
            'local'        => false,
        ];

        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        @file_put_contents($file, json_encode(['cached_at' => time(), 'known' => $known, 'result' => $result], JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $result;
    }

    /**
     * 根据 IP 查询所在地（城市级）。本地/内网 IP 返回空字符串。
     * @return string 如 "北京" 或 "广东 深圳"
     */
    public static function locate(string $ip): string
    {
        $data = self::fetch($ip);
        if (!$data) return '';
        $parts = array_filter([$data['country'], $data['regionName'], $data['city']]);
        return implode(' ', $parts);
    }

    /**
     * 返回地级市级定位标识，用于"同一地级市不算异地"判定。
     * - 直辖市（城市名=省份名，或城市名含省名）返回城市名，如 "北京"；
     * - 普通地级市返回 "省+市"，如 "广东深圳"；
     * - 城市缺失时退而求其次返回省级名；本地/内网 IP 返回空字符串。
     * @return string
     */
    public static function locateCity(string $ip): string
    {
        $data = self::fetch($ip);
        if (!$data) return '';
        $region = $data['regionName'];
        $city = $data['city'];
        if ($city === '') return $region;                                   // 拿不到城市，退到省级
        if ($region !== '' && $region !== $city && mb_strpos($city, $region) === false) {
            return $region . $city;                                          // 常见：省+市，如 "广东深圳"
        }
        return $city;                                                       // 直辖市 / 城市名已含省名
    }
}
