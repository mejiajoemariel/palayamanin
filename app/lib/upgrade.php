<?php
declare(strict_types=1);

function run_sql_file(string $file): void {
    $sql = preg_replace('/--\s.*$/m', '', (string)file_get_contents(dirname(APP_DIR) . '/database/' . $file));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $s) db()->exec($s);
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
