<h1>Magandang araw<?= current_user() ? ', ' . h(current_user()['name'] ?: current_user()['username']) : '' ?></h1>

<?php if (!$setup['cycle']): ?>
  <section class="card setup">
    <h2>Get started in 3 steps</h2>
    <ol class="steps">
      <li class="<?= $setup['farm'] ? 'done' : '' ?>"><a href="<?= url('farm_edit') ?>">Add your farm</a></li>
      <li class="<?= $setup['parcel'] ? 'done' : '' ?>"><a href="<?= url('farms') ?>">Add each parcel with its area in hectares</a></li>
      <li><a href="<?= url('cycle_edit') ?>">Start a crop for this season</a></li>
    </ol>
  </section>
<?php endif; ?>

<div class="tiles">
  <?= tile('Buyers still owe you', peso($owedByBuyers, 0), 'from sales on current crops') ?>
  <?= tile('You owe workers', peso($owedToWorkers, 0), 'unpaid shares after bale') ?>
  <?php foreach ($unsold ?: ['palay' => ['kg' => 0, 'value' => 0]] as $k => $u) echo tile('Unsold ' . $k, num($u['kg'], 0) . ' kg', 'worth about ' . peso($u['value'], 0)); ?>
</div>

<?= health_alerts($openProblems, $phiNotes, true) ?>
<section class="card">
  <div class="page-head"><h2>Due this week<?= $overdue ? ' <span class="chip warn">' . $overdue . ' overdue</span>' : '' ?></h2><a href="<?= url('tasks') ?>">All tasks</a></div>
  <?php if (!$due): ?><p class="muted small">Nothing due in the next 7 days.</p>
  <?php else: ?><ul class="tasks"><?php foreach (array_slice($due, 0, 8) as $t) echo task_item($t, url('dashboard'), true); ?></ul>
    <?php if (count($due) > 8): ?><p class="small"><a href="<?= url('tasks') ?>"><?= count($due) - 8 ?> more due this week</a></p><?php endif; ?>
  <?php endif; ?>
</section>

<div class="page-head"><h2>Current crops</h2><a href="<?= url('cycles') ?>">All crops</a></div>
<?php if (!$active): ?><p class="muted">No current crops.</p><?php endif; ?>
<div class="cards">
<?php foreach ($active as $c): $s = $sums[$c['id']];
  $age = crop_age($c); ?>
  <a class="card cycle-card" href="<?= url('cycle', ['id' => $c['id']]) ?>">
    <div class="cc-top"><span class="chip <?= $c['status'] === 'Active' ? 'on' : '' ?>"><?= h($c['status']) ?></span><?= is_corn($c) ? crop_chip($c) : '' ?><span class="muted"><?= h($c['farm_name']) ?></span></div>
    <?= age_badge($c) ?>
    <h2><?= h($c['season']) ?> <?= h($c['year']) ?> · <?= h($c['parcel_name']) ?></h2>
    <p class="muted"><?= h($c['variety'] ?: 'Variety not set') ?> · <?= num($c['area_ha'], 2) ?> ha · <?= h($c['planting_method']) ?></p>
    <?php if ($c['status'] === 'Active'): ?>
      <?php if (!$age): ?><p class="small muted">Add the <?= plant_word($c, true) ?> date to see the crop's age.</p>
      <?php elseif ($age['days'] >= 0): ?>
        <?php $stg = current_stage($c); if ($stg): ?><p class="stage-line"><?= h($stg['name']) ?></p><?php endif; ?>
        <p class="small age-line"><?= $age['days'] ?> <?= h($age['long']) ?><?php if ($age['transplanted'] && $age['das_known']): ?> · <?= $age['das'] ?> days from seedbed sowing<?php endif; ?></p>
        <?php if ($age['pct'] !== null): ?>
          <div class="progress"><div style="width:<?= $age['pct'] ?>%"></div></div>
          <p class="small muted"><?= $age['days_to_harvest'] > 0 ? 'Harvest in about ' . $age['days_to_harvest'] . ' days, ' . dmy($age['harvest_date']) : 'Expected harvest date reached (' . dmy($age['harvest_date']) . ')' ?><?= $age['estimated'] ? ' (estimate, assumes 21-day seedlings)' : '' ?></p>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    <dl class="mini">
      <div><dt>Spent</dt><dd><?= peso($s['expenses'], 0) ?></dd></div>
      <div><dt>Per ha</dt><dd><?= peso($s['expense_per_ha'], 0) ?></dd></div>
      <div><dt><?= $s['gross_kg'] ? 'True profit/ha' : 'Bale given' ?></dt>
        <dd class="<?= $s['gross_kg'] ? sign_cls($s['true_profit_ha']) : '' ?>"><?= $s['gross_kg'] ? peso($s['true_profit_ha'], 0) : peso($s['w']['advances'], 0) ?></dd></div>
    </dl>
  </a>
<?php endforeach; ?>
</div>

<div class="page-head"><h2>Latest expenses</h2><a href="<?= url('expenses') ?>">All expenses</a></div>
<div class="card tablewrap"><table>
  <tbody>
  <?php foreach ($recent as $r): ?>
    <tr><td><?= dmy($r['expense_date']) ?></td><td><b><?= h($r['item']) ?></b><br><small class="muted"><?= h($r['stage']) ?></small></td><td class="num"><?= peso($r['total']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td class="muted">No expenses yet. Tap + to record one.</td></tr><?php endif; ?>
  </tbody>
</table></div>
