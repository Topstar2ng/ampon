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

$year     = (int)date('Y');
$dues     = duesAmount($m['category']);
$paidThis = duesPaidFor($m, $year);
$pledged  = (bool)dbValue("SELECT COUNT(*) FROM am_payments WHERE member_id = ? AND type = 'dues' AND dues_year = ? AND status = 'pledged'", [(int)$m['id'], $year]);
$payments = dbAll("SELECT * FROM am_payments WHERE member_id = ? ORDER BY created_at DESC", [(int)$m['id']]);
$good     = memberInGoodStanding($m);
$cat      = MEMBER_CATEGORIES[$m['category']];

$steps = [
    ['Application submitted', true],
    ['Email confirmed', $m['status'] !== 'unverified'],
    ['Approved by the committee', in_array($m['status'], ['approved', 'suspended'], true)],
    ["$year dues settled", $m['status'] === 'approved' && $paidThis],
    ['Certificate available', $good],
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
    <h2 class="card-heading"><?= $year ?> membership dues</h2>
    <?php if ($dues <= 0): ?>
      <p class="mt-s">No annual dues are currently set for <?= e(strtolower($cat['label'])) ?> members.</p>
    <?php elseif ($paidThis): ?>
      <p class="mt-s"><span class="pill"><?= icon('check', 'icon icon--xs') ?>Paid</span> Thank you — your <?= $year ?> dues of <?= e(money($dues)) ?> are settled.</p>
    <?php else: ?>
      <p class="dues-amount"><?= e(money($dues)) ?></p>
      <?php if ($pledged): ?>
        <p class="pill pill--amber">Bank transfer reported — awaiting confirmation</p>
        <p class="muted small mt-s">We’ll email your receipt once the secretariat confirms the transfer.</p>
      <?php else: ?>
        <?php if (paystackEnabled()): ?>
          <form method="post" action="/pay/dues" class="mt-s"><?= csrfField() ?><input type="hidden" name="method" value="online"><button class="btn btn--amber btn--block"><?= icon('zap', 'icon icon--sm') ?>Pay <?= e(money($dues)) ?> online</button></form>
          <p class="muted small mt-s text-center">Card, bank transfer or USSD via Paystack.<?= paystackTestMode() ? ' (Test mode — no real charge.)' : '' ?></p>
        <?php endif; ?>
        <details class="bank-details mt-m"<?= paystackEnabled() ? '' : ' open' ?>>
          <summary>Pay by bank transfer</summary>
          <dl class="receipt mt-s">
            <dt>Bank</dt><dd><?= e(org('bank')) ?></dd>
            <dt>Account name</dt><dd><?= e(org('bank_name')) ?></dd>
            <dt>Account number</dt><dd><?= e(org('bank_no')) ?></dd>
            <dt>Reference</dt><dd><?= e($m['membership_no']) ?> dues <?= $year ?></dd>
          </dl>
          <form method="post" action="/pay/dues" class="mt-s"><?= csrfField() ?><input type="hidden" name="method" value="bank">
            <div class="field"><label for="d-note">Transfer details <span class="opt">(optional)</span></label><input id="d-note" name="note" placeholder="e.g. date paid, bank, sender name"></div>
            <button class="btn btn--outline btn--block mt-s">I’ve paid by bank transfer</button>
          </form>
        </details>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="form-card">
    <h2 class="card-heading">Membership certificate</h2>
    <?php if ($good): ?>
      <p class="mt-s">Your certificate is valid until <strong><?= e(niceDate(certificateValidUntil($m), 'j F Y')) ?></strong>. Anyone can confirm it at <a href="/verify">ampon.org/verify</a> with the code printed on it.</p>
      <div class="btn-row mt-m"><a class="btn btn--green" href="/portal/certificate" target="_blank"><?= icon('file', 'icon icon--sm') ?>Download certificate (PDF)</a></div>
    <?php else: ?>
      <p class="mt-s muted">Your certificate becomes available once your <?= $year ?> dues are confirmed.</p>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="form-card mt-m">
  <h2 class="card-heading">Payment history</h2>
  <?php if ($payments): ?>
    <div class="table-wrap mt-s"><table class="data-table">
      <thead><tr><th>Date</th><th>For</th><th>Amount</th><th>Status</th><th>Reference</th></tr></thead>
      <tbody><?php foreach ($payments as $p): ?><tr><td><?= e(niceDate($p['paid_at'] ?: $p['created_at'])) ?></td><td><?= $p['type'] === 'dues' ? 'Dues ' . (int)$p['dues_year'] : 'Donation' ?></td><td><?= e(money($p['amount'])) ?></td><td><?= e(PAYMENT_STATUSES[$p['status']][0] ?? $p['status']) ?></td><td><code><?= e($p['reference']) ?></code></td></tr><?php endforeach; ?></tbody>
    </table></div>
  <?php else: ?><p class="muted mt-s">No payments yet.</p><?php endif; ?>
</div>
<?php portalBottom();
