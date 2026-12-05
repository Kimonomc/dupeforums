<?php /** 第三方任务详情页 */
use function App\Core\{e, url, csrf_field, __};
$task = $task ?? [];
$ironBalance = $ironBalance ?? 0;
$goldBalance = $goldBalance ?? 0;
$rewardLabel = (int)($task['reward_voucher'] ?? 0) > 0
    ? (int)$task['reward_voucher'] . \App\Core\__('ui2c.0019')
    : (((float)($task['reward_gold'] ?? 0) > 0)
        ? rtrim(rtrim(number_format((float)$task['reward_gold'], 2, '.', ''), '0'), '.') . \App\Core\__('ui2c.0024')
        : (int)($task['reward_iron'] ?? 0) . \App\Core\__('ui2c.0025'));
$providerName = trim((string)($task['provider_name'] ?? '')) ?: 'OpenRouter';
$providerKeyUrl = trim((string)($task['provider_key_url'] ?? ''));
$status = $task['submit_status'] ?? null;
$requirements = (int)($task['requires_proof'] ?? 0) === 1;
$goUrl = url('/tasks/' . (int)$task['id'] . '/go');
$external = (string)($task['external_url'] ?? '');
$steps = trim((string)($task['instructions'] ?? ''));
if ($steps === '') {
    $steps = \App\Core\__('ui2c.0066');
}
$lines = preg_split("/\r\n|\n|\r/", $steps);
$linkify = static function (string $text): string {
    $escaped = e($text);
    return preg_replace('~(https?://[^\s<]+)~i', '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>', $escaped);
};
?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= \App\Core\e(\App\Core\__('ui2.ui_a14f4080')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <a href="<?= url('/tasks') ?>"><?= \App\Core\__('profile.task_center') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span><?= e($task['name']) ?></span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= e($task['name']) ?></h1>
        <p class="lead"><?= e($task['description']) ?></p>
      </div>
      <div class="act"><a class="btn btn--primary" href="<?= url('/tasks') ?>"><?= \App\Core\__('ui2.ui_06d546bf') ?></a></div>
    </div>
  </div>

  <div class="wrap">
    <div class="panel reveal" style="max-width:920px">
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid var(--line)">
        <span class="tag tag--soft"><?= \App\Core\__('ui2.ui_ccbbc668') ?></span>
        <span class="reward" style="display:flex;align-items:center;gap:6px"><?= e($rewardLabel) ?></span>
        
      <?php if ($status === 'approved'): ?><span class="tag tag--mint"><?= \App\Core\__('ui2.ui_1cbcc03c') ?></span>
        <?php elseif ($status === 'pending'): ?><span class="tag tag--soft"><?= \App\Core\__('ui2.ui_df071c74') ?></span>
        <?php elseif ($status === 'rejected'): ?><span class="tag tag--hot"><?= \App\Core\__('ui2.ui_a6ed5893') ?></span>
        <?php else: ?><span class="tag tag--soft"><?= \App\Core\__('ui2.ui_838b5108') ?></span><?php endif; ?>
      </div>

      <h2 style="font-size:1.05rem;margin:18px 0 10px"><?= \App\Core\__('ui2.ui_1ba699b3') ?></h2>
      <ol style="margin:0 0 6px;padding-left:1.2em;line-height:1.9">
        <?php foreach ($lines as $line): if (trim($line) === '') continue; ?>
        <li><?= $linkify(trim($line)) ?></li>
        <?php endforeach; ?>
      </ol>

      <?php if ($external !== ''): ?>
      <div style="margin:16px 0 4px">
        <a class="btn btn--primary" href="<?= e($goUrl) ?>" target="_blank" rel="noopener">
          <?= \App\Core\__('ui2.ui_df504150') ?>
        </a>
        <div class="mono" style="margin-top:8px;color:var(--faint);word-break:break-all"><?= e($external) ?></div>
      </div>
      <?php endif; ?>

      <?php if ($requirements): ?>
      <h2 style="font-size:1.05rem;margin:22px 0 10px"><?= \App\Core\__('ui2b.0146') ?><?= e($task['proof_label'] ?: \App\Core\__('ui2c.0061')) ?></h2>
      <?php if ($status === 'approved'): ?>
        <div class="mono" style="color:var(--mint);margin-bottom:6px"><?= \App\Core\__('ui2.ui_f7e89b39') ?></div>
      <?php elseif ($status === 'pending'): ?>
        <div class="mono" style="color:var(--faint);margin-bottom:6px"><?= \App\Core\__('ui2b.0120') ?><?= e($task['submit_time']) ?><?= \App\Core\__('ui2b.0058') ?></div>
      <?php else: ?>
        <?php if ($status === 'rejected'): ?>
        <div class="mono" style="color:var(--hot);margin-bottom:10px"><?= \App\Core\__('ui2b.0107') ?><?= !empty($task['submit_note']) ? '：' . e($task['submit_note']) : '' ?><?= \App\Core\__('ui2b.0195') ?></div>
        <?php endif; ?>
      <form method="post" action="<?= url('/tasks/' . (int)$task['id'] . '/submit') ?>" style="margin:0">
        <?= csrf_field() ?>
        <label style="display:flex;gap:8px;align-items:flex-start;font-size:.9rem;line-height:1.6;margin-bottom:12px;cursor:pointer">
          <input type="checkbox" name="consent" value="1" required style="margin-top:.35em" />
          <span><?= \App\Core\__('ui2.ui_cb1630a8') ?></span>
        </label>
        <details style="margin:0 0 12px;background:var(--paper-2);border:1px solid var(--line);border-radius:12px;padding:0 14px">
          <summary style="cursor:pointer;font-weight:700;padding:12px 0;font-size:.92rem;list-style-position:inside"><?= \App\Core\__('ui2.ui_ffeb4508') ?></summary>
          <ul style="margin:0;padding:0 0 12px 1.15em;line-height:1.85;font-size:.9rem">
          <li><?= \App\Core\__('ui2b.0155') ?><?= e($providerName) ?><?= \App\Core\__('ui2b.0057') ?></li>
          <li><?= \App\Core\__('ui2.ui_99fff11f') ?></li>
          <li><?= \App\Core\__('ui2b.0115') ?><?= $providerKeyUrl !== '' ? '<a href="' . e($providerKeyUrl) . '" target="_blank" rel="noopener">' . e($providerName) . ' 控制台</a>' : e($providerName) . \App\Core\__('ui2c.0020') ?><?= \App\Core\__('ui2b.0095') ?></li>
          <li><?= \App\Core\__('ui2b.0149') ?><?= e($providerName) ?><?= \App\Core\__('ui2b.0056') ?></li>
          <li><?= \App\Core\__('ui2.ui_c3d49241') ?></li>
          <li><?= \App\Core\__('ui2b.0135') ?><?= e($rewardLabel) ?><?= \App\Core\__('ui2b.0189') ?></li>
        </ul>
        </details>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
          <input class="input" type="text" name="payload" required minlength="10" maxlength="500"
                 placeholder="<?= \App\Core\__('ui2b.0170') ?><?= e($task['proof_label'] ?: \App\Core\__('ui2c.0061')) ?><?= \App\Core\__('ui2b.0188') ?>" autocomplete="off"
                 style="flex:1;min-width:240px" />
          <button class="btn btn--primary" type="submit"><?= $status === 'rejected' ? \App\Core\__('ui2c.0243') : \App\Core\__('ui2c.0138') ?></button>
        </div>
      </form>
      <div class="mono" style="margin-top:10px;color:var(--faint)"><?= \App\Core\__('ui2b.0148') ?><?= e($rewardLabel) ?><?= \App\Core\__('ui2b.0198') ?></div>
      <?php endif; ?>
      <?php endif; ?>
    </div>

    <div class="mono reveal" style="margin-top:14px;color:var(--faint);display:flex;align-items:center;gap:8px">
      <img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_482c2218')) ?>" style="width:16px;height:16px" /><?= \App\Core\__('ui2b.0001') ?><?= rtrim(rtrim(number_format((float)$goldBalance, 2, '.', ''), '0'), '.') ?><?= \App\Core\__('ui2b.0090') ?><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" style="width:16px;height:16px;margin-left:10px" />
      <?= (int)$ironBalance ?><?= \App\Core\__('ui2b.0094') ?></div>
  </div>
</section>
