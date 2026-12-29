<?php
$back = fn() => url('cycle', ['id' => $id, 'tab' => $tab]);
$today = date('Y-m-d');
$age = crop_age($c, $today);
$noPrice = $s['price'] <= 0;
$corn = is_corn($c); $grain = grain($c); $checks = key_checks($c);
?>
<p class="crumbs"><a href="<?= url('cycles') ?>">Crops</a> / <?= h($c['farm_name']) ?></p>
<div class="page-head">
  <div>
    <h1><?= h($c['season']) ?> season <?= h($c['year']) ?> · <?= h($c['parcel_name']) ?></h1>
    <p class="muted"><?= $corn ? crop_chip($c) . ' ' : '' ?><?= h($c['variety'] ?: 'Variety not set') ?> · <?= num($c['area_ha'], 2) ?> ha · <?= h($c['planting_method']) ?>
      <?php if ($c['planting_date']): ?> · <?= plant_word($c) ?> <?= dmy($c['planting_date']) ?><?php endif; ?>
      <?= age_badge($c) ?>
      · <span class="chip <?= $c['status'] === 'Active' ? 'on' : '' ?>"><?= h($c['status']) ?></span></p>
  </div>
  <a class="btn ghost small" href="<?= url('cycle_edit', ['id' => $id]) ?>">Edit crop</a>
</div>

<nav class="tabs" aria-label="Crop sections">
  <?php foreach ($tabs as $k => $label): ?>
    <a href="<?= url('cycle', ['id' => $id, 'tab' => $k]) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= h($label) ?></a>
  <?php endforeach; ?>
</nav>
<?= errors_box($errors) ?>

