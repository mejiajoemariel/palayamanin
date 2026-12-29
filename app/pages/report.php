<?php
$years = array_column(all('SELECT DISTINCT t.year FROM crop_cycles t ' . OWNED['crop_cycles'] . ' WHERE o.user_id = ? ORDER BY t.year DESC', [uid()]), 'year');
$year = get_int('year');
$crop = isset(CROPS[$_GET['crop'] ?? '']) ? $_GET['crop'] : null;
$cropsUsed = array_values(array_unique(array_map('crop_key', cycles_list(false))));
$rows = [];
foreach (cycles_list(false) as $c) {
    if ($year && (int)$c['year'] !== $year) continue;
    if ($crop && crop_key($c) !== $crop) continue;
    $rows[] = cycle_summary((int)$c['id']);
}
$t = ['area' => 0, 'gross_kg' => 0, 'sales_total' => 0, 'expenses' => 0, 'share_cost' => 0, 'true_profit' => 0, 'cash_profit' => 0, 'harvest_value' => 0];
foreach ($rows as $r) foreach ($t as $k => $_) $t[$k] += $r[$k];
// Yield and cost per kg only make sense within one crop.
$byCrop = [];
foreach ($rows as $r) foreach (['area', 'gross_kg', 'expenses', 'share_cost'] as $k) $byCrop[crop_key($r['cycle'])][$k] = ($byCrop[crop_key($r['cycle'])][$k] ?? 0) + $r[$k];
render('report', compact('crop', 'cropsUsed', 'byCrop', 'rows', 't', 'years', 'year'), 'Profit report');
