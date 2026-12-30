<?php
declare(strict_types=1);

/* Reports (Phase 4): crops compared by season, variety or parcel. Palay and corn are never added together. */

function season_order(string $season, int $year): string { return $year . ($season === 'Dry' ? '-1' : '-2'); }

/** Group key and label of a crop. Varieties that differ only in capitals or spaces count as one. */
function group_of(array $c, string $by): array {
    if ($by === 'seasons') return [season_order($c['season'], (int)$c['year']), $c['season'] . ' ' . $c['year']];
    if ($by === 'parcels') return ['p' . $c['parcel_id'], $c['parcel_name'] . ' · ' . $c['farm_name']];
    $v = trim((string)preg_replace('/\s+/u', ' ', (string)$c['variety']));
    return [$v === '' ? '~' : mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $v) ?: $v), $v === '' ? 'Variety not set' : $v];
}

/**
 * Averages per group for crops of one kind. Bigger fields count more: total harvest over total hectares.
 * Yield uses every harvested crop. Income and cost use only those with a price, because without one the harvest has no peso value.
 */
function compare_crops(array $rows, string $by): array {
    $g = [];
    foreach ($rows as $r) {
        $c = $r['cycle']; [$k, $label] = group_of($c, $by);
        $g[$k] ??= ['key' => (string)$k, 'label' => $label, 'season' => $c['season'], 'year' => (int)$c['year'], 'crops' => 0, 'growing' => 0, 'no_price' => 0, 'area' => 0.0, 'kg' => 0.0, 'cavans' => 0.0,
            'money_area' => 0.0, 'money_kg' => 0.0, 'net' => 0.0, 'cost' => 0.0, 'sold_kg' => 0.0, 'sales' => 0.0, 'yields' => [], 'in' => []];
        $x = &$g[$k];
        if ($r['gross_kg'] > 0) {
            $x['crops']++; $x['area'] += $r['area']; $x['kg'] += $r['gross_kg']; $x['cavans'] += $r['cavans']; $x['yields'][] = $r['yield_t_ha'];
            $x['sold_kg'] += $r['sold_kg']; $x['sales'] += $r['sales_total'];
            $x['in'][] = $by === 'seasons' ? $c['parcel_name'] : $c['season'] . ' ' . $c['year'];
            if ($r['price'] > 0) { $x['money_area'] += $r['area']; $x['money_kg'] += $r['gross_kg']; $x['net'] += $r['true_profit']; $x['cost'] += $r['total_cost']; }
            else $x['no_price']++;
        } else $x['growing']++;
        unset($x);
    }
    foreach ($g as &$x) {
        $x['yield'] = $x['area'] > 0 ? $x['kg'] / 1000 / $x['area'] : null;
        $x['cav_ha'] = $x['area'] > 0 ? $x['cavans'] / $x['area'] : null;
        $x['net_ha'] = $x['money_area'] > 0 ? $x['net'] / $x['money_area'] : null;
        $x['cost_ha'] = $x['money_area'] > 0 ? $x['cost'] / $x['money_area'] : null;
        $x['cost_kg'] = $x['money_kg'] > 0 ? $x['cost'] / $x['money_kg'] : null;
        $x['price'] = $x['sold_kg'] > 0 ? $x['sales'] / $x['sold_kg'] : null;
        $x['in'] = array_values(array_unique($x['in']));
    }
    unset($x);
    if ($by === 'seasons') ksort($g, SORT_STRING);
    else uasort($g, fn($a, $b) => ($b['yield'] ?? -1) <=> ($a['yield'] ?? -1));
    return array_values($g);
}

/** One sentence comparing the newest harvested season with the same season a year before. */
function season_sentence(array $groups): ?string {
    $done = array_values(array_filter($groups, fn($g) => $g['yield'] !== null));
    if (!$done) return null;
    $now = end($done); $old = null;
    foreach ($done as $g) if ($g['season'] === $now['season'] && $g['year'] === $now['year'] - 1) $old = $g;
    if (!$old) return count($done) > 1 ? 'Wet and dry seasons differ, so compare a season with the same season a year before. ' . $now['label'] . ' has no ' . $now['season'] . ' ' . ($now['year'] - 1) . ' harvest to compare with yet.' : null;
    $d = round($now['yield'], 2) - round($old['yield'], 2);
    $t = $now['label'] . ' gave ' . num($now['yield'], 2) . ' t/ha, ' . (abs($d) < .005 ? 'the same as ' : num(abs($d), 2) . ($d > 0 ? ' more than ' : ' less than ')) . $old['label'] . '.';
    if ($now['net_ha'] !== null && $old['net_ha'] !== null) { $d = $now['net_ha'] - $old['net_ha']; $t .= ' Net income per hectare was ' . peso(abs($d), 0) . ($d >= 0 ? ' higher.' : ' lower.'); }
    return $t;
}

/** Costs by category of the given crops, worker shares included: category => pesos, biggest first. */
function cost_categories(array $rows): array {
    if (!$rows) return [];
    $ids = array_map(fn($r) => (int)$r['cycle']['id'], $rows);
    $out = [];
    foreach (all('SELECT e.category, SUM(a.amount) AS total FROM expense_allocations a JOIN expenses e ON e.id = a.expense_id WHERE e.user_id = ? AND a.cycle_id IN (' . implode(',', $ids) . ') GROUP BY e.category', [uid()]) as $r) $out[$r['category']] = (float)$r['total'];
    $share = array_sum(array_column($rows, 'share_cost'));
    if ($share > 0) $out['Worker shares'] = $share;
    arsort($out);
    return $out;
}

