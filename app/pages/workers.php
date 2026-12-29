<?php
$workers = all('SELECT w.*,
    (SELECT COUNT(*) FROM cycle_workers cw WHERE cw.worker_id = w.id) AS crops,
    (SELECT COALESCE(SUM(amount),0) FROM cash_advances a WHERE a.worker_id = w.id) AS advances
    FROM workers w WHERE w.user_id = ? ORDER BY w.active DESC, w.name', [uid()]);
// Open balances per worker across crops still in progress.
$balances = [];
foreach (cycles_list(true) as $c) {
    foreach (cycle_summary((int)$c['id'])['workers'] as $w) {
        $balances[$w['worker_id']][] = ['cycle' => $c, 'w' => $w];
    }
}
render('workers', compact('workers', 'balances'), 'Workers');
