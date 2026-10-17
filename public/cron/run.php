<?php
// Scheduled jobs. cPanel → Cron Jobs, every 5 minutes:
//   */5 * * * * /usr/local/bin/php /home/techkyff/ampon.techdavez.com/cron/run.php ampon.techdavez.com >/dev/null 2>&1
// (on production use the ampon.org document root and host)
// - continues any newsletter that is still sending
// - re-checks recent unfinished Paystack checkouts
// - removes visitor IP addresses older than Settings → analytics_ip_days
// - tidies expired tokens and old rate-limit rows
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!empty($argv[1])) define('CLI_HOST', $argv[1]);
require dirname(__DIR__) . '/includes/functions.php';
if (!dbReady()) exit(1);

foreach (dbAll("SELECT id FROM am_newsletters WHERE status = 'sending'") as $n) {
    $deadline = time() + 200;
    do { $r = newsletterSendBatch((int)$n['id'], 40); } while ($r['remaining'] > 0 && time() < $deadline);
}

if (paystackEnabled()) {
    foreach (dbAll("SELECT reference FROM am_payments WHERE method = 'paystack' AND status = 'pending' AND created_at BETWEEN NOW() - INTERVAL 2 DAY AND NOW() - INTERVAL 10 MINUTE LIMIT 20") as $p) {
        paystackVerify($p['reference']);
    }
    // Checkouts abandoned for more than 2 days are closed.
    dbRun("UPDATE am_payments SET status = 'cancelled' WHERE method = 'paystack' AND status = 'pending' AND created_at < NOW() - INTERVAL 2 DAY");
}

$ipDays = max(1, (int)getSetting('analytics_ip_days', '90'));
dbRun("UPDATE am_analytics SET ip_address = NULL WHERE ip_address IS NOT NULL AND created_at < NOW() - INTERVAL ? DAY", [$ipDays]);
dbRun("DELETE FROM am_rate_limits WHERE created_at < NOW() - INTERVAL 2 DAY");
dbRun("DELETE FROM am_login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY");
dbRun("DELETE FROM am_admin_trusted_devices WHERE expires_at < NOW()");
dbRun("UPDATE am_members SET reset_token = NULL, reset_expires = NULL WHERE reset_expires < NOW()");
setSetting('cron_last_run', date('Y-m-d H:i:s'));
