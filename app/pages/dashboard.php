<?php
has_corn(); has_map(); // adds the new columns before anything is read
$setup = ['farm' => own_count('farms') > 0, 'parcel' => own_count('parcels') > 0, 'cycle' => own_count('crop_cycles') > 0];
$scope = read_scope();
$inScope = scope_cycles($scope);
$seasons = [];
foreach ($inScope as $c) $seasons[$c['season'] . '-' . $c['year']] = [season_order($c['season'], (int)$c['year']), $c['season'] . ' ' . $c['year']];
uasort($seasons, fn($a, $b) => strcmp($b[0], $a[0]));
$season = isset($seasons[is_string($_GET['season'] ?? null) ? $_GET['season'] : '']) ? $_GET['season'] : '';
$past = $season !== '';
$crops = array_values(array_filter($inScope, fn($c) => $past ? $c['season'] . '-' . $c['year'] === $season : $c['status'] !== 'Closed'));
$sums = [];
foreach ($crops as $c) $sums[$c['id']] = cycle_summary((int)$c['id']);
$t = sum_crops($sums);
$ids = array_flip(array_column($crops, 'id'));
$due = $past ? [] : array_values(array_filter(due_tasks(7), fn($x) => isset($ids[$x['cycle_id']])));
$overdue = count(array_filter($due, fn($x) => task_state($x) === 'overdue'));
$alerts = $past ? [] : crop_alerts($crops, $sums, $due);
$places = $past ? [] : wx_places($scope['parcels']);

// The chart follows one crop: the chosen one, else the growing crop with the most field checks.
$chart = null;
$growing = array_values(array_filter($crops, fn($c) => $c['status'] === 'Active' && !empty($c['planting_date'])));
if (!$past && has_diary() && $growing) {
    $n = array_column(all('SELECT cycle_id, COUNT(*) AS n FROM growth_logs WHERE cycle_id IN (' . implode(',', array_map(fn($c) => (int)$c['id'], $growing)) . ') GROUP BY cycle_id'), 'n', 'cycle_id');
    usort($growing, fn($a, $b) => ($n[$b['id']] ?? 0) <=> ($n[$a['id']] ?? 0));
    $pick = $growing[0];
    foreach ($growing as $c) if ((int)$c['id'] === get_int('crop')) $pick = $c;
    $logs = all('SELECT * FROM growth_logs WHERE cycle_id = ? ORDER BY obs_date, id', [$pick['id']]);
    $has = fn($k) => count(array_filter($logs, fn($l) => $l[$k] !== null));
    // Water has its own gauge, so the chart shows a growth measure.
    $keys = array_values(array_diff(growth_charts($pick), ['water_cm'])); $key = $keys[0];
    foreach ($keys as $k) if ($has($k) > $has($key)) $key = $k;
    if (in_array($_GET['m'] ?? '', $keys, true)) $key = $_GET['m'];
    $chart = ['c' => $pick, 'logs' => $logs, 'keys' => $keys, 'key' => $key, 'height' => height_target($pick), 'last' => latest_readings($pick)];
}
$recent = $crops ? all('SELECT e.expense_date, e.item, e.stage, SUM(a.amount) AS total FROM expense_allocations a JOIN expenses e ON e.id = a.expense_id WHERE e.user_id = ? AND a.cycle_id IN (' . implode(',', array_map('intval', array_keys($sums))) . ')
    GROUP BY e.id, e.expense_date, e.item, e.stage ORDER BY e.expense_date DESC, e.id DESC LIMIT 6', [uid()]) : [];
render('dashboard', compact('setup', 'scope', 'seasons', 'season', 'past', 'crops', 'sums', 't', 'due', 'overdue', 'alerts', 'places', 'chart', 'growing', 'recent'), 'Home');