<?php if ($tab === 'summary'): ?>
  <?= health_alerts($openProblems, $phiNotes) ?>
  <?php if ($c['status'] === 'Active' && ($stage || $due)): ?>
  <section class="card now-card">
    <div class="page-head"><div>
      <?php if ($stage): ?><p class="eyebrow">Current stage</p><h2><?= h($stage['name']) ?> <?= age_badge($c) ?></h2><p class="small muted"><?= h($stage['looks']) ?> <?= $corn ? 'Corn checks' : 'Key Checks' ?> met: <?= $kcMet ?> of 9.</p><?php endif; ?>
    </div><a class="btn small ghost" href="<?= url('cycle', ['id' => $id, 'tab' => 'calendar']) ?>">Full calendar</a></div>
    <?php if ($due): ?><h3>Due this week</h3><ul class="tasks"><?php foreach ($due as $t) echo task_item($t, $back()); ?></ul><?php else: ?><p class="muted small">Nothing due in the next 7 days.</p><?php endif; ?>
  </section>
  <?php endif; ?>
  <div class="tiles">
    <?= tile('Expenses', peso($s['expenses'], 0), peso($s['expense_per_ha'], 0) . ' per ha') ?>
    <?= tile('Harvest', $s['gross_kg'] ? num($s['cavans'], 1) . ' cav' : 'Not yet', $s['gross_kg'] ? num($s['gross_kg'], 0) . ' kg · ' . num($s['yield_t_ha'], 2) . ' t/ha' : '') ?>
    <?= tile('True profit per ha', $s['gross_kg'] ? peso($s['true_profit_ha'], 0) : '—', 'after worker shares', $s['gross_kg'] ? sign_cls($s['true_profit_ha']) : '') ?>
    <?= tile('Cash profit per ha', ($s['paid'] || $s['expenses']) ? peso($s['cash_profit_ha'], 0) : '—', 'money in minus money out', sign_cls($s['cash_profit_ha'])) ?>
    <?= tile('Cost per kg', $s['cost_per_kg'] !== null ? '₱' . num($s['cost_per_kg']) : '—', 'expenses + shares') ?>
    <?= tile('Unsold ' . $grain, $s['gross_kg'] ? num(max(0, $s['unsold_kg']), 0) . ' kg' : '—', $s['gross_kg'] ? 'worth ' . peso($s['unsold_value'], 0) : '') ?>
  </div>

  <?php if ($noPrice && $s['gross_kg']): ?>
    <div class="flash warn">Worker shares and unsold <?= $grain ?> have no peso value yet. Record a sale or <a href="<?= url('cycle_edit', ['id' => $id]) ?>">set a <?= $grain ?> price per kg</a>.</div>
  <?php endif; ?>

  <div class="grid2">
    <section class="card">
      <h2>Profit statement</h2>
      <table class="statement">
        <tr><td>Sales (<?= num($s['sold_kg'], 0) ?> kg)</td><td class="num"><?= peso($s['sales_total']) ?></td></tr>
        <tr><td><?= ucfirst($grain) ?> not sold, at ₱<?= num($s['price']) ?>/kg <small>(<?= h($s['price_source']) ?>; includes <?= $grain ?> given to workers)</small></td><td class="num"><?= peso(max(0, $s['gross_kg'] - $s['sold_kg']) * $s['price']) ?></td></tr>
        <tr class="sub"><td>Value of whole harvest</td><td class="num"><?= peso($s['harvest_value']) ?></td></tr>
        <tr><td>Less worker shares (<?= num($s['w']['pct'], 1) ?>% of gross, <?= num($s['w']['share_kg'], 0) ?> kg)</td><td class="num">−<?= peso($s['share_cost']) ?></td></tr>
        <tr><td>Less expenses</td><td class="num">−<?= peso($s['expenses']) ?></td></tr>
        <tr class="total"><td>True profit</td><td class="num <?= sign_cls($s['true_profit']) ?>"><?= peso($s['true_profit']) ?></td></tr>
        <tr><td>Per hectare (<?= num($s['area'], 2) ?> ha)</td><td class="num <?= sign_cls($s['true_profit_ha']) ?>"><?= peso($s['true_profit_ha']) ?></td></tr>
      </table>
      <h3>Cash view</h3>
      <table class="statement">
        <tr><td>Received from buyers</td><td class="num"><?= peso($s['paid']) ?></td></tr>
        <tr><td>Paid for expenses</td><td class="num">−<?= peso($s['expenses']) ?></td></tr>
        <tr><td>Paid to workers in cash (bale + cash shares)</td><td class="num">−<?= peso($s['worker_cash_out']) ?></td></tr>
        <tr class="total"><td>Cash profit</td><td class="num <?= sign_cls($s['cash_profit']) ?>"><?= peso($s['cash_profit']) ?></td></tr>
      </table>
      <?php if ($s['receivable'] > 0.009): ?><p class="flash warn">Buyers still owe you <?= peso($s['receivable']) ?>.</p><?php endif; ?>
      <?php if ($s['w']['balance'] > 0.009): ?><p class="flash warn">You still owe workers <?= peso($s['w']['balance']) ?> in shares.</p><?php endif; ?>
    </section>
    <div class="stack-lg">
      <section class="card">
        <h2>Crop age</h2>
        <?php if ($c['status'] !== 'Active'): ?>
          <p><?= $s['gross_kg'] ? 'Harvested: ' . num($s['cavans'], 1) . ' cavans, ' . num($s['yield_t_ha'], 2) . ' t/ha.' : 'This crop is marked ' . h(strtolower($c['status'])) . '.' ?></p>
          <?php if ($c['planting_date']): ?><p class="muted"><?= ucfirst(plant_word($c)) ?> <?= dmy($c['planting_date']) ?>.</p><?php endif; ?>
        <?php elseif (!$age): ?>
          <p class="muted">Add the <?= plant_word($c, true) ?> date to see the crop's age and expected harvest.</p>
        <?php elseif ($age['days'] < 0): ?>
          <p><?= ucfirst(plant_word($c, true)) ?> is in <?= -$age['days'] ?> days (<?= dmy($c['planting_date']) ?>).</p>
        <?php else: ?>
          <p class="big-num"><?= $age['days'] ?> <small><?= $age['unit'] ?> · <?= h($age['long']) ?></small></p>
          <?php if ($age['transplanted']): ?><p class="muted"><?= $age['das_known'] ? $age['das'] . ' days from seedbed sowing (' . dmy($c['sowing_date']) . ')' : 'Add the seedbed sowing date for a better harvest estimate.' ?></p><?php endif; ?>
          <?php if ($age['pct'] !== null): ?>
            <div class="progress"><div style="width:<?= $age['pct'] ?>%"></div></div>
            <p class="muted">Expected harvest around <?= dmy($age['harvest_date']) ?> (<?= $corn ? crop_anchors($c)['maturity'] . '-day hybrid, counted from planting' : (int)$c['maturity_days'] . '-day variety, counted from sowing' ?><?= $age['estimated'] ? '; estimate assumes 21-day seedlings' : '' ?>).</p>
          <?php endif; ?>
        <?php endif; ?>
      </section>
      <section class="card">
        <h2>Expenses by stage</h2>
        <?php $max = max(1, ...array_values($s['stage_totals'])); ?>
        <div class="bars">
          <?php foreach ($s['stage_totals'] as $st => $amt): ?>
            <div class="bar"><span><?= h($st) ?></span><div class="track"><div class="fill" style="width:<?= $amt / $max * 100 ?>%"></div></div><span class="num"><?= peso($amt, 0) ?></span></div>
          <?php endforeach; ?>
        </div>
      </section>
    </div>
  </div>

