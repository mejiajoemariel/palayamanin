<?php
declare(strict_types=1);

/*
 * Yellow corn for feeds. Everything here applies only to crops whose crop is 'corn'; palay keeps its own rules.
 *
 * Sources:
 *  DA = Department of Agriculture Region 02 (Cagayan Valley) Corn Technoguide.
 *  FGM = BSWM Fertilizer Guide Map for corn (bags for soil that needs 120-60-60).
 *  Seed companies: Syngenta Philippines (NK) and Bayer Philippines (Dekalb) product pages, read December 2026.
 *  Fall armyworm limits: ICAR Indian Institute of Maize Research, because the DA guides give no number.
 *  Corn borer egg count and Trichogramma: DA Bicol.
 * '(est.)' marks app estimates.
 *
 * Silking date: DA puts maturity (black layer) 40 to 45 days after silking, and grain dries for about a week more before harvest.
 * So silking is taken as maturity minus 52 days after planting (est.).
 */
const CROPS = ['palay' => 'Palay', 'corn' => 'Corn'];
const CORN_METHODS = ['Planted by hand', 'Planted by machine', 'No-till (hand or machine)'];
const CORN_MATURITY = 110;
const CORN_SILK_BEFORE = 52;

// name => [company, maturity from, to (days after planting), plants per ha from, to, spacing or null]
const CORN_HYBRIDS = [
    'NK6130 BGT' => ['Syngenta', 110, 115, 70000, 80000, null],
    'NK6410' => ['Syngenta', 100, 105, 71428, 71428, null],
    'NK6410 VIP' => ['Syngenta', 100, 105, 71428, 71428, null],
    'NK6414' => ['Syngenta', 105, 110, 83333, 83333, '60 × 20 cm'],
    'NK6505' => ['Syngenta', 110, 120, 71428, 71428, null],
    'NK8840' => ['Syngenta', 115, 120, 71428, 71428, '70 × 20 cm'],
    'NK8840 VIP' => ['Syngenta', 115, 120, 71428, 71428, null],
    'DK 6919S' => ['Dekalb', 110, 115, 70000, 80000, '60 or 65 × 20 cm'],
    'DK 8131S' => ['Dekalb', 110, 110, 70000, 70000, '70 × 20 cm'],
    'DK 8282S' => ['Dekalb', 110, 110, 83000, 90000, '60 × 18 to 20 cm'],
    'DK 8899S' => ['Dekalb', 105, 110, 70000, 80000, '60 or 70 × 20 cm'],
    'DK 9118S' => ['Dekalb', 120, 120, 80000, 90000, null],
    'DK 9244S' => ['Dekalb', 115, 120, 70000, 70000, '70 × 20 cm'],
    'DK 9251S' => ['Dekalb', 115, 120, 70000, 70000, '70 × 20 cm'],
];

function is_corn(array $c): bool { return ($c['crop'] ?? 'palay') === 'corn'; }
function crop_key(array $c): string { return is_corn($c) ? 'corn' : 'palay'; }
/** "palay" or "corn", for sentences. */
function grain(array $c): string { return crop_key($c); }
function crop_methods(array $c): array { return is_corn($c) ? CORN_METHODS : METHODS; }
/** SQL for the crop column in hand-written queries (alias c). Works even if the column could not be added. */
function crop_col(): string { return has_corn() ? 'c.crop' : "'palay' AS crop"; }
/** Small "Corn" or "Palay" label. */
function crop_chip(array $c): string { return '<span class="chip crop-' . crop_key($c) . '">' . CROPS[crop_key($c)] . '</span>'; }

/** Known hybrid behind a typed variety ("nk 6414", "DK8282S"), or null. */
function corn_hybrid(?string $variety): ?array {
    $flat = fn(string $s) => preg_replace('/[^A-Z0-9]/', '', strtoupper($s));
    $v = preg_replace('/^(SYNGENTA|DEKALB)/', '', $flat((string)$variety));
    if ($v === '') return null;
    foreach (CORN_HYBRIDS as $name => $x) {
        $n = $flat($name);
        if ($v === $n || $v === rtrim($n, 'S') || $v . 'BGT' === $n) return ['name' => $name, 'company' => $x[0], 'from' => $x[1], 'to' => $x[2], 'days' => (int)ceil(($x[1] + $x[2]) / 2), 'pop' => $x[3], 'pop_to' => $x[4], 'spacing' => $x[5]];
    }
    return null;
}
/** Plants per hectare to aim for: [from, to, where it comes from]. */
function corn_population(array $c): array {
    $x = corn_hybrid($c['variety'] ?? null);
    return $x ? [$x['pop'], $x['pop_to'], $x['name']] : [70000, 75000, 'usual for hybrids'];
}
function corn_population_text(array $c): string {
    [$a, $b, $why] = corn_population($c);
    return number_format($a) . ($b > $a ? ' to ' . number_format($b) : '') . " plants per ha ($why)";
}

