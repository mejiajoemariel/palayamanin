<p class="crumbs"><a href="<?= url('cycles') ?>">Crops</a><?php if ($id): ?> / <a href="<?= url('cycle', ['id' => $id]) ?>">This crop</a><?php endif; ?></p>
<h1><?= $id ? 'Edit crop' : 'Start a crop' ?></h1>
<div class="card">
  <?= errors_box($errors) ?>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <?php $corn = is_corn($c); if ($canCorn): ?>
    <label class="full">Crop<select name="crop" id="crop"<?= $fixedCrop ? ' disabled' : '' ?>><?= opts(CROPS, crop_key($c), true) ?></select>
      <?php if ($fixedCrop): ?><small>Fixed, because this crop already has <?= $corn ? 'corn' : 'palay' ?> checks, diary entries or finished tasks.</small><?php endif; ?></label>
    <?php endif; ?>
    <label class="full">Parcel<select name="parcel_id" id="parcel_id" required><?= opts(array_column($parcels, 'label', 'id'), $c['parcel_id'], true) ?></select></label>
    <label>Season<select name="season" id="season"><?= opts(['Wet' => 'Wet season', 'Dry' => 'Dry season'], $c['season'], true) ?></select></label>
    <label>Year<input name="year" id="year" inputmode="numeric" required value="<?= h($c['year']) ?>"></label>
    <label>Area planted (ha)<input name="area_ha" id="area_ha" inputmode="decimal" required value="<?= h($c['area_ha']) ?>"></label>
    <label>Variety<input name="variety" id="variety" value="<?= h($c['variety']) ?>" placeholder="<?= $corn ? 'e.g. NK6414 or DK 8282S' : 'e.g. NSIC Rc 222' ?>" data-ph-palay="e.g. NSIC Rc 222" data-ph-corn="e.g. NK6414 or DK 8282S"<?= $corn ? ' list="hybrids"' : '' ?>>
      <small data-corn<?= $corn ? '' : ' hidden' ?>>Syngenta and Dekalb hybrids are in the list. Choosing one fills in its maturity.</small></label>
    <?php if ($canCorn): ?><datalist id="hybrids"><?php foreach (CORN_HYBRIDS as $n => $x): ?><option value="<?= h($n) ?>" data-days="<?= corn_hybrid($n)['days'] ?>"><?= h($x[0] . ', ' . ($x[1] === $x[2] ? $x[1] : $x[1] . ' to ' . $x[2]) . ' days') ?></option><?php endforeach; ?></datalist><?php endif; ?>
    <label>Seed source<input name="seed_source" id="seed_source" value="<?= h($c['seed_source']) ?>" placeholder="<?= $corn ? 'e.g. dealer, coop, DA' : 'e.g. RCEF free seeds, certified, own' ?>" data-ph-palay="e.g. RCEF free seeds, certified, own" data-ph-corn="e.g. dealer, coop, DA"></label>
    <label>Planting method<select name="planting_method" id="planting_method"<?= $canCorn ? ' data-methods="' . h(json_encode(['palay' => METHODS, 'corn' => CORN_METHODS])) . '"' : '' ?>><?= opts(crop_methods($c), $c['planting_method']) ?></select></label>
    <label id="sowing_wrap">Seedbed sowing date<input type="date" name="sowing_date" id="sowing_date" value="<?= h($c['sowing_date']) ?>">
      <small>Transplanted crops only. Used for the expected harvest date.</small></label>
    <label><span data-method-label data-tp="Transplanting date" data-ds="Sowing date (direct seeding)" data-corn-label="Planting date"><?= $corn ? 'Planting date' : (is_transplanted($c) || !$id ? 'Transplanting date' : 'Sowing date (direct seeding)') ?></span>
      <input type="date" name="planting_date" id="planting_date" value="<?= h($c['planting_date']) ?>">
      <small>Crop age is counted from this day: DAT if transplanted, DAS if direct seeded<?= $canCorn ? ', DAP for corn' : '' ?>.</small></label>
    <label>Maturity (days from <?= $canCorn ? 'sowing or planting' : 'sowing' ?>)<input name="maturity_days" id="maturity_days" inputmode="numeric" value="<?= h($c['maturity_days']) ?>" placeholder="e.g. 114"></label>
    <label><?= $canCorn ? 'Price' : 'Palay price' ?> per kg (₱)<input name="palay_price_per_kg" id="palay_price_per_kg" inputmode="decimal" value="<?= h($c['palay_price_per_kg']) ?>" placeholder="optional">
      <small>Used to value worker shares and unsold <?= $canCorn ? 'grain' : 'palay' ?>. Leave blank to use your average sale price.</small></label>
    <label>Status<select name="status" id="status"><?= opts(['Active', 'Harvested', 'Closed'], $c['status']) ?></select></label>
    <label class="full">Notes<textarea name="notes" id="notes"><?= h($c['notes']) ?></textarea></label>
    <div class="row-actions full"><button class="btn primary" type="submit">Save crop</button>
      <a class="btn ghost" href="<?= $id ? url('cycle', ['id' => $id]) : url('cycles') ?>">Cancel</a></div>
  </form>
  <?php if ($canDelete) echo '<hr>' . delete_button('cycle', $id, url('cycles'), 'Delete this crop'); ?>
</div>