<?php elseif ($tab === 'calendar'): ?>
  <?php if (!$anchors): ?>
    <div class="card empty"><h2>Add the planting date</h2><p>The calendar is built from the <?= is_transplanted($c) ? 'transplanting date (and seedbed sowing date)' : plant_word($c, true) . ' date' ?> and the variety's maturity days.</p>
      <a class="btn primary" href="<?= url('cycle_edit', ['id' => $id]) ?>">Edit crop</a></div>
  <?php else: ?>
    <section class="card">
      <div class="page-head"><h2>Growth stages</h2>
        <div class="row-actions">
          <?php if (array_filter($tasks, fn($t) => task_state($t) === 'overdue')): ?>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="clear_overdue"><button class="btn small ghost" type="submit" data-confirm="Mark every overdue task of this crop as done?">Mark all overdue as done</button></form>
          <?php endif; ?>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="sync_tasks"><button class="btn small ghost" type="submit">Rebuild calendar</button></form>
        </div></div>
      <?php
        $span = max(1, (strtotime($anchors['harvest']) - strtotime($anchors['sow'])) / 86400);
        $pos = fn($d) => max(0, min(100, (strtotime($d) - strtotime($anchors['sow'])) / 86400 / $span * 100));
        $todayPos = $pos(date('Y-m-d'));
      ?>
      <div class="stagebar" role="img" aria-label="Growth stage timeline">
        <?php foreach ($stages as $st): ?>
          <div class="sb sb-<?= strtolower($st['phase']) ?> <?= $st['state'] === 'now' ? 'sb-now' : '' ?>" style="left:<?= $pos($st['start']) ?>%;width:<?= max(0.8, $pos($st['end']) - $pos($st['start'])) ?>%" title="<?= h($st['name']) ?>"></div>
        <?php endforeach; ?>
        <?php if ($todayPos > 0 && $todayPos < 100): ?><div class="sb-today" style="left:<?= $todayPos ?>%"><span>Today</span></div><?php endif; ?>
      </div>
      <div class="legend small"><span><i class="sb-vegetative"></i>Vegetative</span><span><i class="sb-reproductive"></i>Reproductive</span><span><i class="sb-ripening"></i>Ripening</span></div>
      <div class="tablewrap"><table>
        <thead><tr><th>Stage</th><th class="num"><?= $corn ? 'DAP' : 'DAS' ?></th><?php if ($anchors['tp']): ?><th class="num">DAT</th><?php endif; ?><th>Dates</th><th>What you see</th></tr></thead><tbody>
        <?php $shift = $anchors['tp'] ? (int)round((strtotime($anchors['plant']) - strtotime($anchors['sow'])) / 86400) : 0; ?>
        <?php foreach ($stages as $st): ?>
          <tr class="<?= $st['state'] === 'now' ? 'row-now' : '' ?>"><td><b><?= h($st['name']) ?></b><?= $st['state'] === 'now' ? ' <span class="chip on">now</span>' : '' ?></td>
            <td class="num"><?= $st['das_from'] ?>–<?= $st['das_to'] ?></td>
            <?php if ($anchors['tp']): ?><td class="num"><?= $st['das_to'] - $shift < 0 ? '—' : max(0, $st['das_from'] - $shift) . '–' . ($st['das_to'] - $shift) ?></td><?php endif; ?>
            <td class="nowrap"><?= date('M j', strtotime($st['start'])) ?> – <?= date('M j', strtotime($st['end'])) ?></td><td class="small"><?= h($st['looks']) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <?php if ($corn): ?><p class="muted small">Estimates, counted from the planting date: silking is taken as maturity − 52 days (DA: grain matures 40 to 45 days after silking, then dries for about a week)<?= $anchors['maturity_assumed'] ? '. Maturity is assumed at ' . $anchors['maturity'] . ' days: add your hybrid\'s maturity on the crop' : '' ?>.</p>
      <?php else: ?><p class="muted small">Estimates: panicle initiation ≈ maturity − 52 days after sowing, flowering ≈ maturity − 30 (IRRI). Counted from <?= $anchors['tp'] ? ($anchors['sow_estimated'] ? 'transplanting minus 21 days, because the seedbed sowing date is blank' : 'the seedbed sowing date') : 'the sowing date' ?><?= $anchors['maturity_assumed'] ? ', with an assumed 115-day maturity (add the maturity days on the crop)' : '' ?>.</p><?php endif; ?>
    </section>

    <section class="card">
      <h2>Tasks</h2>
      <p class="muted small"><?= $corn ? 'From the DA Region 2 corn guide and the BSWM fertilizer guide map. This is not the palay abono protocol, so check the bags with your technician or a soil test.' : 'From PalayCheck 2022 (Key Check numbers shown as KC) and an Isabela farmer\'s abono protocol.' ?> Rates are per hectare, multiplied by this crop's <?= num($c['area_ha'], 2) ?> ha. If you change the planting date or method, pending tasks move with it; tasks you marked done stay.</p>
      <?php $groups = ['Overdue and due now' => [], 'Upcoming' => [], 'Done or skipped' => []];
        foreach ($tasks as $t) { $st = task_state($t); $groups[in_array($st, ['overdue', 'now'], true) ? 'Overdue and due now' : ($st === 'upcoming' ? 'Upcoming' : 'Done or skipped')][] = $t; } ?>
      <?php foreach ($groups as $g => $list): if (!$list) continue; ?>
        <?php if ($g === 'Done or skipped'): ?><details><summary><b><?= $g ?></b> (<?= count($list) ?>)</summary><?php else: ?><h3><?= $g ?> (<?= count($list) ?>)</h3><?php endif; ?>
        <ul class="tasks"><?php foreach ($list as $t) echo task_item($t, $back()); ?></ul>
        <?php if ($g === 'Done or skipped'): ?></details><?php endif; ?>
      <?php endforeach; ?>
      <h3>Add your own task</h3>
      <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="add_task">
        <label class="full">Task<input name="title" id="t_title" required placeholder="e.g. Spray for stem borer if over threshold"></label>
        <label>From<input type="date" name="due_start" id="t_start" required value="<?= date('Y-m-d') ?>"></label>
        <label>Until (optional)<input type="date" name="due_end" id="t_end"></label>
        <label class="full">Details<input name="details" id="t_details"></label>
        <button class="btn primary" type="submit">Add task</button>
      </form>
    </section>
  <?php endif; ?>

