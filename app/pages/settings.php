<?php
$errors = []; $detailErrors = [];
$u = one('SELECT * FROM users WHERE id = ?', [current_user()['id']]);
if (is_post()) {
    // The current password is needed for both forms: the email can be used to get into the account.
    $okPw = tries('settings', 15, $u['username'], true) < 10 && password_verify((string)($_POST['current'] ?? ''), $u['password_hash']);
    if (!$okPw) note_try('settings', $u['username']);
    if (($_POST['action'] ?? '') === 'details') {
        $u['name'] = post_str('name', 120); $u['email'] = post_str('email', 190);
        $detailErrors = require_fields(['Name' => $u['name'], 'Email' => $u['email']]);
        if ($u['email'] !== null && !filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $detailErrors[] = 'Check the email address.';
        if (!$okPw) $detailErrors[] = 'Your current password is wrong.';
        if (!$detailErrors) {
            q('UPDATE users SET name = ?, email = ? WHERE id = ?', [$u['name'], $u['email'], $u['id']]);
            flash('Details saved.');
            redirect(url('settings'));
        }
    } else {
        $new = (string)($_POST['new'] ?? '');
        if (!$okPw) $errors[] = 'Your current password is wrong.';
        $errors = [...$errors, ...password_errors($new, (string)($_POST['new2'] ?? ''))];
        if (!$errors) {
            set_password((int)$u['id'], $new);
            log_in(one('SELECT * FROM users WHERE id = ?', [$u['id']]));
            flash('Password changed. Other devices were logged out.');
            redirect(url('settings'));
        }
    }
}
render('settings', compact('errors', 'detailErrors', 'u'), 'Settings');
