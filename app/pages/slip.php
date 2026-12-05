<?php
$cid = get_int('cycle') ?? not_found();
$wid = get_int('worker') ?? not_found();
$c = get_cycle($cid) ?? not_found();
$cw = one('SELECT cw.*, w.name, w.phone FROM cycle_workers cw JOIN workers w ON w.id = cw.worker_id WHERE cw.cycle_id = ? AND cw.worker_id = ?', [$cid, $wid]) ?? not_found();
$s = cycle_summary($cid);
$st = worker_statement($cid, $wid, (float)$cw['share_pct'], $s['gross_kg'], $s['price']);
$advances = all('SELECT * FROM cash_advances WHERE cycle_id = ? AND worker_id = ? ORDER BY advance_date', [$cid, $wid]);
$payouts = all('SELECT * FROM worker_payouts WHERE cycle_id = ? AND worker_id = ? ORDER BY payout_date', [$cid, $wid]);
render('slip', compact('c', 'cw', 's', 'st', 'advances', 'payouts'), 'Settlement slip · ' . $cw['name']);
