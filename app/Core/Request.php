<?php
namespace App\Core;

class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $body;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $this->path = $path ?: '/';
        // 去除 APP_URL 末尾路径前缀，保证可移植
        $baseUrlPath = parse_url(env('APP_URL') ?: '', PHP_URL_PATH);
        if ($baseUrlPath && $baseUrlPath !== '/' && str_starts_with($this->path, $baseUrlPath)) {
            $this->path = substr($this->path, strlen($baseUrlPath)) ?: '/';
        }
        $this->path = '/' . ltrim($this->path, '/');
        $this->query = $_GET;
        $this->body = $_POST;
    }

    public function method(): string { return $this->method; }
    public function path(): string { return $this->path; }
    public function query(string $key = null, $default = null)
    {
        if ($key === null) return $this->query;
        return $this->query[$key] ?? $default;
    }
    /** 获取数组型 query 参数（用于多选 checkbox 等） */
    public function queryArray(string $key, array $default = []): array
    {
        $val = $this->query[$key] ?? $default;
        if (is_array($val)) return $val;
        if (is_string($val) && $val !== '') return [$val];
        return $default;
    }
    public function input(string $key = null, $default = null)
    {
        if ($key === null) return $this->body;
        return $this->body[$key] ?? $default;
    }
    public function all(): array { return array_merge($this->query, $this->body); }

    public function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    public function isPost(): bool { return $this->method === 'POST'; }
    public function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }
}
