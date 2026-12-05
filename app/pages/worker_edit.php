<?php
$id = get_int('id');
$w = $id ? (one('SELECT * FROM workers WHERE id = ?', [$id]) ?? not_found()) : ['name' => '', 'phone' => '', 'notes' => '', 'active' => 1];
$errors = [];
if (is_post()) {
    $w = ['name' => post_str('name', 120), 'phone' => post_str('phone', 40), 'notes' => post_str('notes', 2000), 'active' => empty($_POST['active']) ? 0 : 1];
    $errors = require_fields(['Name' => $w['name']]);
    if (!$errors) {
        if ($id) q('UPDATE workers SET name=?, phone=?, notes=?, active=? WHERE id=?', [...array_values($w), $id]);
        else q('INSERT INTO workers (name, phone, notes, active) VALUES (?,?,?,?)', array_values($w));
        flash('Worker saved.');
        redirect(url('workers'));
    }
}
$inUse = $id && (int)val('SELECT (SELECT COUNT(*) FROM cycle_workers WHERE worker_id=?) + (SELECT COUNT(*) FROM cash_advances WHERE worker_id=?) + (SELECT COUNT(*) FROM worker_payouts WHERE worker_id=?)', [$id, $id, $id]);
render('form_worker', compact('w', 'id', 'errors', 'inUse'), $id ? 'Edit worker' : 'Add worker');
