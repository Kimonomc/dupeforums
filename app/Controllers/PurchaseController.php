<?php
namespace App\Controllers;

use App\Core\Controller;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\__;
use App\Models\Resource;
use App\Services\BadgeService;
use App\Services\FreeResourceQuotaService;
use App\Services\LevelService;
use App\Services\PurchaseService;
use App\Services\ShopService;
use App\Services\VoucherService;

class PurchaseController extends Controller
{
    /** 购买确认页 */
    public function confirm(int $id): Response
    {
        $isShopItem = ((int)$id === -999);
        $r = $isShopItem ? \App\Services\ShopService::virtualResource() : (new Resource())->findDetail($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['status'] !== 'approved' && $r['status'] !== 'shop_item') return $this->abort(404, __('resource.not_found'));
        if (!$isShopItem && $r['user_id'] == Auth::id()) {
            Flash::error(__('purchase.cannot_buy_own'));
            return $this->redirect('/resources/' . $id);
        }
        $resModel = new Resource();
        if ($isShopItem) {
            $isPurchased = false;
            $hasActive = false;
        } else {
            $isPurchased = $resModel->isPurchased($id, Auth::id());
            $hasActive = $resModel->hasDownloadAccess($id, Auth::id());
            if ((int)$r['is_free'] === 1) {
                if ($isPurchased) {
                    Flash::info(__('purchase.already_owned'));
                    return $this->redirect('/resources/' . $id);
                }
            } else {
                if ($hasActive) {
                    Flash::info(__('purchase.already_owned'));
                    return $this->redirect('/resources/' . $id);
                }
            }
        }
        // 免费资源：配额用尽则不再进入确认页，直接提示后回资源页
        // （滑动 24 小时窗口，默认 99 次；每消耗 1 次 24 小时后自动恢复 1 次）
        if ((int)$r['is_free'] === 1 && !$isPurchased && !FreeResourceQuotaService::canGet((int)Auth::id())) {
            $fq = FreeResourceQuotaService::summary((int)Auth::id());
            Flash::error(__('resource.free_quota_exhausted', ['limit' => $fq['limit'], 'time' => $fq['next_text']]));
            return $this->redirect('/resources/' . $id);
        }

        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=?", [Auth::id()]);
        $ironBalance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [Auth::id()]);
        $feeRate = (float)(env('PLATFORM_FEE_RATE') ?: 0.10);
        $platformFee = ($r['is_free'] || $isShopItem) ? 0 : round((float)$r['price'] * $feeRate, 2);
        $sellerAmount = ($r['is_free'] || $isShopItem) ? 0 : round((float)$r['price'] - $platformFee, 2);

        // 资源兑换券：可用于任意付费资源，下单时全额抵扣（作者与平台无货币收入）
        // 兑换券需先完成邮箱验证（其它功能不受邮箱验证限制）
        $emailVerified = !empty(Auth::user()['email_verified_at']);
        $voucherCount = ($r['is_free'] || $isShopItem || !$emailVerified) ? 0 : VoucherService::usableCount((int)Auth::id());

