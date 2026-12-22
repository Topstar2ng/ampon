<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$m = requireMember();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend' && $m['status'] === 'unverified') {
    if (!rateLimited('member_resend', 3, 30)) sendMemberVerification($m);
    flash('success', 'We’ve sent a new confirmation link to ' . $m['email'] . '.');
    redirect('/portal');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cert_received' && csrfValid()) {
    if (dbRun("UPDATE am_certificate_requests SET status = 'delivered', delivered_at = NOW() WHERE member_id = ? AND status = 'issued'", [(int)$m['id']])) {
        logActivity('member', (int)$m['id'], memberName($m), 'certificate.received', 'member', (int)$m['id']);
        flash('success', 'Thank you for confirming that your certificate arrived.');
    }
    redirect('/portal');
}

$year     = (int)date('Y');
$dues     = duesAmount($m['category']);
$owed     = duesOutstandingYears($m);
$owedTotal = count($owed) * $dues;
$pledge   = dbOne("SELECT * FROM am_payments WHERE member_id = ? AND type = 'dues' AND status = 'pledged' ORDER BY id DESC LIMIT 1", [(int)$m['id']]);
$payments = dbAll("SELECT * FROM am_payments WHERE member_id = ? ORDER BY created_at DESC", [(int)$m['id']]);
$good     = memberInGoodStanding($m);
$cat      = MEMBER_CATEGORIES[$m['category']];
$certReq  = latestCertRequest((int)$m['id']);
$certPdf  = certificateDownloadable($m);
$certWhy  = certRequestBlocker($m);
$certPledged = $certReq && $certReq['status'] === 'unpaid' && $certReq['payment_id'] && dbValue("SELECT COUNT(*) FROM am_payments WHERE id = ? AND status = 'pledged'", [(int)$certReq['payment_id']]);

$steps = [
    ['Application submitted', true],
    ['Email confirmed', $m['status'] !== 'unverified'],
    ['Approved by the committee', in_array($m['status'], ['approved', 'suspended'], true)],
    ["Dues paid up to $year", $m['status'] === 'approved' && !$owed],
    ['Certificate issued', $certReq && in_array($certReq['status'], ['issued', 'delivered'], true)],
];

portalTop('Welcome, ' . ($m['category'] === 'corporate' ? ($m['org_name'] ?: $m['first_name']) : $m['first_name']), 'dashboard', $m);
?>
<?php if ($m['status'] === 'unverified'): ?>
  <div class="notice notice--amber"><?= icon('mail') ?><div><strong>Please confirm your email address.</strong> We sent a link to <?= e($m['email']) ?> — your application reaches the Membership Committee once it’s confirmed.
    <form method="post" class="mt-s"><?= csrfField() ?><button class="btn btn--outline btn--sm" name="action" value="resend">Resend the link</button></form></div></div>
<?php elseif ($m['status'] === 'pending'): ?>
  <div class="notice"><?= icon('clock') ?><div><strong>Your application is being reviewed.</strong> The Membership Committee will review your <?= e(strtolower($cat['label'])) ?> membership application and we’ll email you the outcome.</div></div>
<?php elseif ($m['status'] === 'rejected'): ?>
  <div class="notice notice--red"><?= icon('bell') ?><div><strong>Your application was not approved.</strong><?= $m['rejection_reason'] ? '<br>' . nl2br(e($m['rejection_reason'])) : '' ?><br>Update your details under <a href="/portal/profile">My details</a> and <a href="/contact">contact the secretariat</a> to ask for a review.</div></div>
<?php elseif ($m['status'] === 'suspended'): ?>
  <div class="notice notice--red"><?= icon('bell') ?><div><strong>Your membership is suspended.</strong> Please <a href="/contact">contact the secretariat</a>.</div></div>
<?php endif; ?>

