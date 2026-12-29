<?php
$cycles = cycles_list(false);
$cycleId = get_int('cycle');
if (is_post()) {
    $cid = post_int('cycle_id');
    $backParam = (string)($_POST['back'] ?? '');
    $back = str_starts_with($backParam, '?p=') ? $backParam : url('photos');
    if (!$cid || !get_cycle($cid)) { flash('Choose a crop for the photos.', 'err'); redirect($back); }
    [$n, $bad] = save_photos('photos', $cid, null, post_date('taken_on') ?? date('Y-m-d'), post_str('caption'));
    if (!$n && !$bad) $bad = ['Choose a photo first.'];
    flash(trim(($n ? $n . ($n === 1 ? ' photo' : ' photos') . ' added. ' : '') . implode(' ', $bad)), $bad ? 'warn' : 'ok');
    redirect($back);
}
$problem = isset(ALL_PROBLEMS[$_GET['problem'] ?? '']) ? (string)$_GET['problem'] : null;
$where = '1=1'; $params = [];
if ($cycleId) { $where .= ' AND ph.cycle_id = ?'; $params[] = $cycleId; }
if ($problem) { $where .= ' AND d.problem = ?'; $params[] = $problem; }
$photos = photos_list($where, $params);
$used = array_column(all('SELECT DISTINCT d.problem FROM photos t JOIN diary_entries d ON d.id = t.diary_id ' . VIA_CYCLE . ' WHERE d.problem IS NOT NULL AND o.user_id = ?', [uid()]), 'problem');
render('photos', compact('photos', 'cycles', 'cycleId', 'problem', 'used'), 'Photos');
