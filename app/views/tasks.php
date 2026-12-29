<div class="page-head"><h1>Tasks</h1></div>
<nav class="tabs" aria-label="Task views">
  <?php foreach ($views as $k => $label): ?><a class="<?= $view === $k ? 'on' : '' ?>" href="<?= url('tasks', ['view' => $k] + ($cycleId ? ['cycle' => $cycleId] : [])) ?>"><?= h($label) ?></a><?php endforeach; ?>
</nav>
<?php if (count($cycles) > 1): ?>
<form method="get" class="inline-filter"><input type="hidden" name="p" value="tasks"><input type="hidden" name="view" value="<?= h($view) ?>">
  <label>Crop <select name="cycle" id="tk_cycle" onchange="this.form.submit()"><option value="">All current crops</option><?= opts(array_combine(array_column($cycles, 'id'), array_map('cycle_label', $cycles)) ?: [], $cycleId, true) ?></select></label>
  <noscript><button class="btn small ghost">Show</button></noscript></form>
<?php endif; ?>
<?php foreach ($noCalendar as $c): ?>
  <p class="flash warn"><?= h(cycle_label($c)) ?> has no planting date, so it has no calendar yet. <a href="<?= url('cycle_edit', ['id' => $c['id']]) ?>">Add it</a>.</p>
<?php endforeach; ?>
<?php if (!$tasks): ?>
  <div class="card empty"><p><?= $view === 'done' ? 'No finished tasks yet.' : 'Nothing due. Enjoy the break.' ?></p></div>
<?php else: ?>
  <ul class="tasks card"><?php $back = '?' . ($_SERVER['QUERY_STRING'] ?? 'p=tasks'); foreach ($tasks as $t) echo task_item($t, $back, true); ?></ul>
<?php endif; ?>
<p class="muted small">Tasks come from each crop's calendar (PalayCheck 2022 and an Isabela farmer's abono protocol<?= array_filter($cycles, 'is_corn') ? ' for palay, DA guides for corn' : '' ?>). Tasks overdue by more than 2 weeks drop off this list but stay on the crop's Calendar tab. Add your own tasks there too.</p>
