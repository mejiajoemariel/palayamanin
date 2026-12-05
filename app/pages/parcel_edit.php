<?php
$id = get_int('id');
if ($id) {
    $parcel = one('SELECT * FROM parcels WHERE id = ?', [$id]) ?? not_found();
} else {
    $parcel = ['farm_id' => get_int('farm_id'), 'name' => '', 'area_ha' => '', 'soil_type' => '', 'irrigation' => IRRIGATION[0], 'location' => '', 'notes' => ''];
}
$farms = all('SELECT id, name FROM farms ORDER BY name');
if (!$farms) { flash('Add a farm first.', 'err'); redirect(url('farm_edit')); }
$errors = [];
if (is_post()) {
    $parcel = [
        'farm_id' => post_int('farm_id'), 'name' => post_str('name', 120), 'area_ha' => post_num('area_ha'),
        'soil_type' => post_str('soil_type', 80), 'irrigation' => post_str('irrigation', 40),
        'location' => post_str('location'), 'notes' => post_str('notes', 2000),
    ];
    $errors = require_fields(['Farm' => $parcel['farm_id'], 'Parcel name' => $parcel['name'], 'Area' => $parcel['area_ha']]);
    if ($parcel['area_ha'] !== null && ($parcel['area_ha'] <= 0 || $parcel['area_ha'] > 1000)) $errors[] = 'Area must be more than 0 hectares.';
    if (!$errors) {
        if ($id) q('UPDATE parcels SET farm_id=?, name=?, area_ha=?, soil_type=?, irrigation=?, location=?, notes=? WHERE id=?', [...array_values($parcel), $id]);
        else q('INSERT INTO parcels (farm_id, name, area_ha, soil_type, irrigation, location, notes) VALUES (?,?,?,?,?,?,?)', array_values($parcel));
        flash('Parcel saved.');
        redirect(url('farms'));
    }
}
render('form_parcel', compact('parcel', 'farms', 'errors', 'id'), $id ? 'Edit parcel' : 'Add parcel');