/** A round step so that an axis from $lo to $hi has at most $max steps. */
function nice_step(float $lo, float $hi, int $max = 4): float {
    $span = max($hi - $lo, 1e-9); $p = 10 ** floor(log10($span / $max));
    foreach ([1, 2, 2.5, 5, 10, 20] as $m) if ($span / ($m * $p) <= $max) return $m * $p;
    return 20 * $p;
}
function axis_num(float $v, float $max): string {
    if ($max >= 10000) return ($v < 0 ? '−' : '') . short_num(abs($v) / 1000) . ($v == 0 ? '' : 'K');
    return ($v < 0 ? '−' : '') . (abs($v) >= 1000 ? number_format(abs($v)) : short_num(abs($v)));
}

/** Columns in time order. $items: [short label, value or null, full text for the tooltip]. */
function column_chart(array $items, string $title, string $cls, callable $fmt): string {
    $W = 360; $H = 200; $L = 38; $R = 6; $T = 20; $B = 26;
    $vals = array_filter(array_column($items, 1), fn($v) => $v !== null);
    if (!$vals) return '<p class="muted small">Nothing to show yet.</p>';
    $lo = min(0, ...$vals); $hi = max(0, ...$vals); $st = nice_step($lo, $hi);
    $lo = floor($lo / $st) * $st; $hi = ceil($hi / $st) * $st; if ($hi <= $lo) $hi = $lo + $st;
    $y = fn($v) => round($T + ($hi - $v) / ($hi - $lo) * ($H - $T - $B), 1);
    $o = '<svg class="gchart" viewBox="0 0 ' . $W . ' ' . $H . '" role="group" aria-label="' . h($title) . '">';
    for ($i = 0; $i <= round(($hi - $lo) / $st); $i++) { $v = $lo + $i * $st; $o .= '<line class="gl' . (abs($v) < $st / 1000 ? ' g0' : '') . '" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y($v) . '" y2="' . $y($v) . '"/><text class="gt" x="' . ($L - 5) . '" y="' . ($y($v) + 3.5) . '" text-anchor="end">' . axis_num($v, max(abs($hi), abs($lo))) . '</text>'; }
    $n = count($items); $band = ($W - $L - $R) / $n; $bw = min(24, $band * .6);
    foreach (array_values($items) as $i => [$short, $v, $tip]) {
        $cx = round($L + $band * ($i + .5), 1);
        if ($n <= 7 || $i % 2 === ($n - 1) % 2) $o .= '<text class="gt" x="' . $cx . '" y="' . ($H - 8) . '" text-anchor="middle">' . h($short) . '</text>';
        if ($v === null) continue;
        $h = max(1, abs($y($v) - $y(0))); $r = min(4, $h, $bw / 2); $x0 = round($cx - $bw / 2, 1); $x1 = round($cx + $bw / 2, 1); $base = $y(0); $end = $v >= 0 ? $base - $h : $base + $h; $e = $v >= 0 ? $r : -$r;
        $o .= '<g class="gpt" tabindex="0" role="img" aria-label="' . h($tip) . '" data-tip="' . h($tip) . '"><rect class="hit" x="' . round($L + $band * $i, 1) . '" y="' . $T . '" width="' . round($band, 1) . '" height="' . ($H - $T - $B) . '"/>'
            . '<path class="mark ' . $cls . '" d="M' . "$x0 $base V" . ($end + $e) . " Q$x0 $end " . ($x0 + $r) . " $end H" . ($x1 - $r) . " Q$x1 $end $x1 " . ($end + $e) . " V$base Z" . '"/>'
            . ($n <= 5 || $i === $n - 1 ? '<text class="gv" x="' . $cx . '" y="' . round($v >= 0 ? $end - 5 : $end + 13, 1) . '" text-anchor="middle">' . $fmt($v) . '</text>' : '') . '</g>';
    }
    return $o . '</svg>';
}

/** Side bars from a shared zero line. $items: [label, value or null, small note]. */
function side_bars(array $items, string $cls, callable $fmt): string {
    $vals = array_filter(array_column($items, 1), fn($v) => $v !== null);
    if (!$vals) return '<p class="muted small">Nothing to show yet.</p>';
    $lo = min(0, ...$vals); $hi = max(0, ...$vals); $span = ($hi - $lo) ?: 1; $zero = -$lo / $span * 100;
    $o = '<div class="hbars">';
    foreach ($items as [$label, $v, $note]) {
        $w = $v === null ? 0 : abs($v) / $span * 100;
        $o .= '<div class="hb"><div class="hb-l">' . h($label) . ($note ? ' <small class="muted">' . h($note) . '</small>' : '') . '</div><div class="hb-t">' . ($v === null ? '' : '<i class="' . $cls . ($v < 0 ? ' minus' : '') . '" style="left:' . round($v < 0 ? $zero - $w : $zero, 2) . '%;width:' . round($w, 2) . '%"></i>') . '</div><div class="hb-v">' . ($v === null ? '—' : $fmt($v)) . '</div></div>';
    }
    return $o . '</div>';
}

/** Sends a table as a file for Excel or Google Sheets. */
function send_csv(string $name, array $head, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '.csv"');
    header('Cache-Control: no-store');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    // Names that start like a formula must stay text.
    $safe = fn($v) => is_string($v) && !is_numeric($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    foreach ([$head, ...$rows] as $r) fputcsv($f, array_map($safe, $r), ',', '"', '');
    fclose($f);
    exit;
}
