<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{__, safe_exception_msg, url};
use App\Services\AlipayService;
use App\Services\WalletService;

/**
 * 支付宝充值控制器
 * 1 元 = 1 金锭，充值后不支持退款。
 */
class AlipayController extends Controller
{
    /** 发起充值（创建订单 + 获取二维码） */
    public function create(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $amount = (float)$this->request->input('amount', 0);
        // 允许的金额档位 + 自定义金额（1~100 元）
        $presets = [1, 5, 10, 20, 50, 100];
        if ($amount <= 0 || $amount > 100) {
            Flash::error(__('alipay.amount_range_invalid'));
            return $this->redirect('/wallet/recharge');
        }
        $goldAmount = AlipayService::rmbToGold($amount);
        $orderNo = AlipayService::genOrderNo();
        $uid = Auth::id();

        // 创建本地订单
        DB::insert(
            "INSERT INTO alipay_orders (order_no, user_id, amount_rmb, amount_gold, status, created_at)
             VALUES (?, ?, ?, ?, 'pending', NOW())",
            [$orderNo, $uid, $amount, $goldAmount]
        );

        // 调用支付宝预下单
        try {
            $subject = __('alipay.buy_water', ['n' => $amount]);
            $qrCode = AlipayService::precreate($orderNo, $amount, $subject);
        } catch (\Throwable $e) {
            Flash::error(safe_exception_msg($e, __('alipay.order_failed')));
            return $this->redirect('/wallet/recharge');
        }

        return $this->view('alipay/pay', [
            'title' => __('alipay.recharge_title'),
            'orderNo' => $orderNo,
            'amountRmb' => $amount,
            'amountGold' => $goldAmount,
            'qrCode' => $qrCode,
        ]);
    }

    /** 异步通知回调（支付宝 POST） */
    public function notify(): Response
    {
        $resp = function(string $msg): Response {
            $r = new Response();
            return $r->setContent($msg);
        };
        $data = $_POST;
        if (empty($data['out_trade_no'])) {
            return $resp('fail');
        }

        // 验签
        if (!AlipayService::verify($data)) {
            return $resp('fail');
        }

        $orderNo = $data['out_trade_no'];
        $tradeNo = $data['trade_no'] ?? '';
        $tradeStatus = $data['trade_status'] ?? '';
        $totalAmount = (float)($data['total_amount'] ?? 0);

        // 仅处理成功状态的交易
        if (!in_array($tradeStatus, ['TRADE_SUCCESS', 'TRADE_FINISHED'], true)) {
            return $resp('success');
        }

        // 防重放：通过 trade_no 唯一约束
        $exists = DB::scalar("SELECT 1 FROM alipay_callback_logs WHERE trade_no=?", [$tradeNo]);
        if ($exists) {
            return $resp('success');
        }

        DB::begin();
        try {
            $order = DB::queryOne("SELECT * FROM alipay_orders WHERE order_no=? FOR UPDATE", [$orderNo]);
            if (!$order) {
                DB::rollBack();
                return $resp('fail');
            }
            // 金额校验（允许 0.01 误差）
            if (abs((float)$order['amount_rmb'] - $totalAmount) > 0.01) {
                DB::rollBack();
                return $resp('fail');
            }
            // 已处理过的订单直接返回 success
            if ($order['status'] === 'paid') {
                DB::rollBack();
                return $resp('success');
            }

            // 更新订单状态
            DB::execute(
                "UPDATE alipay_orders SET status='paid', trade_no=?, paid_at=NOW() WHERE order_no=?",
                [$tradeNo, $orderNo]
            );

            // 记录回调日志（防重放）
            DB::insert(
                "INSERT INTO alipay_callback_logs (trade_no, out_trade_no, total_amount, trade_status, created_at)
                 VALUES (?, ?, ?, ?, NOW())",
                [$tradeNo, $orderNo, $totalAmount, $tradeStatus]
            );

            // 给用户钱包加金锭（1元=1金锭，充值不退款）
            WalletService::credit(
                (int)$order['user_id'],
                (float)$order['amount_gold'],
                'deposit',
                'alipay_order',
                (int)$order['id'],
                __('alipay.recharge_memo', ['order_no' => $orderNo])
            );

            DB::commit();
            return $resp('success');
        } catch (\Throwable $e) {
            DB::rollBack();
            return $resp('fail');
        }
    }

