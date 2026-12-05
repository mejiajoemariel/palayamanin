<?php
$farms = all('SELECT * FROM farms ORDER BY name');
$parcels = [];
foreach (all('SELECT p.*, (SELECT COUNT(*) FROM crop_cycles c WHERE c.parcel_id = p.id) AS cycles FROM parcels p ORDER BY p.name') as $p) {
    $parcels[$p['farm_id']][] = $p;
}
render('farms', compact('farms', 'parcels'), 'Farms and parcels');
