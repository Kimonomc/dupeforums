<?php

namespace App\Services;

/**
 * 外链来源可信度判断（用于跳转安全提示页）
 *
 * 纯基于域名的启发式判断，不请求目标站点，结论分三档：
 *   safe       常用可信站点        → 「这似乎不像是钓鱼链接」
 *   suspicious 命中可疑特征        → 「这很有可能是钓鱼链接」
 *   unknown    无法判断            → 「无法判断，请自行确认」
 *
 * 返回值中的 label / reason 是语言键，由调用方用 __() 渲染，附 params 供占位符替换。
 */
class LinkSafetyService
{
    /** 常用可信站点：命中本身或其子域即视为可信 */
    private const TRUSTED = [
        // 代码托管 / 开发
        'github.com', 'github.io', 'githubusercontent.com', 'gitlab.com', 'gitee.com', 'npmjs.com', 'pypi.org',
        'stackoverflow.com', 'jetbrains.com', 'docker.com', 'maven.apache.org', 'apache.org', 'oracle.com',
        'spring.io', 'papermc.io', 'spigotmc.org', 'bukkit.org', 'modrinth.com', 'curseforge.com',
        'minecraft.net', 'mojang.com', 'minecraftforge.net', 'neoforged.net', 'placeholderapi.com',
        'adoptium.net', 'openjdk.org', 'openjdk.java.net',
        // 社区 / 内容
        'discord.com', 'discord.gg', 'discordapp.com', 'youtube.com', 'youtu.be', 'reddit.com', 'x.com', 'twitter.com',
        'planetminecraft.com', 'mcmod.cn', 'gamer.com.tw', 'bilibili.com', 'zhihu.com', 'csdn.net', 'wikipedia.org',
        'baidu.com', 'qq.com', 'weixin.qq.com', 'tencent.com', 'aliyun.com', 'taobao.com',
        // 网盘 / 文件
        'mega.nz', 'mediafire.com', 'dropbox.com', 'drive.google.com', 'google.com', 'onedrive.live.com',
        'lanzou.com', 'lanzoui.com', '123pan.com', 'pan.baidu.com', 'cowtransfer.com',
        // 平台 / 服务
        'microsoft.com', 'apple.com', 'googleapis.com', 'gstatic.com', 'cloudflare.com', 'mozilla.org',
        'steamcommunity.com', 'steampowered.com', 'patreon.com', 'ko-fi.com', 'paypal.com', 'stripe.com',
        'alipay.com', 'wechat.com', 'bilibili.tv', 'bing.com', 'duckduckgo.com', 'greasyfork.org',
    ];

    /** 短链服务：真实目标未知 */
    private const SHORTENERS = [
        'bit.ly', 't.co', 'tinyurl.com', 'is.gd', 'v.gd', 'ow.ly', 'shorturl.at', 'rebrand.ly',
        'cutt.ly', 's.id', 'u.to', 'dwz.cn', 'suo.im', 'url.cn', 't.cn', 'mrw.so', 'sourl.cn', 'urlz.fr',
    ];

    /** 常被临时钓鱼站点滥用的后缀 */
    private const SUSPICIOUS_TLDS = [
        'tk', 'ml', 'ga', 'cf', 'gq', 'top', 'xyz', 'work', 'click', 'link', 'online', 'site', 'lol',
        'buzz', 'monster', 'rest', 'quest', 'cyou', 'icu', 'cam', 'sbs', 'zip', 'mov', 'wang', 'ren',
    ];

    /** 钓鱼页常用诱导词（出现在域名标签里才算命中） */
    private const LURE = [
        'login', 'signin', 'logon', 'verify', 'verification', 'secure', 'security', 'account', 'update',
        'wallet', 'bonus', 'free', 'gift', 'claim', 'password', 'passwd', 'support', 'service', 'official',
        'vip', 'pay', 'payment', 'auth', 'confirm', 'recovery', 'unlock', 'helpdesk',
    ];

