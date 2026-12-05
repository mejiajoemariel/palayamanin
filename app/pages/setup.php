<?php
// First run only: create the single owner account.
if ((int)val('SELECT COUNT(*) FROM users') > 0) redirect(url('login'));

$errors = [];
if (is_post()) {
    $u = post_str('username', 60);
    $p = (string)($_POST['password'] ?? '');
    $p2 = (string)($_POST['password2'] ?? '');
    $errors = require_fields(['Username' => $u]);
    if (strlen($p) < 10) $errors[] = 'Use a password of at least 10 characters.';
    if ($p !== $p2) $errors[] = 'The two passwords do not match.';
    if (!$errors) {
        q('INSERT INTO users (username, password_hash) VALUES (?, ?)', [$u, password_hash($p, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        flash('Welcome! Start by adding your farm and parcels.');
        redirect(url('farms'));
    }
}
render('auth', ['mode' => 'setup', 'errors' => $errors], 'Create your account');
