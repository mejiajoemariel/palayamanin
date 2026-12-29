<?php
$id = get_int('id');
$cycles = cycles_list(false);
if (!$cycles) { flash('Start a crop first, then write in its diary.', 'err'); redirect(url('cycles')); }
if ($id) {
    $d = one('SELECT * FROM diary_entries WHERE id = ?', [$id]) ?? not_found();
} else {
    $active = array_values(array_filter($cycles, fn($c) => $c['status'] === 'Active'));
    $problem = (string)($_GET['problem'] ?? '');
    // From the guide: open on a crop that can have this problem.
    $fits = fn($x) => !isset(ALL_PROBLEMS[$problem]) || is_corn($x) === is_corn_problem($problem);
    $first = array_values(array_filter($active, $fits))[0] ?? array_values(array_filter($cycles, $fits))[0] ?? $active[0] ?? $cycles[0];
    $d = ['cycle_id' => get_int('cycle_id') ?? $first['id'], 'entry_date' => date('Y-m-d'), 'problem' => isset(ALL_PROBLEMS[$problem]) && $fits($first) ? $problem : null,
        'measure' => null, 'count_value' => null, 'weather' => null, 'temp_c' => null, 'rain_mm' => null, 'enemies' => null, 'notes' => null, 'lat' => null, 'lng' => null];
}
$errors = [];
if (is_post()) {
    $old = $d;
    $pick = fn(string $k, array $ok) => in_array($_POST[$k] ?? '', $ok, true) ? (string)$_POST[$k] : null;
    $d = ['cycle_id' => post_int('cycle_id'), 'entry_date' => post_date('entry_date'), 'problem' => $pick('problem', array_map('strval', array_keys(ALL_PROBLEMS))), 'measure' => null, 'count_value' => null,
        'weather' => $pick('weather', WEATHER), 'temp_c' => post_num('temp_c'), 'rain_mm' => post_num('rain_mm'), 'enemies' => post_str('enemies'), 'notes' => post_str('notes', 5000), 'lat' => post_num('lat'), 'lng' => post_num('lng')];
    if (!in_array($d['cycle_id'], array_map(fn($c) => (int)$c['id'], $cycles), true)) $d['cycle_id'] = null;
    $errors = require_fields(['Crop' => $d['cycle_id'], 'Date' => $d['entry_date']]);
    if ($d['cycle_id'] && $d['problem'] && is_corn(array_column($cycles, null, 'id')[$d['cycle_id']]) !== is_corn_problem($d['problem'])) $errors[] = 'That problem belongs to the other crop. Choose again.';
    if ($d['problem']) {
        $ms = problem_measures($d['problem']);
        $d['measure'] = $pick('measure', $ms) ?? $ms[0];
        $text = post_str('count_value', 200);
        if ($text !== null) {
            $n = parse_counts($text);
            if (!$n || min($n[1]) < 0) $errors[] = 'The count needs a number.';
            elseif (MEASURES[$d['measure']][1] === '%' && max($n[1]) > 100) $errors[] = 'A percentage cannot be more than 100.';
            elseif ($n[0] > 99999) $errors[] = 'The count is too big.';
            else $d['count_value'] = $n[0];
        }
    }
    if ($d['temp_c'] !== null && ($d['temp_c'] < 0 || $d['temp_c'] > 60)) $errors[] = 'Temperature must be between 0 and 60 °C.';
    if ($d['rain_mm'] !== null && ($d['rain_mm'] < 0 || $d['rain_mm'] > 2000)) $errors[] = 'Rain must be between 0 and 2000 mm.';
    if ($d['lat'] === null || $d['lng'] === null || abs($d['lat']) > 90 || abs($d['lng']) > 180) $d['lat'] = $d['lng'] = null;
    $hasPhoto = !empty(array_filter((array)($_FILES['photos']['name'] ?? [])));
    if (!$d['problem'] && !$d['notes'] && !$d['weather'] && $d['temp_c'] === null && $d['rain_mm'] === null && !$d['enemies'] && !$hasPhoto) $errors[] = 'Write a note, choose a problem, or add a photo.';

    if (!$errors) {
        $status = $d['problem'] ? ($id && $old['problem'] ? $old['status'] : 'open') : 'resolved';
        $row = $d + ['status' => $status];
        $cols = array_keys($row);
        if ($id) {
            q('UPDATE diary_entries SET ' . implode('=?, ', $cols) . '=? WHERE id=?', [...array_values($row), $id]);
            if ((int)$old['cycle_id'] !== (int)$d['cycle_id']) {
                q('UPDATE photos SET cycle_id = ? WHERE diary_id = ?', [$d['cycle_id'], $id]);
                q('UPDATE cycle_tasks SET cycle_id = ? WHERE source = ?', [$d['cycle_id'], "diary:$id"]);
            }
        } else {
            q('INSERT INTO diary_entries (' . implode(',', $cols) . ') VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')', array_values($row));
            $id = (int)db()->lastInsertId();
        }
        $entry = $row + ['id' => $id];
        $msg = 'Diary entry saved.';
        $c = get_cycle((int)$d['cycle_id']);
        if (!$d['problem']) schedule_check($entry, null);
        elseif ($status === 'open' && $c['status'] === 'Active' && (!isset($old['status']) || $old['problem'] !== $d['problem'])) {
            // First check: 3 days when it is over the limit, otherwise with the next weekly scouting.
            $j = judge($c, $d['problem'], $d['measure'], $d['count_value'], $d['entry_date']);
            schedule_check($entry, plus_days($d['entry_date'], in_array($j['state'], ['over', 'check'], true) ? 3 : 7));
            $msg .= ' A follow-up is on your tasks for ' . dmy(next_check_date($entry)) . '.';
        }
        [, $bad] = save_photos('photos', (int)$d['cycle_id'], $id, $d['entry_date'], null);
        flash($msg . ($bad ? ' But: ' . implode(' ', $bad) : ''), $bad ? 'warn' : 'ok');
        redirect(url('diary_entry', ['id' => $id]));
    }
}
// Limits for each current crop, so the form can compare the count while JM types.
$limits = [];
foreach ($cycles as $c) {
    if ($c['status'] !== 'Active' && (int)$c['id'] !== (int)$d['cycle_id']) continue;
    foreach (problems_for($c) as $code => $_) foreach (problem_measures($code) as $m) $limits[$c['id']][$code][$m] = problem_limit($c, $code, $m, date('Y-m-d'));
}
$info = [];
foreach (ALL_PROBLEMS as $code => $p) $info[$code] = ['signs' => $p['signs'], 'measures' => array_map(fn($m) => ['key' => $m, 'label' => MEASURES[$m][0], 'unit' => MEASURES[$m][1]], problem_measures($code))];
render('form_diary', compact('d', 'id', 'cycles', 'errors', 'limits', 'info'), $id ? 'Edit diary entry' : 'Diary entry');
