<p class="crumbs"><a href="<?= url('farms') ?>">Farms</a></p>
<h1><?= $id ? 'Edit parcel' : 'Add parcel' ?></h1>
<div class="card narrow">
  <?= errors_box($errors) ?>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <label>Farm<select name="farm_id" id="farm_id" required><?= opts(array_column($farms, 'name', 'id'), $parcel['farm_id'], true) ?></select></label>
    <label>Parcel name<input name="name" id="name" required value="<?= h($parcel['name']) ?>" placeholder="e.g. Lote 1, near the canal"></label>
    <label>Area (hectares)<input name="area_ha" id="area_ha" inputmode="decimal" required value="<?= h($parcel['area_ha']) ?>" placeholder="e.g. 1.25"></label>
    <label>Soil type<input name="soil_type" id="soil_type" value="<?= h($parcel['soil_type']) ?>" placeholder="e.g. clay loam"></label>
    <label>Water source<select name="irrigation" id="irrigation"><?= opts(IRRIGATION, $parcel['irrigation']) ?></select></label>
    <label>Location<input name="location" id="location" value="<?= h($parcel['location']) ?>" placeholder="Sitio, landmark or GPS"></label>
    <label class="full">Notes<textarea name="notes" id="notes"><?= h($parcel['notes']) ?></textarea></label>
    <div class="row-actions full"><button class="btn primary" type="submit">Save parcel</button><a class="btn ghost" href="<?= url('farms') ?>">Cancel</a></div>
  </form>
</div>
