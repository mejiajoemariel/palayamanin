<?php
/** @var string $content @var string $title @var ?array $flash */
$user = current_user();
$cur = (string)($_GET['p'] ?? 'dashboard');
$nav = [
    'dashboard' => ['Home', 'M3 11l9-8 9 8M5 10v10h14V10'],
    'cycles' => ['Crops', 'M12 21V9m0 0c0-4 3-6 7-6 0 4-3 6-7 6zm0 4c0-3-2-5-6-5 0 3 2 5 6 5z'],
    'tasks' => ['Tasks', 'M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2'],
    'diary' => ['Diary', 'M6 4h12v16H6zM9 8h6M9 12h6'],
    'expenses' => ['Expenses', 'M4 6h16v12H4zM4 10h16M8 15h3'],
    'workers' => ['Workers', 'M16 19v-1a4 4 0 00-8 0v1M12 11a3 3 0 100-6 3 3 0 000 6z'],
    'report' => ['Reports', 'M4 19h16M7 16V9m5 7V5m5 11v-4'],
];
$phoneNav = ['dashboard' => $nav['dashboard'], 'cycles' => $nav['cycles'], 'tasks' => $nav['tasks'], 'more' => ['More', 'M5 12h.01M12 12h.01M19 12h.01']];
$active = match (true) {
    in_array($cur, ['cycle', 'cycle_edit', 'slip'], true) => 'cycles',
    in_array($cur, ['expense_edit'], true) => 'expenses',
    in_array($cur, ['worker_edit'], true) => 'workers',
    in_array($cur, ['farms', 'farm_edit', 'parcel_edit'], true) => 'farms',
    $cur === 'task' => 'tasks',
    in_array($cur, ['diary_edit', 'diary_entry', 'photos', 'guide'], true) => 'diary',
    default => $cur,
};
$icon = fn(string $d) => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $d . '"/></svg>';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title ? $title . ' · ' : '') ?><?= h(config('app_name')) ?></title>
<link rel="stylesheet" href="assets/app.css?v=13">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<meta name="theme-color" content="#ffffff">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Palay Diary">
</head>
<body class="<?= $user ? 'has-nav' : 'no-nav' ?>"<?php if ($user): ?> data-user="<?= h($user['username']) ?>"<?= $user['is_admin'] ? ' data-admin' : '' ?> data-offline-pages="<?= h(json_encode(offline_pages())) ?>"<?php endif; ?>>
<?php if ($user): ?>
<header class="topbar">
  <a class="brand" href="<?= url('dashboard') ?>">Palay <span>Farm Diary</span></a>
  <nav class="desk-nav" aria-label="Main">
    <?php foreach ($nav as $k => [$label]): ?>
      <a href="<?= url($k) ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= h($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= url('farms') ?>" class="<?= $active === 'farms' ? 'on' : '' ?>">Farms</a>
  </nav>
  <div class="top-actions">
    <a class="btn small primary desk-only" href="<?= url('quick') ?>">+ Record</a>
    <a class="btn small ghost" href="<?= url('settings') ?>" aria-label="Settings">⚙</a>
  </div>
</header>
<?php endif; ?>
<main class="page">
  <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>" role="status"><?= h($flash['msg']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<?php if ($user): ?>
<nav class="bottom-nav" aria-label="Main">
  <?php $i = 0; $phoneActive = isset($phoneNav[$active]) ? $active : (in_array($active, ['diary', 'expenses', 'workers', 'report', 'farms', 'settings', 'accounts'], true) ? 'more' : $active);
  foreach ($phoneNav as $k => [$label, $d]): ?>
    <?php if ($i++ === 2): ?>
      <a href="<?= url('quick') ?>" class="fab" aria-label="Record something">+</a>
    <?php endif; ?>
    <a href="<?= url($k) ?>" class="<?= $phoneActive === $k ? 'on' : '' ?>"><?= $icon($d) ?><span><?= h($label) ?></span></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<script src="assets/app.js?v=13"></script>
<script src="assets/pwa.js?v=13"></script>
</body>
</html>