<div class="portal-grid">
  <div class="member-card">
    <div class="member-card__top">
      <?php if ($m['photo']): ?><img src="/portal/photo" alt="" width="72" height="88"><?php else: ?><span class="person__avatar"><?= e(initials(memberPlainName($m))) ?></span><?php endif; ?>
      <div>
        <p class="member-card__label">AMPON <?= e($cat['label']) ?> Member</p>
        <h2><?= e(memberName($m)) ?></h2>
        <p class="member-card__no"><?= e($m['membership_no'] ?: 'Number issued on approval') ?></p>
      </div>
    </div>
    <dl class="member-card__meta">
      <div><dt>Designation</dt><dd><?= e($cat['code']) ?></dd></div>
      <div><dt>Status</dt><dd><?= e(statusLabel($m['status'])) ?></dd></div>
      <div><dt>Member since</dt><dd><?= e($m['approved_at'] ? niceDate($m['approved_at'], 'M Y') : '—') ?></dd></div>
      <div><dt>Valid until</dt><dd><?= $good ? e(niceDate(certificateValidUntil($m))) : '—' ?></dd></div>
    </dl>
  </div>

  <div class="form-card">
    <h2 class="card-heading">Your progress</h2>
    <ol class="progress-steps"><?php foreach ($steps as [$label, $done]): ?><li class="<?= $done ? 'is-done' : '' ?>"><span><?= $done ? icon('check', 'icon icon--xs') : '' ?></span><?= e($label) ?></li><?php endforeach; ?></ol>
  </div>
</div>

