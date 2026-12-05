<p class="crumbs"><a href="<?= url('workers') ?>">Workers</a></p>
<h1><?= $id ? 'Edit worker' : 'Add worker' ?></h1>
<div class="card narrow">
  <?= errors_box($errors) ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Name<input name="name" id="name" required value="<?= h($w['name']) ?>"></label>
    <label>Phone<input name="phone" id="phone" inputmode="tel" value="<?= h($w['phone']) ?>" placeholder="09xx xxx xxxx"></label>
    <label>Notes<textarea name="notes" id="notes"><?= h($w['notes']) ?></textarea></label>
    <label class="check"><input type="checkbox" name="active" id="active" value="1" <?= $w['active'] ? 'checked' : '' ?>> Still working with me</label>
    <div class="row-actions"><button class="btn primary" type="submit">Save worker</button><a class="btn ghost" href="<?= url('workers') ?>">Cancel</a></div>
  </form>
  <?php if ($id && !$inUse) echo '<hr>' . delete_button('worker', $id, url('workers'), 'Delete this worker'); ?>
  <?php if ($inUse): ?><p class="muted small">This worker has records, so they can't be deleted. Untick "Still working with me" to hide them from forms.</p><?php endif; ?>
</div>
