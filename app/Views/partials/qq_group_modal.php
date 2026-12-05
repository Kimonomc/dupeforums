<?php /** 通用弹窗：引导优先前往 QQ 群获得更快响应（催更 / 购买成功后复用） */
$qqAuto = $qqAuto ?? false;
$qqTitle = $qqTitle ?? \App\Core\__('ui2c.0129');
$qqText  = $qqText  ?? '加入官方 QQ 群 <b>1040409281</b>，作者与管理员能第一时间看到你的需求，响应更快。<br>群内还可领取 2 张资源兑换券。';
$qqConfirmLabel = $qqConfirmLabel ?? \App\Core\__('ui2c.0179');
$qqSkipLabel = $qqSkipLabel ?? \App\Core\__('ui2c.0233');
?>

<div class="qqmodal" id="qqGroupModal" data-auto="<?= $qqAuto ? '1' : '0' ?>" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="qqGroupModalTitle">
  <div class="qqmodal__mask" data-qq-close></div>
  <div class="qqmodal__card">
    <div class="qqmodal__ico">🚀</div>
    <h3 class="qqmodal__title" id="qqGroupModalTitle"><?= $qqTitle ?></h3>
    <p class="qqmodal__text"><?= $qqText ?></p>
    <a class="qqmodal__btn qqmodal__btn--primary" href="https://qm.qq.com/q/TOGLCZG1WO" target="_blank" rel="noopener"><?= $qqConfirmLabel ?></a>
    <button type="button" class="qqmodal__btn qqmodal__btn--ghost" data-qq-skip><?= $qqSkipLabel ?></button>
  </div>
</div>
<script>
(function(){
  var modal=document.getElementById('qqGroupModal');
  if(!modal)return;
  var skipHref=null;
  function open(href){
    skipHref=href||null;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden','false');
  }
  function close(){
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden','true');
    skipHref=null;
  }
  window.dfQQModal={open:open,close:close};
  modal.addEventListener('click',function(ev){
    if(ev.target.closest('[data-qq-close]')){close();return;}
    if(ev.target.closest('[data-qq-skip]')){
      ev.preventDefault();
      var go=skipHref;
      close();
      if(go){location.href=go;}
    }
  });
  document.addEventListener('keydown',function(ev){if(ev.key==='Escape'){close();}});
  if(modal.getAttribute('data-auto')==='1'){
    setTimeout(function(){open(null);},350);
  }
})();
</script>
