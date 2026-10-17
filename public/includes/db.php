<?php
/**
 * Database connection and query helpers (mysqli, prepared statements).
 * The public site keeps working from config.php fallbacks if the database is unavailable.
 */
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_OFF);
$con = null;
if (defined('DB_NAME')) {
    $con = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, defined('DB_PORT') ? DB_PORT : 3306) ?: null;
    if ($con) {
        mysqli_set_charset($con, 'utf8mb4');
        // One clock for PHP and MySQL (West Africa Time).
        mysqli_query($con, "SET time_zone = '" . date('P') . "'");
    } else {
        error_log('AMPON DB connection failed: ' . mysqli_connect_error());
    }
}

function db(): ?mysqli
{
    global $con;
    return $con;
}

function dbStmt(string $sql, array $params = []): ?mysqli_stmt
{
    $con = db();
    if (!$con) return null;
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) { error_log('SQL prepare failed: ' . mysqli_error($con) . " — $sql"); return null; }
    if ($params) {
        $types = '';
        foreach ($params as $p) $types .= is_int($p) || is_bool($p) ? 'i' : (is_float($p) ? 'd' : 's');
        $params = array_map(fn($p) => is_bool($p) ? (int)$p : $p, $params);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) { error_log('SQL execute failed: ' . mysqli_stmt_error($stmt) . " — $sql"); return null; }
    return $stmt;
}

function dbAll(string $sql, array $params = []): array
{
    $stmt = dbStmt($sql, $params);
    if (!$stmt) return [];
    $res = mysqli_stmt_get_result($stmt);
    return $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
}

function dbOne(string $sql, array $params = []): ?array
{
    return dbAll($sql, $params)[0] ?? null;
}

function dbValue(string $sql, array $params = []): mixed
{
    $row = dbOne($sql, $params);
    return $row ? reset($row) : null;
}

/** Runs a write; returns the insert id, else affected rows, or false on failure. */
function dbRun(string $sql, array $params = []): int|false
{
    $stmt = dbStmt($sql, $params);
    if (!$stmt) return false;
    $id = mysqli_insert_id(db());
    return $id ?: mysqli_stmt_affected_rows($stmt);
}

/** Whether a table exists (lets the site run before migrations). */
function dbReady(): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;
    return $ready = db() !== null && dbValue("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'am_settings'") > 0;
}

// ---------------------------------------------------------------- Settings

function getSetting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        if (dbReady()) {
            foreach (dbAll("SELECT setting_key, setting_value FROM am_settings") as $r) $cache[$r['setting_key']] = (string)$r['setting_value'];
        }
    }
    if (func_num_args() === 0) return '';
    return isset($cache[$key]) && $cache[$key] !== '' ? $cache[$key] : $default;
}

function setSetting(string $key, string $value): void
{
    dbRun("INSERT INTO am_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [$key, $value]);
}
