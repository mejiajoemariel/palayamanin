<p class="crumbs"><a href="<?= url('farms') ?>">Farms</a></p>
<h1><?= $id ? 'Edit farm' : 'Add farm' ?></h1>
<div class="card narrow">
  <?= errors_box($errors) ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Farm name<input name="name" id="name" required value="<?= h($farm['name']) ?>" placeholder="e.g. Bukid sa San Isidro"></label>
    <label>Location<input name="location" id="location" value="<?= h($farm['location']) ?>" placeholder="Barangay, town, province"></label>
    <label>Notes<textarea name="notes" id="notes"><?= h($farm['notes']) ?></textarea></label>
    <div class="row-actions"><button class="btn primary" type="submit">Save farm</button><a class="btn ghost" href="<?= url('farms') ?>">Cancel</a></div>
  </form>
  <?php if ($canDelete) echo '<hr>' . delete_button('farm', $id, url('farms'), 'Delete this farm'); ?>
</div>
