<?php
declare(strict_types=1);

/* Dashboard (Phase 4): which farm and season is shown, alerts, and the parcel map. */

/**
 * The chosen farm or parcel, from ?at=f12 or ?at=p7. Empty means all farms.
 * An id of another account is ignored, so it falls back to the reader's own farms.
 */
function read_scope(): array {
    $parcels = all('SELECT p.*, f.name AS farm_name FROM parcels p JOIN farms f ON f.id = p.farm_id WHERE f.user_id = ? ORDER BY f.name, f.id, p.name', [uid()]);
    $s = ['at' => '', 'label' => 'All farms', 'farm_id' => null, 'all_parcels' => $parcels, 'parcels' => $parcels];
    if (preg_match('/^([fp])(\d{1,9})$/', is_string($_GET['at'] ?? null) ? $_GET['at'] : '', $m)) {
        $col = $m[1] === 'f' ? 'farm_id' : 'id';
        $in = array_values(array_filter($parcels, fn($p) => (int)$p[$col] === (int)$m[2]));
        if ($in) {
            $s['at'] = $m[0]; $s['parcels'] = $in; $s['farm_id'] = (int)$in[0]['farm_id'];
            $s['label'] = $m[1] === 'f' ? $in[0]['farm_name'] : $in[0]['farm_name'] . ' · ' . $in[0]['name'];
        }
    }
    return $s;
}
function scope_options(array $scope): string {
    $out = '<option value="">All farms</option>'; $farm = null;
    foreach ($scope['all_parcels'] as $p) {
        if ($p['farm_id'] !== $farm) {
            $out .= ($farm !== null ? '</optgroup>' : '') . '<optgroup label="' . h($p['farm_name']) . '"><option value="f' . $p['farm_id'] . '"' . ($scope['at'] === 'f' . $p['farm_id'] ? ' selected' : '') . '>' . h($p['farm_name']) . ' (whole farm)</option>';
            $farm = $p['farm_id'];
        }
        $out .= '<option value="p' . $p['id'] . '"' . ($scope['at'] === 'p' . $p['id'] ? ' selected' : '') . '>' . h($p['name']) . '</option>';
    }
    return $out . ($farm !== null ? '</optgroup>' : '');
}
/** Crops of the chosen farm or parcel. */
function scope_cycles(array $scope): array {
    $ids = array_flip(array_column($scope['parcels'], 'id'));
    return array_values(array_filter(cycles_list(false), fn($c) => isset($ids[$c['parcel_id']])));
}

/** Totals of several crops. Profit and cost per kg use only harvested crops with a price, so growing crops don't look like a loss. */
function sum_crops(array $sums): array {
    $t = ['planted' => 0.0, 'expenses' => 0.0, 'gross_kg' => 0.0, 'cavans' => 0.0, 'sales' => 0.0, 'paid' => 0.0, 'receivable' => 0.0, 'owed_workers' => 0.0,
        'growing' => 0, 'growing_spent' => 0.0, 'harvested' => 0, 'no_price' => 0, 'net' => 0.0, 'net_area' => 0.0, 'crop' => []];
    foreach ($sums as $s) {
        $k = crop_key($s['cycle']);
        $t['crop'][$k] ??= ['kg' => 0.0, 'cavans' => 0.0, 'sold' => 0.0, 'given' => 0.0, 'unsold' => 0.0, 'unsold_value' => 0.0, 'cost' => 0.0, 'cost_kg' => 0.0];
        $b = &$t['crop'][$k];
        if ($s['cycle']['status'] === 'Active') $t['planted'] += $s['area'];
        $t['expenses'] += $s['expenses']; $t['gross_kg'] += $s['gross_kg']; $t['cavans'] += $s['cavans'];
        $t['sales'] += $s['sales_total']; $t['paid'] += $s['paid']; $t['receivable'] += $s['receivable']; $t['owed_workers'] += max(0, $s['w']['balance']);
        $b['kg'] += $s['gross_kg']; $b['cavans'] += $s['cavans']; $b['sold'] += $s['sold_kg']; $b['given'] += $s['palay_given_kg'];
        $b['unsold'] += max(0, $s['unsold_kg']); $b['unsold_value'] += $s['unsold_value'];
        if (!($s['gross_kg'] > 0)) { $t['growing']++; $t['growing_spent'] += $s['expenses']; }
        else {
            $t['harvested']++;
            if ($s['price'] > 0) { $t['net'] += $s['true_profit']; $t['net_area'] += $s['area']; $b['cost'] += $s['total_cost']; $b['cost_kg'] += $s['gross_kg']; }
            else $t['no_price']++;
        }
        unset($b);
    }
    return $t;
}

