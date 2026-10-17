<?php
/** Set a password from an invitation/reset link, or request a reset link. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/includes/auth_layout.php';

$token = (string)($_GET['token'] ?? '');
$error = $notice = '';

if ($token !== '') {
    $user = preg_match('/^[a-f0-9]{40}$/', $token) ? dbOne("SELECT * FROM am_admin_users WHERE invite_token = ? AND invite_expires > NOW() AND is_active = 1", [$token]) : null;
    if (!$user) {
        amAuthTop('Link expired', 'This link is invalid or has expired. Ask a super admin for a new one, or request a reset below.');
        echo '<a class="am-btn am-btn-primary am-btn-block" href="/admin/password.php">Request a new link</a>';
        amAuthBottom();
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $p1 = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (!csrfValid()) $error = 'Your session expired. Please try again.';
        elseif (strlen($p1) < 10) $error = 'Use at least 10 characters.';
        elseif ($p1 !== $p2) $error = 'The passwords don’t match.';
        else {
            dbRun("UPDATE am_admin_users SET password = ?, invite_token = NULL, invite_expires = NULL WHERE id = ?", [password_hash($p1, PASSWORD_DEFAULT), (int)$user['id']]);
            logActivity('admin', (int)$user['id'], $user['name'] ?: $user['email'], 'admin.password_set', 'admin', (int)$user['id']);
            redirect('/admin/?msg=' . rawurlencode('Password saved. Please sign in.'));
        }
    }
    amAuthTop('Choose a password', 'For ' . $user['email'] . '. Use at least 10 characters.');
    amAuthAlert('error', $error);
    ?>
    <form method="post">
      <?= csrfField() ?>
      <div class="am-form-group"><label for="p1">New password</label><input class="am-input" id="p1" type="password" name="password" minlength="10" autocomplete="new-password" required autofocus></div>
      <div class="am-form-group"><label for="p2">Confirm password</label><input class="am-input" id="p2" type="password" name="password2" minlength="10" autocomplete="new-password" required></div>
      <button class="am-btn am-btn-primary am-btn-block" type="submit">Save password</button>
    </form>
    <?php
    amAuthBottom();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!csrfValid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (rateLimited('admin_reset', 5, 30)) {
        $error = 'Too many requests. Please try again later.';
    } else {
        $user = dbOne("SELECT * FROM am_admin_users WHERE email = ? AND is_active = 1", [$email]);
        if ($user) {
            sendHtmlMail($user['email'], 'Reset your AMPON admin password', emailLayout('Reset your password',
                '<p>Someone asked to reset the password for your AMPON admin account. This link is valid for 2 hours. If it wasn’t you, ignore this email.</p>',
                'Choose a new password', adminPasswordLink((int)$user['id'], 2)));
        }
        $notice = 'If that address belongs to an admin account, a reset link is on its way.';
    }
}
amAuthTop('Reset your password', 'Enter your admin email address and we’ll send you a link.');
amAuthAlert('error', $error);
amAuthAlert('success', $notice);
?>
<form method="post">
  <?= csrfField() ?>
  <div class="am-form-group"><label for="email">Email address</label><input class="am-input" id="email" type="email" name="email" required autofocus></div>
  <button class="am-btn am-btn-primary am-btn-block" type="submit">Send reset link</button>
</form>
<p style="text-align:center;margin-top:14px;font-size:13px"><a href="/admin/">Back to sign in</a></p>
<?php amAuthBottom();
