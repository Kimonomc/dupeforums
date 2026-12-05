<?php
namespace App\Core;

/**
 * 多语言管理类
 *
 * 从 lang/{code}.xml 加载翻译条目，提供 get() 翻译方法。
 * 语言检测优先级：session → cookie →浏览器 Accept-Language → 默认语言。
 * XML 格式：
 *   <language code="zh" name="中文">
 *     <group name="nav">
 *       <item key="home">首页</item>
 *     </group>
 *   </language>
 * 键名格式：group.key，如 nav.home
 */
class Lang
{
    /** 默认语言 */
    private const DEFAULT_LANG = 'zh';

    /** 支持的语言列表 [code => name] */
    private const SUPPORTED = [
        'zh' => '中文',
        'en' => 'English',
    ];

    /** 当前语言代码 */
    private static string $current = '';

    /** 已加载的翻译条目 [lang_code => [key => value]] */
    private static array $cache = [];

    /** lang 目录路径 */
    private static string $langDir = '';

    /**
     * 初始化：检测并设置当前语言。
     * 应在 App::init() 中调用。
     */
    public static function init(string $basePath): void
    {
        self::$langDir = rtrim($basePath, '/') . '/lang';
        self::$current = self::detect();
    }

    /**
     * 检测用户语言。
     * 优先级：query param → session → cookie → Accept-Language → 默认。
     */
    private static function detect(): string
    {
        // 1. Session
        if (!empty($_SESSION['_lang']) && isset(self::SUPPORTED[$_SESSION['_lang']])) {
            return $_SESSION['_lang'];
        }
        // 2. Cookie
        if (!empty($_COOKIE['lang']) && isset(self::SUPPORTED[$_COOKIE['lang']])) {
            return $_COOKIE['lang'];
        }
        // 3. 浏览器 Accept-Language
        $accept = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        if ($accept !== '') {
            foreach (explode(',', $accept) as $part) {
                $code = strtolower(trim(explode(';', $part)[0]));
                // zh-CN, zh-TW, zh → zh
                $code = self::normalizeCode($code);
                if (isset(self::SUPPORTED[$code])) {
                    return $code;
                }
            }
        }
        // 4. 默认
        return self::DEFAULT_LANG;
    }

    /**
     * 将浏览器语言代码规范化为系统支持的语言代码。
     */
    private static function normalizeCode(string $code): string
    {
        $code = strtolower($code);
        if (str_starts_with($code, 'zh')) return 'zh';
        if (str_starts_with($code, 'en')) return 'en';
        return $code;
    }

