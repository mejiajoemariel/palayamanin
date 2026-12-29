<?php
$farms = all('SELECT * FROM farms WHERE user_id = ? ORDER BY name', [uid()]);
$parcels = [];
foreach (all('SELECT p.*, (SELECT COUNT(*) FROM crop_cycles c WHERE c.parcel_id = p.id) AS cycles FROM parcels p JOIN farms f ON f.id = p.farm_id WHERE f.user_id = ? ORDER BY p.name', [uid()]) as $p) {
    $parcels[$p['farm_id']][] = $p;
}
render('farms', compact('farms', 'parcels'), 'Farms and parcels');
