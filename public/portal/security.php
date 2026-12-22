<?php
/** Member security: two-step verification (email codes or an authenticator app), recovery codes and trusted browsers. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/lib/TOTP.php';
require __DIR__ . '/_layout.php';

$m = requireMember();
$id = (int)$m['id'];
$recovery = null;
$error = '';
$required = memberTwoFactorRequired();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
    if ($action === 'enable' && !$m['totp_enabled']) {
        $secret = $_SESSION['member_totp_setup'] ?? '';
        if ($secret && TOTP::verify($secret, $code)) {
            dbRun("UPDATE am_members SET totp_secret = ?, totp_enabled = 1 WHERE id = ?", [$secret, $id]);
            unset($_SESSION['member_totp_setup']);
            $recovery = newMemberRecoveryCodes($id);
            logActivity('member', $id, memberName($m), 'member.2fa_enabled', 'member', $id);
            sendHtmlMail($m['email'], 'Two-step verification is on', emailLayout('Two-step verification is on',
                '<p>Two-step verification was turned on for your AMPON member portal account. You’ll now need your authenticator app when you sign in.</p><p>If this wasn’t you, contact the secretariat straight away.</p>'));
        } else {
            $error = 'That code didn’t match. Scan the QR code again and enter the current code.';
        }
    } elseif ($action === 'disable' && $m['totp_enabled']) {
        if (!password_verify((string)($_POST['password'] ?? ''), (string)$m['password'])) $error = 'Your password is incorrect.';
        elseif (!TOTP::verify((string)$m['totp_secret'], $code)) $error = 'That code didn’t match.';
        else {
            disableMemberTwoFactor($id);
            forgetMemberDevices($id);
            logActivity('member', $id, memberName($m), 'member.2fa_disabled', 'member', $id);
            sendHtmlMail($m['email'], $required ? 'Authenticator app removed' : 'Two-step verification is off', emailLayout($required ? 'Authenticator app removed' : 'Two-step verification is off',
                ($required ? '<p>Your authenticator app was removed from your AMPON member portal account. From now on we’ll email you a code each time you sign in.</p>'
                           : '<p>Two-step verification was turned off for your AMPON member portal account.</p>')
                . '<p>If this wasn’t you, reset your password and contact the secretariat straight away.</p>'));
            flash('success', $required ? 'Authenticator app removed. We’ll email you a code when you sign in.' : 'Two-step verification is off.');
            redirect('/portal/security');
        }
    } elseif ($action === 'new_codes' && $m['totp_enabled']) {
        if (!TOTP::verify((string)$m['totp_secret'], $code)) $error = 'Enter the current code from your app to create new recovery codes.';
        else $recovery = newMemberRecoveryCodes($id);
    } elseif ($action === 'forget') {
        forgetMemberDevices($id);
        flash('success', 'All trusted browsers have been forgotten.');
        redirect('/portal/security');
    }
    $m = dbOne("SELECT * FROM am_members WHERE id = ?", [$id]);
}

if (!$m['totp_enabled'] && empty($_SESSION['member_totp_setup'])) $_SESSION['member_totp_setup'] = TOTP::generateSecret();
$devices = ($m['totp_enabled'] || $required) ? dbAll("SELECT * FROM am_member_trusted_devices WHERE member_id = ? AND expires_at > NOW() ORDER BY created_at DESC", [$id]) : [];
$codesLeft = count(json_decode((string)$m['recovery_codes'], true) ?: []);

portalTop('Security', 'security', $m, 'Protect your account with two-step verification.');
portalError($error);
?>
<?php if ($recovery): ?>
  <div class="form-card mb-m recovery-card">
    <h2 class="card-heading"><?= icon('shield', 'icon icon--sm') ?> Save your recovery codes</h2>
    <p class="mt-s">If you lose your phone, each of these codes lets you sign in once. Store them somewhere safe — they won’t be shown again.</p>
    <pre class="recovery-codes"><?= e(implode("\n", $recovery)) ?></pre>
    <button class="btn btn--outline btn--sm" type="button" data-copy="<?= e(implode("\n", $recovery)) ?>"><?= icon('copy', 'icon icon--xs') ?><span>Copy codes</span></button>
  </div>
<?php endif; ?>

<div class="form-card">
  <h2 class="card-heading">Two-step verification <?= $m['totp_enabled'] ? '<span class="pill">On: authenticator app</span>' : ($required ? '<span class="pill">On: email code</span>' : '<span class="pill pill--amber">Off</span>') ?></h2>
  <?php if ($required && !$m['totp_enabled']): ?>
    <p class="mt-s">AMPON requires two-step verification for every member. Each time you sign in on a new browser, we email a 6-digit code to <strong><?= e(maskedEmail((string)$m['email'])) ?></strong>. Tick “Trust this browser” when you sign in to skip the code on that device for 30 days.</p>
  <?php endif; ?>
  <?php if ($m['totp_enabled']): ?>
    <p class="mt-s">When you sign in, you’ll enter your password and then a code from your authenticator app. You have <strong><?= $codesLeft ?></strong> unused recovery code<?= $codesLeft === 1 ? '' : 's' ?>.</p>
    <div class="portal-grid mt-m">
      <form method="post" class="security-box"><?= csrfField() ?><input type="hidden" name="action" value="new_codes">
        <h3 class="h-small">New recovery codes</h3>
        <div class="field mt-s"><label for="s-c1">Current code from your app</label><input id="s-c1" name="code" inputmode="numeric" autocomplete="one-time-code" required></div>
        <button class="btn btn--outline btn--sm mt-s">Create new codes</button>
      </form>
      <form method="post" class="security-box"><?= csrfField() ?><input type="hidden" name="action" value="disable">
        <h3 class="h-small"><?= $required ? 'Stop using the app' : 'Turn off' ?></h3>
        <div class="field mt-s"><label for="s-pw">Password</label><input id="s-pw" type="password" name="password" autocomplete="current-password" required></div>
        <div class="field mt-s"><label for="s-c2">Current code from your app</label><input id="s-c2" name="code" inputmode="numeric" autocomplete="one-time-code" required></div>
        <button class="btn btn--outline btn--sm mt-s" data-confirm="<?= $required ? 'Remove the authenticator app? You’ll get sign-in codes by email instead.' : 'Turn off two-step verification?' ?>"><?= $required ? 'Switch to email codes' : 'Turn off two-step verification' ?></button>
      </form>
    </div>
  <?php endif; ?>
  <?php if ($m['totp_enabled'] || $required): ?>
    <h3 class="h-small mt-m">Trusted browsers</h3>
    <?php if ($devices): ?>
      <div class="table-wrap mt-s"><table class="data-table"><thead><tr><th>Browser</th><th>Last used</th><th>Expires</th></tr></thead><tbody>
        <?php foreach ($devices as $d): ?><tr><td><?= e($d['label']) ?></td><td><?= e(niceDate($d['last_used'] ?? $d['created_at'], 'j M Y')) ?></td><td><?= e(niceDate($d['expires_at'])) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <form method="post" class="mt-s"><?= csrfField() ?><button class="btn btn--outline btn--sm" name="action" value="forget">Forget all browsers</button></form>
    <?php else: ?><p class="muted small mt-s">None. Tick “Trust this browser” when you sign in to skip the code on that device for 30 days.</p><?php endif; ?>
  <?php endif; ?>
  <?php if (!$m['totp_enabled']): ?>
    <?php if ($required): ?>
      <h3 class="h-small mt-m">Use an authenticator app instead <span class="opt">(optional)</span></h3>
      <p class="mt-s">Prefer not to wait for an email? Use a code from an app on your phone instead. You’ll also get recovery codes in case you lose the phone.</p>
    <?php else: ?>
      <p class="mt-s">Add a second step to your sign-in: after your password, enter a code from an authenticator app on your phone. Even if someone learns your password, they can’t get into your account.</p>
    <?php endif; ?>
    <ol class="setup-steps mt-m">
      <li>Install an authenticator app — <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong> or <strong>Authy</strong>.</li>
      <li>In the app, add an account and scan this QR code (or type the key).</li>
      <li>Enter the 6-digit code the app shows.</li>
    </ol>
    <div class="qr-setup mt-m">
      <div id="qr" class="qr-box" data-uri="<?= e(TOTP::uri($m['email'], $_SESSION['member_totp_setup'], 'AMPON')) ?>"></div>
      <div>
        <p class="muted small">Can’t scan? Enter this key:</p>
        <p><code class="totp-key"><?= e(trim(chunk_split($_SESSION['member_totp_setup'], 4, ' '))) ?></code></p>
        <form method="post" class="mt-m"><?= csrfField() ?><input type="hidden" name="action" value="enable">
          <div class="field"><label for="s-c3">6-digit code</label><input id="s-c3" name="code" inputmode="numeric" autocomplete="one-time-code" required class="code-input" placeholder="123 456"></div>
          <button class="btn btn--green mt-s"><?= $required ? 'Use this app' : 'Turn on two-step verification' ?></button>
        </form>
      </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>var q=document.getElementById('qr');new QRCode(q,{text:q.dataset.uri,width:180,height:180,correctLevel:QRCode.CorrectLevel.M});</script>
  <?php endif; ?>
</div>
<p class="muted small mt-m">Want to change your password? <a href="/portal/password">Go to Password</a>.</p>
<?php portalBottom();
