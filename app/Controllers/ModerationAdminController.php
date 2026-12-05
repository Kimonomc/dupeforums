<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{__, safe_exception_msg};
use App\Models\DmcaNotice;
use App\Models\Dispute;
use App\Models\ModerationQueue;
use App\Services\NotificationService;
use App\Services\WalletService;

class ModerationAdminController extends Controller
{
    /** DMCA 投诉列表 */
    public function dmca(): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $status = $this->request->query('status', '');
        $valid = ['','submitted','under_review','content_removed','counter_notice','restored','rejected'];
        if (!in_array($status, $valid, true)) $status = '';

        $list = (new DmcaNotice())->listWithDetails($status);
        return $this->view('admin/dmca', [
            'title' => __('admin.dmca_management'),
            'list' => $list,
            'status' => $status,
        ]);
    }

    /** DMCA 详情 */
    public function dmcaShow(int $id): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $model = new DmcaNotice();
        $d = $model->findWithDetail($id);
        if (!$d) return $this->abort(404, __('admin.complaint_not_found'));

        // 未分配则分配给当前管理员
        if ($d['assigned_admin_id'] === null) {
            $model->update($id, ['assigned_admin_id' => Auth::id()]);
            $d['assigned_admin_id'] = Auth::id();
            $d['admin_name'] = Auth::user()['username'] ?? '';
        }

        return $this->view('admin/dmca_show', [
            'title' => __('admin.dmca_title', ['id' => $id]),
            'd' => $d,
        ]);
    }

    /** DMCA 状态变更 */
    public function dmcaAction(int $id): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $model = new DmcaNotice();
        $d = $model->find($id);
        if (!$d) return $this->abort(404, __('admin.complaint_not_found'));

        $status = $this->request->input('status', '');
        $valid = ['under_review','content_removed','rejected','restored'];
        if (!in_array($status, $valid, true)) {
            Flash::error(__('common.invalid_status'));
            return $this->back();
        }

        $update = ['status' => $status];
        if ($d['assigned_admin_id'] === null) {
            $update['assigned_admin_id'] = Auth::id();
        }
        // 终态设置 resolved_at
        if (in_array($status, ['content_removed','rejected','restored'], true)) {
            $update['resolved_at'] = date('Y-m-d H:i:s');
        }
        // 内容移除则下架资源
        if ($status === 'content_removed') {
            DB::execute("UPDATE resources SET status='delisted' WHERE id=?", [(int)$d['resource_id']]);
        }
        $model->update($id, $update);

        $this->audit($id, 'dmca_action', ['status' => $status, 'resource_id' => (int)$d['resource_id']]);
        Flash::success(__('admin.dmca_status_updated'));
        return $this->back();
    }

    /** 售后列表 */
    public function disputes(): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $list = DB::query(
            "SELECT dp.*, p.price_paid, r.title AS resource_title,
                    b.username AS buyer_name, s.username AS seller_name
             FROM disputes dp
             JOIN resource_purchases p ON p.id = dp.purchase_id
             JOIN resources r ON r.id = p.resource_id
             JOIN users b ON b.id = dp.buyer_id
             JOIN users s ON s.id = dp.seller_id
             ORDER BY dp.created_at DESC LIMIT 100"
        );
        return $this->view('admin/disputes', [
            'title' => __('admin.dispute_management'),
            'list' => $list,
        ]);
    }

    /** 售后详情 */
    public function disputeShow(int $id): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $d = (new Dispute())->findWithDetail($id);
        if (!$d) return $this->abort(404, __('admin.dispute_not_found'));

        return $this->view('admin/dispute_show', [
            'title' => __('admin.dispute_title', ['id' => $id]),
            'd' => $d,
        ]);
    }

    /**
     * 管理员解决售后（退还手续费）。
     * - 全额退款：买家退回 price_paid（卖家退 seller_amount，平台退手续费）
     * - 部分退款：买家退回指定金额（卖家先退，超出部分由平台承担）
     * - 驳回：不退款
     * 全额退款时标记 refunded=1 并将许可证设为过期。
     */
    public function disputeResolve(int $id): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $model = new Dispute();
        $d = $model->findWithDetail($id);
        if (!$d) return $this->abort(404, __('admin.dispute_not_found'));
        if (!in_array($d['status'], ['admin_review','opened','seller_countered','buyer_countered','seller_responded'], true)) {
            Flash::error(__('admin.dispute_status_unresolvable'));
            return $this->back();
        }

        $action = $this->request->input('action', '');
        if (!in_array($action, ['refund','deny','partial'], true)) {
            Flash::error(__('common.invalid_action'));
            return $this->back();
        }

        $pricePaid = (float)$d['price_paid'];
        $sellerAmount = (float)($d['seller_amount'] ?? $pricePaid);
        $buyerId = (int)$d['buyer_id'];
        $sellerId = (int)$d['seller_id'];
        $purchaseId = (int)$d['purchase_id'];
        $note = __('moderation.dispute_admin_decision', ['id' => $id]);

        DB::begin();
        try {
            if ($action === 'refund') {
                // 全额退款（退还手续费）：买家退回 price_paid
                if ($pricePaid > 0) {
                    WalletService::refund($buyerId, $pricePaid, 'dispute', $id, $note);
                    self::debitSellerSafe($sellerId, $sellerAmount, $id);
                }
                $model->update($id, [
                    'status' => 'resolved_refund',
                    'refund_amount' => $pricePaid,
                    'proposed_amount' => null,
                    'admin_id' => Auth::id(),
                    'resolved_at' => date('Y-m-d H:i:s'),
                ]);
                DB::execute("UPDATE resource_purchases SET refunded=1 WHERE id=?", [$purchaseId]);
            } elseif ($action === 'partial') {
                $amount = (float)$this->request->input('refund_amount', 0);
                if ($amount <= 0 || $amount >= $pricePaid) {
                    DB::rollBack();
                    Flash::error(__('admin.refund_amount_invalid'));
                    return $this->back();
                }
                WalletService::refund($buyerId, $amount, 'dispute', $id, $note);
                $sellerPortion = min($amount, $sellerAmount);
                if ($sellerPortion > 0) {
                    self::debitSellerSafe($sellerId, $sellerPortion, $id);
                }
                $model->update($id, [
                    'status' => 'resolved_partial',
                    'refund_amount' => $amount,
                    'proposed_amount' => null,
                    'admin_id' => Auth::id(),
                    'resolved_at' => date('Y-m-d H:i:s'),
                ]);
            } else { // deny
                $model->update($id, [
                    'status' => 'resolved_denied',
                    'proposed_amount' => null,
                    'admin_id' => Auth::id(),
                    'resolved_at' => date('Y-m-d H:i:s'),
                ]);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('admin.arbitration_failed')));
            return $this->back();
        }

        // 通知买卖双方
        $label = $action === 'refund' ? __('dispute.full_refund_label') : ($action === 'partial' ? __('dispute.partial_refund_label') : __('moderation.rejected'));
        $refundAmt = $action === 'refund' ? $pricePaid : ($action === 'partial' ? (float)$this->request->input('refund_amount', 0) : 0);
        NotificationService::notify($buyerId, 'aftersales_resolved', [
            'dispute_id' => $id, 'resource_title' => $d['resource_title'] ?? '',
            'amount' => $refundAmt, 'label' => $label, 'by_admin' => true,
        ]);
        NotificationService::notify($sellerId, 'aftersales_resolved', [
            'dispute_id' => $id, 'resource_title' => $d['resource_title'] ?? '',
            'amount' => $refundAmt, 'label' => $label, 'by_admin' => true,
        ]);

        $this->audit($id, 'dispute_resolve', ['action' => $action]);
        Flash::success(__('admin.dispute_resolved'));
        return $this->back();
    }

    /** 安全扣卖家款（余额不足时置零） */
    private static function debitSellerSafe(int $sellerId, float $amount, int $disputeId): void
    {
        try {
            WalletService::debit($sellerId, $amount, 'refund', 'dispute', $disputeId, __('dispute.debit_remark'));
        } catch (\Throwable $e) {
            DB::execute("UPDATE wallets SET balance=0 WHERE user_id=?", [$sellerId]);
            Flash::info(__('admin.seller_balance_zeroed'));
        }
    }

    /** 审核队列列表 */
    public function moderation(): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $list = (new ModerationQueue())->listPending();
        return $this->view('admin/moderation', [
            'title' => __('admin.moderation_queue'),
            'list' => $list,
        ]);
    }

    /** 处理审核项 */
    public function moderationAction(int $id): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        $model = new ModerationQueue();
        $m = $model->find($id);
        if (!$m) return $this->abort(404, __('admin.moderation_item_not_found'));

        $action = $this->request->input('action', '');
        $map = ['approve' => 'approved', 'remove' => 'removed', 'ignore' => 'ignored'];
        if (!isset($map[$action])) {
            Flash::error(__('common.invalid_action'));
            return $this->back();
        }

        $status = $map[$action];
        $model->update($id, [
            'status' => $status,
            'handled_by' => Auth::id(),
            'handled_at' => date('Y-m-d H:i:s'),
        ]);

        // 移除则处理对应目标
        if ($status === 'removed') {
            $itemId = (int)$m['item_id'];
            switch ($m['item_type']) {
                case 'resource':
                    DB::execute("UPDATE resources SET status='delisted' WHERE id=?", [$itemId]);
                    break;
                case 'thread':
                    DB::execute("UPDATE threads SET deleted_at=NOW() WHERE id=?", [$itemId]);
                    break;
                case 'post':
                    DB::execute("UPDATE posts SET deleted_at=NOW() WHERE id=?", [$itemId]);
                    break;
                case 'review':
                    DB::execute("DELETE FROM resource_reviews WHERE id=?", [$itemId]);
                    break;
            }
        }

        $this->audit($id, 'moderation_action', ['action' => $action, 'item_type' => $m['item_type'], 'item_id' => (int)$m['item_id']]);
        Flash::success(__('admin.moderation_item_handled'));
        return $this->back();
    }

    /** 审计日志列表 */
    public function auditLogs(): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        [$whereSql, $params] = $this->auditFilter();
        $logs = DB::query(
            "SELECT al.*, u.username AS admin_name
             FROM audit_logs al
             JOIN users u ON u.id = al.admin_id
             WHERE {$whereSql}
             ORDER BY al.created_at DESC LIMIT 200",
            $params
        );
        return $this->view('admin/audit_logs', [
            'title' => __('admin.audit_logs'),
            'logs' => $logs,
            'filters' => [
                'q' => $this->request->query('q', ''),
                'action' => $this->request->query('action', ''),
                'from' => $this->request->query('from', ''),
                'to' => $this->request->query('to', ''),
            ],
        ]);
    }

    /** 导出审计日志 CSV（按当前筛选条件） */
    public function exportAuditLogs(): Response
    {
        if (!Auth::isAdmin()) return $this->abort(403, __('common.admin_only'));

        [$whereSql, $params] = $this->auditFilter();
        $rows = DB::query(
            "SELECT al.*, u.username AS admin_name
             FROM audit_logs al
             JOIN users u ON u.id = al.admin_id
             WHERE {$whereSql}
             ORDER BY al.created_at DESC LIMIT 5000",
            $params
        );

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM，避免 Excel 乱码
        fputcsv($out, [\App\Core\__('be.0176'), \App\Core\__('be.0158'), \App\Core\__('be.0201'), \App\Core\__('be.0200'), \App\Core\__('be.0240'), \App\Core\__('be.0159')]);
        foreach ($rows as $l) {
            fputcsv($out, [
                (string)$l['created_at'],
                (string)$l['action'],
                (string)($l['target_type'] ?? ''),
                (string)($l['target_id'] ?? ''),
                (string)($l['detail'] ?? ''),
                (string)($l['admin_name'] ?? ''),
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $resp = new Response();
        $resp->setHeader('Content-Type', 'text/csv; charset=UTF-8');
        $resp->setHeader('Content-Disposition', 'attachment; filename="audit-logs-' . date('Ymd-His') . '.csv"');
        $resp->setContent($csv);
        return $resp;
    }

    /** 组装审计日志筛选 SQL（关键词 / 操作 / 起止日期），返回 [whereSql, params] */
    private function auditFilter(): array
    {
        $where = ['1=1'];
        $params = [];

        $q = trim((string)$this->request->query('q', ''));
        if ($q !== '') {
            $where[] = '(al.detail LIKE ? OR al.target_type LIKE ? OR u.username LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $action = trim((string)$this->request->query('action', ''));
        if ($action !== '') {
            $keys = array_values(array_filter(array_map('trim', explode(',', $action)), fn($k) => $k !== ''));
            if ($keys) {
                $where[] = 'al.action IN (' . implode(',', array_fill(0, count($keys), '?')) . ')';
                foreach ($keys as $k) { $params[] = $k; }
            }
        }
        $from = trim((string)$this->request->query('from', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'al.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        $to = trim((string)$this->request->query('to', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'al.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        return [implode(' AND ', $where), $params];
    }

    /** 审计日志写入 */
    private function audit(int $targetId, string $action, array $detail): void
    {
        DB::insert(
            "INSERT INTO audit_logs (admin_id, action, target_type, target_id, detail) VALUES (?, ?, ?, ?, ?)",
            [Auth::id(), $action, 'stage6', $targetId, json_encode($detail, JSON_UNESCAPED_UNICODE)]
        );
    }
}
