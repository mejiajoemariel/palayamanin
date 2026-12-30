<?php
// Called by the dashboard after it is shown, so a slow weather service never holds up the page.
$scope = read_scope();
$places = wx_places($scope['parcels']);
if (is_post()) {
    // The free forecast is limited per internet address, and a shared server can run out because of other websites.
    // Then the phone asks Open-Meteo itself and sends the answer here. It is kept for this login only, never in the shared store.
    $place = is_string($_POST['place'] ?? null) ? $_POST['place'] : '';
    $body = is_string($_POST['body'] ?? null) && strlen($_POST['body']) < 50000 ? json_decode($_POST['body'], true) : null;
    $data = isset($places[$place]) && is_array($body) ? wx_shape($body) : null;
    if ($data) $_SESSION['wx'] = array_slice([$place => ['at' => time(), 'data' => $data]] + ($_SESSION['wx'] ?? []), 0, 6, true);
    session_write_close();
} else {
    $token = csrf_token();
    session_write_close(); // other pages of this person must not wait for this one
    if (function_exists('set_time_limit')) set_time_limit(60);
    wx_refresh_all($places);
}
$ask = [];
if (!is_post()) foreach ($places as $k => $p) if (($w = wx_saved($k))['data'] === null || $w['age'] >= WX_MINUTES) $ask[] = ['place' => $k, 'url' => wx_url($p)];
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['card' => wx_card($places, false), 'alerts' => wx_alerts_html($places), 'ask' => $ask, 'csrf' => $token ?? '']);