    /**
     * 评估外链来源域名。
     * @return array{level:string,label:string,reason:string,params:array<string,string>,host:string}
     */
    public static function assess(string $url): array
    {
        $host = self::hostOf($url);
        if ($host === '') {
            return self::result('unknown', 'redirect.risk_unknown', 'redirect.risk_reason_unknown', [], '');
        }

        // 1) 直接是 IP 地址
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::result('suspicious', 'redirect.risk_suspicious', 'redirect.risk_reason_ip', [], $host);
        }

        // 2) 国际化域名（punycode）：同形字仿冒的常见手段
        if (stripos($host, 'xn--') !== false) {
            return self::result('suspicious', 'redirect.risk_suspicious', 'redirect.risk_reason_punycode', [], $host);
        }

        $labels = explode('.', $host);

        // 3) 可信站点（本身或其子域）
        foreach (self::TRUSTED as $t) {
            if ($host === $t || str_ends_with($host, '.' . $t)) {
                return self::result('safe', 'redirect.risk_safe', 'redirect.risk_reason_trusted', [], $host);
            }
        }

        // 4) 短链：真实目标未知（不算可疑，但也给不出可信结论）
        foreach (self::SHORTENERS as $s) {
            if ($host === $s || str_ends_with($host, '.' . $s)) {
                return self::result('unknown', 'redirect.risk_unknown', 'redirect.risk_reason_shortener', [], $host);
            }
        }

        // 5) 品牌仿冒：域名里带知名站点名，但不是它的官方域名
        foreach (self::TRUSTED as $t) {
            $brand = explode('.', $t)[0];
            if (strlen($brand) < 4) continue;                       // 太短的品牌名容易误判
            if ($brand === 'drive' || $brand === 'pan' || $brand === 'weixin') continue;  // 用作品牌会误伤
            if (str_contains($host, $brand)) {
                return self::result('suspicious', 'redirect.risk_suspicious', 'redirect.risk_reason_brand', ['brand' => $brand], $host);
            }
        }

        // 6) 可疑后缀
        $tld = end($labels);
        if (in_array($tld, self::SUSPICIOUS_TLDS, true)) {
            return self::result('suspicious', 'redirect.risk_suspicious', 'redirect.risk_reason_tld', ['tld' => $tld], $host);
        }

        // 7) 标签里含诱导词（如 secure-login、verify-account）
        foreach ($labels as $label) {
            if ($label === '') continue;
            foreach (self::LURE as $w) {
                if (str_contains($label, $w) && $label !== $w) {     // 单独一个 login.com 也算，见下
                    return self::result('suspicious', 'redirect.risk_suspicious', 'redirect.risk_reason_lure', ['word' => $w], $host);
                }
            }
            if (in_array($label, self::LURE, true)) {
                return self::result('suspicious', 'redirect.risk_suspicious', 'redirect.risk_reason_lure', ['word' => $label], $host);
            }
        }

        // 8) 形态可疑：连字符多、层级深、域名过长、数字过多
        $hyphens = substr_count($host, '-');
        $digits  = preg_match_all('/\d/', $host);
        if ($hyphens >= 3 || count($labels) >= 5 || strlen($host) > 34 || $digits >= 5) {
            return self::result('suspicious', 'redirect.risk_suspicious', 'redirect.risk_reason_format', [], $host);
        }

        // 9) 其余：无法判断
        return self::result('unknown', 'redirect.risk_unknown', 'redirect.risk_reason_unknown', [], $host);
    }

    /** 取主机名（小写、去掉末尾点、去掉 userinfo/端口） */
    public static function hostOf(string $url): string
    {
        $host = (string)parse_url(trim($url), PHP_URL_HOST);
        $host = strtolower(rtrim($host, '.'));
        return $host;
    }

    /** 语言键 + 参数 → 由视图渲染 */
    private static function result(string $level, string $label, string $reason, array $params, string $host): array
    {
        return [
            'level'  => $level,
            'label'  => $label,
            'reason' => $reason,
            'params' => $params,
            'host'   => $host,
        ];
    }
}