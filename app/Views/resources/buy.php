<?php /** 购买确认页 —— heiziyuan buy.html 结构（1:1 布局）+ PHP 数据绑定（支持金锭/铁锭双货币） */
use function App\Core\{__, e, url, csrf_field, money, iron, price, resource_url};

$r = $r ?? null;
$wallet = $wallet ?? null;
$platformFee = $platformFee ?? 0;
$sellerAmount = $sellerAmount ?? 0;
$currency = $r['currency'] ?? 'gold';
$isIron = $currency === 'iron';
$ironBalance = $ironBalance ?? 0;
$voucherCount = (int)($voucherCount ?? 0);
$emailVerified = $emailVerified ?? true;   // 邮箱未验证时兑换券不可用

if (!$r) {
    echo '<section class="page"><div class="wrap"><div class="empty"><h3>' . e(__('resource.not_found')) . '</h3></div></div></section>';
    return;
}

$isFree = !empty($r['is_free']);
$priceVal = (float)$r['price'];
$dur = (int)($r['license_duration'] ?? 30);
$goldBal = (float)($wallet['balance'] ?? 0);
$ironBal = (int)$ironBalance;
$feeRate = (float)(env('PLATFORM_FEE_RATE') ?: 0.10);
$bal = $isIron ? $ironBal : $goldBal;
// 兑换券可用于任意付费资源并全额抵扣，但需先完成邮箱验证
$canVoucher = !$isFree && $emailVerified && $voucherCount > 0;
$voucherLocked = !$isFree && !$emailVerified;
$enough = $isFree || $bal >= $priceVal || $canVoucher;
// 余额不足但有券时，默认勾选兑换券
$defaultVoucher = $canVoucher && $bal < $priceVal;
$voucherHours = App\Services\VoucherService::DOWNLOAD_HOURS;
$initial = mb_strtoupper(mb_substr((string)$r['title'], 0, 2, 'UTF-8'), 'UTF-8');
$isShopItem = (int)($r['id'] ?? 0) === -999;
$isShopActive = is_string($cardExpires ?? null) && $cardExpires !== '' && strtotime($cardExpires) > time();
$hasMonthCard = !empty($hasMonthCard);
$monthExp = (string)($cardExpires ?? '');
$monthDefault = $hasMonthCard && !$isShopItem;

// 页面专属样式（heiziyuan buy.html 页 <style> 原样迁移）


