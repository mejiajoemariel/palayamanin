<?php
$p = $d['problem'] ? ALL_PROBLEMS[$d['problem']] : null;
$age = crop_age($c, $d['entry_date']);
$today = date('Y-m-d'); $f = is_post() ? $_POST : []; $act = $f['action'] ?? '';
$cost = 0.0; foreach ($treatments as $t) $cost += (float)($t['expense_amount'] ?? $t['cost']);
$isChem = fn($x) => in_array($x, CHEMICALS, true);
?>
<p class="crumbs"><a href="<?= url('cycle', ['id' => $c['id'], 'tab' => 'diary']) ?>">Diary</a> / <?= h($c['season'] . ' ' . $c['year'] . ' · ' . (is_corn($c) ? 'Corn · ' : '') . $c['parcel_name']) ?></p>
<div class="page-head"><div><h1><?= h(problem_name($d['problem'])) ?></h1>
  <p class="muted"><?= dmy($d['entry_date']) ?><?= $age && $age['days'] >= 0 ? ' · ' . $age['days'] . ' ' . $age['unit'] : '' ?><?php if ($p): ?> · <span class="chip <?= $d['status'] === 'open' ? 'warn' : 'on' ?>"><?= $d['status'] === 'open' ? 'Open' : 'Solved ' . dmy($d['resolved_on']) ?></span><?php endif; ?></p></div>
  <a class="btn ghost small" href="<?= url('diary_edit', ['id' => $id]) ?>">Edit entry</a></div>
<?= errors_box($errors) ?>
<?php foreach ($phiNotes as $n): ?><p class="flash warn"><?= h($n) ?></p><?php endforeach; ?>

<div class="grid2">
  <div>
    <section class="card">
      <h2>What was seen</h2>
      <?php if ($p && $d['now_count'] !== null): ?>
        <p class="big-num"><?= short_num($d['now_count']) ?><?= MEASURES[$d['measure']][1] === '%' ? '%' : '' ?> <small><?= h(MEASURES[$d['measure']][1] === '%' ? ltrim(substr(MEASURES[$d['measure']][0], 1)) : strtolower(MEASURES[$d['measure']][0])) ?><?= $d['now_date'] !== $d['entry_date'] ? ', ' . dmy($d['now_date']) : '' ?></small></p>
      <?php endif; ?>
      <?php if ($p): ?><p><?= judge_chip($d['judge']) ?> <?= h($d['judge']['text']) ?></p><?php endif; ?>
      <?php if ($d['notes']): ?><p><?= nl2br(h($d['notes'])) ?></p><?php endif; ?>
      <dl class="slip-meta">
        <?php $w = array_filter([$d['weather'], $d['temp_c'] !== null ? short_num($d['temp_c']) . ' °C' : null, $d['rain_mm'] !== null ? short_num($d['rain_mm']) . ' mm rain' : null]); ?>
        <?php if ($w): ?><div><dt>Weather</dt><dd><?= h(implode(', ', $w)) ?></dd></div><?php endif; ?>
        <?php if ($d['enemies']): ?><div><dt>Natural enemies</dt><dd><?= h($d['enemies']) ?></dd></div><?php endif; ?>
        <?php if ($d['lat'] !== null): ?><div><dt>Spot</dt><dd><a href="https://www.google.com/maps?q=<?= h($d['lat'] . ',' . $d['lng']) ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a></dd></div><?php endif; ?>
      </dl>
    </section>
    <?php if ($p): ?>
    <section class="card" id="check">
      <h2>Follow-up checks</h2>
      <?php if ($next): ?><p>Next check: <b><?= dmy($next) ?></b>. It is on your task list.</p><?php elseif ($d['status'] === 'open'): ?><p class="muted">No check is planned.</p><?php endif; ?>
      <?php if ($checks): ?><div class="tablewrap"><table><thead><tr><th>Date</th><th>Now</th><th class="num">Count</th><th>Notes</th><th></th></tr></thead><tbody>
        <?php if ($d['count_value'] !== null): ?><tr><td><?= dmy($d['entry_date']) ?></td><td>First seen</td><td class="num"><?= short_num($d['count_value']) ?></td><td></td><td></td></tr><?php endif; ?>
        <?php foreach ($checks as $k): ?><tr><td><?= dmy($k['check_date']) ?></td><td><?= CHECK_RESULTS[$k['result']] ?></td><td class="num"><?= $k['count_value'] !== null ? short_num($k['count_value']) : '' ?></td><td class="small"><?= h($k['notes']) ?></td><td><?= delete_button('diary_check', (int)$k['id'], $back) ?></td></tr><?php endforeach; ?>
      </tbody></table></div><?php endif; ?>
      <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="add_check">
        <label>Date<input type="date" name="check_date" id="check_date" required max="<?= $today ?>" value="<?= h($f['check_date'] ?? $today) ?>"></label>
        <label>How is it now?<select name="result" id="result" required><option value="">Choose</option><?= opts(CHECK_RESULTS, $f['result'] ?? null, true) ?></select></label>
        <label>Count now<input name="count_value" id="k_count" value="<?= h($act === 'add_check' ? $f['count_value'] ?? '' : '') ?>"><small><?= h(MEASURES[$d['measure']][0]) ?></small></label>
        <label>Notes<input name="notes" id="k_notes" value="<?= h($act === 'add_check' ? $f['notes'] ?? '' : '') ?>"></label>
        <button class="btn primary full" type="submit">Save check</button>
      </form>
      <?php if ($d['status'] === 'open'): ?><form method="post" class="inline-filter resched"><?= csrf_field() ?><input type="hidden" name="action" value="reschedule"><label>Move next check to <input type="date" name="next_check" id="next_check" required min="<?= $today ?>" value="<?= h($next) ?>"></label><button class="btn small ghost">Move</button></form><?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
  <?php if ($p): ?><section class="card guide"><h2>What <?= is_corn($c) ? 'the corn guides advise' : 'PhilRice advises' ?></h2><?= problem_card($d['problem']) ?></section><?php endif; ?>
