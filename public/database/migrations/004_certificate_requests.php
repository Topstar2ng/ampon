<?php
// Certificate requests: members apply and pay for their membership certificate (hard and soft copy),
// the secretariat prints and issues it. Fee, processing charge and dues rule live in Settings → Certificates.
return function (mysqli $con): string {
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS am_certificate_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        status VARCHAR(12) NOT NULL DEFAULT 'unpaid',
        name_on_certificate VARCHAR(200) NULL,
        delivery_address VARCHAR(500) NULL,
        phone VARCHAR(40) NULL,
        fee DECIMAL(12,2) NOT NULL DEFAULT 0,
        charge DECIMAL(12,2) NOT NULL DEFAULT 0,
        payment_id INT NULL,
        legacy TINYINT(1) NOT NULL DEFAULT 0,
        admin_note VARCHAR(500) NULL,
        paid_at DATETIME NULL,
        issued_at DATETIME NULL,
        issued_by INT NULL,
        delivered_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (member_id), INDEX (status), INDEX (payment_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    foreach (['cert_fee' => '3000', 'cert_charge_enabled' => '1', 'cert_charge_percent' => '9', 'cert_require_dues' => '1'] as $k => $v) {
        mysqli_query($con, "INSERT IGNORE INTO am_settings (setting_key, setting_value) VALUES ('$k', '$v')");
    }

    // Old portal history: members whose certificate number came from the old portal already hold a certificate;
    // members who paid there (confirmed) but were not yet numbered are waiting for theirs.
    $issued = $paid = 0;
    if (!mysqli_fetch_row(mysqli_query($con, "SELECT 1 FROM am_certificate_requests WHERE legacy = 1 LIMIT 1"))) {
        mysqli_query($con, "INSERT INTO am_certificate_requests (member_id, status, legacy, issued_at, created_at)
            SELECT id, 'issued', 1, COALESCE(approved_at, created_at), COALESCE(approved_at, created_at) FROM am_members
            WHERE source = 'import' AND status = 'approved' AND membership_no LIKE 'MMPN/%'");
        $issued = mysqli_affected_rows($con);
        mysqli_query($con, "INSERT INTO am_certificate_requests (member_id, status, legacy, paid_at, admin_note, created_at)
            SELECT id, 'paid', 1, created_at, 'Paid on the old portal', created_at FROM am_members
            WHERE source = 'import' AND status = 'approved' AND membership_no NOT LIKE 'MMPN/%' AND notes LIKE '%Certificate payment%confirmed by admin%'");
        $paid = mysqli_affected_rows($con);
    }
    return "certificate requests table and settings; old portal: $issued issued, $paid paid awaiting issue";
};
