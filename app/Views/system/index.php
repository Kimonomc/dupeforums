<?php /** 系统信息页（公开）—— 站点基本信息 / 内容统计 / 运行环境 / 版权声明 */
use function App\Core\{__, e, url};

$stats = $stats ?? [];
$env = $env ?? [];


?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= e(__('system.crumb')) ?>">
      <a href="<?= url('/') ?>"><?= __('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= __('system.crumb') ?></span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= __('system.title') ?></h1>
        <p class="lead"><?= __('system.lead') ?></p>
      </div>
      <div class="act"><a class="btn btn--outline" href="<?= url('/api') ?>"><?= __('api.title') ?></a></div>
    </div>

    <div class="sysgrid">
      <div class="pnl reveal">
        <div class="pnl__h"><h3><?= __('system.section_site') ?></h3></div>
        <ul class="sysrows">
          <li><b><?= __('system.k_name') ?></b><span>DupeForums</span></li>
          <li><b><?= __('system.k_url') ?></b><span><a href="<?= e($siteUrl ?? url('/')) ?>"><?= e($siteUrl ?? url('/')) ?></a></span></li>
          <li><b><?= __('system.k_lang') ?></b><span><?= __('system.v_lang') ?></span></li>
          <li><b><?= __('system.k_timezone') ?></b><span><?= e($timezone ?? '') ?> · UTC+8</span></li>
          <li><b><?= __('system.k_time') ?></b><span><?= e($serverTime ?? '') ?></span></li>
        </ul>
      </div>

      <div class="pnl reveal">
        <div class="pnl__h"><h3><?= __('system.section_env') ?></h3></div>
        <ul class="sysrows">
          <li><b><?= __('system.k_web') ?></b><span><?= e($env['web'] ?? '') ?></span></li>
          <li><b><?= __('system.k_php') ?></b><span>PHP <?= e($env['php'] ?? '') ?></span></li>
          <li><b><?= __('system.k_db') ?></b><span>MySQL <?= e($env['mysql'] ?? '') ?></span></li>
          <li><b><?= __('system.k_os') ?></b><span><?= e($env['os'] ?? '') ?></span></li>
        </ul>
      </div>
    </div>

    <div class="pnl reveal" style="margin-top:16px">
      <div class="pnl__h"><h3><?= __('system.section_stats') ?></h3></div>
      <div class="sysnum">
        <div><b><?= (int)($stats['users'] ?? 0) ?></b><em><?= __('system.s_users') ?></em></div>
        <div><b><?= (int)($stats['resources'] ?? 0) ?></b><em><?= __('system.s_resources') ?></em></div>
        <div><b><?= (int)($stats['categories'] ?? 0) ?></b><em><?= __('system.s_categories') ?></em></div>
        <div><b><?= (int)($stats['threads'] ?? 0) ?></b><em><?= __('system.s_threads') ?></em></div>
        <div><b><?= (int)($stats['posts'] ?? 0) ?></b><em><?= __('system.s_posts') ?></em></div>
        <div><b><?= (int)($stats['versions'] ?? 0) ?></b><em><?= __('system.s_versions') ?></em></div>
      </div>
    </div>

    <div class="pnl reveal" style="margin-top:16px">
      <div class="pnl__h"><h3><?= __('system.section_copyright') ?></h3></div>
      <p class="ahint" style="margin:0"><?= __('system.copyright_note') ?></p>
      <div class="syspow">
        © <?= date('Y') ?> DupeForums · <?= __('system.rights') ?><br />
        Powered by <strong>Kimonomc</strong>
      </div>
    </div>
  </div>
</section>