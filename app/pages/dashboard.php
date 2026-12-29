<?php
$active = cycles_list(true);
$sums = [];
$owedByBuyers = 0; $owedToWorkers = 0; $unsold = [];
foreach ($active as $c) {
    $s = cycle_summary((int)$c['id']);
    $sums[$c['id']] = $s;
    $owedByBuyers += $s['receivable'];
    $owedToWorkers += max(0, $s['w']['balance']);
    $k = crop_key($c);
    $unsold[$k] = ['kg' => ($unsold[$k]['kg'] ?? 0) + max(0, $s['unsold_kg']), 'value' => ($unsold[$k]['value'] ?? 0) + $s['unsold_value']];
}
$recent = all('SELECT * FROM expenses WHERE user_id = ? ORDER BY expense_date DESC, id DESC LIMIT 6', [uid()]);
$setup = [
    'farm' => own_count('farms') > 0,
    'parcel' => own_count('parcels') > 0,
    'cycle' => own_count('crop_cycles') > 0,
];
$due = due_tasks(7);
$overdue = count(array_filter($due, fn($t) => task_state($t) === 'overdue'));
$openProblems = has_diary() ? diary_list("d.status = 'open' AND c.status = 'Active'") : [];
$phiNotes = [];
if (has_diary()) foreach ($active as $c) foreach (phi_warnings($c) as $n) $phiNotes[] = $c['parcel_name'] . ': ' . $n;
render('dashboard', compact('openProblems', 'phiNotes', 'due', 'overdue', 'active', 'sums', 'owedByBuyers', 'owedToWorkers', 'unsold', 'recent', 'setup'), 'Home');
