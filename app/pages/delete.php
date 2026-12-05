<?php
if (!is_post()) redirect(url('dashboard'));
$type = (string)($_POST['type'] ?? '');
$id = post_int('id');
$backParam = (string)($_POST['back'] ?? '');
$back = str_starts_with($backParam, '?p=') ? $backParam : url('dashboard');

$tables = [
    'farm' => 'farms', 'parcel' => 'parcels', 'cycle' => 'crop_cycles', 'expense' => 'expenses', 'worker' => 'workers',
    'cycle_worker' => 'cycle_workers', 'advance' => 'cash_advances', 'payout' => 'worker_payouts',
    'harvest' => 'harvests', 'sale' => 'sales', 'payment' => 'payments',
];
if (!$id || !isset($tables[$type])) redirect($back);

try {
    if ($type === 'expense') {
        $file = val('SELECT receipt_file FROM expenses WHERE id = ?', [$id]);
        q('DELETE FROM expenses WHERE id = ?', [$id]);
        if ($file) @unlink(config('upload_dir') . '/' . basename((string)$file));
    } else {
        q('DELETE FROM ' . $tables[$type] . ' WHERE id = ?', [$id]);
    }
    flash('Deleted.');
} catch (PDOException $e) {
    // Foreign keys stop deleting things that other records still use.
    flash('This can\'t be deleted because other records use it. Delete those first.', 'err');
}
redirect($back);
