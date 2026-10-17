<?php
// Two-step verification: required for admins; optional (authenticator app) for members.
return function (mysqli $con): string {
    $cols = [
        'totp_secret'    => "ALTER TABLE am_members ADD COLUMN totp_secret VARCHAR(64) NULL AFTER reset_expires",
        'totp_enabled'   => "ALTER TABLE am_members ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER totp_secret",
        'recovery_codes' => "ALTER TABLE am_members ADD COLUMN recovery_codes TEXT NULL AFTER totp_enabled",
    ];
    foreach ($cols as $col => $sql) {
        $exists = mysqli_query($con, "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'am_members' AND COLUMN_NAME = '$col'");
        if (!mysqli_fetch_row($exists)) mysqli_query($con, $sql);
    }
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS am_member_trusted_devices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        selector CHAR(24) NOT NULL UNIQUE,
        validator CHAR(64) NOT NULL,
        label VARCHAR(120) NULL,
        ip_address VARCHAR(45) NULL,
        expires_at DATETIME NOT NULL,
        last_used DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (member_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Every admin must use two-step verification (can be relaxed in Settings → Security).
    mysqli_query($con, "INSERT INTO am_settings (setting_key, setting_value) VALUES ('admin_2fa_required', '1') ON DUPLICATE KEY UPDATE setting_value = '1'");
    return 'member 2FA columns, trusted devices table; admin 2FA now required';
};
