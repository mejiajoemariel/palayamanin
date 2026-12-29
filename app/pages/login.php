<?php
if (current_user()) redirect(url('dashboard'));
$errors = [];
if (is_post()) {
    $name = post_str('username', 60) ?? '';
    // Many phones can share one address, so the tight limit is per username and the wide one per address.
    if (tries('login', 15, $name) >= 5 || tries('login', 15) >= 40 || tries('login', 15, $name, true) >= 30) {
        $errors[] = 'Too many wrong tries. Wait 15 minutes and try again.';
    } else {
        note_try('login', $name); // counted first, so many tries at once cannot slip through
        $u = one('SELECT * FROM users WHERE username = ?', [$name]);
        // Checks a dummy password for unknown names, so the answer takes the same time.
        $ok = password_verify((string)($_POST['password'] ?? ''), $u['password_hash'] ?? '$2y$10$eKS1d4BXw8.Cc6P3.q5VQeYtRzhcrS9OjbO/HHAhCGSHBuDaE3e7u') && $u;
        if ($ok && $u['status'] !== 'active') {
            $errors[] = 'This account is turned off.';
        } elseif ($ok) {
            q("DELETE FROM login_attempts WHERE kind = 'login' AND ip = ? AND username = ?", [client_ip(), $name]);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $u['id']]);
                $u = one('SELECT * FROM users WHERE id = ?', [$u['id']]);
            }
            log_in($u);
            redirect(url('dashboard'));
        } else {
            $errors[] = 'Wrong username or password.';
        }
    }
}
render('auth', ['mode' => 'login', 'errors' => $errors], 'Log in');
