<?php
// Called by the dashboard after it is shown, so a slow weather service never holds up the page.
$scope = read_scope();
$places = wx_places($scope['parcels']);
session_write_close(); // other pages of this person must not wait for this one
if (function_exists('set_time_limit')) set_time_limit(60);
wx_refresh_all($places);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['card' => wx_card($places, false), 'alerts' => wx_alerts_html($places)]);
