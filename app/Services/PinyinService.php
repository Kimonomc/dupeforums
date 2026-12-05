<?php
namespace App\Services;

use Overtrue\Pinyin\Pinyin;

/**
 * 中文转拼音服务（基于 overtrue/pinyin 词库）
 *
 * 主要用于将中文标题转换为 SEO 友好的 URL slug。
 * 词库文件位于 lib/Pinyin/data/，支持多音字识别。
 */
class PinyinService
{
    /** 已转换缓存（同一请求内避免重复加载词库） */
    private static ?Pinyin $instance = null;

    /** 获取 Pinyin 单例（懒加载词库） */
    private static function instance(): Pinyin
    {
        if (self::$instance === null) {
            self::$instance = new Pinyin();
        }
        return self::$instance;
    }

    /**
     * 将字符串转换为 URL slug（SEO 友好）
     *
     * 规则：
     * - 中文字符 → 无声调拼音（如 "我的世界" → "wo-de-shi-jie"）
     * - 英文/数字 → 保留原样并转小写
     * - 标点/特殊字符 → 移除
     * - 多空格/连字符合并为单个连字符
     * - 去除首尾连字符
     *
     * @param string $text 原始文本（可含中文、英文、数字）
     * @return string slug（如 "nekotraps-1.16-save-mobs" 或 "wo-de-shi-jie"）
     */
    public static function slug(string $text): string
    {
        $text = trim($text);
        if ($text === '') return '';

        // 不含中文时直接用 fallbackSlug（保留英文/数字/连字符），
        // 因为 Pinyin::permalink 会去掉纯英文输入中的连字符。
        if (!preg_match('/[\x{4e00}-\x{9fff}]/u', $text)) {
            $result = self::fallbackSlug($text);
        } else {
            // 含中文：使用 Pinyin::permalink 生成 URL slug（自动去标点、无声调、连字符连接）
            try {
                $pinyin = self::instance();
                $result = $pinyin->permalink($text, '-');
            } catch (\Throwable $e) {
                // 词库加载失败等异常时回退到简单规范化
                $result = self::fallbackSlug($text);
            }
        }

        $result = (string)$result;
        // 转小写
        $result = strtolower($result);
        // 合并多个连字符
        $result = preg_replace('/-+/', '-', $result);
        // 去除首尾连字符
        $result = trim($result, '-');
        // 限制长度（避免超长 URL）
        if (mb_strlen($result, 'UTF-8') > 80) {
            $result = mb_substr($result, 0, 80, 'UTF-8');
            // 截断后可能以连字符结尾，再 trim
            $result = trim($result, '-');
        }
        return $result;
    }

    /** 回退方案：不使用词库，仅做基础规范化（移除标点、空格转连字符） */
    private static function fallbackSlug(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[\s_+]+/u', '-', $text);
        $text = preg_replace('/[^\p{L}\p{N}\-]+/u', '', $text);
        return $text;
    }
}
