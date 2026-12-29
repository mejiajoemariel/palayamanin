<?php
// Daily task reminder email. Run from a Hostinger cron job (hPanel > Advanced > Cron Jobs), for example every day at 6:00 AM:
//   /usr/bin/php /home/YOUR-USER/domains/YOUR-DOMAIN/app/cron/reminders.php
// Set 'reminder_email' (and 'mail_from', an address on your own domain) in app/config.php.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['REQUEST_METHOD'] = 'GET';
define('APP_DIR', dirname(__DIR__));
$GLOBALS['config'] = require APP_DIR . '/config.php';
date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Asia/Manila');
require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/accounts.php';
require APP_DIR . '/lib/finance.php';
require APP_DIR . '/lib/calendar.php';
require APP_DIR . '/lib/upgrade.php';
require APP_DIR . '/lib/health.php';
require APP_DIR . '/lib/corn.php';

$to = config('reminder_email');
if (!$to) { echo "No reminder_email in config.php; nothing sent.\n"; exit(0); }

$GLOBALS['act_as'] = (int)val('SELECT id FROM users WHERE is_admin = 1 ORDER BY id LIMIT 1'); // only the admin's own crops
$today = date('Y-m-d');
$tasks = array_filter(due_tasks(2), fn($t) => $t['reminded_on'] !== $today);
if (!$tasks) { echo "Nothing due.\n"; exit(0); }

$lines = [];
$crop = null;
foreach ($tasks as $t) {
    $label = $t['season'] . ' ' . $t['year'] . ' · ' . (is_corn($t) ? 'Corn · ' : '') . $t['parcel_name'];
    if ($label !== $crop) { $lines[] = ''; $lines[] = strtoupper($label); $crop = $label; }
    $state = task_state($t) === 'overdue' ? 'OVERDUE ' : (task_state($t) === 'now' ? 'Due now ' : 'Soon    ');
    $lines[] = '- ' . $state . due_text($t) . ': ' . $t['title'] . ($t['key_check'] ? ' (' . key_check_tag($t, (int)$t['key_check']) . ')' : '');
    if ($t['details']) $lines[] = '    ' . $t['details'];
}
$overdue = count(array_filter($tasks, fn($t) => task_state($t) === 'overdue'));
$subject = 'Farm tasks: ' . count($tasks) . ' due' . ($overdue ? ", $overdue overdue" : '');
$body = "Magandang umaga! These farm tasks are due now or in the next 2 days:\n" . implode("\n", $lines)
    . "\n\nOpen Palay Farm Diary to mark them done.\n";
$from = config('mail_from') ?: $to;
$ok = mail($to, $subject, $body, "From: Palay Farm Diary <$from>\r\nContent-Type: text/plain; charset=UTF-8");
if ($ok) {
    $ids = array_map(fn($t) => (int)$t['id'], $tasks);
    q('UPDATE cycle_tasks SET reminded_on = ? WHERE id IN (' . implode(',', $ids) . ')', [$today]);
}
echo ($ok ? 'Sent' : 'FAILED to send') . " reminder for " . count($tasks) . " tasks to $to\n";
