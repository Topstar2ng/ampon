<?php
/** Second sign-in step for members who have two-step verification on. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/lib/TOTP.php';
require __DIR__ . '/_layout.php';

startSecureSession();
$pending = $_SESSION['member_2fa_pending'] ?? null;
if (!$pending || time() - $pending['at'] > 600) {
    unset($_SESSION['member_2fa_pending']);
    redirect('/portal/login?msg=' . rawurlencode('Please sign in again.'));
}
$m = dbOne("SELECT * FROM am_members WHERE id = ? AND totp_enabled = 1", [(int)$pending['id']]);
if (!$m) { unset($_SESSION['member_2fa_pending']); redirect('/portal/login'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = preg_replace('/\s+/', '', (string)($_POST['code'] ?? ''));
    if (!csrfValid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (loginLocked('member', $m['email'])) {
        $error = 'Too many failed attempts. Please wait 15 minutes.';
    } elseif ((preg_match('/^\d{6}$/', $code) && TOTP::verify((string)$m['totp_secret'], $code))
           || (strlen($code) > 6 && useMemberRecoveryCode((int)$m['id'], $code))) {
        clearFailedLogins('member', $m['email']);
        $usedRecovery = strlen($code) > 6;
        if (!empty($_POST['remember'])) rememberMemberDevice((int)$m['id']);
        unset($_SESSION['member_2fa_pending']);
        loginMember($m);
        if ($usedRecovery) flash('success', 'You signed in with a recovery code. Each code works once — create new ones under Security if you are running low.');
        redirect($pending['next'] ?? '/portal');
    } else {
        recordFailedLogin('member', $m['email']);
        $error = 'That code didn’t work. Enter the current 6-digit code from your authenticator app.';
    }
}

portalTop('Two-step verification', '', null, 'Enter the 6-digit code from your authenticator app to finish signing in.');
portalError($error);
?>
<form class="form-card" method="post">
  <?= csrfField() ?>
  <div class="field"><label for="t-code">Verification code</label>
    <input id="t-code" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus class="code-input" placeholder="123 456"></div>
  <label class="consent mt-s"><input type="checkbox" name="remember" value="1"> <span>Trust this browser for 30 days</span></label>
  <div class="form-foot"><p>Lost your phone? Enter one of your recovery codes instead, or <a href="/contact">contact the secretariat</a>.</p><button class="btn btn--green btn--lg" type="submit">Verify</button></div>
</form>
<?php portalBottom();
