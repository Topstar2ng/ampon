<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/lib/TOTP.php';
require __DIR__ . '/includes/auth_layout.php';

startSecureSession();
$pending = $_SESSION['admin_2fa_pending'] ?? null;
if (!$pending || time() - $pending['at'] > 600) {
    unset($_SESSION['admin_2fa_pending']);
    redirect('/admin/?msg=' . rawurlencode('Please sign in again'));
}
$user = dbOne("SELECT * FROM am_admin_users WHERE id = ? AND totp_enabled = 1 AND is_active = 1", [(int)$pending['id']]);
if (!$user) redirect('/admin/');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = preg_replace('/\s+/', '', (string)($_POST['code'] ?? ''));
    if (!csrfValid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (loginLocked('admin', $user['email'])) {
        $error = 'Too many failed attempts. Please wait 15 minutes.';
    } elseif ((preg_match('/^\d{6}$/', $code) && TOTP::verify($user['totp_secret'], $code)) || (strlen($code) > 6 && useRecoveryCode((int)$user['id'], $code))) {
        clearFailedLogins('admin', $user['email']);
        if (!empty($_POST['remember'])) rememberAdminDevice((int)$user['id']);
        finishAdminLogin($user);
        redirect('/admin/dashboard.php');
    } else {
        recordFailedLogin('admin', $user['email']);
        $error = 'That code didn’t work. Try the current code from your authenticator app.';
    }
}

amAuthTop('Two-step verification', 'Enter the 6-digit code from your authenticator app, or one of your recovery codes.');
amAuthAlert('error', $error);
?>
<form method="post">
  <?= csrfField() ?>
  <div class="am-form-group"><label for="code">Verification code</label><input class="am-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus style="font-size:20px;letter-spacing:.2em;text-align:center"></div>
  <label class="am-check" style="margin-bottom:16px"><input type="checkbox" name="remember" value="1"> Trust this browser for 30 days</label>
  <button class="am-btn am-btn-primary am-btn-block" type="submit">Verify</button>
</form>
<?php amAuthBottom();
