<?php
$id = get_int('id');
$backParam = (string)($_GET['back'] ?? '');
$back = str_starts_with($backParam, '?p=') ? $backParam : url('expenses');

$cycles = cycles_list(false);
if (!$cycles) { flash('Start a crop first, then record its expenses.', 'err'); redirect(url('cycles')); }

if ($id) {
    $e = own_row('expenses', $id) ?? not_found();
    $alloc = array_column(all('SELECT cycle_id, amount FROM expense_allocations WHERE expense_id = ?', [$id]), 'amount', 'cycle_id');
    $mode = count($alloc) > 1 ? 'custom' : 'area';
} else {
    $e = ['expense_date' => date('Y-m-d'), 'stage' => STAGES[0], 'category' => CATEGORIES[0], 'item' => '', 'qty' => '', 'unit' => '',
          'unit_price' => '', 'total' => '', 'supplier' => '', 'receipt_file' => null, 'remarks' => ''];
    $pre = get_int('cycle_id');
    $alloc = $pre ? [$pre => null] : [];
    $mode = 'area';
}
$errors = [];

// Expenses saved on the phone without signal are sent later by assets/pwa.js, which wants a JSON answer.
$isSync = isset($_SERVER['HTTP_X_OFFLINE_SYNC']);
$answer = function (array $data, int $status = 200): never { http_response_code($status); header('Content-Type: application/json'); echo json_encode($data); exit; };
$uuid = !$id && preg_match('/^[0-9a-f]{32}$/', (string)($_POST['client_uuid'] ?? '')) ? (string)$_POST['client_uuid'] : null;
$alreadySaved = function () use ($isSync, $answer, $back): never {
    if ($isSync) $answer(['ok' => true]);
    flash('This expense was already saved.');
    redirect($back);
};

