<div class="page-head">
  <h1>Crops</h1>
  <?php if ($hasParcels): ?><a class="btn primary" href="<?= url('cycle_edit') ?>">Start a crop</a><?php endif; ?>
</div>
<?php if (!$hasParcels): ?>
  <div class="card empty"><h2>Add a parcel first</h2><p>Each crop (one season on one parcel) belongs to a parcel.</p><a class="btn primary" href="<?= url('farms') ?>">Go to farms and parcels</a></div>
<?php elseif (!$cycles): ?>
  <div class="card empty"><h2>No crops yet</h2><p>Start a crop for the current season: choose the parcel, season, variety and planting date.</p><a class="btn primary" href="<?= url('cycle_edit') ?>">Start a crop</a></div>
<?php else: ?>
<div class="cards">
<?php foreach ($cycles as $c): $s = $sums[$c['id']];
?>
  <a class="card cycle-card" href="<?= url('cycle', ['id' => $c['id']]) ?>">
    <div class="cc-top">
      <span class="chip <?= $c['status'] === 'Active' ? 'on' : '' ?>"><?= h($c['status']) ?></span>
      <?= is_corn($c) ? crop_chip($c) : '' ?>
      <span class="muted"><?= h($c['farm_name']) ?></span>
    </div>
    <?= age_badge($c) ?>
    <h2><?= h($c['season']) ?> season <?= h($c['year']) ?> · <?= h($c['parcel_name']) ?></h2>
    <p class="muted"><?= h($c['variety'] ?: 'Variety not set') ?> · <?= num($c['area_ha'], 2) ?> ha
</p>
    <dl class="mini">
      <div><dt>Expenses</dt><dd><?= peso($s['expenses'], 0) ?></dd></div>
      <div><dt>Harvest</dt><dd><?= $s['gross_kg'] ? num($s['cavans'], 1) . ' cav' : '—' ?></dd></div>
      <div><dt>True profit / ha</dt><dd class="<?= $s['gross_kg'] ? sign_cls($s['true_profit_ha']) : '' ?>"><?= $s['gross_kg'] ? peso($s['true_profit_ha'], 0) : '—' ?></dd></div>
    </dl>
  </a>
<?php endforeach; ?>
</div>
<?php endif; ?>
