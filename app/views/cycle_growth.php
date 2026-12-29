<?php $g = growth_days($c); $unit = $g['unit'] ?? 'DAT'; $newest = array_reverse($logs); $f = $_POST; $tp = is_transplanted($c); $corn = is_corn($c); $items = growth_items($c); ?>
<?php if (!$g): ?><p class="flash warn">Add the planting date to compare your field with the <?= $corn ? 'corn' : 'PhilRice' ?> targets. <a href="<?= url('cycle_edit', ['id' => $id]) ?>">Edit crop</a></p><?php endif; ?>
<section class="card">
  <h2>Is the crop on track?</h2>
  <?php $any = false; ?>
  <ul class="track">
  <?php foreach ($items as $k => [$label, $u]):
    $last = null; foreach ($newest as $l) if ($l[$k] !== null) { $last = $l; break; }
    if (!$last) continue; $any = true;
    [$st, $why] = growth_judge($c, $k, (float)$last[$k], $last['obs_date'], $heightTarget);
    $kcNo = growth_check_no($c, $k); ?>
    <li class="tr-<?= $st ?>"><span class="chip <?= ['ok' => 'on', 'low' => 'bad', 'high' => 'warn', 'info' => ''][$st] ?>"><?= ['ok' => 'On track', 'low' => 'Act', 'high' => 'Watch', 'info' => 'Noted'][$st] ?></span>
      <div><b><?= h($label) ?>: <?= short_num($last[$k]) ?> <?= h($u) ?></b> <span class="muted small"><?= dmy($last['obs_date']) ?><?= $g ? ' · ' . days_between($c['planting_date'], $last['obs_date']) . ' ' . $unit : '' ?></span><br><span class="small"><?= h($why) ?></span>
      <?php if ($kcNo && $g): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="use_for_check"><input type="hidden" name="log_id" value="<?= (int)$last['id'] ?>"><input type="hidden" name="key" value="<?= $k ?>"><button class="link small" type="submit">Copy to <?= key_check_name($c) ?> <?= $kcNo ?></button></form><?php endif; ?></div></li>
  <?php endforeach; ?>
  </ul>
  <?php if (!$any): ?><p class="muted">No field checks yet. Record the first one below, then one each week.</p><?php endif; ?>
</section>

<?php if ($g): ?>
<div class="grid2 gcharts">
  <?php foreach (growth_charts($c) as $k): [$label, $u] = $items[$k]; $tg = growth_targets($c, $k, $heightTarget); ?>
  <section class="card">
    <h2><?= h($label) ?> <small class="muted"><?= h($u) ?></small></h2>
    <?= growth_chart($c, $k, $logs, $heightTarget) ?>
    <p class="legend small"><span><i class="lk-line"></i>Your field</span>
      <?php $done = []; foreach ($tg as $t): $s = ($t[2] !== null && $t[3] !== null ? ($t[5] ? 'lk-est' : 'lk-band') : 'lk-target'); if (isset($done[$t[4]])) continue; $done[$t[4]] = 1; ?><span><i class="<?= $s ?>"></i><?= h(ucfirst($t[4])) ?><?= $t[5] ? ' (est.)' : '' ?></span><?php endforeach; ?></p>
    <?php if ($k === 'tillers' && !$tp): ?><p class="small muted">PhilRice has no per-hill target for direct-seeded rice.</p><?php endif; ?>
    <?php if ($k === 'lcc_low'): ?><p class="small muted">When 6 of 10 leaves read below <?= $tp ? 4 : 3 ?> on the leaf color chart, the crop needs nitrogen.</p><?php endif; ?>
    <?php if ($k === 'height_cm'): ?>
    <form method="post" class="inline-filter"><?= csrf_field() ?><input type="hidden" name="action" value="save_height">
      <label><?= $corn ? 'Height from your seed company (cm)' : 'Height on your seed tag (cm)' ?> <input name="height_target" id="height_target" inputmode="decimal" value="<?= $heightTarget ? short_num($heightTarget) : '' ?>"></label><button class="btn small ghost">Save</button></form>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
</div>
<p class="muted small">Targets are from <?= $corn ? 'the DA Region 2 corn guide and your seed company, or are estimates,' : 'PalayCheck 2022' ?> and appear only for the days when they apply. Shaded (est.) ranges are typical values that change with the variety. The vertical line is today.</p>
<?php endif; ?>

<section class="card">
  <h2>Record a field check</h2>
  <p class="muted small">Fill in only what you measured. You can type several counts, like <b>14, 17, 15</b>, and the app takes the average.</p>
  <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="add_growth">
    <label class="full">Date<input type="date" name="obs_date" id="g_date" required max="<?= $today ?>" value="<?= h($f['obs_date'] ?? $today) ?>"></label>
    <?php foreach ($items as $k => [$label, $u, , , $how]):
      if ($corn && $k === 'density') $how = 'At 10 to 14 days, 3 spots: 14.3 m of one row at 70 cm furrows, or 16.7 m at 60 cm.';
      if (!$corn && $k === 'density') { $label = $tp ? 'Hills per m²' : 'Plants per m²'; $how = $tp ? 'At 10 DAT: 3 spots on a diagonal, 1×1 m.' : 'At 15 to 18 DAS: 3 spots, 0.5×0.5 m, count × 4.'; }
      if ($k === 'panicles') $label = 'Panicles per m²';
      if ($k === 'lcc_low') { $label = 'Pale leaves out of 10'; $how = 'Leaf color chart: how many of 10 leaves read below ' . ($tp ? 4 : 3) . '.'; } ?>
      <label><?= h($label) ?><?= in_array($k, ['height_cm', 'water_cm', 'golden_pct', 'black_pct', 'grain_moisture'], true) ? ' (' . h($u) . ')' : '' ?><input name="<?= $k ?>" id="g_<?= $k ?>"<?= $k === 'water_cm' ? '' : ' inputmode="text"' ?> value="<?= h($f[$k] ?? '') ?>"><?php if ($how): ?><small><?= h($how) ?></small><?php endif; ?></label>
    <?php endforeach; ?>
    <label class="full">Notes<input name="notes" id="g_notes" value="<?= h($f['notes'] ?? '') ?>"></label>
    <button class="btn primary full" type="submit">Save field check</button>
  </form>
</section>

<?php if ($logs): ?>
<section class="card tablewrap"><h2>All field checks</h2><table>
  <thead><tr><th>Date</th><th class="num"><?= $unit ?></th><?php foreach ($corn ? ['Height', 'Leaves', 'Plants', 'Ears', 'Black layer %', 'Moisture %'] : ['Tillers', 'Height', 'Water', 'Pale leaves', 'Stand', 'Panicles', 'Golden %'] as $t): ?><th class="num"><?= $t ?></th><?php endforeach; ?><th>Notes</th><th></th></tr></thead><tbody>
  <?php foreach ($newest as $l): ?><tr><td class="nowrap"><?= dmy($l['obs_date']) ?></td><td class="num"><?= $g ? days_between($c['planting_date'], $l['obs_date']) : '' ?></td>
    <?php foreach ($items as $k => $_): ?><td class="num"><?= $l[$k] === null ? '' : short_num($l[$k]) ?></td><?php endforeach; ?>
    <td class="small"><?= $l['notes'] ? h($l['notes']) . '<br>' : '' ?><?= $l['counts'] ? '<span class="muted">' . h($l['counts']) . '</span>' : '' ?></td><td><?= delete_button('growth', (int)$l['id'], $back()) ?></td></tr><?php endforeach; ?>
  </tbody></table></section>
<?php endif; ?>
