<?php
declare(strict_types=1);

/*
 * Crop calendar (Phase 2).
 * Sources: DA-PhilRice PalayCheck System 2022 (PC, with Key Check numbers), IRRI step-by-step production,
 * and JM's fertilizer (abono) protocol for transplanted rice (PhilRice Isabela guide as shared by a farmer).
 * Rule for stage dates: panicle initiation ≈ maturity − 52 days after sowing; flowering ≈ maturity − 30 DAS.
 */

const KEY_CHECKS = [
    1 => ['Used high-quality seeds of a recommended variety', 'Certified seed with a valid BPI-NSQCS tag, or reliable own seed; at least 85% germination; variety suited to the area.', 'At seed sourcing. Re-test germination for carry-over seed.', 'Seed class and germination %'],
    2 => ['Well-leveled field', 'No high or low spots; no part deeper than 5 cm of water; no soil mound above a 5 cm water surface.', 'Right after final leveling.', 'High/low spots seen'],
    3 => ['Practiced synchronous planting after a rest period', 'Field rested 30+ days after the last harvest; planted within 14 days before or after the area\'s regular schedule.', 'At planting.', 'Days of fallow; days from area schedule'],
    4 => ['Sufficient number of healthy seedlings', 'Transplanted: 25+ hills per m² (manual) or 21+ (machine). Direct seeded: 150+ plants per m² (row), 225+ broadcast at 60 kg, 300+ at 80 kg.', 'Transplanted at 10 DAT: 3 spots on a diagonal, 1 m from the dike, 1×1 m. Direct seeded at 15–18 DAS: 3 spots, 0.5×0.5 m, count × 4.', 'Average hills or plants per m²'],
    5 => ['Sufficient nutrients from tillering to early panicle initiation and flowering', 'No deficiency or toxicity symptoms; 300+ panicles per m² (transplanted) or 350+ (direct seeded).', 'At dough stage: 3 spots, 1×1 m.', 'Panicles per m²'],
    6 => ['Avoided excess water or drought stress', 'No drought from seedling to dough; no excess water in the vegetative phase.', 'Drought: cracks for 3+ days, leaf rolling, under 10 tillers per hill. Excess: over 5 cm for 7+ days, dark roots.', 'Stress observed (when, how long)'],
    7 => ['No significant yield loss due to pests', 'Pests stay below action thresholds.', 'Scout weekly, 5–7 AM or around 5 PM.', 'Pests found and level'],
    8 => ['Harvested the crop at the right time', '85–90% of grains golden yellow (manual) or 90–95% (combine); threshed within 1 day (wet season) or 2 days (dry season).', 'At harvest.', '% golden grains; days to threshing'],
    9 => ['Dried, cleaned and stored grains properly', 'Dried evenly within 12–24 hours of harvest; clean grain stored at 12–14% moisture.', 'During drying and storage.', 'Final moisture %'],
];

/** Dates that anchor the calendar. Null when the crop has no planting date yet. */
function crop_anchors(array $c): ?array {
    if (is_corn($c)) return corn_anchors($c);
    if (empty($c['planting_date'])) return null;
    $tp = is_transplanted($c);
    $sowEstimated = $tp && empty($c['sowing_date']);
    $sow = !$tp ? $c['planting_date'] : ($c['sowing_date'] ?: date('Y-m-d', strtotime($c['planting_date'] . ' -21 days')));
    $m = (int)($c['maturity_days'] ?: 115);
    $add = fn(string $d, int $n) => date('Y-m-d', strtotime($d . ($n >= 0 ? " +$n" : " $n") . ' days'));
    return [
        'tp' => $tp, 'sow' => $sow, 'plant' => $c['planting_date'], 'maturity' => $m,
        'maturity_assumed' => empty($c['maturity_days']), 'sow_estimated' => $sowEstimated,
        'pi' => $add($sow, $m - 52), 'flower' => $add($sow, $m - 30), 'harvest' => $add($sow, $m), 'add' => $add,
    ];
}

