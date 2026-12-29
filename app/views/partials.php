<?php
// Small view helpers shared by several pages.

function errors_box(array $errors): string {
    if (!$errors) return '';
    $out = '<div class="flash err" role="alert"><b>Please fix this:</b><ul>';
    foreach ($errors as $e) $out .= '<li>' . h($e) . '</li>';
    return $out . '</ul></div>';
}

function delete_button(string $type, int $id, string $back, string $label = 'Delete'): string {
    return '<form method="post" action="' . h(url('delete')) . '" class="inline confirm-form">' . csrf_field()
        . '<input type="hidden" name="type" value="' . h($type) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="back" value="' . h($back) . '">'
        . '<button type="submit" class="link danger" data-confirm="Delete this? This cannot be undone.">' . h($label) . '</button></form>';
}

function tile(string $label, string $value, string $sub = '', string $cls = ''): string {
    return '<div class="tile"><div class="k">' . h($label) . '</div><div class="v ' . h($cls) . '">' . $value . '</div>'
        . ($sub !== '' ? '<div class="s">' . $sub . '</div>' : '') . '</div>';
}

function sign_cls(float $n): string { return $n < 0 ? 'neg' : 'pos'; }

function cycle_select(string $name, ?int $selected, bool $activeOnly = true, bool $required = true): string {
    $out = '<select name="' . h($name) . '" id="' . h($name) . '"' . ($required ? ' required' : '') . '><option value="">Choose a crop</option>';
    foreach (cycles_list($activeOnly) as $c) {
        $out .= '<option value="' . $c['id'] . '"' . ($selected === (int)$c['id'] ? ' selected' : '') . '>' . h(cycle_label($c)) . '</option>';
    }
    return $out . '</select>';
}

/** One task row with its Done / Skip / Undo buttons. */
function task_item(array $t, string $back, bool $showCrop = false): string {
    $state = task_state($t);
    $labels = ['overdue' => 'Overdue', 'now' => 'Due now', 'upcoming' => 'Upcoming', 'done' => 'Done', 'skipped' => 'Skipped'];
    $form = fn(string $do, string $label, string $cls) => '<form method="post" action="' . h(url('task')) . '" class="inline">' . csrf_field()
        . '<input type="hidden" name="id" value="' . (int)$t['id'] . '"><input type="hidden" name="do" value="' . $do . '">'
        . '<input type="hidden" name="back" value="' . h($back) . '"><button class="' . $cls . '" type="submit">' . $label . '</button></form>';
    $out = '<li class="task t-' . $state . '"><div class="task-main">';
    $out .= '<div class="task-top"><span class="tstate">' . $labels[$state] . '</span><span class="tdue">' . h(due_text($t)) . '</span>';
    if (!empty($t['key_check'])) $out .= '<span class="kc-tag" title="' . h(key_checks($t)[(int)$t['key_check']][0]) . '">' . key_check_tag($t, (int)$t['key_check']) . '</span>';
    $out .= '<span class="tstage">' . h($t['stage']) . '</span></div>';
    if ($showCrop) $out .= '<div class="small muted"><a href="' . h(url('cycle', ['id' => $t['cycle_id'], 'tab' => 'calendar'])) . '">' . h($t['season'] . ' ' . $t['year'] . ' · ' . (is_corn($t) ? 'Corn · ' : '') . $t['parcel_name']) . '</a></div>';
    $out .= '<div class="ttitle">' . h($t['title']) . '</div>';
    if (!empty($t['details'])) $out .= '<div class="tdetails">' . h($t['details']) . '</div>';
    if (!empty($t['notes'])) $out .= '<div class="tdetails"><b>Note:</b> ' . h($t['notes']) . '</div>';
    if ($t['status'] !== 'pending' && $t['done_on']) $out .= '<div class="small muted">' . ($t['status'] === 'done' ? 'Done ' : 'Skipped ') . dmy($t['done_on']) . '</div>';
    $out .= '</div><div class="task-actions">';
    // Diary follow-ups open the entry, so what was seen gets recorded there.
    $code = (string)$t['code'];
    $diaryId = preg_match('/^diary:(\d+)$/', (string)$t['source'], $m) ? (int)$m[1] : null;
    if ($t['status'] === 'pending' && has_diary()) {
        if ($diaryId) return $out . '<a class="btn small primary" href="' . h(url('diary_entry', ['id' => $diaryId])) . '#check">Record</a>' . $form('skip', 'Skip', 'btn small ghost') . '</div></li>';
        if (str_starts_with($code, 'scout_')) $out .= '<a class="btn small ghost" href="' . h(url('diary_edit', ['cycle_id' => $t['cycle_id']])) . '">Record</a>';
        if (in_array($code, ['count_tp', 'count_ds', 'panicles', 'c_count', 'c_black'], true)) $out .= '<a class="btn small ghost" href="' . h(url('cycle', ['id' => $t['cycle_id'], 'tab' => 'growth'])) . '#g_date">Record</a>';
    }
    if ($t['status'] === 'pending') $out .= $form('done', 'Done', 'btn small primary') . $form('skip', 'Skip', 'btn small ghost');
    else $out .= $form('undo', 'Undo', 'btn small ghost');
    if ($t['code'] === null) $out .= $form('delete', 'Delete', 'link danger');
    return $out . '</div></li>';
}

