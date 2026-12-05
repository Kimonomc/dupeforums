<?php /** 支付宝支付页（扫码）—— heiziyuan pay.html 结构 + PHP 数据绑定 + 轮询脚本保留 */
use App\Core\Auth;
use App\Core\View;
use function App\Core\{e, url, __};

$orderNo = $orderNo ?? '';
$amountRmb = $amountRmb ?? 0;
$amountGold = $amountGold ?? 0;
$qrCode = $qrCode ?? '';

$currentUser = Auth::user();
$acctName = (string)($currentUser['username'] ?? '');
$acctId = (int)($currentUser['id'] ?? 0);
$balGold = (float)($currentUser['balance'] ?? 0);



$script = <<<'HTML'
<script>
var orderNo = __ORDERNO__;
var STATUS_URL = __STATUSURL__;
var WALLET_URL = __WALLETURL__;
var PAYMSG = __PAYMSG__;
var remain = 900; // 15 分钟
var timer = setInterval(function() {
    remain--;
    if (remain <= 0) {
        clearInterval(timer);
        document.getElementById('countdown').textContent = PAYMSG.timeout;
        return;
    }
    var m = Math.floor(remain / 60);
    var s = remain % 60;
    document.getElementById('countdown').textContent = (m<10?'0':'')+m + ':' + (s<10?'0':'')+s;
}, 1000);

// 每 3 秒轮询订单状态
var pollTimer = setInterval(function() { checkStatus(true); }, 3000);

function checkStatus(silent) {
    fetch(STATUS_URL, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'order_no=' + encodeURIComponent(orderNo),
        credentials: 'same-origin'
    }).then(function(r){return r.json();}).then(function(data) {
        if (data.status === 'paid') {
            clearInterval(pollTimer);
            clearInterval(timer);
            document.getElementById('statusBox').innerHTML = '<p style="margin:0;color:var(--mint);font-size:1rem;font-weight:600">' + PAYMSG.paySuccess + '</p><p style="margin:4px 0 0;font-size:.8rem;color:var(--dim)">' + PAYMSG.arrived.replace('{n}', data.amount_gold) + '</p>';
            setTimeout(function() { if (window.dfGo) window.dfGo(WALLET_URL); else window.location.href = WALLET_URL; }, 2000);
        } else if (!silent) {
            alert(PAYMSG.notPaid);
        }
    }).catch(function(){});
}
// 静默导航离场时停掉倒计时与轮询，避免在已离开的页面上继续请求
if (typeof window.dfOnLeave === 'function') {
    window.dfOnLeave(function () { clearInterval(timer); clearInterval(pollTimer); });
}
</script>
HTML;
View::pushScript(str_replace(
    ['__ORDERNO__', '__STATUSURL__', '__WALLETURL__', '__PAYMSG__'],
    [
        json_encode($orderNo),
        json_encode(url('/alipay/status')),
        json_encode(url('/wallet')),
        json_encode([
            'paySuccess' => __('alipay.pay_success'),
            'arrived'    => __('alipay.arrived', ['n' => '{n}']),
            'notPaid'    => __('alipay.not_paid'),
            'timeout'    => __('alipay.timeout'),
        ], JSON_UNESCAPED_UNICODE),
    ],
    $script
));
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_c37654b2') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/wallet/recharge') ?>"><?= \App\Core\__('ui2.ui_76338a30') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_c52031b8') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_c52031b8') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_7c7a7018') ?></p></div>
    </div>
  </div>
  <div class="wrap">
    <div class="layout">
      <aside class="side">
        <div class="panel reveal">
          <div class="panel__h"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h11l3 3v13H5V4Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M8.5 11h7M8.5 15h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_6726640f') ?></div>
          <dl class="vf-akv">
            <div><dt><?= \App\Core\__('ui2.ui_81d26a30') ?></dt><dd>¥<?= e(number_format((float)$amountRmb, 2)) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_894df1b3') ?></dt><dd><?= e(number_format((float)$amountGold, 2)) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_28c9039f') ?></dt><dd><?= e(number_format($balGold, 2)) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_e6295b54') ?></dt><dd><?= e(number_format($balGold + (float)$amountGold, 2)) ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_e2cd1da6') ?></dt><dd><?= \App\Core\__('ui2.ui_201b734d') ?></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_d8a462f3') ?></dt><dd><span class="tag tag--plat"><?= \App\Core\__('ui2.ui_e36d0807') ?></span></dd></div>
            <div><dt><?= \App\Core\__('ui2.ui_094f1436') ?></dt><dd><?= e(date('Y-m-d H:i:s')) ?></dd></div>
          </dl>
        </div>


        <a class="btn btn--outline" style="width:100%" href="<?= url('/wallet') ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><rect x="3" y="6" width="18" height="13" rx="2.6" stroke="currentColor" stroke-width="1.9"/><path d="M3 10h18M16.5 14.5h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg><?= \App\Core\__('ui2.ui_e184e75c') ?></a>
      </aside>

      <div>
        <div class="pnl vf-pay reveal">
          <div class="vf-pay__top">
            <span class="vf-ordno"><?= e($orderNo) ?></span>
          </div>
          <div class="vf-amt">¥<?= e(number_format((float)$amountRmb, 2)) ?></div>
          <p class="vf-amt-sub">= <?= e(number_format((float)$amountGold, 2)) ?><?= \App\Core\__('ui2b.0092') ?></p>

          <div class="vf-qrbox">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=<?= urlencode($qrCode) ?>" alt="<?= e(__('alipay.qr_alt')) ?>" />
          </div>

          <div class="vf-cd" id="statusBox"><span><?= \App\Core\__('alipay.waiting') ?></span><b id="countdown">15:00</b></div>

          <div class="vf-acts">
            <a class="btn btn--primary wap-only" href="<?= e($qrCode) ?>" rel="nofollow"><?= \App\Core\__('ui2.ui_70ddbc0f') ?></a>
            <button class="btn btn--primary" type="button" onclick="checkStatus(false)"><?= \App\Core\__('ui2.ui_75e79cac') ?></button>
            <button class="btn btn--outline" type="button" onclick="checkStatus(true)"><?= \App\Core\__('ui2.ui_7a64a131') ?></button>
          </div>

          <p class="vf-note"><?= \App\Core\__('ui2b.0152') ?><?= \App\Core\__('alipay.auto_redirect') ?><?= \App\Core\__('ui2b.0103') ?><?= e($orderNo) ?>。</p>
        </div>
      </div>
    </div>
  </div>
</section>