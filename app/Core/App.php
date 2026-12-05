<?php
namespace App\Core;

class App
{
    private static self $instance;
    private string $basePath;
    private Router $router;
    private Request $request;

    private function __construct(string $basePath)
    {
        $this->basePath = $basePath;
    }

    public static function bootstrap(string $basePath): self
    {
        if (!isset(self::$instance)) {
            self::$instance = new self($basePath);
        }
        return self::$instance;
    }

    public function init(): self
    {
        // 加载环境配置
        $this->loadEnv();
        // 统一时区：全站（PHP 时间函数与数据库会话）均按北京时间，避免 UTC 与 UTC+8 混写
        date_default_timezone_set((string)(env('APP_TIMEZONE') ?: 'Asia/Shanghai'));
        // 会话
        $this->startSession();
        // 辅助函数
        require_once __DIR__ . '/helpers.php';
        // 多语言系统
        Lang::init($this->basePath);
        // 核心对象
        $this->router = new Router();
        $this->request = new Request();
        // 确保XP日志表存在（必须在任何事务开始前完成，避免DDL隐式提交）
        \App\Services\XpService::ensureTableExists();
        // 加载路由
        $routesFile = $this->basePath . '/config/routes.php';
        if (is_file($routesFile)) {
            $router = $this->router;     // 给 routes.php 闭包用
            require $routesFile;
        }
        return $this;
    }

    public function run(): void
    {
        $this->init();
        $this->sendSecurityHeaders();

        // 规范 URL：非根路径的多余尾斜杠统一 301 去掉，避免 /resources/ 与 /resources 被当成两个页面
        $rawPath = (string)$this->request->path();
        if ($rawPath !== '' && $rawPath !== '/' && str_ends_with($rawPath, '/') && !$this->request->isPost()) {
            $qs = (string)($_SERVER['QUERY_STRING'] ?? '');
            Response::redirect(rtrim($rawPath, '/') . ($qs !== '' ? '?' . $qs : ''), 301)->send();
            return;
        }
        $matched = $this->router->match($this->request->method(), $this->request->path());
        if ($matched === null) {
            $resp = (new Controller())->abort(404, __('common.page_not_found'));
            $resp->send();
            return;
        }
        [$action, $params, $middleware] = $matched;

        // CSRF 中间件（POST 强制，API 端点豁免）
        // /api/* 为令牌鉴权的对外 API，不使用浏览器会话，故整体豁免 CSRF
        $apiPaths = ['/resources/upload-image', '/alipay/notify', '/alipay/status', '/redirect/confirm', '/captcha/verify'];
        $isApiPath = str_starts_with($this->request->path(), '/api/');
        if ($this->request->isPost() && !$isApiPath && !in_array($this->request->path(), $apiPaths, true)) {
            if (!Csrf::verify($this->request->input('_csrf'))) {
                $resp = (new Controller())->abort(419, __('common.session_expired'));
                $resp->send();
                return;
            }
        }

        // 在线状态：已登录用户每 5 分钟更新一次 last_seen（避免每请求都写库）
        if (\App\Core\Auth::check()) {
            $this->touchLastSeen(\App\Core\Auth::id());
        }

        // 自定义中间件
        foreach ($middleware as $mw) {
            $instance = new $mw();
            $result = $instance->handle($this->request);
            if ($result instanceof Response) {
                $result->send();
                return;
            }
        }

        // 执行控制器
        [$class, $method] = explode('@', $action, 2);
        $fullClass = 'App\\Controllers\\' . $class;
        if (!class_exists($fullClass)) {
            (new Controller())->abort(500, __('error.controller_not_found', ['class' => $fullClass]))->send();
            return;
        }
        $controller = new $fullClass();
        $controller->setRequest($this->request);
        try {
            // 用反射按方法签名顺序绑定路由参数（支持类型转换）
            $ref = new \ReflectionMethod($controller, $method);
            $args = [];
            foreach ($ref->getParameters() as $p) {
                $name = $p->getName();
                if (isset($params[$name])) {
                    $val = $params[$name];
                    $type = $p->getType();
                    if ($type && !$type->isBuiltin()) {
                        // 非内置类型，原样传递
                        $args[] = $val;
                    } elseif ($type && (string)$type === 'int') {
                        $args[] = (int)$val;
                    } elseif ($type && (string)$type === 'float') {
                        $args[] = (float)$val;
                    } elseif ($type && (string)$type === 'bool') {
                        $args[] = (bool)$val;
                    } else {
                        $args[] = $val;
                    }
                } elseif ($p->isDefaultValueAvailable()) {
                    $args[] = $p->getDefaultValue();
                } else {
                    $args[] = null;
                }
            }
            $resp = call_user_func_array([$controller, $method], $args);
            if ($resp instanceof Response) {
                $resp->send();
            } elseif (is_string($resp)) {
                (new Response())->setContent($resp)->send();
            }
        } catch (\Throwable $e) {
            error_log("[App] " . $e->getMessage() . "\n" . $e->getTraceAsString());
            if (env('APP_DEBUG') === 'true') {
                $resp = (new Controller())->abort(500, $e->getMessage());
            } else {
                $resp = (new Controller())->abort(500, __('common.server_error'));
            }
            $resp->send();
        }
    }