/** Newest reading of each measure of a crop: key => log row. */
function latest_readings(array $c): array {
    if (!has_diary()) return [];
    $out = [];
    foreach (all('SELECT * FROM growth_logs WHERE cycle_id = ? ORDER BY obs_date DESC, id DESC', [$c['id']]) as $l) {
        foreach (growth_items($c) as $k => $_) if (!isset($out[$k]) && $l[$k] !== null) $out[$k] = $l;
    }
    return $out;
}
function height_target(array $c): ?float {
    $t = has_diary() ? val('SELECT height_cm FROM crop_targets WHERE cycle_id = ?', [$c['id']]) : null;
    return $t === null ? null : (float)$t;
}

/**
 * What needs attention in the current crops, worst first: [sev => bad|warn, parcel_id, where, title, text, url].
 * Field readings count for 14 days, water depth for 5, because they go out of date.
 */
function crop_alerts(array $crops, array $sums, array $due): array {
    $today = date('Y-m-d'); $out = []; $byId = [];
    foreach ($crops as $c) $byId[$c['id']] = $c;
    $add = function (array $c, string $sev, string $title, string $text, string $url) use (&$out) {
        $out[] = ['sev' => $sev, 'parcel_id' => (int)$c['parcel_id'], 'where' => $c['parcel_name'] . (is_corn($c) ? ' · Corn' : ''), 'title' => $title, 'text' => $text, 'url' => $url];
    };
    if (has_diary()) foreach (diary_list("d.status = 'open' AND c.status = 'Active'") as $d) {
        if (!isset($byId[$d['cycle_id']])) continue;
        $over = $d['judge']['state'] === 'over';
        $add($byId[$d['cycle_id']], $over ? 'bad' : 'warn', problem_name($d['problem']), $d['judge']['state'] === 'none' ? 'Open since ' . dmy($d['entry_date']) . '. Check it again.' : $d['judge']['text'], url('diary_entry', ['id' => $d['id']]));
    }
    foreach ($crops as $c) {
        if ($c['status'] === 'Active') {
            $h = height_target($c);
            foreach (latest_readings($c) as $k => $l) {
                $old = days_between($l['obs_date'], $today);
                if ($old > ($k === 'water_cm' ? 5 : 14)) continue;
                [$st, $why] = growth_judge($c, $k, (float)$l[$k], $l['obs_date'], $h);
                [$label, $unit] = growth_items($c)[$k];
                if ($st === 'low' || $st === 'high') $add($c, $st === 'low' ? 'bad' : 'warn', $label . ': ' . short_num($l[$k]) . (str_ends_with($label, $unit) ? '' : ($unit === '%' ? '%' : ' ' . $unit)), $why . ' Measured ' . dmy($l['obs_date']) . '.', url('cycle', ['id' => $c['id'], 'tab' => 'growth']));
            }
            foreach (phi_warnings_safe($c) as $n) $add($c, 'warn', 'Wait before harvest', $n, url('cycle', ['id' => $c['id'], 'tab' => 'diary']));
            $a = crop_age($c);
            if ($a && $a['harvest_date'] && $a['days_to_harvest'] < -7) $add($c, 'warn', 'Harvest not recorded', 'Expected about ' . dmy($a['harvest_date']) . '. Record it when it is done.', url('cycle', ['id' => $c['id'], 'tab' => 'harvest']));
        }
        $s = $sums[$c['id']] ?? null;
        if ($s && $s['gross_kg'] > 0 && $s['price'] <= 0) $add($c, 'warn', 'No price yet', 'Record a sale or set a price per kg, so this harvest counts in your income.', url('cycle_edit', ['id' => $c['id']]));
        $late = count(array_filter($due, fn($t) => (int)$t['cycle_id'] === (int)$c['id'] && task_state($t) === 'overdue'));
        if ($late) $add($c, 'warn', $late === 1 ? '1 task overdue' : "$late tasks overdue", 'Mark each one done or skipped.', url('cycle', ['id' => $c['id'], 'tab' => 'calendar']));
    }
    usort($out, fn($x, $y) => ($x['sev'] === 'bad' ? 0 : 1) <=> ($y['sev'] === 'bad' ? 0 : 1));
    return $out;
}
/** Only the pre-harvest notes that need action. "Safe to harvest from" is shown on the crop itself. */
function phi_warnings_safe(array $c): array { return has_diary() ? array_filter(phi_warnings($c), fn($n) => !str_starts_with($n, 'Safe to harvest')) : []; }

