<?php
// Admin only: who signed up, turn an account off or on, and make a password link. It shows no farm records.
if (!is_admin()) not_found();
$link = null;
if (is_post()) {
    $u = one('SELECT * FROM users WHERE id = ? AND is_admin = 0', [post_int('id')]) ?? not_found();
    switch ((string)($_POST['do'] ?? '')) {
        case 'off': q("UPDATE users SET status = 'off', reset_hash = NULL WHERE id = ?", [$u['id']]); flash($u['username'] . ' is turned off. The records are kept.'); redirect(url('accounts'));
        case 'on': q("UPDATE users SET status = 'active' WHERE id = ?", [$u['id']]); flash($u['username'] . ' can log in again.'); redirect(url('accounts'));
        case 'link': if ($u['status'] === 'active') $link = ['who' => $u['username'], 'url' => reset_link((int)$u['id'], 24)]; break;
        default: redirect(url('accounts'));
    }
}
$find = mb_substr(trim((string)($_GET['find'] ?? '')), 0, 60);
$like = '%' . addcslashes($find, '%_\\') . '%';
$users = all('SELECT id, username, name, email, status, is_admin, created_at, last_login FROM users WHERE username LIKE ? OR name LIKE ? OR email LIKE ? ORDER BY is_admin DESC, id DESC LIMIT 200', [$like, $like, $like]);
$count = (int)val('SELECT COUNT(*) FROM users');
render('accounts', compact('users', 'count', 'find', 'link'), 'Accounts');