/* ---------- Checklist ---------- */
// Same shape and numbering idea as the 9 PalayCheck Key Checks, so seasons of both crops read alike. 7 is always pests.
const CORN_CHECKS = [
    1 => ['Soil tested, and limed if sour', 'Soil pH 5.5 to 7.0. DA advises lime when it is below 5.4.', 'Before land preparation. A soil test stays valid for about 3 years.', 'Soil pH and test date'],
    2 => ['Used good hybrid seed and planted with the area', 'Certified hybrid suited to the area, planted at about the same time as neighbors. Region 2: April to June for the wet season, October to December for the dry season.', 'At buying and planting.', 'Hybrid; planting date'],
    3 => ['Well-prepared field with drainage', 'Loose soil without big clods, straight furrows, and canals so water does not stand.', 'Right after furrowing.', 'Problem spots seen'],
    4 => ['Enough plants', 'Plants per hectare your hybrid needs, usually 70,000 or more. The app counts 90% of that as enough (est.).', 'At 10 to 14 days after planting: count plants on 10 m² in 3 spots.', 'Plants per ha'],
    5 => ['Right fertilizer at the right time', 'All phosphorus and potassium and half the nitrogen at planting. The other half at about 4 weeks or knee height.', 'After the second application.', 'Bags used; dates'],
    6 => ['No drought or standing water', 'Moist soil from 2 weeks before silking to grain filling, and no water standing around the plants.', 'Look for rolled leaves in the morning, or yellow plants in wet spots.', 'Stress seen (when, how long)'],
    7 => ['Weeds and pests kept low', 'Weed-free for the first 30 days. Fall armyworm, corn borer and diseases below the limits.', 'Scout every week from emergence.', 'Pests found and level'],
    8 => ['Harvested at the right time', 'Husks dry and black layer visible at the kernel tip. Grain is at 30 to 40% moisture when it matures, and about 20 to 25% a week later.', 'From about 100 days after planting.', 'Moisture at harvest %'],
    9 => ['Dried, shelled and stored properly', 'Ears dried to 18 to 20% before shelling, then grain dried to 14% or less. Feed limit for aflatoxin is 50 ppb.', 'Right after harvest.', 'Final moisture %'],
];
function key_checks(array $c): array { return is_corn($c) ? CORN_CHECKS : KEY_CHECKS; }
function key_check_name(array $c): string { return is_corn($c) ? 'Corn check' : 'Key Check'; }
function key_check_tag(array $c, int $n): string { return (is_corn($c) ? 'Check ' : 'KC') . $n; }

/* ---------- Calendar ---------- */
function corn_anchors(array $c): ?array {
    if (empty($c['planting_date'])) return null;
    $m = (int)($c['maturity_days'] ?: (corn_hybrid($c['variety'] ?? null)['days'] ?? CORN_MATURITY));
    $add = fn(string $d, int $n) => date('Y-m-d', strtotime($d . ($n >= 0 ? " +$n" : " $n") . ' days'));
    $silk = $add($c['planting_date'], $m - CORN_SILK_BEFORE);
    // 'pi' and 'flower' keep the names the palay code uses; for corn they are knee height and silking.
    return ['tp' => false, 'sow' => $c['planting_date'], 'plant' => $c['planting_date'], 'maturity' => $m, 'maturity_assumed' => empty($c['maturity_days']), 'sow_estimated' => false,
        'pi' => $add($c['planting_date'], 25), 'flower' => $silk, 'silk' => $silk, 'harvest' => $add($c['planting_date'], $m), 'add' => $add];
}

/** [name, from, to (days after planting), phase, what you see] */
function corn_stage_rows(int $m): array {
    $s = $m - CORN_SILK_BEFORE;
    return [
        ['Emergence', 0, 6, 'Vegetative', 'Shoots break through the soil, usually in about a week.'],
        ['Seedling', 7, 20, 'Vegetative', 'First 2 to 5 leaves. Weeds hurt the crop most from here to day 30.'],
        ['Knee-high', 21, $s - 19, 'Vegetative', '6 or more leaf collars; the stalk starts to stretch fast.'],
        ['Late whorl', $s - 18, $s - 5, 'Vegetative', 'Tall plant with a deep whorl. Ear size is being set, so water matters.'],
        ['Tasseling', $s - 4, $s - 1, 'Reproductive', 'The tassel comes out and pollen starts to fall.'],
        ['Silking', $s, $s + 6, 'Reproductive', 'Silks come out of the husk. Drought now costs the most yield.'],
        ['Blister and milk', $s + 7, $s + 23, 'Reproductive', 'Kernels fill with clear, then milky liquid.'],
        ['Dough and dent', $s + 24, $s + 42, 'Ripening', 'Kernels turn soft, then hard, with a dent on top.'],
        ['Mature, drying down', $s + 43, $m, 'Ripening', 'Husks dry and a black layer shows at the kernel tip.'],
    ];
}

