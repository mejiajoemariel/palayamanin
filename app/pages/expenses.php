<?php
$cycleId = get_int('cycle');
$stage = in_array($_GET['stage'] ?? '', STAGES, true) ? $_GET['stage'] : null;
$where = ['e.user_id = ?']; $params = [uid()];
if ($cycleId) { $where[] = 'e.id IN (SELECT expense_id FROM expense_allocations WHERE cycle_id = ?)'; $params[] = $cycleId; }
if ($stage) { $where[] = 'e.stage = ?'; $params[] = $stage; }
$rows = all('SELECT e.*, (SELECT GROUP_CONCAT(CONCAT(c.season, \' \', c.year, \' \', ' . (has_corn() ? 'IF(c.crop = \'corn\', \'corn \', \'\'), ' : '') . 'p.name) SEPARATOR \', \')
        FROM expense_allocations a JOIN crop_cycles c ON c.id = a.cycle_id JOIN parcels p ON p.id = c.parcel_id WHERE a.expense_id = e.id) AS crops
    FROM expenses e ' . 'WHERE ' . implode(' AND ', $where) . ' ORDER BY e.expense_date DESC, e.id DESC LIMIT 500', $params);
$total = array_sum(array_column($rows, 'total'));
$cycles = cycles_list(false);
render('expenses', compact('rows', 'total', 'cycles', 'cycleId', 'stage'), 'Expenses');
