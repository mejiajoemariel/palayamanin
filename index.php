<?php
declare(strict_types=1);

// Everything except this file and /assets lives OUTSIDE the public folder.
// Git deploy: app/ is inside this folder, blocked by .htaccess. Zip install: app/ sits next to public_html. Subdomain (public_html/palayamanin): app/ sits in domains/<domain>/palayamanin-app/.
foreach ([__DIR__ . '/app', __DIR__ . '/../app', __DIR__ . '/../../palayamanin-app/app'] as $__dir) {
    if (is_file($__dir . '/bootstrap.php')) { require $__dir . '/bootstrap.php'; break; }
}
if (!defined('APP_DIR')) { http_response_code(500); exit('Setup needed: the app folder was not found next to the website folder.'); }

$routes = [
    'login' => 'login', 'logout' => 'logout', 'setup' => 'setup', 'settings' => 'settings',
    'dashboard' => 'dashboard',
    'farms' => 'farms', 'farm_edit' => 'farm_edit', 'parcel_edit' => 'parcel_edit',
    'cycles' => 'cycles', 'cycle_edit' => 'cycle_edit', 'cycle' => 'cycle',
    'expenses' => 'expenses', 'expense_edit' => 'expense_edit', 'receipt' => 'receipt',
    'workers' => 'workers', 'worker_edit' => 'worker_edit', 'slip' => 'slip',
    'report' => 'report', 'tasks' => 'tasks', 'task' => 'task', 'more' => 'more', 'delete' => 'delete', 'quick' => 'quick', 'ping' => 'ping',
];
$public = ['login', 'setup', 'ping'];

$page = (string)($_GET['p'] ?? 'dashboard');
if (!isset($routes[$page])) $page = 'dashboard';

try {
    // First run: create the tables if the database is still empty (same as importing database/schema.sql).
    if (!val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")) {
        foreach (array_filter(array_map('trim', explode(';', preg_replace('/--\s.*$/m', '', (string)file_get_contents(dirname(APP_DIR) . '/database/schema.sql'))))) as $sql) db()->exec($sql);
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
require APP_DIR . '/pages/' . $routes[$page] . '.php';
