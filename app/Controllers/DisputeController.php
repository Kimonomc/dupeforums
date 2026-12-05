<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{safe_exception_msg, __};
use App\Models\Dispute;
use App\Services\NotificationService;
use App\Services\WalletService;

/**
 * 售后（原争议）控制器
 *
 * 协商流程（仿各大电商）：
 *   1. 买家发起售后，填写理由 + 申请退款金额（proposed_amount）
 *   2. 卖家可：同意（立即退款）/ 还价（等买家确认）/ 升级管理员
 *   3. 买家对卖家还价可：接受（立即退款）/ 还价（等卖家确认）/ 升级管理员
 *   4. 循环直到一方接受或升级到管理员
 *   5. 管理员裁决（退手续费）
 *
 * 协商退款不退手续费（最高退 seller_amount）；管理员裁决退手续费。
 * 全额退款（退满 seller_amount / price_paid）→ refunded=1 + 许可证设为过期。
 * 已裁决的订单不再支持发起售后。
 */
class DisputeController extends Controller
{
    /** 售后申请表单 */
    public function create(int $id): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));
        $purchaseId = $id;

        $purchase = DB::queryOne(
            "SELECT p.*, r.title AS resource_title, r.user_id AS seller_id, r.id AS resource_id, r.currency,
                    s.username AS seller_name, o.platform_fee, o.seller_amount
             FROM resource_purchases p
             JOIN resources r ON r.id = p.resource_id
             JOIN users s ON s.id = r.user_id
             LEFT JOIN orders o ON o.id = p.order_id
             WHERE p.id = ?",
            [$purchaseId]
        );
        if (!$purchase) return $this->abort(404, __('dispute.purchase_not_found'));
        if ((int)$purchase['buyer_id'] !== (int)Auth::id()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        if ((int)$purchase['refunded'] === 1) {
            Flash::error(__('dispute.already_refunded'));
            return $this->redirect('/users/' . Auth::id() . '/purchases');
        }
        if ((float)$purchase['price_paid'] <= 0) {
            Flash::error(__('dispute.free_no_dispute'));
            return $this->redirect('/users/' . Auth::id() . '/purchases');
        }
        $purchaseTs = strtotime($purchase['created_at']);
        if ($purchaseTs && (time() - $purchaseTs) > 7 * 86400) {
            Flash::error(__('dispute.over_7days'));
            return $this->redirect('/users/' . Auth::id() . '/purchases');
        }


        return $this->view('disputes/form', [
            'title' => __('dispute.create_title_with_resource', ['title' => $purchase['resource_title']]),
            'purchase' => $purchase,
        ]);
    }

    /** 买家提交售后申请（含申请退款金额） */
    public function store(int $id): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));
        $purchaseId = $id;

        $purchase = DB::queryOne(
            "SELECT p.*, r.user_id AS seller_id, r.title AS resource_title
             FROM resource_purchases p
             JOIN resources r ON r.id = p.resource_id
             WHERE p.id = ?",
            [$purchaseId]
        );
        if (!$purchase) return $this->abort(404, __('dispute.purchase_not_found'));
        if ((int)$purchase['buyer_id'] !== (int)Auth::id()) {
            return $this->abort(403, __('error.permission_denied'));
        }
        if ((int)$purchase['refunded'] === 1) {
            Flash::error(__('dispute.already_refunded'));
            return $this->redirect('/users/' . Auth::id() . '/purchases');
        }
        if ((float)$purchase['price_paid'] <= 0) {
            Flash::error(__('dispute.free_no_dispute'));
            return $this->redirect('/users/' . Auth::id() . '/purchases');
        }
        $purchaseTs = strtotime($purchase['created_at']);
        if ($purchaseTs && (time() - $purchaseTs) > 7 * 86400) {
            Flash::error(__('dispute.over_7days'));
            return $this->redirect('/users/' . Auth::id() . '/purchases');
        }


        $reason = trim($this->request->input('reason', ''));
        $proposedAmount = (float)$this->request->input('proposed_amount', 0);
        $pricePaid = (float)$purchase['price_paid'];

        if (mb_strlen($reason) < 10) {
            Flash::error(__('dispute.reason_too_short'));
            return $this->redirect('/purchases/' . $purchaseId . '/disputes');
        }
        if ($proposedAmount <= 0 || $proposedAmount > $pricePaid) {
            Flash::error(__('dispute.refund_amount_invalid'));
            return $this->redirect('/purchases/' . $purchaseId . '/disputes');
        }

        // 已有进行中的售后
        $existing = DB::queryOne(
            "SELECT id FROM disputes WHERE purchase_id = ? AND status IN ('opened','seller_countered','buyer_countered','admin_review','seller_responded')",
            [$purchaseId]
        );
        if ($existing) {
            Flash::error(__('dispute.has_pending'));
            return $this->redirect('/disputes/' . $existing['id']);
        }

        // 已裁决的售后不允许再次发起
        $resolved = DB::queryOne(
            "SELECT id FROM disputes WHERE purchase_id = ? AND status IN ('resolved_refund','resolved_denied','resolved_partial')",
            [$purchaseId]
        );
        if ($resolved) {
            Flash::error(__('dispute.already_resolved'));
            return $this->redirect('/disputes/' . $resolved['id']);
        }

        $model = new Dispute();
        $disputeId = $model->insert([
            'purchase_id' => $purchaseId,
            'buyer_id' => (int)Auth::id(),
            'seller_id' => (int)$purchase['seller_id'],
            'reason' => $reason,
            'proposed_amount' => $proposedAmount,
            'status' => 'opened',
        ]);

        // 通知卖家
        NotificationService::notify((int)$purchase['seller_id'], 'aftersales_created', [
            'dispute_id' => $disputeId,
            'resource_title' => $purchase['resource_title'],
            'buyer_id' => (int)Auth::id(),
            'proposed_amount' => $proposedAmount,
        ]);

        Flash::success(__('dispute.submitted'));
        return $this->redirect('/disputes/' . $disputeId);
    }

    /** 售后详情 */
    public function show(int $id): Response
    {
        $model = new Dispute();
        $d = $model->findWithDetail($id);
        if (!$d) return $this->abort(404, __('dispute.not_found'));

        $uid = (int)Auth::id();
        if (!Auth::isAdmin() && $uid !== (int)$d['buyer_id'] && $uid !== (int)$d['seller_id']) {
            return $this->abort(403, __('error.permission_denied'));
        }

        // 详情页「订单信息」需要下单时间（模型查询未提供该字段）
        $d['purchase_created_at'] = DB::scalar(
            "SELECT created_at FROM resource_purchases WHERE id = ?",
            [(int)$d['purchase_id']]
        ) ?: $d['created_at'];

        return $this->view('disputes/show', [
            'title' => __('dispute.dispute_id', ['id' => $id]),
            'd' => $d,
        ]);
    }

    /** 用户售后列表 */
    public function list(): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));
        $list = (new Dispute())->listForUser((int)Auth::id());
        return $this->view('disputes/list', [
            'title' => __('dispute.title'),
            'list' => $list,
        ]);
    }

    /** 卖家同意退款（按当前 proposed_amount 立即退款） */
    public function sellerAgree(int $id): Response
    {
        return $this->agreeAndRefund($id, 'seller');
    }

    /** 买家接受卖家还价（按当前 proposed_amount 立即退款） */
    public function buyerAccept(int $id): Response
    {
        return $this->agreeAndRefund($id, 'buyer');
    }

    /**
     * 通用：某一方同意当前 proposed_amount，立即执行退款。
     * 卖家同意 → 退款（不退手续费，最高 seller_amount）
     * 买家接受卖家还价 → 退款（不退手续费，最高 seller_amount）
     */
    private function agreeAndRefund(int $id, string $who): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));

        $model = new Dispute();
        $d = $model->findWithDetail($id);
        if (!$d) return $this->abort(404, __('dispute.not_found'));

        $uid = (int)Auth::id();
        $isSeller = $uid === (int)$d['seller_id'];
        $isBuyer = $uid === (int)$d['buyer_id'];

        if ($who === 'seller' && !$isSeller) return $this->abort(403, __('error.permission_denied'));
        if ($who === 'buyer' && !$isBuyer) return $this->abort(403, __('error.permission_denied'));

        // 卖家可在 opened/buyer_countered 状态同意；买家可在 seller_countered 状态接受
        $validStatus = ($who === 'seller') ? ['opened', 'buyer_countered'] : ['seller_countered'];
        if (!in_array($d['status'], $validStatus, true)) {
            Flash::error(__('dispute.invalid_status'));
            return $this->back();
        }

        $amount = (float)$d['proposed_amount'];
        $sellerAmount = (float)($d['seller_amount'] ?? $d['price_paid'] ?? 0);
        $pricePaid = (float)$d['price_paid'];
        if ($amount <= 0) {
            Flash::error(__('dispute.refund_amount_zero_invalid'));
            return $this->back();
        }

        // 协商退款上限 = seller_amount（不退手续费）
        $refundAmount = min($amount, $sellerAmount);
        $isFullRefund = $refundAmount >= $sellerAmount - 0.001;

        DB::begin();
        try {
            WalletService::refund((int)$d['buyer_id'], $refundAmount, 'dispute', $id, __('dispute.negotiated_refund_remark', ['id' => $id]));
            self::debitSellerSafe((int)$d['seller_id'], $refundAmount, $id);

            $model->update($id, [
                'status' => $isFullRefund ? 'resolved_refund' : 'resolved_partial',
                'refund_amount' => $refundAmount,
                'proposed_amount' => null,
                'resolved_at' => date('Y-m-d H:i:s'),
            ]);

            if ($isFullRefund) {
                DB::execute("UPDATE resource_purchases SET refunded=1 WHERE id=?", [(int)$d['purchase_id']]);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('dispute.refund_failed')));
            return $this->back();
        }

        // 通知双方
        $this->notifyBoth($d, 'aftersales_resolved', $refundAmount, $isFullRefund ? __('dispute.full_refund_label') : __('dispute.partial_refund_label'));
        Flash::success(__('dispute.refund_resolved', ['amount' => $refundAmount]));
        return $this->redirect('/disputes/' . $id);
    }

    /** 卖家还价（提出新退款金额，等买家确认） */
    public function sellerCounter(int $id): Response
    {
        return $this->counter($id, 'seller');
    }

    /** 买家还价（提出新退款金额，等卖家确认） */
    public function buyerCounter(int $id): Response
    {
        return $this->counter($id, 'buyer');
    }

    private function counter(int $id, string $who): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));

        $model = new Dispute();
        $d = $model->findWithDetail($id);
        if (!$d) return $this->abort(404, __('dispute.not_found'));

        $uid = (int)Auth::id();
        $isSeller = $uid === (int)$d['seller_id'];
        $isBuyer = $uid === (int)$d['buyer_id'];
        if ($who === 'seller' && !$isSeller) return $this->abort(403, __('error.permission_denied'));
        if ($who === 'buyer' && !$isBuyer) return $this->abort(403, __('error.permission_denied'));

        $validStatus = ($who === 'seller') ? ['opened', 'buyer_countered'] : ['seller_countered'];
        if (!in_array($d['status'], $validStatus, true)) {
            Flash::error(__('dispute.invalid_status'));
            return $this->back();
        }

        $amount = (float)$this->request->input('counter_amount', 0);
        $sellerAmount = (float)($d['seller_amount'] ?? $d['price_paid'] ?? 0);
        $pricePaid = (float)$d['price_paid'];
        if ($amount <= 0 || $amount > $sellerAmount) {
            Flash::error(__('dispute.counter_amount_invalid', ['max' => $sellerAmount]));
            return $this->back();
        }

        $newStatus = ($who === 'seller') ? 'seller_countered' : 'buyer_countered';
        $model->update($id, [
            'proposed_amount' => $amount,
            'status' => $newStatus,
        ]);

        // 通知对方
        $notifyUserId = ($who === 'seller') ? (int)$d['buyer_id'] : (int)$d['seller_id'];
        NotificationService::notify($notifyUserId, 'aftersales_countered', [
            'dispute_id' => $id,
            'resource_title' => $d['resource_title'] ?? '',
            'counter_amount' => $amount,
            'by' => $who,
        ]);

        Flash::success(__('dispute.counter_proposed', ['amount' => $amount]));
        return $this->redirect('/disputes/' . $id);
    }

    /** 买家撤回售后 */
    public function withdraw(int $id): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));

        $model = new Dispute();
        $d = $model->find($id);
        if (!$d) return $this->abort(404, __('dispute.not_found'));
        if ((int)$d['buyer_id'] !== (int)Auth::id()) return $this->abort(403, __('dispute.buyer_only_withdraw'));
        if (!in_array($d['status'], ['opened', 'seller_countered', 'buyer_countered', 'seller_responded'], true)) {
            Flash::error(__('dispute.invalid_status_withdraw'));
            return $this->back();
        }

        $model->update($id, [
            'status' => 'resolved_denied',
            'resolved_at' => date('Y-m-d H:i:s'),
        ]);

        NotificationService::notify((int)$d['seller_id'], 'aftersales_withdrawn', [
            'dispute_id' => $id,
        ]);

        Flash::success(__('dispute.withdrawn'));
        return $this->redirect('/disputes/' . $id);
    }

    /** 升级到管理员裁决 */
    public function escalate(int $id): Response
    {
        if (!Auth::check()) return $this->abort(403, __('error.login_required'));

        $model = new Dispute();
        $d = $model->find($id);
        if (!$d) return $this->abort(404, __('dispute.not_found'));
        $uid = (int)Auth::id();
        if ($uid !== (int)$d['buyer_id'] && $uid !== (int)$d['seller_id']) {
            return $this->abort(403, __('error.permission_denied'));
        }
        if (!in_array($d['status'], ['opened', 'seller_countered', 'buyer_countered', 'seller_responded'], true)) {
            Flash::error(__('dispute.invalid_status_escalate'));
            return $this->back();
        }

        $model->update($id, ['status' => 'admin_review']);

        // 通知对方
        $otherId = ($uid === (int)$d['buyer_id']) ? (int)$d['seller_id'] : (int)$d['buyer_id'];
        NotificationService::notify($otherId, 'aftersales_escalated', [
            'dispute_id' => $id,
            'by' => $uid === (int)$d['buyer_id'] ? 'buyer' : 'seller',
        ]);

        Flash::success(__('dispute.escalated'));
        return $this->back();
    }

    /** 通知买卖双方 */
    private function notifyBoth(array $d, string $type, float $amount, string $label): void
    {
        $data = [
            'dispute_id' => (int)$d['id'],
            'resource_title' => $d['resource_title'] ?? '',
            'amount' => $amount,
            'label' => $label,
        ];
        NotificationService::notify((int)$d['buyer_id'], $type, $data);
        NotificationService::notify((int)$d['seller_id'], $type, $data);
    }

    /** 安全扣卖家款（余额不足时置零） */
    private static function debitSellerSafe(int $sellerId, float $amount, int $disputeId): void
    {
        try {
            WalletService::debit($sellerId, $amount, 'refund', 'dispute', $disputeId, __('dispute.debit_remark'));
        } catch (\Throwable $e) {
            DB::execute("UPDATE wallets SET balance=0 WHERE user_id=?", [$sellerId]);
        }
    }
}
