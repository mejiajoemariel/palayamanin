<section class="card"><h2>Add photos</h2>
  <form method="post" action="<?= h(url('photos')) ?>" enctype="multipart/form-data" class="form-grid"><?= csrf_field() ?><input type="hidden" name="cycle_id" value="<?= $id ?>"><input type="hidden" name="back" value="<?= h($back()) ?>">
    <?= photo_input() ?>
    <label>Date taken<input type="date" name="taken_on" id="taken_on" value="<?= $today ?>" max="<?= $today ?>"></label>
    <label>Caption<input name="caption" id="caption" placeholder="e.g. north corner, yellow leaves"></label>
    <button class="btn primary full" type="submit">Save photos</button>
  </form></section>
<?= photo_grid($photos, $back()) ?>
