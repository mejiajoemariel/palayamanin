<?php
$errors = [];
if (is_post()) {
    $u = one('SELECT * FROM users WHERE id = ?', [current_user()['id']]);
    $new = (string)($_POST['new'] ?? '');
    if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) $errors[] = 'Your current password is wrong.';
    if (strlen($new) < 10) $errors[] = 'Use a new password of at least 10 characters.';
    if ($new !== ($_POST['new2'] ?? '')) $errors[] = 'The two new passwords do not match.';
    if (!$errors) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash('Password changed.');
        redirect(url('settings'));
    }
}
render('settings', ['errors' => $errors], 'Settings');
