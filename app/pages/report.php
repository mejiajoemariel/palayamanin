<?php
$years = array_column(all('SELECT DISTINCT t.year FROM crop_cycles t ' . OWNED['crop_cycles'] . ' WHERE o.user_id = ? ORDER BY t.year DESC', [uid()]), 'year');
$year = get_int('year');
$rows = [];
foreach (cycles_list(false) as $c) {
    if ($year && (int)$c['year'] !== $year) continue;
    $rows[] = cycle_summary((int)$c['id']);
}
$t = ['area' => 0, 'gross_kg' => 0, 'sales_total' => 0, 'expenses' => 0, 'share_cost' => 0, 'true_profit' => 0, 'cash_profit' => 0, 'harvest_value' => 0];
foreach ($rows as $r) foreach ($t as $k => $_) $t[$k] += $r[$k];
render('report', compact('rows', 't', 'years', 'year'), 'Profit report');