<?php elseif ($tab === 'checks'): ?>
  <?php $metCount = count(array_filter($kc, fn($r) => $r['result'] === 'met')); $notMet = count(array_filter($kc, fn($r) => $r['result'] === 'not_met')); ?>
  <div class="tiles">
    <?= tile($corn ? 'Corn checks met' : 'Key Checks met', $metCount . ' of 9', $notMet ? $notMet . ' not met' : ($corn ? 'DA corn guide' : 'PalayCheck 2022'), $metCount === 9 ? 'pos' : '') ?>
  </div>
  <p class="muted"><?= $corn ? 'Nine checks drawn from the DA Region 2 corn guide. This is the app\'s own list, laid out like PalayCheck; it is not an official Key Check system.' : 'The 9 Key Checks of the PalayCheck System (2022 revised edition).' ?> Record what you measured, not just a tick, so you can compare seasons.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_checks">
    <div class="kc-list">
    <?php foreach ($checks as $k => [$title, $target, $how, $measureLabel]): $r = $kc[$k] ?? ['result' => null, 'measured' => '', 'checked_on' => '', 'notes' => '']; ?>
      <section class="card kc kc-<?= h($r['result'] ?? 'open') ?>">
        <div class="kc-head"><span class="kc-num"><?= $k ?></span><div><h3><?= h($title) ?></h3><p class="small"><b>Target:</b> <?= h($target) ?></p><p class="small muted"><b>How and when:</b> <?= h($how) ?></p>
          <?php foreach ($kcTasks[$k] ?? [] as $t): ?><p class="small muted">Task: <?= h($t['title']) ?> · <?= h(due_text($t)) ?><?= $t['status'] === 'done' ? ' · done' : '' ?></p><?php endforeach; ?></div></div>
        <div class="kc-fields">
          <fieldset class="kc-result"><legend>Result</legend>
            <label class="check"><input type="radio" name="kc[<?= $k ?>][result]" value="met" <?= $r['result'] === 'met' ? 'checked' : '' ?>> Met</label>
            <label class="check"><input type="radio" name="kc[<?= $k ?>][result]" value="not_met" <?= $r['result'] === 'not_met' ? 'checked' : '' ?>> Not met</label>
            <label class="check"><input type="radio" name="kc[<?= $k ?>][result]" value="" <?= $r['result'] === null ? 'checked' : '' ?>> Not checked yet</label>
          </fieldset>
          <label><?= h($measureLabel) ?><input name="kc[<?= $k ?>][measured]" id="kc<?= $k ?>m" value="<?= h($r['measured']) ?>"></label>
          <label>Date checked<input type="date" name="kc[<?= $k ?>][checked_on]" id="kc<?= $k ?>d" value="<?= h($r['checked_on']) ?>"></label>
          <label class="full">Notes<input name="kc[<?= $k ?>][notes]" id="kc<?= $k ?>n" value="<?= h($r['notes']) ?>"></label>
        </div>
      </section>
    <?php endforeach; ?>
    </div>
    <div class="sticky-save"><button class="btn primary" type="submit">Save <?= $corn ? 'checklist' : 'Key Checks' ?></button></div>
  </form>

