<?php
namespace App\Core;

class Router
{
    private array $routes = [];
    private array $middlewareStack = [];

    /** 注册路由：method GET/POST/PUT/DELETE，pattern 支持 {id} 占位 */
    public function register(string $method, string $pattern, string $action, array $middleware = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'regex' => $this->compilePattern($pattern),
            'action' => $action,            // 'Controller@method'
            'middleware' => $middleware,
        ];
    }

    public function get(string $p, string $a, array $m = []): void { $this->register('GET', $p, $a, $m); }
    public function post(string $p, string $a, array $m = []): void { $this->register('POST', $p, $a, $m); }
    public function put(string $p, string $a, array $m = []): void { $this->register('POST', $p, $a, $m); } // 表单用 POST 模拟
    public function delete(string $p, string $a, array $m = []): void { $this->register('POST', $p, $a, $m); }

    /** 匹配并返回 [action, params, middleware] 或 null */
    public function match(string $method, string $path): ?array
    {
        // 规范化：去掉末尾斜杠（根路径 "/" 除外），让 /ranks/ 也能匹配 /ranks
        if (strlen($path) > 1 && substr($path, -1) === '/') {
            $path = rtrim($path, '/');
        }
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            if (preg_match($route['regex'], $path, $m)) {
                $params = [];
                foreach ($m as $k => $v) {
                    if (is_int($k)) continue;
                    $params[$k] = $v;
                }
                return [$route['action'], $params, $route['middleware']];
            }
        }
        return null;
    }

    private function compilePattern(string $pattern): string
    {
        // {id} → (?P<id>[^/]+)
        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
        return '#^' . $regex . '$#';
    }

    public function getRoutes(): array { return $this->routes; }
}
