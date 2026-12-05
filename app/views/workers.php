<div class="page-head">
  <h1>Workers</h1>
  <a class="btn primary" href="<?= url('worker_edit') ?>">Add worker</a>
</div>
<p class="muted">Set each worker's share in a crop's Workers tab. Shares are a percentage of the gross harvest.</p>
<?php if (!$workers): ?>
  <div class="card empty"><h2>No workers yet</h2><p>Add the people who work your fields. Then give each one a share in a crop and record their cash advances (bale).</p><a class="btn primary" href="<?= url('worker_edit') ?>">Add worker</a></div>
<?php else: ?>
<div class="card tablewrap"><table>
  <thead><tr><th>Name</th><th>Phone</th><th class="num">Crops</th><th>Current crops: share, bale and balance</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($workers as $w): ?>
    <tr class="<?= $w['active'] ? '' : 'inactive' ?>">
      <td><b><?= h($w['name']) ?></b><?= $w['active'] ? '' : ' <span class="chip">inactive</span>' ?></td>
      <td><?= h($w['phone']) ?></td><td class="num"><?= (int)$w['crops'] ?></td>
      <td>
        <?php foreach ($balances[$w['id']] ?? [] as $b): ?>
          <div class="small"><a href="<?= url('cycle', ['id' => $b['cycle']['id'], 'tab' => 'workers']) ?>"><?= h(cycle_label($b['cycle'])) ?></a>:
            <?= num($b['w']['pct'], 2) ?>% · bale <?= peso($b['w']['advances'], 0) ?> · balance <b><?= peso($b['w']['balance'], 0) ?></b>
            · <a href="<?= url('slip', ['cycle' => $b['cycle']['id'], 'worker' => $w['id']]) ?>">slip</a></div>
        <?php endforeach; ?>
        <?php if (empty($balances[$w['id']])): ?><span class="muted small">Not in a current crop</span><?php endif; ?>
      </td>
      <td class="actions"><a href="<?= url('worker_edit', ['id' => $w['id']]) ?>">Edit</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