function alert_item(string $sev, string $where, string $title, string $text, ?string $url = null): string {
    return '<li class="al al-' . $sev . '"><span class="chip ' . $sev . '">' . ($sev === 'bad' ? 'Act' : 'Watch') . '</span><div><b>' . ($url ? '<a href="' . h($url) . '">' . h($title) . '</a>' : h($title)) . '</b> <span class="muted small">' . h($where) . '</span><br><span class="small">' . h($text) . '</span></div></li>';
}

/* ---------- Parcel map ---------- */

/** Reads "17.0123, 121.7456" pairs. Returns [[lat, lng], ...], or a sentence that says what is wrong. */
function parse_outline(?string $text): array|string {
    if ($text === null || trim($text) === '') return [];
    $out = [];
    foreach (preg_split('/[\r\n;]+/', trim($text)) as $line) {
        if (trim($line) === '') continue;
        if (!preg_match('/^\s*(-?\d{1,3}(?:\.\d+)?)[\s,]+(-?\d{1,3}(?:\.\d+)?)\s*$/', $line, $m)) return 'Corners: "' . mb_strimwidth(trim($line), 0, 40, '…') . '" is not a latitude and longitude.';
        if (!in_ph((float)$m[1], (float)$m[2])) return 'Corners: ' . trim($line) . ' is outside the Philippines. Write the latitude first, like 17.0123, 121.7456.';
        $out[] = [round((float)$m[1], 6), round((float)$m[2], 6)];
    }
    if (count($out) < 3) return 'Corners: add at least 3.';
    return count($out) > 100 ? 'Corners: use 100 or fewer.' : $out;
}
function in_ph(float $lat, float $lng): bool { return $lat >= 4 && $lat <= 22 && $lng >= 114 && $lng <= 128; }
function outline_of(array $parcel): array { $o = parse_outline($parcel['outline'] ?? null); return is_array($o) ? $o : []; }
/** Hectares inside an outline. */
function outline_ha(array $o): float {
    $k = cos(deg2rad($o[0][0])); $s = 0.0; $n = count($o);
    for ($i = 0; $i < $n; $i++) {
        [$a, $b] = $o[$i]; [$c, $d] = $o[($i + 1) % $n];
        $s += ($b - $o[0][1]) * ($c - $o[0][0]) - ($d - $o[0][1]) * ($a - $o[0][0]);
    }
    return abs($s) / 2 * $k * 111320 * 110574 / 10000;
}

