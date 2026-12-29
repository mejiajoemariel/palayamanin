<?php
// Tells assets/pwa.js that there is signal, whether you are logged in, and the current form token.
header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode(['in' => current_user() !== null, 'user' => current_user()['username'] ?? null, 'csrf' => csrf_token()]);