/** Open pest and disease problems and harvest warnings. Empty string when there are none. */
function health_alerts(array $open, array $phiNotes, bool $showCrop = false): string {
    if (!$open && !$phiNotes) return '';
    $out = '<section class="card alerts"><h2>Crop health</h2>';
    foreach ($phiNotes as $n) $out .= '<p class="flash warn">' . h($n) . '</p>';
    if ($open) $out .= '<ul class="tasks">' . implode('', array_map(fn($d) => diary_item($d, $showCrop), $open)) . '</ul>';
    return $out . '</section>';
}

/** One diary entry in a list. */
function diary_item(array $d, bool $showCrop = false): string {
    $age = crop_age($d, $d['entry_date']);
    $out = '<li class="task"><div class="task-main"><div class="task-top"><span class="tdue">' . dmy($d['entry_date']) . '</span>';
    if ($age && $age['days'] >= 0) $out .= '<span>' . $age['days'] . ' ' . $age['unit'] . '</span>';
    $out .= judge_chip($d['judge']);
    if ($d['problem']) $out .= '<span class="chip' . ($d['status'] === 'open' ? ' warn' : '') . '">' . ($d['status'] === 'open' ? 'Open' : 'Solved') . '</span>';
    $out .= '</div>';
    if ($showCrop) $out .= '<div class="small muted">' . h($d['season'] . ' ' . $d['year'] . ' · ' . (is_corn($d) ? 'Corn · ' : '') . $d['parcel_name']) . '</div>';
    $out .= '<div class="ttitle"><a href="' . h(url('diary_entry', ['id' => $d['id']])) . '">' . h(problem_name($d['problem'])) . '</a></div>';
    $bits = [];
    if ($d['now_count'] !== null) $bits[] = count_text($d['measure'], $d['now_count']) . ($d['now_date'] !== $d['entry_date'] ? ' on ' . date('M j', strtotime($d['now_date'])) : '');
    if ($d['treat_count']) $bits[] = $d['treat_count'] . ($d['treat_count'] == 1 ? ' treatment' : ' treatments');
    if ($d['photo_count']) $bits[] = $d['photo_count'] . ($d['photo_count'] == 1 ? ' photo' : ' photos');
    if ($d['notes']) $bits[] = mb_strimwidth((string)$d['notes'], 0, 120, '…');
    if ($bits) $out .= '<div class="tdetails">' . h(implode(' · ', $bits)) . '</div>';
    return $out . '</div></li>';
}

/** Gallery grouped by day, newest first. */
function photo_grid(array $photos, string $back, bool $showCrop = false): string {
    if (!$photos) return '<div class="card empty"><p>No photos yet.</p></div>';
    $out = ''; $day = null;
    foreach ($photos as $ph) {
        $age = crop_age($ph, $ph['taken_on']);
        $ageText = $age && $age['days'] >= 0 ? $age['days'] . ' ' . $age['unit'] : '';
        if ($ph['taken_on'] !== $day) { $out .= ($day ? '</div>' : '') . '<h3>' . dmy($ph['taken_on']) . (!$showCrop && $ageText ? ' · ' . $ageText : '') . '</h3><div class="gallery">'; $day = $ph['taken_on']; }
        $title = trim(($ph['problem'] ? problem_name($ph['problem']) : '') . ($ph['caption'] ? ($ph['problem'] ? ': ' : '') . $ph['caption'] : ''));
        $crop = $ph['season'] . ' ' . $ph['year'] . ' · ' . (is_corn($ph) ? 'Corn · ' : '') . $ph['parcel_name'];
        $full = implode(' · ', array_filter([$title, $crop, dmy($ph['taken_on']), $ageText]));
        $out .= '<figure><a href="' . h(url('photo', ['id' => $ph['id']])) . '" data-photo="' . h($full) . '"' . ($ph['diary_id'] ? ' data-entry="' . h(url('diary_entry', ['id' => $ph['diary_id']])) . '"' : '') . '>'
            . '<img src="' . h(url('photo', ['id' => $ph['id'], 'small' => 1])) . '" loading="lazy" alt="' . h($full) . '"></a>'
            . '<figcaption>' . h($title ?: 'No caption') . ($showCrop ? '<br><span class="muted">' . h($crop . ($ageText ? ' · ' . $ageText : '')) . '</span>' : '') . '<br>' . delete_button('photo', (int)$ph['id'], $back) . '</figcaption></figure>';
    }
    return $out . '</div>';
}

