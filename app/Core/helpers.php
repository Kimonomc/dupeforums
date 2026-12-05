<?php
namespace App\Core;

/**
 * 全局辅助函数（在 autoload 后由 App::bootstrap 显式 require）。
 */

/** HTML 转义输出，防 XSS */
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * 多语言翻译函数。
 *
 * @param string $key    条目键名，如 "nav.home"
 * @param array  $params 替换参数，如 ['name' => 'John']
 * @return string 翻译文本
 */
function __(string $key, array $params = []): string {
    return Lang::get($key, $params);
}

/**
 * 生产环境安全的异常处理：日志记录完整错误，给用户显示通用消息。
 * APP_DEBUG=true 时才显示具体异常（便于调试）。
 */
function safe_exception_msg(\Throwable $e, ?string $userMessage = null): string {
    if ($userMessage === null) {
        $userMessage = __('common.operation_failed');
    }
    $logMsg = '[' . date('Y-m-d H:i:s') . '] ' . get_class($e) . ': ' . $e->getMessage()
            . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString();
    error_log($logMsg);
    if (env('APP_DEBUG', false)) {
        return $userMessage . '：' . $e->getMessage();
    }
    return $userMessage;
}

/** 生成站点 URL（拼接到 APP_URL 后，保证可移植） */

/** CDN 静态资源域名（环境变量 CDN_URL 可覆盖，默认 cdn.dupeforums.net） */
function cdn_base(): string {
    $cdn = function_exists('env') ? (env('CDN_URL') ?: 'https://cdn.dupeforums.net') : 'https://cdn.dupeforums.net';
    return rtrim((string)$cdn, '/');
}

/** 判断路径是否为静态资源（媒体/图片/css/js/字体等，走 CDN 通路） */
function is_static_asset(string $path): bool {
    // 仅图片资源走 CDN（png/jpg/jpeg/gif/webp/avif/ico/bmp/apng/svg）；
    // css、js、字体、上传附件(zip/pdf等)、音视频等一律直连源站。
    $p = '/' . ltrim($path, '/');
    return (bool)preg_match('/\.(png|jpe?g|gif|webp|avif|ico|bmp|apng|svg)$/i', $p);
}

function url(string $path = ''): string {
    // 静态资源(媒体/图片/css/js/字体)统一走 CDN 通路，动态路由仍走源站
    if (is_static_asset($path)) {
        $cdn = cdn_base();
        if ($path !== '' && $path[0] !== '/') $path = '/' . $path;
        return $cdn . $path;
    }
    $base = rtrim(env('APP_URL') ?: '', '/');
    // 资源同源：跟随当前访问主机生成 URL，避免从 www/editor 子域名访问时跨域样式被拦截
    if (!empty($_SERVER['HTTP_HOST']) && $base !== '') {
        $parts = parse_url($base);
        if (isset($parts['scheme'], $parts['host'])) {
            $base = $parts['scheme'] . '://' . $_SERVER['HTTP_HOST'] . (isset($parts['path']) ? $parts['path'] : '');
        }
    }
    if ($path !== '' && $path[0] !== '/') {
        $path = '/' . $path;
    }
    return $base . $path;
}


/**
 * 带版本号的本地静态资源 URL。
 * nginx 对 css/js 设了 30 天强缓存（expires 30d），改样式后浏览器不会重新拉取；
 * 这里按文件修改时间追加 ?v=，保证每次改动都能立即生效。
 */
function asset_ver(string $path): string {
    $rel = ltrim($path, '/');
    $file = dirname(__DIR__, 2) . '/public/' . $rel;
    $v = is_file($file) ? (int)filemtime($file) : 0;
    return url('/' . $rel) . ($v > 0 ? '?v=' . $v : '');
}

/**
 * 会员公开主页地址（/member/{id}，可带锚点，如 #resources）。
 * 该页面任何人可访问；「我发布的」等入口统一走这里，个人主页 /profile/{id} 仅本人与管理员可访问。
 */
function member_url($id, string $fragment = ''): string {
    if (is_array($id)) {
        $id = (int)($id['id'] ?? $id['user_id'] ?? 0);
    }
    $url = url('/member/' . (int)$id);
    return $fragment !== '' ? $url . '#' . ltrim($fragment, '#') : $url;
}

