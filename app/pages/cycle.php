<?php
$id = get_int('id') ?? not_found();
has_corn(); // adds the corn columns before the crop is read
$c = get_cycle($id) ?? not_found();
$tabs = ['summary' => 'Summary', 'calendar' => 'Calendar', 'checks' => is_corn($c) ? 'Checklist' : 'Key Checks', 'growth' => 'Monitoring', 'diary' => 'Diary', 'photos' => 'Photos', 'expenses' => 'Expenses', 'workers' => 'Workers', 'harvest' => 'Harvest', 'sales' => 'Sales'];
if (!has_diary()) unset($tabs['growth'], $tabs['diary'], $tabs['photos']);
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'summary';
$errors = [];

if (is_post()) {
    $action = (string)($_POST['action'] ?? '');
    $back = url('cycle', ['id' => $id, 'tab' => $tab]);
    switch ($action) {
        case 'assign_worker':
            $wid = post_int('worker_id'); $pct = post_num('share_pct');
            $errors = require_fields(['Worker' => $wid, 'Share %' => $pct]);
            if ($wid && !own_row('workers', $wid)) $errors[] = 'Choose one of your workers.';
            if ($pct !== null && ($pct <= 0 || $pct > 100)) $errors[] = 'Share must be between 0 and 100%.';
            if (!$errors) {
                q('INSERT INTO cycle_workers (cycle_id, worker_id, share_pct, role) VALUES (?,?,?,?)
                   ON DUPLICATE KEY UPDATE share_pct = VALUES(share_pct), role = VALUES(role)', [$id, $wid, $pct, post_str('role', 80)]);
                flash('Worker share saved.'); redirect($back);
            }
            break;
        case 'add_advance':
            $row = [post_int('worker_id'), post_date('advance_date'), post_num('amount')];
            $errors = require_fields(['Worker' => $row[0], 'Date' => $row[1], 'Amount' => $row[2]]);
            if ($row[0] && !own_row('workers', $row[0])) $errors[] = 'Choose one of your workers.';
            if (!$errors) {
                q('INSERT INTO cash_advances (cycle_id, worker_id, advance_date, amount, notes) VALUES (?,?,?,?,?)', [$id, ...$row, post_str('notes')]);
                flash('Cash advance (bale) recorded.'); redirect($back);
            }
            break;
        case 'add_payout':
            $row = [post_int('worker_id'), post_date('payout_date'), post_num('palay_kg') ?? 0.0, post_num('cash_amount') ?? 0.0];
            $errors = require_fields(['Worker' => $row[0], 'Date' => $row[1]]);
            if ($row[0] && !own_row('workers', $row[0])) $errors[] = 'Choose one of your workers.';
            if ($row[2] <= 0 && $row[3] <= 0) $errors[] = 'Enter ' . grain($c) . ' (kg), cash, or both.';
            if (!$errors) {
                q('INSERT INTO worker_payouts (cycle_id, worker_id, payout_date, palay_kg, cash_amount, notes) VALUES (?,?,?,?,?,?)', [$id, ...$row, post_str('notes')]);
                flash('Share payout recorded.'); redirect($back);
            }
            break;
        case 'add_harvest':
            $row = [post_date('harvest_date'), post_num('area_harvested_ha'), post_num('cavans'), post_num('kg_per_cavan') ?? 50.0, post_num('moisture_pct')];
            $errors = require_fields(['Harvest date' => $row[0], 'Cavans' => $row[2]]);
            if (!$errors) {
                q('INSERT INTO harvests (cycle_id, harvest_date, area_harvested_ha, cavans, kg_per_cavan, moisture_pct, notes) VALUES (?,?,?,?,?,?,?)', [$id, ...$row, post_str('notes')]);
                if ($c['status'] === 'Active') q("UPDATE crop_cycles SET status = 'Harvested' WHERE id = ?", [$id]);
                flash('Harvest recorded.'); redirect($back);
            }
            break;
        case 'add_sale':
            $row = [post_date('sale_date'), post_str('buyer', 120), post_num('cavans'), post_num('kg_per_cavan') ?? 50.0, post_num('price_per_kg')];
            $errors = require_fields(['Date' => $row[0], 'Buyer' => $row[1], 'Cavans' => $row[2], 'Price per kg' => $row[4]]);
            if (!$errors) {
                q('INSERT INTO sales (cycle_id, sale_date, buyer, cavans, kg_per_cavan, price_per_kg, notes) VALUES (?,?,?,?,?,?,?)', [$id, ...$row, post_str('notes')]);
                $saleId = (int)db()->lastInsertId();
                if (!empty($_POST['paid_now'])) {
                    q('INSERT INTO payments (sale_id, payment_date, amount, method) VALUES (?,?,?,?)', [$saleId, $row[0], round($row[2] * $row[3] * $row[4], 2), post_str('method', 40) ?? 'Cash']);
                }
                flash('Sale recorded.'); redirect($back);
            }
            break;
        case 'save_checks':
            foreach (array_keys(key_checks($c)) as $k) {
                $res = $_POST['kc'][$k]['result'] ?? '';
                $res = in_array($res, ['met', 'not_met'], true) ? $res : null;
                $meas = mb_substr(trim((string)($_POST['kc'][$k]['measured'] ?? '')), 0, 120) ?: null;
                $notes = mb_substr(trim((string)($_POST['kc'][$k]['notes'] ?? '')), 0, 500) ?: null;
                $d = (string)($_POST['kc'][$k]['checked_on'] ?? '');
                $d = DateTime::createFromFormat('Y-m-d', $d) ? $d : null;
                if ($res === null && $meas === null && $notes === null) { q('DELETE FROM key_check_results WHERE cycle_id = ? AND key_check = ?', [$id, $k]); continue; }
                q('INSERT INTO key_check_results (cycle_id, key_check, result, measured, checked_on, notes) VALUES (?,?,?,?,?,?)
                   ON DUPLICATE KEY UPDATE result = VALUES(result), measured = VALUES(measured), checked_on = VALUES(checked_on), notes = VALUES(notes)',
                   [$id, $k, $res, $meas, $d ?? ($res ? date('Y-m-d') : null), $notes]);
            }
            flash(is_corn($c) ? 'Checklist saved.' : 'Key Checks saved.'); redirect($back);
        case 'add_task':
            $row = [post_str('title', 255), post_date('due_start'), post_date('due_end')];
            $errors = require_fields(['Task' => $row[0], 'Date' => $row[1]]);
            if (!$errors) {
                $end = $row[2] && $row[2] >= $row[1] ? $row[2] : $row[1];
                q('INSERT INTO cycle_tasks (cycle_id, stage, title, details, due_start, due_end, sort) VALUES (?,?,?,?,?,?,999)',
                  [$id, post_str('stage', 40) ?? 'My task', $row[0], post_str('details', 2000), $row[1], $end]);
                flash('Task added.'); redirect($back);
            }
            break;
        case 'clear_overdue':
            $n = q("UPDATE cycle_tasks SET status = 'done', done_on = CURDATE(), notes = COALESCE(notes, 'Marked done in bulk') WHERE cycle_id = ? AND status = 'pending' AND due_end < CURDATE()", [$id])->rowCount();
            flash("$n overdue tasks marked done."); redirect($back);
        case 'sync_tasks':
            $n = sync_tasks($id);
            flash("Calendar updated ($n tasks rebuilt from the current dates)."); redirect($back);
        case 'add_growth':
            $row = ['obs_date' => post_date('obs_date')]; $raw = []; $any = false;
            $errors = require_fields(['Date' => $row['obs_date']]);
            foreach (growth_items($c) as $k => [$label, , $min, $max]) {
                $row[$k] = null;
                $text = post_str($k, 200);
                if ($text === null) continue;
                $n = parse_counts($text);
                if (!$n) { $errors[] = "$label needs a number."; continue; }
                if (min($n[1]) < $min || max($n[1]) > $max) { $errors[] = "$label must be between $min and $max."; continue; }
                $row[$k] = $n[0]; $any = true;
                if (count($n[1]) > 1) $raw[] = $label . ': ' . implode(', ', array_map('short_num', $n[1]));
            }
            if (!$any && !$errors) $errors[] = 'Enter at least one measurement.';
            if (!$errors) {
                $row += ['cycle_id' => $id, 'counts' => $raw ? mb_substr(implode('; ', $raw), 0, 500) : null, 'notes' => post_str('notes', 500)];
                q('INSERT INTO growth_logs (' . implode(',', array_keys($row)) . ') VALUES (' . rtrim(str_repeat('?,', count($row)), ',') . ')', array_values($row));
                flash('Field check saved.'); redirect($back);
            }
            break;
        case 'save_height':
            $hcm = post_num('height_target');
            if ($hcm !== null && ($hcm < 40 || $hcm > 400)) { $errors[] = 'Height must be between 40 and 400 cm.'; break; }
            q('INSERT INTO crop_targets (cycle_id, height_cm) VALUES (?,?) ON DUPLICATE KEY UPDATE height_cm = VALUES(height_cm)', [$id, $hcm]);
            flash('Height target saved.'); redirect($back);
        case 'use_for_check':
            $log = one('SELECT * FROM growth_logs WHERE id = ? AND cycle_id = ?', [post_int('log_id'), $id]);
            $key = (string)($_POST['key'] ?? '');
            $kcRow = $log && isset(growth_items($c)[$key]) && $log[$key] !== null ? growth_key_check($c, $key, (float)$log[$key], $log['obs_date']) : null;
            if ($kcRow) {
                // Keeps the notes. A result the numbers can't settle stays as it was.
                q('INSERT INTO key_check_results (cycle_id, key_check, result, measured, checked_on) VALUES (?,?,?,?,?)
                   ON DUPLICATE KEY UPDATE result = COALESCE(VALUES(result), result), measured = VALUES(measured), checked_on = VALUES(checked_on)', [$id, $kcRow[0], $kcRow[1], $kcRow[2], $log['obs_date']]);
                flash(key_check_name($c) . " {$kcRow[0]} updated." . ($kcRow[1] === null ? ' Choose Met or Not met there yourself.' : '')); redirect(url('cycle', ['id' => $id, 'tab' => 'checks']));
            }
            break;
        case 'add_payment':
            $saleId = post_int('sale_id');
            $sale = $saleId ? one('SELECT id FROM sales WHERE id = ? AND cycle_id = ?', [$saleId, $id]) : null;
            $row = [post_date('payment_date'), post_num('amount')];
            $errors = require_fields(['Sale' => $sale ? 1 : null, 'Date' => $row[0], 'Amount' => $row[1]]);
            if (!$errors) {
                q('INSERT INTO payments (sale_id, payment_date, amount, method, notes) VALUES (?,?,?,?,?)', [$saleId, ...$row, post_str('method', 40), post_str('notes')]);
                flash('Payment recorded.'); redirect($back);
            }
            break;
    }
}

$s = cycle_summary($id);
$data = compact('c', 's', 'tabs', 'tab', 'errors', 'id');
if ($tab === 'expenses') {
    $data['rows'] = all('SELECT e.*, a.amount AS share_amount, (SELECT COUNT(*) FROM expense_allocations x WHERE x.expense_id = e.id) AS splits
        FROM expense_allocations a JOIN expenses e ON e.id = a.expense_id WHERE a.cycle_id = ? ORDER BY e.expense_date DESC, e.id DESC', [$id]);
}
if ($tab === 'workers') {
    $data['allWorkers'] = all('SELECT id, name FROM workers WHERE active = 1 AND user_id = ? ORDER BY name', [uid()]);
    $data['advances'] = all('SELECT a.*, w.name FROM cash_advances a JOIN workers w ON w.id = a.worker_id WHERE a.cycle_id = ? ORDER BY a.advance_date DESC', [$id]);
    $data['payouts'] = all('SELECT p.*, w.name FROM worker_payouts p JOIN workers w ON w.id = p.worker_id WHERE p.cycle_id = ? ORDER BY p.payout_date DESC', [$id]);
}
if ($tab === 'calendar') {
    $data['stages'] = crop_stages($c);
    $data['anchors'] = crop_anchors($c);
    $data['tasks'] = array_map(fn($t) => $t + ['crop' => crop_key($c)], all('SELECT * FROM cycle_tasks WHERE cycle_id = ? ORDER BY due_start, sort, id', [$id]));
}
if ($tab === 'checks') {
    $data['kc'] = [];
    foreach (all('SELECT * FROM key_check_results WHERE cycle_id = ?', [$id]) as $r) $data['kc'][(int)$r['key_check']] = $r;
    $data['kcTasks'] = [];
    foreach (all("SELECT key_check, title, due_start, due_end, status FROM cycle_tasks WHERE cycle_id = ? AND key_check IS NOT NULL AND code NOT LIKE 'scout_%' ORDER BY due_start", [$id]) as $t) $data['kcTasks'][(int)$t['key_check']][] = $t;
}
if ($tab === 'summary') {
    $data['due'] = due_tasks(7, $id);
    $data['stage'] = current_stage($c);
    $data['kcMet'] = (int)val("SELECT COUNT(*) FROM key_check_results WHERE cycle_id = ? AND result = 'met'", [$id]);
}
if ($tab === 'growth') {
    $data['logs'] = all('SELECT * FROM growth_logs WHERE cycle_id = ? ORDER BY obs_date, id', [$id]);
    $t = val('SELECT height_cm FROM crop_targets WHERE cycle_id = ?', [$id]);
    $data['heightTarget'] = $t === null ? null : (float)$t;
}
if ($tab === 'diary') $data['entries'] = diary_list('d.cycle_id = ?', [$id]);
if ($tab === 'photos') $data['photos'] = photos_list('ph.cycle_id = ?', [$id]);
if (in_array($tab, ['summary', 'diary', 'harvest'], true)) $data['phiNotes'] = has_diary() ? phi_warnings($c) : [];
if ($tab === 'summary') $data['openProblems'] = has_diary() ? diary_list("d.cycle_id = ? AND d.status = 'open'", [$id]) : [];
if ($tab === 'harvest') {
    $data['harvests'] = all('SELECT * FROM harvests WHERE cycle_id = ? ORDER BY harvest_date', [$id]);
}
if ($tab === 'sales') {
    $data['sales'] = all('SELECT s.*, ROUND(s.cavans*s.kg_per_cavan*s.price_per_kg, 2) AS total,
        (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.sale_id = s.id) AS paid FROM sales s WHERE s.cycle_id = ? ORDER BY s.sale_date', [$id]);
    $data['payments'] = all('SELECT p.*, s.buyer, s.sale_date FROM payments p JOIN sales s ON s.id = p.sale_id WHERE s.cycle_id = ? ORDER BY p.payment_date DESC', [$id]);
}
render('cycle', $data, $c['season'] . ' ' . $c['year'] . ' · ' . (is_corn($c) ? 'Corn · ' : '') . $c['parcel_name']);
