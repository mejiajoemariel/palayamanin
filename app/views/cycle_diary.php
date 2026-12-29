<?php foreach ($phiNotes as $n): ?><p class="flash warn"><?= h($n) ?></p><?php endforeach; ?>
<div class="page-head"><p class="muted">Pests, diseases, weather and field notes for this crop.</p><a class="btn primary" href="<?= url('diary_edit', ['cycle_id' => $id]) ?>">Add entry</a></div>
<?php $ph = $c['status'] === 'Active' ? crop_phase($c, $today) : null; if ($ph !== null): ?>
<section class="card"><h2>Watch for now <small class="muted"><?= h(strtolower(phase_names($c)[$ph])) ?></small></h2>
  <p class="chips"><?php foreach (problems_for($c) as $code => $p) if ($p['kind'] !== 'nutrient' && in_array($ph, $p['phases'], true)) echo '<a class="chip" href="' . h(url('guide', is_corn($c) ? ['crop' => 'corn'] : [])) . '#' . $code . '">' . h($p['name']) . '</a> '; ?></p></section>
<?php endif; ?>
<?php $open = array_filter($entries, fn($d) => $d['status'] === 'open'); $rest = array_filter($entries, fn($d) => $d['status'] !== 'open'); ?>
<?php if ($open): ?><section class="card"><h2>Open problems</h2><ul class="tasks"><?php foreach ($open as $d) echo diary_item($d); ?></ul></section><?php endif; ?>
<?php if ($rest): ?><section class="card"><h2><?= $open ? 'Solved problems and notes' : 'Entries' ?></h2><ul class="tasks"><?php foreach ($rest as $d) echo diary_item($d); ?></ul></section><?php endif; ?>
<?php if (!$entries): ?><div class="card empty"><p>No entries yet. Scout once a week, early in the morning or around 5 PM, and write down what you see.</p></div><?php endif; ?>
