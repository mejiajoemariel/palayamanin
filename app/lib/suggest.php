<?php
declare(strict_types=1);

/*
 * Suggestions for Item and Unit on the expense form. They only help with typing: any other text can still be saved,
 * and an item saved once is suggested from then on. The names below are a starter list, not a rule.
 */
const EXPENSE_UNITS = ['bag (50 kg)', 'bag', 'kg', 'liter', 'ml', 'bottle', 'pack', 'piece', 'sack', 'cavan', 'man-day', 'hour', 'day', 'ha', 'trip', 'month', 'lot'];
// category => [item => usual unit]
const EXPENSE_ITEMS = [
    'Seeds' => ['Certified inbred palay seed' => 'bag', 'Hybrid palay seed' => 'bag', 'Yellow corn seed' => 'bag', 'Seedlings (punla)' => ''],
    'Labor (cash wages)' => ['Land preparation labor' => 'man-day', 'Seedbed preparation' => 'man-day', 'Pulling seedlings (bunot)' => 'man-day', 'Transplanting (tanim)' => 'ha',
        'Direct seeding' => 'man-day', 'Planting corn' => 'man-day', 'Replanting missing hills (hulip)' => 'man-day', 'Fertilizer application (abono)' => 'man-day',
        'Spraying' => 'man-day', 'Weeding (gamas)' => 'man-day', 'Dike cleaning and repair (pilapil)' => 'man-day', 'Water management (patubig)' => 'man-day',
        'Harvesting labor (ani)' => 'man-day', 'Drying labor (bilad)' => 'man-day', 'Hauling labor' => 'man-day'],
    'Machine rental' => ['Plowing (araro)' => 'ha', 'Harrowing (suyod)' => 'ha', 'Rotavator' => 'ha', 'Leveling (patag)' => 'ha', 'Hand tractor (kuliglig)' => 'day',
        'Four-wheel tractor' => 'ha', 'Mechanical transplanter' => 'ha', 'Seeder or planter' => 'ha', 'Drone spraying' => 'ha', 'Water pump rental' => 'day'],
    'Fertilizer' => ['Complete 14-14-14' => 'bag (50 kg)', 'Urea 46-0-0' => 'bag (50 kg)', 'Muriate of potash 0-0-60' => 'bag (50 kg)', 'Ammonium phosphate 16-20-0' => 'bag (50 kg)',
        'Ammonium sulfate 21-0-0' => 'bag (50 kg)', '17-0-17' => 'bag (50 kg)', 'Diammonium phosphate 18-46-0' => 'bag (50 kg)', 'Organic fertilizer' => 'bag (50 kg)',
        'Zinc sulfate' => 'kg', 'Foliar fertilizer' => 'bottle'],
    'Irrigation fee / fuel' => ['Irrigation service fee (NIA)' => 'ha', 'Diesel' => 'liter', 'Gasoline' => 'liter', 'Engine oil' => 'liter', 'Electricity for pump' => 'month'],
    'Harvester / thresher fee' => ['Combine harvester' => 'ha', 'Thresher' => 'cavan', 'Reaper' => 'ha'],
    'Sheller / dryer fee' => ['Corn sheller' => 'cavan', 'Mechanical dryer' => 'cavan', 'Solar dryer or pavement' => 'day'],
    'Sacks, hauling, drying' => ['Sacks' => 'piece', 'Twine' => 'piece', 'Hauling' => 'cavan', 'Truck rental' => 'trip', 'Drying' => 'cavan', 'Drying net (lona)' => 'piece'],
    'Land rent' => ['Land rent (upa)' => 'ha'],
    'Food for workers' => ['Meals' => 'day', 'Snacks (meryenda)' => 'day', 'Rice' => 'kg', 'Drinking water' => 'piece'],
    'Other' => ['Sprayer' => 'piece', 'Sprayer repair' => '', 'Tools' => 'piece', 'Gloves and mask' => 'piece', 'Rat bait' => 'pack', 'Soil test' => '', 'Crop insurance' => 'ha', 'Transportation' => 'trip'],
];

/** Suggestions for the logged-in account: its own items first (most used on top), then the starter list. */
function expense_suggestions(): array {
    $items = []; $seen = []; $units = [];
    $add = function (string $cat, string $item, string $unit, ?string $last = null) use (&$items, &$seen): void {
        $k = $cat . '|' . mb_strtolower($item);
        if (isset($seen[$k])) return;
        $seen[$k] = true;
        $items[] = ['c' => $cat, 'v' => $item, 'u' => $unit] + ($last === null ? [] : ['last' => $last]);
    };
    $used = all('SELECT e.category, e.item, e.unit, e.unit_price FROM expenses e
        JOIN (SELECT MAX(id) AS id, COUNT(*) AS n FROM expenses WHERE user_id = ? GROUP BY category, item ORDER BY n DESC, id DESC LIMIT 200) m ON m.id = e.id
        ORDER BY m.n DESC, m.id DESC', [uid()]);
    foreach ($used as $r) {
        $unit = (string)$r['unit'];
        if ($unit !== '') $units[] = $unit;
        $add($r['category'], $r['item'], $unit, $r['unit_price'] !== null ? 'Last ' . peso($r['unit_price']) . ($unit !== '' ? ' / ' . $unit : '') : 'Used before');
    }
    foreach (EXPENSE_ITEMS as $cat => $list) foreach ($list as $item => $unit) $add($cat, (string)$item, $unit);
    foreach (CORN_HYBRIDS as $name => $x) $add('Seeds', $x[0] . ' ' . $name . ' corn seed', 'bag');
    foreach ([...PRODUCTS, ...CORN_PRODUCTS] as $p) {
        if (!str_contains($p[0], ', ')) $add('Pesticide / herbicide / molluscicide', $p[0], ''); // "Prevathon 5SC, corn borer dose" is the same bottle
    }
    $all = [];
    foreach ([...$units, ...EXPENSE_UNITS] as $u) $all[mb_strtolower($u)] ??= $u;
    return ['items' => $items, 'units' => array_values($all)];
}