if (is_post()) {
    if ($uuid) {
        q('CREATE TABLE IF NOT EXISTS saved_forms (client_uuid CHAR(32) PRIMARY KEY, expense_id INT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        if (val('SELECT 1 FROM saved_forms WHERE client_uuid = ?', [$uuid])) $alreadySaved();
    }
    $e = array_merge($e, [
        'expense_date' => post_date('expense_date'), 'stage' => in_array($_POST['stage'] ?? '', STAGES, true) ? $_POST['stage'] : null,
        'category' => in_array($_POST['category'] ?? '', CATEGORIES, true) ? $_POST['category'] : null,
        'item' => post_str('item', 160), 'qty' => post_num('qty'), 'unit' => post_str('unit', 30), 'unit_price' => post_num('unit_price'),
        'total' => post_num('total'), 'supplier' => post_str('supplier', 120), 'remarks' => post_str('remarks', 2000),
    ]);
    if ($e['total'] === null && $e['qty'] !== null && $e['unit_price'] !== null) $e['total'] = round($e['qty'] * $e['unit_price'], 2);
    $errors = require_fields(['Date' => $e['expense_date'], 'Stage' => $e['stage'], 'Category' => $e['category'], 'Item' => $e['item'], 'Total amount' => $e['total']]);
    if ($e['total'] !== null && $e['total'] <= 0) $errors[] = 'Total must be more than ₱0.';

    // Which crops share this bill, and how much each.
    $mode = in_array($_POST['split_mode'] ?? '', ['area', 'equal', 'custom'], true) ? $_POST['split_mode'] : 'area';
    $chosen = array_values(array_filter(array_map('intval', (array)($_POST['cycles'] ?? []))));
    $areas = array_column($cycles, 'area_ha', 'id');
    $chosen = array_values(array_filter($chosen, fn($cid) => isset($areas[$cid])));
    $alloc = array_fill_keys($chosen, null);
    if (!$chosen) $errors[] = 'Choose at least one crop for this expense.';
    if (!$errors) {
        $total = (float)$e['total'];
        if (count($chosen) === 1) {
            $alloc = [$chosen[0] => $total];
        } elseif ($mode === 'custom') {
            foreach ($chosen as $cid) $alloc[$cid] = (float)str_replace(',', '', (string)($_POST['amt'][$cid] ?? '0'));
            if (abs(array_sum($alloc) - $total) > 0.009) $errors[] = 'The split amounts add up to ' . peso(array_sum($alloc)) . ', not ' . peso($total) . '.';
        } else {
            $weights = [];
            foreach ($chosen as $cid) $weights[$cid] = $mode === 'equal' ? 1.0 : (float)$areas[$cid];
            $sumW = array_sum($weights) ?: 1;
            $left = $total;
            foreach ($chosen as $i => $cid) {
                $alloc[$cid] = $i === count($chosen) - 1 ? round($left, 2) : round($total * $weights[$cid] / $sumW, 2);
                $left -= $alloc[$cid];
            }
        }
    }

    // Receipt upload (kept outside the public folder).
    $newFile = null;
    if (!$errors && !empty($_FILES['receipt']['name'])) {
        $f = $_FILES['receipt'];
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        if ($f['error'] !== UPLOAD_ERR_OK) $errors[] = 'The receipt did not upload. Try a smaller photo.';
        elseif ($f['size'] > config('max_upload_mb') * 1024 * 1024) $errors[] = 'The receipt is bigger than ' . config('max_upload_mb') . ' MB.';
        elseif ($full = storage_full()) $errors[] = $full;
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset($types[$mime])) $errors[] = 'Receipt must be a photo (JPG, PNG, WebP) or a PDF.';
            else {
                $dir = config('upload_dir');
                if (!is_dir($dir)) mkdir($dir, 0750, true);
                $newFile = bin2hex(random_bytes(16)) . '.' . $types[$mime];
                if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $newFile)) { $errors[] = 'Could not save the receipt. Check that the storage/uploads folder is writable.'; $newFile = null; }
            }
        }
    }

    if (!$errors) {
        $oldFile = $e['receipt_file'];
        if ($newFile || !empty($_POST['remove_receipt'])) $e['receipt_file'] = $newFile;
        $cols = ['expense_date', 'stage', 'category', 'item', 'qty', 'unit', 'unit_price', 'total', 'supplier', 'receipt_file', 'remarks'];
        $vals = array_map(fn($k) => $e[$k], $cols);
        db()->beginTransaction();
        if ($id) {
            q('UPDATE expenses SET ' . implode('=?, ', $cols) . '=? WHERE id=?', [...$vals, $id]);
            q('DELETE FROM expense_allocations WHERE expense_id = ?', [$id]);
        } else {
            q('INSERT INTO expenses (user_id,' . implode(',', $cols) . ') VALUES (?' . str_repeat(',?', count($cols)) . ')', [uid(), ...$vals]);
            $id = (int)db()->lastInsertId();
            if ($uuid) {
                try { q('INSERT INTO saved_forms (client_uuid, expense_id) VALUES (?,?)', [$uuid, $id]); }
                catch (PDOException $ex) { // the same entry arrived twice at once
                    db()->rollBack();
                    if ($newFile) @unlink(config('upload_dir') . '/' . $newFile);
                    if ($ex->getCode() === '23000') $alreadySaved();
                    throw $ex;
                }
            }
        }
        foreach ($alloc as $cid => $amt) q('INSERT INTO expense_allocations (expense_id, cycle_id, amount) VALUES (?,?,?)', [$id, $cid, $amt]);
        db()->commit();
        if ($oldFile && $oldFile !== $e['receipt_file']) @unlink(config('upload_dir') . '/' . basename($oldFile));
        if ($isSync) $answer(['ok' => true]);
        flash('Expense saved.');
        if (!empty($_POST['add_another'])) redirect(url('expense_edit', ['cycle_id' => array_key_first($alloc)]));
        redirect($back);
    } elseif ($newFile) {
        @unlink(config('upload_dir') . '/' . $newFile);
    }
    if ($isSync) $answer(['errors' => $errors], 422);
}
render('form_expense', compact('e', 'id', 'cycles', 'alloc', 'mode', 'errors', 'back'), $id ? 'Edit expense' : 'Add expense');
