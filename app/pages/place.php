<?php
// Finds a Philippine town for the farm form. Only the typed name is sent out.
$_SESSION['places'] = array_filter($_SESSION['places'] ?? [], fn($t) => $t > time() - 3600);
$tooMany = count($_SESSION['places']) >= 40;
if (!$tooMany) $_SESSION['places'][] = time();
session_write_close();
if ($tooMany) http_response_code(429);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$name = trim((string)(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''));
if ($tooMany || mb_strlen($name) < 3 || mb_strlen($name) > 80) { echo '[]'; exit; }
// The service knows only the first part of "Quezon, Isabela". The rest picks among the towns with that name.
[$town, $rest] = array_map('trim', explode(',', $name, 2)) + [1 => ''];
$j = get_json('https://geocoding-api.open-meteo.com/v1/search?' . http_build_query(['name' => $town, 'count' => 50, 'language' => 'en', 'format' => 'json', 'countryCode' => 'PH']));
if ($j === null) { http_response_code(502); echo '[]'; exit; }
$out = [];
foreach ($j['results'] ?? [] as $r) {
    if (!isset($r['latitude'], $r['longitude'], $r['name']) || !in_ph((float)$r['latitude'], (float)$r['longitude'])) continue;
    $out[] = ['label' => implode(', ', array_unique(array_filter([$r['name'], $r['admin3'] ?? null, $r['admin2'] ?? null, $r['admin1'] ?? null]))), 'lat' => round((float)$r['latitude'], 4), 'lng' => round((float)$r['longitude'], 4)];
}
$match = $rest === '' ? [] : array_values(array_filter($out, fn($x) => mb_stripos($x['label'], $rest) !== false));
echo json_encode($match ?: $out);
