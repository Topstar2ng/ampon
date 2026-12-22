<?php
// The host drops outgoing mail above about 200 an hour per domain, while PHP still reports it as sent.
// Bulk mail (newsletters, message copies) now pauses at Settings → Email → Most emails per hour.
return function (mysqli $con): string {
    mysqli_query($con, "INSERT IGNORE INTO am_settings (setting_key, setting_value) VALUES ('mail_hourly_limit', '150')");
    return 'bulk email capped at 150 an hour (Settings → Email)';
};
