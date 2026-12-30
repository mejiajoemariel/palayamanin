<?php
// First-run installer: shown only while app/config.php does not exist.
// It asks for the Hostinger MySQL details, tests them, then writes app/config.php.
// For safety it only accepts a database on this same server (localhost), so nobody else can point the app at their own database.
declare(strict_types=1);

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$error = null;
$v = ['db_host' => 'localhost', 'db_name' => '', 'db_user' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $pass = (string)($_POST['db_pass'] ?? '');
    if (!in_array($v['db_host'], ['localhost', '127.0.0.1', '::1'], true)) {
        $error = 'The database must be on this server. Use localhost.';
    } elseif ($v['db_name'] === '' || $v['db_user'] === '' || $pass === '') {
        $error = 'Fill in the database name, user and password.';
    } else {
        try {
            new PDO('mysql:host=' . $v['db_host'] . ';dbname=' . $v['db_name'] . ';charset=utf8mb4', $v['db_user'], $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $config = [
                'db_host' => $v['db_host'], 'db_name' => $v['db_name'], 'db_user' => $v['db_user'], 'db_pass' => $pass,
                'app_name' => 'Palay Farm Diary', 'timezone' => 'Asia/Manila', 'max_upload_mb' => 5,
                'reminder_email' => '', 'mail_from' => '',
            ];
            $php = "<?php\n// Written by the first-run setup on " . date('Y-m-d H:i') . ". Keep this file private.\n\$config = " . var_export($config, true)
                . ";\n\$config['upload_dir'] = __DIR__ . '/../storage/uploads';\nreturn \$config;\n";
            if (file_exists(APP_DIR . '/config.php') || @file_put_contents(APP_DIR . '/config.php', $php, LOCK_EX) === false) {
                $error = 'Could not save app/config.php. Check that the app folder is writable, or create the file by hand from config.sample.php.';
            } else {
                @chmod(APP_DIR . '/config.php', 0600);
                header('Location: ?p=setup');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Could not connect with these details. Check the database name, user and password in hPanel → Databases.';
        }
    }
}
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Connect the database · Palay Farm Diary</title>
<link rel="stylesheet" href="assets/app.css?v=13"></head>
<body class="no-nav"><main class="page"><div class="auth"><div class="card">
<div class="brand big">Palay <span>Farm Diary</span></div>
<h1>Connect the database</h1>
<p class="muted">One-time setup. Copy these details from hPanel → Databases → MySQL Databases.</p>
<?php if ($error): ?><div class="flash err" role="alert"><?= $h($error) ?></div><?php endif; ?>
<form method="post" class="stack" autocomplete="off">
  <label>Database host<input name="db_host" id="db_host" value="<?= $h($v['db_host']) ?>" required></label>
  <label>Database name<input name="db_name" id="db_name" value="<?= $h($v['db_name']) ?>" placeholder="u123456789_palay" required></label>
  <label>Database user<input name="db_user" id="db_user" value="<?= $h($v['db_user']) ?>" placeholder="u123456789_palay" required></label>
  <label>Database password<input type="password" name="db_pass" id="db_pass" required></label>
  <button class="btn primary" type="submit">Connect and continue</button>
</form>
</div></div></main></body></html>