        return $this->view('resources/buy', [
            'isShopItem' => $isShopItem,
            'cardExpires' => ShopService::activeMonthCardExpires((int)Auth::id()),
            'hasMonthCard' => ShopService::hasActiveMonthCard((int)Auth::id()),
            'emailVerified' => $emailVerified,
            'title' => __('purchase.confirm_title', ['title' => $r['title']]),
            'r' => $r,
            'wallet' => $wallet,
            'ironBalance' => $ironBalance,
            'platformFee' => $platformFee,
            'sellerAmount' => $sellerAmount,
            'voucherCount' => $voucherCount,
        ]);
    }

    /** 执行购买 */
    public function buy(int $id): Response
    {
        if ((int)$id === -999) {
            // 道具购买：包月资源下载卡（走道具商店逻辑）
            $res = ShopService::buy((int)Auth::id(), 'month_download_card');
            $res['ok'] ? Flash::success($res['message']) : Flash::error($res['message']);
            return $this->redirect('/shop');
        }
        $r = (new Resource())->find($id);
        if (!$r) return $this->abort(404, __('resource.not_found'));
        if ($r['status'] !== 'approved') return $this->abort(404, __('resource.not_found'));
        if ($r['user_id'] == Auth::id()) {
            Flash::error(__('purchase.cannot_buy_own'));
            return $this->redirect('/resources/' . $id);
        }

        // 免费资源：每次「免费获取」消耗 1 次配额（滑动 24 小时窗口，默认 99 次；
        // 每消耗 1 次在 24 小时后自动恢复 1 次；FREE_QUOTA_LIMIT=0 表示不限制）
        // 已获取过的资源重复获取不消耗配额（下面 PurchaseService 会直接返回 already）
        if ((int)$r['is_free'] === 1 && !(new Resource())->isPurchased($id, Auth::id())
            && !FreeResourceQuotaService::canGet((int)Auth::id())) {
            $fq = FreeResourceQuotaService::summary((int)Auth::id());
            Flash::error(__('resource.free_quota_exhausted', ['limit' => $fq['limit'], 'time' => $fq['next_text']]));
            return $this->redirect('/resources/' . $id);
        }

        // 结算方式：pay_with=voucher 时使用一张兑换券全额抵扣（自动取最早到期的一张）
        $voucherId = null;
        if ((string)$this->request->input('pay_with', '') === 'voucher') {
            if (empty(Auth::user()['email_verified_at'])) {
                Flash::error(__('email_verify.need_verify_for_voucher'));
                return $this->redirect('/resources/' . $id . '/buy');
            }
            $pick = VoucherService::pickUsable((int)Auth::id());
            if ($pick <= 0) {
                Flash::error(__('voucher.none_usable'));
                return $this->redirect('/resources/' . $id . '/buy');
            }
            $voucherId = $pick;
        }

        // 包月下载卡：结算页选择「包月卡兑换」时，付费资源免费（有效期至月卡到期）
        $payWith = (string)$this->request->input('pay_with', '');
        $useMonthCard = ($payWith === 'month_card') && ShopService::hasActiveMonthCard((int)Auth::id()) && (int)$r['is_free'] === 0;
        $result = PurchaseService::purchase(Auth::id(), $id, $voucherId, $useMonthCard);
        if (!$result['ok']) {
            Flash::error(__('purchase.failed', ['reason' => $result['error']]));
            return $this->redirect('/resources/' . $id . '/buy');
        }
        if (!empty($result['already'])) {
            Flash::info(__('purchase.already_owned'));
            return $this->redirect('/resources/' . $id);
        }

        BadgeService::check(Auth::id());
        $buyerUp = \App\Services\XpService::award(Auth::id(), 5, 'purchase');
        if ($buyerUp['upgraded']) {
            Flash::info(__('purchase.level_up', ['level' => $buyerUp['level_name']]));
        }

        if (!empty($result['month_card'])) {
            Flash::success(\App\Core\__('be.0124'));
            return $this->redirect('/orders/' . $result['order_id'] . '?purchased=1');
        }

        if (!empty($result['voucher'])) {
            // 兑换券订单：作者无货币收入，也不发放销售经验
            Flash::success(__('voucher.redeem_success', ['hours' => VoucherService::DOWNLOAD_HOURS]));
            return $this->redirect('/orders/' . $result['order_id'] . '?purchased=1');
        }

        // 给卖家加经验（不显示升级提示到买家会话）
        BadgeService::check($r['user_id']);
        \App\Services\XpService::award((int)$r['user_id'], 10, 'resource_sold');

        Flash::success($r['is_free'] ? __('purchase.free_success') : __('purchase.success'));
        return $this->redirect('/orders/' . $result['order_id'] . '?purchased=1');
    }
}
