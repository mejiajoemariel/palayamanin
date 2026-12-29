<?php
$id = get_int('id') ?? not_found();
$d = diary_list('d.id = ?', [$id])[0] ?? not_found();
$c = get_cycle((int)$d['cycle_id']);
$back = url('diary_entry', ['id' => $id]);
$errors = [];

if (is_post()) {
    switch ((string)($_POST['action'] ?? '')) {
        case 'add_check':
            $date = post_date('check_date'); $res = isset(CHECK_RESULTS[$_POST['result'] ?? '']) ? $_POST['result'] : null;
            $errors = require_fields(['Date' => $date, 'How is it now' => $res]);
            $text = post_str('count_value', 200); $n = $text === null ? null : parse_counts($text);
            if ($text !== null && (!$n || min($n[1]) < 0 || $n[0] > 99999 || (MEASURES[$d['measure']][1] === '%' && max($n[1]) > 100))) $errors[] = 'Check the count: it needs a sensible number.';
            if ($date && $date < $d['entry_date']) $errors[] = 'The check cannot be before the entry (' . dmy($d['entry_date']) . ').';
            if ($errors) break;
            q('INSERT INTO diary_checks (diary_id, check_date, count_value, result, notes) VALUES (?,?,?,?,?)', [$id, $date, $n[0] ?? null, $res, post_str('notes', 500)]);
            q("UPDATE cycle_tasks SET status = 'done', done_on = ? WHERE source = ? AND status = 'pending'", [$date, "diary:$id"]);
            if ($res === 'resolved') {
                q("UPDATE diary_entries SET status = 'resolved', resolved_on = ? WHERE id = ?", [$date, $id]);
                flash('Marked solved.');
            } else {
                q("UPDATE diary_entries SET status = 'open', resolved_on = NULL WHERE id = ?", [$id]);
                schedule_check($d, plus_days($date, $res === 'better' ? 7 : 3));
                flash('Check saved. Next one: ' . dmy(next_check_date($d)) . '.');
            }
            redirect($back);
        case 'add_treatment':
            $t = ['treat_date' => post_date('treat_date'), 'type' => in_array($_POST['type'] ?? '', TREAT_TYPES, true) ? $_POST['type'] : null, 'product' => post_str('product', 160), 'dose' => post_str('dose', 120),
                'area_ha' => post_num('area_ha'), 'phi_days' => post_int('phi_days'), 'cost' => post_num('cost'), 'notes' => post_str('notes', 500)];
            $errors = require_fields(['Date' => $t['treat_date'], 'Type' => $t['type'], 'Product or work done' => $t['product']]);
            if ($t['cost'] !== null && $t['cost'] < 0) $errors[] = 'Cost cannot be negative.';
            if ($t['area_ha'] !== null && ($t['area_ha'] <= 0 || $t['area_ha'] > 9999)) $errors[] = 'Area treated must be more than 0.';
            if ($t['phi_days'] !== null && $t['phi_days'] > 365) $errors[] = 'Days before harvest must be 365 or less.';
            if ($errors) break;
            $chem = in_array($t['type'], CHEMICALS, true);
            if (!$chem) $t['phi_days'] = null;
            db()->beginTransaction();
            $expenseId = null;
            if ($t['cost'] > 0 && !empty($_POST['to_expenses'])) {
                $cat = $chem || $t['type'] === 'Biological control' ? 'Pesticide / herbicide / molluscicide' : ($t['type'] === 'Fertilizer or nutrient' ? 'Fertilizer' : 'Labor (cash wages)');
                q('INSERT INTO expenses (user_id, expense_date, stage, category, item, total, remarks) VALUES (?,?,?,?,?,?,?)', [uid(), $t['treat_date'], 'Crop care', $cat, $t['product'], $t['cost'], 'From the diary: ' . problem_name($d['problem'])]);
                $expenseId = (int)db()->lastInsertId();
                q('INSERT INTO expense_allocations (expense_id, cycle_id, amount) VALUES (?,?,?)', [$expenseId, $c['id'], $t['cost']]);
            }
            $t += ['diary_id' => $id, 'expense_id' => $expenseId];
            q('INSERT INTO treatments (' . implode(',', array_keys($t)) . ') VALUES (' . rtrim(str_repeat('?,', count($t)), ',') . ')', array_values($t));
            q("UPDATE diary_entries SET status = 'open', resolved_on = NULL WHERE id = ?", [$id]);
            // Sprays show their effect within days; other work takes about a week.
            if ($c['status'] === 'Active') schedule_check($d, plus_days($t['treat_date'], in_array($t['type'], ['Insecticide', 'Molluscicide'], true) ? 3 : 7));
            db()->commit();
            $next = next_check_date($d);
            flash('Treatment saved' . ($expenseId ? ' and added to Expenses' : '') . '.' . ($next ? ' Check the result on ' . dmy($next) . '.' : ''));
            redirect($back);
        case 'reschedule':
            $date = post_date('next_check');
            if (!$date) { $errors[] = 'Choose a date.'; break; }
            schedule_check($d, $date);
            flash('Next check: ' . dmy(next_check_date($d)) . '.'); redirect($back);
        case 'add_photos':
            [$n, $bad] = save_photos('photos', (int)$c['id'], $id, post_date('taken_on') ?? date('Y-m-d'), post_str('caption'));
            if (!$n && !$bad) $bad = ['Choose a photo first.'];
            flash(trim(($n ? $n . ($n === 1 ? ' photo' : ' photos') . ' added. ' : '') . implode(' ', $bad)), $bad ? 'warn' : 'ok'); redirect($back);
    }
}
$checks = all('SELECT * FROM diary_checks WHERE diary_id = ? ORDER BY check_date, id', [$id]);
$treatments = all('SELECT t.*, a.amount AS expense_amount FROM treatments t LEFT JOIN expense_allocations a ON a.expense_id = t.expense_id AND a.cycle_id = ? WHERE t.diary_id = ? ORDER BY t.treat_date, t.id', [$c['id'], $id]);
$photos = photos_list('ph.diary_id = ?', [$id]);
$products = array_values(array_filter(products_for(is_corn($c)), fn($p) => in_array($d['problem'], $p[2], true)));
$next = $d['problem'] ? next_check_date($d) : null;
$phiNotes = phi_warnings($c);
render('diary_entry', compact('d', 'c', 'id', 'back', 'errors', 'checks', 'treatments', 'photos', 'products', 'next', 'phiNotes'), problem_name($d['problem']));
