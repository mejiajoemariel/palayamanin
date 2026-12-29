<?php
declare(strict_types=1);

/*
 * Crop monitoring (Phase 3). Targets are from PalayCheck 2022 (Key Check numbers) and IRRI step-by-step production.
 * '(est.)' targets are typical values, not PhilRice limits, and depend on the variety.
 */
// key => [label, unit, lowest, highest accepted, how to measure]
const GROWTH = [
    'tillers' => ['Tillers per hill', 'per hill', 0, 150, 'Count at least 3 hills in different spots.'],
    'height_cm' => ['Plant height', 'cm', 0, 250, 'From the soil to the tip of the tallest leaf.'],
    'water_cm' => ['Water depth', 'cm', -60, 60, 'Below the soil in the AWD tube: use a minus, like -10.'],
    'lcc_low' => ['Pale leaves (LCC)', 'of 10 leaves', 0, 10, ''],
    'density' => ['Plant stand', 'per m²', 0, 2000, ''],
    'panicles' => ['Panicles', 'per m²', 0, 2000, 'At dough stage: 3 spots, 1×1 m.'],
    'golden_pct' => ['Golden grains', '%', 0, 100, 'Near harvest: how much of the panicle is golden yellow.'],
];
const GROWTH_CHARTS = ['tillers', 'height_cm', 'water_cm', 'lcc_low'];

/** Reads "12, 15 14" as separate counts. Returns [average, counts] or null when there is no number. */
function parse_counts(string $s): ?array {
    if (!preg_match_all('/(?<![\d.])-?\d+(?:\.\d+)?/', $s, $m)) return null;
    $n = array_map('floatval', $m[0]);
    return [round(array_sum($n) / count($n), 2), $n];
}

/** Day numbers (after planting) that the targets hang on, or null without a planting date. */
function growth_days(array $c): ?array {
    $a = crop_anchors($c);
    if (!$a) return null;
    $d = fn(string $x) => days_between($a['plant'], $x);
    if (is_corn($c)) return ['tp' => false, 'unit' => 'DAP', 'fl' => $d($a['silk']), 'hv' => $d($a['harvest'])];
    return ['tp' => $a['tp'], 'unit' => $a['tp'] ? 'DAT' : 'DAS', 'pi' => $d($a['pi']), 'fl' => $d($a['flower']), 'hv' => $d($a['harvest']),
        'drain' => $d($a['harvest']) - (($c['season'] ?? '') === 'Wet' ? 14 : 7)];
}

/** Target pieces for a chart: [from day, to day, min or null, max or null, label, estimate?]. */
function growth_targets(array $c, string $key, ?float $height = null): array {
    if (is_corn($c)) return corn_growth_targets($c, $key, $height);
    $g = growth_days($c);
    if (!$g) return [];
    return match ($key) {
        'tillers' => $g['tp'] ? [[$g['pi'] - 14, $g['fl'], 15, 25, 'usual 15 to 25', true], [$g['pi'] - 14, $g['fl'], 10, null, 'at least 10', false]] : [],
        'height_cm' => $height ? [[$g['fl'], $g['hv'], $height * .9, $height * 1.1, 'within 10% of ' . short_num($height) . ' cm', true]] : [[$g['fl'], $g['hv'], 95, 110, 'usual 95 to 110', true]],
        'water_cm' => array_values(array_filter([[14, $g['fl'] - 4, 3, 5, '3 to 5', false], [$g['fl'] - 3, $g['fl'] + 7, 5, 7, '5 to 7', false], $g['drain'] > $g['fl'] + 8 ? [$g['fl'] + 8, $g['drain'], 3, 5, '3 to 5', false] : null])),
        'lcc_low' => [[$g['tp'] ? 14 : 21, $g['fl'], null, 6, 'feed at 6', false]],
        default => [],
    };
}

