<?php
// Dues accumulate from the year a member registered, but never from before the "count dues from" year in Settings.
// am_dues_years records each year a member has paid. One dues payment can cover several years (am_payments.dues_years).
return function (mysqli $con): string {
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS am_dues_years (
        member_id INT NOT NULL,
        year SMALLINT NOT NULL,
        payment_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (member_id, year),
        INDEX (payment_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $exists = mysqli_query($con, "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'am_payments' AND COLUMN_NAME = 'dues_years'");
    if (!mysqli_fetch_row($exists)) mysqli_query($con, "ALTER TABLE am_payments ADD COLUMN dues_years VARCHAR(255) NULL AFTER dues_year");

    // Dues already paid count towards their year.
    mysqli_query($con, "INSERT IGNORE INTO am_dues_years (member_id, year, payment_id)
        SELECT member_id, dues_year, MIN(id) FROM am_payments
        WHERE type = 'dues' AND status = 'paid' AND member_id IS NOT NULL AND dues_year IS NOT NULL
        GROUP BY member_id, dues_year");

    mysqli_query($con, "INSERT IGNORE INTO am_settings (setting_key, setting_value) VALUES ('dues_start_year', '2024')");
    return 'dues owed from the registration year: paid dues years, payments covering several years, "count dues from" setting';
};
