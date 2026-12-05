<?php
namespace App\Core;

class Controller
{
    protected Request $request;

    public function setRequest(Request $request): void
    {
        $this->request = $request;
    }

    /** 渲染视图（默认使用 layouts/default.php 包裹，admin/ 前缀使用 layouts/admin.php） */
    protected function view(string $template, array $data = []): Response
    {
        $content = View::render($template, $data);
        // 自动填充 SEO 默认值（控制器未显式设置时用 $title + 全局配置兜底）
        \App\Services\SeoService::autoDefault($data['title'] ?? null);
        $layout = str_starts_with($template, 'admin/') ? 'layouts/admin' : 'layouts/default';
        $layoutData = array_merge($data, [
            'content' => $content,
            'layoutTemplate' => $template,
            'currentUser' => Auth::user(),
            'flash' => Flash::all(),
        ]);
        $html = View::render($layout, $layoutData);
        $r = new Response();
        $r->setContent($html);
        return $r;
    }

    /** 不带布局的视图（用于 JSON 片段等） */
    protected function viewPartial(string $template, array $data = []): Response
    {
        $r = new Response();
        $r->setContent(View::render($template, $data));
        return $r;
    }

    protected function json($data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $path, string $flashKey = null, $flashMsg = null): Response
    {
        // 跳转登录页时统一补上「登录后返回」参数，登录成功后可回到原页面而非首页
        if ($path === '/login' || str_starts_with($path, '/login?')) {
            $path = login_url();
        }
        if ($flashKey !== null && $flashMsg !== null) {
            Flash::set($flashKey, $flashMsg);
        }
        return Response::redirect($path);
    }

    protected function back(): Response
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $r = new Response();
        $r->setHeader('Location', $referer);
        return $r;
    }

    public function abort(int $code, string $message = ''): Response
    {
        $r = new Response();
        $r->setStatus($code);
        // 错误页一律不收录（419/429/500 等可能以非 404 状态返回）
        \App\Services\SeoService::noindex();
        $content = View::render('errors/generic', ['code' => $code, 'message' => $message]);
        $html = View::render('layouts/default', [
            'content' => $content,
            'title' => (string)$code,
            'currentUser' => Auth::user(),
            'flash' => [],
            'layoutTemplate' => 'errors/generic',
        ]);
        $r->setContent($html);
        return $r;
    }

    /** 校验输入，返回 [validated, errors] */
    protected function validate(array $input, array $rules): array
    {
        return Validator::make($input, $rules);
    }
}