/** Same fields as task_templates(). Rates are bags per hectare. */
function corn_task_templates(array $c): array {
    $spacing = corn_hybrid($c['variety'] ?? null)['spacing'] ?? null;
    $aim = corn_population_text($c);
    $rate = 'For soil low in nutrients (120-60-60 kg per ha). A soil test can lower this a lot.';
    $t = [
        ['c_soil', 'Pre-planting', 'Test the soil if the last test is over 3 years old; lime if pH is below 5.4', 'plant', -45, -30, 'both', 1, 'DA'],
        ['c_seed', 'Pre-planting', 'Buy certified hybrid seed suited to your area', 'plant', -21, -3, 'both', 2, 'DA', 'About 22 to 24 kg per ha, or the bags per hectare your seed dealer gives. Keep the bag tag.'],
        ['c_plow', 'Land preparation', 'Plow the field and clear old stalks and weeds', 'plant', -21, -14, 'both', 3, 'DA (days est.)'],
        ['c_harrow', 'Land preparation', 'Harrow until the soil is loose. At the last harrowing, spread about 10 bags of organic fertilizer per ha', 'plant', -13, -3, 'both', 3, 'DA (days est.)'],
        ['c_furrow', 'Land preparation', 'Make furrows' . ($spacing ? '' : ' about 70 cm apart') . ' and drainage canals', 'plant', -2, 0, 'both', 3, 'DA (days est.)', $spacing ? "Spacing for this hybrid: $spacing (furrows × hills)." : null],
        ['c_plant', 'Crop establishment', 'Plant 1 seed per hill, covered with about 3.5 cm of soil', 'plant', 0, 0, 'both', 2, 'DA and seed company', "Aim for $aim." . ($spacing ? " Spacing: $spacing." : ' Usual spacing: 70 × 20 cm.')],
        ['c_fert1', 'Fertilizer', 'First fertilizer at planting: 14-14-14, in a band 5 cm beside and 5 cm below the seed', 'plant', 0, 1, 'both', 5, 'BSWM guide map and DA', $rate, ['14-14-14' => 8.5]],
        ['c_preweed', 'Crop care', 'Pre-emergence herbicide on moist soil, if you use one', 'plant', 0, 3, 'both', 7, 'DA (days est.)', 'Do not disturb the soil surface afterward. Follow the label.'],
        ['c_rats', 'Crop care', 'If rats are a problem, set 10 bait stations per ha and visit them twice a week', 'plant', 0, 7, 'both', 7, 'DA'],
        ['c_count', 'Crop establishment', 'Count plants on 10 m² in 3 spots (Corn check 4)', 'plant', 10, 14, 'both', 4, 'App (est.)', "Aim for $aim. 10 m² is 14.3 m of one row at 70 cm, or 16.7 m at 60 cm."],
        ['c_offbar', 'Crop care', 'Off-bar (cultivate away from the row) if weeds are many', 'plant', 15, 20, 'both', 7, 'DA'],
        ['c_borer', 'Scouting', 'Look for corn borer eggs under the leaves of 100 plants', 'plant', 20, 25, 'both', 7, 'DA Bicol', '3 or more egg masses per 100 plants: ask DA for Trichogramma cards (50 to 70 per ha).'],
        ['c_fert2', 'Fertilizer', 'Second fertilizer at about 4 weeks or knee height: Urea 46-0-0, 4 to 5 cm from the plants, then hill up', 'plant', 25, 30, 'both', 5, 'BSWM guide map and DA', 'Apply when the soil is moist. ' . $rate . (($c['season'] ?? '') === 'Dry' ? ' Dry season without irrigation: DA says to put all fertilizer at planting instead.' : ''), ['Urea 46-0-0' => 2.75]],
        ['c_weeds', 'Crop care', 'Keep the field weed-free for the first 30 days', 'plant', 7, 30, 'both', 7, 'DA'],
        ['c_water', 'Water', 'Keep the soil moist through silking and grain filling. Irrigate if there is no rain, and drain standing water', 'flower', -14, 23, 'both', 6, 'DA'],
        ['c_black', 'Harvest', 'Check for the black layer: split kernels from the middle of a few ears', 'flower', 40, 45, 'both', 8, 'DA'],
        ['c_cut', 'Harvest', 'Harvest when husks are dry and grain is about 20 to 25% moisture, in good weather', 'harvest', -3, 5, 'both', 8, 'DA'],
        ['c_shell', 'Harvest', 'Dry the ears to 18 to 20% moisture, then shell. Shell only when you can dry right away', 'harvest', 0, 7, 'both', 9, 'DA'],
        ['c_dry', 'Postharvest', 'Dry the grain to 14% moisture or less. Do not delay: wet grain grows molds with aflatoxin', 'harvest', 1, 9, 'both', 9, 'DA'],
        ['c_store', 'Postharvest', 'Store clean, dry grain off the floor, and watch for weevils (bukbok)', 'harvest', 4, 14, 'both', 9, 'DA'],
    ];
    $a = corn_anchors($c);
    if ($a) for ($d = 7, $w = 1; $d <= $a['maturity'] - 14; $d += 7, $w++) {
        $t[] = ["scout_$w", 'Scouting', "Week $w pest and disease scouting: 10 plants in each of 5 spots", 'plant', $d, $d + 2, 'both', 7, 'ICAR maize guide'];
    }
    return $t;
}

