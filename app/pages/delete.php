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
    'growth' => 'growth_logs', 'diary' => 'diary_entries', 'diary_check' => 'diary_checks', 'treatment' => 'treatments', 'photo' => 'photos',
];
if (!$id || !isset($tables[$type]) || !own_row($tables[$type], $id)) redirect($back);

try {
    if ($type === 'expense') {
        $file = val('SELECT receipt_file FROM expenses WHERE id = ?', [$id]);
        q('DELETE FROM expenses WHERE id = ?', [$id]);
        if ($file) @unlink(config('upload_dir') . '/' . basename((string)$file));
    } elseif (in_array($type, ['cycle', 'diary', 'photo'], true) && has_diary()) {
        // These own photo files. Remove the files only after the records are really gone.
        $files = photo_files(['cycle' => 'cycle_id', 'diary' => 'diary_id', 'photo' => 'id'][$type] . ' = ?', [$id]);
        q('DELETE FROM ' . $tables[$type] . ' WHERE id = ?', [$id]);
        if ($type === 'diary') q("DELETE FROM cycle_tasks WHERE source = ?", ["diary:$id"]);
        unlink_photos($files);
    } else {
        if ($type === 'treatment' && val('SELECT expense_id FROM treatments WHERE id = ?', [$id])) $kept = true;
        q('DELETE FROM ' . $tables[$type] . ' WHERE id = ?', [$id]);
    }
    flash(!empty($kept) ? 'Treatment deleted. Its cost is still in Expenses; delete it there too if it was a mistake.' : 'Deleted.');
} catch (PDOException $e) {
    // Foreign keys stop deleting things that other records still use.
    flash('This can\'t be deleted because other records use it. Delete those first.', 'err');
}
redirect($back);