<?php elseif (in_array($tab, ['growth', 'diary', 'photos'], true)): ?>
  <?php require APP_DIR . '/views/cycle_' . $tab . '.php'; ?>

<?php elseif ($tab === 'expenses'): ?>
  <div class="page-head"><p class="muted">Total <?= peso($s['expenses']) ?> · <?= peso($s['expense_per_ha'], 0) ?> per ha</p>
    <a class="btn primary" href="<?= url('expense_edit', ['cycle_id' => $id]) ?>">Add expense</a></div>
  <div class="card tablewrap"><table>
    <thead><tr><th>Date</th><th>Stage</th><th>Item</th><th>Supplier</th><th class="num">Bill total</th><th class="num">This crop's part</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= dmy($r['expense_date']) ?></td><td><?= h($r['stage']) ?></td>
        <td><b><?= h($r['item']) ?></b><br><small class="muted"><?= h($r['category']) ?><?= $r['qty'] ? ' · ' . num($r['qty'], 2) . ' ' . h($r['unit']) : '' ?></small></td>
        <td><?= h($r['supplier']) ?></td><td class="num"><?= peso($r['total']) ?></td>
        <td class="num"><?= peso($r['share_amount']) ?><?= $r['splits'] > 1 ? '<br><small class="muted">split ' . (int)$r['splits'] . ' ways</small>' : '' ?></td>
        <td class="actions"><?php if ($r['receipt_file']): ?><a href="<?= url('receipt', ['id' => $r['id']]) ?>" target="_blank" rel="noopener">Receipt</a><?php endif; ?>
          <a href="<?= url('expense_edit', ['id' => $r['id'], 'back' => $back()]) ?>">Edit</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">No expenses yet for this crop.</td></tr><?php endif; ?>
    </tbody></table></div>

