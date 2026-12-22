<?php
/**
 * Second sign-in step for members. With an authenticator app: its code or a recovery code.
 * Without one (while two-step verification is required for every member): a code sent by email.
 */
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
$m = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$pending['id']]);
if (!$m) { unset($_SESSION['member_2fa_pending']); redirect('/portal/login'); }
$next = $pending['next'] ?? '/portal';
if (!memberNeedsSecondStep($m)) {   // requirement switched off since the password step
    unset($_SESSION['member_2fa_pending']);
    loginMember($m);
    redirect($next);
}
$useApp = !empty($m['totp_enabled']);

$error = '';
$notice = '';
if (!$useApp && empty($pending['email_hash'])) {
    if (!rateLimited('member_2fa_mail:' . (int)$m['id'], 5, 15)) sendMemberLoginCode($m);
    else $error = 'Too many codes requested. Please wait a few minutes and try again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = preg_replace('/\s+/', '', (string)($_POST['code'] ?? ''));
    if (!csrfValid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$useApp && ($_POST['action'] ?? '') === 'resend') {
        if (rateLimited('member_2fa_mail:' . (int)$m['id'], 5, 15)) $error = 'Too many codes requested. Please wait a few minutes and try again.';
        else { sendMemberLoginCode($m); $notice = 'We’ve sent a new code. Use the newest email.'; }
    } elseif (loginLocked('member', $m['email'])) {
        $error = 'Too many failed attempts. Please wait 15 minutes.';
    } elseif ($useApp
        ? ((preg_match('/^\d{6}$/', $code) && TOTP::verify((string)$m['totp_secret'], $code)) || (strlen($code) > 6 && useMemberRecoveryCode((int)$m['id'], $code)))
        : (preg_match('/^\d{6}$/', $code) && checkMemberLoginCode((int)$m['id'], $code))) {
        clearFailedLogins('member', $m['email']);
        $usedRecovery = $useApp && strlen($code) > 6;
        if (!empty($_POST['remember'])) rememberMemberDevice((int)$m['id']);
        unset($_SESSION['member_2fa_pending']);
        loginMember($m);
        if ($usedRecovery) flash('success', 'You signed in with a recovery code. Each code works once — create new ones under Security if you are running low.');
        redirect($next);
    } else {
        recordFailedLogin('member', $m['email']);
        $error = $useApp ? 'That code didn’t work. Enter the current 6-digit code from your authenticator app.'
                         : 'That code didn’t work or has expired. Check the latest email from AMPON, or send a new code.';
    }
}

portalTop('Two-step verification', '', null, $useApp
    ? 'Enter the 6-digit code from your authenticator app to finish signing in.'
    : 'We’ve emailed a 6-digit code to ' . maskedEmail((string)$m['email']) . '. Enter it to finish signing in.');
portalError($error);
?>
<?php if ($notice): ?><div class="form-status is-ok mb-m" role="status"><?= e($notice) ?></div><?php endif; ?>
<form class="form-card" method="post">
  <?= csrfField() ?>
  <div class="field"><label for="t-code"><?= $useApp ? 'Verification code' : 'Code from the email' ?></label>
    <input id="t-code" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus class="code-input" placeholder="123 456"></div>
  <label class="consent mt-s"><input type="checkbox" name="remember" value="1"> <span>Trust this browser for 30 days</span></label>
  <div class="form-foot">
    <p><?= $useApp
        ? 'Lost your phone? Enter one of your recovery codes instead, or <a href="/contact">contact the secretariat</a>.'
        : 'The code expires in ' . MEMBER_EMAIL_CODE_MINUTES . ' minutes. Check your spam folder if it hasn’t arrived.' ?></p>
    <button class="btn btn--green btn--lg" type="submit">Verify</button>
  </div>
</form>
<?php if (!$useApp): ?>
<form method="post" class="mt-s text-center"><?= csrfField() ?><input type="hidden" name="action" value="resend">
  <button class="btn btn--outline btn--sm" type="submit" formnovalidate>Send a new code</button>
</form>
<?php endif; ?>
<?php portalBottom();
