<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

// Typed in: ?code=. From a certificate's QR code (via /vcertificate.html): ?u=<number>&sid=<YYYYMMDD issue date>.
// New certificates put the membership number in u (AMPON/AMPN/2026/0357). Old-portal certificates used
// u = 5655421 + the 5 digits of their old certificate number (u=565542120123 is MMPN/20123).
$q = strtoupper(trim((string)($_GET['code'] ?? '')));
if ($q === '') $q = strtoupper(trim((string)($_GET['u'] ?? '')));
$legacyNo = preg_match('/^5655421(\d{5})$/', $q, $mm) ? $mm[1] : null;
$sid = (string)($_GET['sid'] ?? '');
$issuedOn = preg_match('/^\d{8}$/', $sid) ? DateTime::createFromFormat('!Ymd', $sid) : false;
if ($issuedOn && $issuedOn->format('Ymd') !== $sid) $issuedOn = false;
$result = null;
$limited = false;
if ($q !== '') {
    if (rateLimited('verify', 30, 10)) $limited = true;
    else {
        $result = ($legacyNo !== null
            ? dbOne("SELECT * FROM am_members WHERE membership_no REGEXP '^[A-Z]+/[0-9]{5}$' AND SUBSTRING_INDEX(membership_no, '/', -1) = ? AND status IN ('approved','suspended') LIMIT 1", [$legacyNo])
            : dbOne("SELECT * FROM am_members WHERE (cert_code = ? OR membership_no = ?) AND status IN ('approved','suspended') LIMIT 1", [$q, $q])) ?: false;
        logActivity('public', null, 'Verification', 'certificate.verify', 'member', $result ? (int)$result['id'] : null, $q . ($result ? '' : ' (not found)'));
    }
}

$page = [
    'title'       => 'Verify a Membership Certificate',
    'description' => 'Check that an AMPON membership certificate is genuine and current. Enter the verification code or membership number printed on the certificate.',
    'path'        => '/verify',
    'crumbs'      => ['Membership' => '/membership', 'Verify a certificate' => '/verify'],
    'ads'         => false,
];
require __DIR__ . '/includes/header.php';
echo page_hero([
    'photo'   => 'kano-airport',
    'eyebrow' => 'Certificate verification',
    'title'   => 'Verify an AMPON <span class="accent">membership</span>',
    'lead'    => 'Employers and partners can confirm that a membership certificate is genuine and current.',
]);
?>
<section class="section">
  <div class="container container--narrow">
    <form class="form-card" method="get" action="/verify">
      <div class="field"><label for="v-code">Verification code or membership number</label>
        <input id="v-code" name="code" value="<?= e($q) ?>" placeholder="e.g. 7K4D9B2X6Q or AMPON/MMPN/2026/0001" required autocomplete="off" style="text-transform:uppercase"></div>
      <div class="form-foot"><p>Both are printed on the certificate. Members: <a href="/certificate">request your certificate</a>.</p><button class="btn btn--green btn--lg" type="submit"><?= icon('shield', 'icon icon--sm') ?>Verify</button></div>
    </form>

    <?php if ($limited): ?>
      <div class="form-status is-error mt-m">Too many checks from this connection. Please wait a few minutes.</div>
    <?php elseif ($result === false): ?>
      <div class="form-card verify-result verify-result--bad mt-m"><h2 class="card-heading">No match found</h2><p class="mt-s">We couldn’t find an AMPON certificate or member matching “<?= e($q) ?>”. This certificate may not be genuine. Check the code and try again, or <a href="/contact">contact the secretariat</a>.</p></div>
    <?php elseif ($result):
        $current = memberInGoodStanding($result); ?>
      <div class="form-card verify-result mt-m">
        <p style="display:flex;flex-wrap:wrap;gap:8px">
          <span class="pill"><?= icon('shield', 'icon icon--xs') ?>Genuine AMPON certificate</span>
          <span class="pill<?= $current ? '' : ' pill--amber' ?>"><?= icon($current ? 'check' : 'bell', 'icon icon--xs') ?><?= $current ? 'Membership current' : ($result['status'] === 'suspended' ? 'Membership suspended' : 'Membership not current') ?></span>
        </p>
        <h2 class="mt-s"><?= e(memberName($result)) ?></h2>
        <dl class="receipt mt-s">
          <dt>Membership no.</dt><dd><?= e($result['membership_no']) ?></dd>
          <dt>Category</dt><dd><?= e(categoryLabel($result['category'])) ?> — <?= e(MEMBER_CATEGORIES[$result['category']]['code']) ?></dd>
          <?php if ($issuedOn): ?><dt>Certificate dated</dt><dd><?= e($issuedOn->format('j F Y')) ?></dd><?php endif; ?>
          <dt>Member since</dt><dd><?= e(niceDate($result['approved_at'], 'F Y')) ?></dd>
          <dt><?= $current ? 'Membership valid until' : 'Membership status' ?></dt><dd><?= $current ? e(niceDate(certificateValidUntil($result), 'j F Y')) : ($result['status'] === 'suspended' ? 'Suspended' : 'Dues for ' . date('Y') . ' not yet settled') ?></dd>
        </dl>
        <p class="mt-s"><small><strong>Genuine</strong> means this certificate number belongs to a registered AMPON member. <strong>Current</strong> means their membership dues for <?= date('Y') ?> are paid.</small></p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
