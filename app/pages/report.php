<?php
has_corn(); has_map();
$views = ['seasons' => 'Seasons', 'varieties' => 'Varieties', 'parcels' => 'Parcels', 'costs' => 'Costs', 'crops' => 'Each crop'];
$view = isset($views[is_string($_GET['view'] ?? null) ? $_GET['view'] : '']) ? $_GET['view'] : 'seasons';
$scope = read_scope();
$inScope = scope_cycles($scope);
$years = array_values(array_unique(array_map(fn($c) => (int)$c['year'], $inScope)));
rsort($years);
$year = get_int('year');
if (!in_array($year, $years, true)) $year = null;
$season = in_array($_GET['season'] ?? '', ['Wet', 'Dry'], true) ? $_GET['season'] : null;
$cropsUsed = array_values(array_intersect(array_keys(CROPS), array_map('crop_key', $inScope)));
$crop = in_array($_GET['crop'] ?? '', $cropsUsed, true) ? $_GET['crop'] : null;

$byCrop = [];
foreach ($cropsUsed as $k) if (!$crop || $crop === $k) $byCrop[$k] = [];
foreach ($inScope as $c) {
    if (($year && (int)$c['year'] !== $year) || ($season && $c['season'] !== $season) || !isset($byCrop[crop_key($c)])) continue;
    $byCrop[crop_key($c)][] = cycle_summary((int)$c['id']);
}
$byCrop = array_filter($byCrop);
$filters = array_filter(['at' => $scope['at'], 'year' => $year, 'season' => $season, 'crop' => $crop]);
$groups = []; $costs = [];
foreach ($byCrop as $k => $rows) {
    if ($view === 'costs') $costs[$k] = cost_categories($rows);
    elseif ($view !== 'crops') $groups[$k] = compare_crops($rows, $view);
}

if (isset($_GET['csv'])) {
    $r2 = fn($v) => $v === null ? '' : round($v, 2);
    $head = []; $out = [];
    if ($view === 'crops') {
        $head = ['Crop', 'Season', 'Year', 'Farm', 'Parcel', 'Variety', 'Status', 'Area (ha)', 'Harvest (kg)', 'Cavans', 'Yield (t/ha)', 'Harvest value', 'Expenses', 'Worker shares', 'Net income', 'Net income per ha', 'Cash profit', 'Cost per ha', 'Cost per kg'];
        foreach ($byCrop as $rows) foreach ($rows as $r) { $c = $r['cycle']; $m = $r['gross_kg'] > 0 && $r['price'] > 0;
            $out[] = [CROPS[crop_key($c)], $c['season'], $c['year'], $c['farm_name'], $c['parcel_name'], (string)$c['variety'], $c['status'], $r2($r['area']), $r2($r['gross_kg']), $r2($r['cavans']), $r['gross_kg'] > 0 ? $r2($r['yield_t_ha']) : '',
                $m ? $r2($r['harvest_value']) : '', $r2($r['expenses']), $m ? $r2($r['share_cost']) : '', $m ? $r2($r['true_profit']) : '', $m ? $r2($r['true_profit_ha']) : '', $r2($r['cash_profit']), $m ? $r2($r['cost_per_ha']) : '', $m ? $r2($r['cost_per_kg']) : '']; }
    } elseif ($view === 'costs') {
        $head = ['Crop', 'Cost', 'Total', 'Per ha', 'Share %'];
        foreach ($costs as $k => $cats) { $sum = array_sum($cats); $ha = array_sum(array_column($byCrop[$k], 'area')); foreach ($cats as $n => $v) $out[] = [CROPS[$k], $n, $r2($v), $r2($v / $ha), $sum ? round($v / $sum * 100, 1) : '']; }
    } else {
        $head = ['Crop', ['seasons' => 'Season', 'varieties' => 'Variety', 'parcels' => 'Parcel'][$view], 'Harvests', 'Area (ha)', 'Harvest (kg)', 'Yield (t/ha)', 'Cavans per ha', 'Net income per ha', 'Cost per ha', 'Cost per kg', 'Average selling price per kg'];
        foreach ($groups as $k => $gs) foreach ($gs as $g) if ($g['crops']) $out[] = [CROPS[$k], $g['label'], $g['crops'], $r2($g['area']), $r2($g['kg']), $r2($g['yield']), $r2($g['cav_ha']), $r2($g['net_ha']), $r2($g['cost_ha']), $r2($g['cost_kg']), $r2($g['price'])];
    }
    send_csv('farm-report-' . $view . '-' . date('Y-m-d'), $head, $out);
}
render('report', compact('views', 'view', 'scope', 'years', 'year', 'season', 'crop', 'cropsUsed', 'byCrop', 'filters', 'groups', 'costs'), 'Reports');
