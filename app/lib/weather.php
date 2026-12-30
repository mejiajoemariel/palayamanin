<?php
declare(strict_types=1);

/*
 * Weather and typhoons.
 * Forecast: Open-Meteo (CC BY 4.0, free for apps without ads or subscriptions, under 10,000 calls a day).
 * Typhoons: GDACS (UN and European Commission). It is automatic and not an official warning, so the app always points to PAGASA.
 * Only a place rounded to 0.1 degree (about 11 km) is sent. Results are stored and shared by everyone near that place.
 */
const WX_MINUTES = 60;      // how long a result is used before asking again
const WX_RETRY = 10;        // wait after a failed try
const WX_TOO_OLD = 1440;    // older than a day: don't show it
const PAGASA_TC = 'https://bagong.pagasa.dost.gov.ph/tropical-cyclone/severe-weather-bulletin';
// Winds of PAGASA Signal 1 to 5, km/h. Rain classes follow PAGASA's 24-hour rainfall outlook.
const SIGNALS = [5 => 185, 4 => 118, 3 => 89, 2 => 62, 1 => 39];
const RAIN_WATCH = 50; const RAIN_ACT = 100;
const TC_WATCH_KM = 1500; const TC_ACT_KM = 600; // app defaults: roughly 2 to 3 days, and 1 day away

/** One HTTPS GET that gives JSON, or null when it failed. HTTP 204 is a good answer with nothing in it, so it gives [].
 * Never holds a page for more than a few seconds. */
function get_json(string $url): ?array {
    $body = null;
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'farm-diary']);
        $r = curl_exec($c);
        $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        if ($r !== false && $code === 200) $body = $r;
        elseif ($r !== false && $code === 204) $body = '[]';
        else error_log('Weather: ' . parse_url($url, PHP_URL_HOST) . ' ' . (curl_error($c) ?: "HTTP $code"));
        curl_close($c);
    } else {
        $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'user_agent' => 'farm-diary']]));
        if ($r !== false) $body = $r === '' ? '[]' : $r;
    }
    $j = $body !== null && strlen($body) < 3000000 ? json_decode($body, true) : null;
    return is_array($j) ? $j : null;
}

/** Saved result for a place: ['data' => ?array, 'age' => minutes, 'stale' => should be asked again]. */
function wx_saved(string $place): array {
    $r = one('SELECT body, TIMESTAMPDIFF(MINUTE, fetched_at, NOW()) AS age, TIMESTAMPDIFF(MINUTE, tried_at, NOW()) AS tried FROM weather_cache WHERE place = ?', [$place]);
    $ok = $r && $r['body'] !== null && (int)$r['age'] < WX_TOO_OLD;
    $own = $_SESSION['wx'][$place] ?? null; // forecast this person's own phone fetched, see app/pages/weather.php
    if ($own && ($min = intdiv(time() - $own['at'], 60)) < ($ok ? (int)$r['age'] : WX_TOO_OLD)) return ['data' => $own['data'], 'age' => $min, 'stale' => $min >= WX_MINUTES];
    return ['data' => $ok ? json_decode($r['body'], true) : null, 'age' => $r ? (int)$r['age'] : null, 'stale' => !$r || ((int)$r['tried'] >= WX_RETRY && ($r['body'] === null || (int)$r['age'] >= WX_MINUTES))];
}
/** Asks again when the saved result is old. tried_at is set first, so many visitors at once cause one request. */
function wx_refresh(string $place, string $url, callable $shape): void {
    if (!wx_saved($place)['stale']) return;
    $n = q('INSERT INTO weather_cache (place, tried_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE tried_at = IF(tried_at > NOW() - INTERVAL 1 MINUTE, tried_at, NOW())', [$place])->rowCount();
    if (!$n) return;
    $raw = get_json($url); $data = $raw !== null ? $shape($raw) : null;
    if ($data !== null) q('UPDATE weather_cache SET body = ?, fetched_at = NOW() WHERE place = ?', [json_encode($data), $place]);
    q('DELETE FROM weather_cache WHERE tried_at < NOW() - INTERVAL 7 DAY');
}

