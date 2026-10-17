<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$m = requireMember();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = (string)($_POST['password'] ?? '');
    if (!password_verify((string)($_POST['current'] ?? ''), (string)$m['password'])) $error = 'Your current password is incorrect.';
    elseif (strlen($new) < 8) $error = 'Use at least 8 characters.';
    elseif ($new !== ($_POST['password2'] ?? '')) $error = 'The new passwords don’t match.';
    else {
        dbRun("UPDATE am_members SET password = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), (int)$m['id']]);
        logActivity('member', (int)$m['id'], memberName($m), 'member.password_changed', 'member', (int)$m['id']);
        flash('success', 'Password changed.');
        redirect('/portal/password');
    }
}
portalTop('Password', 'password', $m);
portalError($error);
?>
<form class="form-card" method="post"><?= csrfField() ?>
  <div class="form-grid">
    <div class="field"><label for="c">Current password</label><input id="c" type="password" name="current" autocomplete="current-password" required></div>
    <div class="field"><label for="n">New password</label><input id="n" type="password" name="password" minlength="8" autocomplete="new-password" required></div>
    <div class="field"><label for="n2">Confirm new password</label><input id="n2" type="password" name="password2" minlength="8" autocomplete="new-password" required></div>
  </div>
  <div class="form-foot"><p></p><button class="btn btn--green btn--lg" type="submit">Change password</button></div>
</form>
<?php portalBottom();
