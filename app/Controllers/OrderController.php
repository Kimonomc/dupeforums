<?php
namespace App\Controllers;

use App\Core\Controller;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use function App\Core\__;

class OrderController extends Controller
{
    public function index(): Response
    {
        $page = max(1, (int)$this->request->query('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        $total = (int)DB::scalar("SELECT COUNT(*) FROM orders WHERE buyer_id=?", [Auth::id()]);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $orders = DB::query(
            "SELECT o.*, r.title, r.slug, r.cover_image, r.currency, u.username AS seller_name
             FROM orders o
             JOIN resources r ON r.id = o.resource_id
             JOIN users u ON u.id = r.user_id
             WHERE o.buyer_id=?
             ORDER BY o.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            [Auth::id()]
        );
        return $this->view('orders/index', [
            'title' => __('order.my_orders_title'),
            'orders' => $orders,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    public function show(int $id): Response
    {
        $order = DB::queryOne(
            "SELECT o.*, r.title, r.slug, r.cover_image, r.file_path, r.is_free, r.version, r.currency,
                    u.username AS seller_name
             FROM orders o
             JOIN resources r ON r.id = o.resource_id
             JOIN users u ON u.id = r.user_id
             WHERE o.id=? AND o.buyer_id=?",
            [$id, Auth::id()]
        );
        if (!$order) return $this->abort(404, __('order.not_found'));
        // 查购买记录（下载有效期以 resource_purchases.expires_at 为准）
        $purchase = DB::queryOne("SELECT * FROM resource_purchases WHERE order_id=?", [$id]);
        // 首次下载时间（资源已交付 = 购买后第一次下载）
        $firstDownload = null;
        if ($purchase) {
            $firstDownload = DB::scalar(
                "SELECT MIN(created_at) FROM download_records WHERE resource_id=? AND user_id=? AND created_at >= ?",
                [$order['resource_id'], Auth::id(), $purchase['created_at']]
            );
        }

        return $this->view('orders/show', [
            'title' => __('order.order_no_label', ['id' => $id]),
            'order' => $order,
            'purchase' => $purchase,
            'firstDownload' => $firstDownload,
            'justPurchased' => ((string)$this->request->query('purchased', '') === '1'),
        ]);
    }
}
