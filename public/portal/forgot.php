<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$done = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!csrfValid()) $error = 'Your session expired. Please try again.';
    elseif (rateLimited('member_reset', 5, 30)) $error = 'Too many requests. Please try again later.';
    else {
        $m = dbOne("SELECT * FROM am_members WHERE email = ?", [$email]);
        if ($m) $m['password'] ? sendMemberPasswordReset($m) : sendMemberActivation($m);
        $done = true;
    }
}
portalTop('Reset your password', '', null, 'We’ll email you a link to choose a new password, or to activate an account carried over from the old portal.');
portalError($error);
if ($done): ?>
  <div class="form-card text-center"><span class="icon-badge icon-badge--center"><?= icon('mail') ?></span><p class="lead mt-s">If that email is registered, a link is on its way.</p><p class="muted mt-s">It may take a few minutes — check your spam folder too.</p></div>
<?php else: ?>
  <form class="form-card" method="post"><?= csrfField() ?>
    <div class="field"><label for="f-email">Email</label><input id="f-email" type="email" name="email" autocomplete="email" required autofocus></div>
    <div class="form-foot"><p><a href="/portal/login">Back to sign in</a></p><button class="btn btn--green btn--lg" type="submit">Send link</button></div>
  </form>
<?php endif;
portalBottom();