/* ---------- Pests and diseases ---------- */
const CORN_PHASES = ['Planting to emergence', 'Seedling', 'Knee-high (mid whorl)', 'Late whorl', 'Tasseling', 'Silking', 'Blister and milk', 'Dough and dent', 'Mature, drying down'];
function phase_names(array $c): array { return is_corn($c) ? CORN_PHASES : PHASES; }
function corn_phase(array $c, string $date): ?int {
    $a = corn_anchors($c);
    if (!$a) return null;
    $d = days_between($a['plant'], $date);
    foreach (corn_stage_rows($a['maturity']) as $i => [, , $to]) if ($d <= $to) return $i;
    return 8;
}

const CORN_PROBLEMS = [
    // Pests
    'c_faw' => ['kind' => 'pest', 'name' => 'Fall armyworm', 'local' => 'harabas sa mais', 'phases' => [1, 2, 3, 4, 5],
        'signs' => 'Thin "window" patches on young leaves, then ragged holes, with wet brown droppings in the whorl. The worm has an upside-down Y on its head and four dark spots near the tail.',
        'limits' => ['plants' => [[[1, 2], 10], [[3], 20]]], 'limit_from' => 'India\'s maize institute (ICAR). DA gives no number',
        'no_limit' => 'No spraying advised once tassels are out: worms inside the ear are not reached.',
        'steps' => ['Scout every week. Pick and crush egg masses and small worms.', 'Keep the field clean of weeds and old stalks. Plant early and with your neighbors.', 'Release earwigs, or use Metarhizium. Ask your DA office.', 'If over the limit, spray while worms are small, early morning or late afternoon, into the whorl.', 'Change to an insecticide with a different action after 2 sprays.', 'Bt hybrids still need checking: some armyworms survive (est.).']],
    'c_borer' => ['kind' => 'pest', 'name' => 'Corn borer', 'local' => 'uod sa puno ng mais', 'phases' => [2, 3, 4, 5, 6],
        'signs' => 'Rows of small holes in the leaves, sawdust at holes in the stalk, clumped or broken tassels, stalks that snap. Eggs are laid under the leaves from about 20 days.',
        'limits' => ['eggs100' => [[[1, 2, 3], 2]]], 'limit_from' => 'DA Bicol: act at 3 to 4 egg masses per 100 plants', 'measures' => ['eggs100', 'plants'],
        'steps' => ['Release Trichogramma: 50 to 70 cards per ha while eggs are fresh, at 20 to 25 days.', 'Release earwigs: 10,000 per ha at 25 to 35 days, repeated every 10 days.', 'If the hybrid is not Bt: detassel 3 of every 4 rows before pollen falls.', 'Insecticide only before worms enter the stalk.', 'Next season: Bt hybrid, plant with your neighbors, and clear old stalks.']],
    'c_earworm' => ['kind' => 'pest', 'name' => 'Corn earworm', 'local' => 'uod sa busal', 'phases' => [5, 6, 7], 'measures' => ['ears'],
        'signs' => 'Worms and wet droppings at the tip of the ear; eaten silks and kernels.',
        'steps' => ['Do not plant near tomato, tobacco or cotton.', 'Protect earwigs and Trichogramma.', 'Spraying works only at silking, before worms go inside the ear.']],
    'c_cutworm' => ['kind' => 'pest', 'name' => 'Common cutworm and armyworm', 'local' => '', 'phases' => [0, 1, 2], 'measures' => ['plants'],
        'signs' => 'Seedlings cut at the base at night; ragged leaves.',
        'steps' => ['Clear weeds and old stalks.', 'Hand-pick at night or dig around cut plants.', 'Replant gaps early.']],
    'c_maggot' => ['kind' => 'pest', 'name' => 'Seedling maggot', 'local' => '', 'phases' => [0, 1], 'measures' => ['plants'],
        'signs' => 'The central leaf wilts and dies; seedlings die or stay small.', 'steps' => ['Avoid late planting.', 'Keep the field clean.', 'Next season: treated seed (est.).']],
    'c_grub' => ['kind' => 'pest', 'name' => 'White grub', 'local' => 'uok', 'phases' => [0, 1, 2, 3], 'measures' => ['plants'],
        'signs' => 'Wilted plants that pull out easily; roots eaten; fat white C-shaped grubs in the soil.', 'steps' => ['Pick grubs while plowing.', 'Plow and harrow well before the next planting.']],
    'c_aphid' => ['kind' => 'pest', 'name' => 'Corn aphid', 'local' => 'dapulak', 'phases' => [2, 3, 4, 5], 'measures' => ['plants'],
        'signs' => 'Groups of small blue-green insects on the tassel and top leaves; sticky leaves with black mold.', 'steps' => ['Protect lady beetles and hover flies: they usually control aphids.', 'Do not spray early.']],
    'c_hopper' => ['kind' => 'pest', 'name' => 'Corn planthopper', 'local' => 'ngusong kabayo', 'phases' => [1, 2, 3, 4, 5], 'measures' => ['plants'],
        'signs' => 'Many small hoppers in the whorl and under the leaves; yellowing, stunting, sooty mold.', 'steps' => ['Count every week. Plant with your neighbors.', 'Protect natural enemies.', 'Systemic insecticide only if numbers keep rising.']],
    'c_rats' => ['kind' => 'pest', 'name' => 'Rats', 'local' => 'daga', 'phases' => [0, 1, 5, 6, 7, 8], 'measures' => ['plants', 'ears'],
        'signs' => 'Seeds dug up; stalks cut or ears gnawed; burrows on field edges.', 'steps' => ['Work with your neighbors and keep field edges clean.', '10 bait stations per ha from planting, visited twice a week. Use chronic (slow) baits.', 'Wear gloves, and keep bait away from children and animals.']],
    'c_weevil' => ['kind' => 'pest', 'name' => 'Corn weevil in storage', 'local' => 'bukbok', 'phases' => [8], 'measures' => ['field'],
        'signs' => 'Round holes in stored kernels, dust, small brown snouted beetles.', 'steps' => ['Dry to 14% or less before storing.', 'Clean the storage and remove old grain first.', 'Use airtight (hermetic) bags if storing long.']],
    'c_other_pest' => ['kind' => 'pest', 'name' => 'Other pest, or not sure', 'local' => '', 'phases' => [], 'signs' => '', 'measures' => ['plants', 'leaves', 'ears', 'field'],
        'steps' => ['Take clear photos: the insect, the damaged part and the whole patch.', 'Show them to your Municipal Agriculturist before you spray.']],
    // Diseases
    'c_downy' => ['kind' => 'disease', 'name' => 'Downy mildew', 'local' => '', 'phases' => [1, 2, 3], 'measures' => ['plants'],
        'signs' => 'White to yellow stripes from the base of the leaf, whitish down in the early morning, stunted plants, poor tassels and ears.', 'favors' => 'High humidity; sugarcane, sorghum or talahib nearby.',
        'steps' => ['Pull out and bury infected plants early.', 'No spray cures infected plants (est.).', 'Next season: resistant hybrid, seed treated with metalaxyl, early planting with your neighbors.']],
    'c_blsb' => ['kind' => 'disease', 'name' => 'Banded leaf and sheath blight', 'local' => '', 'phases' => [3, 4, 5, 6, 7], 'measures' => ['plants'],
        'signs' => 'Gray-brown bands on lower sheaths and leaves, climbing to the ear; small dark round bodies on dead tissue.', 'favors' => 'Hot, humid weather, close spacing, too much nitrogen (est.).',
        'steps' => ['Remove infected lower leaves and sheaths, and bury or burn them.', 'Follow the nitrogen rate and the right spacing.', 'Next season: tolerant hybrid, plow deep.']],
    'c_leafblight' => ['kind' => 'disease', 'name' => 'Leaf blights and leaf spots', 'local' => '', 'phases' => [2, 3, 4, 5, 6, 7], 'measures' => ['leaves', 'plants'],
        'signs' => 'Long cigar-shaped lesions (northern), small tan spots with yellow edges (southern), or narrow gray blocks between veins (gray leaf spot). Starts on lower leaves.', 'favors' => 'Wet leaves, old corn stubble.',
        'steps' => ['Do not work in the field when plants are wet.', 'Remove badly infected plants.', 'Next season: tolerant hybrid, crop rotation, right spacing.']],
    'c_rust' => ['kind' => 'disease', 'name' => 'Leaf rust', 'local' => 'kalawang', 'phases' => [3, 4, 5, 6, 7], 'measures' => ['leaves'],
        'signs' => 'Small raised orange-brown blisters on both sides of the leaf that leave rusty powder on the fingers.',
        'steps' => ['Late rust on a nearly mature crop needs nothing (est.).', 'DA advises fungicide mainly for seed production.', 'Next season: resistant hybrid.']],
    'c_stalkrot' => ['kind' => 'disease', 'name' => 'Stalk rot', 'local' => '', 'phases' => [4, 5, 6, 7, 8], 'measures' => ['plants'],
        'signs' => 'Plants die suddenly; the lower stalk is soft and discolored inside, foul-smelling if bacterial; plants fall over.', 'favors' => 'Standing water, root and stalk injury, unbalanced fertilizer.',
        'steps' => ['Drain the field.', 'Harvest affected parts early, before plants fall.', 'Control borers.', 'Next season: tolerant hybrid, balanced fertilizer, right spacing.']],
    'c_earrot' => ['kind' => 'disease', 'name' => 'Ear rot and molds', 'local' => 'amag', 'phases' => [6, 7, 8], 'measures' => ['ears'],
        'signs' => 'White, pink, gray or green mold on kernels and husks. Green or yellow-green mold can mean aflatoxin.', 'favors' => 'Rain near harvest, insect damage, slow drying.',
        'steps' => ['Keep moldy ears apart. Do not mix them with good grain or feed them to animals.', 'Harvest on time and dry right away to 14% or less.', 'Feed limit for aflatoxin is 50 ppb: ask your buyer for a test.']],
    'c_smut' => ['kind' => 'disease', 'name' => 'Common smut', 'local' => '', 'phases' => [3, 4, 5, 6, 7], 'measures' => ['plants'],
        'signs' => 'White to gray swellings on ears, tassels or stalks that burst into black powder.', 'steps' => ['Remove and bury swellings before they burst.', 'Avoid wounding plants.', 'Balance the fertilizer. Next season: resistant hybrid.']],
    'c_mosaic' => ['kind' => 'disease', 'name' => 'Mosaic virus', 'local' => '', 'phases' => [1, 2, 3], 'measures' => ['plants'],
        'signs' => 'Light and dark green streaks or mottling on young leaves; short plants.', 'steps' => ['Pull out infected plants early.', 'No spray cures a virus.', 'Next season: resistant hybrid, early planting.']],
    'c_other_disease' => ['kind' => 'disease', 'name' => 'Other disease, or not sure', 'local' => '', 'phases' => [], 'signs' => '', 'measures' => ['plants', 'leaves', 'field'],
        'steps' => ['Take clear photos: one leaf up close, one whole plant, and the whole patch.', 'Show them to your Municipal Agriculturist before you spray.']],
    // Nutrient problems
    'c_n' => ['kind' => 'nutrient', 'name' => 'Nitrogen deficiency', 'local' => '', 'phases' => [2, 3, 4], 'signs' => 'Old leaves first: pale, then yellow from the tip along the midrib in a V. Thin stalks, small ears with empty tips.',
        'steps' => ['Give the second urea on time, on moist soil.', 'DA allows 1 to 2 extra bags of urea per ha if it shows before tasseling.']],
    'c_p' => ['kind' => 'nutrient', 'name' => 'Phosphorus deficiency', 'local' => '', 'phases' => [1, 2], 'signs' => 'Purple tips and edges on young plants, slow growth, later crooked ears with uneven rows.',
        'steps' => ['Little can be done this season: phosphorus works at planting.', 'Next season: full phosphorus in the planting band, and check soil pH.']],
    'c_k' => ['kind' => 'nutrient', 'name' => 'Potassium deficiency', 'local' => '', 'phases' => [2, 3, 4, 5], 'signs' => 'Old leaves first: yellow, then brown edges. Short plants, weak stalks, pointed ears with light kernels.',
        'steps' => ['Add 0-0-60 with the second fertilizer if a soil test shows it is low.', 'Next season: all potassium at planting.']],
    'c_zn' => ['kind' => 'nutrient', 'name' => 'Zinc deficiency', 'local' => '', 'phases' => [1, 2], 'signs' => 'Young leaves first: wide white to pale yellow bands on the lower half of the leaf.',
        'steps' => ['Zinc spray on the leaves can help young plants (est.).', 'Next season: zinc sulfate before planting if a soil test shows it is low.']],
    'c_s' => ['kind' => 'nutrient', 'name' => 'Sulfur deficiency', 'local' => '', 'phases' => [1, 2, 3], 'signs' => 'Young leaves evenly pale yellow, without dead edges.', 'steps' => ['Use ammonium sulfate (21-0-0) for part of the nitrogen (est.).']],
    'c_mg' => ['kind' => 'nutrient', 'name' => 'Magnesium deficiency', 'local' => '', 'phases' => [2, 3, 4], 'signs' => 'Old leaves yellow between green veins, then rust-brown.', 'steps' => ['Common on sour soil: test the pH.', 'Next season: dolomitic lime if pH is low (est.).']],
    'c_other_nutrient' => ['kind' => 'nutrient', 'name' => 'Other leaf problem, or not sure', 'local' => '', 'phases' => [], 'signs' => '', 'measures' => ['field'],
        'steps' => ['Note which leaves are hit first. Old leaves point to nitrogen, potassium or magnesium. Young leaves point to zinc, sulfur or iron.', 'Dry, rolled leaves in the morning mean the crop lacks water.', 'Ask your Municipal Agriculturist about a soil test.']],
    // Weeds
    'c_weeds' => ['kind' => 'weed', 'name' => 'Weeds', 'local' => 'damo', 'phases' => [0, 1, 2], 'measures' => ['weeds'], 'no_limit' => 'Keep the field weed-free for the first 30 days (DA). After that the crop shades most weeds.',
        'signs' => 'Grasses, sedges and broadleaves competing with the crop. The first 30 days matter most.',
        'steps' => ['Off-bar at 15 to 20 days, and hill up at 21 to 30 days.', 'Spot-weed by hand.', 'Herbicide must match the hybrid. Glyphosate over the crop kills corn that is not glyphosate-tolerant: check the seed bag.']],
];
const ALL_PROBLEMS = PROBLEMS + CORN_PROBLEMS;
function problems_for(array $c): array { return is_corn($c) ? CORN_PROBLEMS : PROBLEMS; }
function is_corn_problem(?string $code): bool { return isset(CORN_PROBLEMS[$code ?? '']); }

