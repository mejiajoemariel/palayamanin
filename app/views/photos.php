<p class="crumbs"><a href="<?= url('diary') ?>">Diary</a></p>
<div class="page-head"><h1>Photos</h1></div>
<?php if ($cycles): ?>
<form method="get" class="card filters"><input type="hidden" name="p" value="photos">
  <label>Crop<select name="cycle" id="ph_cycle" onchange="this.form.submit()"><option value="">All crops</option><?= opts(array_combine(array_column($cycles, 'id'), array_map('cycle_label', $cycles)), $cycleId, true) ?></select></label>
  <?php if ($used): ?><label>Problem<select name="problem" id="ph_problem" onchange="this.form.submit()"><option value="">All photos</option><?= opts(array_combine($used, array_map('problem_name', $used)), $problem, true) ?></select></label><?php endif; ?>
  <noscript><button class="btn small ghost">Show</button></noscript></form>
<?php endif; ?>
<?= photo_grid($photos, '?' . ($_SERVER['QUERY_STRING'] ?? 'p=photos'), true) ?>
<p class="muted small">Add photos from a crop's Photos tab or inside a diary entry.</p>
