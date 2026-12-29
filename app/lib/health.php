<?php
declare(strict_types=1);

/*
 * Pests, diseases, deficiencies and weeds (Phase 3).
 * Limits ("act when") are the PalayCheck 2022 action thresholds, Tables 1 to 3. Signs and steps are from PhilRice's field guides
 * "Harmful and useful organisms in Philippine rice fields" (2021) and "Major disorders of the rice plant".
 * 'est' marks general IRRI guidance that is not in those PhilRice guides.
 *
 * Crop phases used by the limits: 0 seedbed, 1 early tillering, 2 mid-tillering, 3 maximum tillering, 4 panicle initiation to booting,
 * 5 flowering, 6 milk, 7 grain filling (dough), 8 mature.
 * limits: measure => [[phases, limit, extra condition], ...]. Over the limit means MORE than it.
 */
const PHASES = ['Seedbed', 'Early tillering', 'Mid-tillering', 'Maximum tillering', 'Panicle initiation to booting', 'Flowering', 'Milk', 'Grain filling', 'Mature'];
const KINDS = ['pest' => 'Pests', 'disease' => 'Diseases', 'nutrient' => 'Nutrient problems', 'weed' => 'Weeds'];
const MEASURES = [
    'area' => ['% of area with missing or damaged hills', '%'], 'eggs' => ['Egg masses per m²', 'per m²'],
    'deadheart' => ['% deadheart', '%'], 'whitehead' => ['% whitehead', '%'], 'hill' => ['Insects per hill', 'per hill'],
    'sqm' => ['Insects per m²', 'per m²'], 'leaves' => ['% of leaves damaged', '%'], 'tillers' => ['% of area with damaged tillers', '%'],
    'panicles' => ['% of area with damaged panicles', '%'], 'field' => ['% of field affected', '%'],
    'leafblast' => ['% of field with leaf blast', '%'], 'neckblast' => ['% neck blast', '%'], 'weeds' => ['% of area covered by weeds', '%'],
    'plants' => ['% of plants with fresh damage', '%'], 'eggs100' => ['Egg masses per 100 plants', 'per 100 plants'], 'ears' => ['% of ears damaged', '%'], // corn
];
const PLANTHOPPER_LIMITS = ['hill' => [[[1], 25], [[2, 3, 4, 5], 50], [[6, 7], 100]]];
const PROBLEMS = [
    // Pests
    'snail' => ['kind' => 'pest', 'name' => 'Golden apple snail', 'local' => 'golden kuhol', 'phases' => [1],
        'signs' => 'Missing hills, seedling bases cut, pink egg clusters.', 'limits' => ['area' => [[[1], 10]]],
        'steps' => ['Keep the soil saturated with no standing water up to 15 DAT (transplanted) or 25 DAS (direct seeded).', 'Hand-pick snails and crush egg clusters morning and afternoon.', 'Put leaves or newspaper in the canals to attract them.', 'Use older seedlings. Let ducks in after harvest.', 'Molluscicide only as a last resort.']],
    'stem_borer' => ['kind' => 'pest', 'name' => 'Stem borer', 'local' => 'aksip, bagumbong', 'phases' => [0, 1, 2, 3, 4, 5, 6],
        'signs' => 'Deadheart (dead central shoot) at tillering; whitehead (empty white panicle) after heading.',
        'limits' => ['deadheart' => [[[1], 30]], 'eggs' => [[[0], 5], [[2, 3], 1]], 'whitehead' => [[[5, 6, 7, 8], 20]]],
        'steps' => ['Pick egg masses. Cut seedling tops before transplanting.', 'Use light traps.', 'Avoid too much nitrogen.', 'Do not spray early: it kills the natural enemies.', 'From panicle initiation to flowering, use sprays only, not granules.', 'Plow stubble right after harvest and plant at the same time as your neighbors.']],
    'bph' => ['kind' => 'pest', 'name' => 'Brown planthopper', 'local' => 'kayumangging hanip', 'phases' => [1, 2, 3, 4, 5],
        'signs' => 'Yellowing and drying in circles (hopperburn), sooty mold. Spreads grassy stunt and ragged stunt.', 'limits' => PLANTHOPPER_LIMITS,
        'steps' => ['Drain the field, then re-flood.', 'Split the nitrogen and add potash.', 'No calendar spraying: it makes planthoppers come back stronger.', 'Next season: resistant variety and wider spacing.']],
    'wbph' => ['kind' => 'pest', 'name' => 'Whitebacked planthopper', 'local' => 'puting ngusong kabayo', 'phases' => [2, 3, 4, 5, 6],
        'signs' => 'Hopperburn on young leaves, sooty mold. Does not carry a virus.', 'limits' => PLANTHOPPER_LIMITS,
        'steps' => ['Drain the field, then re-flood. Avoid continuous flooding.', 'Split the nitrogen and avoid too much of it. Add potash.', 'No calendar spraying.', 'Next season: resistant variety and wider spacing.']],
    'glh' => ['kind' => 'pest', 'name' => 'Green leafhopper', 'local' => 'berdeng ngusong kabayo', 'phases' => [0, 1, 2, 3, 4],
        'signs' => 'Yellowing and withering. Spreads tungro.', 'measures' => ['hill'], 'no_limit' => 'PalayCheck gives no count. Spray only if green leafhoppers are common in your area.',
        'steps' => ['Remove grassy weeds and volunteer rice.', 'Plant at the same time as your neighbors and use older seedlings.', 'Next season: resistant variety.']],
    'black_bug' => ['kind' => 'pest', 'name' => 'Rice black bug', 'local' => 'itim na atangya', 'phases' => [0, 1, 2, 3, 4, 5],
        'signs' => 'Reddish-brown leaves, stunting, deadhearts; bugburn when severe. Worse in the dry season.',
        'limits' => ['hill' => [[[1], 10, 'Act only if more than 20% of tillers are also deadhearts.'], [[2, 3, 4, 5, 6, 7], 20]]],
        'steps' => ['Flood to drown the eggs (24 hours under water).', 'Use mercury light traps.', 'Protect egg wasps. Ducks and Metarhizium fungus also help.', 'Plow after harvest. Next season: early-maturing variety.']],
    'rice_bug' => ['kind' => 'pest', 'name' => 'Rice bug', 'local' => 'atangya', 'phases' => [5, 6, 7],
        'signs' => 'Empty, discolored or spotted grains; foul smell.', 'limits' => ['sqm' => [[[6], 5], [[7], 10]]],
        'steps' => ['Net or hand-pick. Set attractant baits (dead snail or rat).', 'Remove grassy weeds.', 'If over the limit, spray early in the morning or in the evening. Granules do not work.', 'Plant at the same time as your neighbors.']],
    'leaffolder' => ['kind' => 'pest', 'name' => 'Leaffolder', 'local' => 'mambibilot', 'phases' => [1, 2, 3, 4],
        'signs' => 'Leaves folded lengthwise with white scraped streaks.', 'measures' => ['leaves'], 'no_limit' => 'No count given. Do not spray leaf-eating insects within 30 DAT or 40 DAS.',
        'steps' => ['Most modern varieties recover, so insecticide is usually not needed.', 'Balance the nitrogen and add potash.']],
    'whorl_maggot' => ['kind' => 'pest', 'name' => 'Whorl maggot', 'local' => 'langaw palay', 'phases' => [0, 1],
        'signs' => 'Pinholes and white-yellow streaks on unopened leaves.', 'measures' => ['leaves'],
        'steps' => ['Drain every 3 to 4 days in the first 30 DAT.', 'Add potassium.', 'Next season: older seedlings (25 to 30 days).']],
    'caseworm' => ['kind' => 'pest', 'name' => 'Caseworm', 'local' => 'uod na nasa supot', 'phases' => [0, 1, 2],
        'signs' => 'Leaf tips cut into floating tubes; ladder-like scraping.', 'measures' => ['leaves'],
        'steps' => ['Drain the field for several days.', 'Treat only fields with standing water and larvae present.']],
    'armyworm' => ['kind' => 'pest', 'name' => 'Armyworm and cutworm', 'local' => 'harabas', 'phases' => [0, 1, 2, 3, 4, 5, 6, 7],
        'signs' => 'Plants cut at the base; leaves and panicles eaten at night. Often after a long dry spell.', 'measures' => ['leaves'],
        'steps' => ['Flood the field.', 'Hand-pick.', 'If severe, spray in the late afternoon (est.).']],
    'mole_cricket' => ['kind' => 'pest', 'name' => 'Mole cricket', 'local' => 'susuhong', 'phases' => [0, 1],
        'signs' => 'Bare patches; seeds and roots eaten before flooding.', 'measures' => ['area'],
        'steps' => ['Keep standing water on a level field.', 'Plaster the bunds.', 'Use bran bait.']],
    'rats' => ['kind' => 'pest', 'name' => 'Rats', 'local' => 'daga', 'phases' => [1, 2, 3, 4, 5, 6, 7, 8],
        'signs' => 'Tillers cut at an angle, eaten grains, burrows and runways on dikes.', 'limits' => ['tillers' => [[[3, 4, 5, 6, 7, 8], 5]]],
        'steps' => ['Work with your neighbors: community action works best.', 'Clean the bunds and keep dikes small (15 cm high, 20 cm wide).', 'Use a trap barrier system and snap traps.', 'Chronic baits at 5 to 10 stations per ha only when needed.']],
    'birds' => ['kind' => 'pest', 'name' => 'Birds', 'local' => 'maya', 'phases' => [0, 6, 7],
        'signs' => 'Grains cut, panicles damaged.', 'limits' => ['panicles' => [[[6, 7], 5]]],
        'steps' => ['Scaring is the main control.', 'Plant at the same time as your neighbors.']],
    'other_pest' => ['kind' => 'pest', 'name' => 'Other pest, or not sure', 'local' => '', 'phases' => [], 'signs' => '', 'measures' => ['hill', 'sqm', 'leaves', 'field'],
        'steps' => ['Take clear photos: the insect, the damaged part and the whole patch.', 'Show them to your Municipal Agriculturist or the nearest PhilRice station before you spray.']],
    // Diseases
    'blast' => ['kind' => 'disease', 'name' => 'Rice blast', 'local' => '', 'phases' => [0, 1, 2, 3, 4, 5],
        'signs' => 'Spindle-shaped spots with gray center and brown border; black broken nodes; black lesion at the panicle base with empty grains (neck blast).',
        'limits' => ['leafblast' => [[[2, 3], 30]], 'neckblast' => [[[5], 10]]], 'favors' => 'Cloudy skies, light rain, long dew, cool humid nights, water stress, too much nitrogen.',
        'steps' => ['Avoid water stress and too much nitrogen.', 'Destroy infected straw and stubble.', 'Fungicide when needed.', 'Next season: resistant variety, wet-bed seedlings.']],
    'sheath_blight' => ['kind' => 'disease', 'name' => 'Sheath blight', 'local' => '', 'phases' => [1, 2, 3, 4, 5],
        'signs' => 'Oval gray-green spots with brown margins on sheaths just above the water line, spreading upward in bands.', 'favors' => 'High nitrogen, close spacing, heat and humidity, frequent rain.',
        'steps' => ['Drain for a few days at maximum tillering.', 'Split the nitrogen, no excess. Add potassium.', 'Fungicide at stem elongation to booting if needed.', 'Next season: resistant variety, wider spacing. Plow stubble under.']],
    'brown_spot' => ['kind' => 'disease', 'name' => 'Brown spot', 'local' => '', 'phases' => [0, 1, 2, 8],
        'signs' => 'Small round to oval brown spots with gray center; black spots on glumes; shriveled grain.', 'favors' => 'Low potassium, poor or saline soil, infected seed, 20 to 29 °C with dew.',
        'steps' => ['Balance the fertilizer. Apply 0-0-60 if potassium is low.', 'Manage water well.', 'Next season: certified seed. Destroy stubble and weeds.']],
    'stem_rot' => ['kind' => 'disease', 'name' => 'Stem rot', 'local' => '', 'phases' => [3, 4, 5, 6, 7, 8],
        'signs' => 'Small black lesions on the outer sheath near the water line; black inside split stems; early lodging.', 'favors' => 'High nitrogen and phosphorus, poor drainage, long flooding.',
        'steps' => ['Drain and dry the field.', 'Avoid too much nitrogen and phosphorus. Add potash.', 'Next season: lodging-resistant variety. Destroy stubble.']],
    'sheath_rot' => ['kind' => 'disease', 'name' => 'Sheath rot', 'local' => '', 'phases' => [4, 5, 6, 7],
        'signs' => 'Gray-centered, brown-edged lesions on the sheath around the panicle; panicle only half comes out.', 'favors' => 'High nitrogen, dense planting, cool moist weather, insect injury.',
        'steps' => ['Avoid too much nitrogen.', 'Next season: certified seed, less dense planting. Plow diseased stubble under.']],
    'blb' => ['kind' => 'disease', 'name' => 'Bacterial leaf blight', 'local' => 'kresek in seedlings', 'phases' => [0, 1, 2, 3, 4, 5, 6],
        'signs' => 'Seedlings wilt and die (kresek). Later, water-soaked stripes from leaf edges turn yellow then gray-white with wavy margins; ooze drops in the morning.', 'favors' => 'Too much nitrogen, low phosphorus or potassium, wounds, heavy rain and storms.',
        'steps' => ['Keep water at 2 to 3 cm; drain when severe.', 'Stop extra nitrogen.', 'No spray cures it.', 'Next season: resistant variety, healthy seed, dry fallow. Destroy straw and stubble.']],
    'leaf_streak' => ['kind' => 'disease', 'name' => 'Bacterial leaf streak', 'local' => '', 'phases' => [1, 2, 3, 4, 5, 6],
        'signs' => 'Fine translucent streaks between veins that merge and turn brown.', 'favors' => 'Too much nitrogen, leaf injury, rain and wind.',
        'steps' => ['Avoid high nitrogen.', 'Destroy straw and stubble.', 'Next season: certified seed.']],
    'tungro' => ['kind' => 'disease', 'name' => 'Tungro', 'local' => 'virus from green leafhopper', 'phases' => [0, 1, 2, 3],
        'signs' => 'Young leaves mottled, older leaves yellow to orange; stunting, fewer tillers.', 'limits' => ['field' => [[[1], 20], [[2, 3], 40]]], 'favors' => 'Fields planted at different times, no fallow, many leafhoppers.',
        'steps' => ['Pull out infected plants.', 'Plow under badly hit fields.', 'Spray only if leafhoppers are a real threat. No spray cures the virus.', 'Next season: resistant variety, plant with your neighbors, at least 1 month without rice.']],
    'grassy_stunt' => ['kind' => 'disease', 'name' => 'Grassy stunt', 'local' => 'virus from brown planthopper', 'phases' => [0, 1, 2],
        'signs' => 'Severe stunting, many upright tillers, short narrow pale leaves with small dark spots.', 'favors' => 'Overlapping crops, many planthoppers.',
        'steps' => ['No indiscriminate spraying. No spray cures the virus.', 'Destroy stubble and volunteer rice.', 'Next season: resistant variety, dry fallow.']],
    'ragged_stunt' => ['kind' => 'disease', 'name' => 'Ragged stunt', 'local' => 'virus from brown planthopper', 'phases' => [0, 1, 2],
        'signs' => 'Stunted but green; ragged, torn, twisted leaf tips; swollen veins.', 'favors' => 'Overlapping crops, many planthoppers.',
        'steps' => ['No indiscriminate spraying. No spray cures the virus.', 'Destroy stubble and volunteer rice.', 'Next season: resistant variety, dry fallow.']],
    'false_smut' => ['kind' => 'disease', 'name' => 'False smut', 'local' => '', 'phases' => [5, 6, 7, 8], 'est' => true,
        'signs' => 'Single grains replaced by orange, then green-black velvety balls.', 'favors' => 'Rain and high humidity at flowering, high nitrogen.',
        'steps' => ['Remove the smut balls.', 'Avoid too much nitrogen.', 'Next season: clean seed. In hotspots, fungicide at booting.']],
    'bakanae' => ['kind' => 'disease', 'name' => 'Bakanae', 'local' => '', 'phases' => [0, 1, 2], 'est' => true,
        'signs' => 'Tall, thin, pale plants well above the others; often die before maturity.', 'favors' => 'Infected seed.',
        'steps' => ['Pull out and destroy affected plants.', 'Next season: certified seed, salt-water seed sorting, seed treatment.']],
    'narrow_spot' => ['kind' => 'disease', 'name' => 'Narrow brown leaf spot', 'local' => '', 'phases' => [4, 5, 6, 7, 8], 'est' => true,
        'signs' => 'Short, narrow brown lines parallel to the veins.', 'favors' => 'Low potassium.',
        'steps' => ['Balance the fertilizer, especially potassium.', 'Next season: resistant variety.']],
    'other_disease' => ['kind' => 'disease', 'name' => 'Other disease, or not sure', 'local' => '', 'phases' => [], 'signs' => '',
        'steps' => ['Take clear photos: one leaf up close, one whole hill, and the whole patch.', 'Show them to your Municipal Agriculturist or the nearest PhilRice station before you spray.']],
    // Nutrient problems
    'n_def' => ['kind' => 'nutrient', 'name' => 'Nitrogen deficiency', 'local' => '', 'phases' => [1, 2, 3, 4], 'signs' => 'Old leaves first: straw-colored. Stunted, few tillers, small erect yellowish leaves.',
        'steps' => ['Apply nitrogen in splits, guided by the leaf color chart (LCC).']],
    'p_def' => ['kind' => 'nutrient', 'name' => 'Phosphorus deficiency', 'local' => '', 'phases' => [1, 2], 'signs' => 'Old leaves first: brown and dry. Stunted, few tillers, erect dark narrow leaves.',
        'steps' => ['Apply phosphorus at 0 to 14 DAT, or 7 to 10 DAS.', 'Flooding releases soil phosphorus, so the signs may fade.']],
    'k_def' => ['kind' => 'nutrient', 'name' => 'Potassium deficiency', 'local' => '', 'phases' => [2, 3, 4, 5], 'signs' => 'Old leaves first: yellow-brown tips and margins, brown spots. Weak stems, more disease.',
        'steps' => ['Apply potassium at 0 to 14 DAT and again 5 to 7 days around panicle initiation.']],
    'zn_def' => ['kind' => 'nutrient', 'name' => 'Zinc deficiency', 'local' => '', 'phases' => [1], 'signs' => '2 to 4 weeks after transplanting: base and midrib of young leaves turn pale, old leaves rusty brown, uneven field.',
        'steps' => ['Drain the field.', '25 kg zinc sulfate per ha at 10 to 14 DAT, or foliar zinc at 14 DAT.', 'Next season: dip seedlings in 2% zinc oxide for 15 to 30 minutes.']],
    's_def' => ['kind' => 'nutrient', 'name' => 'Sulfur deficiency', 'local' => '', 'phases' => [1, 2], 'signs' => 'Young leaves first: whole plant pale green to yellow.',
        'steps' => ['Use a fertilizer with sulfur, such as 14-14-14-12S, at 0 to 14 DAT or 7 to 10 DAS.']],
    'fe_def' => ['kind' => 'nutrient', 'name' => 'Iron deficiency', 'local' => '', 'phases' => [0, 1, 2], 'est' => true, 'signs' => 'Youngest leaves yellow-white, then brown. Common on alkaline or upland soils.',
        'steps' => ['Keep the field flooded and add organic matter.', 'Confirm with your Municipal Agriculturist.']],
    'fe_tox' => ['kind' => 'nutrient', 'name' => 'Iron toxicity', 'local' => '', 'phases' => [1, 2, 3], 'est' => true, 'signs' => 'Old leaves: tiny brown spots from the tips, spreading to bronzing. Orange film on the water.',
        'steps' => ['Drain, then re-flood.', 'Balance phosphorus and potassium.', 'Do not plow in fresh organic matter right before planting.']],
    'salinity' => ['kind' => 'nutrient', 'name' => 'Salinity', 'local' => 'maalat', 'phases' => [1, 2, 3], 'est' => true, 'signs' => 'Leaf tips whitish, then brown; patchy stunting near the coast.',
        'steps' => ['Flush with fresh water.', 'Next season: salt-tolerant NSIC variety, older seedlings.']],
    'n_excess' => ['kind' => 'nutrient', 'name' => 'Too much nitrogen', 'local' => '', 'phases' => [2, 3, 4, 5], 'signs' => 'Dark lush leaves, lodging, more blast, sheath blight and bacterial blight.',
        'steps' => ['Cut back nitrogen. Follow the LCC, not a fixed schedule.']],
    'other_nutrient' => ['kind' => 'nutrient', 'name' => 'Other leaf problem, or not sure', 'local' => '', 'phases' => [], 'signs' => '',
        'steps' => ['Note which leaves are hit first. Old leaves point to nitrogen, phosphorus or potassium. Young leaves point to zinc, sulfur or iron.', 'Ask your Municipal Agriculturist about a MOET test.']],
    // Weeds
    'weeds' => ['kind' => 'weed', 'name' => 'Weeds', 'local' => 'damo', 'phases' => [1, 2], 'signs' => 'Grasses, sedges and broadleaves competing with the crop. Critical in the first 40 to 45 days.', 'measures' => ['weeds'],
        'steps' => ['Hold 3 to 5 cm of water once the crop is established.', 'Hand weed or use a rotary weeder.', 'Herbicide must match the weed and the crop age: check the label.']],
];