<?php if ($m['status'] === 'approved'): ?>
<div class="portal-grid mt-m">
  <div class="form-card" id="dues">
    <h2 class="card-heading">Membership dues</h2>
    <?php if ($dues <= 0): ?>
      <p class="mt-s">No annual dues are currently set for <?= e(strtolower($cat['label'])) ?> members.</p>
    <?php elseif (!$owed): ?>
      <p class="mt-s"><span class="pill"><?= icon('check', 'icon icon--xs') ?>Up to date</span> Thank you. Your dues are paid up to <?= $year ?>.</p>
    <?php else: ?>
      <p class="muted small mt-s">Dues are <?= e(money($dues)) ?> a year, from <?= duesStartYear($m) ?> (your first year) up to <?= $year ?>.</p>
      <dl class="receipt mt-s">
        <?php foreach ($owed as $y): ?><dt><?= $y ?></dt><dd><?= e(money($dues)) ?></dd><?php endforeach; ?>
        <dt><strong>Total outstanding (<?= count($owed) ?> year<?= count($owed) === 1 ? '' : 's' ?>)</strong></dt><dd><strong><?= e(money($owedTotal)) ?></strong></dd>
      </dl>
      <?php if ($pledge): ?>
        <p class="pill pill--amber mt-s">Bank transfer of <?= e(money($pledge['amount'])) ?> for <?= e(duesYearsLabel(duesPaymentYears($pledge))) ?> reported. Awaiting confirmation.</p>
        <p class="muted small mt-s">We’ll email your receipt once the secretariat confirms the transfer.</p>
      <?php else:
        $yearsSelect = function (string $id) use ($owed, $dues): string {
            if (count($owed) === 1) return '<input type="hidden" name="years" value="1">';
            $h = '<div class="field"><label for="' . $id . '">Pay for</label><select id="' . $id . '" name="years">';
            for ($n = count($owed); $n >= 1; $n--) {
                $h .= '<option value="' . $n . '">' . ($n === count($owed) ? 'All ' . $n . ' years' : duesYearsLabel(array_slice($owed, 0, $n))) . ' (' . e(money($n * $dues)) . ')</option>';
            }
            return $h . '</select></div>';
        }; ?>
        <?php if (paystackEnabled()): ?>
          <form method="post" action="/pay/dues" class="mt-s"><?= csrfField() ?><input type="hidden" name="method" value="online">
            <?= $yearsSelect('d-years-online') ?>
            <button class="btn btn--amber btn--block mt-s"><?= icon('zap', 'icon icon--sm') ?>Pay online</button></form>
          <p class="muted small mt-s text-center">Card, bank transfer or USSD via Paystack. The oldest years are paid first.<?= paystackTestMode() ? ' (Test mode: no real charge.)' : '' ?></p>
        <?php endif; ?>
        <details class="bank-details mt-m"<?= paystackEnabled() ? '' : ' open' ?>>
          <summary>Pay by bank transfer</summary>
          <dl class="receipt mt-s">
            <dt>Bank</dt><dd><?= e(org('bank')) ?></dd>
            <dt>Account name</dt><dd><?= e(org('bank_name')) ?></dd>
            <dt>Account number</dt><dd><?= e(org('bank_no')) ?></dd>
            <dt>Reference</dt><dd><?= e($m['membership_no']) ?> dues</dd>
          </dl>
          <form method="post" action="/pay/dues" class="mt-s"><?= csrfField() ?><input type="hidden" name="method" value="bank">
            <?= $yearsSelect('d-years-bank') ?>
            <div class="field"><label for="d-note">Transfer details <span class="opt">(optional)</span></label><input id="d-note" name="note" placeholder="e.g. date paid, bank, sender name"></div>
            <button class="btn btn--outline btn--block mt-s">I’ve paid by bank transfer</button>
          </form>
          <p class="muted small mt-s">Transfer the amount for the years you choose. The oldest years are paid first.</p>
        </details>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="form-card" id="certificate">
    <h2 class="card-heading">Membership certificate</h2>
    <?php if (!$certReq || $certReq['status'] === 'unpaid'): ?>
      <?php if ($certPledged): ?>
        <p class="pill pill--amber mt-s">Bank transfer reported — awaiting confirmation</p>
        <p class="muted small mt-s">Once the secretariat confirms your payment, your certificate goes to print.</p>
        <div class="btn-row mt-m"><a class="btn btn--outline" href="/portal/certificate-request">View or pay online instead</a></div>
      <?php elseif ($certWhy): ?>
        <p class="mt-s muted"><?= e($certWhy) ?></p>
      <?php elseif (certFee() <= 0): ?>
        <p class="mt-s muted">Certificate requests will open soon.</p>
      <?php else: ?>
        <p class="mt-s">Request your membership certificate: a printed hard copy delivered to you, plus a soft copy to download. Fee: <strong><?= e(money(certFee())) ?></strong><?= certChargePercent() > 0 ? ' (plus a processing charge when paying online)' : '' ?>.</p>
        <div class="btn-row mt-m"><a class="btn btn--green" href="/portal/certificate-request"><?= icon('award', 'icon icon--sm') ?><?= $certReq ? 'Complete your request' : 'Request my certificate' ?></a></div>
      <?php endif; ?>
    <?php elseif ($certReq['status'] === 'paid'): ?>
      <p class="mt-s"><span class="pill"><?= icon('check', 'icon icon--xs') ?>Paid</span> Your certificate is being printed. We’ll email you when it is issued.</p>
    <?php else: ?>
      <?php if ($certPdf): ?>
        <p class="mt-s">Your certificate is valid until <strong><?= e(niceDate(certificateValidUntil($m), 'j F Y')) ?></strong>. Anyone can confirm it at <a href="/verify">ampon.org/verify</a> with the code printed on it.</p>
        <div class="btn-row mt-m"><a class="btn btn--green" href="/portal/certificate" target="_blank"><?= icon('file', 'icon icon--sm') ?>Download soft copy (PDF)</a></div>
      <?php else: ?>
        <p class="mt-s muted">Your certificate has been issued. The soft copy can be downloaded once your <?= $year ?> dues are settled.</p>
      <?php endif; ?>
      <?php if ($certReq['status'] === 'issued' && !$certReq['legacy']): ?>
        <form method="post" class="mt-m"><?= csrfField() ?><p class="muted small">Hard copy<?= $certReq['delivery_address'] ? ' on its way to ' . e($certReq['delivery_address']) : ' on its way' ?>.</p>
          <button class="btn btn--outline btn--sm mt-s" name="action" value="cert_received"><?= icon('check', 'icon icon--sm') ?>I’ve received my hard copy</button></form>
      <?php elseif ($certReq['status'] === 'delivered'): ?>
        <p class="muted small mt-s">Hard copy received <?= e(niceDate($certReq['delivered_at'])) ?>.</p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="form-card mt-m">
  <h2 class="card-heading">Payment history</h2>
  <?php if ($payments): ?>
    <div class="table-wrap mt-s"><table class="data-table">
      <thead><tr><th>Date</th><th>For</th><th>Amount</th><th>Status</th><th>Reference</th></tr></thead>
      <tbody><?php foreach ($payments as $p): ?><tr><td><?= e(niceDate($p['paid_at'] ?: $p['created_at'])) ?></td><td><?= e(paymentLabel($p)) ?></td><td><?= e(money($p['amount'])) ?></td><td><?= e(PAYMENT_STATUSES[$p['status']][0] ?? $p['status']) ?></td><td><code><?= e($p['reference']) ?></code></td></tr><?php endforeach; ?></tbody>
    </table></div>
  <?php else: ?><p class="muted mt-s">No payments yet.</p><?php endif; ?>
</div>
<?php portalBottom();
