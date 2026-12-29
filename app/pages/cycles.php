<?php
$cycles = cycles_list();
$sums = [];
foreach ($cycles as $c) $sums[$c['id']] = cycle_summary((int)$c['id']);
$hasParcels = own_count('parcels') > 0;
render('cycles', compact('cycles', 'sums', 'hasParcels'), 'Crops');