/**
 * Pesticides with Philippine price ranges (FPA regional monitoring, Aug and Sep 2026, and a few online stores).
 * [name, type, targets, dose per ha, cost per ha low, high, PHI days, note]. Costs are for chemical only, one spray.
 */
const PRODUCTS = [
    ['Prevathon 5SC (chlorantraniliprole)', 'Insecticide', ['stem_borer', 'leaffolder'], '600 ml per ha (60 ml per 16 L tank)', 2090, 2160, 60, 'Label says 45 to 60 days before harvest; 60 is used here to be safe.'],
    ['Brodan 31.5EC (BPMC + chlorpyrifos)', 'Insecticide', ['bph', 'wbph', 'glh', 'black_bug', 'rice_bug'], '1 L per ha (est.)', 460, 594, null, ''],
    ['Karate 2.5EC (lambda-cyhalothrin)', 'Insecticide', ['rice_bug', 'leaffolder', 'armyworm'], '0.3 to 0.5 L per ha (est.)', 215, 485, null, ''],
    ['Cymbush 5EC (cypermethrin)', 'Insecticide', ['rice_bug', 'armyworm'], '0.5 to 1 L per ha (est.)', 215, 567, null, ''],
    ['Bida / Warlock / Y-Kurat (lambda-cyhalothrin)', 'Insecticide', ['rice_bug', 'leaffolder', 'armyworm'], '0.3 to 0.5 L per ha (est.)', 130, 320, null, ''],
    ['Armure (difenoconazole + propiconazole)', 'Fungicide', ['sheath_blight'], '250 to 300 ml per ha (est.)', 603, 1000, null, ''],
    ['Bayluscide 250EC (niclosamide)', 'Molluscicide', ['snail'], '0.7 to 1.4 L per ha (est.)', 910, 1960, null, 'Keep 3 cm of water and hold it for 48 hours.'],
    ['Hit 700WP / Snailmate 70WP / Shatter (niclosamide)', 'Molluscicide', ['snail'], '1 pack of 350 g per ha (est.)', 675, 985, null, ''],
    ['Bayonet / KuholKil (metaldehyde bait)', 'Molluscicide', ['snail'], 'see label', null, null, null, '₱283 to ₱375 per pack.'],
    ['Sofit 300EC (pretilachlor + safener)', 'Herbicide', ['weeds'], '1 L per ha, 0 to 3 DAT', 931, 1140, null, ''],
    ['Machete (butachlor)', 'Herbicide', ['weeds'], '0.75 to 1 L per ha, 2 to 5 DAT', 467, 690, null, ''],
    ['Advance / Hero / Agrobonds (butachlor + propanil)', 'Herbicide', ['weeds'], '1.5 to 2 L per ha, 6 to 10 DAT', 915, 1326, null, ''],
    ['Nominee (bispyribac-sodium)', 'Herbicide', ['weeds'], '250 ml per ha, 8 to 15 DAT', 713, 716, null, ''],
    ['Hedonal (2,4-D amine)', 'Herbicide', ['weeds'], '1 to 1.5 L per ha, 21 to 28 DAT', 505, 757, null, 'Sedges and broadleaves.'],
    ['Agroxone (MCPA)', 'Herbicide', ['weeds'], '1 L per ha, 25 to 30 DAT', 402, 402, null, 'Sedges and broadleaves.'],
    ['Ronstar 25EC (oxadiazon)', 'Herbicide', ['weeds'], '1.5 to 2 L per ha, 3 to 5 DAT', 3375, 4500, null, 'Online price only. Check the FPA registration.'],
];
const TREAT_TYPES = ['Water or field management', 'Hand-picking, traps or scaring', 'Biological control', 'Fertilizer or nutrient', 'Insecticide', 'Fungicide', 'Herbicide', 'Molluscicide', 'Rodenticide'];
const CHEMICALS = ['Insecticide', 'Fungicide', 'Herbicide', 'Molluscicide', 'Rodenticide'];
const WEATHER = ['Sunny', 'Partly cloudy', 'Cloudy', 'Light rain', 'Heavy rain', 'Strong wind', 'After a typhoon'];
const CHECK_RESULTS = ['better' => 'Better', 'same' => 'About the same', 'worse' => 'Worse', 'resolved' => 'Solved'];

