<?php
$id = get_int('id');
$canMap = has_map();
$farm = $id ? own_row('farms', $id) : ['name' => '', 'location' => '', 'notes' => '', 'lat' => null, 'lng' => null];
if ($id && !$farm) not_found();
$errors = [];
if (is_post()) {
    $farm = ['name' => post_str('name', 120), 'location' => post_str('location'), 'notes' => post_str('notes', 2000)];
    $errors = require_fields(['Farm name' => $farm['name']]);
    if ($canMap) {
        $farm += ['lat' => post_num('lat'), 'lng' => post_num('lng')];
        if (($farm['lat'] === null) !== ($farm['lng'] === null)) $errors[] = 'The farm location needs both numbers.';
        elseif ($farm['lat'] !== null && !in_ph($farm['lat'], $farm['lng'])) $errors[] = 'That location is outside the Philippines.';
    }
    if (!$errors) {
        $cols = array_keys($farm);
        if ($id) q('UPDATE farms SET ' . implode('=?, ', $cols) . '=? WHERE id=?', [...array_values($farm), $id]);
        else q('INSERT INTO farms (' . implode(', ', $cols) . ', user_id) VALUES (' . str_repeat('?,', count($cols)) . '?)', [...array_values($farm), uid()]);
        flash($id ? 'Farm saved.' : 'Farm added. Now add its parcels.');
        redirect(url('farms'));
    }
}
$canDelete = $id && !(int)val('SELECT COUNT(*) FROM parcels WHERE farm_id = ?', [$id]);
render('form_farm', compact('canMap', 'farm', 'errors', 'id', 'canDelete'), $id ? 'Edit farm' : 'Add farm');
