<?php
namespace App\Services;

/**
 * Minecraft 版本服务
 * 统一扁平版本列表（不区分 Java 版 / 基岩版），支持多选
 */
class MinecraftVersionService
{
    /** Minecraft 服务器/模组平台列表 */
    public const PLATFORMS = [
        'spigot'      => 'Spigot',
        'paper'       => 'Paper',
        'purpur'      => 'Purpur',
        'bukkit'      => 'Bukkit',
        'folia'       => 'Folia',
        'forge'       => 'Forge',
        'fabric'      => 'Fabric',
        'neoforge'    => 'NeoForge',
        'quilt'       => 'Quilt',
        'bungeecord'  => 'BungeeCord',
        'velocity'    => 'Velocity',
        'waterfall'   => 'Waterfall',
        'sponge'      => 'Sponge',
        'optifine'    => 'OptiFine',
        'iris'        => 'Iris Shaders',
        'other'       => '其他',
    ];

    /** 统一版本列表（从新到旧，不区分 Java 版 / 基岩版） */
    public const VERSIONS = [
        '26.3', '26.2', '26.1',
        '1.21',
        '1.20.6', '1.20',
        '1.19', '1.18', '1.17', '1.16', '1.15', '1.14',
        '1.13', '1.12', '1.11', '1.10', '1.9', '1.8', '1.7',
    ];

    /** 获取统一扁平版本列表（从新到旧） */
    public static function getVersions(): array
    {
        return self::VERSIONS;
    }

    /**
     * 获取平台选项（key => 中文名）
     */
    public static function getPlatforms(): array
    {
        $p = self::PLATFORMS;
        $p['other'] = \App\Core\__('be.0079');
        return $p;
    }

    /**
     * 获取平台中文名
     */
    public static function platformName(string $key): string
    {
        if ($key === 'other') return \App\Core\__('be.0079');
        return self::PLATFORMS[$key] ?? $key;
    }

    /**
     * 将多选版本数组转为存储字符串（逗号分隔，按统一版本列表顺序排序去重）。
     * 兼容旧签名：第二参数 $edition 已废弃（不再区分 Java/基岩版），传入将被忽略。
     * @param array $versions 选中的版本号数组
     * @param string|null $edition 已废弃，保留仅为兼容旧调用
     */
    public static function encodeVersions(array $versions, ?string $edition = null): string
    {
        $versions = array_filter(array_map('trim', $versions), fn($v) => $v !== '');
        $versions = array_unique($versions);
        if (empty($versions)) return '';

        $order = array_flip(self::VERSIONS);
        usort($versions, function ($a, $b) use ($order) {
            $ia = $order[$a] ?? PHP_INT_MAX;
            $ib = $order[$b] ?? PHP_INT_MAX;
            return $ia <=> $ib;
        });
        return implode(',', $versions);
    }

    /**
     * 将存储字符串解析为数组。
     */
    public static function decodeVersions(?string $str): array
    {
        if (!$str) return [];
        return array_filter(array_map('trim', explode(',', $str)), fn($v) => $v !== '');
    }

    /**
     * 合并版本标签用于显示。
     * 不再按大版本折叠（统一扁平列表），按存储顺序返回，最多 6 个，超出显示 "等 N 项"。
     * 兼容旧签名：第二参数 $edition 已废弃，传入将被忽略。
     *
     * @param string|null $str 存储的版本字符串
     * @param string|null $edition 已废弃，保留仅为兼容旧调用
     * @return array 标签数组
     */
    public static function compactVersions(?string $str, ?string $edition = null): array
    {
        $parts = self::decodeVersions($str);
        if (empty($parts)) return [];
        if (count($parts) > 6) {
            $labels = array_slice($parts, 0, 6);
            $labels[] = \App\Core\__('be.0203') . count($parts) . \App\Core\__('be.0014');
            return $labels;
        }
        return $parts;
    }
}
