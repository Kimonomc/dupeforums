<?php
namespace App\Controllers;

use App\Core\Controller;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use App\Services\WalletService;
use function App\Core\__;

class WalletController extends Controller
{
    public function show(): Response
    {
        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=?", [Auth::id()]);
        $recentTxs = DB::query(
            "SELECT * FROM wallet_transactions WHERE wallet_id=? ORDER BY created_at DESC LIMIT 10",
            [$wallet['id']]
        );

        // 铁锭余额与最近流水
        $user = DB::queryOne("SELECT iron_balance FROM users WHERE id=?", [Auth::id()]);
        $ironBalance = (int)($user['iron_balance'] ?? 0);
        $recentIronTxs = DB::query(
            "SELECT * FROM iron_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 10",
            [Auth::id()]
        );

        return $this->view('wallet/show', [
            'title' => __('wallet.title'),
            'wallet' => $wallet,
            'transactions' => $recentTxs,
            'ironBalance' => $ironBalance,
            'ironTransactions' => $recentIronTxs,
        ]);
    }

    /** 金锭详情：余额、充值入口、兑换、流水 */
    public function gold(): Response
    {
        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=?", [Auth::id()]);
        $recentTxs = DB::query(
            "SELECT * FROM wallet_transactions WHERE wallet_id=? ORDER BY created_at DESC LIMIT 10",
            [$wallet['id']]
        );
        return $this->view('wallet/gold', [
            'title'         => \App\Core\__('be.0278'),
            'wallet'        => $wallet,
            'transactions'  => $recentTxs,
        ]);
    }

    /** 铁锭详情：余额、签到/任务入口、流水 */
    public function iron(): Response
    {
        $user = DB::queryOne("SELECT iron_balance FROM users WHERE id=?", [Auth::id()]);
        $recentIronTxs = DB::query(
            "SELECT * FROM iron_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 10",
            [Auth::id()]
        );
        return $this->view('wallet/iron', [
            'title'            => \App\Core\__('be.0283'),
            'ironBalance'      => (int)($user['iron_balance'] ?? 0),
            'ironTransactions' => $recentIronTxs,
        ]);
    }

    public function deposit(): Response
    {
        $code = trim($this->request->input('code', ''));
        $back = (string)$this->request->input('back', '');
        if (!in_array($back, ['/wallet', '/wallet/gold'], true)) { $back = '/wallet/gold'; }
        if ($code === '') {
            Flash::error(__('wallet.recharge_code_required'));
            return $this->redirect($back);
        }
        $result = WalletService::deposit(Auth::id(), $code);
        if ($result['ok']) {
            Flash::success(__('wallet.recharge_success', ['amount' => number_format($result['amount'], 2)]));
        } else {
            Flash::error(__('wallet.recharge_failed', ['error' => $result['error']]));
        }
        return $this->redirect($back);
    }

    /** 金锭兑换铁锭页面（GET） */
    public function exchangeForm(): Response
    {
        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=?", [Auth::id()]);
        $user = DB::queryOne("SELECT iron_balance FROM users WHERE id=?", [Auth::id()]);
        $ironBalance = (int)($user['iron_balance'] ?? 0);

        return $this->view('wallet/exchange', [
            'title'       => \App\Core\__('be.0277'),
            'wallet'      => $wallet,
            'ironBalance' => $ironBalance,
        ]);
    }

    /**
     * 金锭单向兑换铁锭（POST）：1 金锭 = 50 铁锭。
     * 仅接受整数金锭；成功后回到兑换页并提示。
     */
    public function exchange(): Response
    {
        $gold = (int)$this->request->input('gold', 0);
        if ($gold <= 0) {
            Flash::error(\App\Core\__('be.0249'));
            return $this->redirect('/wallet/exchange');
        }
        $result = WalletService::exchangeGoldToIron(Auth::id(), $gold);
        if ($result['ok']) {
            Flash::success(\App\Core\__('be.0072', ['p0'=>$result['gold'], 'p1'=>$result['iron']]));
        } else {
            Flash::error(\App\Core\__('be.0070') . $result['error']);
        }
        return $this->redirect('/wallet/exchange');
    }

