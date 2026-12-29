<h1>What do you want to record?</h1>
<div class="quick-grid">
  <a class="quick" href="<?= url('expense_edit', count($cycles) === 1 ? ['cycle_id' => $cycles[0]['id']] : []) ?>"><b>Expense</b><span>Seeds, fertilizer, labor, rental</span></a>
  <a class="quick" href="<?= url('worker_edit') ?>"><b>New worker</b><span>Add a person to your list</span></a>
</div>
<?php if (!$cycles): ?>
  <p class="muted">For harvest, sales and worker advances, first <a href="<?= url('cycle_edit') ?>">start a crop</a>.</p>
<?php endif; ?>
<?php foreach ($cycles as $c): ?>
  <h2 class="quick-crop"><?= h(cycle_label($c)) ?></h2>
  <div class="quick-grid">
    <a class="quick" href="<?= url('expense_edit', ['cycle_id' => $c['id']]) ?>"><b>Expense</b><span>for this crop</span></a>
    <a class="quick" href="<?= url('diary_edit', ['cycle_id' => $c['id']]) ?>"><b>Diary entry</b><span>pest, disease, field notes, photos</span></a>
    <a class="quick" href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'growth']) ?>#g_date"><b>Field check</b><span><?= is_corn($c) ? 'plants, height, leaves, moisture' : 'tillers, height, water, leaf color' ?></span></a>
    <a class="quick" href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'workers']) ?>#adv_worker"><b>Cash advance (bale)</b><span>or worker share payout</span></a>
    <a class="quick" href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'harvest']) ?>"><b>Harvest</b><span>cavans, kg, moisture</span></a>
    <a class="quick" href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'sales']) ?>"><b>Sale or payment</b><span>buyer, price per kg</span></a>
  </div>
<?php endforeach; ?>
