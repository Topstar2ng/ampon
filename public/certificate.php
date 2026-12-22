<?php
/**
 * Public entry point for certificate requests (replaces the old portal's apply_certificate page).
 * A member enters their email or membership number; a one-time sign-in link is emailed to the address
 * on their record, which opens the certificate request in the portal. The page never reveals whether
 * a member exists, and is protected by the form token, honeypot, "prove you are human" sum and rate limits.
 */
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

const CERT_LINK_MINUTES = 30;

/** Signed link token. It includes last_login, so it stops working once used to sign in. */
function certLinkToken(array $m, int $expires): string
{
    $sig = hash_hmac('sha256', 'certlink|' . $m['id'] . '|' . $expires . '|' . $m['email'] . '|' . ($m['last_login'] ?? ''), form_secret());
    return $m['id'] . '.' . $expires . '.' . $sig;
}

// Opened from the email: check the link and sign in (two-step verification still applies).
if (isset($_GET['t'])) {
    [$mid, $exp, $sig] = array_pad(explode('.', (string)$_GET['t'], 3), 3, '');
    $m = ctype_digit($mid) ? dbOne("SELECT * FROM am_members WHERE id = ? AND status = 'approved'", [(int)$mid]) : null;
    if ($m && ctype_digit($exp) && (int)$exp >= time() && hash_equals(certLinkToken($m, (int)$exp), (string)$_GET['t'])) {
        logActivity('member', (int)$m['id'], memberName($m), 'certificate.link_used', 'member', (int)$m['id']);
        beginMemberLogin($m, '/portal/certificate-request');
    }
    redirect('/certificate?link=expired');
}

if (currentMember()) redirect('/portal/certificate-request');

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = trim((string)($_POST['who'] ?? ''));
    if (!form_token_valid('certreq') || !human_check_valid('certreq')) $error = 'Please answer the “prove you are human” question and try again.';
    elseif (rateLimited('cert_link', 5, 30)) $error = 'Too many requests from this connection. Please wait a little and try again.';
    elseif ($q === '') $error = 'Enter your email address or membership number.';
    else {
        $m = dbOne("SELECT * FROM am_members WHERE (email = ? OR membership_no = ?) AND status = 'approved' LIMIT 1", [strtolower($q), strtoupper($q)]);
        // Per-member limit too, so nobody can flood a member's inbox from several connections.
        if ($m && !rateLimited('cert_link_m' . $m['id'], 3, 60)) {
            $link = url('/certificate?t=' . certLinkToken($m, time() + CERT_LINK_MINUTES * 60));
            sendHtmlMail($m['email'], 'Your link to request your AMPON certificate', emailLayout(
                'Request your membership certificate',
                '<p>Dear ' . e($m['first_name'] ?: memberPlainName($m)) . ',</p>
                 <p>Someone (hopefully you) asked to request the AMPON membership certificate for <strong>' . e((string)$m['membership_no']) . '</strong>. Use the button below to sign in and complete the request.</p>
                 <p>The link works once and expires in ' . CERT_LINK_MINUTES . ' minutes. If you didn’t ask for it, you can ignore this email.</p>',
                'Continue my certificate request', $link
            ));
            logActivity('public', null, 'Certificate page', 'certificate.link_sent', 'member', (int)$m['id']);
        }
        $sent = true;   // same answer whether or not a member matched
    }
}

$fee = certFee();
$page = [
    'title'       => 'Request Your Membership Certificate',
    'description' => 'AMPON members can request their membership certificate online: a printed hard copy delivered to you plus a soft copy to download.',
    'path'        => '/certificate',
    'crumbs'      => ['Membership' => '/membership', 'Request a certificate' => '/certificate'],
    'ads'         => false,
];
require __DIR__ . '/includes/header.php';
echo page_hero([
    'photo'   => 'kano-airport',
    'eyebrow' => 'Membership certificate',
    'title'   => 'Request your <span class="accent">certificate</span>',
    'lead'    => 'Approved members receive a printed hard copy and a downloadable soft copy.',
]);
?>
<section class="section">
  <div class="container container--narrow">
    <?php if (($_GET['link'] ?? '') === 'expired'): ?><div class="form-status is-error mb-m" role="status">That link has expired or was already used. Enter your details below to get a new one.</div><?php endif; ?>
    <?php if ($sent): ?>
      <div class="form-card">
        <h2 class="card-heading">Check your email</h2>
        <p class="mt-s">If those details match an approved AMPON member, we’ve sent a secure link to the email address on the member’s record. It works once, for <?= CERT_LINK_MINUTES ?> minutes.</p>
        <p class="muted small mt-s">No email after a few minutes? Check your spam folder, or <a href="/portal/login">sign in to the member portal</a> and request your certificate from your dashboard.</p>
      </div>
    <?php else: ?>
      <form class="form-card" method="post" action="/certificate">
        <?= form_guard('certreq') ?>
        <?php if ($error): ?><div class="form-status is-error mb-m" role="status"><?= e($error) ?></div><?php endif; ?>
        <div class="field"><label for="cr-who">Email address or membership number</label>
          <input id="cr-who" name="who" required autocomplete="email" placeholder="e.g. name@example.com or MMPN/20001" value="<?= e((string)($_POST['who'] ?? '')) ?>"></div>
        <div class="mt-s"><?= human_check_field('certreq') ?></div>
        <div class="form-foot"><p>We’ll email a secure link to the address on your membership record.</p><button class="btn btn--green btn--lg" type="submit"><?= icon('mail', 'icon icon--sm') ?>Email me a link</button></div>
      </form>
    <?php endif; ?>

    <div class="form-card mt-m">
      <h2 class="card-heading">How it works</h2>
      <ol class="setup-steps mt-s">
        <li>Open the link we email you (or <a href="/portal/login">sign in</a> to the member portal).</li>
        <li>Confirm how your name should be printed and where to deliver the hard copy.</li>
        <li>Pay the application fee<?= $fee > 0 ? ' of <strong>' . e(money($fee)) . '</strong>' . (certChargePercent() > 0 ? ' (plus a processing charge online)' : '') : '' ?> online or by bank transfer.</li>
        <li>We print your certificate, email you when the soft copy is ready to download, and deliver the hard copy.</li>
      </ol>
      <p class="muted small mt-m">Your membership must be approved first<?= certRequiresDues() ? ', and your dues paid up to date' : '' ?>. Not a member yet? <a href="/portal/register">Apply for membership</a>. Checking someone else’s certificate? <a href="/verify">Verify it here</a>.</p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