// Same shape as PRODUCTS. The price of Prevathon is the FPA price in PRODUCTS, scaled to the corn dose.
const CORN_PRODUCTS = [
    ['Prevathon 5SC (chlorantraniliprole)', 'Insecticide', ['c_faw'], '600 ml per ha (40 to 50 ml per 16 L tank)', 2090, 2160, 7, 'Corn label: at most 2 sprays in a row, 10 days apart, then change to another insecticide type.'],
    ['Prevathon 5SC, corn borer dose', 'Insecticide', ['c_borer', 'c_earworm'], '450 ml per ha (25 to 30 ml per 16 L tank)', 1570, 1620, 7, 'Corn label: at most 2 sprays in a row, 10 days apart, then change to another insecticide type.'],
    ['Exalt (spinetoram)', 'Insecticide', ['c_faw'], 'see label', null, null, null, 'Corteva lists it for fall armyworm in corn. No price found.'],
    ['Hedonal (2,4-D amine)', 'Herbicide', ['c_weeds'], 'see label', null, null, null, 'Broadleaf weeds only. The label gives the safe crop age for corn.'],
];
function products_for(bool $corn): array { return $corn ? CORN_PRODUCTS : PRODUCTS; }

/* ---------- Monitoring ---------- */
// key => [label, unit, lowest, highest accepted, how to measure, short label for the table]
const CORN_GROWTH = [
    'height_cm' => ['Plant height', 'cm', 0, 400, 'From the soil to the top of the plant.'],
    'leaves' => ['Leaf collars', 'per plant', 0, 30, 'Count leaves with a visible collar where the leaf meets the stalk.'],
    'density' => ['Plants on 10 m²', 'on 10 m²', 0, 300, ''],
    'ears' => ['Good ears on 10 m²', 'on 10 m²', 0, 400, 'Same row length, near harvest.'],
    'black_pct' => ['Kernels with black layer', '%', 0, 100, 'Split 10 kernels from the middle of the ear.'],
    'grain_moisture' => ['Grain moisture', '%', 5, 60, 'With a moisture meter, or ask your buyer.'],
];
const CORN_CHARTS = ['height_cm', 'leaves', 'density', 'grain_moisture'];
function growth_items(array $c): array { return is_corn($c) ? CORN_GROWTH : GROWTH; }
function growth_charts(array $c): array { return is_corn($c) ? CORN_CHARTS : GROWTH_CHARTS; }
/** Key Check a measure can be copied to. */
function growth_check_no(array $c, string $key): ?int { return (is_corn($c) ? ['density' => 4, 'black_pct' => 8, 'grain_moisture' => 9] : ['density' => 4, 'panicles' => 5])[$key] ?? null; }

