<?php
$cycles = cycles_list();
$sums = [];
foreach ($cycles as $c) $sums[$c['id']] = cycle_summary((int)$c['id']);
$hasParcels = (int)val('SELECT COUNT(*) FROM parcels') > 0;
render('cycles', compact('cycles', 'sums', 'hasParcels'), 'Crops');
