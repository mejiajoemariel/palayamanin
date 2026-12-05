<div class="page-head">
  <h1>Expenses</h1>
  <a class="btn primary" href="<?= url('expense_edit', $cycleId ? ['cycle_id' => $cycleId] : []) ?>">Add expense</a>
</div>
<form method="get" class="filters card">
  <input type="hidden" name="p" value="expenses">
  <label>Crop<select name="cycle" id="f_cycle"><option value="">All crops</option><?= opts(array_combine(array_column($cycles, 'id'), array_map('cycle_label', $cycles)) ?: [], $cycleId, true) ?></select></label>
  <label>Stage<select name="stage" id="f_stage"><option value="">All stages</option><?= opts(STAGES, $stage) ?></select></label>
  <button class="btn ghost" type="submit">Filter</button>
</form>
<p class="muted"><?= count($rows) ?> bills · <?= peso($total) ?> total<?= $cycleId ? ' (full bill amounts, including parts split to other crops)' : '' ?></p>
<div class="card tablewrap"><table>
  <thead><tr><th>Date</th><th>Stage</th><th>Item</th><th>Crop</th><th>Supplier</th><th class="num">Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= dmy($r['expense_date']) ?></td><td><?= h($r['stage']) ?></td>
      <td><b><?= h($r['item']) ?></b><br><small class="muted"><?= h($r['category']) ?><?= $r['qty'] ? ' · ' . num($r['qty'], 2) . ' ' . h($r['unit']) . ($r['unit_price'] ? ' × ' . peso($r['unit_price']) : '') : '' ?></small></td>
      <td><?= h($r['crops']) ?></td><td><?= h($r['supplier']) ?></td><td class="num"><?= peso($r['total']) ?></td>
      <td class="actions"><?php if ($r['receipt_file']): ?><a href="<?= url('receipt', ['id' => $r['id']]) ?>" target="_blank" rel="noopener">Receipt</a><?php endif; ?>
        <a href="<?= url('expense_edit', ['id' => $r['id'], 'back' => '?' . ($_SERVER['QUERY_STRING'] ?? 'p=expenses')]) ?>">Edit</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No expenses found.</td></tr><?php endif; ?>
  </tbody>
</table></div>