<?php elseif ($tab === 'workers'): ?>
  <p class="muted">Workers get a percentage of the <b>gross harvest</b>, before any other deduction. Cash advances (bale) are taken from the share at settlement. The share can be paid in <?= $grain ?>, cash or both.
    <?php if ($noPrice): ?><br><b>Set a <?= $grain ?> price</b> on this crop (or record a sale) so shares get a peso value.<?php else: ?> <?= ucfirst($grain) ?> is valued at ₱<?= num($s['price']) ?>/kg (<?= h($s['price_source']) ?>).<?php endif; ?></p>
  <div class="card tablewrap"><table>
    <thead><tr><th>Worker</th><th class="num">Share</th><th class="num">Share (kg)</th><th class="num">Share value</th><th class="num">Bale</th><th class="num">Given in <?= $grain ?></th><th class="num">Given in cash</th><th class="num">Balance</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($s['workers'] as $w): ?>
      <tr><td><b><?= h($w['name']) ?></b><?= $w['role'] ? '<br><small class="muted">' . h($w['role']) . '</small>' : '' ?></td>
        <td class="num"><?= num($w['pct'], 2) ?>%</td><td class="num"><?= num($w['share_kg'], 1) ?></td><td class="num"><?= peso($w['share_value']) ?></td>
        <td class="num"><?= peso($w['advances']) ?></td><td class="num"><?= num($w['palay_kg'], 1) ?> kg</td><td class="num"><?= peso($w['cash']) ?></td>
        <td class="num <?= $w['balance'] > 0.009 ? 'warn' : '' ?>"><?= peso($w['balance']) ?><?php if ($w['balance_kg'] !== null && abs($w['balance']) > 0.009): ?><br><small class="muted">≈ <?= num($w['balance_kg'], 1) ?> kg</small><?php endif; ?></td>
        <td class="actions"><a href="<?= url('slip', ['cycle' => $id, 'worker' => $w['worker_id']]) ?>">Settlement slip</a>
          <?= delete_button('cycle_worker', (int)$w['cw_id'], $back(), 'Remove') ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$s['workers']): ?><tr><td colspan="9" class="muted">No workers assigned to this crop yet.</td></tr><?php else: ?>
      <tr class="total"><td>Total</td><td class="num"><?= num($s['w']['pct'], 2) ?>%</td><td class="num"><?= num($s['w']['share_kg'], 1) ?></td><td class="num"><?= peso($s['w']['share_value']) ?></td>
        <td class="num"><?= peso($s['w']['advances']) ?></td><td class="num"><?= num($s['w']['palay_kg'], 1) ?> kg</td><td class="num"><?= peso($s['w']['cash']) ?></td><td class="num"><?= peso($s['w']['balance']) ?></td><td></td></tr>
    <?php endif; ?>
    </tbody></table></div>

  <div class="grid3">
    <section class="card">
      <h2>Set a worker's share</h2>
      <?php if (!$allWorkers): ?><p class="muted">First <a href="<?= url('worker_edit') ?>">add your workers</a>.</p><?php else: ?>
      <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="assign_worker">
        <label>Worker<select name="worker_id" id="aw_worker" required><option value="">Choose</option><?= opts(array_column($allWorkers, 'name', 'id'), null, true) ?></select></label>
        <label>Share of gross harvest (%)<input name="share_pct" id="aw_pct" inputmode="decimal" required placeholder="e.g. 10"></label>
        <label>Role<input name="role" id="aw_role" placeholder="e.g. katiwala, tagapag-ani"></label>
        <button class="btn primary" type="submit">Save share</button>
      </form><?php endif; ?>
    </section>
    <section class="card">
      <h2>Record cash advance (bale)</h2>
      <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="add_advance">
        <label>Worker<select name="worker_id" id="adv_worker" required><option value="">Choose</option><?= opts(array_column($allWorkers, 'name', 'id'), null, true) ?></select></label>
        <label>Date<input type="date" name="advance_date" id="adv_date" required value="<?= $today ?>"></label>
        <label>Amount (₱)<input name="amount" id="adv_amount" inputmode="decimal" required></label>
        <label>Notes<input name="notes" id="adv_notes"></label>
        <button class="btn primary" type="submit">Save advance</button>
      </form>
    </section>
    <section class="card">
      <h2>Pay out a share</h2>
      <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="add_payout">
        <label>Worker<select name="worker_id" id="po_worker" required><option value="">Choose</option><?= opts(array_column($allWorkers, 'name', 'id'), null, true) ?></select></label>
        <label>Date<input type="date" name="payout_date" id="po_date" required value="<?= $today ?>"></label>
        <label><?= ucfirst($grain) ?> given (kg)<input name="palay_kg" id="po_kg" inputmode="decimal" placeholder="0"></label>
        <label>Cash given (₱)<input name="cash_amount" id="po_cash" inputmode="decimal" placeholder="0"></label>
        <label>Notes<input name="notes" id="po_notes"></label>
        <button class="btn primary" type="submit">Save payout</button>
      </form>
    </section>
  </div>

  <div class="grid2">
    <section class="card tablewrap"><h2>Cash advances (bale)</h2><table>
      <thead><tr><th>Date</th><th>Worker</th><th class="num">Amount</th><th>Notes</th><th></th></tr></thead><tbody>
      <?php foreach ($advances as $a): ?><tr><td><?= dmy($a['advance_date']) ?></td><td><?= h($a['name']) ?></td><td class="num"><?= peso($a['amount']) ?></td><td><?= h($a['notes']) ?></td><td><?= delete_button('advance', (int)$a['id'], $back()) ?></td></tr><?php endforeach; ?>
      <?php if (!$advances): ?><tr><td colspan="5" class="muted">None yet.</td></tr><?php endif; ?>
    </tbody></table></section>
    <section class="card tablewrap"><h2>Share payouts</h2><table>
      <thead><tr><th>Date</th><th>Worker</th><th class="num"><?= ucfirst($grain) ?></th><th class="num">Cash</th><th></th></tr></thead><tbody>
      <?php foreach ($payouts as $p): ?><tr><td><?= dmy($p['payout_date']) ?></td><td><?= h($p['name']) ?></td><td class="num"><?= num($p['palay_kg'], 1) ?> kg</td><td class="num"><?= peso($p['cash_amount']) ?></td><td><?= delete_button('payout', (int)$p['id'], $back()) ?></td></tr><?php endforeach; ?>
      <?php if (!$payouts): ?><tr><td colspan="5" class="muted">None yet.</td></tr><?php endif; ?>
    </tbody></table></section>
  </div>

