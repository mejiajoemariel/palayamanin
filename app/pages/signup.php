<?php
// Open signup: the new account can be used right away and starts empty.
if (current_user()) redirect(url('dashboard'));
$errors = [];
if (is_post()) {
    $name = post_str('name', 120); $u = post_str('username', 60); $email = post_str('email', 190);
    $p = (string)($_POST['password'] ?? '');
    $errors = require_fields(['Your name' => $name, 'Username' => $u, 'Email' => $email]);
    if ($u !== null && !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $u)) $errors[] = 'Username: use 3 or more letters, numbers, dots or dashes, with no spaces.';
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Check the email address.';
    $errors = [...$errors, ...password_errors($p, (string)($_POST['password2'] ?? ''))];
    if (empty($_POST['agree'])) $errors[] = 'Tick the box about how your information is kept.';
    // Robots fill the hidden field or send the form at once.
    if (($_POST['website'] ?? '') !== '' || time() - (int)($_SESSION['signup_at'] ?? time()) < 3) $errors[] = 'That was too fast. Wait a few seconds and try again.';
    // Phones on the same network can share one address, so this allows a group signing up together.
    if (!$errors && (tries('signup', 1440) >= 20 || tries('signup', 1440, null, true) >= 300)) $errors[] = 'Too many new accounts today. Try again tomorrow.';
    if (!$errors && val('SELECT 1 FROM users WHERE username = ?', [$u])) $errors[] = 'That username is taken. Choose another.';
    if (!$errors) {
        try {
            q('INSERT INTO users (username, name, email, password_hash) VALUES (?,?,?,?)', [$u, $name, $email, password_hash($p, PASSWORD_DEFAULT)]);
            note_try('signup');
            log_in(one("SELECT * FROM users WHERE username = ?", [$u]));
            unset($_SESSION['signup_at']);
            flash('Welcome! Start by adding your farm and its parcels.');
            redirect(url('dashboard'));
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
            $errors[] = 'That username is taken. Choose another.';
        }
    }
}
$_SESSION['signup_at'] ??= time();
render('auth', ['mode' => 'signup', 'errors' => $errors], 'Sign up');
