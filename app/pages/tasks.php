<?php
$views = ['week' => 'Overdue and next 7 days', 'month' => 'Next 30 days', 'done' => 'Done recently'];
$view = isset($views[$_GET['view'] ?? '']) ? $_GET['view'] : 'week';
$cycleId = get_int('cycle');
if ($view === 'done') {
    $tasks = all("SELECT t.*, " . crop_col() . ", c.season, c.year, p.name AS parcel_name FROM cycle_tasks t JOIN crop_cycles c ON c.id = t.cycle_id JOIN parcels p ON p.id = c.parcel_id JOIN farms f ON f.id = p.farm_id
        WHERE f.user_id = ? AND t.status <> 'pending' " . ($cycleId ? 'AND t.cycle_id = ? ' : '') . 'ORDER BY t.done_on DESC, t.id DESC LIMIT 100', $cycleId ? [uid(), $cycleId] : [uid()]);
} else {
    $tasks = due_tasks($view === 'week' ? 7 : 30, $cycleId);
}
$cycles = cycles_list(true);
$noCalendar = array_filter($cycles, fn($c) => empty($c['planting_date']));
render('tasks', compact('tasks', 'views', 'view', 'cycleId', 'cycles', 'noCalendar'), 'Tasks');
