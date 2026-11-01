<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$m = requireMember();
if ($why = certRequestBlocker($m)) { flash('error', $why); redirect('/portal'); }
$fee = certFee();
if ($fee <= 0) { flash('error', 'Certificate requests aren’t open yet. Please check back soon.'); redirect('/portal'); }

$req     = latestCertRequest((int)$m['id']);   // an earlier unpaid request pre-fills the form
$options = certNameOptions($m);
$chosen  = $req ? (array_search($req['name_on_certificate'], $options, true) ?: array_key_first($options)) : array_key_first($options);
$charge  = paystackEnabled() ? certCharge($fee) : 0.0;   // the charge only applies to online payment
$pct     = certChargePercent();
$pledged = $req && $req['payment_id'] && dbValue("SELECT COUNT(*) FROM am_payments WHERE id = ? AND status = 'pledged'", [(int)$req['payment_id']]);

portalTop('Request your certificate', 'dashboard', $m, 'Your membership certificate is issued as a printed hard copy and a downloadable soft copy.');
?>
<?php if ($pledged): ?>
  <div class="notice notice--amber"><?= icon('clock') ?><div><strong>Bank transfer reported.</strong> The secretariat will confirm it and then print your certificate. You can still pay online below instead.</div></div>
<?php endif; ?>

<form method="post" action="/pay/certificate" class="form-card">
  <?= csrfField() ?>
  <h2 class="card-heading">Certificate fee</h2>
  <dl class="receipt mt-s">
    <dt>Application fee</dt><dd><?= e(money($fee)) ?></dd>
    <?php if ($charge > 0): ?><dt>Processing charge (<?= e(rtrim(rtrim(number_format($pct, 2), '0'), '.')) ?>%, online payment)</dt><dd><?= e(money($charge)) ?></dd>
    <dt>Total online</dt><dd><strong><?= e(money($fee + $charge)) ?></strong></dd><?php endif; ?>
  </dl>
  <p class="muted small mt-s">The fee covers both the printed hard copy and the soft copy.<?= $charge > 0 ? ' Bank transfers pay the application fee only.' : '' ?></p>

  <fieldset class="reg-step mt-m">
    <legend>Name on the certificate</legend>
    <div class="cat-picker">
      <?php foreach ($options as $k => $label): ?>
        <label><input type="radio" name="name_order" value="<?= e($k) ?>"<?= $k === $chosen ? ' checked' : '' ?>>
          <span><strong><?= e($label) ?></strong><small><?= e(['first' => 'First name first', 'surname' => 'Surname first', 'org' => 'Organisation name'][$k]) ?></small></span></label>
      <?php endforeach; ?>
    </div>
    <p class="muted small mt-s">To correct a spelling, update <a href="/portal/profile">My details</a> first.</p>
  </fieldset>

  <fieldset class="reg-step">
    <legend>Hard copy delivery</legend>
    <div class="form-grid form-grid--2">
      <div class="field span-2"><label for="c-addr">Delivery address</label><textarea id="c-addr" name="delivery_address" rows="3" required placeholder="Office or home address where the printed certificate should be delivered"><?= e((string)($req['delivery_address'] ?? ($m['employer_address'] ?: $m['org_address']))) ?></textarea></div>
      <div class="field"><label for="c-phone">Phone for delivery</label><input id="c-phone" type="tel" name="phone" value="<?= e((string)($req['phone'] ?? $m['phone'])) ?>" required></div>
    </div>
  </fieldset>

  <?php if (paystackEnabled()): ?>
    <button class="btn btn--amber btn--block mt-m" name="method" value="online"><?= icon('zap', 'icon icon--sm') ?>Pay <?= e(money($fee + $charge)) ?> online</button>
    <p class="muted small mt-s text-center">Card, bank transfer or USSD via Paystack.<?= paystackTestMode() ? ' (Test mode — no real charge.)' : '' ?></p>
  <?php endif; ?>
  <details class="bank-details mt-m"<?= paystackEnabled() ? '' : ' open' ?>>
    <summary>Pay <?= e(money($fee)) ?> by bank transfer</summary>
    <dl class="receipt mt-s">
      <dt>Bank</dt><dd><?= e(org('bank')) ?></dd>
      <dt>Account name</dt><dd><?= e(org('bank_name')) ?></dd>
      <dt>Account number</dt><dd><?= e(org('bank_no')) ?></dd>
      <dt>Reference</dt><dd><?= e($m['membership_no']) ?> certificate</dd>
    </dl>
    <div class="field mt-s"><label for="c-note">Transfer details <span class="opt">(optional)</span></label><input id="c-note" name="note" placeholder="e.g. date paid, bank, sender name"></div>
    <button class="btn btn--outline btn--block mt-s" name="method" value="bank">I’ve paid by bank transfer</button>
  </details>
</form>
<?php portalBottom();
