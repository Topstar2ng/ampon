<?php
// =============================================================================
// Database migration runner.
// Each file in database/migrations/ returns function (mysqli $con): string.
// Files run once, in filename order, and are recorded in am_migrations.
// A migration throws on failure; the runner stops at the first failure.
//
// CLI:  php database/migrate.php            (add a host, e.g. ampon.techdavez.com, for URLs)
// Web:  /admin/migrate.php (super admin)
// =============================================================================
declare(strict_types=1);

function amMigrationFiles(): array
{
    $files = glob(__DIR__ . '/migrations/*.php') ?: [];
    sort($files, SORT_STRING);
    return $files;
}

function amAppliedMigrations(mysqli $con): array
{
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS am_migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL UNIQUE,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = [];
    $r = mysqli_query($con, "SELECT migration FROM am_migrations");
    while ($r && $row = mysqli_fetch_row($r)) $done[$row[0]] = true;
    return $done;
}

function amPendingMigrations(mysqli $con): array
{
    $done = amAppliedMigrations($con);
    return array_values(array_filter(amMigrationFiles(), fn($f) => !isset($done[basename($f, '.php')])));
}

/** @return array<int, array{name: string, ok: bool, message: string}> */
function amRunMigrations(mysqli $con): array
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $results = [];
    foreach (amPendingMigrations($con) as $file) {
        $name = basename($file, '.php');
        try {
            $migration = require $file;
            $message   = (string)$migration($con);
            $stmt = mysqli_prepare($con, "INSERT INTO am_migrations (migration) VALUES (?)");
            mysqli_stmt_bind_param($stmt, 's', $name);
            mysqli_stmt_execute($stmt);
            $results[] = ['name' => $name, 'ok' => true, 'message' => $message];
        } catch (Throwable $e) {
            $results[] = ['name' => $name, 'ok' => false, 'message' => $e->getMessage()];
            break;
        }
    }
    mysqli_report(MYSQLI_REPORT_OFF);
    return $results;
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    if (!empty($argv[1])) define('CLI_HOST', $argv[1]);
    require dirname(__DIR__) . '/includes/functions.php';
    if (!db()) { fwrite(STDERR, "Database connection failed\n"); exit(1); }
    $results = amRunMigrations(db());
    if (!$results) echo "Nothing to migrate.\n";
    foreach ($results as $r) echo ($r['ok'] ? '[ok]   ' : '[FAIL] ') . $r['name'] . ($r['message'] ? " — {$r['message']}" : '') . "\n";
    exit(in_array(false, array_column($results, 'ok'), true) ? 1 : 0);
}