function corn_growth_targets(array $c, string $key, ?float $height): array {
    $g = growth_days($c);
    if (!$g) return [];
    return match ($key) {
        'height_cm' => array_values(array_filter([[24, 30, 30, 48, 'knee height, 30 to 48', false], $height ? [$g['fl'], $g['hv'], $height * .9, $height * 1.1, 'within 10% of ' . short_num($height) . ' cm', true] : null])),
        'leaves' => [[24, 37, 6, 8, '6 to 8 when you give urea', true]],
        'density' => [[10, $g['hv'], corn_population($c)[0] / 1000 * .9, null, 'at least ' . short_num(round(corn_population($c)[0] / 1000 * .9)), true]],
        'grain_moisture' => [[$g['hv'] - 7, $g['hv'], 20, 25, '20 to 25 at harvest', false], [$g['hv'], $g['hv'] + 14, null, 14, '14 or less to store', false]],
        default => [],
    };
}

function corn_growth_judge(array $c, string $key, float $v, string $date, ?float $height): array {
    $g = growth_days($c);
    if (!$g) return ['info', 'Add the planting date to compare with the target.'];
    $d = days_between($c['planting_date'], $date);
    $pop = corn_population($c)[0];
    $perHa = number_format(round($v * 1000));
    switch ($key) {
        case 'height_cm':
            if ($d < 24) return ['info', 'Compared from about 4 weeks after planting.'];
            if ($d <= 30) return $v < 30 ? ['low', 'Under knee height (30 to 48 cm) at 4 weeks. Check for yellow leaves, dry soil or weeds.'] : ['ok', 'Knee height or more: time for the second fertilizer.'];
            if ($d < $g['fl'] || !$height) return ['info', $height ? 'Still growing. Compared at silking, around ' . $g['fl'] . ' DAP.' : 'Add the height from your seed company to compare after silking.'];
            $t = short_num(round($height * .9)) . ' to ' . short_num(round($height * 1.1)) . ' cm (est.)';
            return $v < $height * .9 ? ['low', "Shorter than $t."] : ($v > $height * 1.1 ? ['high', "Taller than $t. Watch for lodging."] : ['ok', "Within $t."]);
        case 'leaves':
            if ($d > $g['fl']) return ['info', 'Leaf count matters only before tasseling.'];
            if ($v < 6) return $d > 37 ? ['low', 'Usually 6 collars or more by now (est.). Check nitrogen, water and weeds.'] : ['info', 'Second fertilizer is due at about 6 collars.'];
            return $v <= 8 ? ['ok', 'Give the second fertilizer now if you have not yet.'] : ['ok', 'Past the time for the second fertilizer (8 collars).'];
        case 'density':
            if ($v >= $pop / 1000 * .9) return ['ok', "About $perHa plants per ha. Aim: " . corn_population_text($c) . '.'];
            return ['low', "About $perHa plants per ha, less than 90% of the aim: " . corn_population_text($c) . ($d <= 10 ? '. Replant gaps now.' : '. Too late to replant evenly; note the cause for next season.')];
        case 'ears':
            return $v >= $pop / 1000 * .9 ? ['ok', "About $perHa ears per ha, close to one good ear per plant."] : ['low', "About $perHa ears per ha, under one good ear per plant (est.). Compare with your plant count."];
        case 'black_pct':
            return $v >= 75 ? ['ok', 'Mature. Let the grain dry down, then harvest in good weather.'] : ['info', 'Not mature yet. Check again in a few days.'];
        case 'grain_moisture':
            if ($v <= 14) return ['ok', 'Dry enough to store and for feed mills (14% or less).'];
            if ($v <= 18) return ['info', 'Traders buy at 14 to 18%. Dry to 14% before storing.'];
            if ($v <= 20) return ['ok', 'Right for shelling (18 to 20%). Then dry to 14%.'];
            if ($v <= 25) return ['ok', 'Ready to harvest (about 20 to 25%). Dry the ears to 18 to 20% before shelling.'];
            return ['info', 'Still wet. DA expects about 20 to 25% a week after the black layer.'];
    }
    return ['info', ''];
}
function corn_growth_key_check(array $c, string $key, float $v, string $date): ?array {
    if ($key === 'density') return [4, corn_growth_judge($c, $key, $v, $date, null)[0] === 'ok' ? 'met' : 'not_met', number_format(round($v * 1000)) . ' plants per ha'];
    if ($key === 'black_pct') return [8, null, short_num($v) . '% of kernels with black layer'];
    if ($key === 'grain_moisture') return [9, $v <= 14 ? 'met' : null, short_num($v) . '% moisture'];
    return null;
}

/** Weight the grain will have once dried to 14% moisture. */
function kg_at_14(float $kg, ?float $moisture): ?float { return $moisture === null || $moisture <= 14 || $moisture >= 100 ? null : $kg * (100 - $moisture) / 86; }
