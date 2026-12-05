<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Flash;
use App\Services\LinkSafetyService;
use function App\Core\{__, url};

/**
 * 外部链接跳转控制器 - 显示安全提示页面
 */
class RedirectController extends Controller
{
    /**
     * 显示外部链接跳转提示页
     */
    public function go(): Response
    {
        $targetUrl = $this->readUrl();

        // 验证 URL 格式
        if (empty($targetUrl) || !filter_var($targetUrl, FILTER_VALIDATE_URL)) {
            Flash::error(__('redirect.invalid_url'));
            return $this->redirect('/');
        }
        
        // 解析 URL 获取域名
        $parsed = parse_url($targetUrl);
        $domain = $parsed['host'] ?? __('redirect.unknown_site');
        
        // 检查是否为本站链接（不应触发跳转提示）
        $appUrl = env('APP_URL', '');
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        if ($domain === $appHost) {
            // 本站链接直接跳转
            return $this->redirect($targetUrl);
        }
        
        // 计算「返回上一页」同站来源页。
        // 外链若以新标签页打开（target=_blank），本标签 history 无法回退到来源页，
        // 因此优先用同站来源地址；无来源时再退回 history.back()/首页。
        $backUrl = '';
        $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
        $refHost = parse_url($referer, PHP_URL_HOST);
        $refPort = parse_url($referer, PHP_URL_PORT);
        $refAuthority = $refHost !== null && $refHost !== false
            ? $refHost . ($refPort ? ':' . $refPort : '')
            : '';
        if ($referer !== '' && $refAuthority !== '' && $refAuthority === (string)($_SERVER['HTTP_HOST'] ?? '')) {
            $raw = (string)(parse_url($referer, PHP_URL_PATH) ?: '/');
            $query = parse_url($referer, PHP_URL_QUERY);
            if ($query !== null && $query !== false && $query !== '') $raw .= '?' . $query;
            $backUrl = \App\Core\safe_redirect_target($raw);
            // 排除把提示页自身当作返回目标，避免原地打转
            if (preg_match('#^/redirect/#', $backUrl)) $backUrl = '';
        }

        // 记下「本次会话已在提示页确认过该地址」，供确认跳转时校验
        // （比只依赖 Referer 更可靠：某些浏览器/隐私扩展会剥掉 Referer）
        $_SESSION['_redirect_ok'][self::token($targetUrl)] = time();
        // 只保留最近 20 条、30 分钟内的记录
        if (count($_SESSION['_redirect_ok']) > 20) {
            $_SESSION['_redirect_ok'] = array_slice($_SESSION['_redirect_ok'], -20, null, true);
        }
        $cutoff = time() - 1800;
        foreach ($_SESSION['_redirect_ok'] as $k => $ts) {
            if ($ts < $cutoff) unset($_SESSION['_redirect_ok'][$k]);
        }

        return $this->view('redirect/go', [
            'title' => __('redirect.title'),
            'targetUrl' => $targetUrl,
            'domain' => $domain,
            'safety' => LinkSafetyService::assess($targetUrl),
            'confirmUrl' => $this->confirmUrl($targetUrl),
            'backUrl' => $backUrl,
        ]);
    }

    /**
     * 执行跳转（确认后）。支持 GET（提示页链接，推荐）与 POST（历史页面兜底）。
     * 用 GET 而非表单 POST 的原因：站点 CSP 含 form-action 'self'，
     * 表单提交后 302 跳到站外会被浏览器拦截（表现为点击后没有任何反应）。
     */
    public function confirm(): Response
    {
        $targetUrl = $this->readUrl();

        // 验证 URL
        if (empty($targetUrl) || !filter_var($targetUrl, FILTER_VALIDATE_URL)) {
            Flash::error(__('redirect.invalid_url'));
            return $this->redirect('/');
        }

        $parsed = parse_url($targetUrl);
        $targetHost = $parsed['host'] ?? '';
        $targetScheme = strtolower($parsed['scheme'] ?? '');

        // 协议白名单：仅允许 http 和 https，禁止 javascript:/data: 等危险协议
        if (!in_array($targetScheme, ['http', 'https'], true)) {
            Flash::error(__('redirect.unsupported_protocol'));
            return $this->redirect('/');
        }

        // 本站链接直接跳转
        $appUrl = env('APP_URL', '');
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        if ($targetHost === $appHost) {
            $r = new Response();
            $r->setStatus(302)->setHeader('Location', $targetUrl);
            return $r;
        }

        // 外部链接：必须先在本站提示页确认过（会话记录），或 Referer 来自本站，
        // 防止被第三方站点静默利用成钓鱼跳板
        $tokenOk = isset($_SESSION['_redirect_ok'][self::token($targetUrl)]);
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $refererHost = $referer ? parse_url($referer, PHP_URL_HOST) : '';
        if (!$tokenOk && $refererHost !== $appHost) {
            Flash::error(__('redirect.illegal_request'));
            return $this->redirect('/');
        }
        if ($tokenOk) {
            unset($_SESSION['_redirect_ok'][self::token($targetUrl)]);   // 一次性使用
        }

        // 创建外部链接跳转 Response
        $r = new Response();
        $r->setStatus(302)->setHeader('Location', $targetUrl);
        return $r;
    }

    /** 读取目标地址（GET 查询串或 POST 表单均可，非字符串一律视为无效） */
    private function readUrl(): string
    {
        $raw = $this->request->all()['url'] ?? '';
        return is_string($raw) ? trim($raw) : '';
    }

    /** 确认跳转地址（GET，供提示页上的「继续访问」链接使用） */
    private function confirmUrl(string $targetUrl): string
    {
        return url('/redirect/confirm?url=' . rawurlencode($targetUrl));
    }

    /** 会话校验用的地址指纹 */
    private static function token(string $url): string
    {
        return sha1($url);
    }
}