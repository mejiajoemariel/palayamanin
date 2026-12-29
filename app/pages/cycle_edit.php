<?php
$id = get_int('id');
$parcels = all('SELECT p.id, f.name AS farm, p.name, p.area_ha FROM parcels p JOIN farms f ON f.id = p.farm_id WHERE f.user_id = ? ORDER BY f.name, p.name', [uid()]);
foreach ($parcels as &$p) $p['label'] = $p['farm'] . ' · ' . $p['name'] . ' (' . (float)$p['area_ha'] . ' ha)';
unset($p);
if (!$parcels) { flash('Add a parcel first.', 'err'); redirect(url('farms')); }

if ($id) {
    $c = own_row('crop_cycles', $id) ?? not_found();
} else {
    $m = (int)date('n');
    $pid = get_int('parcel_id') ?? (int)$parcels[0]['id'];
    $area = '';
    foreach ($parcels as $p) if ((int)$p['id'] === $pid) $area = rtrim(rtrim($p['area_ha'], '0'), '.');
    // Wet season planting is usually May to October; dry season November to April.
    $c = ['parcel_id' => $pid, 'season' => ($m >= 5 && $m <= 10) ? 'Wet' : 'Dry', 'year' => (int)date('Y'), 'variety' => '',
          'seed_source' => '', 'planting_method' => METHODS[0], 'sowing_date' => '', 'planting_date' => '', 'maturity_days' => '',
          'area_ha' => $area, 'palay_price_per_kg' => '', 'status' => 'Active', 'notes' => ''];
}
$errors = [];
if (is_post()) {
    $c = [
        'parcel_id' => post_int('parcel_id'), 'season' => in_array($_POST['season'] ?? '', ['Wet', 'Dry'], true) ? $_POST['season'] : null,
        'year' => post_int('year'), 'variety' => post_str('variety', 80), 'seed_source' => post_str('seed_source', 120),
        'planting_method' => post_str('planting_method', 30) ?? METHODS[0], 'sowing_date' => post_date('sowing_date'), 'planting_date' => post_date('planting_date'),
        'maturity_days' => post_int('maturity_days'), 'area_ha' => post_num('area_ha'),
        'palay_price_per_kg' => post_num('palay_price_per_kg'),
        'status' => in_array($_POST['status'] ?? '', ['Active', 'Harvested', 'Closed'], true) ? $_POST['status'] : 'Active',
        'notes' => post_str('notes', 2000),
    ];
    if (!own_row('parcels', $c['parcel_id'])) $c['parcel_id'] = null;
    $errors = require_fields(['Parcel' => $c['parcel_id'], 'Season' => $c['season'], 'Year' => $c['year'], 'Area planted' => $c['area_ha']]);
    if ($c['area_ha'] !== null && $c['area_ha'] <= 0) $errors[] = 'Area planted must be more than 0.';
    if (!is_transplanted($c)) $c['sowing_date'] = null; // direct seeded: the planting date is the sowing date
    if ($c['sowing_date'] && $c['planting_date'] && $c['sowing_date'] > $c['planting_date']) $errors[] = 'Seedbed sowing date must be on or before the transplanting date.';
    if (!$errors) {
        $cols = array_keys($c);
        if ($id) q('UPDATE crop_cycles SET ' . implode('=?, ', $cols) . '=? WHERE id=?', [...array_values($c), $id]);
        else { q('INSERT INTO crop_cycles (' . implode(',', $cols) . ') VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')', array_values($c)); $id = (int)db()->lastInsertId(); }
        sync_tasks($id);
        flash($c['planting_date'] ? 'Crop saved. Its calendar is up to date.' : 'Crop saved. Add the planting date to get its task calendar.');
        redirect(url('cycle', ['id' => $id]));
    }
}
$canDelete = $id && !(int)val('SELECT (SELECT COUNT(*) FROM expense_allocations WHERE cycle_id=?) + (SELECT COUNT(*) FROM harvests WHERE cycle_id=?) + (SELECT COUNT(*) FROM sales WHERE cycle_id=?) + (SELECT COUNT(*) FROM cash_advances WHERE cycle_id=?)', [$id, $id, $id, $id])
    && !(has_diary() && (int)val('SELECT (SELECT COUNT(*) FROM growth_logs WHERE cycle_id=?) + (SELECT COUNT(*) FROM diary_entries WHERE cycle_id=?) + (SELECT COUNT(*) FROM photos WHERE cycle_id=?)', [$id, $id, $id]));
render('form_cycle', compact('c', 'parcels', 'errors', 'id', 'canDelete'), $id ? 'Edit crop' : 'Start a crop');
