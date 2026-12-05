<?php
// Mark a calendar task done, skipped or pending again; delete your own tasks.
if (!is_post()) redirect(url('tasks'));
$id = post_int('id');
$backParam = (string)($_POST['back'] ?? '');
$back = str_starts_with($backParam, '?p=') ? $backParam : url('tasks');
$t = $id ? one('SELECT * FROM cycle_tasks WHERE id = ?', [$id]) : null;
if (!$t) redirect($back);

switch ((string)($_POST['do'] ?? '')) {
    case 'done':
        $d = post_date('done_on') ?? date('Y-m-d');
        q("UPDATE cycle_tasks SET status = 'done', done_on = ?, notes = COALESCE(?, notes) WHERE id = ?", [$d, post_str('notes', 500), $id]);
        flash('Marked done: ' . $t['title']);
        break;
    case 'skip':
        q("UPDATE cycle_tasks SET status = 'skipped', done_on = ?, notes = COALESCE(?, notes) WHERE id = ?", [date('Y-m-d'), post_str('notes', 500), $id]);
        flash('Skipped: ' . $t['title']);
        break;
    case 'undo':
        q("UPDATE cycle_tasks SET status = 'pending', done_on = NULL WHERE id = ?", [$id]);
        flash('Moved back to pending.');
        break;
    case 'delete':
        if ($t['code'] === null) { q('DELETE FROM cycle_tasks WHERE id = ?', [$id]); flash('Task deleted.'); }
        break;
}
redirect($back);
