<?php
declare(strict_types=1);

const STAGES = [
    'Land preparation',
    'Seeds and crop establishment',
    'Crop care',
    'Harvest and threshing',
    'Postharvest and selling',
    'General / overhead',
];
const CATEGORIES = [
    'Seeds', 'Labor (cash wages)', 'Machine rental', 'Fertilizer', 'Pesticide / herbicide / molluscicide',
    'Irrigation fee / fuel', 'Harvester / thresher fee', 'Sheller / dryer fee', 'Sacks, hauling, drying', 'Land rent', 'Food for workers', 'Other',
];
const IRRIGATION = ['Irrigated (NIA / communal)', 'Pump / shallow tube well', 'Rainfed', 'Other'];
const METHODS = ['Transplanted', 'Direct seeded (wet)', 'Direct seeded (dry)'];
const PAY_METHODS = ['Cash', 'GCash / Maya', 'Bank transfer', 'Check'];

function config(string $key): mixed { return $GLOBALS['config'][$key] ?? null; }

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . config('db_host') . ';dbname=' . config('db_name') . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        // Hostinger refuses more than 20 new connections in one second (error 2002). Wait a moment and try again.
        for ($try = 1; $pdo === null; $try++) {
            try { $pdo = new PDO($dsn, config('db_user'), config('db_pass'), $options); }
            catch (PDOException $e) {
                if ($try >= 6 || (int)$e->getCode() !== 2002) throw $e;
                usleep(random_int(300, 900) * 1000);
            }
        }
    }
    return $pdo;
}
function q(string $sql, array $params = []): PDOStatement { $s = db()->prepare($sql); $s->execute($params); return $s; }
function all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function one(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r === false ? null : $r; }
function val(string $sql, array $params = []): mixed { $r = q($sql, $params)->fetchColumn(); return $r === false ? null : $r; }

function h(mixed $v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function peso(mixed $n, int $dec = 2): string { $n = (float)$n; return ($n < 0 ? '-₱' : '₱') . number_format(abs($n), $dec); }
function num(mixed $n, int $dec = 2): string { return number_format((float)$n, $dec); }
function dmy(?string $d): string { return $d ? date('M j, Y', strtotime($d)) : ''; }
function url(string $page, array $params = []): string { return '?' . http_build_query(['p' => $page] + $params); }
function redirect(string $to): never { header('Location: ' . $to); exit; }

function flash(?string $msg = null, string $type = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">'; }
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('This form expired. Go back, reload the page and try again.');
    }
}
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

function post_str(string $k, int $max = 255): ?string {
    $v = trim((string)($_POST[$k] ?? ''));
    return $v === '' ? null : mb_substr($v, 0, $max);
}
function post_num(string $k): ?float {
    $v = str_replace([',', '₱', ' '], '', (string)($_POST[$k] ?? ''));
    return ($v === '' || !is_numeric($v)) ? null : (float)$v;
}
function post_int(string $k): ?int { $v = $_POST[$k] ?? ''; return ctype_digit((string)$v) ? (int)$v : null; }
function post_date(string $k): ?string {
    $v = (string)($_POST[$k] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : null;
}
function get_int(string $k): ?int { $v = $_GET[$k] ?? ''; return ctype_digit((string)$v) ? (int)$v : null; }

/** Collects validation errors; render them above the form. */
function require_fields(array $fields): array {
    $errors = [];
    foreach ($fields as $label => $value) if ($value === null || $value === '') $errors[] = "$label is required.";
    return $errors;
}

function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    static $u = null;
    if ($u === null) {
        $r = one("SELECT id, username, name, is_admin, password_hash FROM users WHERE id = ? AND status = 'active'", [$_SESSION['uid']]);
        // A changed password ends every other login.
        $_SESSION['pw'] ??= $r ? hash('sha256', $r['password_hash']) : '';
        if (!$r || !hash_equals($_SESSION['pw'], hash('sha256', $r['password_hash']))) { unset($_SESSION['uid'], $_SESSION['pw']); return null; }
        unset($r['password_hash']);
        $u = $r;
    }
    return $u;
}

function render(string $view, array $vars = [], string $title = ''): void {
    // Background loading of pages for offline use must not swallow a message meant for the next real page.
    $flash = isset($_SERVER['HTTP_X_OFFLINE_WARM']) ? null : flash();
    $content = (static function (string $__view, array $__vars): string {
        extract($__vars, EXTR_SKIP);
        ob_start();
        require APP_DIR . '/views/' . $__view . '.php';
        return (string)ob_get_clean();
    })($view, $vars);
    require APP_DIR . '/views/layout.php';
}

