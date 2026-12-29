<div class="page-head"><h1>Diary</h1><div class="row-actions"><a class="btn ghost" href="<?= url('photos') ?>">Photos</a><a class="btn ghost" href="<?= url('guide') ?>">Pest guide</a><?php if ($cycles): ?><a class="btn primary" href="<?= url('diary_edit', $cycleId ? ['cycle_id' => $cycleId] : []) ?>">Add entry</a><?php endif; ?></div></div>
<nav class="tabs" aria-label="Diary views">
  <?php foreach ($views as $k => $label): ?><a class="<?= $view === $k ? 'on' : '' ?>" href="<?= url('diary', ['view' => $k] + ($cycleId ? ['cycle' => $cycleId] : [])) ?>"><?= h($label) ?></a><?php endforeach; ?>
</nav>
<?php if (count($cycles) > 1): ?>
<form method="get" class="inline-filter"><input type="hidden" name="p" value="diary"><input type="hidden" name="view" value="<?= h($view) ?>">
  <label>Crop <select name="cycle" id="d_cycle" onchange="this.form.submit()"><option value="">All crops</option><?= opts(array_combine(array_column($cycles, 'id'), array_map('cycle_label', $cycles)), $cycleId, true) ?></select></label>
  <noscript><button class="btn small ghost">Show</button></noscript></form>
<?php endif; ?>
<?php if (!$entries): ?><div class="card empty"><p><?= $view === 'open' ? 'No open problems.' : 'No entries yet.' ?></p></div>
<?php else: ?><ul class="tasks card"><?php foreach ($entries as $d) echo diary_item($d, true); ?></ul><?php endif; ?>