/** Growth stages with date ranges (estimates). */
function crop_stages(array $c): array {
    $a = crop_anchors($c);
    if (!$a) return [];
    $m = $a['maturity']; $pi = $m - 52; $fl = $m - 30;
    $rows = [
        ['Seedling', 0, 20, 'Vegetative', 'First leaves; seedlings ready to pull at 18–21 days in the seedbed.'],
        ['Tillering', 21, $pi - 15, 'Vegetative', 'New shoots from the base; tiller count rises fast.'],
        ['Maximum tillering', $pi - 14, $pi - 1, 'Vegetative', 'Tiller count peaks; some late tillers die off.'],
        ['Panicle initiation', $pi, $pi + 6, 'Reproductive', '1–2 mm panicle tip visible when the main stem is split open.'],
        ['Booting', $pi + 7, $fl - 1, 'Reproductive', 'Flag leaf sheath swells around the panicle.'],
        ['Heading and flowering', $fl, $fl + 6, 'Reproductive', 'Panicles emerge; flowers open mid-morning for about 7 days.'],
        ['Milk', $fl + 7, $fl + 16, 'Ripening', 'Grains fill with milky liquid.'],
        ['Dough', $fl + 17, $m - 8, 'Ripening', 'Grain contents turn soft then hard.'],
        ['Mature', $m - 7, $m, 'Ripening', '80–85% of grains straw-colored; grain moisture 20–25%.'],
    ];
    if (is_corn($c)) $rows = corn_stage_rows($m);
    $today = date('Y-m-d');
    $out = [];
    foreach ($rows as [$name, $from, $to, $phase, $looks]) {
        if ($to < $from) $to = $from; // very short varieties
        $start = ($a['add'])($a['sow'], $from); $end = ($a['add'])($a['sow'], $to);
        $out[] = ['name' => $name, 'phase' => $phase, 'looks' => $looks, 'das_from' => $from, 'das_to' => $to, 'start' => $start, 'end' => $end,
            'state' => $today > $end ? 'done' : ($today >= $start ? 'now' : 'next')];
    }
    return $out;
}

function current_stage(array $c): ?array {
    foreach (crop_stages($c) as $s) if ($s['state'] === 'now') return $s;
    return null;
}

/**
 * Task templates. anchor: sow | plant | pi | flower | harvest. Offsets are days from the anchor.
 * method: both | tp (transplanted) | ds (direct seeded). Rates are per hectare and are multiplied by the crop area.
 */
