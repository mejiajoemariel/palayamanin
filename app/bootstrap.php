<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);

$configFile = APP_DIR . '/config.php';
if (!is_file($configFile)) {
    require APP_DIR . '/install.php';
    exit;
}
$GLOBALS['config'] = require $configFile;
date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Asia/Manila');

ini_set('display_errors', '0');
error_reporting(E_ALL);

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('palaysess');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/accounts.php';
require APP_DIR . '/lib/finance.php';
require APP_DIR . '/lib/calendar.php';
require APP_DIR . '/lib/upgrade.php';
require APP_DIR . '/lib/health.php';
require APP_DIR . '/lib/growth.php';
require APP_DIR . '/lib/corn.php';
require APP_DIR . '/lib/suggest.php';
require APP_DIR . '/lib/photos.php';
require APP_DIR . '/lib/dashboard.php';
require APP_DIR . '/lib/weather.php';
require APP_DIR . '/lib/reports.php';
require APP_DIR . '/views/partials.php';