function wx_place(float $lat, float $lng): string { return sprintf('wx:%.1f,%.1f', $lat, $lng); }
function wx_shape(array $j): ?array {
    $d = $j['daily'] ?? null;
    if (!isset($d['time'], $d['precipitation_sum'], $d['temperature_2m_max'], $d['wind_speed_10m_max'])) return null;
    $n = fn($v) => is_numeric($v) ? (float)$v : null;
    $days = [];
    foreach (array_slice((array)$d['time'], 0, 20) as $i => $t) {
        if (!is_string($t) || !preg_match('/^\d{4}-\d\d-\d\d$/', $t)) return null;
        $days[] = ['date' => $t, 'code' => $n($d['weather_code'][$i] ?? null), 'max' => $n($d['temperature_2m_max'][$i] ?? null), 'min' => $n($d['temperature_2m_min'][$i] ?? null),
            'rain' => $n($d['precipitation_sum'][$i] ?? null), 'wind' => $n($d['wind_speed_10m_max'][$i] ?? null)];
    }
    return ['now' => ['temp' => $n($j['current']['temperature_2m'] ?? null), 'code' => $n($j['current']['weather_code'] ?? null)], 'days' => $days];
}
function tc_shape(array $j): ?array {
    if ($j === []) return []; // GDACS answers "no content" when there are no cyclones
    if (!isset($j['features']) || !is_array($j['features'])) return null;
    $out = [];
    foreach ($j['features'] as $f) {
        $p = $f['properties'] ?? []; $xy = $f['geometry']['coordinates'] ?? null;
        if (($p['eventtype'] ?? '') !== 'TC' || !filter_var($p['iscurrent'] ?? false, FILTER_VALIDATE_BOOLEAN) || !is_numeric($xy[0] ?? null) || !is_numeric($xy[1] ?? null)) continue;
        $out[] = ['name' => preg_replace('/-\d+$/', '', (string)($p['eventname'] ?? '')) ?: 'Unnamed storm', 'lat' => (float)$xy[1], 'lng' => (float)$xy[0], 'at' => (string)($p['todate'] ?? ''), 'top' => $p['severitydata']['severity'] ?? null];
    }
    return $out;
}

