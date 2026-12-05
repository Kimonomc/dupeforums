<?php /** 漏洞赏金范围页（公开）—— 覆盖范围 / 测试规则 / 报告方式 / 处理流程 / 安全港 */
use function App\Core\{__, e, url};

// 报告邮箱：与 .env 的 MAIL_FROM 一致；如需专用安全邮箱请在此处与语言键同步修改
$securityEmail = 'dupeforums@foxmail.com';


?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= e(__('bounty.crumb')) ?>">
      <a href="<?= url('/') ?>"><?= __('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= __('bounty.crumb') ?></span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= __('bounty.title') ?></h1>
        <p class="lead"><?= __('bounty.lead') ?></p>
      </div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/system') ?>"><?= __('system.title') ?></a></div>
    </div>

    <div class="bwrap">

      <!-- 概述 -->
      <div class="pnl reveal">
        <h3><?= __('bounty.ov_title') ?></h3>
        <p><?= __('bounty.ov_p1') ?></p>
        <p><?= __('bounty.ov_p2') ?></p>
      </div>

      <!-- 范围 -->
      <div class="pnl reveal">
        <h3><?= __('bounty.scope_title') ?></h3>
        <div class="bcol">
          <div class="bcard bcard--in">
            <h4><?= __('bounty.in_title') ?></h4>
            <ul>
              <li><?= __('bounty.in_1') ?></li>
              <li><?= __('bounty.in_2') ?></li>
              <li><?= __('bounty.in_3') ?></li>
              <li><?= __('bounty.in_4') ?></li>
              <li><?= __('bounty.in_5') ?></li>
              <li><?= __('bounty.in_6') ?></li>
            </ul>
          </div>
          <div class="bcard bcard--out">
            <h4><?= __('bounty.out_title') ?></h4>
            <ul>
              <li><?= __('bounty.out_1') ?></li>
              <li><?= __('bounty.out_2') ?></li>
              <li><?= __('bounty.out_3') ?></li>
              <li><?= __('bounty.out_4') ?></li>
              <li><?= __('bounty.out_5') ?></li>
              <li><?= __('bounty.out_6') ?></li>
              <li><?= __('bounty.out_7') ?></li>
              <li><?= __('bounty.out_8') ?></li>
            </ul>
          </div>
        </div>
      </div>

      <!-- 等级 -->
      <div class="pnl reveal">
        <h3><?= __('bounty.sev_title') ?></h3>
        <table class="btbl">
          <tr><th><?= __('bounty.sev_col_level') ?></th><th><?= __('bounty.sev_col_example') ?></th></tr>
          <tr><td><b><?= __('bounty.sev_c') ?></b></td><td><?= __('bounty.sev_c_e') ?></td></tr>
          <tr><td><b><?= __('bounty.sev_h') ?></b></td><td><?= __('bounty.sev_h_e') ?></td></tr>
          <tr><td><b><?= __('bounty.sev_m') ?></b></td><td><?= __('bounty.sev_m_e') ?></td></tr>
          <tr><td><b><?= __('bounty.sev_l') ?></b></td><td><?= __('bounty.sev_l_e') ?></td></tr>
        </table>
        <p style="margin-top:12px"><?= __('bounty.sev_note') ?></p>
      </div>

      <!-- 测试规则 -->
      <div class="pnl reveal">
        <h3><?= __('bounty.rules_title') ?></h3>
        <ol>
          <li><?= __('bounty.rule_1') ?></li>
          <li><?= __('bounty.rule_2') ?></li>
          <li><?= __('bounty.rule_3') ?></li>
          <li><?= __('bounty.rule_4') ?></li>
          <li><?= __('bounty.rule_5') ?></li>
          <li><?= __('bounty.rule_6') ?></li>
          <li><?= __('bounty.rule_7') ?></li>
        </ol>
      </div>

      <!-- 报告方式 -->
      <div class="pnl reveal">
        <h3><?= __('bounty.report_title') ?></h3>
        <table class="btbl">
          <tr><th><?= __('bounty.report_email_label') ?></th><td><a class="bmail" href="mailto:<?= e($securityEmail) ?>"><?= e($securityEmail) ?></a></td></tr>
          <tr><th><?= __('bounty.report_alt_label') ?></th><td><?= __('bounty.report_alt_val') ?></td></tr>
        </table>
        <h4><?= __('bounty.tpl_title') ?></h4>
        <pre class="bpre"><?= e(__('bounty.tpl_1')) . "\n" . e(__('bounty.tpl_2')) . "\n" . e(__('bounty.tpl_3')) . "\n" . e(__('bounty.tpl_4')) . "\n" . e(__('bounty.tpl_5')) . "\n" . e(__('bounty.tpl_6')) ?></pre>
        <p style="margin-top:12px"><?= __('bounty.report_p1') ?></p>
      </div>

      <!-- 处理流程 -->
      <div class="pnl reveal">
        <h3><?= __('bounty.resp_title') ?></h3>
        <ol>
          <li><?= __('bounty.resp_1') ?></li>
          <li><?= __('bounty.resp_2') ?></li>
          <li><?= __('bounty.resp_3') ?></li>
          <li><?= __('bounty.resp_4') ?></li>
        </ol>
      </div>

      <!-- 安全港 -->
      <div class="pnl reveal">
        <h3><?= __('bounty.sh_title') ?></h3>
        <p><?= __('bounty.sh_p1') ?></p>
        <p><?= __('bounty.sh_p2') ?></p>
      </div>

      <div class="pnl reveal" style="text-align:center">
        <p style="margin:0"><?= __('bounty.thanks') ?></p>
      </div>

    </div>
  </div>
</section>