<p class="crumbs"><a href="<?= url('farms') ?>">Farms</a></p>
<h1><?= $id ? 'Edit farm' : 'Add farm' ?></h1>
<div class="card narrow">
  <?= errors_box($errors) ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Farm name<input name="name" id="name" required value="<?= h($farm['name']) ?>" placeholder="e.g. Bukid sa San Isidro"></label>
    <label>Location<input name="location" id="location" value="<?= h($farm['location']) ?>" placeholder="Barangay, town, province"></label>
    <?php if ($canMap): ?>
    <fieldset class="spot" data-spot><legend>Where it is, for the weather</legend>
      <input type="hidden" name="lat" id="lat" value="<?= h($farm['lat'] ?? '') ?>"><input type="hidden" name="lng" id="lng" value="<?= h($farm['lng'] ?? '') ?>">
      <div class="gps full"><button type="button" class="btn small ghost" data-here>I am at the farm now</button><button type="button" class="link" data-clear hidden>Remove location</button></div>
      <label class="full">Or find your town<span class="find"><input id="town" autocomplete="off" placeholder="e.g. Quezon, Isabela"><button type="button" class="btn small ghost" data-find>Find</button></span></label>
      <div class="found" data-found></div>
      <p class="small muted" data-say role="status"><?= isset($farm['lat']) ? 'Location saved: ' . h(round((float)$farm['lat'], 3) . ', ' . round((float)$farm['lng'], 3)) : 'No location yet.' ?></p>
    </fieldset>
    <?php endif; ?>
    <label>Notes<textarea name="notes" id="notes"><?= h($farm['notes']) ?></textarea></label>
    <div class="row-actions"><button class="btn primary" type="submit">Save farm</button><a class="btn ghost" href="<?= url('farms') ?>">Cancel</a></div>
  </form>
  <?php if ($canDelete) echo '<hr>' . delete_button('farm', $id, url('farms'), 'Delete this farm'); ?>
</div>