/** Is one reading on track? Returns [ok | low | high | info, sentence]. */
function growth_judge(array $c, string $key, float $v, string $date, ?float $height = null): array {
    if (is_corn($c)) return corn_growth_judge($c, $key, $v, $date, $height);
    $g = growth_days($c);
    if (!$g) return ['info', 'Add the planting date to compare with the target.'];
    $d = days_between($c['planting_date'], $date); $tp = $g['tp'];
    switch ($key) {
        case 'tillers':
            if (!$tp) return ['info', 'No per-hill target for direct-seeded rice. Use plants and panicles per m².'];
            if ($d < $g['pi'] - 14) return ['info', 'Still tillering. Compared with the target from ' . ($g['pi'] - 14) . ' DAT.'];
            if ($v < 10) return ['low', 'Under 10 tillers per hill is a sign of drought stress (Key Check 6). Check water and leaf color.'];
            return $v < 15 ? ['ok', 'Above the minimum of 10. Usual is 15 to 25 (est.).'] : ['ok', 'Good. Usual is 15 to 25 (est.).'];
        case 'height_cm':
            if ($d < $g['fl']) return ['info', 'Still growing. Compared at flowering, around ' . $g['fl'] . ' ' . $g['unit'] . '.'];
            [$lo, $hi] = $height ? [$height * .9, $height * 1.1] : [95, 110];
            $t = short_num(round($lo)) . ' to ' . short_num(round($hi)) . ' cm (est.)';
            return $v < $lo ? ['low', "Shorter than $t."] : ($v > $hi ? ['high', "Taller than $t. Watch for lodging."] : ['ok', "Within $t."]);
        case 'water_cm':
            if ($v < -15) return ['low', 'More than 15 cm below the soil. Irrigate back to 5 cm now.'];
            if ($d >= $g['fl'] - 3 && $d <= $g['fl'] + 7) return $v < 5 ? ['low', 'Flowering needs 5 to 7 cm. Add water: no drought now.'] : ($v > 7 ? ['high', 'More than 7 cm. Flowering needs 5 to 7 cm.'] : ['ok', 'Right for flowering (5 to 7 cm).']);
            if ($d > $g['drain']) return $v > 0 ? ['high', 'Time to drain the field before harvest.'] : ['ok', 'Drained for harvest.'];
            if ($d < 14) return $v > 3 ? ['high', 'Keep the soil saturated, not flooded, until about ' . ($tp ? '15 DAT' : '14 DAS') . '. It also slows golden kuhol.'] : ['ok', 'Fine for a young crop: saturated, not flooded.'];
            if ($v > 5) return ['high', 'Over 5 cm. Don\'t keep it this deep for 7 days or more.'];
            if ($v >= 3) return ['ok', 'Right: 3 to 5 cm.'];
            if ($tp && $d >= 28 && $d <= 32 && $v >= 1) return ['ok', 'Right for your urea application (1 to 2 cm).'];
            return ['info', 'Under 3 cm. Fine if you practice AWD: irrigate to 5 cm once it is 15 cm below the soil.'];
        case 'lcc_low':
            $crit = $tp ? 4 : 3;
            if ($d > $g['pi'] + 7) return ['info', 'Past the last nitrogen application. No more urea.'];
            if ($d < ($tp ? 14 : 21)) return ['info', 'LCC readings count from ' . ($tp ? '14 DAT' : '21 DAS') . '.'];
            return $v >= 6 ? ['low', "6 or more of 10 leaves read below $crit. Time for nitrogen: see your abono schedule."] : ['ok', "Leaves are green enough. Skip or wait with nitrogen."];
        case 'density':
            if ($tp) return $v >= 25 ? ['ok', '25 hills per m² or more (Key Check 4).'] : ($v >= 21 ? ['info', 'Enough if machine transplanted (21). Manual needs 25 hills per m².'] : ['low', 'Under 21 hills per m². Replant missing hills up to 7 DAT.']);
            if ($v < 150) return ['low', 'Under 150 plants per m² (Key Check 4). Fill in bald patches up to 10 DAS.'];
            return $v >= 300 ? ['ok', 'Enough for any seeding rate.'] : ['info', 'Enough for row seeding (150). Broadcast needs 225 at 60 kg or 300 at 80 kg of seed per ha.'];
        case 'panicles':
            $min = $tp ? 300 : 350;
            return $v >= $min ? ['ok', "$min panicles per m² or more (Key Check 5)."] : ['low', "Under $min panicles per m² (Key Check 5)."];
        case 'golden_pct':
            if ($v < 85) return ['info', 'Not ready yet. Cut at 85 to 90% (manual) or 90 to 95% (combine).'];
            return $v <= 95 ? ['ok', $v < 90 ? 'Ready for manual harvest. Combine: wait for 90%.' : 'Ready to harvest.'] : ['high', 'Over 95%. Harvest now: grains start to shatter.'];
    }
    return ['info', ''];
}

/** Key Check that a measurement answers, and its result (null when JM must decide). */
function growth_key_check(array $c, string $key, float $v, string $date): ?array {
    if (is_corn($c)) return corn_growth_key_check($c, $key, $v, $date);
    $j = growth_judge($c, $key, $v, $date)[0];
    if ($key === 'density') return [4, $j === 'ok' ? 'met' : ($j === 'low' ? 'not_met' : null), short_num($v) . (is_transplanted($c) ? ' hills per m²' : ' plants per m²')];
    if ($key === 'panicles') return [5, $j === 'low' ? 'not_met' : null, short_num($v) . ' panicles per m²']; // also needs no deficiency signs
    return null;
}