function opts(array $items, mixed $selected, bool $assoc = false): string {
    $out = '';
    foreach ($items as $k => $label) {
        $v = $assoc ? $k : $label;
        $out .= '<option value="' . h($v) . '"' . ((string)$v === (string)$selected ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    return $out;
}

function cycle_label(array $c): string {
    return $c['season'] . ' ' . $c['year'] . ' · ' . (is_corn($c) ? 'Corn · ' : '') . ($c['parcel_name'] ?? '') . ($c['variety'] ? ' · ' . $c['variety'] : '');
}
function cycles_list(bool $activeOnly = false): array {
    return all('SELECT c.*, p.name AS parcel_name, f.name AS farm_name FROM crop_cycles c
        JOIN parcels p ON p.id = c.parcel_id JOIN farms f ON f.id = p.farm_id WHERE f.user_id = ? '
        . ($activeOnly ? "AND c.status <> 'Closed' " : '') .
        'ORDER BY c.year DESC, c.season, p.name', [uid()]);
}
function get_cycle(int $id): ?array {
    return one('SELECT c.*, p.name AS parcel_name, p.area_ha AS parcel_area, f.name AS farm_name FROM crop_cycles c
        JOIN parcels p ON p.id = c.parcel_id JOIN farms f ON f.id = p.farm_id WHERE c.id = ? AND f.user_id = ?', [$id, uid()]);
}
/** Palay only. Corn is always planted straight in the field. */
function is_transplanted(array $c): bool { return !is_corn($c) && str_starts_with((string)($c['planting_method'] ?? ''), 'Transplanted'); }

/** 'transplanted', 'sown' or 'planted'; with $ing 'transplanting', 'sowing' or 'planting'. */
function plant_word(array $c, bool $ing = false): string {
    return is_transplanted($c) ? ($ing ? 'transplanting' : 'transplanted') : (is_corn($c) ? ($ing ? 'planting' : 'planted') : ($ing ? 'sowing' : 'sown'));
}

/**
 * Crop age for a cycle. Transplanted: days after transplanting (DAT). Direct seeded: days after sowing (DAS). Corn: days after planting (DAP).
 * Expected harvest counts maturity days from sowing. For a transplanted crop without a seedbed sowing date,
 * sowing is estimated as 21 days before transplanting (typical seedling age) and the result is marked as an estimate.
 */
function crop_age(array $c, ?string $today = null): ?array {
    if (empty($c['planting_date'])) return null;
    $today ??= date('Y-m-d');
    $diff = fn(string $a, string $b) => (int)round((strtotime($b) - strtotime($a)) / 86400);
    $tp = is_transplanted($c);
    $days = $diff($c['planting_date'], $today);
    $estimated = false;
    if (!$tp) $sow = $c['planting_date'];
    elseif (!empty($c['sowing_date'])) $sow = $c['sowing_date'];
    else { $sow = date('Y-m-d', strtotime($c['planting_date'] . ' -21 days')); $estimated = true; }
    $das = $diff($sow, $today);
    $mat = (int)($c['maturity_days'] ?? 0) ?: (is_corn($c) ? (int)(corn_hybrid($c['variety'] ?? null)['days'] ?? 0) : 0);
    [$unit, $long] = $tp ? ['DAT', 'days after transplanting'] : (is_corn($c) ? ['DAP', 'days after planting'] : ['DAS', 'days after sowing']);
    return [
        'days' => $days, 'unit' => $unit, 'long' => $long,
        'das' => $das, 'das_known' => !$estimated, 'transplanted' => $tp,
        'harvest_date' => $mat ? date('Y-m-d', strtotime($sow . " +$mat days")) : null,
        'days_to_harvest' => $mat ? $mat - $das : null, 'pct' => $mat ? max(0, min(100, $das / $mat * 100)) : null,
        'estimated' => $estimated,
    ];
}

/** Short HTML badge like "45 DAT". */
function age_badge(array $c): string {
    $a = crop_age($c);
    if (!$a || ($c['status'] ?? 'Active') !== 'Active') return '';
    if ($a['days'] < 0) return '<span class="age-badge soon">' . ($a['transplanted'] ? 'Transplant' : ucfirst(plant_word($c, true))) . ' in ' . -$a['days'] . ' d</span>';
    return '<span class="age-badge" title="' . h($a['long']) . '"><b>' . $a['days'] . '</b> ' . $a['unit'] . '</span>';
}

/** Screens the phone keeps for reading without signal (see sw.js). */
function offline_pages(): array {
    $urls = array_map(fn($p) => url($p), ['dashboard', 'expense_edit', 'tasks', 'cycles', 'quick', 'more', 'expenses', 'workers', 'report', 'farms', 'guide', ...(has_diary() ? ['diary'] : [])]);
    foreach (['varieties', 'parcels', 'costs', 'crops'] as $v) $urls[] = url('report', ['view' => $v]);
    $current = cycles_list(true);
    if (array_filter($current, 'is_corn')) $urls[] = url('guide', ['crop' => 'corn']);
    foreach (array_slice($current, 0, 6) as $c) {
        foreach (['summary', 'calendar', 'checks', ...(has_diary() ? ['growth', 'diary'] : []), 'expenses', 'workers', 'harvest', 'sales'] as $tab) $urls[] = url('cycle', ['id' => $c['id'], 'tab' => $tab]);
    }
    return $urls;
}

function not_found(): never { http_response_code(404); render('message', ['heading' => 'Not found', 'text' => 'That record does not exist or was deleted.'], 'Not found'); exit; }