/**
 * 资源详情页 URL（SEO 友好格式：/resources/{slug}.{id}）
 *
 * 接受资源数组或 (id, slug) 参数。slug 经规范化后拼到 URL 中，
 * 末尾保留 .id 用于查询，避免 slug 冲突或重命名导致链接失效。
 *
 * @param int|array $id   资源 ID 或资源数组（含 id 和 slug 字段）
 * @param string    $slug 资源 slug（$id 为数组时忽略）
 */
function resource_url($id, string $slug = ''): string {
    if (is_array($id)) {
        $slug = (string)($id['slug'] ?? '');
        $id = (int)($id['id'] ?? 0);
    }
    $slug = resource_slug_normalize($slug);
    return url('/resources/' . ($slug !== '' ? $slug . '.' : '') . (int)$id);
}

/**
 * 从 URL 段（如 "nekotraps-1.16-save-mobs.109"）解析出资源 ID。
 * 兼容纯数字（旧链接 "109"）和 slug.id 格式。返回 0 表示无效。
 */
function resource_id_from_url(string $segment): int {
    $segment = trim($segment);
    if ($segment === '') return 0;
    // 纯数字
    if (ctype_digit($segment)) return (int)$segment;
    // slug.id 格式：取最后一个点之后的部分
    $pos = strrpos($segment, '.');
    if ($pos === false) return 0;
    $idPart = substr($segment, $pos + 1);
    return ctype_digit($idPart) ? (int)$idPart : 0;
}

/**
 * 从 URL 段中提取 slug 部分（用于与资源实际 slug 对比，做 301 重定向）。
 * "nekotraps-1.16-save-mobs.109" → "nekotraps-1.16-save-mobs"
 * "109" → ""（无 slug）
 */
function resource_slug_from_url(string $segment): string {
    $segment = trim($segment);
    if (ctype_digit($segment)) return '';
    $pos = strrpos($segment, '.');
    if ($pos === false) return $segment;
    return substr($segment, 0, $pos);
}

/**
 * 规范化资源 slug：中文转拼音，英文/数字保留，标点移除。
 * 调用 PinyinService（基于 overtrue/pinyin 词库）实现中文 → 无声调拼音。
 */
function resource_slug_normalize(string $slug): string {
    $slug = trim($slug);
    if ($slug === '') return '';
    // 委托给 PinyinService::slug（处理中文转拼音 + 全部规范化）
    return \App\Services\PinyinService::slug($slug);
}

/**
 * 论坛主题详情页 URL（SEO 友好格式：/forums/threads/{slug}.{id}）
 *
 * @param int|array $id   主题 ID 或主题数组（含 id 和 slug 字段）
 * @param string    $slug 主题 slug（$id 为数组时忽略）
 */
function thread_url($id, string $slug = ''): string {
    if (is_array($id)) {
        $slug = (string)($id['slug'] ?? '');
        $id = (int)($id['id'] ?? 0);
    }
    $slug = resource_slug_normalize($slug);
    return url('/forums/threads/' . ($slug !== '' ? $slug . '.' : '') . (int)$id);
}

/**
 * 从 URL 段解析主题 ID（兼容纯数字和 slug.id 格式）。
 * 复用 resource_id_from_url，因为解析逻辑相同。
 */
function thread_id_from_url(string $segment): int {
    return resource_id_from_url($segment);
}

/**
 * 从 URL 段提取 slug 部分（用于与主题实际 slug 对比，做 301 重定向）。
 * 复用 resource_slug_from_url。
 */
function thread_slug_from_url(string $segment): string {
    return resource_slug_from_url($segment);
}

/** 资源 URL（用于静态文件，走 public 根） */
function asset(string $path = ''): string {
    return url('/' . ltrim($path, '/'));
}

/**
 * 分类图标 URL：优先用后台设置的 icon（相对路径或完整 URL），
 * 否则回退到内置 blocks/cat-*.png 映射（默认 cat-misc.png）。
 *
 * @param array|string $cat 分类数组（含 icon / slug 字段）或 slug 字符串
 */