<?php elseif ($tab === 'harvest'): ?>
  <?php foreach ($phiNotes as $n): ?><p class="flash warn"><?= h($n) ?></p><?php endforeach; ?>
  <div class="grid2">
    <section class="card">
      <h2>Record harvest</h2>
      <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="add_harvest">
        <label>Harvest date<input type="date" name="harvest_date" id="harvest_date" required value="<?= $today ?>"></label>
        <label>Area harvested (ha)<input name="area_harvested_ha" id="area_harvested_ha" inputmode="decimal" value="<?= h((float)$c['area_ha']) ?>"></label>
        <label>Cavans (gross)<input name="cavans" id="h_cavans" inputmode="decimal" required></label>
        <label>kg per cavan<input name="kg_per_cavan" id="h_kg" inputmode="decimal" value="50"></label>
        <label>Moisture (%)<input name="moisture_pct" id="moisture_pct" inputmode="decimal" placeholder="<?= $corn ? 'e.g. 14' : 'e.g. 22' ?>"></label>
        <label>Notes<input name="notes" id="h_notes" placeholder="e.g. combine harvester"></label>
        <p class="full muted small">Enter the full harvest before worker shares. Shares are computed from this.<?= $corn ? ' Weigh shelled grain. Corn loses weight as it dries: if you dry before you sell, enter the dried weight and its moisture, so your stock stays right.' : '' ?></p>
        <button class="btn primary full" type="submit">Save harvest</button>
      </form>
    </section>
    <section class="card">
      <h2>Where the <?= $grain ?> went</h2>
      <table class="statement">
        <tr><td>Gross harvest</td><td class="num"><?= num($s['gross_kg'], 0) ?> kg</td></tr>
        <tr><td>Sold</td><td class="num">−<?= num($s['sold_kg'], 0) ?> kg</td></tr>
        <tr><td>Given to workers as <?= $grain ?></td><td class="num">−<?= num($s['palay_given_kg'], 0) ?> kg</td></tr>
        <tr class="total"><td>Still in stock</td><td class="num <?= $s['unsold_kg'] < 0 ? 'neg' : '' ?>"><?= num($s['unsold_kg'], 0) ?> kg</td></tr>
        <tr><td>Stock value at ₱<?= num($s['price']) ?>/kg</td><td class="num"><?= peso($s['unsold_value']) ?></td></tr>
      </table>
      <?php if ($s['unsold_kg'] < -0.01): ?><p class="flash err">More <?= $grain ?> was sold or given out than was harvested. Check the entries.</p><?php endif; ?>
      <p class="muted small">Yield: <?= num($s['yield_t_ha'], 2) ?> t/ha · <?= num($s['cav_per_ha'], 1) ?> cavans per ha.</p>
      <?php if ($corn): $dry = 0.0; $wet = false; foreach ($harvests as $r) { $kg = $r['cavans'] * $r['kg_per_cavan']; $k14 = kg_at_14((float)$kg, $r['moisture_pct'] === null ? null : (float)$r['moisture_pct']); if ($k14 !== null) $wet = true; $dry += $k14 ?? $kg; }
        if ($wet): ?><p class="muted small">Dried to 14% moisture, this harvest would weigh about <?= num($dry, 0) ?> kg.</p><?php endif; endif; ?>
    </section>
  </div>
  <div class="card tablewrap"><table>
    <thead><tr><th>Date</th><th class="num">Area (ha)</th><th class="num">Cavans</th><th class="num">kg/cavan</th><th class="num">Total kg</th><th class="num">Moisture</th><th>Notes</th><th></th></tr></thead><tbody>
    <?php foreach ($harvests as $r): ?><tr><td><?= dmy($r['harvest_date']) ?></td><td class="num"><?= $r['area_harvested_ha'] !== null ? num($r['area_harvested_ha'], 2) : '' ?></td>
      <td class="num"><?= num($r['cavans'], 1) ?></td><td class="num"><?= num($r['kg_per_cavan'], 1) ?></td><td class="num"><?= num($r['cavans'] * $r['kg_per_cavan'], 0) ?></td>
      <td class="num"><?= $r['moisture_pct'] !== null ? num($r['moisture_pct'], 1) . '%' : '' ?></td><td><?= h($r['notes']) ?></td><td><?= delete_button('harvest', (int)$r['id'], $back()) ?></td></tr><?php endforeach; ?>
    <?php if (!$harvests): ?><tr><td colspan="8" class="muted">No harvest recorded yet.</td></tr><?php endif; ?>
  </tbody></table></div>

