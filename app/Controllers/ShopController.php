<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use App\Services\ShopService;
use function App\Core\url;

/**
 * 账户升级：升级方案列表、结算确认页、购买执行。
 */
class ShopController extends Controller
{
    public function index(): Response
    {
        $uid = (int)Auth::id();
        $items = DB::query("SELECT * FROM shop_items WHERE is_active = 1 ORDER BY sort ASC, id ASC");
        return $this->view('shop/index', [
            'title' => \App\Core\__('be.0253'),
            'items' => $items,
            'cardExpires' => ShopService::activeMonthCardExpires($uid),
        ]);
    }

    /** 兼容旧链接：跳转到道具结算页 */
    public function confirm(): Response
    {
        return $this->redirect('/resources/-999/buy');
    }

    /** 购买执行：POST /shop/buy */
    public function buy(): Response
    {
        $key = trim((string)$this->request->input('item_key', ''));
        $res = ShopService::buy((int)Auth::id(), $key);
        if ($res['ok']) Flash::success($res['message']);
        else Flash::error($res['message']);
        return $this->redirect('/shop');
    }
}