function category_icon_url($cat): string {
    if (is_array($cat)) {
        $icon = trim((string)($cat['icon'] ?? ''));
        $slug = strtolower((string)($cat['slug'] ?? ''));
    } else {
        $icon = '';
        $slug = strtolower((string)$cat);
    }

    if ($icon !== '') {
        if (preg_match('#^(https?:)?//#i', $icon)) return $icon;
        return url('/' . ltrim($icon, '/'));
    }

    $map = [
        'minecraft'          => 'cat-world.png',
        'minecraft-plugins'  => 'cat-plugins.png',
        'minecraft-builds'   => 'cat-builds.png',
        'minecraft-models'   => 'cat-models.png',
        'minecraft-graphics' => 'cat-graphics.png',
        'minecraft-skripts'  => 'cat-skript.png',
        'unaged-content'     => 'cat-misc.png',
    ];
    $file = $map[$slug] ?? 'cat-misc.png';
    return url('/assets/blocks/' . $file);
}

/** 表单 CSRF 隐藏域 */
function csrf_field(): string {
    $token = Csrf::token();
    return '<input type="hidden" name="_csrf" value="' . e($token) . '">';
}

/** 生成超链接 */
function link_to(string $path, string $text, array $attrs = []): string {
    $attrStr = '';
    foreach ($attrs as $k => $v) {
        $attrStr .= ' ' . e($k) . '="' . e($v) . '"';
    }
    return '<a href="' . e(url($path)) . '"' . $attrStr . '>' . e($text) . '</a>';
}

/**
 * 校验「登录后返回」目标：必须是站内路径（以单个 / 开头），防止开放重定向。
 * 不安全或为空时返回站点首页 '/'。
 */
function safe_redirect_target(?string $url): string {
    $url = trim((string)$url);
    if ($url === '' || $url[0] !== '/') return '/';
    // 拒绝协议相对地址 //host 与反斜杠变体 /\host
    if (isset($url[1]) && ($url[1] === '/' || $url[1] === '\\')) return '/';
    // 拒绝控制字符（含换行，防止响应头注入）
    if (preg_match('/[\x00-\x1F\x7F]/', $url)) return '/';
    // 不把「跳回登录页」本身当作目标，避免登录后原地打转
    if (preg_match('#^/login(\?|$)#', $url)) return '/';
    return $url;
}

/**
 * 生成登录页地址，并带上登录后要返回的页面参数。
 * 页面请求（GET）取当前请求 URI；表单提交（POST 等）取来源页（HTTP_REFERER），
 * 因为提交动作无法在登录后重放，回到来源页更符合预期。
 */
function login_url(): string {
    $raw = '';
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $raw = (string)($_SERVER['REQUEST_URI'] ?? '');
    } else {
        $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
        // 仅接受同站来源，避免外站 Referer 带来无意义的目标路径
        $refHost = parse_url($referer, PHP_URL_HOST);
        $refPort = parse_url($referer, PHP_URL_PORT);
        $refAuthority = $refHost !== null && $refHost !== false
            ? $refHost . ($refPort ? ':' . $refPort : '')
            : '';
        if ($referer !== '' && $refAuthority !== '' && $refAuthority === (string)($_SERVER['HTTP_HOST'] ?? '')) {
            $raw = (string)(parse_url($referer, PHP_URL_PATH) ?: '');
            $query = parse_url($referer, PHP_URL_QUERY);
            if ($query !== null && $query !== false && $query !== '') {
                $raw .= '?' . $query;
            }
        }
    }
    $target = safe_redirect_target($raw);
    return '/login' . ($target === '/' ? '' : '?redirect=' . urlencode($target));
}