/** Places to show for the chosen farms: farm location, or the middle of an outlined parcel. At most 3 different ones. */
function wx_places(array $parcels): array {
    if (!has_map() || !$parcels) return [];
    $farms = []; foreach (all('SELECT id, name, lat, lng FROM farms WHERE user_id = ?', [uid()]) as $f) $farms[$f['id']] = $f;
    $out = [];
    foreach ($parcels as $p) {
        $f = $farms[$p['farm_id']];
        if ($f['lat'] !== null && $f['lng'] !== null) $at = [(float)$f['lat'], (float)$f['lng']];
        elseif ($o = outline_of($p)) $at = [array_sum(array_column($o, 0)) / count($o), array_sum(array_column($o, 1)) / count($o)];
        else continue;
        $k = wx_place(...$at);
        $out[$k] ??= ['farm' => $f['name'], 'lat' => round($at[0], 1), 'lng' => round($at[1], 1)];
        if (!in_array($f['name'], explode(', ', $out[$k]['farm']), true)) $out[$k]['farm'] .= ', ' . $f['name'];
    }
    return array_slice($out, 0, 3, true);
}
function wx_url(array $p): string {
    return 'https://api.open-meteo.com/v1/forecast?' . http_build_query([
        'latitude' => $p['lat'], 'longitude' => $p['lng'], 'timezone' => 'Asia/Manila', 'past_days' => 7, 'forecast_days' => 7,
        'current' => 'temperature_2m,weather_code',
        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,wind_speed_10m_max']);
}
function wx_refresh_all(array $places): void {
    foreach ($places as $key => $p) wx_refresh($key, wx_url($p), 'wx_shape');
    if ($places) wx_refresh('tc', 'https://www.gdacs.org/gdacsapi/api/events/geteventlist/SEARCH?' . http_build_query(['eventlist' => 'TC', 'fromdate' => date('Y-m-d', strtotime('-20 days')), 'todate' => date('Y-m-d', strtotime('+1 day'))]), 'tc_shape');
}
function wx_stale(array $places): bool {
    foreach (array_keys($places) as $k) if (wx_saved($k)['stale']) return true;
    return $places && wx_saved('tc')['stale'];
}

function km_between(float $a, float $b, float $c, float $d): float {
    $x = sin(deg2rad($c - $a) / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin(deg2rad($d - $b) / 2) ** 2;
    return 12742 * asin(min(1, sqrt($x)));
}
function wx_text(mixed $code): string {
    return match (true) { $code === null => '', $code <= 1 => 'Sunny', $code == 2 => 'Partly cloudy', $code <= 3 => 'Cloudy', $code <= 48 => 'Fog', $code <= 57 => 'Drizzle', $code == 61, $code == 80 => 'Light rain', $code == 63, $code == 81 => 'Rain', $code <= 82 => 'Heavy rain', default => 'Thunderstorm' };
}
function wx_icon(mixed $code): string {
    $sun = '<circle class="i-sun" cx="12" cy="12" r="5"/><path class="i-ray" d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>';
    $cloud = '<path class="i-cloud" d="M7 18a4 4 0 010-8 5.5 5.5 0 0110.5 1A3.5 3.5 0 0117 18z"/>';
    $up = '<path class="i-cloud" d="M7 15a4 4 0 010-8 5.5 5.5 0 0110.5 1A3.5 3.5 0 0117 15z"/>';
    $g = match (true) { $code === null => '', $code <= 1 => $sun, $code == 2 => '<circle class="i-sun" cx="16" cy="8" r="4.5"/>' . $cloud, $code <= 48 => $cloud, $code <= 82 => $up . '<path class="i-rain" d="M8 18l-1 3M12 18l-1 3M16 18l-1 3"/>', default => $up . '<path class="i-bolt" d="M13 15l-3 4h3l-2 4"/>' };
    return '<svg class="wxi" viewBox="0 0 24 24" aria-hidden="true">' . $g . '</svg>';
}
function wx_day(string $d): string { return $d === date('Y-m-d') ? 'today' : ($d === plus_days(date('Y-m-d'), 1) ? 'tomorrow' : 'on ' . date('D, M j', strtotime($d))); }

/** Typhoon, wind and rain alerts for every place: [sev, where, title, text, url]. */
function wx_alerts(array $places): array {
    $out = []; $today = date('Y-m-d');
    $tc = $places ? wx_saved('tc')['data'] : null;
    foreach ($tc ?? [] as $s) {
        $near = null;
        foreach ($places as $p) { $km = km_between($p['lat'], $p['lng'], $s['lat'], $s['lng']); if (!$near || $km < $near[0]) $near = [$km, $p['farm']]; }
        if ($near[0] > TC_WATCH_KM) continue;
        // GDACS times are UTC.
        $at = $s['at'] !== '' ? date('M j, g A', (int)strtotime($s['at'] . ' UTC')) : '';
        $out[] = [$near[0] <= TC_ACT_KM ? 'bad' : 'warn', $near[1], 'Tropical cyclone ' . mb_convert_case(mb_strtolower($s['name']), MB_CASE_TITLE), 'About ' . number_format(round($near[0], -1)) . ' km from your farm' . ($at ? " as of $at" : '') . '. PAGASA uses its own local name. Check its bulletin for the wind signal in your town.', PAGASA_TC];
    }
    foreach ($places as $key => $p) {
        $days = array_filter(wx_saved($key)['data']['days'] ?? [], fn($d) => $d['date'] >= $today);
        $wind = null; $rain = null;
        foreach ($days as $d) {
            if ($d['wind'] !== null && $d['wind'] >= SIGNALS[1] && (!$wind || $d['wind'] > $wind['wind'])) $wind = $d;
            if ($d['rain'] !== null && $d['rain'] >= RAIN_WATCH && (!$rain || $d['rain'] > $rain['rain'])) $rain = $d;
        }
        if ($wind) {
            foreach (SIGNALS as $n => $min) if ($wind['wind'] >= $min) break;
            $out[] = [$n >= 2 ? 'bad' : 'warn', $p['farm'], 'Strong wind ' . wx_day($wind['date']), 'Forecast up to ' . round($wind['wind']) . ' km/h, as strong as PAGASA Signal ' . $n . '. Rice is hurt most at flowering and ripening. Check PAGASA for the official signal.', PAGASA_TC];
        }
        if ($rain) $out[] = [$rain['rain'] >= RAIN_ACT ? 'bad' : 'warn', $p['farm'], 'Heavy rain ' . wx_day($rain['date']), 'Forecast about ' . round($rain['rain']) . ' mm in one day. Clear the drainage, and hold spraying and fertilizer.', null];
    }
    // The same warning for several farms is one line.
    $merged = [];
    foreach ($out as $a) {
        $k = $a[0] . $a[2] . $a[3];
        if (isset($merged[$k])) $merged[$k][1] .= ', ' . $a[1]; else $merged[$k] = $a;
    }
    usort($merged, fn($x, $y) => ($x[0] === 'bad' ? 0 : 1) <=> ($y[0] === 'bad' ? 0 : 1));
    return $merged;
}
function wx_alerts_html(array $places): string {
    return implode('', array_map(fn($a) => alert_item($a[0], $a[1], $a[2], $a[3], $a[4]), wx_alerts($places)));
}

/** Weather card content. */
function wx_card(array $places, bool $loading): string {
    if (!has_map()) return '<p class="muted small">Weather is not ready yet.</p>';
    if (!$places) return '<p class="muted small">Add where your farm is to see its forecast and typhoon warnings.</p><p><a class="btn small primary" href="' . url('farms') . '">Set farm location</a></p>';
    $o = ''; $today = date('Y-m-d'); $first = true;
    foreach ($places as $key => $p) {
        $r = wx_saved($key); $w = $r['data'];
        if (!$w) { $o .= '<p class="muted small">' . h($p['farm']) . ': ' . ($loading ? 'getting the forecast…' : 'the forecast could not be loaded. Try again in a few minutes.') . '</p>'; $first = false; continue; }
        $days = array_values(array_filter($w['days'], fn($d) => $d['date'] >= $today)); $t = $days[0] ?? null;
        if (!$first) { if ($t) $o .= '<p class="small wx-more">' . wx_icon($t['code']) . '<b>' . h($p['farm']) . '</b> ' . round((float)$t['max']) . '° / ' . round((float)$t['min']) . '° · ' . short_num(round((float)$t['rain'], 1)) . ' mm today</p>'; continue; }
        $first = false;
        $past = array_sum(array_map(fn($d) => $d['date'] < $today && $d['date'] >= date('Y-m-d', strtotime('-7 days')) ? (float)$d['rain'] : 0, $w['days']));
        $code = $w['now']['code'] ?? $t['code'] ?? null; $temp = $w['now']['temp'] ?? $t['max'] ?? null;
        $o .= '<div class="wx-now">' . wx_icon($code) . '<div><b>' . ($temp !== null ? round((float)$temp) . '°C' : '') . '</b><span>' . h(wx_text($code)) . '</span></div><span class="muted small">' . h($p['farm']) . '<br>' . ($r['age'] < 2 ? 'Updated just now' : ($r['age'] < 60 ? "Updated {$r['age']} min ago" : 'Updated ' . intdiv($r['age'], 60) . ' h ago')) . '</span></div>';
        $o .= '<table class="wx-days"><thead><tr><th>Day</th><th><span class="sr">Sky</span></th><th class="num">High / low</th><th class="num">Rain</th><th class="num">Wind</th></tr></thead><tbody>';
        foreach ($days as $d) $o .= '<tr><td>' . ($d['date'] === $today ? 'Today' : date('D j', strtotime($d['date']))) . '</td><td title="' . h(wx_text($d['code'])) . '">' . wx_icon($d['code']) . '<span class="sr">' . h(wx_text($d['code'])) . '</span></td><td class="num">' . ($d['max'] === null ? '' : round((float)$d['max']) . '° / ' . round((float)$d['min']) . '°') . '</td><td class="num">' . ($d['rain'] === null ? '' : ($d['rain'] < 0.5 ? '0' : round((float)$d['rain'])) . ' mm') . '</td><td class="num">' . ($d['wind'] === null ? '' : round((float)$d['wind']) . ' km/h') . '</td></tr>';
        $o .= '</tbody></table><p class="small">Rain in the last 7 days: <b>' . round($past) . ' mm</b> (estimate)</p>';
    }
    if (wx_saved('tc')['data'] === null && !$loading) $o .= '<p class="flash warn small">Typhoon information could not be loaded. Check PAGASA.</p>';
    return $o . '<p class="muted small">Forecast: <a href="https://open-meteo.com/" rel="noopener">Open-Meteo</a>. Typhoons: GDACS, not an official warning. Follow <a href="' . PAGASA_TC . '" rel="noopener">PAGASA</a>.</p>';
}
