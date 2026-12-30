<?php
$sel = array_filter(['at' => $scope['at'], 'season' => $season]);
$area = array_sum(array_column($scope['parcels'], 'area_ha'));
$two = count($t['crop']) > 1;
$here = url('dashboard', $sel);
?>
<div class="page-head dash-head">
  <h1>Magandang araw<?= current_user() ? ', ' . h(current_user()['name'] ?: current_user()['username']) : '' ?></h1>
  <?php if ($setup['cycle']): ?>
  <form method="get" class="rfilters"><input type="hidden" name="p" value="dashboard">
    <label>Farm or parcel<select name="at" id="d_at" onchange="this.form.submit()"><?= scope_options($scope) ?></select></label>
    <label>Season<select name="season" id="d_season" onchange="this.form.submit()"><option value="">Current crops</option><optgroup label="Look back (view only)"><?= opts(array_map(fn($s) => $s[1], $seasons), $season, true) ?></optgroup></select></label>
    <noscript><button class="btn ghost small">Show</button></noscript>
  </form>
  <?php endif; ?>
</div>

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
<?php if ($past): ?><div class="flash past"><b><?= h($seasons[$season][1]) ?></b>, view only. <a href="<?= h(url('dashboard', array_filter(['at' => $scope['at']]))) ?>">Back to current crops</a></div><?php endif; ?>

<?php $n = count(array_filter($crops, fn($c) => $c['status'] === 'Active')); ?>
<div class="tiles top">
  <?= tile('Farm area', num($area, 2) . ' ha', count($scope['parcels']) . ' parcel' . (count($scope['parcels']) === 1 ? '' : 's') . ($past ? '' : ' · ' . num($t['planted'], 2) . ' ha growing')) ?>
  <?php if ($past): ?><?= tile('Crops', (string)count($crops), $t['harvested'] . ' harvested') ?>
  <?php else: ?><?= tile('Growing now', (string)$n, $n === 1 ? 'crop in the field' : 'crops in the field') ?><?php endif; ?>
  <?php $notes = array_filter([$t['growing_spent'] > 0 ? peso($t['growing_spent'], 0) . ' spent on crops not harvested yet' : '', $past && $t['no_price'] ? $t['no_price'] . ' without a price not counted' : '']); ?>
  <?= $t['net_area'] > 0 ? tile('Net income', peso($t['net'], 0), implode('<br>', [peso($t['net'] / $t['net_area'], 0) . ' per ha harvested', ...$notes]), sign_cls($t['net'])) : tile('Net income', '—', $notes ? implode('<br>', $notes) : 'after your first harvest') ?>
  <?php foreach ($t['crop'] ?: ['palay' => ['cost_kg' => 0]] as $k => $b) echo tile($two ? CROPS[$k] . ' cost per kg' : 'Cost per kg', $b['cost_kg'] > 0 ? '₱' . num($b['cost'] / $b['cost_kg']) : '—', $b['cost_kg'] > 0 ? 'expenses and worker shares' : 'after harvest'); ?>
</div>

