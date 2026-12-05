<?php
namespace App\Core;

class View
{
    /** 视图内注册的页面级内联样式（由布局输出到 <head>） */
    private static array $styles = [];

    /** 视图内注册的页面级内联脚本（由布局输出到 </body> 前） */
    private static array $scripts = [];

    public static function render(string $template, array $data = []): string
    {
        $file = __DIR__ . '/../Views/' . $template . '.php';
        if (!is_file($file)) {
            return "<!-- view not found: {$template} -->";
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $out = (string)ob_get_clean();
        return Lang::translateHtml($out);
    }

    /** 渲染 partial（同 render，语义化） */
    public static function partial(string $name, array $data = []): string
    {
        return self::render('partials/' . $name, $data);
    }

    /**
     * 注册页面级内联样式，布局会在 </head> 前输出。
     * 用途：heiziyuan 各页面 <head> 内的页面专属 <style> 原样迁移。
     */
    public static function pushStyle(string $css): void
    {
        self::$styles[] = $css;
    }

    /**
     * 注册页面级内联脚本，布局会在 </body> 前输出。
     * 用途：heiziyuan 各页面尾部的页面专属 <script> 原样迁移。
     */
    public static function pushScript(string $js): void
    {
        self::$scripts[] = $js;
    }


    /**
     * 页面级 CSS 自动加载。
     * 文件位于 public/css/site/pages/<template>.css；模板分隔符转成 __。
     * 例如 disputes/list -> pages/disputes__list.css。
     */
    public static function pageStyle(string $template = ''): string
    {
        $template = trim(str_replace('\\', '/', $template));
        $template = preg_replace('#/+#', '/', $template);
        if ($template === '' || !preg_match('#^[A-Za-z0-9_\-/]+$#', $template)) {
            return '';
        }
        $rel = 'css/site/pages/' . str_replace('/', '__', trim($template, '/')) . '.css';
        $file = dirname(__DIR__, 2) . '/public/' . $rel;
        if (!is_file($file)) {
            return '';
        }
        return '<link rel="stylesheet" href="' . e(asset_ver($rel)) . '">';
    }

    /** 页面级样式汇总 HTML */
    public static function styles(): string
    {
        if (empty(self::$styles)) return '';
        return implode("\n", self::$styles);
    }

    /** 页面级脚本汇总 HTML */
    public static function scripts(): string
    {
        if (empty(self::$scripts)) return '';
        return implode("\n", self::$scripts);
    }
}