<?php
declare(strict_types=1);

/*
 * Accounts. Anyone can sign up, and each account sees only its own records.
 * farms, workers and expenses hold user_id. Everything else belongs to an account through its crop, parcel and farm.
 * Rules for new code: lists must be limited to uid(), inserts into those three tables must set user_id,
 * and any record id that comes from a link or form must go through own_row().
 */

/** The account whose records may be read and changed. 0 (matches nothing) when nobody is logged in. */
function uid(): int { return (int)($GLOBALS['act_as'] ?? current_user()['id'] ?? 0); }
function is_admin(): bool { return (bool)(current_user()['is_admin'] ?? false); }

const VIA_CYCLE = 'JOIN crop_cycles oc ON oc.id = t.cycle_id JOIN parcels op ON op.id = oc.parcel_id JOIN farms o ON o.id = op.farm_id';
const VIA_DIARY = 'JOIN diary_entries od ON od.id = t.diary_id JOIN crop_cycles oc ON oc.id = od.cycle_id JOIN parcels op ON op.id = oc.parcel_id JOIN farms o ON o.id = op.farm_id';
const OWNED = [
    'farms' => '', 'workers' => '', 'expenses' => '',
    'parcels' => 'JOIN farms o ON o.id = t.farm_id',
    'crop_cycles' => 'JOIN parcels op ON op.id = t.parcel_id JOIN farms o ON o.id = op.farm_id',
    'cycle_workers' => VIA_CYCLE, 'cash_advances' => VIA_CYCLE, 'worker_payouts' => VIA_CYCLE, 'harvests' => VIA_CYCLE, 'sales' => VIA_CYCLE,
    'cycle_tasks' => VIA_CYCLE, 'growth_logs' => VIA_CYCLE, 'diary_entries' => VIA_CYCLE, 'photos' => VIA_CYCLE,
    'payments' => 'JOIN sales os ON os.id = t.sale_id JOIN crop_cycles oc ON oc.id = os.cycle_id JOIN parcels op ON op.id = oc.parcel_id JOIN farms o ON o.id = op.farm_id',
    'diary_checks' => VIA_DIARY, 'treatments' => VIA_DIARY,
];
/** One record by id, or null when it does not exist or belongs to another account. */
function own_row(string $table, ?int $id): ?array {
    if (!$id) return null;
    $join = OWNED[$table];
    return one("SELECT t.* FROM $table t $join WHERE t.id = ? AND " . ($join === '' ? 't' : 'o') . '.user_id = ?', [$id, uid()]);
}
function own_count(string $table): int {
    $join = OWNED[$table];
    return (int)val("SELECT COUNT(*) FROM $table t $join WHERE " . ($join === '' ? 't' : 'o') . '.user_id = ?', [uid()]);
}

/**
 * One-time change from a single-owner app to accounts. Existing records go to the first account, which also becomes the admin.
 * Every step can be repeated, and expenses.user_id is made required last, so a half-finished change is picked up again.
 * The app must not run without this: a missing owner column would mix up people's records.
 */