    /**
     * 切换语言（写入 session + cookie）。
     */
    public static function set(string $code): void
    {
        if (!isset(self::SUPPORTED[$code])) {
            $code = self::DEFAULT_LANG;
        }
        self::$current = $code;
        $_SESSION['_lang'] = $code;
        // cookie 30 天
        setcookie('lang', $code, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
                        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'),
        ]);
    }

    /**
     * 获取当前语言代码。
     */
    public static function current(): string
    {
        return self::$current ?: self::DEFAULT_LANG;
    }

    /**
     * 获取当前语言的显示名称。
     */
    public static function currentName(): string
    {
        return self::SUPPORTED[self::current()] ?? '';
    }

    /**
     * 获取所有支持的语言列表。
     */
    public static function supported(): array
    {
        return self::SUPPORTED;
    }

    /**
     * 获取当前语言的 HTML lang 属性值。
     */
    public static function htmlLang(): string
    {
        return self::current() === 'zh' ? 'zh-CN' : 'en';
    }

    /**
     * 加载指定语言的翻译条目。
     */
    private static function load(string $code): array
    {
        if (isset(self::$cache[$code])) {
            return self::$cache[$code];
        }
        $file = self::$langDir . '/' . $code . '.xml';
        $items = [];
        if (is_file($file)) {
            $xml = @simplexml_load_file($file);
            if ($xml !== false) {
                foreach ($xml->group as $group) {
                    $gName = (string)$group['name'];
                    foreach ($group->item as $item) {
                        $key = $gName . '.' . (string)$item['key'];
                        $items[$key] = (string)$item;
                    }
                }
            }
        }
        self::$cache[$code] = $items;
        return $items;
    }

    /**
     * 翻译条目。
     *
     * @param string $key    条目键名，如 "nav.home"
     * @param array  $params 替换参数，如 ['name' => 'John'] 会替换 {name}
     * @return string 翻译文本，找不到则返回键名
     */
    public static function get(string $key, array $params = []): string
    {
        $items = self::load(self::current());
        $text = $items[$key] ?? null;

        // 当前语言找不到则回退到默认语言
        if ($text === null && self::current() !== self::DEFAULT_LANG) {
            $defaultItems = self::load(self::DEFAULT_LANG);
            $text = $defaultItems[$key] ?? null;
        }

        if ($text === null) {
            return $key;
        }

        // 参数替换
        if ($params) {
            foreach ($params as $k => $v) {
                $text = str_replace('{' . $k . '}', (string)$v, $text);
            }
        }

        return $text;
    }


    /** 导出前端 JS 动态翻译规则。 */
    public static function exportJsPatterns(): array
    {
        $file = self::$langDir . '/en_ui.php';
        if (!is_file($file)) return [];
        $cfg = require $file;
        return $cfg['js_patterns'] ?? [];
    }

    /** 导出英文兜底精确词表（供前端 JS 翻译层使用）。 */
    public static function exportExact(): array
    {
        $file = self::$langDir . '/en_ui.php';
        if (!is_file($file)) return [];
        $cfg = require $file;
        return $cfg['exact'] ?? [];
    }

    /**
     * 对最终 HTML 做英文 UI 兜底翻译。
     * 仅处理当前语言为 en 时的文本节点与常见属性，跳过 script/style/pre/code。
     * 词条来自 lang/en_ui.php，采用 gettext 风格（中文原文作为 msgid）。
     */
    public static function translateHtml(string $html): string
    {
        if (self::current() !== 'en' || $html === '') {
            return $html;
        }
        $file = self::$langDir . '/en_ui.php';
        if (!is_file($file)) {
            return $html;
        }
        /** @var array{exact?:array<string,string>,patterns?:array<int,array{0:string,1:string}>} $cfg */
        $cfg = require $file;
        $exact = $cfg['exact'] ?? [];
        $patterns = $cfg['patterns'] ?? [];

        // 先把脚本/样式/代码块整体替换成占位符，避免误翻代码，也避免用状态机跳过时出现嵌套错位。
        $masks = [];
        $html = preg_replace_callback(
            '#<!--.*?-->|<(script|style|pre|code)\b[^>]*>.*?</\1\s*>#is',
            function ($m) use (&$masks): string {
                $id = "\x1FDFMASK" . count($masks) . "\x1F";
                $masks[$id] = $m[0];
                return $id;
            },
            $html
        );
        if ($html === null) {
            return $html;
        }

        $parts = preg_split('/(<[^>]*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }
        foreach ($parts as $i => $part) {
            if ($part === '') continue;
            if ($part[0] === '<') {
                if (!str_starts_with($part, '</')) {
                    $parts[$i] = self::translateAttrs($part, $exact, $patterns);
                }
                continue;
            }
            $parts[$i] = self::translateText($part, $exact, $patterns);
        }
        $out = implode('', $parts);
        return $masks ? strtr($out, $masks) : $out;
    }

    /** 翻译文本节点，保留首尾空白 */
    private static function translateText(string $text, array $exact, array $patterns): string
    {
        if (!preg_match('/[\x{4e00}-\x{9fff}]/u', $text)) return $text;
        if (!preg_match('/^(\s*)([\s\S]*?)(\s*)$/u', $text, $m)) return $text;
        $lead = $m[1]; $core = $m[2]; $tail = $m[3];
        if ($core === '') return $text;
        $new = self::translateCore($core, $exact, $patterns);
        if ($new === $core) return $text;
        return $lead . htmlspecialchars($new, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $tail;
    }

    /** 翻译 HTML 属性值（aria-label/placeholder/title/alt/value） */
    private static function translateAttrs(string $tag, array $exact, array $patterns): string
    {
        return preg_replace_callback(
            '/(\b(?:aria-label|placeholder|title|alt|value)=)(["\'])([\s\S]*?)\2/i',
            function ($m) use ($exact, $patterns): string {
                $val = $m[3];
                if (!preg_match('/[\x{4e00}-\x{9fff}]/u', $val)) return $m[0];
                $new = self::translateCore(trim($val), $exact, $patterns);
                if ($new === trim($val)) return $m[0];
                return $m[1] . $m[2] . htmlspecialchars($new, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $m[2];
            },
            $tag
        );
    }

    /** 精确词条优先，未命中再跑动态计数规则 */
    private static function translateCore(string $core, array $exact, array $patterns): string
    {
        $plain = str_replace("\xC2\xA0", ' ', $core);
        $prefix = '';
        $lookup = $core;
        // 下拉选项常带 &nbsp;- 前缀（分类树），先剥掉前缀再查词条。
        if (preg_match('/^((?:&nbsp;|\xC2\xA0|\s)*-\s*)(.+)$/us', $core, $m)) {
            $prefix = $m[1];
            $lookup = $m[2];
        }
        // 分类下拉/看板名：名称 (slug) — N resources
        if (preg_match('/^(.+?)\s*\(([a-z0-9_-]+)\)\s*—\s*(\d+)\s+(?:resources|资源)$/u', $core, $m) && isset($exact[trim($m[1])])) {
            return $exact[trim($m[1])] . ' (' . $m[2] . ') — ' . $m[3] . ' resources';
        }
        // 名称 · slug 形式
        if (preg_match('/^(.*?)\s*·\s*([^·]+)$/u', $core, $m) && isset($exact[trim($m[1])])) {
            return $exact[trim($m[1])] . ' · ' . trim($m[2]);
        }
        if (isset($exact[$lookup])) return $prefix . $exact[$lookup];
        if (isset($exact[$plain])) return $exact[$plain];
        foreach ($patterns as $pair) {
            if (!is_array($pair) || count($pair) < 2) continue;
            $next = preg_replace($pair[0], $pair[1], $core);
            if ($next !== null && $next !== $core) return $next;
        }
        return $core;
    }

    /**
     * 获取某个分组的所有条目（用于前端 JS 注入）。
     */
    public static function getGroup(string $groupName): array
    {
        $items = self::load(self::current());
        $result = [];
        $prefix = $groupName . '.';
        foreach ($items as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $shortKey = substr($key, strlen($prefix));
                $result[$shortKey] = $value;
            }
        }
        return $result;
    }
}
