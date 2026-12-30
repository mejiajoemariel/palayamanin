<?php
$id = get_int('id');
$canMap = has_map();
if ($id) {
    $parcel = own_row('parcels', $id) ?? not_found();
} else {
    $parcel = ['farm_id' => get_int('farm_id'), 'name' => '', 'area_ha' => '', 'soil_type' => '', 'irrigation' => IRRIGATION[0], 'location' => '', 'notes' => '', 'outline' => ''];
}
$farms = all('SELECT id, name FROM farms WHERE user_id = ? ORDER BY name', [uid()]);
if (!$farms) { flash('Add a farm first.', 'err'); redirect(url('farm_edit')); }
$errors = [];
if (is_post()) {
    $parcel = [
        'farm_id' => post_int('farm_id'), 'name' => post_str('name', 120), 'area_ha' => post_num('area_ha'),
        'soil_type' => post_str('soil_type', 80), 'irrigation' => post_str('irrigation', 40),
        'location' => post_str('location'), 'notes' => post_str('notes', 2000),
    ];
    if ($canMap) $parcel['outline'] = post_str('outline', 5000);
    $corners = $canMap ? parse_outline($parcel['outline']) : [];
    if (is_array($corners) && $canMap) $parcel['outline'] = $corners ? implode("\n", array_map(fn($x) => "$x[0], $x[1]", $corners)) : null;
    if (!own_row('farms', $parcel['farm_id'])) $parcel['farm_id'] = null;
    $errors = require_fields(['Farm' => $parcel['farm_id'], 'Parcel name' => $parcel['name'], 'Area' => $parcel['area_ha']]);
    if ($parcel['area_ha'] !== null && ($parcel['area_ha'] <= 0 || $parcel['area_ha'] > 1000)) $errors[] = 'Area must be more than 0 hectares.';
    if (is_string($corners)) $errors[] = $corners;
    if (!$errors) {
        $cols = array_keys($parcel);
        if ($id) q('UPDATE parcels SET ' . implode('=?, ', $cols) . '=? WHERE id=?', [...array_values($parcel), $id]);
        else q('INSERT INTO parcels (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')', array_values($parcel));
        flash('Parcel saved.');
        redirect(url('farms'));
    }
}
render('form_parcel', compact('canMap', 'parcel', 'farms', 'errors', 'id'), $id ? 'Edit parcel' : 'Add parcel');
