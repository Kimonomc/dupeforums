<?php
/** 第三方任务卡片（任务中心、第三方任务页共用；点击进入任务详情页） */
use function App\Core\{e, url, __};
$thirdParty = $thirdParty ?? [];
?>
<div class="tgrid">
<?php foreach ($thirdParty as $t):
    $status = $t['submit_status'] ?? null;
    $target = max(1, (int)$t['target_count']);
    $progress = min(max(0, (int)$t['progress']), $target);
    $pct = min(100, max(0, (int)round($progress / $target * 100)));
    $detailUrl = url('/tasks/' . (int)$t['id']);
?>
  <div class="tcard reveal" data-task-go="<?= e($detailUrl) ?>" style="cursor:pointer">
    <?php $logo = trim((string)($t['provider_logo'] ?? '')); ?>
    <span class="tcard__i"><?php if ($logo !== ''): ?><img src="<?= e(url($logo)) ?>" alt="<?= e($t['provider_name'] ?? $t['name']) ?>" style="width:30px;height:30px;object-fit:contain;display:block" /><?php else: ?><img src="<?= e(url('/assets/blocks/t-creator.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_3ece9a4a')) ?>" /><?php endif; ?></span>
    <div class="tcard__b">
      <h3><a href="<?= e($detailUrl) ?>" style="color:inherit;text-decoration:none"><?= e($t['name']) ?></a></h3>
      <p><?= e($t['description']) ?></p>
      <div class="tcard__m">
        <span><?= \App\Core\__('ui2b.0132') ?><?php if ((int)($t['reward_voucher'] ?? 0) > 0): ?><span class="reward"><?= (int)$t['reward_voucher'] ?><?= \App\Core\__('ui2b.0054') ?></span>
          <?php elseif ((int)$t['reward_iron'] > 0): ?><span class="reward"><img class="ingot" src="<?= e(url('/assets/icons/iron_ingot.png')) ?>" alt="<?= \App\Core\__('common.iron') ?>" /><?= (int)$t['reward_iron'] ?><?= \App\Core\__('ui2b.0093') ?></span>
          <?php elseif ((float)($t['reward_gold'] ?? 0) > 0): ?><span class="reward"><img class="ingot" src="<?= e(url('/assets/icons/gold_ingot.png')) ?>" alt="<?= \App\Core\e(\App\Core\__('ui2.ui_482c2218')) ?>" /><?= rtrim(rtrim(number_format((float)$t['reward_gold'], 2, '.', ''), '0'), '.') ?><?= \App\Core\__('ui2b.0089') ?></span><?php endif; ?>
        </span>
        <span><?= \App\Core\__('ui2b.0184') ?><?= $progress ?> / <?= $target ?></span>
      </div>
      <div class="tcard__p"><i style="width:<?= $pct ?>%"></i></div>
    </div>
    <div class="tcard__a" style="display:flex;flex-direction:column;gap:8px;align-items:flex-end">
      <a class="btn btn--primary btn--sm" href="<?= e($detailUrl) ?>"><?= \App\Core\__('ui2.ui_c57fd9e2') ?></a>
      <?php if ($status === 'approved'): ?><span class="tag tag--mint"><?= \App\Core\__('ui2.ui_1cbcc03c') ?></span>
      <?php elseif ($status === 'pending'): ?><span class="tag tag--soft"><?= \App\Core\__('ui2.ui_df071c74') ?></span>
      <?php elseif ($status === 'rejected'): ?><span class="tag tag--hot"><?= \App\Core\__('ui2.ui_a6ed5893') ?></span><?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>
