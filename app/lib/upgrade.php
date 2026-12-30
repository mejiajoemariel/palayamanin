<?php
declare(strict_types=1);

/** $again: skip columns an interrupted earlier run already added (MySQL error 1060). */
function run_sql_file(string $file, bool $again = false): void {
    $sql = preg_replace('/--\s.*$/m', '', (string)file_get_contents(dirname(APP_DIR) . '/database/' . $file));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $s) {
        try { db()->exec($s); }
        catch (PDOException $e) { if (!$again || ($e->errorInfo[1] ?? 0) !== 1060) throw $e; }
    }
}

/**
 * Adds the Phase 3 tables the first time the updated app runs. The file only holds CREATE TABLE IF NOT EXISTS,
 * so existing records are never touched. If it fails, the rest of the app keeps working and the reason is in the PHP error log.
 */
function upgrade_db(): bool {
    $ready = fn() => (bool)val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'photos'");
    if ($ready()) return true;
    try {
        q("SELECT GET_LOCK('palay_upgrade', 10)")->fetchAll(); // several pages can load at once
        if (!$ready()) run_sql_file('migrate-004-phase3.sql');
        q("SELECT RELEASE_LOCK('palay_upgrade')")->fetchAll();
        return $ready();
    } catch (PDOException $e) {
        error_log('Phase 3 upgrade: ' . $e->getMessage());
        return false;
    }
}

/** False only when the new tables could not be created. */
function has_diary(): bool { static $ok = null; return $ok ??= upgrade_db(); }

/**
 * Corn needs a few extra columns. They are added once, on the first visit after the update. Crops already saved become 'palay' by default.
 * Until that works, the app stays palay-only and everything else keeps running.
 */
function has_corn(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    if (!has_diary()) return $ok = false;
    $ready = fn() => (bool)val("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'crop_cycles' AND column_name = 'crop'");
    if ($ready()) return $ok = true;
    try {
        q("SELECT GET_LOCK('palay_upgrade', 10)")->fetchAll();
        if (!$ready()) run_sql_file('migrate-005-corn.sql', true);
        q("SELECT RELEASE_LOCK('palay_upgrade')")->fetchAll();
        return $ok = $ready();
    } catch (PDOException $e) {
        error_log('Corn upgrade: ' . $e->getMessage());
        return $ok = false;
    }
}

/** Phase 4 adds a farm location, parcel outlines and the weather store. Until that works, the map shows blocks and there is no weather. */
function has_map(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    $ready = fn() => (bool)val("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'parcels' AND column_name = 'outline'");
    if ($ready()) return $ok = true;
    try {
        q("SELECT GET_LOCK('palay_upgrade', 10)")->fetchAll();
        if (!$ready()) run_sql_file('migrate-006-dashboard.sql', true);
        q("SELECT RELEASE_LOCK('palay_upgrade')")->fetchAll();
        return $ok = $ready();
    } catch (PDOException $e) {
        error_log('Dashboard upgrade: ' . $e->getMessage());
        return $ok = false;
    }
}