function task_templates(array $c): array {
    if (is_corn($c)) return corn_task_templates($c);
    $wet = ($c['season'] ?? '') === 'Wet';
    $t = [
        // Pre-planting and land preparation
        ['fallow', 'Pre-planting', 'Confirm the field rested at least 30 days since the last harvest', 'plant', -35, -28, 'both', 3, 'PC'],
        ['seed', 'Pre-planting', 'Buy certified seed of a recommended variety (check the BPI-NSQCS tag)', 'sow', -14, -3, 'both', 1, 'PC', 'Transplanted: 20–40 kg/ha. Direct seeded: 40–60 kg/ha in rows, 60–80 kg/ha broadcast.'],
        ['soak', 'Pre-planting', 'Soak seed 24 hours, then incubate 24 hours', 'sow', -2, -1, 'both', null, 'IRRI (est.)'],
        ['dikes', 'Land preparation', 'Clean and repair dikes (15 cm high, 20 cm wide) and ditches', 'plant', -28, -21, 'both', 2, 'PC'],
        ['plow', 'Land preparation', 'Plow or rotovate', 'plant', -30, -21, 'both', 2, 'PC'],
        ['harrow', 'Land preparation', 'Harrow: first along, then across, about every 7 days after plowing', 'plant', -21, -7, 'both', 2, 'PC'],
        ['level', 'Land preparation', 'Final harrowing and leveling with about 5 cm water; check for high and low spots', 'plant', -1, 0, 'both', 2, 'PC'],
        // Nursery and establishment
        ['seedbed', 'Nursery', 'Sow the seedbed (about 400 m² for manual transplanting of 1 ha)', 'sow', 0, 0, 'tp', null, 'PC'],
        ['establish_tp', 'Crop establishment', 'Transplant 18–21-day seedlings, 2–3 per hill (20×20 cm wet season, 20×15 cm dry season)', 'plant', 0, 0, 'tp', 4, 'PC'],
        ['establish_ds', 'Crop establishment', 'Broadcast or drum-seed pre-germinated seed', 'plant', 0, 0, 'ds', 4, 'PC'],
        ['snail_tp', 'Crop establishment', 'Golden apple snail control: keep the field saturated, not flooded', 'plant', 0, 15, 'tp', 7, 'PC'],
        ['snail_ds', 'Crop establishment', 'Golden apple snail control: keep the field saturated, not flooded', 'plant', 0, 25, 'ds', 7, 'PC'],
        ['replant_tp', 'Crop establishment', 'Replant missing hills', 'plant', 0, 7, 'tp', 4, 'PC'],
        ['replant_ds', 'Crop establishment', 'Fill in bald patches', 'plant', 7, 10, 'ds', 4, 'PC'],
        ['count_tp', 'Crop establishment', 'Count hills per m² (Key Check 4): 3 spots on a diagonal, 1×1 m', 'plant', 10, 10, 'tp', 4, 'PC'],
        ['count_ds', 'Crop establishment', 'Count plants per m² (Key Check 4): 3 spots, 0.5×0.5 m, count × 4', 'plant', 15, 18, 'ds', 4, 'PC'],
        // Fertilizer (abono): JM's protocol for transplanted rice
        ['fert1_tp', 'Fertilizer', 'Basal fertilizer: 14-14-14, no urea yet', 'plant', 0, 14, 'tp', 5, 'Isabela farmer protocol', 'Check leaf color first with the LCC: pale = apply, dark green = skip or reduce.', ['14-14-14' => 5]],
        ['fert2_tp', 'Fertilizer', 'Active tillering: Urea 46-0-0. Keep water at 1–2 cm only', 'plant', 28, 32, 'tp', 5, 'Isabela farmer protocol', 'Check leaf color first with the LCC: pale = apply, dark green = skip or reduce.', ['Urea 46-0-0' => 2.5]],
        ['fert3_tp', 'Fertilizer', 'Panicle initiation: Urea 46-0-0 and Muriate of potash 0-0-60. Last fertilizer, none after this', 'plant', 43, 47, 'tp', 5, 'Isabela farmer protocol', 'Check leaf color first with the LCC: pale = apply, dark green = skip or reduce.', ['Urea 46-0-0' => 2, '0-0-60' => 1]],
        // Direct seeded: PalayCheck timing, same amounts as the transplanted protocol (guess; confirm with your technician)
        ['fert1_ds', 'Fertilizer', 'First fertilizer: 14-14-14, no urea yet', 'plant', 7, 10, 'ds', 5, 'PC timing (amounts est.)', 'Check leaf color first with the LCC. Amounts copied from the transplanted protocol; confirm for direct seeding.', ['14-14-14' => 5]],
        ['fert2_ds', 'Fertilizer', 'Tillering: Urea 46-0-0', 'plant', 30, 35, 'ds', 5, 'PC timing (est.)', 'Check leaf color first with the LCC. Amounts copied from the transplanted protocol; confirm for direct seeding.', ['Urea 46-0-0' => 2.5]],
        ['fert3_ds', 'Fertilizer', 'Panicle initiation: Urea 46-0-0 and 0-0-60. Last fertilizer', 'pi', -7, 7, 'ds', 5, 'PC timing (amounts est.)', 'Check leaf color first with the LCC.', ['Urea 46-0-0' => 2, '0-0-60' => 1]],
        // Water and weeds
        ['water_tp', 'Water', 'From early tillering, keep 3–5 cm water (dry season: AWD if water is scarce)', 'plant', 14, 20, 'tp', 6, 'PC'],
        ['water_ds', 'Water', 'Keep the soil saturated until 14 DAS, then hold 3–5 cm water', 'plant', 14, 16, 'ds', 6, 'PC'],
        ['weeds', 'Crop care', 'Weed control (hand weeding or herbicide) before the canopy closes', 'plant', 0, 45, 'both', 7, 'PC'],
        ['water_flower', 'Water', 'Flowering: deepen water to 5–7 cm; avoid any drought now', 'flower', -3, 7, 'both', 6, 'PC'],
        ['grainpests', 'Crop care', 'Watch for rice bug, birds and rats during milk to dough', 'flower', 7, 25, 'both', 7, 'PC'],
        ['panicles', 'Crop care', 'Count panicles per m² at dough stage (Key Check 5) and note any water stress (Key Check 6)', 'flower', 17, 22, 'both', 5, 'PC'],
        // Harvest and postharvest
        ['drain', 'Harvest', $wet ? 'Drain the field about 2 weeks before harvest (wet season)' : 'Drain the field about 1 week before harvest (dry season)', 'harvest', $wet ? -14 : -9, $wet ? -10 : -6, 'both', 6, 'PC'],
        ['cut', 'Harvest', 'Harvest when 85–90% of grains are golden yellow (manual) or 90–95% (combine)', 'harvest', -3, 3, 'both', 8, 'PC'],
        ['thresh', 'Harvest', $wet ? 'Thresh within 1 day of cutting (wet season)' : 'Thresh within 2 days of cutting (dry season)', 'harvest', 0, $wet ? 4 : 5, 'both', 8, 'PC'],
        ['dry', 'Postharvest', 'Dry within 12–24 hours to 12–14% moisture; stir sun-dried grain every 30 minutes', 'harvest', 1, 5, 'both', 9, 'PC'],
        ['store', 'Postharvest', 'Store clean grain at 12–14% moisture; piles 6–7 bags high, 1 m from walls', 'harvest', 3, 10, 'both', 9, 'PC'],
    ];
    // Weekly pest scouting (Key Check 7), from 7 days after planting until 2 weeks before harvest.
    $a = crop_anchors($c);
    if ($a) {
        $harvestFromPlant = (int)round((strtotime($a['harvest']) - strtotime($a['plant'])) / 86400);
        for ($d = 7, $w = 1; $d <= $harvestFromPlant - 14; $d += 7, $w++) {
            $t[] = ["scout_$w", 'Scouting', "Week $w pest and disease scouting (early morning or about 5 PM)", 'plant', $d, $d + 2, 'both', 7, 'PC'];
        }
    }
    return $t;
}

