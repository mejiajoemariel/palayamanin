<div class="page-head">
  <h1>Profit report</h1>
  <form method="get" class="inline-filter"><input type="hidden" name="p" value="report">
    <label>Year <select name="year" id="r_year" onchange="this.form.submit()"><option value="">All years</option><?= opts(array_combine($years, $years) ?: [], $year, true) ?></select></label>
    <?php if (count($cropsUsed) > 1): ?><label>Crop <select name="crop" id="r_crop" onchange="this.form.submit()"><option value="">All crops</option><?= opts(CROPS, $crop, true) ?></select></label><?php endif; ?>
    <noscript><button class="btn ghost small">Show</button></noscript>
  </form>
</div>
<?php $area = $t['area'] ?: 1; ?>
<div class="tiles">
  <?= tile('Area planted', num($t['area'], 2) . ' ha', count($rows) . ' crop' . (count($rows) === 1 ? '' : 's')) ?>
  <?php $mixed = count($byCrop) > 1; foreach ($mixed ? $byCrop : ['' => $t] as $k => $b) echo tile($mixed ? CROPS[$k] . ' yield' : 'Yield', num($b['gross_kg'] / 1000 / ($b['area'] ?: 1), 2) . ' t/ha', num($b['gross_kg'], 0) . ' kg gross'); ?>
  <?= tile('True profit per ha', peso($t['true_profit'] / $area, 0), peso($t['true_profit'], 0) . ' total', sign_cls($t['true_profit'])) ?>
  <?= tile('Cash profit per ha', peso($t['cash_profit'] / $area, 0), peso($t['cash_profit'], 0) . ' total', sign_cls($t['cash_profit'])) ?>
  <?php foreach ($mixed ? $byCrop : ['' => $t] as $k => $b) echo tile($mixed ? CROPS[$k] . ' cost per kg' : 'Cost per kg', $b['gross_kg'] ? '₱' . num(($b['expenses'] + $b['share_cost']) / $b['gross_kg']) : '—', 'expenses + worker shares'); ?>
</div>
<div class="card tablewrap"><table class="report">
  <thead><tr><th>Crop</th><th class="num">Area (ha)</th><th class="num">Yield (t/ha)</th><th class="num">Harvest value</th><th class="num">Expenses</th><th class="num">Worker shares</th>
    <th class="num">True profit</th><th class="num">True profit / ha</th><th class="num">Cash profit / ha</th><th class="num">Cost / ha</th><th class="num">Cost / kg</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $c = $r['cycle']; ?>
    <tr><td><a href="<?= url('cycle', ['id' => $c['id']]) ?>"><?= h($c['season'] . ' ' . $c['year']) ?> · <?= h($c['parcel_name']) ?></a><br><small class="muted"><?= is_corn($c) ? 'Corn · ' : '' ?><?= h($c['variety']) ?></small></td>
      <td class="num"><?= num($r['area'], 2) ?></td><td class="num"><?= $r['gross_kg'] ? num($r['yield_t_ha'], 2) : '—' ?></td>
      <td class="num"><?= peso($r['harvest_value'], 0) ?></td><td class="num"><?= peso($r['expenses'], 0) ?></td><td class="num"><?= peso($r['share_cost'], 0) ?></td>
      <td class="num <?= sign_cls($r['true_profit']) ?>"><?= peso($r['true_profit'], 0) ?></td><td class="num <?= sign_cls($r['true_profit_ha']) ?>"><b><?= peso($r['true_profit_ha'], 0) ?></b></td>
      <td class="num <?= sign_cls($r['cash_profit_ha']) ?>"><?= peso($r['cash_profit_ha'], 0) ?></td><td class="num"><?= peso($r['cost_per_ha'], 0) ?></td>
      <td class="num"><?= $r['cost_per_kg'] !== null ? '₱' . num($r['cost_per_kg']) : '—' ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="11" class="muted">No crops yet.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<section class="card explain">
  <h2>How profit is counted</h2>
  <p><b>True profit</b> = value of the whole harvest − worker shares − expenses. <?= $hc = in_array('corn', $cropsUsed, true) ? 'Palay or corn' : 'Palay' ?> you sold counts at the actual sale price. <?= $hc ?> not sold yet, including what was handed to workers, counts at the crop's price (or your average sale price if no price is set). Worker shares count in full, whether paid in grain or cash.</p>
  <p><b>Cash profit</b> = money received from buyers − expenses − cash paid to workers (bale and cash shares). It shows the cash in your hand. It is lower while buyers still owe you or grain is unsold.</p>
  <p>Cost per kg and cost per hectare include expenses and worker shares.</p>
</section>