function days_between(string $a, string $b): int { return (int)round((strtotime($b) - strtotime($a)) / 86400); }

/** Crop phase (index in PHASES) on a date, or null without a planting date. Mid-tillering from 21 DAT or 30 DAS is an estimate. */
function crop_phase(array $c, string $date): ?int {
    if (is_corn($c)) return corn_phase($c, $date);
    $a = crop_anchors($c);
    if (!$a) return null;
    $d = days_between($a['plant'], $date); $das = days_between($a['sow'], $date);
    $pi = $a['maturity'] - 52; $fl = $a['maturity'] - 30;
    return match (true) {
        $d < 0 => 0, $das < $pi - 14 && $d < ($a['tp'] ? 21 : 30) => 1, $das < $pi - 14 => 2, $das < $pi => 3, $das < $fl => 4,
        $das < $fl + 7 => 5, $das < $fl + 17 => 6, $das < $a['maturity'] - 7 => 7, default => 8,
    };
}

function problem_name(?string $code): string {
    if ($code === null) return 'Field notes';
    $p = ALL_PROBLEMS[$code] ?? null;
    return $p ? $p['name'] . ($p['local'] ? ' (' . $p['local'] . ')' : '') : $code;
}
function problem_measures(string $code): array {
    $p = ALL_PROBLEMS[$code];
    return isset($p['limits']) ? array_keys($p['limits']) : ($p['measures'] ?? ['field']);
}