/** Build the task rows (without ids) for a crop. */
function build_tasks(array $c): array {
    $a = crop_anchors($c);
    if (!$a) return [];
    $area = (float)$c['area_ha'];
    $rows = [];
    foreach (task_templates($c) as $i => $t) {
        [$code, $stage, $title, $anchor, $from, $to, $method, $kc, $source] = $t;
        $details = $t[9] ?? null; $rates = $t[10] ?? [];
        if ($method === 'tp' && !$a['tp']) continue;
        if ($method === 'ds' && $a['tp']) continue;
        if ($rates) {
            $parts = [];
            foreach ($rates as $prod => $bags) {
                $parts[] = $prod . ': ' . rtrim(rtrim(number_format($bags, 2), '0'), '.') . ' bags/ha × ' . rtrim(rtrim(number_format($area, 2), '0'), '.') . ' ha = ' . rtrim(rtrim(number_format($bags * $area, 2), '0'), '.') . ' bags';
            }
            $details = implode('; ', $parts) . '. ' . ($details ?? '');
        }
        $rows[] = [
            'code' => $code, 'stage' => $stage, 'title' => $title, 'details' => $details, 'key_check' => $kc, 'source' => $source,
            'due_start' => ($a['add'])($a[$anchor], $from), 'due_end' => ($a['add'])($a[$anchor], $to), 'sort' => $i,
        ];
    }
    return $rows;
}

/**
 * Create or refresh a crop's calendar. Tasks already done or skipped stay as they are;
 * pending generated tasks are rebuilt from the current dates. Your own tasks are never touched.
 */
function sync_tasks(int $cycleId): int {
    $c = get_cycle($cycleId);
    if (!$c) return 0;
    $keep = array_column(all("SELECT code FROM cycle_tasks WHERE cycle_id = ? AND code IS NOT NULL AND status <> 'pending'", [$cycleId]), 'code');
    q("DELETE FROM cycle_tasks WHERE cycle_id = ? AND code IS NOT NULL AND status = 'pending'", [$cycleId]);
    $n = 0;
    foreach (build_tasks($c) as $r) {
        if (in_array($r['code'], $keep, true)) continue;
        q('INSERT INTO cycle_tasks (cycle_id, code, stage, title, details, key_check, source, due_start, due_end, sort)
           VALUES (?,?,?,?,?,?,?,?,?,?)', [$cycleId, $r['code'], $r['stage'], $r['title'], $r['details'], $r['key_check'], $r['source'], $r['due_start'], $r['due_end'], $r['sort']]);
        $n++;
    }
    return $n;
}

/** Pending tasks of current crops: overdue (up to 14 days) or starting within $days days. */
function due_tasks(int $days = 7, ?int $cycleId = null): array {
    $sql = "SELECT t.*, " . crop_col() . ", c.season, c.year, p.name AS parcel_name, c.variety FROM cycle_tasks t
        JOIN crop_cycles c ON c.id = t.cycle_id JOIN parcels p ON p.id = c.parcel_id JOIN farms f ON f.id = p.farm_id
        WHERE f.user_id = ? AND t.status = 'pending' AND c.status <> 'Closed' AND t.due_start <= ? AND t.due_end >= ? " . ($cycleId ? 'AND t.cycle_id = ? ' : '') .
        'ORDER BY t.due_end, t.due_start, t.sort';
    // Tasks overdue by more than 14 days stay on the crop's calendar but drop off reminders.
    $params = [uid(), date('Y-m-d', strtotime("+$days days")), date('Y-m-d', strtotime('-14 days'))];
    if ($cycleId) $params[] = $cycleId;
    return all($sql, $params);
}

function task_state(array $t): string {
    if ($t['status'] !== 'pending') return $t['status'];
    $today = date('Y-m-d');
    if ($t['due_end'] < $today) return 'overdue';
    if ($t['due_start'] <= $today) return 'now';
    return 'upcoming';
}

function due_text(array $t): string {
    $s = $t['due_start']; $e = $t['due_end'];
    $f = fn($d) => date('M j', strtotime($d));
    return $s === $e ? $f($s) : $f($s) . ' – ' . $f($e);
}
