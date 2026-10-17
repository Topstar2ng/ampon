<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$next = (string)($_GET['next'] ?? '/portal');
if (!str_starts_with($next, '/portal') && !str_starts_with($next, '/pay')) $next = '/portal';
if (currentMember()) redirect($next);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass  = (string)($_POST['password'] ?? '');
    if (!csrfValid()) $error = 'Your session expired. Please try again.';
    elseif (loginLocked('member', $email)) $error = 'Too many failed attempts. Please wait 15 minutes, or reset your password.';
    else {
        $m = dbOne("SELECT * FROM am_members WHERE email = ?", [$email]);
        if ($m && !$m['password']) {
            $error = 'Your account was carried over from the old portal and needs activating. Use “Forgot your password?” to set a password.';
        } elseif ($m && password_verify($pass, $m['password'])) {
            clearFailedLogins('member', $email);
            if (password_needs_rehash($m['password'], PASSWORD_DEFAULT)) dbRun("UPDATE am_members SET password = ? WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), (int)$m['id']]);
            loginMember($m);
            redirect($next);
        } else {
            recordFailedLogin('member', $email);
            $error = 'Incorrect email or password.';
        }
    }
}

portalTop('Sign in', '', null, 'Pay your dues, download your certificate and keep your details up to date.');
if (!empty($_GET['msg'])) echo '<div class="form-status is-ok mb-m">' . e((string)$_GET['msg']) . '</div>';
portalError($error);
?>
<div class="split split--top">
  <form class="form-card" method="post">
    <?= csrfField() ?>
    <div class="form-grid">
      <div class="field"><label for="l-email">Email</label><input id="l-email" type="email" name="email" autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>" required autofocus></div>
      <div class="field"><label for="l-pw">Password</label><input id="l-pw" type="password" name="password" autocomplete="current-password" required></div>
    </div>
    <div class="form-foot"><p><a href="/portal/forgot">Forgot your password?</a></p><button class="btn btn--green btn--lg" type="submit"><?= icon('login', 'icon icon--sm') ?>Sign in</button></div>
  </form>
  <div class="stack">
    <h2 class="card-heading">New to AMPON?</h2>
    <p>Apply online for Professional, Associate, Student or Corporate membership. Your application is reviewed by the Membership Committee.</p>
    <p><a class="btn btn--outline" href="/portal/register">Apply for membership</a></p>
    <p class="muted small">Registered on the old ampon.org portal? Once your record has been transferred, use <a href="/portal/forgot">Forgot your password?</a> with the same email to activate your account.</p>
  </div>
</div>
<?php portalBottom();
