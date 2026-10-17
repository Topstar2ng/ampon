<?php
/** Choose a new password (reset) or set the first one (activation of imported members). */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$token = (string)($_GET['token'] ?? '');
$activate = isset($_GET['activate']);
$m = preg_match('/^[a-f0-9]{64}$/', $token) ? dbOne("SELECT * FROM am_members WHERE reset_token = ? AND reset_expires > NOW()", [hash('sha256', $token)]) : null;
$error = '';
if ($m && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $p1 = (string)($_POST['password'] ?? '');
    if (!csrfValid()) $error = 'Your session expired. Please try again.';
    elseif (strlen($p1) < 8) $error = 'Use at least 8 characters.';
    elseif ($p1 !== ($_POST['password2'] ?? '')) $error = 'The passwords don’t match.';
    else {
        dbRun("UPDATE am_members SET password = ?, reset_token = NULL, reset_expires = NULL, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?", [password_hash($p1, PASSWORD_DEFAULT), (int)$m['id']]);
        logActivity('member', (int)$m['id'], memberName($m), $m['password'] ? 'member.password_reset' : 'member.activated', 'member', (int)$m['id']);
        clearFailedLogins('member', $m['email']);
        flash('success', $m['password'] ? 'Your password has been changed.' : 'Welcome! Your account is active.');
        beginMemberLogin($m);   // still asks for the 2FA code when it is on
    }
}
portalTop($activate ? 'Activate your account' : 'Choose a new password');
if (!$m): ?>
  <div class="form-card text-center"><p class="lead">This link is invalid or has expired.</p><p class="mt-s"><a class="btn btn--green" href="/portal/forgot">Request a new link</a></p></div>
<?php else: portalError($error); ?>
  <form class="form-card" method="post"><?= csrfField() ?>
    <p class="mb-m">For <strong><?= e($m['email']) ?></strong><?= $m['membership_no'] ? ' · ' . e($m['membership_no']) : '' ?></p>
    <div class="form-grid form-grid--2">
      <div class="field"><label for="p1">New password</label><input id="p1" type="password" name="password" minlength="8" autocomplete="new-password" required autofocus></div>
      <div class="field"><label for="p2">Confirm password</label><input id="p2" type="password" name="password2" minlength="8" autocomplete="new-password" required></div>
    </div>
    <div class="form-foot"><p>At least 8 characters.</p><button class="btn btn--green btn--lg" type="submit"><?= $activate ? 'Activate account' : 'Save password' ?></button></div>
  </form>
<?php endif;
portalBottom();
