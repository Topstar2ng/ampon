<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/lib/TOTP.php';
requireAdmin();

$me = dbOne("SELECT * FROM am_admin_users WHERE id = ?", [(int)$_SESSION['admin_id']]);
$recovery = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        dbRun("UPDATE am_admin_users SET name = ? WHERE id = ?", [mb_substr($name, 0, 120), (int)$me['id']]);
        $_SESSION['admin_name'] = $name ?: $me['email'];
        flash('success', 'Profile updated.');
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['password'] ?? '');
        if (!password_verify($cur, (string)$me['password'])) flash('error', 'Your current password is incorrect.');
        elseif (strlen($new) < 10) flash('error', 'Use at least 10 characters.');
        elseif ($new !== ($_POST['password2'] ?? '')) flash('error', 'The new passwords don’t match.');
        else {
            dbRun("UPDATE am_admin_users SET password = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), (int)$me['id']]);
            logAdmin('admin.password_changed', 'admin', (int)$me['id']);
            flash('success', 'Password changed.');
        }
    } elseif ($action === 'enable_2fa') {
        $secret = $_SESSION['totp_setup'] ?? '';
        if ($secret && TOTP::verify($secret, preg_replace('/\D/', '', (string)($_POST['code'] ?? '')))) {
            dbRun("UPDATE am_admin_users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?", [$secret, (int)$me['id']]);
            unset($_SESSION['totp_setup']);
            $recovery = newRecoveryCodes((int)$me['id']);
            logAdmin('admin.2fa_enabled', 'admin', (int)$me['id']);
            flash('success', 'Two-step verification is on. Save your recovery codes now.');
        } else {
            flash('error', 'That code didn’t match. Scan the QR code again and enter the current code.');
        }
    } elseif ($action === 'disable_2fa') {
        if (getSetting('admin_2fa_required', '0') === '1') flash('error', 'Two-step verification is required for all admins.');
        elseif (!TOTP::verify((string)$me['totp_secret'], preg_replace('/\D/', '', (string)($_POST['code'] ?? '')))) flash('error', 'That code didn’t match.');
        else {
            dbRun("UPDATE am_admin_users SET totp_secret = NULL, totp_enabled = 0, recovery_codes = NULL WHERE id = ?", [(int)$me['id']]);
            forgetAdminDevices((int)$me['id']);
            logAdmin('admin.2fa_disabled', 'admin', (int)$me['id']);
            flash('success', 'Two-step verification is off.');
        }
    } elseif ($action === 'new_codes' && $me['totp_enabled']) {
        $recovery = newRecoveryCodes((int)$me['id']);
        flash('success', 'New recovery codes created. The old ones no longer work.');
    } elseif ($action === 'forget_devices') {
        forgetAdminDevices((int)$me['id']);
        flash('success', 'All trusted browsers have been forgotten.');
    }
    if ($recovery === null) redirect('/admin/account.php');
    $me = dbOne("SELECT * FROM am_admin_users WHERE id = ?", [(int)$me['id']]);
}

if (!$me['totp_enabled'] && empty($_SESSION['totp_setup'])) $_SESSION['totp_setup'] = TOTP::generateSecret();
$devices = dbAll("SELECT * FROM am_admin_trusted_devices WHERE admin_id = ? AND expires_at > NOW() ORDER BY created_at DESC", [(int)$me['id']]);

$adminPageTitle = 'My account';
$adminActive = 'account';
include __DIR__ . '/includes/admin_head.php';
?>
<?php if (isset($_GET['setup2fa'])): ?><div class="am-alert am-alert-warning"><i class="fa fa-shield"></i><span>Two-step verification is required for all admins. Set it up below to continue.</span></div><?php endif; ?>
<?php if ($recovery): ?>
<div class="am-card" style="border:2px solid var(--am-amber)">
  <h2 class="am-card-title"><i class="fa fa-key"></i> Your recovery codes</h2>
  <p>Each code works once if you lose your phone. Store them somewhere safe — they won’t be shown again.</p>
  <pre style="margin-top:12px;font-size:15px;line-height:1.9;background:#F8FAF9;padding:14px;border-radius:10px"><?= e(implode("\n", $recovery)) ?></pre>
</div>
<?php endif; ?>