/** 分页 HTML（heiziyuan .pager 组件：上一页 / 页码窗口 / 下一页） */
function pager(string $base, int $page, int $totalPages): string {
    if ($totalPages <= 1) return '';
    $sep = str_contains($base, '?') ? '&' : '?';
    $link = function (int $p) use ($base, $sep): string {
        return '<a href="' . e(url($base . $sep . 'page=' . $p)) . '">';
    };
    $arrowL = '<svg viewBox="0 0 24 24" fill="none" width="13" height="13"><path d="m14 6-6 6 6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $arrowR = '<svg viewBox="0 0 24 24" fill="none" width="13" height="13"><path d="m10 6 6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    $out = '<nav class="pager" aria-label="分页">';
    if ($page > 1) {
        $out .= $link($page - 1) . $arrowL . '上一页</a>';
    } else {
        $out .= '<span class="off">' . $arrowL . '上一页</span>';
    }

    $start = max(1, $page - 2);
    $end = min($totalPages, $start + 4);
    $start = max(1, $end - 4);

    if ($start > 1) {
        $out .= $link(1) . '1</a>';
        if ($start > 2) $out .= '<span class="gap">…</span>';
    }
    for ($i = $start; $i <= $end; $i++) {
        if ($i === $page) {
            $out .= '<span class="on">' . $i . '</span>';
        } else {
            $out .= $link($i) . $i . '</a>';
        }
    }
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) $out .= '<span class="gap">…</span>';
        $out .= $link($totalPages) . $totalPages . '</a>';
    }

    if ($page < $totalPages) {
        $out .= $link($page + 1) . '下一页' . $arrowR . '</a>';
    } else {
        $out .= '<span class="off">下一页' . $arrowR . '</span>';
    }
    $out .= '</nav>';
    return $out;
}

/** 金额格式化（金锭图标 + 数值） */
function money($amount): string {
    $icon = '<img class="ingot" src="' . e(asset('assets/icons/gold_ingot.png')) . '" alt="' . e(__('common.gold')) . '">';
    return $icon . number_format((float)$amount, 2);
}

/** 渲染徽章图标：若 icon 为图片路径则返回 <img>，否则原样返回文本（兼容 emoji） */
function badge_icon(string $icon, int $size = 32): string {
    if ($icon === '') return '';
    if (preg_match('/\.(png|jpe?g|gif|webp|svg)$/i', $icon)) {
        $src = str_starts_with($icon, 'http') || str_starts_with($icon, '/') ? $icon : asset($icon);
        return '<img class="bdg-img" src="' . e($src) . '" alt="" style="width:' . $size . 'px;height:' . $size . 'px">';
    }
    return e($icon);
}

/** 铁锭金额格式化 */
function iron($amount): string {
    $icon = '<img class="ingot" src="' . e(asset('assets/icons/iron_ingot.png')) . '" alt="' . e(__('common.iron')) . '">';
    return $icon . number_format((float)$amount, 0);
}

/**
 * 根据货币类型格式化价格（统一入口，避免金锭/铁锭混淆）。
 * @param float $amount 金额
 * @param string $currency 货币类型：gold / iron / usd
 * @return string 带图标的金额 HTML
 */
function price(float $amount, string $currency = 'gold'): string {
    if ($currency === 'iron') {
        return iron((int)$amount);
    }
    // gold（含金锭资源）默认
    return money($amount);
}

/** 角色名汉化（角色仅 user/admin） */
function role_label(string $role): string {
    return match($role) {
        'user'      => __('role.user'),
        'admin'     => __('role.admin'),
        'guest'     => __('role.guest'),
        default     => $role,
    };
}

/**
 * 角色铭牌图片 HTML（仅用于全局角色 admin；user 角色请用 level_role_badge_img 按等级显示）
 * 图片可点击跳转到等级与权限说明页。
 * @param string $role 角色标识
 */
function role_badge_img(string $role, int $height = 32): string {
    if ($role !== 'admin') return '';
    $label = role_label($role);
    $path = url('/rank-medals/管理员.png');
    $href = url('/ranks');
    $img = '<img src="' . $path . '" alt="' . e($label) . '" style="height:' . $height . 'px">';
    return '<a class="lvbadge" href="' . $href . '" title="' . e($label) . '说明">' . $img . '</a>';
}

/**
 * 等级铭牌图片 HTML：按 level_number 划分等级档位（2级一档）
 *   1-2 新手 / 3-4 学徒 / 5-6 进阶 / 7-8 专家 / 9+ 大师
 * 图片可点击跳转到等级与权限说明页。
 * @param int|null $levelNumber 等级数值
 */
