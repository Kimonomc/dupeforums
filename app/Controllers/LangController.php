<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Lang;
use App\Core\Response;

class LangController extends Controller
{
    /**
     * 切换语言。
     * GET /lang/{code}
     * 切换后重定向到来源页（Referer）或首页。
     */
    public function switch(string $code): Response
    {
        Lang::set($code);

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $appUrl = env('APP_URL', '');
        // 只允许站内跳转，防止开放重定向
        if ($referer !== '' && str_starts_with($referer, $appUrl)) {
            $path = substr($referer, strlen($appUrl));
            if ($path === '' || $path === false) $path = '/';
            return $this->redirect($path);
        }
        return $this->redirect('/');
    }
}
