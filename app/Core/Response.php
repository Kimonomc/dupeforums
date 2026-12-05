<?php
namespace App\Core;

class Response
{
    private string $content = '';
    private int $status = 200;
    private array $headers = [];

    public function setContent(string $content): self { $this->content = $content; return $this; }
    public function setStatus(int $status): self { $this->status = $status; return $this; }
    public function setHeader(string $key, string $value): self { $this->headers[$key] = $value; return $this; }

    public function send(): void
    {
        // 响应发出前统一会话 cookie 作用域，避免迁移遗留的同名旧 cookie 抢先生效导致登录态丢失
        Session::syncScopes();
        http_response_code($this->status);
        foreach ($this->headers as $k => $v) {
            header("{$k}: {$v}");
        }
        echo $this->content;
    }

    public static function json($data, int $status = 200): self
    {
        $r = new self();
        $r->setContent(json_encode($data, JSON_UNESCAPED_UNICODE))
          ->setStatus($status)
          ->setHeader('Content-Type', 'application/json; charset=utf-8');
        return $r;
    }

    public static function redirect(string $path, int $status = 302): self
    {
        $r = new self();
        // 绝对地址（如独立下载服务）按原样跳转，站内路径仍拼接 APP_URL
        $location = preg_match('#^https?://#i', $path) ? $path : url($path);
        $r->setStatus($status)->setHeader('Location', $location);
        return $r;
    }
}