/** The PalayCheck limit for one count on one day: ['limit' => ?float, 'text' => why or what, 'also' => extra condition]. */
function problem_limit(array $c, string $code, string $measure, string $date): array {
    $p = ALL_PROBLEMS[$code];
    $phase = crop_phase($c, $date);
    $none = fn(string $t) => ['limit' => null, 'text' => $t, 'also' => ''];
    $names = phase_names($c); $who = is_corn($c) ? 'the guides' : 'PalayCheck'; $has = is_corn($c) ? 'have' : 'has';
    if ($phase === null) return $none('Add the planting date to this crop to check the limit.');
    if ($code === 'weeds') {
        $d = days_between($c['planting_date'], $date);
        if (is_transplanted($c)) return $d >= 15 && $d <= 40 ? ['limit' => 10.0, 'text' => '15 to 40 DAT', 'also' => ''] : $none('PalayCheck sets the weed limit only for 15 to 40 DAT.');
        return $d >= 0 && $d <= 40 ? ['limit' => 5.0, 'text' => '0 to 40 DAS', 'also' => ''] : $none('PalayCheck sets the weed limit only for 0 to 40 DAS.');
    }
    foreach ($p['limits'][$measure] ?? [] as $l) {
        if (in_array($phase, $l[0], true)) return ['limit' => (float)$l[1], 'text' => strtolower($names[$phase]), 'also' => $l[2] ?? ''];
    }
    if (isset($p['limits'][$measure])) return $none((is_corn($c) && isset($p['no_limit']) ? $p['no_limit'] : ucfirst($who) . " $has no limit for this count at " . strtolower($names[$phase]) . '.'));
    return $none($p['no_limit'] ?? (is_corn($c) ? 'No official limit to compare with. Watch if it spreads.' : 'No PalayCheck limit to compare with. Watch if it spreads.'));
}

