<div class="page-head">
  <h1>Reports</h1>
  <?php if ($byCrop): ?><div class="row-actions no-print">
    <a class="btn ghost small" href="<?= h(url('report', ['view' => $view] + $filters + ['csv' => 1])) ?>">Download for Excel</a>
    <button class="btn ghost small" type="button" data-print>Print</button>
  </div><?php endif; ?>
</div>
<nav class="tabs no-print" aria-label="Reports">
  <?php foreach ($views as $k => $label): ?><a href="<?= h(url('report', ($k === 'seasons' ? [] : ['view' => $k]) + $filters)) ?>" class="<?= $view === $k ? 'on' : '' ?>"<?= $view === $k ? ' aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach; ?>
</nav>
<form method="get" class="rfilters no-print"><input type="hidden" name="p" value="report"><input type="hidden" name="view" value="<?= $view ?>">
  <label>Farm or parcel<select name="at" id="r_at" onchange="this.form.submit()"><?= scope_options($scope) ?></select></label>
  <label>Season<select name="season" id="r_season" onchange="this.form.submit()"><option value="">Wet and dry</option><?= opts(['Wet' => 'Wet season', 'Dry' => 'Dry season'], $season, true) ?></select></label>
  <label>Year<select name="year" id="r_year" onchange="this.form.submit()"><option value="">All years</option><?= opts($years, $year) ?></select></label>
  <?php if (count($cropsUsed) > 1): ?><label>Crop<select name="crop" id="r_crop" onchange="this.form.submit()"><option value="">Palay and corn</option><?= opts(CROPS, $crop, true) ?></select></label><?php endif; ?>
  <noscript><button class="btn ghost small">Show</button></noscript>
</form>
<p class="muted print-only"><?= h($views[$view]) ?> · <?= h($scope['label']) ?><?= $season ? " · $season season" : '' ?><?= $year ? " · $year" : '' ?> · <?= dmy(date('Y-m-d')) ?></p>

<?php if (!$byCrop): ?><div class="card empty"><h2>No crops here</h2><p>There are no crops for this choice. Choose another farm, season or year.</p></div><?php endif; ?>

<?php $p0 = fn($v) => peso($v, 0); $p2 = fn($v) => '₱' . num($v); $n2 = fn($v) => num($v, 2);
foreach ($byCrop as $k => $rows): $two = count($byCrop) > 1; ?>
<?php if ($two): ?><h2 class="crop-head"><?= crop_chip(['crop' => $k]) ?></h2><?php endif; ?>

