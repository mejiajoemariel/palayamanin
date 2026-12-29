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
    if (!empty($t['key_check'])) $out .= '<span class="kc-tag" title="' . h(KEY_CHECKS[(int)$t['key_check']][0]) . '">KC' . (int)$t['key_check'] . '</span>';
    $out .= '<span class="tstage">' . h($t['stage']) . '</span></div>';
    if ($showCrop) $out .= '<div class="small muted"><a href="' . h(url('cycle', ['id' => $t['cycle_id'], 'tab' => 'calendar'])) . '">' . h($t['season'] . ' ' . $t['year'] . ' · ' . $t['parcel_name']) . '</a></div>';
    $out .= '<div class="ttitle">' . h($t['title']) . '</div>';
    if (!empty($t['details'])) $out .= '<div class="tdetails">' . h($t['details']) . '</div>';
    if (!empty($t['notes'])) $out .= '<div class="tdetails"><b>Note:</b> ' . h($t['notes']) . '</div>';
    if ($t['status'] !== 'pending' && $t['done_on']) $out .= '<div class="small muted">' . ($t['status'] === 'done' ? 'Done ' : 'Skipped ') . dmy($t['done_on']) . '</div>';
    $out .= '</div><div class="task-actions">';
    if ($t['status'] === 'pending') $out .= $form('done', 'Done', 'btn small primary') . $form('skip', 'Skip', 'btn small ghost');
    else $out .= $form('undo', 'Undo', 'btn small ghost');
    if ($t['code'] === null) $out .= $form('delete', 'Delete', 'link danger');
    return $out . '</div></li>';
}

/** "Install" card. Stays hidden until assets/pwa.js knows the device and that the app isn't installed yet. */
function install_card(): string {
    return '<div class="card narrow" id="install-card" hidden><h2>Put the app on your home screen</h2>'
        . '<p data-ios hidden>In Safari, tap <b>Share</b> (it may be under the <b>•••</b> button), then <b>Add to Home Screen</b>, then <b>Add</b>.</p>'
        . '<p data-other hidden>In your browser menu, choose <b>Install app</b> or <b>Add to Home screen</b>.</p>'
        . '<button class="btn primary" type="button" hidden>Install app</button>'
        . '<p class="muted small">Your main pages can then be read without signal, and new expenses wait on the device until there is signal. Logging out removes the saved pages. Expenses not yet sent stay until you log in again.</p></div>';
}
