<?php
// Emails a one-time link for choosing a new password. The answer never tells whether an account exists.
if (current_user()) redirect(url('settings'));
$errors = []; $sent = false;
if (is_post()) {
    $who = post_str('who', 190);
    $errors = require_fields(['Username or email' => $who]);
    if (!$errors && (tries('reset', 60) >= 10 || tries('reset', 60, $who, true) >= 3)) $errors[] = 'Too many requests. Wait 1 hour and try again.';
    if (!$errors) {
        note_try('reset', $who);
        foreach (all("SELECT * FROM users WHERE (username = ? OR email = ?) AND email IS NOT NULL AND status = 'active' ORDER BY id LIMIT 3", [$who, $who]) as $u) send_reset_mail($u);
        $sent = true;
    }
}
render('auth', ['mode' => $sent ? 'sent' : 'forgot', 'errors' => $errors], 'Forgot password');