<div class="dash">
  <div class="dcol">
  <?php if ($scope['parcels']): ?>
  <section class="card d-map"><div class="page-head"><h2>Parcels</h2><?php if (has_map() && !$past && !array_filter($scope['parcels'], 'outline_of')): ?><a class="small" href="<?= url('farms') ?>">Draw your parcels to scale</a><?php endif; ?></div>
    <?= parcel_map($scope['parcels'], $crops, $sums, $alerts, $past) ?></section>
  <?php endif; ?>

  <?php if (!$past && $setup['cycle']): $wa = wx_alerts_html($places); ?>
  <section class="card d-alerts"><h2>Alerts</h2>
    <ul class="alist" id="wx-alerts"><?= $wa ?></ul>
    <ul class="alist"><?php foreach (array_slice($alerts, 0, 5) as $a) echo alert_item($a['sev'], $a['where'], $a['title'], $a['text'], $a['url']); ?></ul>
    <?php if (count($alerts) > 5): ?><details><summary class="small"><?= count($alerts) - 5 ?> more</summary><ul class="alist"><?php foreach (array_slice($alerts, 5) as $a) echo alert_item($a['sev'], $a['where'], $a['title'], $a['text'], $a['url']); ?></ul></details><?php endif; ?>
    <p class="muted small" id="no-alerts"<?= $alerts || $wa ? ' hidden' : '' ?>>Nothing needs attention right now.</p>
  </section>
  <section class="card d-tasks">
    <div class="page-head"><h2>Due this week<?= $overdue ? ' <span class="chip warn">' . $overdue . ' overdue</span>' : '' ?></h2><a href="<?= url('tasks') ?>">All tasks</a></div>
    <?php if (!$due): ?><p class="muted small">Nothing due in the next 7 days.</p>
    <?php else: ?><ul class="tasks"><?php foreach (array_slice($due, 0, 4) as $x) echo task_item($x, $here, true); ?></ul>
      <?php if (count($due) > 4): ?><p class="small"><a href="<?= url('tasks') ?>"><?= count($due) - 4 ?> more due this week</a></p><?php endif; ?>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($chart): $c = $chart['c']; $key = $chart['key']; [$label, $unit] = growth_items($c)[$key]; $tg = growth_targets($c, $key, $chart['height']); $water = !is_corn($c) ? ($chart['last']['water_cm'] ?? null) : null; ?>
  <section class="card d-growth" id="growth">
    <div class="page-head"><div><h2>Growth against the target</h2><p class="muted small"><?= h(cycle_label($c)) ?> <?= age_badge($c) ?></p></div><a class="small" href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'growth']) ?>">All field checks</a></div>
    <?php if (count($growing) > 1 || count($chart['keys']) > 1): ?>
    <form method="get" action="#growth" class="rfilters"><input type="hidden" name="p" value="dashboard"><?php foreach ($sel as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= h($v) ?>"><?php endforeach; ?>
      <?php if (count($growing) > 1): ?><label>Crop<select name="crop" id="d_crop" onchange="this.form.m.value='';this.form.submit()"><?= opts(array_combine(array_column($growing, 'id'), array_map('cycle_label', $growing)), $c['id'], true) ?></select></label><?php endif; ?>
      <label>Measure<select name="m" id="d_m" onchange="this.form.submit()"><option value="" hidden></option><?php foreach ($chart['keys'] as $k): ?><option value="<?= $k ?>"<?= $k === $key ? ' selected' : '' ?>><?= h(growth_items($c)[$k][0]) ?></option><?php endforeach; ?></select></label></form>
    <?php endif; ?>
    <div class="growrow<?= $water ? ' with-water' : '' ?>">
      <div><h3><?= h($label) ?><?php if (!str_ends_with($label, $unit)): ?> <small class="muted"><?= h($unit) ?></small><?php endif; ?></h3><?= growth_chart($c, $key, $chart['logs'], $chart['height']) ?>
        <p class="legend small"><span><i class="lk-line"></i>Your field</span><?php $seen = []; foreach ($tg as $g): if (isset($seen[$g[4]])) continue; $seen[$g[4]] = 1; ?><span><i class="<?= $g[2] !== null && $g[3] !== null ? ($g[5] ? 'lk-est' : 'lk-band') : 'lk-target' ?>"></i><?= h(ucfirst($g[4])) ?><?= $g[5] ? ' (est.)' : '' ?></span><?php endforeach; ?></p>
        <?php if (!array_filter($chart['logs'], fn($l) => $l[$key] !== null)): ?><p class="small muted">No <?= h(strtolower($label)) ?> recorded yet. <a href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'growth']) ?>#g_date">Record a field check</a></p><?php endif; ?></div>
      <?php if ($water): [$st, $why] = growth_judge($c, 'water_cm', (float)$water['water_cm'], $water['obs_date']); ?>
      <div class="water"><h3>Water depth <small class="muted">cm</small></h3><?= water_gauge($c, $water) ?><p class="legend small"><span><i class="wg-key"></i>Target today</span></p><p class="small"><b><?= short_num($water['water_cm']) ?> cm</b> on <?= dmy($water['obs_date']) ?><br><?= h($why) ?></p></div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>
  </div>

  <div class="dcol">
  <?php if (!$past && $scope['parcels']): $stale = has_map() && wx_stale($places); ?>
  <section class="card d-wx"><h2>Weather</h2><div id="wx-card"<?= $stale ? ' data-weather="' . h(url('weather', array_filter(['at' => $scope['at']]))) . '"' : '' ?>><?= wx_card($places, $stale) ?></div></section>
  <?php endif; ?>

  <?php if ($crops): ?>
  <section class="card d-money"><h2>Harvest and sales</h2>
    <table class="statement">
      <tr><td>Total expenses</td><td class="num"><?= peso($t['expenses'], 0) ?></td></tr>
      <?php foreach ($t['crop'] as $k => $b): ?>
      <tr class="sub"><td>Harvested <?= $k ?></td><td class="num"><?php if ($b['kg'] > 0): ?><?= num($b['kg'], 0) ?> kg<br><small class="muted"><?= num($b['cavans'], 0) ?> cavans</small><?php else: ?>not yet<?php endif; ?></td></tr>
      <?php if ($b['kg'] > 0): ?><tr><td>Sold</td><td class="num"><?= num($b['sold'], 0) ?> kg</td></tr>
      <?php if ($b['given'] > 0): ?><tr><td>Given to workers</td><td class="num"><?= num($b['given'], 0) ?> kg</td></tr><?php endif; ?>
      <tr><td><b>Unsold</b></td><td class="num"><b><?= num($b['unsold'], 0) ?> kg</b><br><small class="muted">worth about <?= peso($b['unsold_value'], 0) ?></small></td></tr><?php endif; ?>
      <?php endforeach; ?>
      <tr class="sub"><td>Total sales</td><td class="num"><?= peso($t['sales'], 0) ?></td></tr>
      <tr><td>Buyers still owe you</td><td class="num"><?= peso($t['receivable'], 0) ?></td></tr>
      <tr><td>You owe workers</td><td class="num"><?= peso($t['owed_workers'], 0) ?></td></tr>
    </table>
    <p class="small"><a href="<?= h(url('report', array_filter(['at' => $scope['at']]))) ?>">Compare seasons and varieties</a></p>
  </section>
  <section class="card d-exp"><div class="page-head"><h2>Latest expenses</h2><a href="<?= url('expenses') ?>">All</a></div>
    <table><tbody>
    <?php foreach ($recent as $r): ?><tr><td><b><?= h($r['item']) ?></b><br><small class="muted"><?= dmy($r['expense_date']) ?></small></td><td class="num"><?= peso($r['total'], 0) ?></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td class="muted">No expenses yet.<?= $past ? '' : ' Tap + to record one.' ?></td></tr><?php endif; ?>
    </tbody></table></section>
  <?php endif; ?>
  </div>
</div>

<div class="page-head"><h2><?= $past ? 'Crops of ' . h($seasons[$season][1]) : 'Current crops' ?></h2><a href="<?= url('cycles') ?>">All crops</a></div>
<?php if (!$crops): ?><p class="muted">No <?= $past ? '' : 'current ' ?>crops<?= $scope['at'] ? ' here' : '' ?>.</p><?php endif; ?>
<div class="cards">
<?php foreach ($crops as $c): $s = $sums[$c['id']];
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
      <div><dt><?= $s['gross_kg'] ? 'Net income/ha' : 'Bale given' ?></dt>
        <dd class="<?= $s['gross_kg'] && $s['price'] > 0 ? sign_cls($s['true_profit_ha']) : '' ?>"><?= $s['gross_kg'] ? ($s['price'] > 0 ? peso($s['true_profit_ha'], 0) : 'no price yet') : peso($s['w']['advances'], 0) ?></dd></div>
    </dl>
  </a>
<?php endforeach; ?>
</div>
