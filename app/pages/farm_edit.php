<?php
$id = get_int('id');
$farm = $id ? one('SELECT * FROM farms WHERE id = ?', [$id]) : ['name' => '', 'location' => '', 'notes' => ''];
if ($id && !$farm) not_found();
$errors = [];
if (is_post()) {
    $farm = ['name' => post_str('name', 120), 'location' => post_str('location'), 'notes' => post_str('notes', 2000)];
    $errors = require_fields(['Farm name' => $farm['name']]);
    if (!$errors) {
        if ($id) q('UPDATE farms SET name=?, location=?, notes=? WHERE id=?', [...array_values($farm), $id]);
        else q('INSERT INTO farms (name, location, notes) VALUES (?,?,?)', array_values($farm));
        flash($id ? 'Farm saved.' : 'Farm added. Now add its parcels.');
        redirect(url('farms'));
    }
}
$canDelete = $id && !(int)val('SELECT COUNT(*) FROM parcels WHERE farm_id = ?', [$id]);
render('form_farm', compact('farm', 'errors', 'id', 'canDelete'), $id ? 'Edit farm' : 'Add farm');