<?php elseif ($tab === 'sales'): ?>
  <div class="grid2">
    <section class="card">
      <h2>Record a sale</h2>
      <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="add_sale">
        <label>Date<input type="date" name="sale_date" id="sale_date" required value="<?= $today ?>"></label>
        <label>Buyer<input name="buyer" id="buyer" required placeholder="<?= $corn ? 'e.g. trader, feed mill' : 'e.g. NFA, trader, rice mill' ?>"></label>
        <label>Cavans sold<input name="cavans" id="s_cavans" inputmode="decimal" required></label>
        <label>kg per cavan<input name="kg_per_cavan" id="s_kg" inputmode="decimal" value="50"></label>
        <label>Price per kg (₱)<input name="price_per_kg" id="price_per_kg" inputmode="decimal" required></label>
        <label>Notes<input name="notes" id="s_notes" placeholder="e.g. fresh, dried"></label>
        <label class="check full"><input type="checkbox" name="paid_now" id="paid_now" value="1" checked> Paid in full today</label>
        <label class="full">Paid by<select name="method" id="s_method"><?= opts(PAY_METHODS, 'Cash') ?></select></label>
        <button class="btn primary full" type="submit">Save sale</button>
      </form>
    </section>
    <section class="card">
      <h2>Record a payment</h2>
      <?php $open = array_filter($sales, fn($x) => $x['total'] - $x['paid'] > 0.009); ?>
      <?php if (!$open): ?><p class="muted">All sales are fully paid.</p><?php else: ?>
      <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="add_payment">
        <label>Sale<select name="sale_id" id="sale_id" required>
          <?php foreach ($open as $x): ?><option value="<?= $x['id'] ?>"><?= h($x['buyer']) ?>, <?= dmy($x['sale_date']) ?> · balance <?= peso($x['total'] - $x['paid']) ?></option><?php endforeach; ?>
        </select></label>
        <label>Date<input type="date" name="payment_date" id="payment_date" required value="<?= $today ?>"></label>
        <label>Amount (₱)<input name="amount" id="p_amount" inputmode="decimal" required></label>
        <label>Method<select name="method" id="p_method"><?= opts(PAY_METHODS, 'Cash') ?></select></label>
        <label>Notes<input name="notes" id="p_notes"></label>
        <button class="btn primary" type="submit">Save payment</button>
      </form><?php endif; ?>
      <p class="muted small">Sold <?= num($s['sold_kg'], 0) ?> kg for <?= peso($s['sales_total']) ?>. Received <?= peso($s['paid']) ?>. Still owed <?= peso($s['receivable']) ?>.</p>
    </section>
  </div>
  <div class="card tablewrap"><h2>Sales</h2><table>
    <thead><tr><th>Date</th><th>Buyer</th><th class="num">Cavans</th><th class="num">kg</th><th class="num">₱/kg</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Balance</th><th></th></tr></thead><tbody>
    <?php foreach ($sales as $x): $bal = $x['total'] - $x['paid']; ?><tr><td><?= dmy($x['sale_date']) ?></td><td><?= h($x['buyer']) ?></td><td class="num"><?= num($x['cavans'], 1) ?></td>
      <td class="num"><?= num($x['cavans'] * $x['kg_per_cavan'], 0) ?></td><td class="num"><?= num($x['price_per_kg']) ?></td><td class="num"><?= peso($x['total']) ?></td>
      <td class="num"><?= peso($x['paid']) ?></td><td class="num <?= $bal > 0.009 ? 'warn' : '' ?>"><?= peso($bal) ?></td><td><?= delete_button('sale', (int)$x['id'], $back()) ?></td></tr><?php endforeach; ?>
    <?php if (!$sales): ?><tr><td colspan="9" class="muted">No sales yet.</td></tr><?php endif; ?>
  </tbody></table></div>
  <div class="card tablewrap"><h2>Payments received</h2><table>
    <thead><tr><th>Date</th><th>From</th><th>Method</th><th class="num">Amount</th><th>Notes</th><th></th></tr></thead><tbody>
    <?php foreach ($payments as $p): ?><tr><td><?= dmy($p['payment_date']) ?></td><td><?= h($p['buyer']) ?> <small class="muted">(sale <?= dmy($p['sale_date']) ?>)</small></td><td><?= h($p['method']) ?></td>
      <td class="num"><?= peso($p['amount']) ?></td><td><?= h($p['notes']) ?></td><td><?= delete_button('payment', (int)$p['id'], $back()) ?></td></tr><?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="6" class="muted">No payments yet.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php endif; ?>