/** What each parcel shows on the map: [class, main line, second line, link]. */
function parcel_state(array $p, array $crops, array $sums, bool $past): array {
    $mine = array_values(array_filter($crops, fn($c) => (int)$c['parcel_id'] === (int)$p['id']));
    if (!$mine) return ['idle', $past ? 'No crop that season' : 'No crop now', '', $past ? url('farms') : url('cycle_edit', ['parcel_id' => $p['id']])];
    usort($mine, fn($a, $b) => ($a['status'] === 'Active' ? 0 : 1) <=> ($b['status'] === 'Active' ? 0 : 1));
    $c = $mine[0]; $s = $sums[$c['id']];
    $more = count($mine) > 1 ? ' · ' . (count($mine) - 1) . ' more' : '';
    $link = count($mine) > 1 ? url('cycles') : url('cycle', ['id' => $c['id']]);
    $what = trim((is_corn($c) ? 'Corn ' : '') . ($c['variety'] ?? '')) ?: 'Palay';
    if ($past || $c['status'] !== 'Active') return ['cut', $s['gross_kg'] > 0 ? num($s['yield_t_ha'], 2) . ' t/ha' : ($past ? 'No harvest recorded' : 'Harvested'), $what . $more, $link];
    $st = current_stage($c); $a = crop_age($c);
    if (!$a) return ['idle', 'No planting date', $what . $more, $link];
    $cls = $st ? ['Vegetative' => 'veg', 'Reproductive' => 'rep', 'Ripening' => 'rip'][$st['phase']] : ($a['days'] < 0 ? 'idle' : 'rip');
    return [$cls, $st['name'] ?? ($a['days'] < 0 ? 'Not planted yet' : 'Past expected harvest'), $what . ($a['days'] >= 0 ? ' · ' . $a['days'] . ' ' . $a['unit'] : '') . $more, $link];
}

/** One farm's outlined parcels drawn to scale, north up. */
function outline_svg(array $parcels, array $states, array $sev): string {
    $W = 360; $pad = 8; $pts = [];
    foreach ($parcels as $p) foreach (outline_of($p) as $x) $pts[] = $x;
    $lat0 = min(array_column($pts, 0)); $lat1 = max(array_column($pts, 0)); $lng0 = min(array_column($pts, 1)); $lng1 = max(array_column($pts, 1));
    $k = cos(deg2rad(($lat0 + $lat1) / 2));
    $w = max(1e-5, ($lng1 - $lng0) * $k); $ht = max(1e-5, $lat1 - $lat0);
    $f = min(($W - 2 * $pad) / $w, 240 / $ht);
    $H = round($ht * $f + 2 * $pad, 1); $off = ($W - $w * $f) / 2;
    $xy = fn($a) => [round($off + ($a[1] - $lng0) * $k * $f, 1), round($pad + ($lat1 - $a[0]) * $f, 1)];
    $o = '<svg class="pmap" viewBox="0 0 ' . $W . ' ' . $H . '" role="group" aria-label="Map of your parcels, drawn to scale">';
    foreach ($parcels as $p) {
        $q = array_map($xy, outline_of($p)); [$cls, $main, $sub, $link] = $states[$p['id']]; $bad = $sev[$p['id']] ?? null;
        $xs = array_column($q, 0); $ys = array_column($q, 1);
        $cx = array_sum($xs) / count($xs); $cy = array_sum($ys) / count($ys);
        $name = mb_strimwidth($p['name'], 0, 18, '…');
        $tip = $p['name'] . ': ' . $main . ($sub ? ', ' . $sub : '') . ($bad ? ($bad === 'bad' ? '. Needs action' : '. Watch') : '');
        $o .= '<a href="' . h($link) . '" aria-label="' . h($tip) . '"><title>' . h($tip) . '</title><polygon class="ph-' . $cls . ($bad ? ' al-' . $bad : '') . '" points="' . implode(' ', array_map(fn($a) => "$a[0],$a[1]", $q)) . '"/>';
        if (max($xs) - min($xs) > mb_strlen($name) * 6.4 + 8 && max($ys) - min($ys) > 20) $o .= '<text x="' . round($cx, 1) . '" y="' . round($cy + 4, 1) . '" text-anchor="middle">' . h($name) . '</text>';
        $o .= '</a>';
    }
    return $o . '</svg>';
}

