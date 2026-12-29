<?php
$cycles = array_values(array_filter(cycles_list(true), fn($c) => $c['status'] === 'Active' && $c['planting_date']));
$corn = ($_GET['crop'] ?? '') === 'corn' && has_corn();
$cycles = array_filter($cycles, fn($c) => is_corn($c) === $corn);
$phases = [];
foreach ($cycles as $c) $phases[crop_phase($c, date('Y-m-d'))][] = $c['parcel_name'];
render('guide', compact('phases', 'corn'), 'Pest and disease guide');
