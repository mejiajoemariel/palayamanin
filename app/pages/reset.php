<?php
// Opened from a one-time link: choose a new password.
$token = (string)($_GET['t'] ?? '');
$u = $token === '' ? null : one("SELECT * FROM users WHERE reset_hash = ? AND reset_expires > NOW() AND status = 'active'", [hash('sha256', $token)]);
$errors = [];
if ($u && is_post()) {
    $p = (string)($_POST['password'] ?? '');
    $errors = password_errors($p, (string)($_POST['password2'] ?? ''));
    if (!$errors) {
        set_password((int)$u['id'], $p);
        log_in(one('SELECT * FROM users WHERE id = ?', [$u['id']]));
        flash('New password saved. Your username is ' . $u['username'] . '.');
        redirect(url('dashboard'));
    }
}
render('auth', ['mode' => $u ? 'reset' : 'expired', 'errors' => $errors, 'account' => $u], 'New password');