function photo_input(string $id = 'photos'): string {
    return '<label class="full">Photos<input type="file" name="photos[]" id="' . $id . '" accept="image/jpeg,image/png,image/webp" multiple data-photos><small>Up to 10 at a time. They are made smaller before sending.</small></label>';
}

/** Choices for "What did you see?", grouped by kind. $phase marks what is common at that crop stage. */
function problem_options(array $problems, ?string $selected, ?int $phase): string {
    $out = '';
    foreach (KINDS as $kind => $title) {
        $out .= '<optgroup label="' . h($title) . '">';
        foreach ($problems as $code => $p) if ($p['kind'] === $kind) $out .= '<option value="' . $code . '"' . ($selected === $code ? ' selected' : '') . '>' . h(problem_name($code)) . ($phase !== null && in_array($phase, $p['phases'], true) && $kind !== 'nutrient' ? ' · common now' : '') . '</option>';
        $out .= '</optgroup>';
    }
    return $out;
}

/** Signs, limits and steps of one problem. */
function problem_card(string $code): string {
    $p = ALL_PROBLEMS[$code]; $corn = is_corn_problem($code); $names = $corn ? CORN_PHASES : PHASES; $out = '';
    if ($p['signs']) $out .= '<p><b>Signs:</b> ' . h($p['signs']) . '</p>';
    if (!empty($p['favors'])) $out .= '<p><b>Favored by:</b> ' . h($p['favors']) . '</p>';
    $lim = [];
    if ($code === 'weeds') $lim = ['Over 10% of area at 15 to 40 DAT (transplanted)', 'Over 5% of area at 0 to 40 DAS (direct seeded)'];
    foreach ($p['limits'] ?? [] as $m => $rows) foreach ($rows as $r) {
        $first = $names[$r[0][0]]; $last = $names[$r[0][count($r[0]) - 1]];
        $lim[] = 'Over ' . count_text($m, $r[1]) . ' at ' . strtolower($first === $last ? $first : "$first to $last") . (isset($r[2]) ? '. ' . $r[2] : '');
    }
    if ($lim) $out .= '<p><b>Act when</b> (' . h($p['limit_from'] ?? 'PalayCheck') . '):</p><ul><li>' . implode('</li><li>', array_map('h', $lim)) . '</li></ul>';
    elseif (!empty($p['no_limit'])) $out .= '<p><b>Act when:</b> ' . h($p['no_limit']) . '</p>';
    $out .= '<p><b>What to do, in this order:</b></p><ol><li>' . implode('</li><li>', array_map('h', $p['steps'])) . '</li></ol>';
    if ($corn && !empty($p['limits']) && !empty($p['no_limit'])) $out .= '<p class="small muted">' . h($p['no_limit']) . '</p>';
    if (!empty($p['est'])) $out .= '<p class="small muted">General IRRI guidance (est.), not in the PhilRice field guides. Confirm with your technician.</p>';
    return $out;
}

/** "Install" card. Stays hidden until assets/pwa.js knows the device and that the app isn't installed yet. */
function install_card(): string {
    return '<div class="card narrow" id="install-card" hidden><h2>Put the app on your home screen</h2>'
        . '<p data-ios hidden>In Safari, tap <b>Share</b> (it may be under the <b>•••</b> button), then <b>Add to Home Screen</b>, then <b>Add</b>.</p>'
        . '<p data-other hidden>In your browser menu, choose <b>Install app</b> or <b>Add to Home screen</b>.</p>'
        . '<button class="btn primary" type="button" hidden>Install app</button>'
        . '<p class="muted small">Your main pages can then be read without signal, and new expenses wait on the device until there is signal. Logging out removes the saved pages. Expenses not yet sent stay until you log in again.</p></div>';
}