function parcel_map(array $parcels, array $crops, array $sums, array $alerts, bool $past): string {
    $sev = []; $n = [];
    foreach ($alerts as $a) { $n[$a['parcel_id']] = ($n[$a['parcel_id']] ?? 0) + 1; if (($sev[$a['parcel_id']] ?? '') !== 'bad') $sev[$a['parcel_id']] = $a['sev']; }
    $states = []; $farms = [];
    foreach ($parcels as $p) { $states[$p['id']] = parcel_state($p, $crops, $sums, $past); $farms[$p['farm_id']][] = $p; }
    $o = '';
    foreach ($farms as $ps) {
        if (count($farms) > 1) $o .= '<h3>' . h($ps[0]['farm_name']) . '</h3>';
        $drawn = array_values(array_filter($ps, 'outline_of'));
        if ($drawn) $o .= outline_svg($drawn, $states, $sev);
        $o .= '<div class="plots">';
        foreach ($ps as $p) {
            [$cls, $main, $sub, $link] = $states[$p['id']]; $bad = $sev[$p['id']] ?? null;
            $o .= '<a class="plot ph-' . $cls . ($bad ? ' al-' . $bad : '') . '" style="flex-grow:' . max(1, round((float)$p['area_ha'] * 10)) . '" href="' . h($link) . '"><b>' . h($p['name']) . '</b><span>' . short_num($p['area_ha']) . ' ha</span><span>' . h($main) . '</span>'
                . ($sub ? '<small>' . h($sub) . '</small>' : '') . ($bad ? '<span class="chip ' . $bad . '">' . $n[$p['id']] . ($n[$p['id']] === 1 ? ' alert' : ' alerts') . '</span>' : '') . '</a>';
        }
        $o .= '</div>';
    }
    $legend = $past ? ['cut' => 'Had a crop', 'idle' => 'No crop'] : ['veg' => 'Vegetative', 'rep' => 'Reproductive', 'rip' => 'Ripening', 'cut' => 'Harvested', 'idle' => 'No crop growing'];
    $o .= '<p class="legend small">';
    foreach ($legend as $k => $t) $o .= '<span><i class="ph-' . $k . '"></i>' . $t . '</span>';
    return $o . '</p>';
}

/** Water depth against the target of the day (palay), as a small upright gauge. */
function water_gauge(array $c, array $log): string {
    $v = (float)$log['water_cm']; $d = days_between($c['planting_date'], date('Y-m-d')); $band = null;
    foreach (growth_targets($c, 'water_cm') as $t) if ($d >= $t[0] && $d <= $t[1]) $band = $t;
    $lo = min(-20, floor($v / 5) * 5); $hi = max(10, ceil($v / 5) * 5);
    $y = fn($x) => round(10 + ($hi - $x) / ($hi - $lo) * 150, 1);
    $o = '<svg class="wgauge" viewBox="0 0 130 172" role="img" aria-label="Water depth ' . short_num($v) . ' cm' . ($band ? ', target ' . h($band[4]) . ' cm' : '') . '">';
    $o .= '<rect class="wg-air" x="40" y="10" width="44" height="' . ($y(0) - 10) . '"/>';
    $o .= '<rect class="wg-soil" x="40" y="' . $y(0) . '" width="44" height="' . ($y($lo) - $y(0)) . '"/>';
    $o .= '<rect class="wg-water" x="40" y="' . $y($v) . '" width="44" height="' . max(0, $y($lo) - $y($v)) . '"/>';
    if ($band) $o .= '<rect class="wg-band" x="84" y="' . $y($band[3]) . '" width="7" height="' . ($y($band[2]) - $y($band[3])) . '"/>';
    foreach (array_unique([$hi, 5, 0, -15, $lo]) as $t) if ($t === 0 || $t === $hi || $t === $lo || abs($t - $lo) > 4 && abs($t - $hi) > 4) $o .= '<text class="gt" x="34" y="' . ($y($t) + 4) . '" text-anchor="end">' . short_num($t) . '</text>';
    return $o . '<line class="g0 gl" x1="38" x2="92" y1="' . $y(0) . '" y2="' . $y(0) . '"/></svg>';
}