/** Line chart of one measure over crop age with its target, as inline SVG. */
function growth_chart(array $c, string $key, array $logs, ?float $height): string {
    $g = growth_days($c);
    if (!$g) return '';
    [$label, $unit] = growth_items($c)[$key];
    $pts = [];
    foreach ($logs as $l) if ($l[$key] !== null) $pts[] = [days_between($c['planting_date'], $l['obs_date']), (float)$l[$key], $l['obs_date']];
    $tg = growth_targets($c, $key, $height);
    $W = 360; $H = 190; $L = 34; $R = 10; $T = 12; $B = 26;
    $xmin = min([0, ...array_column($pts, 0)]); $xmax = max([1, $g['hv'], ...array_column($pts, 0)]);
    $vals = [0.0, ...array_column($pts, 1)];
    foreach ($tg as $t) foreach ([$t[2], $t[3]] as $x) if ($x !== null) $vals[] = (float)$x;
    if ($key === 'lcc_low') $vals[] = 10;
    if ($key === 'tillers') $vals[] = 25;
    $lo = min($vals); $hi = max($vals);
    $step = 1; foreach ([1, 2, 5, 10, 20, 25, 50, 100] as $s) { $step = $s; if (($hi - $lo) / $s <= 5) break; }
    $lo = floor($lo / $step) * $step; $hi = ceil($hi / $step) * $step; if ($hi <= $lo) $hi = $lo + $step;
    $x = fn($d) => round($L + ($d - $xmin) / ($xmax - $xmin) * ($W - $L - $R), 1);
    $y = fn($v) => round($T + ($hi - $v) / ($hi - $lo) * ($H - $T - $B), 1);
    $o = '<svg class="gchart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . h("$label by crop age, against the target. " . (count($pts) ? count($pts) . ' readings, listed in the table below.' : 'No readings yet.')) . '">';
    for ($v = $lo; $v <= $hi + 1e-6; $v += $step) $o .= '<line class="gl' . (abs($v) < 1e-6 ? ' g0' : '') . '" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y($v) . '" y2="' . $y($v) . '"/><text class="gt" x="' . ($L - 6) . '" y="' . ($y($v) + 3.5) . '" text-anchor="end">' . short_num($v) . '</text>';
    $xs = $xmax > 90 ? 30 : 20;
    for ($d = 0; $d <= $xmax; $d += $xs) $o .= '<text class="gt" x="' . $x($d) . '" y="' . ($H - 9) . '" text-anchor="middle">' . $d . ($d === 0 ? ' ' . $g['unit'] : '') . '</text>';
    foreach ($tg as [$a, $b, $mn, $mx, , $est]) {
        if ($mn !== null && $mx !== null) $o .= '<rect class="gband' . ($est ? ' est' : '') . '" x="' . $x($a) . '" y="' . $y($mx) . '" width="' . max(1, $x($b) - $x($a)) . '" height="' . max(1, $y($mn) - $y($mx)) . '"/>';
        else $o .= '<line class="gtarget" x1="' . $x($a) . '" x2="' . $x($b) . '" y1="' . $y($mn ?? $mx) . '" y2="' . $y($mn ?? $mx) . '"/>';
    }
    $today = days_between($c['planting_date'], date('Y-m-d'));
    if ($today >= $xmin && $today <= $xmax && ($c['status'] ?? '') === 'Active') $o .= '<line class="gnow" x1="' . $x($today) . '" x2="' . $x($today) . '" y1="' . $T . '" y2="' . ($H - $B) . '"/>';
    if (count($pts) > 1) $o .= '<polyline class="gline" points="' . implode(' ', array_map(fn($p) => $x($p[0]) . ',' . $y($p[1]), $pts)) . '"/>';
    foreach ($pts as $p) {
        $tip = short_num($p[1]) . ' ' . $unit . ' · ' . $p[0] . ' ' . $g['unit'] . ' · ' . date('M j', strtotime($p[2]));
        $o .= '<g class="gpt" tabindex="0" data-tip="' . h($tip) . '"><circle class="hit" cx="' . $x($p[0]) . '" cy="' . $y($p[1]) . '" r="13"/><circle class="dot" cx="' . $x($p[0]) . '" cy="' . $y($p[1]) . '" r="4.5"/><title>' . h($tip) . '</title></g>';
    }
    return $o . '</svg>';
}
