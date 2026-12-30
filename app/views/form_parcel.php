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
    <?php if ($canMap): ?>
    <fieldset class="corners full" data-corners><legend>Shape on the map (optional)</legend>
      <p class="small muted full">Walk around the parcel. At each corner, stop, wait a few seconds, then tap the button. Phone GPS can be off by a few meters, so this is for the map and not for a land survey.</p>
      <div class="gps full"><button type="button" class="btn small primary" data-corner>Add this corner</button><button type="button" class="btn small ghost" data-undo>Remove last</button></div>
      <p class="small full" data-say role="status"></p>
      <svg class="pmap mini-map" data-draw hidden viewBox="0 0 360 200" aria-hidden="true"></svg>
      <details class="full"<?= $errors && ($parcel['outline'] ?? '') ? ' open' : '' ?>><summary class="small">Type or paste the corners</summary>
        <label>One corner per line, in walking order: latitude, longitude<textarea name="outline" id="outline" rows="5" placeholder="17.012345, 121.745678"><?= h($parcel['outline'] ?? '') ?></textarea></label></details>
    </fieldset>
    <?php endif; ?>
    <label class="full">Notes<textarea name="notes" id="notes"><?= h($parcel['notes']) ?></textarea></label>
    <div class="row-actions full"><button class="btn primary" type="submit">Save parcel</button><a class="btn ghost" href="<?= url('farms') ?>">Cancel</a></div>
  </form>
</div>
