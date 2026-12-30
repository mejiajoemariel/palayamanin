<?php
declare(strict_types=1);

// Everything except this file and /assets lives OUTSIDE the public folder.
// Git deploy: app/ is inside this folder, blocked by .htaccess. Zip install: app/ sits next to public_html. Subdomain (public_html/palayamanin): app/ sits in domains/<domain>/palayamanin-app/.
foreach ([__DIR__ . '/app', __DIR__ . '/../app', __DIR__ . '/../../palayamanin-app/app'] as $__dir) {
    if (is_file($__dir . '/bootstrap.php')) { require $__dir . '/bootstrap.php'; break; }
}
if (!defined('APP_DIR')) { http_response_code(500); exit('Setup needed: the app folder was not found next to the website folder.'); }

$routes = [
    'login' => 'login', 'logout' => 'logout', 'signup' => 'signup', 'forgot' => 'forgot', 'reset' => 'reset', 'accounts' => 'accounts', 'setup' => 'setup', 'settings' => 'settings',
    'dashboard' => 'dashboard',
    'farms' => 'farms', 'farm_edit' => 'farm_edit', 'parcel_edit' => 'parcel_edit',
    'cycles' => 'cycles', 'cycle_edit' => 'cycle_edit', 'cycle' => 'cycle',
    'expenses' => 'expenses', 'expense_edit' => 'expense_edit', 'receipt' => 'receipt',
    'workers' => 'workers', 'worker_edit' => 'worker_edit', 'slip' => 'slip',
    'report' => 'report', 'tasks' => 'tasks', 'task' => 'task', 'more' => 'more', 'delete' => 'delete', 'quick' => 'quick', 'ping' => 'ping',
    'diary' => 'diary', 'diary_edit' => 'diary_edit', 'diary_entry' => 'diary_entry', 'photos' => 'photos', 'photo' => 'photo', 'guide' => 'guide', 'weather' => 'weather', 'place' => 'place',
];
$public = ['login', 'signup', 'forgot', 'reset', 'setup', 'ping'];

$page = (string)($_GET['p'] ?? 'dashboard');
if (!isset($routes[$page])) $page = 'dashboard';

try {
    // First run: create the tables if the database is still empty (same as importing database/schema.sql).
    if (!val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")) {
        run_sql_file('schema.sql');
    }
    if (!accounts_ready()) {
        http_response_code(503);
        exit('The app is being updated. Your records are safe. Try again in a few minutes.');
    }
    $hasOwner = (int)val('SELECT COUNT(*) FROM users') > 0;
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Cannot connect to the database. Check app/config.php and that database/schema.sql was imported.');
}
if (!$hasOwner && $page !== 'setup') redirect(url('setup'));
if (!in_array($page, $public, true) && !current_user()) redirect(url('login'));

check_csrf();
// Loading in the background must not hold up the screen being opened: one login's pages otherwise wait for each other.
if (isset($_SERVER['HTTP_X_OFFLINE_WARM']) && !is_post()) { csrf_token(); session_write_close(); }
if (!has_diary() && in_array($page, ['diary', 'diary_edit', 'diary_entry', 'photos', 'photo'], true)) {
    render('message', ['heading' => 'Diary not ready', 'text' => 'The new diary tables could not be created. Your other records are safe. Import database/migrate-004-phase3.sql in phpMyAdmin, then reload.'], 'Diary not ready');
    exit;
}
require APP_DIR . '/pages/' . $routes[$page] . '.php';