/** over | check | below | none, with a sentence for JM. */
function judge(array $c, string $code, ?string $measure, mixed $count, string $date): array {
    if (!isset(ALL_PROBLEMS[$code])) return ['state' => 'none', 'text' => ''];
    if ($measure === null || $count === null || $count === '') return ['state' => 'none', 'text' => 'Not counted yet.'];
    $l = problem_limit($c, $code, $measure, $date);
    if ($l['limit'] === null) return ['state' => 'none', 'text' => $l['text']];
    $lim = short_num($l['limit']) . (MEASURES[$measure][1] === '%' ? '%' : ' ' . MEASURES[$measure][1]);
    if ((float)$count <= $l['limit']) return ['state' => 'below', 'text' => "Not over the limit of $lim ({$l['text']}). Don't spray yet: natural enemies usually keep it in check."];
    if ($l['also']) return ['state' => 'check', 'text' => "Over $lim ({$l['text']}). {$l['also']}"];
    return ['state' => 'over', 'text' => "Over the limit of $lim ({$l['text']}). Time to act."];
}
function short_num(mixed $n): string { return rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.'); }
function count_text(?string $measure, mixed $n): string {
    if ($n === null || $n === '' || !isset(MEASURES[$measure ?? ''])) return '';
    [$label, $unit] = MEASURES[$measure];
    return $unit === '%' ? short_num($n) . '%' . substr($label, 1) : short_num($n) . ' ' . $unit . (in_array($measure, ['eggs', 'eggs100'], true) ? ' (egg masses)' : '');
}
function judge_chip(array $j): string {
    $l = ['over' => ['Over the limit', 'bad'], 'check' => ['Check further', 'warn'], 'below' => ['Below the limit', 'on']][$j['state']] ?? null;
    return $l ? '<span class="chip ' . $l[1] . '">' . $l[0] . '</span>' : '';
}

/** Diary entries with crop columns, latest count and treatment totals. */
function diary_list(string $where = '1=1', array $params = [], string $tail = 'ORDER BY d.entry_date DESC, d.id DESC LIMIT 200'): array {
    $rows = all("SELECT c.*, p.name AS parcel_name, f.name AS farm_name, c.id AS cycle_id, c.status AS cycle_status, d.*,
            (SELECT COUNT(*) FROM treatments t WHERE t.diary_id = d.id) AS treat_count,
            (SELECT COUNT(*) FROM photos ph WHERE ph.diary_id = d.id) AS photo_count
        FROM diary_entries d JOIN crop_cycles c ON c.id = d.cycle_id JOIN parcels p ON p.id = c.parcel_id JOIN farms f ON f.id = p.farm_id
        WHERE f.user_id = ? AND ($where) $tail", [uid(), ...$params]);
    if (!$rows) return [];
    $last = [];
    foreach (all('SELECT * FROM diary_checks WHERE diary_id IN (' . implode(',', array_map(fn($r) => (int)$r['id'], $rows)) . ') ORDER BY check_date, id') as $k) $last[$k['diary_id']] = $k;
    foreach ($rows as &$r) {
        $k = $last[$r['id']] ?? null;
        $r['last_check'] = $k;
        $useLast = $k && $k['count_value'] !== null;
        $r['now_count'] = $useLast ? $k['count_value'] : $r['count_value'];
        $r['now_date'] = $useLast ? $k['check_date'] : $r['entry_date'];
        $r['judge'] = $r['problem'] ? judge($r, $r['problem'], $r['measure'], $r['now_count'], $r['now_date']) : ['state' => 'none', 'text' => ''];
    }
    return $rows;
}

/** One pending "check again" task per open problem. A null date removes it. */
function schedule_check(array $entry, ?string $date): void {
    $src = 'diary:' . (int)$entry['id'];
    q("DELETE FROM cycle_tasks WHERE cycle_id = ? AND source = ? AND status = 'pending'", [$entry['cycle_id'], $src]);
    if ($date === null) return;
    $date = max($date, date('Y-m-d'));
    q('INSERT INTO cycle_tasks (cycle_id, stage, title, details, key_check, source, due_start, due_end, sort) VALUES (?,?,?,?,7,?,?,?,900)',
      [$entry['cycle_id'], 'Diary follow-up', 'Check again: ' . problem_name($entry['problem']), 'Count the same way as before, then record what you see.', $src, $date, $date]);
}
function plus_days(string $d, int $n): string { return date('Y-m-d', strtotime("$d +$n days")); }
function next_check_date(array $entry): ?string {
    return val("SELECT due_start FROM cycle_tasks WHERE cycle_id = ? AND source = ? AND status = 'pending' ORDER BY due_start LIMIT 1", [$entry['cycle_id'], 'diary:' . (int)$entry['id']]);
}

/** Treatments of a crop with a pre-harvest interval, and the first safe harvest day. */
function phi_status(int $cycleId): array {
    $rows = all('SELECT t.* FROM treatments t JOIN diary_entries d ON d.id = t.diary_id WHERE d.cycle_id = ? ORDER BY t.treat_date', [$cycleId]);
    $out = ['safe' => null, 'product' => null, 'unknown' => []];
    foreach ($rows as $t) {
        if (!in_array($t['type'], CHEMICALS, true)) continue;
        if ($t['phi_days'] === null) { $out['unknown'][] = $t['product']; continue; }
        $safe = plus_days($t['treat_date'], (int)$t['phi_days']);
        if ($out['safe'] === null || $safe > $out['safe']) { $out['safe'] = $safe; $out['product'] = $t['product']; }
    }
    $out['unknown'] = array_values(array_unique($out['unknown']));
    return $out;
}
/** Warnings about pre-harvest intervals for a crop still in the field. */
function phi_warnings(array $c): array {
    if (($c['status'] ?? '') !== 'Active') return [];
    $phi = phi_status((int)$c['id']); $out = [];
    $harvest = crop_anchors($c)['harvest'] ?? null;
    $today = date('Y-m-d');
    if ($phi['safe'] && $phi['safe'] > $today && $harvest && $phi['safe'] > $harvest) $out[] = 'Don\'t harvest before ' . dmy($phi['safe']) . ' because of ' . $phi['product'] . '. That is ' . days_between($harvest, $phi['safe']) . ' days after the expected harvest (' . dmy($harvest) . ').';
    elseif ($phi['safe'] && $phi['safe'] > $today) $out[] = 'Safe to harvest from ' . dmy($phi['safe']) . ' (' . $phi['product'] . ').';
    if ($phi['unknown']) $out[] = 'No pre-harvest interval recorded for ' . implode(', ', $phi['unknown']) . '. Check the label before harvest.';
    return $out;
}