function level_role_badge_img(?int $levelNumber, int $height = 32): string {
    $lv = $levelNumber ?? 0;
    if ($lv <= 2) { $file = '新手.png'; $label = '新手'; }
    elseif ($lv <= 4) { $file = '学徒.png'; $label = '学徒'; }
    elseif ($lv <= 6) { $file = '进阶.png'; $label = '进阶'; }
    elseif ($lv <= 8) { $file = '专家.png'; $label = '专家'; }
    else { $file = '大师.png'; $label = '大师'; }
    $path = url('/rank-medals/role/' . $file);
    $href = url('/ranks');
    $img = '<img src="' . $path . '" alt="' . e($label) . '" style="height:' . $height . 'px">';
    return '<a class="lvbadge" href="' . $href . '" title="' . e($label) . '说明">' . $img . '</a>';
}


/** 版主铭牌图片 HTML（板块指派版主专用，与全局角色无关；可点击跳转到说明页） */
function mod_badge_img(int $height = 32): string {
    $path = url('/rank-medals/版主.png');
    $href = url('/ranks');
    $img = '<img src="' . $path . '" alt="版主" style="height:' . $height . 'px">';
    return '<a class="lvbadge" href="' . $href . '" title="版主说明">' . $img . '</a>';
}

/** 等级名汉化（兼容数据库中可能残留的英文等级名） */
function level_name_cn(?string $name): string {
    if ($name === null || $name === '') return '';
    return match($name) {
        'Newbie'  => __('level_name.newbie'),
        'Member'  => __('level_name.member'),
        'Active'  => __('level_name.active'),
        'Veteran' => __('level_name.veteran'),
        'Elite'   => __('level_name.elite'),
        default   => $name,
    };
}

/** 等级标签：根据 level_number 生成 Lv.X 文本（用于 alt/title 属性） */
function level_label(?int $levelNumber): string {
    if ($levelNumber === null || $levelNumber <= 0) return 'Lv.1';
    return 'Lv.' . $levelNumber;
}

/** 等级图片文件名（等级超过10级时显示 Lv.10） */
function level_img_file(?int $levelNumber): string {
    $lv = max(1, (int)($levelNumber ?? 1));
    if ($lv > 10) $lv = 10;
    return 'Lv.' . $lv . '.png';
}

/** 等级图片 URL */
function level_img_url(?int $levelNumber): string {
    return url('/rank-medals/lvl/' . level_img_file($levelNumber));
}

/** 等级图片 HTML（可点击跳转到等级说明页，可弹框显示进度） */
function level_badge_html(?int $levelNumber, int $height = 32, ?int $userId = null): string {
    $text = level_label($levelNumber);
    $href = url('/ranks#experience');
    $src = level_img_url($levelNumber);
    $img = '<img src="' . $src . '" alt="' . e($text) . '" title="' . e($text) . '" style="height:' . $height . 'px">';
    if ($userId) {
        return '<span class="lvbadge" data-level-user-id="' . (int)$userId . '" title="' . e($text) . ' - 点击查看进度" style="cursor:pointer">' . $img . '</span>';
    }
    return '<a class="lvbadge" href="' . $href . '" title="' . e($text) . ' - 经验值说明">' . $img . '</a>';
}

/** 等级图片 HTML（纯图片，点击弹框显示进度） */
function level_img(?int $levelNumber, int $height = 32, ?int $userId = null): string {
    $text = level_label($levelNumber);
    $src = level_img_url($levelNumber);
    if ($userId) {
        return '<span class="lvbadge" data-level-user-id="' . (int)$userId . '" title="' . e($text) . ' - 点击查看进度" style="cursor:pointer"><img src="' . $src . '" alt="' . e($text) . '" title="' . e($text) . '" style="height:' . $height . 'px"></span>';
    }
    return '<img class="lvbadge" src="' . $src . '" alt="' . e($text) . '" title="' . e($text) . '" style="height:' . $height . 'px">';
}

/** 截断文本 */
function excerpt(string $text, int $len = 120): string {
    $text = trim(strip_tags($text));
    if (mb_strlen($text) <= $len) return e($text);
    return e(mb_substr($text, 0, $len)) . '...';
}

/**
 * 富文本净化：严格白名单标签 + 属性级协议过滤。
 * 多层防御：strip_tags初步剥离 → 逐标签逐属性审查 → 协议白名单校验。
 */
/**
 * 安全过滤内联 style 属性：只允许白名单 CSS 属性，过滤危险值
 */