// 页面专属脚本（heiziyuan buy.html 页尾 <script> 原样迁移 + PHP 参数注入）
$feePct = (int)round($feeRate * 100);
ob_start(); ?>
<script>
(function(){
  'use strict';
  var PRICE = <?= json_encode($priceVal) ?>, FEE_RATE = <?= json_encode($feeRate) ?>, FEE_AMOUNT = <?= json_encode((float)$platformFee) ?>, SELLER_AMOUNT = <?= json_encode((float)$sellerAmount) ?>, GOLD = <?= json_encode($goldBal) ?>, IRON = <?= json_encode($ironBal) ?>, IS_FREE = <?= $isFree ? 'true' : 'false' ?>, IS_IRON = <?= $isIron ? 'true' : 'false' ?>, DUR = <?= (int)$dur ?>, HAS_CARD = <?= $monthDefault ? 'true' : 'false' ?>, CARD_EXP = <?= json_encode(mb_substr($monthExp, 0, 10)) ?>;
  var GOLD_ICON = '<?= e(url('/assets/icons/gold_ingot.png')) ?>', IRON_ICON = '<?= e(url('/assets/icons/iron_ingot.png')) ?>';

  var confirmBtn = document.getElementById('confirmBtn');
  var eula = document.getElementById('eula');
  var eulaHint = document.getElementById('eulaHint');
  var sumLic = document.getElementById('sumLic');
  var sumCur = document.getElementById('sumCur');
  var sumTotal = document.getElementById('sumTotal');
  var sumBal = document.getElementById('sumBal');
  var sumAfter = document.getElementById('sumAfter');
  var goldRow = document.getElementById('goldRow');
  var platFeeRow = document.getElementById('platFee');
  var sellerRow = document.getElementById('sellerInc');

  function money(n){ return Number(n).toFixed(2); }
  function ingot(icon, alt, txt){ return '<img class="ingot" src="' + icon + '" alt="' + alt + '" width="16" height="16" /> ' + txt; }

  /* 支付方式选择（金锭 / 铁锭 / 资源兑换券），并把结果同步到表单隐藏域 */
  var payHidden = document.getElementById('payWithHidden');
  var payOpts = [].slice.call(document.querySelectorAll('input[name="pay_ui"]'));
  function licText(){ return DUR > 0 ? DUR + ' 天' : '永久'; }
  function syncPay(){
    var val = 'gold';
    payOpts.forEach(function(x){
      x.closest('.pay').classList.toggle('on', x.checked);
      if (x.checked) val = x.value;
    });
    if (payHidden) payHidden.value = val;
    var isV = val === 'voucher', isC = val === 'month_card', iron = val === 'iron', bal = iron ? IRON : GOLD;
    if (sumCur) sumCur.textContent = isC ? '下载卡' : (isV ? '兑换券' : (iron ? '铁锭余额' : '金锭余额'));
    if (sumLic) sumLic.textContent = isC ? ('至 ' + CARD_EXP) : (isV ? '24 小时（券）' : licText());
    if (sumTotal) sumTotal.innerHTML = isC
      ? '<span style="color:#2E7D32">免费</span>'
      : (isV
      ? '<span style="color:#2E7D32">免费 · 券全额抵扣</span>'
      : ingot(iron ? IRON_ICON : GOLD_ICON, iron ? '铁锭' : '金锭', iron ? String(Math.round(PRICE)) : money(PRICE)));
    if (sumBal) sumBal.textContent = (iron ? bal : money(bal)) + (iron ? ' 铁锭' : ' 金锭');
    if (sumAfter) sumAfter.textContent = isC
      ? ((iron ? bal : money(bal)) + (iron ? ' 铁锭' : ' 金锭'))
      : (isV
      ? (money(GOLD) + ' 金锭')
      : ((iron ? (bal - Math.round(PRICE)) : money(bal - PRICE)) + (iron ? ' 铁锭' : ' 金锭')));
    if (platFeeRow) platFeeRow.textContent = (isV || isC) ? '0.00' : (iron ? String(Math.round(FEE_AMOUNT)) : money(FEE_AMOUNT));
    if (sellerRow) sellerRow.textContent = (isV || isC) ? '0.00' : (iron ? String(Math.round(SELLER_AMOUNT)) : money(SELLER_AMOUNT));
    if (confirmBtn && !IS_FREE) confirmBtn.textContent = isC ? '使用包月下载卡兑换' : (isV ? '使用兑换券兑换' : ('<?= e(__('resource.confirm_pay')) ?> ' + (IS_IRON ? (String(Math.round(PRICE)) + ' 铁锭') : (money(PRICE) + ' 金锭'))));
  }
  payOpts.forEach(function(r){ r.addEventListener('change', syncPay); });
  syncPay();

  /* 使用协议勾选 → 启用 / 禁用支付按钮 */
  if (eula && confirmBtn) {
    eula.addEventListener('change', function(){
      confirmBtn.disabled = !eula.checked;
      if (eulaHint) eulaHint.textContent = eula.checked ? '已同意使用协议，可点击「确认支付」完成购买。' : '请先勾选同意使用协议后即可支付。';
    });
  }

  })();
</script>
<?php App\Core\View::pushScript((string)ob_get_clean()); ?>

