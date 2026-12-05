<?php /** 金锭兑换铁锭（简洁版） */
use function App\Core\{e, url, csrf_field, money};

$wallet = $wallet ?? null;
$goldBalance = (float)($wallet['balance'] ?? 0);
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>"><a href="<?= url('/') ?>"><?= \App\Core\__('ui2.ui_a71f3928') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><a href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_c37654b2') ?></a><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= \App\Core\__('ui2.ui_3950d519') ?></span></nav>
    <div class="pagehead">
      <div><h1><?= \App\Core\__('ui2.ui_3950d519') ?></h1><p class="lead"><?= \App\Core\__('ui2.ui_079a9d38') ?></p></div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/wallet') ?>"><?= \App\Core\__('ui2.ui_9a7e5374') ?></a></div>
    </div>
  </div>
  <div class="wrap">
    <div class="acct">
      <?php require __DIR__ . '/../partials/acct_nav.php'; ?>
      <div>
        <div class="pnl reveal ex-simple">
          <div class="pnl__h"><h3><?= \App\Core\__('ui2.ui_d1dcc2e9') ?></h3><span class="sp"><?= \App\Core\__('ui2.ui_19ed05fd') ?></span></div>

          <div class="ex-bal"><span class="lb"><?= \App\Core\__('ui2.ui_dade65c3') ?></span><span class="v"><?= money($goldBalance) ?></span></div>

          <form method="post" action="<?= url('/wallet/exchange') ?>" id="exForm">
            <?= csrf_field() ?>
            <label class="alabel" for="ex-gold"><?= \App\Core\__('ui2.ui_f06bf63e') ?></label>
            <div class="ex-row">
              <input class="ainput" id="ex-gold" name="gold" type="number" min="1" step="1" inputmode="numeric" placeholder="<?= \App\Core\e(\App\Core\__('ui2.ui_3d0bcdee')) ?>" required>
              <button class="btn btn--primary" type="submit" id="ex-submit"><?= \App\Core\__('ui2.ui_d1dcc2e9') ?></button>
            </div>
            <p class="ex-hint"><?= \App\Core\__('ui2.ui_701cbf3a') ?> <b id="ex-iron">0</b> <?= \App\Core\__('ui2.ui_b2436657') ?> <b id="ex-left"><?= e(number_format($goldBalance, 2)) ?></b> <?= \App\Core\__('ui2.ui_482c2218') ?></p>
          </form>

          <p class="ex-note"><?= \App\Core\__('ui2.ui_9c575112') ?></p>
        </div>
      </div>
    </div>
  </div>
</section>
<script>
(function(){
  var form=document.getElementById('exForm');
  if(!form) return;
  var input=document.getElementById('ex-gold');
  var iron=document.getElementById('ex-iron');
  var left=document.getElementById('ex-left');
  var submit=document.getElementById('ex-submit');
  var balance=<?= json_encode($goldBalance) ?>;
  var RATE=50, max=Math.floor(balance);

  if(max<=0){ input.disabled=true; submit.disabled=true; submit.textContent='余额不足'; }

  function refresh(){
    var raw=parseFloat(input.value);
    if(isNaN(raw)||raw<0) raw=0;
    var usable=Math.min(Math.floor(raw),max);
    iron.textContent=usable*RATE;
    left.textContent=Math.max(balance-usable,0).toFixed(2);
  }
  input.addEventListener('input',refresh);
  form.addEventListener('submit',function(e){
    var raw=parseFloat(input.value);
    if(isNaN(raw)||raw<=0){ e.preventDefault(); alert('请输入至少 1 个整数金锭'); return; }
    if(!Number.isInteger(raw)){ e.preventDefault(); alert('请输入整数金锭（不支持小数）'); return; }
    if(raw>balance){ e.preventDefault(); alert('金锭余额不足，当前最多可兑换 '+max+' 金锭'); return; }
    if(!confirm('确认将 '+raw+' 金锭兑换为 '+(raw*RATE)+' 铁锭？\n单向兑换，无法撤销。')){ e.preventDefault(); }
  });
  refresh();
})();
</script>
