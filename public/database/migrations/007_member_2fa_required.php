<?php
// Two-step verification is now required for every member: a code by email, or an authenticator app with recovery codes.
// Super admins can switch it off or on again in Settings → Security.
return function (mysqli $con): string {
    mysqli_query($con, "INSERT INTO am_settings (setting_key, setting_value) VALUES ('member_2fa_required', '1') ON DUPLICATE KEY UPDATE setting_value = '1'");
    return 'two-step verification required for every member (email code or authenticator app)';
};