    public function transactions(): Response
    {
        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=?", [Auth::id()]);
        $page = max(1, (int)$this->request->query('page', 1));
        $perPage = 30;
        $offset = ($page - 1) * $perPage;

        [$whereSql, $params] = $this->txFilter((int)$wallet['id']);
        $total = (int)DB::scalar("SELECT COUNT(*) FROM wallet_transactions WHERE {$whereSql}", $params);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $txs = DB::query(
            "SELECT * FROM wallet_transactions WHERE {$whereSql} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        // 汇总（按 reason 聚合金额与笔数）：累计充值 / 累计消费 / 累计收入
        $sumRows = DB::query(
            "SELECT reason, COALESCE(SUM(amount),0) AS total, COUNT(*) AS cnt
             FROM wallet_transactions WHERE wallet_id=? GROUP BY reason",
            [$wallet['id']]
        );
        $sum = [];
        foreach ($sumRows as $row) {
            $sum[(string)$row['reason']] = ['total' => (float)$row['total'], 'count' => (int)$row['cnt']];
        }

        return $this->view('wallet/transactions', [
            'title' => __('wallet.transactions_page_title'),
            'wallet' => $wallet,
            'transactions' => $txs,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'sumDeposit' => $sum['deposit'] ?? ['total' => 0.0, 'count' => 0],
            'sumSpend' => $sum['purchase'] ?? ['total' => 0.0, 'count' => 0],
            'sumIncome' => $sum['sale'] ?? ['total' => 0.0, 'count' => 0],
            'filters' => [
                'reason' => $this->request->query('reason', ''),
                'from' => $this->request->query('from', ''),
                'to' => $this->request->query('to', ''),
                'q' => $this->request->query('q', ''),
            ],
        ]);
    }

    /** 导出当前筛选条件下的流水为 CSV */
    public function exportTransactions(): Response
    {
        $wallet = DB::queryOne("SELECT * FROM wallets WHERE user_id=?", [Auth::id()]);
        [$whereSql, $params] = $this->txFilter((int)$wallet['id']);
        $rows = DB::query(
            "SELECT * FROM wallet_transactions WHERE {$whereSql} ORDER BY created_at DESC LIMIT 5000",
            $params
        );

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM，避免 Excel 乱码
        fputcsv($out, [\App\Core\__('be.0194'), \App\Core\__('be.0207'), \App\Core\__('be.0279'), \App\Core\__('be.0053'), \App\Core\__('be.0241'), \App\Core\__('be.0112'), \App\Core\__('be.0176')]);
        foreach ($rows as $t) {
            fputcsv($out, [
                (int)$t['id'],
                $t['type'] === 'credit' ? \App\Core\__('be.0163') : \App\Core\__('be.0162'),
                number_format((float)$t['amount'], 2, '.', ''),
                number_format((float)$t['balance_after'], 2, '.', ''),
                (string)$t['reason'],
                (string)($t['note'] ?? ''),
                (string)$t['created_at'],
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $resp = new Response();
        $resp->setHeader('Content-Type', 'text/csv; charset=UTF-8');
        $resp->setHeader('Content-Disposition', 'attachment; filename="wallet-transactions-' . date('Ymd-His') . '.csv"');
        $resp->setContent($csv);
        return $resp;
    }

    /**
     * 组装流水筛选 SQL（类型 / 起止日期 / 关键词），返回 [whereSql, params]。
     */
    private function txFilter(int $walletId): array
    {
        $where = ['wallet_id = ?'];
        $params = [$walletId];

        $reason = trim((string)$this->request->query('reason', ''));
        if (in_array($reason, ['deposit', 'purchase', 'sale', 'refund', 'adjustment', 'exchange'], true)) {
            $where[] = 'reason = ?';
            $params[] = $reason;
        }
        $from = trim((string)$this->request->query('from', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        $to = trim((string)$this->request->query('to', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        $kw = trim((string)$this->request->query('q', ''));
        if ($kw !== '') {
            $where[] = '(COALESCE(note,\'\') LIKE ? OR reason LIKE ?)';
            $params[] = '%' . $kw . '%';
            $params[] = '%' . $kw . '%';
        }
        return [implode(' AND ', $where), $params];
    }
}