</div>

<?php if ($p): ?>
<section class="card">
  <div class="page-head"><h2>Treatments</h2><?php if ($cost > 0): ?><span class="muted">Cost so far <b><?= peso($cost) ?></b></span><?php endif; ?></div>
  <?php if ($treatments): ?><div class="tablewrap"><table><thead><tr><th>Date</th><th>What was done</th><th>Dose</th><th>Safe to harvest from</th><th class="num">Cost</th><th></th></tr></thead><tbody>
    <?php foreach ($treatments as $t): ?><tr><td class="nowrap"><?= dmy($t['treat_date']) ?></td><td><b><?= h($t['product']) ?></b><br><small class="muted"><?= h($t['type']) ?><?= $t['area_ha'] ? ' · ' . short_num($t['area_ha']) . ' ha' : '' ?></small><?= $t['notes'] ? '<br><small>' . h($t['notes']) . '</small>' : '' ?></td>
      <td class="small"><?= h($t['dose']) ?></td>
      <td><?= $t['phi_days'] !== null ? dmy(plus_days($t['treat_date'], (int)$t['phi_days'])) . '<br><small class="muted">' . (int)$t['phi_days'] . ' days</small>' : ($isChem($t['type']) ? '<span class="neg">Check the label</span>' : 'No waiting') ?></td>
      <td class="num"><?= $t['cost'] === null && !$t['expense_id'] ? '' : peso($t['expense_amount'] ?? $t['cost']) . '<br><small class="muted">' . ($t['expense_id'] ? '<a href="' . h(url('expense_edit', ['id' => $t['expense_id'], 'back' => $back])) . '">in Expenses</a>' : 'not in Expenses') . '</small>' ?></td>
      <td><?= delete_button('treatment', (int)$t['id'], $back) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
  <details<?= $act === 'add_treatment' ? ' open' : '' ?>><summary><b>Record a treatment</b></summary>
  <?php if (in_array($d['judge']['state'], ['below', 'check'], true)): ?><p class="flash warn">Before you spray: <?= h($d['judge']['text']) ?></p><?php endif; ?>
  <form method="post" class="form-grid treat-form" data-area="<?= h((float)$c['area_ha']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add_treatment">
    <label>Date<input type="date" name="treat_date" id="treat_date" required value="<?= h($f['treat_date'] ?? $today) ?>"></label>
    <label>Type<select name="type" id="t_type"><?= opts(TREAT_TYPES, $f['type'] ?? TREAT_TYPES[0]) ?></select></label>
    <label class="full">Product or work done<input name="product" id="t_product" list="products" required value="<?= h($f['product'] ?? '') ?>" placeholder="e.g. drained the field 3 days"><?php if ($products): ?><small>Known products for this: type to choose from the list.</small><?php endif; ?></label>
    <datalist id="products"><?php foreach ($products as $x): ?><option value="<?= h($x[0]) ?>" data-type="<?= h($x[1]) ?>" data-dose="<?= h($x[3]) ?>" data-low="<?= h($x[4]) ?>" data-high="<?= h($x[5]) ?>" data-phi="<?= h($x[6]) ?>" data-note="<?= h($x[7]) ?>"><?php endforeach; ?></datalist>
    <p class="full small verdict" id="product-info" aria-live="polite" hidden></p>
    <label>Dose used<input name="dose" id="t_dose" value="<?= h($f['dose'] ?? '') ?>" placeholder="from the label"></label>
    <label>Area treated (ha)<input name="area_ha" id="t_area" inputmode="decimal" value="<?= h($f['area_ha'] ?? (float)$c['area_ha']) ?>"></label>
    <label data-chem>Days to wait before harvest (PHI)<input name="phi_days" id="t_phi" inputmode="numeric" value="<?= h($f['phi_days'] ?? '') ?>"><small>Printed on the label as pre-harvest interval.</small></label>
    <label>Cost (₱)<input name="cost" id="t_cost" inputmode="decimal" value="<?= h($f['cost'] ?? '') ?>"><small>Product plus labor.</small></label>
    <label class="check full"><input type="checkbox" name="to_expenses" id="to_expenses" value="1" <?= !$f || !empty($f['to_expenses']) ? 'checked' : '' ?>> Also add this cost to Expenses. Untick if you already recorded the bill.</label>
    <label class="full">Notes<input name="notes" id="t_notes" value="<?= h($act === 'add_treatment' ? $f['notes'] ?? '' : '') ?>"></label>
    <button class="btn primary full" type="submit">Save treatment</button>
  </form></details>
</section>
<?php endif; ?>

<section class="card"><h2>Photos</h2>
  <?= $photos ? photo_grid($photos, $back) : '' ?>
  <form method="post" enctype="multipart/form-data" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="add_photos">
    <?= photo_input() ?>
    <label>Date taken<input type="date" name="taken_on" id="taken_on" max="<?= $today ?>" value="<?= $today ?>"></label><label>Caption<input name="caption" id="caption"></label>
    <button class="btn ghost full" type="submit">Add photos</button></form>
</section>
<div class="card narrow"><?= delete_button('diary', $id, url('cycle', ['id' => $c['id'], 'tab' => 'diary']), 'Delete this entry with its photos and treatments') ?></div>
