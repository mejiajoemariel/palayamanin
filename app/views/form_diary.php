<?php
$backTo = $id ? url('diary_entry', ['id' => $id]) : ($d['cycle_id'] ? url('cycle', ['id' => $d['cycle_id'], 'tab' => 'diary']) : url('diary'));
$cy = array_column($cycles, null, 'id')[$d['cycle_id']] ?? null;
$ph = $cy ? crop_phase($cy, $d['entry_date'] ?: date('Y-m-d')) : null;
?>
<p class="crumbs"><a href="<?= h($backTo) ?>">Back</a></p>
<h1><?= $id ? 'Edit diary entry' : 'Diary entry' ?></h1>
<?= errors_box($errors) ?>
<form method="post" enctype="multipart/form-data" class="card form-grid diary-form" data-today="<?= date('Y-m-d') ?>">
  <?= csrf_field() ?>
  <label>Crop<select name="cycle_id" id="cycle_id" required><?= opts(array_combine(array_column($cycles, 'id'), array_map('cycle_label', $cycles)), $d['cycle_id'], true) ?></select></label>
  <label>Date<input type="date" name="entry_date" id="entry_date" required max="<?= date('Y-m-d') ?>" value="<?= h($d['entry_date']) ?>"></label>
  <label class="full">What did you see?<select name="problem" id="problem"><option value="">No problem, just field notes</option>
    <?php foreach (KINDS as $kind => $title): $list = array_filter(PROBLEMS, fn($p) => $p['kind'] === $kind); ?>
    <optgroup label="<?= h($title) ?>"><?php foreach ($list as $code => $p): ?><option value="<?= $code ?>"<?= $d['problem'] === $code ? ' selected' : '' ?>><?= h(problem_name($code)) ?><?= $ph !== null && in_array($ph, $p['phases'], true) && $kind !== 'nutrient' ? ' · common now' : '' ?></option><?php endforeach; ?></optgroup>
    <?php endforeach; ?></select><small id="signs"><?= h($d['problem'] ? PROBLEMS[$d['problem']]['signs'] : '') ?></small></label>
  <div class="full form-grid" id="count-wrap"<?= $d['problem'] ? '' : ' hidden' ?>>
    <label>What did you count?<select name="measure" id="measure"><?php foreach ($d['problem'] ? problem_measures($d['problem']) : [] as $m): ?><option value="<?= $m ?>"<?= $d['measure'] === $m ? ' selected' : '' ?>><?= h(MEASURES[$m][0]) ?></option><?php endforeach; ?></select></label>
    <label>Count<input name="count_value" id="count_value" value="<?= h(is_post() ? ($_POST['count_value'] ?? '') : ($d['count_value'] !== null ? short_num($d['count_value']) : '')) ?>" placeholder="e.g. 12, 8, 15"><small>Several counts are averaged. Walk a diagonal and check at least 10 hills.</small></label>
    <p class="full verdict" id="verdict" aria-live="polite" hidden></p>
  </div>
  <label class="full">Notes<textarea name="notes" id="notes" placeholder="Where in the field, how it looks, what the neighbors have"><?= h($d['notes']) ?></textarea></label>
  <?= photo_input() ?>
  <label>Weather<select name="weather" id="weather"><option value="">Not noted</option><?= opts(WEATHER, $d['weather']) ?></select></label>
  <label>Natural enemies seen<input name="enemies" id="enemies" value="<?= h($d['enemies']) ?>" placeholder="e.g. many spiders, dragonflies"></label>
  <label>Temperature (°C)<input name="temp_c" id="temp_c" inputmode="decimal" value="<?= h($d['temp_c'] !== null ? short_num($d['temp_c']) : '') ?>"></label>
  <label>Rain (mm)<input name="rain_mm" id="rain_mm" inputmode="decimal" value="<?= h($d['rain_mm'] !== null ? short_num($d['rain_mm']) : '') ?>"></label>
  <div class="full gps"><input type="hidden" name="lat" id="lat" value="<?= h($d['lat']) ?>"><input type="hidden" name="lng" id="lng" value="<?= h($d['lng']) ?>">
    <button type="button" class="btn small ghost" id="gps-get" hidden>Save this spot (GPS)</button>
    <button type="button" class="link small" id="gps-clear"<?= $d['lat'] === null ? ' hidden' : '' ?>>Remove spot</button>
    <span class="small muted" id="gps-text" aria-live="polite"><?= $d['lat'] !== null ? h($d['lat'] . ', ' . $d['lng']) : '' ?></span></div>
  <div class="row-actions full"><button class="btn primary" type="submit">Save entry</button><a class="btn ghost" href="<?= h($backTo) ?>">Cancel</a></div>
</form>
<script type="application/json" id="diary-data"><?= json_encode(['info' => $info, 'limits' => $limits], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