    private function loadEnv(): void
    {
        $envFile = $this->basePath . '/.env';
        if (is_file($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') continue;
                if (!str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v);
                if (($v[0] ?? '') === '"' && substr($v, -1) === '"') {
                    $v = substr($v, 1, -1);
                }
                $_ENV[$k] = $v;
            }
        }
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            // 只使用服务端确实存在的 session id，拒绝客户端伪造/遗留的无效 id
            ini_set('session.use_strict_mode', '1');
            session_name(Session::NAME);
            // 多子域共享登录会话（dupeforums.net / www / editor），由 SESSION_DOMAIN 指定；
            // 名称与作用域统一由 Session 管理，响应结束前还会同步「域级 + 主机级」两种 cookie
            session_set_cookie_params(Session::cookieParams());
            session_start();
            // 每30分钟轮换一次Session ID，降低Session Fixation/劫持风险
            if (!isset($_SESSION['_session_created'])) {
                $_SESSION['_session_created'] = time();
            } elseif (time() - $_SESSION['_session_created'] > 1800) {
                session_regenerate_id(true);
                $_SESSION['_session_created'] = time();
            }
        }
    }

    /**
     * 检测当前请求是否通过 HTTPS（兼容反向代理）。
     */
    private function isHttps(): bool
    {
        return Session::isHttps();
    }

    /**
     * 发送安全响应头。
     */
    private function sendSecurityHeaders(): void
    {
        if (headers_sent()) return;
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), interest-cohort=()');
        header('X-Permitted-Cross-Domain-Policies: none');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('X-Download-Options: noopen');
        // CSP：渐进式收紧。保留 'unsafe-inline' 兼容现有内联事件处理器；
        // object-src 'none' 防Flash/JavaApplet；base-uri 'self' 防base标签劫持；form-action 'self' 防表单外跳。
        // TODO: 后续重构内联onclick/onsubmit为addEventListener后移除 'unsafe-inline'。
        $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
             . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; "
             . "img-src 'self' data: blob: https:; font-src 'self' data: https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.gstatic.com; "
             . "connect-src 'self'; frame-ancestors 'self'; object-src 'none'; "
             . "base-uri 'self'; form-action 'self'";
        if ($this->isHttps()) {
            $csp .= '; upgrade-insecure-requests';
        }
        header('Content-Security-Policy: ' . $csp);
    }

    public function getRouter(): Router { return $this->router; }
    public function getRequest(): Request { return $this->request; }
    public function getBasePath(): string { return $this->basePath; }

    /**
     * 更新用户最后活跃时间（每 5 分钟一次，避免频繁写库）。
     * 用 $_SESSION['_last_seen_sync'] 节流。
     */
    private function touchLastSeen(int $userId): void
    {
        $now = time();
        $lastSync = $_SESSION['_last_seen_sync'] ?? 0;
        if ($now - $lastSync < 300) return; // 5 分钟内已同步过
        $_SESSION['_last_seen_sync'] = $now;
        try {
            \App\Core\DB::execute("UPDATE users SET last_seen = NOW() WHERE id = ?", [$userId]);
        } catch (\Throwable $e) {
            // 忽略：last_seen 写入失败不应影响正常请求
        }
    }
}
