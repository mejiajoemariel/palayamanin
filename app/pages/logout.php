<?php
if (is_post()) {
    $_SESSION = [];
    session_destroy();
}
redirect(url('login', ['out' => 1])); // out=1: assets/pwa.js deletes the saved copies