function sanitize_style(string $style): string {
    $style = trim($style);
    if ($style === '') return '';

    $allowedProps = [
        'color','background-color','background','font-size','font-weight','font-style',
        'font-family','text-decoration','text-align','text-indent','line-height',
        'letter-spacing','word-spacing','vertical-align','float','clear',
        'margin','margin-top','margin-right','margin-bottom','margin-left',
        'padding','padding-top','padding-right','padding-bottom','padding-left',
        'border','border-top','border-right','border-bottom','border-left',
        'border-radius','border-color','border-style','border-width',
        'width','max-width','min-width','height','max-height','min-height',
        'display','position','overflow','overflow-x','overflow-y',
        'white-space','word-break','word-wrap','list-style-type','list-style',
        'opacity','cursor','visibility'
    ];

    $dangerPatterns = [
        '/expression\s*\(/i',
        '/javascript\s*:/i',
        '/vbscript\s*:/i',
        '/behavior\s*:/i',
        '/url\s*\(/i',
        '/@import/i',
        '/<\s*script/i',
        '/\/\*/',
        '/expression/i'
    ];

    $declarations = preg_split('/;/', $style);
    $safeDeclarations = [];

    foreach ($declarations as $decl) {
        $decl = trim($decl);
        if ($decl === '') continue;

        $parts = explode(':', $decl, 2);
        if (count($parts) !== 2) continue;

        $prop = trim(strtolower($parts[0]));
        $value = trim($parts[1]);

        if (!in_array($prop, $allowedProps, true)) continue;

        $dangerous = false;
        foreach ($dangerPatterns as $pattern) {
            if (preg_match($pattern, $value)) {
                $dangerous = true;
                break;
            }
        }
        if ($dangerous) continue;

        if (strpos($value, 'expression') !== false || strpos($value, 'url(') !== false) {
            continue;
        }

        $safeDeclarations[] = $prop . ': ' . $value;
    }

    return implode('; ', $safeDeclarations);
}

