<div class="page-head">
  <h1>Farms and parcels</h1>
  <a class="btn primary" href="<?= url('farm_edit') ?>">Add farm</a>
</div>
<?php if (!$farms): ?>
  <div class="card empty">
    <h2>Add your first farm</h2>
    <p>A farm is a place (for example, the barangay where your fields are). Inside it, add each parcel (lote) with its area in hectares. Then you can start a crop on each parcel.</p>
    <a class="btn primary" href="<?= url('farm_edit') ?>">Add farm</a>
  </div>
<?php endif; ?>
<?php foreach ($farms as $f): $ps = $parcels[$f['id']] ?? []; $tot = array_sum(array_column($ps, 'area_ha')); ?>
  <section class="card">
    <div class="page-head">
      <div>
        <h2><?= h($f['name']) ?></h2>
        <p class="muted"><?= h($f['location']) ?><?= $f['location'] ? ' · ' : '' ?><?= num($tot, 2) ?> ha in <?= count($ps) ?> parcel<?= count($ps) === 1 ? '' : 's' ?></p>
      </div>
      <div class="row-actions">
        <a class="btn ghost small" href="<?= url('farm_edit', ['id' => $f['id']]) ?>">Edit farm</a>
        <a class="btn primary small" href="<?= url('parcel_edit', ['farm_id' => $f['id']]) ?>">Add parcel</a>
      </div>
    </div>
    <?php if ($ps): ?>
    <div class="tablewrap"><table>
      <thead><tr><th>Parcel</th><th class="num">Area (ha)</th><th>Soil</th><th>Water source</th><th>Location</th><th class="num">Crops</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($ps as $p): ?>
        <tr>
          <td><b><?= h($p['name']) ?></b></td><td class="num"><?= num($p['area_ha'], 4) ?></td><td><?= h($p['soil_type']) ?></td>
          <td><?= h($p['irrigation']) ?></td><td><?= h($p['location']) ?></td><td class="num"><?= (int)$p['cycles'] ?></td>
          <td class="actions">
            <a href="<?= url('cycle_edit', ['parcel_id' => $p['id']]) ?>">Start crop</a>
            <a href="<?= url('parcel_edit', ['id' => $p['id']]) ?>">Edit</a>
            <?php if (!(int)$p['cycles']) echo delete_button('parcel', (int)$p['id'], url('farms')); ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?><p class="muted">No parcels yet.</p><?php endif; ?>
  </section>
<?php endforeach; ?>
