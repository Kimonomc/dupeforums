<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use App\Services\RateLimiter;
use App\Services\VoucherService;
use function App\Core\url;

/**
 * 资源兑换券：我的券列表、统计与使用说明（原邀请页升级而来）。
 */
class VoucherController extends Controller
{

    /** 兑换码兑换资源兑换券（格式 XXXX-XXXX-XXXX） */
    public function redeemCode(): Response
    {
        $uid = (int)Auth::id();
        $raw = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$this->request->input('code', '')));
        if (strlen($raw) !== 12) {
            Flash::error(\App\Core\__('be.0076'));
            return $this->redirect('/invite');
        }
        $code = substr($raw, 0, 4) . '-' . substr($raw, 4, 4) . '-' . substr($raw, 8, 4);

        if (!RateLimiter::attempt($uid, 'redeem_voucher_code', 10)) {
            Flash::error(\App\Core\__('be.0160'));
            return $this->redirect('/invite');
        }

        $row = DB::queryOne("SELECT * FROM voucher_redeem_codes WHERE code=? LIMIT 1", [$code]);
        if (!$row) {
            Flash::error(\App\Core\__('be.0075'));
            return $this->redirect('/invite');
        }
        if ($row['status'] === 'used') {
            Flash::error(\App\Core\__('be.0229'));
            return $this->redirect('/invite');
        }
        if ($row['status'] === 'disabled') {
            Flash::error(\App\Core\__('be.0228'));
            return $this->redirect('/invite');
        }
        if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) <= time()) {
            Flash::error(\App\Core\__('be.0230'));
            return $this->redirect('/invite');
        }

        // 原子占用，防并发重复兑换
        $affected = DB::execute(
            "UPDATE voucher_redeem_codes SET status='used', used_by_user_id=?, used_at=NOW()
             WHERE id=? AND status='unused'",
            [$uid, (int)$row['id']]
        );
        if ($affected !== 1) {
            Flash::error(\App\Core\__('be.0227'));
            return $this->redirect('/invite');
        }

        $grantCount = max(1, min(50, (int)($row['voucher_count'] ?? 1)));
        $made = VoucherService::grant($uid, $grantCount, 'redeem_code');
        if ($made < 1) {
            // 发放失败则回滚占用
            DB::execute(
                "UPDATE voucher_redeem_codes SET status='unused', used_by_user_id=NULL, used_at=NULL WHERE id=?",
                [(int)$row['id']]
            );
            Flash::error(\App\Core\__('be.0066'));
            return $this->redirect('/invite');
        }

        Flash::success(\App\Core\__('be.0071', ['p0'=>$made]));
        return $this->redirect('/invite');
    }
    public function index(): Response
    {
        $uid = (int)Auth::id();
        $vouchers = DB::query(
            "SELECT * FROM vouchers WHERE user_id = ? ORDER BY id DESC LIMIT 100",
            [$uid]
        );
        return $this->view('vouchers/index', [
            'title' => \App\Core\__('be.0261'),
            'vouchers' => $vouchers,
            'stats' => VoucherService::statsFor($uid),
            'qqBound' => (bool)DB::scalar("SELECT qq_openid IS NOT NULL FROM users WHERE id = ?", [$uid]),
        ]);
    }
}
