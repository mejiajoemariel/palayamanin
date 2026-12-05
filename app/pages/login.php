<?php
$errors = [];
$ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
if (is_post()) {
    q('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    $recent = (int)val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE', [$ip]);
    if ($recent >= 5) {
        $errors[] = 'Too many wrong tries. Wait 15 minutes and try again.';
    } else {
        $u = one('SELECT * FROM users WHERE username = ?', [post_str('username', 60)]);
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            q('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $u['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            redirect(url('dashboard'));
        }
        q('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
        $errors[] = 'Wrong username or password.';
    }
}
render('auth', ['mode' => 'login', 'errors' => $errors], 'Log in');
