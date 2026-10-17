<?php
// Creates (or re-invites) an admin and prints a one-time set-password link.
//   php database/create-admin.php <email> "<Name>" [role] [host]
//   e.g. php database/create-admin.php admin@ampon.org "Secretariat" super_admin ampon.techdavez.com
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!empty($argv[4])) define('CLI_HOST', $argv[4]);
require dirname(__DIR__) . '/includes/functions.php';

[$email, $name, $role] = [strtolower(trim($argv[1] ?? '')), trim($argv[2] ?? ''), $argv[3] ?? 'super_admin'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !isset(ADMIN_ROLES[$role])) {
    fwrite(STDERR, "Usage: php database/create-admin.php <email> \"<Name>\" [" . implode('|', array_keys(ADMIN_ROLES)) . "] [host]\n");
    exit(1);
}
$id = (int)dbValue("SELECT id FROM am_admin_users WHERE email = ?", [$email]);
if ($id) dbRun("UPDATE am_admin_users SET role = ?, is_active = 1, name = COALESCE(NULLIF(?, ''), name) WHERE id = ?", [$role, $name, $id]);
else $id = (int)dbRun("INSERT INTO am_admin_users (email, name, role) VALUES (?, ?, ?)", [$email, $name, $role]);
logActivity('system', null, 'CLI', 'admin.created', 'admin', $id, "$email as $role");
echo "Admin #$id ($role). Set the password within 72 hours:\n" . adminPasswordLink($id, 72) . "\n";