<div class="am-grid am-grid-2">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-user"></i> Profile</h2>
    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="profile">
      <div class="am-form-group"><label>Email</label><input class="am-input" value="<?= e($me['email']) ?>" disabled><small>Ask a super admin to change your email address.</small></div>
      <div class="am-form-group"><label for="name">Display name</label><input class="am-input" id="name" name="name" value="<?= e($me['name']) ?>"></div>
      <div class="am-form-group"><label>Role</label><input class="am-input" value="<?= e(roleLabel($me['role'])) ?>" disabled></div>
      <button class="am-btn am-btn-primary">Save profile</button>
    </form>
  </div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-lock"></i> Change password</h2>
    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="password">
      <div class="am-form-group"><label for="cur">Current password</label><input class="am-input" id="cur" type="password" name="current" autocomplete="current-password" required></div>
      <div class="am-form-group"><label for="np">New password</label><input class="am-input" id="np" type="password" name="password" minlength="10" autocomplete="new-password" required></div>
      <div class="am-form-group"><label for="np2">Confirm new password</label><input class="am-input" id="np2" type="password" name="password2" minlength="10" autocomplete="new-password" required></div>
      <button class="am-btn am-btn-primary">Change password</button>
    </form>
  </div>
</div>

<div class="am-card">
  <h2 class="am-card-title"><i class="fa fa-shield"></i> Two-step verification <?= $me['totp_enabled'] ? '<span class="am-badge am-badge-success">On</span>' : '<span class="am-badge am-badge-muted">Off</span>' ?></h2>
  <?php if ($me['totp_enabled']): ?>
    <p>Signing in needs your password and a code from your authenticator app.</p>
    <div class="am-grid am-grid-2" style="margin-top:16px">
      <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="new_codes"><button class="am-btn am-btn-outline" data-confirm="Create new recovery codes? The old ones will stop working."><i class="fa fa-refresh"></i> New recovery codes</button></form>
      <form method="post" class="am-filters"><?= csrfField() ?><input type="hidden" name="action" value="disable_2fa">
        <input class="am-input" name="code" placeholder="6-digit code" inputmode="numeric" required style="max-width:160px">
        <button class="am-btn am-btn-danger">Turn off</button>
      </form>
    </div>
    <h3 style="font-size:14px;margin:20px 0 8px">Trusted browsers</h3>
    <?php if ($devices): ?>
      <table class="am-table"><tr><th>Browser</th><th>IP</th><th>Last used</th><th>Expires</th></tr>
      <?php foreach ($devices as $d): ?><tr><td><?= e($d['label']) ?></td><td><?= e($d['ip_address']) ?></td><td><?= e(niceDate($d['last_used'] ?? $d['created_at'], 'j M Y, H:i')) ?></td><td><?= e(niceDate($d['expires_at'])) ?></td></tr><?php endforeach; ?>
      </table>
      <form method="post" style="margin-top:12px"><?= csrfField() ?><input type="hidden" name="action" value="forget_devices"><button class="am-btn am-btn-outline am-btn-sm">Forget all browsers</button></form>
    <?php else: ?><p class="am-muted">None.</p><?php endif; ?>
  <?php else: ?>
    <ol style="padding-left:18px;line-height:1.9">
      <li>Install an authenticator app (Google Authenticator, Microsoft Authenticator or Authy).</li>
      <li>Scan this QR code, or enter the key manually.</li>
      <li>Enter the 6-digit code the app shows.</li>
    </ol>
    <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:center;margin-top:14px">
      <div id="qr" style="background:#fff;padding:10px;border:1px solid var(--am-border);border-radius:10px" data-uri="<?= e(TOTP::uri($me['email'], $_SESSION['totp_setup'], 'AMPON Admin')) ?>"></div>
      <div>
        <p class="am-muted">Key: <code><?= e(trim(chunk_split($_SESSION['totp_setup'], 4, ' '))) ?></code></p>
        <form method="post" class="am-filters" style="margin-top:10px"><?= csrfField() ?><input type="hidden" name="action" value="enable_2fa">
          <input class="am-input" name="code" placeholder="6-digit code" inputmode="numeric" autocomplete="one-time-code" required style="max-width:160px">
          <button class="am-btn am-btn-primary">Turn on</button>
        </form>
      </div>
    </div>
    <?php $adminFootScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>var q=document.getElementById("qr");new QRCode(q,{text:q.dataset.uri,width:180,height:180,correctLevel:QRCode.CorrectLevel.M});</script>'; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
