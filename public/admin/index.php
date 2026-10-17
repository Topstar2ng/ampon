<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/includes/auth_layout.php';

if (isAdminLoggedIn()) redirect('/admin/dashboard.php');

$msg = (string)($_GET['msg'] ?? '');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!csrfValid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (loginLocked('admin', $email)) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $user = dbOne("SELECT * FROM am_admin_users WHERE email = ? LIMIT 1", [$email]);
        if ($user && $user['password'] && $user['is_active'] && password_verify($password, $user['password'])) {
            clearFailedLogins('admin', $email);
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                dbRun("UPDATE am_admin_users SET password = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), (int)$user['id']]);
            }
            if ($user['totp_enabled'] && !isTrustedAdminDevice((int)$user['id'])) {
                session_regenerate_id(true);
                $_SESSION['admin_2fa_pending'] = ['id' => (int)$user['id'], 'at' => time()];
                redirect('/admin/2fa.php');
            }
            finishAdminLogin($user);
            redirect('/admin/dashboard.php');
        }
        recordFailedLogin('admin', $email);
        $error = 'Invalid email or password.';
    }
}

amAuthTop('Admin sign in', 'Manage the AMPON website, members and payments.');
amAuthAlert('info', $msg);
amAuthAlert('error', $error);
?>
<form method="post">
  <?= csrfField() ?>
  <div class="am-form-group"><label for="email">Email address</label><input class="am-input" id="email" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username" required autofocus></div>
  <div class="am-form-group"><label for="password">Password</label><input class="am-input" id="password" type="password" name="password" autocomplete="current-password" required></div>
  <button class="am-btn am-btn-primary am-btn-block" type="submit"><i class="fa fa-sign-in"></i> Sign in</button>
</form>
<p style="text-align:center;margin-top:14px;font-size:13px"><a href="/admin/password.php">Forgot your password?</a></p>
<?php amAuthBottom();
