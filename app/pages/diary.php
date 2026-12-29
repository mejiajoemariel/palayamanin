<?php
$views = ['open' => 'Open problems', 'all' => 'All entries', 'notes' => 'Field notes'];
$hasOpen = (bool)val("SELECT COUNT(*) FROM diary_entries WHERE status = 'open'");
$view = isset($views[$_GET['view'] ?? '']) ? $_GET['view'] : ($hasOpen ? 'open' : 'all');
$cycleId = get_int('cycle');
$where = ['open' => "d.status = 'open'", 'all' => '1=1', 'notes' => 'd.problem IS NULL'][$view];
$entries = diary_list($where . ($cycleId ? ' AND d.cycle_id = ?' : ''), $cycleId ? [$cycleId] : []);
render('diary', ['views' => $views, 'view' => $view, 'cycleId' => $cycleId, 'entries' => $entries, 'cycles' => cycles_list(false)], 'Diary');