<?php if (isset($groups[$k])): $gs = $groups[$k]; $done = array_values(array_filter($gs, fn($g) => $g['yield'] !== null)); $none = array_filter($gs, fn($g) => $g['yield'] === null);
  $what = ['seasons' => 'season', 'varieties' => 'variety', 'parcels' => 'parcel'][$view]; $cls = 'c-' . $k; ?>
  <?php if (!$done): ?><div class="card empty"><h2>No harvest yet</h2><p>This comparison starts with your first recorded <?= $k ?> harvest.</p></div>
  <?php else: ?>
    <?php if ($view === 'seasons' && ($t = season_sentence($gs))): ?><p class="lead"><?= h($t) ?></p><?php endif; ?>
    <?php if ($view === 'varieties' && count($done) > 1): ?><p class="lead"><?= h($done[0]['label']) ?> has the highest yield here, <?= num($done[0]['yield'], 2) ?> t/ha.<?= min(array_column($done, 'crops')) < 3 ? ' Some varieties have only 1 or 2 harvests, so the season or the field may explain the difference.' : '' ?><?= !$season ? ' Choose one season above for a fairer comparison.' : '' ?></p><?php endif; ?>
    <?php $shown = $view === 'seasons' ? array_slice($done, -10) : array_slice($done, 0, 12);
      $charts = [['yield', 'Yield', 'tons per hectare', $n2], ['net_ha', 'Net income', 'pesos per hectare', $p0], ['cost_kg', 'Cost', 'pesos per kg harvested', $p2]]; ?>
    <div class="grid3 rcharts">
    <?php foreach ($charts as [$f, $title, $unit, $fmt]): ?>
      <section class="card"><h3><?= $title ?> <small class="muted"><?= $unit ?></small></h3>
      <?= $view === 'seasons'
        ? column_chart(array_map(fn($g) => [$g['season'] . " '" . substr((string)$g['year'], -2), $g[$f], $g['label'] . ': ' . ($g[$f] === null ? '' : $fmt($g[$f]))], $shown), "$title, $unit, by season", $cls, $f === 'net_ha' ? fn($v) => ($v < 0 ? '−' : '') . '₱' . short_num(round(abs($v) / 1000, 1)) . 'K' : $fmt)
        : side_bars(array_map(fn($g) => [$g['label'], $g[$f], $g['crops'] === 1 ? '1 harvest' : $g['crops'] . ' harvests'], $shown), $cls, $fmt) ?></section>
    <?php endforeach; ?>
    </div>
    <div class="card tablewrap"><table class="report">
      <thead><tr><th><?= ucfirst($what) ?></th><th class="num">Harvests</th><th class="num">Area (ha)</th><th class="num">Yield (t/ha)</th><th class="num">Cavans / ha</th><th class="num">Net income / ha</th><th class="num">Cost / ha</th><th class="num">Cost / kg</th><th class="num">Sold at / kg</th></tr></thead><tbody>
      <?php foreach ($view === 'seasons' ? array_reverse($done) : $done as $g): ?>
        <tr><td><b><?= h($g['label']) ?></b><br><small class="muted"><?= h(mb_strimwidth(implode(', ', $g['in']), 0, 70, '…')) ?></small></td><td class="num"><?= $g['crops'] ?></td><td class="num"><?= num($g['area'], 2) ?></td>
          <td class="num"><b><?= num($g['yield'], 2) ?></b><?php if (count($g['yields']) > 1): ?><br><small class="muted"><?= num(min($g['yields']), 2) ?> to <?= num(max($g['yields']), 2) ?></small><?php endif; ?></td><td class="num"><?= num($g['cav_ha'], 0) ?></td>
          <td class="num <?= $g['net_ha'] === null ? '' : sign_cls($g['net_ha']) ?>"><b><?= $g['net_ha'] === null ? '—' : $p0($g['net_ha']) ?></b></td><td class="num"><?= $g['cost_ha'] === null ? '—' : $p0($g['cost_ha']) ?></td><td class="num"><?= $g['cost_kg'] === null ? '—' : $p2($g['cost_kg']) ?></td><td class="num"><?= $g['price'] === null ? '—' : $p2($g['price']) ?></td></tr>
      <?php endforeach; ?></tbody></table>
      <?php $gr = array_sum(array_column($gs, 'growing')); $np = array_sum(array_column($gs, 'no_price')); ?>
      <?php if ($gr || $np): ?><p class="small muted table-note"><?= $gr ? ($gr === 1 ? '1 crop without a harvest yet is' : "$gr crops without a harvest yet are") . ' not counted. ' : '' ?><?= $np ? ($np === 1 ? '1 harvest has' : "$np harvests have") . ' no price, so only the yield is counted.' : '' ?></p><?php endif; ?>
    </div>
  <?php endif; ?>