function accounts_ready(): bool {
    $done = fn() => val("SELECT is_nullable FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'expenses' AND column_name = 'user_id'") === 'NO';
    if ($done()) return true;
    try {
        if (!(int)val("SELECT GET_LOCK('palay_accounts', 30)")) return false;
        if (!$done()) upgrade_accounts();
        q("SELECT RELEASE_LOCK('palay_accounts')")->fetchAll();
        return $done();
    } catch (PDOException $e) {
        error_log('Accounts upgrade: ' . $e->getMessage());
        return false;
    }
}
function upgrade_accounts(): void {
    $add = function (string $table, string $col, string $def): void {
        if (!val('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$table, $col])) db()->exec("ALTER TABLE $table ADD COLUMN $col $def");
    };
    $add('users', 'name', 'VARCHAR(120) NULL');
    $add('users', 'email', 'VARCHAR(190) NULL');
    $add('users', 'is_admin', 'TINYINT(1) NOT NULL DEFAULT 0');
    $add('users', 'status', "ENUM('active','off') NOT NULL DEFAULT 'active'");
    $add('users', 'reset_hash', 'CHAR(64) NULL');
    $add('users', 'reset_expires', 'DATETIME NULL');
    $add('users', 'last_login', 'DATETIME NULL');
    $add('login_attempts', 'kind', "VARCHAR(10) NOT NULL DEFAULT 'login'");
    $add('login_attempts', 'username', 'VARCHAR(190) NULL');
    if (!val('SELECT COUNT(*) FROM users WHERE is_admin = 1')) q('UPDATE users SET is_admin = 1 ORDER BY id LIMIT 1');
    $owner = val('SELECT MIN(id) FROM users');
    foreach (['farms', 'workers', 'expenses'] as $t) {
        $add($t, 'user_id', 'INT UNSIGNED NULL AFTER id');
        if ($owner) q("UPDATE $t SET user_id = ? WHERE user_id IS NULL", [$owner]);
        if (!val("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema = DATABASE() AND table_name = ? AND column_name = 'user_id' AND referenced_table_name = 'users'", [$t])) {
            db()->exec("ALTER TABLE $t ADD CONSTRAINT {$t}_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT");
        }
        db()->exec("ALTER TABLE $t MODIFY user_id INT UNSIGNED NOT NULL");
    }
}

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
/** How many tries of one kind came from this connection, or for one username when given, in the last minutes. */
function tries(string $kind, int $minutes, ?string $username = null, bool $anyIp = false): int {
    $sql = "SELECT COUNT(*) FROM login_attempts WHERE kind = ? AND attempted_at > NOW() - INTERVAL $minutes MINUTE"; $p = [$kind];
    if (!$anyIp) { $sql .= ' AND ip = ?'; $p[] = client_ip(); }
    if ($username !== null) { $sql .= ' AND username = ?'; $p[] = $username; }
    return (int)val($sql, $p);
}
function note_try(string $kind, ?string $username = null): void {
    q('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    q('INSERT INTO login_attempts (ip, kind, username) VALUES (?,?,?)', [client_ip(), $kind, $username]);
}

function log_in(array $u): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['pw'] = hash('sha256', $u['password_hash']);
    q('UPDATE users SET last_login = NOW() WHERE id = ?', [$u['id']]);
}
/** Changing the password logs out every other device and cancels any reset link. */
function set_password(int $userId, string $password): void {
    q('UPDATE users SET password_hash = ?, reset_hash = NULL, reset_expires = NULL WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
}
function password_errors(string $p, string $again): array {
    $e = [];
    if (strlen($p) < 10) $e[] = 'Use a password of at least 10 characters.';
    if (strlen($p) > 72) $e[] = 'Use a shorter password (up to 72 characters).';
    if ($p !== $again) $e[] = 'The two passwords do not match.';
    return $e;
}

function site_url(): string {
    if (config('base_url')) return rtrim((string)config('base_url'), '/') . '/';
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . $host . rtrim(dirname((string)$_SERVER['SCRIPT_NAME']), '/') . '/';
}
/** Makes a one-time link for choosing a new password. Only its hash is stored. */
function reset_link(int $userId, int $hours): string {
    $token = bin2hex(random_bytes(32));
    q('UPDATE users SET reset_hash = ?, reset_expires = NOW() + INTERVAL ' . $hours . ' HOUR WHERE id = ?', [hash('sha256', $token), $userId]);
    return site_url() . url('reset', ['t' => $token]);
}
function send_reset_mail(array $u): bool {
    $from = config('mail_from') ?: 'noreply@' . preg_replace('/:\d+$/', '', (string)parse_url(site_url(), PHP_URL_HOST));
    $body = 'Hello ' . ($u['name'] ?: $u['username']) . ",\n\nSomeone asked for a new password for your " . config('app_name') . " account.\nYour username is: {$u['username']}\n\n"
        . "Open this link within 1 hour to choose a new password:\n" . reset_link((int)$u['id'], 1) . "\n\nIf this was not you, ignore this email. Your password stays the same.\n";
    $ok = mail($u['email'], 'Choose a new password', $body, 'From: ' . config('app_name') . " <$from>\r\nContent-Type: text/plain; charset=UTF-8");
    if (!$ok) error_log('Password reset email could not be sent.');
    return $ok;
}

/** Problem text when this account's photos and receipts have used up its space, else null. The admin has no limit. */
function storage_full(): ?string {
    if (is_admin()) return null;
    $max = (int)(config('max_storage_mb') ?: 300);
    $files = array_column(all('SELECT receipt_file AS file FROM expenses WHERE user_id = ? AND receipt_file IS NOT NULL', [uid()]), 'file');
    if (has_diary()) $files = [...$files, ...array_column(all('SELECT t.file FROM photos t ' . VIA_CYCLE . ' WHERE o.user_id = ?', [uid()]), 'file')];
    $sum = 0;
    foreach ($files as $f) $sum += (int)@filesize(config('upload_dir') . '/' . basename((string)$f));
    return $sum >= $max * 1048576 ? "Your account has used its $max MB for photos and receipts. Delete some old photos first." : null;
}