function sanitize_html(string $html): string {
    // 第一层：白名单标签（strip_tags会移除标签但保留内容）
    $allowed = '<p><br><strong><em><b><i><u><s><strike><del><ins><mark><sub><sup><small>'
             . '<h1><h2><h3><h4><h5><h6><blockquote><q><cite><code><pre><kbd><samp><var>'
             . '<ul><ol><li><dl><dt><dd><table><thead><tbody><tfoot><tr><td><th><caption>'
             . '<a><img><figure><figcaption><div><span><hr><video><source><audio>';
    $html = strip_tags($html, $allowed);

    // 解码所有HTML实体以便检测（之后会在属性输出时重新转义）
    // 先 null 字节截断防护
    $html = str_replace("\0", '', $html);

    // 第二层：逐标签审查 —— 移除所有 on* 事件、危险属性，校验 href/src 协议
    // 使用回调处理每个标签，避免正则被编码绕过
    $html = preg_replace_callback('#<([a-zA-Z][a-zA-Z0-9]*)(\s[^>]*)?(/?)>#', function($m) {
        $tag = strtolower($m[1]);
        $attrsStr = $m[2] ?? '';
        $selfClose = $m[3] ?? '';

        // 解析属性：支持 name="value"、name='value'、name=value 三种形式
        $cleanAttrs = [];
        if (trim($attrsStr) !== '') {
            // 匹配属性：名称 + 可选的值
            if (preg_match_all('/([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|(\S+))/u', $attrsStr, $am, PREG_SET_ORDER)) {
                foreach ($am as $a) {
                    $name = strtolower($a[1]);
                    // 值从三个捕获组中取一个（双引号/单引号/无引号）——需 isset 检查避免访问不存在的键
                    $value = (isset($a[2]) && $a[2] !== '') ? $a[2] : ((isset($a[3]) && $a[3] !== '') ? $a[3] : ($a[4] ?? ''));
                    // HTML实体解码值用于检测（null 合并防止 null 参数）
                    $decoded = html_entity_decode($value ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $decoded = preg_replace('/&#x0*0*(9|a|d);/i', '', $decoded); // 去除制表/换行/回车绕过
                    $decoded = trim($decoded);

                    // 拒绝所有 on* 事件属性（onclick/onload/onerror等）
                    if (preg_match('/^on[a-z]/i', $name)) {
                        continue;
                    }
                    // style 属性：白名单过滤，只允许安全的 CSS 属性
                    if ($name === 'style') {
                        $safeStyle = sanitize_style($decoded);
                        if ($safeStyle !== '') {
                            $cleanAttrs[] = 'style="' . e($safeStyle) . '"';
                        }
                        continue;
                    }
                    // 拒绝 formaction/formaction/srcdoc/lowsrc等危险属性
                    if (in_array($name, ['formaction','srcdoc','lowsrc','dynsrc','datafld','dataformatas','datasrc','poster','action','background','ping'], true)) {
                        // poster 对 video 可保留（白名单检查在下面）
                        if (!($tag === 'video' && $name === 'poster')) {
                            continue;
                        }
                    }

                    // 对 URL 类属性做严格协议白名单校验
                    if (in_array($name, ['href','src','poster'], true)) {
                        // 去除控制字符和空白
                        $check = preg_replace('/[\x00-\x20]+/', '', $decoded);
                        $checkLower = strtolower($check);
                        // 去掉BOM和零宽字符
                        $checkLower = preg_replace('/[\x{FEFF}\x{200B}-\x{200D}\x{00AD}]/u', '', $checkLower);

                        // 允许的协议白名单
                        $allowedProto = false;
                        if ($check === '' || $check[0] === '#' || $check[0] === '/' || $check[0] === '?') {
                            $allowedProto = true; // 锚点、相对路径、查询字符串
                        } elseif (preg_match('#^https?://#i', $checkLower)) {
                            $allowedProto = true;
                        } elseif (in_array($name, ['src','poster'], true) && preg_match('#^data:image/(png|jpe?g|gif|webp);#i', $checkLower)) {
                            // img/video poster 允许 data: 但仅限图片 MIME
                            $allowedProto = true;
                        } elseif ($tag === 'a' && preg_match('#^mailto:#i', $checkLower)) {
                            $allowedProto = true;
                        } elseif ($tag === 'a' && preg_match('#^tel:#i', $checkLower)) {
                            $allowedProto = true;
                        }
                        if (!$allowedProto) {
                            continue; // 拒绝危险协议（javascript:/vbscript:/data:text/html等）
                        }

                        // 外部链接跳转提示：href 属性中的 http/https 外部链接转换为跳转链接
                        if ($name === 'href' && $tag === 'a' && preg_match('#^https?://#i', $checkLower)) {
                            $appHost = parse_url(env('APP_URL', ''), PHP_URL_HOST);
                            $targetHost = parse_url($check, PHP_URL_HOST);
                            // 如果域名不是本站，转换为跳转提示链接
                            if ($appHost && $targetHost && $targetHost !== $appHost) {
                                $value = url('/redirect/go?url=' . urlencode($check));
                                $decoded = $check; // 保持原始值用于后续处理
                            }
                        }
                    }

                    // alt/title/class/id/target/rel/width/height/colspan/rowspan 等通用安全属性白名单
                    $safeAttrs = ['href','src','alt','title','class','id','width','height',
                                  'colspan','rowspan','target','rel','type','controls',
                                  'autoplay','loop','muted','preload','media','poster',
                                  'datetime','cite','value','label','dir','lang','role',
                                  'loading','srcset','sizes','crossorigin','data-level'];
                    if (!in_array($name, $safeAttrs, true)) {
                        continue;
                    }
                    // target="_blank" 时自动加 rel="noopener noreferrer"
                    if ($name === 'target' && strtolower($value) === '_blank') {
                        $cleanAttrs[] = 'target="_blank"';
                        $cleanAttrs[] = 'rel="noopener noreferrer"';
                        continue;
                    }
                    // 转义属性值
                    $cleanAttrs[] = $name . '="' . e($value) . '"';
                }
            }
        }

        $attrStr = empty($cleanAttrs) ? '' : ' ' . implode(' ', $cleanAttrs);
        return '<' . $tag . $attrStr . $selfClose . '>';
    }, $html);

    // 第三层：兜底正则——清除残留的事件属性和javascript协议（编码绕过情况）
    $html = preg_replace('#\s+on\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#iu', '', $html);
    $html = preg_replace('#(href|src|poster)\s*=\s*(?:"[^"]*(?:javascript|vbscript|livescript|mocha|data\s*:)[^"]*"|\'[^\']*(?:javascript|vbscript|livescript|mocha|data\s*:)[^\']*\')#iu', '$1="#"', $html);

    return $html;
}

/**
 * 渲染隐藏内容块：根据用户等级判断是否显示，无权限则显示提示。
 * 格式：<div class="hide-content" data-level="2">内容</div>
 * data-level: 0=登录可见, 1=Lv1+, 2=Lv2+, ..., 10=Lv10+
 */
function render_hide_content(string $html): string {
    $user = \App\Core\Auth::user();
    $isLoggedIn = $user !== null;
    $userLevelNumber = 0;

    if ($isLoggedIn) {
        $levelRow = \App\Core\DB::queryOne(
            "SELECT level_number FROM user_levels WHERE id = ?",
            [$user['level_id'] ?? 0]
        );
        $userLevelNumber = $levelRow ? (int)$levelRow['level_number'] : 0;
    }

    $isAdmin = $isLoggedIn && \App\Core\Auth::isAdmin();

    return preg_replace_callback(
        '#<div\s+class="[^"]*hide-content[^"]*"[^>]*data-level="(\d+)"[^>]*>([\s\S]*?)<\/div>#i',
        function($m) use ($isLoggedIn, $userLevelNumber, $isAdmin) {
            $requiredLevel = (int)$m[1];
            $content = $m[2];

            if ($isAdmin) {
                return '<div class="hide-content hide-visible"><div class="hide-admin-badge">👁 ' . __('hide.admin_visible', ['level' => max(1, $requiredLevel)]) . '</div>' . $content . '</div>';
            }

            if ($requiredLevel === 0) {
                if ($isLoggedIn) {
                    return '<div class="hide-content hide-visible">' . $content . '</div>';
                }
                return render_hide_tip(0, __('hide.login_to_view'));
            }

            if ($userLevelNumber >= $requiredLevel) {
                return '<div class="hide-content hide-visible">' . $content . '</div>';
            }

            return render_hide_tip($requiredLevel, __('hide.level_required', ['level' => $requiredLevel]));
        },
        $html
    );
}

function render_hide_tip(int $level, string $message): string {
    $loginUrl = url('/login');
    $levelText = $level > 0 ? 'Lv.' . $level . '+' : __('user.login');
    return '<div class="hide-content hide-locked">'
         . '<div class="hide-lock-icon">🔒</div>'
         . '<div class="hide-lock-title">' . e($message) . '</div>'
         . '<div class="hide-lock-desc">'
         . ($level > 0
             ? __('hide.level_insufficient')
             : __('hide.login_to_view_desc'))
         . '</div>'
         . '<div class="hide-lock-actions">'
         . ($level > 0
             ? '<a href="' . url('/ranks') . '" class="hide-lock-btn">' . e(__('hide.view_level_rules')) . '</a>'
             : '<a href="' . $loginUrl . '" class="hide-lock-btn">' . e(__('hide.login_now')) . '</a>')
         . '</div>'
         . '</div>';
}

/** 时间友好显示 */
function time_ago(string $datetime): string {
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60) return __('time.just_now');
    if ($diff < 3600) return __('time.minutes_ago', ['n' => floor($diff/60)]);
    if ($diff < 86400) return __('time.hours_ago', ['n' => floor($diff/3600)]);
    if ($diff < 2592000) return __('time.days_ago', ['n' => floor($diff/86400)]);
    return date('Y-m-d', $ts);
}


/**
 * 当前身份（含管理员"以用户身份操作"）的未读通知数。
 * 请求生命周期内只查一次；任何异常静默返回 0（与顶部铃铛口径一致）。
 */
function notif_unread(): int {
    static $count = null;
    if ($count !== null) return $count;
    $count = 0;
    try {
        $uid = Auth::id();
        if ($uid) {
            $count = (int) DB::scalar(
                "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL",
                [$uid]
            );
        }
    } catch (\Throwable $e) {
        $count = 0;
    }
    return $count;
}