<?php elseif ($view === 'costs'): $cats = $costs[$k]; $sum = array_sum($cats); $ha = array_sum(array_column($rows, 'area')) ?: 1; ?>
  <?php if (!$cats): ?><div class="card empty"><h2>No costs yet</h2><p>Record an expense to see where the money goes.</p></div>
  <?php else: ?>
  <p class="lead"><?= h(array_key_first($cats)) ?> <?= array_key_first($cats) === 'Worker shares' || array_key_first($cats) === 'Seeds' ? 'are' : 'is' ?> the biggest cost: <?= num(reset($cats) / $sum * 100, 0) ?>% of <?= peso($sum, 0) ?>.</p>
  <section class="card"><h3>Cost per hectare <small class="muted">pesos, <?= count($rows) ?> crop<?= count($rows) === 1 ? '' : 's' ?> on <?= num($ha, 2) ?> ha</small></h3>
    <?= side_bars(array_map(fn($n, $v) => [$n, $v / $ha, num($v / $sum * 100, 0) . '%'], array_keys($cats), $cats), 'c-' . $k, $p0) ?></section>
  <div class="card tablewrap"><table class="report"><thead><tr><th>Cost</th><th class="num">Total</th><th class="num">Per ha</th><th class="num">Share</th></tr></thead><tbody>
    <?php foreach ($cats as $n => $v): ?><tr><td><?= h($n) ?></td><td class="num"><?= $p0($v) ?></td><td class="num"><?= $p0($v / $ha) ?></td><td class="num"><?= num($v / $sum * 100, 1) ?>%</td></tr><?php endforeach; ?>
    <tr class="total"><td>Total</td><td class="num"><?= $p0($sum) ?></td><td class="num"><?= $p0($sum / $ha) ?></td><td class="num">100%</td></tr></tbody></table>
    <p class="small muted table-note">Crops still growing are included with what was spent so far.</p></div>
  <?php endif; ?>

<?php else: ?>
  <div class="card tablewrap"><table class="report">
    <thead><tr><th>Crop</th><th class="num">Area (ha)</th><th class="num">Yield (t/ha)</th><th class="num">Harvest value</th><th class="num">Expenses</th><th class="num">Worker shares</th>
      <th class="num">Net income</th><th class="num">Net income / ha</th><th class="num">Cash profit / ha</th><th class="num">Cost / ha</th><th class="num">Cost / kg</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $c = $r['cycle']; $m = $r['gross_kg'] > 0 && $r['price'] > 0; ?>
      <tr><td><a href="<?= url('cycle', ['id' => $c['id']]) ?>"><?= h($c['season'] . ' ' . $c['year']) ?> · <?= h($c['parcel_name']) ?></a><br><small class="muted"><?= h($c['variety']) ?><?= $r['gross_kg'] > 0 ? '' : ' · not harvested yet' ?></small></td>
        <td class="num"><?= num($r['area'], 2) ?></td><td class="num"><?= $r['gross_kg'] > 0 ? num($r['yield_t_ha'], 2) : '—' ?></td>
        <td class="num"><?= $m ? $p0($r['harvest_value']) : '—' ?></td><td class="num"><?= $p0($r['expenses']) ?></td><td class="num"><?= $m ? $p0($r['share_cost']) : '—' ?></td>
        <td class="num <?= $m ? sign_cls($r['true_profit']) : '' ?>"><?= $m ? $p0($r['true_profit']) : '—' ?></td><td class="num <?= $m ? sign_cls($r['true_profit_ha']) : '' ?>"><b><?= $m ? $p0($r['true_profit_ha']) : '—' ?></b></td>
        <td class="num <?= sign_cls($r['cash_profit_ha']) ?>"><?= $p0($r['cash_profit_ha']) ?></td><td class="num"><?= $m ? $p0($r['cost_per_ha']) : '—' ?></td>
        <td class="num"><?= $m ? $p2($r['cost_per_kg']) : '—' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($byCrop): ?>
<section class="card explain">
  <h2>How these are counted</h2>
  <?php $hc = in_array('corn', $cropsUsed, true) ? 'Palay or corn' : 'Palay'; ?>
  <p><b>Net income</b> (true profit) = value of the whole harvest − worker shares − expenses. <?= $hc ?> you sold counts at the actual sale price. <?= $hc ?> not sold yet, including what was handed to workers, counts at the crop's price (or your average sale price if no price is set). Worker shares count in full, whether paid in grain or cash.</p>
  <p><b>Averages</b> are the total harvest or money divided by the total hectares, so a bigger field counts more. Only harvested crops are compared.</p>
  <p><b>Cash profit</b> = money received from buyers − expenses − cash paid to workers (bale and cash shares). It is lower while buyers still owe you or grain is unsold.</p>
  <p>Cost per kg and cost per hectare include expenses and worker shares.</p>
</section>
<?php endif; ?>
