<?php
$cycles = array_values(array_filter(cycles_list(true), fn($c) => $c['status'] === 'Active' && $c['planting_date']));
$phases = [];
foreach ($cycles as $c) $phases[crop_phase($c, date('Y-m-d'))][] = $c['parcel_name'];
render('guide', compact('phases'), 'Pest and disease guide');