<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/resources') ?>"><?= \App\Core\__('resource.market') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= resource_url($r) ?>"><?= e($r['title']) ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= \App\Core\__('resource.confirm_buy') ?></span>
    </nav>

    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('resource.confirm_buy') ?></h1>
        <p class="lead"><?= \App\Core\__('ui2.ui_2b4bb677') ?></p>
      </div>
      <div class="act">
        <a class="btn btn--outline" href="<?= resource_url($r) ?>"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="15" height="15"><path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?= \App\Core\__('resource.back_to_resource') ?></a>
      </div>
    </div>

    <div class="buygrid">
      <!-- ============ 主栏：订单确认 ============ -->
      <div>
        <!-- 资源摘要 -->
        <div class="pnl reveal">
          <div class="buyhead">
            <span class="cv">
              <?php if (!empty($r['cover_image'])): ?>
              <img src="<?= e(url('/' . ltrim($r['cover_image'], '/'))) ?>" alt="<?= e($r['title']) ?><?= \App\Core\__('ui2b.0086') ?>" />
              <?php else: ?>
              <b><?= e($initial) ?></b>
              <?php endif; ?>
            </span>
            <div class="bh">
              <h1><?= e($r['title']) ?> <span class="dv">v<?= e($r['version']) ?></span></h1>
              <p class="meta"><?= \App\Core\__('resource.author_label') ?> <a href="<?= url('/member/' . (int)$r['user_id']) ?>"><?= e($r['author_name'] ?? '') ?></a><?php if (!empty($r['category_name'])): ?> · <?= \App\Core\__('common.category') ?>: <a href="<?= url('/categories/' . e($r['category_slug'] ?? '')) ?>"><?= e($r['category_name']) ?></a><?php endif; ?> · <?= \App\Core\__('resource.sales') ?> <?= (int)($r['sales_count'] ?? 0) ?></p>

            </div>
          </div>

          <table class="ptable">
            <tr><td><?= \App\Core\__('resource.resource_price') ?></td><td><?= $isFree ? __('common.free') : price($priceVal, $currency) ?></td></tr>
          </table>
        </div>

        <?php if (!$isFree): ?>
        <!-- 下载有效期 -->
        <div class="pnl reveal">
          <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2.4" stroke="currentColor" stroke-width="1.9"/><path d="M8.5 12.2l2.4 2.4 4.6-4.8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg> <?= \App\Core\__('ui2.ui_784de834') ?></h3><span class="sp"><?= $monthDefault ? \App\Core\__('ui2c.0045') : \App\Core\__('ui2c.0237') ?></span></div>
          <?php if ($monthDefault): ?>
          <p class="mutedx" style="margin-top:0"><?= \App\Core\__('ui2.ui_a99ea88f') ?> <b><?= e(mb_substr($monthExp, 0, 10)) ?></b>。</p>
          <?php elseif ($dur > 0): ?>
          <p class="mutedx" style="margin-top:0"><?= \App\Core\__('ui2.ui_adb40ca4') ?> <b><?= (int)$dur ?><?= \App\Core\__('ui2b.0044') ?></b><?= \App\Core\__('ui2.ui_db0cecbb') ?></p>
          <?php else: ?>
          <p class="mutedx" style="margin-top:0"><?= \App\Core\__('ui2.ui_1ef6f9dd') ?></p>
          <?php endif; ?>
        </div>

        <!-- 支付方式 -->
        <div class="pnl reveal">
          <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.2" stroke="currentColor" stroke-width="1.9"/><path d="M15.4 6.3a5 5 0 0 1 0 9.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_e2cd1da6') ?></h3></div>
          <div class="paylist">
            <?php if ($hasMonthCard && !$isShopItem): ?>
            <label class="pay on">
              <input type="radio" name="pay_ui" value="month_card" checked />
              <span class="tx"><b><?= \App\Core\__('ui2.ui_02f95896') ?></b><span><?= \App\Core\__('ui2b.0154') ?><?= e(mb_substr($monthExp, 0, 10)) ?>）。</span></span>
              <span class="bl vch"><?= \App\Core\__('ui2.ui_75990024') ?></span>
            </label>
            <?php endif; ?>
            <label class="pay<?= $isIron ? ' off' : ($defaultVoucher ? '' : ' on') ?>">
              <input type="radio" name="pay_ui" value="gold" <?= $isIron ? 'disabled' : ($monthDefault ? '' : ($defaultVoucher ? '' : 'checked')) ?> />
              <span class="tx"><b><?= \App\Core\__('ui2.ui_e6829ec4') ?></b><span><?= $isIron ? \App\Core\__('ui2c.0148') : \App\Core\__('ui2c.0049') ?></span></span>
              <span class="bl"><?= money($goldBal) ?></span>
            </label>
            <?php if (!$isShopItem): ?>
            <label class="pay<?= $isIron ? ($defaultVoucher ? '' : ' on') : ' off' ?>">
              <input type="radio" name="pay_ui" value="iron" <?= $isIron ? ($monthDefault ? '' : ($defaultVoucher ? '' : 'checked')) : 'disabled' ?> />
              <span class="tx"><b><?= \App\Core\__('ui2.ui_58f82218') ?></b><span><?= $isIron ? \App\Core\__('ui2c.0194') : \App\Core\__('ui2c.0149') ?></span></span>
              <span class="bl"><?= iron($ironBal) ?></span>
            </label>
            <?php endif; ?>
            <?php if (!$isShopItem): ?>
            <label class="pay<?= $canVoucher ? ($defaultVoucher ? ' on' : '') : ' off' ?>">
              <input type="radio" name="pay_ui" value="voucher" <?= $canVoucher ? ($monthDefault ? '' : ($defaultVoucher ? 'checked' : '')) : 'disabled' ?> />
              <span class="tx"><b><?= \App\Core\__('ui2.ui_eaf353aa') ?></b><span><?php
                if ($voucherLocked) {
                    echo __('email_verify.voucher_locked_desc');
                } elseif ($canVoucher) {
                    echo \App\Core\__('ui2c.0043') . (int)$voucherHours . \App\Core\__('ui2c.0015');
                } else {
                    echo \App\Core\__('ui2c.0151');
                }
              ?></span></span>
              <span class="bl vch"><?= $voucherLocked ? __('email_verify.voucher_locked_badge') : (int)$voucherCount . \App\Core\__('ui2c.0017') ?></span>
            </label>
            <?php endif; ?>
          </div>
          <?php if ($voucherLocked): ?>
          <p class="mutedx"><?= \App\Core\__('email_verify.need_verify_for_voucher') ?> <a href="<?= url('/notifications') ?>"><?= \App\Core\__('email_verify.go_verify') ?></a></p>
          <?php elseif ($canVoucher): ?>
          <p class="mutedx"><?= \App\Core\__('ui2b.0117') ?><?= (int)App\Services\VoucherService::VALID_DAYS ?><?= \App\Core\__('ui2b.0045') ?><?= (int)$voucherHours ?><?= \App\Core\__('ui2b.0051') ?></p>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- 使用协议 + 余额不足提示 + 操作 -->
        <div class="pnl reveal">
          <div class="pnl__h"><h3><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 12h7M9 16h4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg> <?= \App\Core\__('ui2.ui_2a50996e') ?></h3></div>

          <form method="post" action="<?= url('/resources/' . (int)$r['id'] . '/buy') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="pay_with" id="payWithHidden" value="<?= $isFree ? 'free' : ($monthDefault ? 'month_card' : ($isIron ? 'iron' : ($defaultVoucher ? 'voucher' : 'gold'))) ?>" />

            <div class="flash error" id="buyError" style="<?= $enough ? 'display:none' : '' ?>">
              <?= \App\Core\__('resource.insufficient_balance') ?><?= $isIron ? __('resource.earn_iron') : __('resource.recharge') ?>。<?= \App\Core\__('resource.current_balance') ?> <b id="errBal"><?= $isIron ? e(number_format($ironBal)) : e(number_format($goldBal, 2)) ?></b> <?= $isIron ? __('resource.iron') : __('resource.gold') ?>，<?= \App\Core\__('resource.need') ?> <b><?= $isFree ? __('common.free') : price($priceVal, $currency) ?></b>。
            </div>

            <label class="eula">
              <input type="checkbox" id="eula" name="agree_license" value="1" />
              <span><?= \App\Core\__('ui2.ui_48ee610f') ?></span>
            </label>

            <ul class="benefits">
              <li><?= \App\Core\__('resource.benefit1') ?></li>
              <?php if (!$isFree): ?><li><?= \App\Core\__('resource.benefit2') ?></li><?php endif; ?>
              <li><?= \App\Core\__('resource.benefit3') ?></li>
            </ul>

            <div class="acts" id="buyConfirm" style="<?= $enough ? '' : 'display:none' ?>">
              <button class="btn btn--primary" type="submit" id="confirmBtn" disabled><?= $isFree ? __('resource.confirm_get_free') : ($monthDefault ? \App\Core\__('ui2c.0046') : ($defaultVoucher ? \App\Core\__('ui2c.0044') : __('resource.confirm_pay') . ' ' . price($priceVal, $currency))) ?></button>
              <a class="btn btn--ghost" href="<?= resource_url($r) ?>"><?= \App\Core\__('common.cancel') ?></a>
            </div>
            <p class="mutedx" id="eulaHint" style="<?= $enough ? '' : 'display:none' ?>"><?= \App\Core\__('ui2.ui_1c3b79d9') ?></p>

            <div class="acts go-recharge" id="goRecharge" style="<?= $enough ? '' : 'display:flex' ?>">
              <?php if (!$isIron): ?><a class="btn btn--primary" href="<?= url('/wallet') ?>"><?= \App\Core\__('resource.go_recharge') ?></a><?php endif; ?>
              <a class="btn btn--outline" href="<?= resource_url($r) ?>"><?= \App\Core\__('resource.back_to_resource') ?></a>
            </div>
          </form>
        </div>
      </div>

      <!-- ============ 侧栏：订单摘要 ============ -->
      <aside class="bside">
        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_6726640f') ?></h3></div>
          <div class="sum">
            <div class="no"><span><?= \App\Core\__('ui2.ui_6d5a15aa') ?></span><b>-</b></div>
            <div><span><?= \App\Core\__('ui2.ui_fc89b373') ?></span><?= e(substr($r['title'], 0, 30)) ?>...</div>
            <div><span><?= \App\Core\__('ui2.ui_ae48dddc') ?></span><b><?= e($r['author_name'] ?? '') ?></b></div>
            <div><span><?= \App\Core\__('ui2.ui_784de834') ?></span><b id="sumLic"><?= $monthDefault ? \App\Core\__('ui2c.0211') . e(mb_substr($monthExp, 0, 10)) : ($defaultVoucher ? (int)$voucherHours . \App\Core\__('ui2c.0016') : ($dur > 0 ? (int)$dur . \App\Core\__('ui2c.0013') : \App\Core\__('ui2c.0168'))) ?></b></div>
            <div><span><?= \App\Core\__('ui2.ui_e2cd1da6') ?></span><b id="sumCur"><?= $monthDefault ? \App\Core\__('ui2c.0069') : ($defaultVoucher ? \App\Core\__('ui2c.0227') : ($isIron ? \App\Core\__('ui2c.0247') : \App\Core\__('ui2c.0244'))) ?></b></div>
            <div class="tot"><span><?= \App\Core\__('ui2.ui_c590b52a') ?></span><b id="sumTotal"><?= $monthDefault ? '<span style="color:#2E7D32">免费 · 包月卡抵扣</span>' : ($defaultVoucher ? '<span style="color:#2E7D32">免费 · 券全额抵扣</span>' : ($isFree ? __('common.free') : price($priceVal, $currency))) ?></b></div>
             <?php if (!$isFree): ?><div><span><?= \App\Core\__('ui2.ui_28c9039f') ?></span><b id="sumBal"><?= $isIron ? e(number_format($ironBal)) . \App\Core\__('ui2c.0025') : e(number_format($goldBal, 2)) . \App\Core\__('ui2c.0024') ?></b></div><?php endif; ?>
          </div>
          <p class="mutedx"><?= \App\Core\__('ui2.ui_09488267') ?></p>
        </div>

        <div class="pnl reveal">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_9062c038') ?></h3></div>
          <?php if ($isShopItem): ?>
          <ul class="benefits" style="margin-top:0">
            <li><?= \App\Core\__('ui2.ui_17cce524') ?></li>
            <li><?= \App\Core\__('ui2.ui_f88cb519') ?></li>
          </ul>
          <?php else: ?>
          <ul class="benefits" style="margin-top:0">
            <li><?= \App\Core\__('resource.benefit1') ?></li>
            <li><?= \App\Core\__('resource.benefit3') ?></li>
          </ul>
          <?php endif; ?>
        </div>
      </aside>
    </div>
  </div>
</section>