    /** 同步返回（用户支付完成跳回） */
    public function return(): Response
    {
        $data = $_GET;
        $orderNo = $data['out_trade_no'] ?? '';
        $amount = (float)($data['total_amount'] ?? 0);
        if (!$orderNo) {
            return $this->redirect('/wallet/recharge?err=1');
        }

        // 查本地订单状态（异步通知可能已处理）
        $order = DB::queryOne("SELECT * FROM alipay_orders WHERE order_no=?", [$orderNo]);
        if (!$order) {
            Flash::error(__('alipay.order_not_found'));
            return $this->redirect('/wallet/recharge');
        }

        // 如果异步通知还没处理，主动查询支付宝
        if ($order['status'] === 'pending') {
            $result = AlipayService::query($orderNo);
            if ($result['code'] === '10000' && in_array($result['trade_status'], ['TRADE_SUCCESS','TRADE_FINISHED'], true)) {
                // 主动处理到账
                DB::begin();
                try {
                    $order = DB::queryOne("SELECT * FROM alipay_orders WHERE order_no=? FOR UPDATE", [$orderNo]);
                    if ($order && $order['status'] === 'pending') {
                        DB::execute(
                            "UPDATE alipay_orders SET status='paid', trade_no=?, paid_at=NOW() WHERE order_no=?",
                            [$result['trade_no'], $orderNo]
                        );
                        $exists = DB::scalar("SELECT 1 FROM alipay_callback_logs WHERE trade_no=?", [$result['trade_no']]);
                        if (!$exists) {
                            DB::insert(
                                "INSERT INTO alipay_callback_logs (trade_no, out_trade_no, total_amount, trade_status, created_at)
                                 VALUES (?, ?, ?, 'TRADE_SUCCESS', NOW())",
                                [$result['trade_no'], $orderNo, $amount]
                            );
                        }
                        WalletService::credit(
                            (int)$order['user_id'],
                            (float)$order['amount_gold'],
                            'deposit',
                            'alipay_order',
                            (int)$order['id'],
                            __('alipay.recharge_memo', ['order_no' => $orderNo])
                        );
                    }
                    DB::commit();
                } catch (\Throwable $e) {
                    DB::rollBack();
                }
            }
        }

        Flash::success(__('alipay.recharge_success', ['amount' => $amount]));
        return $this->redirect('/wallet');
    }

    /** 订单状态查询（前端轮询） */
    public function status(): Response
    {
        if (!Auth::check()) return Response::json(['error' => __('common.login_required')], 401);
        $orderNo = $this->request->input('order_no', '');
        if (!$orderNo) return Response::json(['error' => __('alipay.order_no_required')], 400);

        $order = DB::queryOne("SELECT status, amount_gold FROM alipay_orders WHERE order_no=? AND user_id=?", [$orderNo, Auth::id()]);
        if (!$order) return Response::json(['error' => __('alipay.order_not_found')], 404);

        return Response::json([
            'status' => $order['status'],
            'amount_gold' => (float)$order['amount_gold'],
        ]);
    }

    /** 充值页面（选择金额） */
    public function recharge(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        return $this->view('alipay/recharge', [
            'title' => __('alipay.recharge_title'),
            'presets' => [1, 5, 10, 20, 50, 100],
        ]);
    }

    /** 手机端跳转支付宝 APP 支付（手机网站支付 alipay.trade.wap.pay） */
    public function wapPay(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $orderNo = $this->request->query('order_no', '');
        if ($orderNo === '') {
            Flash::error(__('alipay.order_no_required'));
            return $this->redirect('/wallet/recharge');
        }
        $order = DB::queryOne("SELECT * FROM alipay_orders WHERE order_no=? AND user_id=?", [$orderNo, Auth::id()]);
        if (!$order) {
            Flash::error(__('alipay.order_not_found'));
            return $this->redirect('/wallet/recharge');
        }
        if ($order['status'] !== 'pending') {
            // 已支付/已关闭，直接回钱包
            return $this->redirect('/wallet');
        }
        try {
            $amount = (float)$order['amount_rmb'];
            $subject = __('alipay.buy_water', ['n' => $amount]);
            $payUrl = AlipayService::wapPay($orderNo, $amount, $subject, url('/alipay/return'));
            // 支付宝外链不走 url() 包装，直接 302 跳转
            return (new Response())->setStatus(302)->setHeader('Location', $payUrl);
        } catch (\Throwable $e) {
            Flash::error(safe_exception_msg($e, __('alipay.order_failed')));
            return $this->redirect('/wallet/recharge');
        }
    }
}
