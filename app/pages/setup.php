<?php
// First run only: create the owner account, which is also the admin.
if ((int)val('SELECT COUNT(*) FROM users') > 0) redirect(url('login'));

$errors = [];
if (is_post()) {
    $u = post_str('username', 60);
    $p = (string)($_POST['password'] ?? '');
    $p2 = (string)($_POST['password2'] ?? '');
    $errors = require_fields(['Username' => $u]);
    $errors = [...$errors, ...password_errors($p, $p2)];
    if (!$errors) {
        q('INSERT INTO users (username, password_hash, is_admin) VALUES (?, ?, 1)', [$u, password_hash($p, PASSWORD_DEFAULT)]);
        log_in(one('SELECT * FROM users WHERE username = ?', [$u]));
        flash('Welcome! Start by adding your farm and parcels.');
        redirect(url('farms'));
    }
}
render('auth', ['mode' => 'setup', 'errors' => $errors], 'Create your account');
