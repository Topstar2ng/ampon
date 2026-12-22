<?php
/**
 * Payments:
 *   POST /pay/donate    online donation (Paystack) or pledge by bank transfer
 *   POST /pay/dues      member dues (portal)
 *   POST /pay/certificate  membership certificate request (portal)
 *   GET  /pay/callback  Paystack returns the payer here
 *   POST /pay/webhook   Paystack server-to-server notification (signature checked)
 */
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$action = (string)($_GET['action'] ?? '');

// ---------------------------------------------------------------- Webhook
if ($action === 'webhook') {
    $raw = file_get_contents('php://input') ?: '';
    $secret = getSetting('paystack_secret_key');
    if ($secret === '' || !hash_equals(hash_hmac('sha512', $raw, $secret), (string)($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? ''))) {
        http_response_code(401);
        exit;
    }
    $event = json_decode($raw, true);
    if (($event['event'] ?? '') === 'charge.success' && !empty($event['data']['reference'])) {
        paystackVerify((string)$event['data']['reference']);   // re-confirm with the API before recording
    }
    http_response_code(200);
    exit('ok');
}

// ---------------------------------------------------------------- Callback
if ($action === 'callback') {
    $ref = preg_replace('/[^A-Za-z0-9-]/', '', (string)($_GET['reference'] ?? $_GET['trxref'] ?? ''));
    $payment = $ref ? paystackVerify($ref) : null;
    $status = $payment['status'] ?? 'unknown';
    $page = ['title' => $status === 'paid' ? 'Payment received' : 'Payment not completed', 'description' => 'Payment status.', 'path' => '/pay/callback', 'noindex' => true, 'ads' => false];
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="page-hero page-hero--compact">
      <div class="page-hero__media"><?= photo($status === 'paid' ? 'green-savanna' : 'storm-clouds', '', ['eager' => true]) ?></div>
      <div class="container page-hero__inner">
        <p class="eyebrow eyebrow--light"><?= $status === 'paid' ? 'Thank you' : 'Payment' ?></p>
        <h1 class="page-hero__title"><?= $status === 'paid' ? 'Payment <span class="accent">received</span>' : 'Your payment wasn’t <span class="accent">completed</span>' ?></h1>
      </div>
    </section>
    <section class="section">
      <div class="container container--narrow">
        <div class="form-card">
          <?php if ($payment): ?>
            <dl class="receipt">
              <dt>Reference</dt><dd><?= e($payment['reference']) ?></dd>
              <dt>Amount</dt><dd><?= e(money($payment['amount'])) ?></dd>
              <dt>For</dt><dd><?= match ($payment['type']) { 'dues' => 'Membership dues ' . e(duesYearsLabel(duesPaymentYears($payment))), 'cert' => 'Membership certificate', default => e('Donation' . ($payment['purpose'] ? ' — ' . $payment['purpose'] : '')) } ?></dd>
              <dt>Status</dt><dd><?= e(PAYMENT_STATUSES[$status][0] ?? $status) ?></dd>
            </dl>
          <?php endif; ?>
          <p class="mt-m"><?= $status === 'paid'
              ? 'A receipt has been sent to ' . e((string)$payment['email']) . '. ' . match ($payment['type']) { 'dues' => 'Thank you for keeping your membership active.', 'cert' => 'The secretariat will print your certificate and email you when the soft copy is ready; the hard copy will be delivered to you.', default => 'Your generosity helps AMPON build a safer, greener Nigeria.' }
              : 'No money has been taken. You can try again, or pay by bank transfer to ' . e(org('bank')) . ', account ' . e(org('bank_no')) . ' (' . e(org('bank_name')) . ').' ?></p>
          <div class="btn-row mt-m">
            <?php if (in_array($payment['type'] ?? '', ['dues', 'cert'], true)): ?><a class="btn btn--green" href="/portal">Back to the member portal<?= icon('arrow-right', 'icon icon--sm') ?></a>
            <?php else: ?><a class="btn btn--green" href="<?= $status === 'paid' ? '/' : '/donate#give' ?>"><?= $status === 'paid' ? 'Back to the home page' : 'Try again' ?><?= icon('arrow-right', 'icon icon--sm') ?></a><?php endif; ?>
          </div>
        </div>
      </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') redirect('/donate');

// ---------------------------------------------------------------- Online donation
if ($action === 'donate') {
    $back = '/donate#give';
    $err = function (string $msg) use ($back): void { redirect('/donate?' . http_build_query(['form' => 'give', 'status' => 'error', 'msg' => $msg]) . '#give-online'); };
    if (!form_token_valid('give')) $err('Your session expired. Please try again.');
    if (rateLimited('pay_donate', 10, 30)) $err('Too many attempts. Please wait a few minutes.');
    $name   = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 160);
    $email  = strtolower(trim((string)($_POST['email'] ?? '')));
    $amount = round((float)preg_replace('/[^\d.]/', '', (string)(($_POST['amount'] ?? '') === 'other' ? ($_POST['amount_other'] ?? '') : ($_POST['amount'] ?? ''))), 2);
    $purpose = in_array($_POST['purpose'] ?? '', DONATION_PURPOSES, true) ? $_POST['purpose'] : DONATION_PURPOSES[0];
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err('Please enter your name and a valid email.');
    if ($amount < 100 || $amount > 50000000) $err('Please enter an amount of at least ₦100.');
    if (!paystackEnabled()) $err('Online giving isn’t available yet — please use the bank transfer details below.');
    $payment = createPayment(['type' => 'donation', 'name' => $name, 'email' => $email, 'phone' => mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 40) ?: null,
        'amount' => $amount, 'purpose' => $purpose, 'message' => mb_substr(trim((string)($_POST['message'] ?? '')), 0, 500) ?: null]);
    $url = paystackInitialize($payment);
    if (!$url) { dbRun("UPDATE am_payments SET status = 'failed' WHERE id = ?", [(int)$payment['id']]); $err('We couldn’t reach the payment provider. Please try again or use bank transfer.'); }
    redirect($url, 303);
}

// ---------------------------------------------------------------- Dues (members)
if ($action === 'dues') {
    $m = requireMember();
    $rate = duesAmount($m['category']);
    if ($m['status'] !== 'approved' || $rate <= 0) { flash('error', 'Dues can be paid once your membership is approved.'); redirect('/portal'); }
    $owed = duesOutstandingYears($m);
    if (!$owed) { flash('success', 'Your dues are fully paid. Thank you.'); redirect('/portal'); }
    // The member chooses how many years to pay; the oldest unpaid years are always cleared first.
    $years  = array_slice($owed, 0, max(1, min(count($owed), (int)($_POST['years'] ?? count($owed)))));
    $label  = duesYearsLabel($years);
    $amount = count($years) * $rate;
    $base = ['type' => 'dues', 'member_id' => (int)$m['id'], 'name' => memberPlainName($m), 'email' => $m['email'], 'phone' => $m['phone'], 'amount' => $amount,
             'dues_year' => max($years), 'dues_years' => implode(',', $years)];

    if (($_POST['method'] ?? '') === 'bank') {
        if (!dbValue("SELECT COUNT(*) FROM am_payments WHERE member_id = ? AND type = 'dues' AND status = 'pledged'", [(int)$m['id']])) {
            $p = createPayment($base + ['method' => 'bank_transfer', 'status' => 'pledged', 'message' => mb_substr(trim((string)($_POST['note'] ?? '')), 0, 500) ?: null]);
            notifyAdmin('Dues paid by bank transfer: ' . memberPlainName($m), '<p>' . e(memberName($m)) . ' (' . e((string)$m['membership_no']) . ') says they have paid <strong>' . e(money($amount)) . "</strong> for $label dues by bank transfer.</p>" . (!empty($_POST['note']) ? '<p>Note: ' . e((string)$_POST['note']) . '</p>' : '') . '<p>Confirm it when it reaches the account.</p>',
                'Confirm payment', url('/admin/payments.php?status=pledged'));
            logActivity('member', (int)$m['id'], memberName($m), 'dues.transfer_reported', 'payment', (int)$p['id']);
        }
        flash('success', 'Thank you. The secretariat will confirm your transfer and email you a receipt.');
        redirect('/portal');
    }
    if (!paystackEnabled()) { flash('error', 'Online payment isn’t available yet. Please pay by bank transfer.'); redirect('/portal'); }
    $payment = createPayment($base);
    $url = paystackInitialize($payment);
    if (!$url) { dbRun("UPDATE am_payments SET status = 'failed' WHERE id = ?", [(int)$payment['id']]); flash('error', 'We couldn’t reach the payment provider. Please try again.'); redirect('/portal'); }
    redirect($url, 303);
}

// ---------------------------------------------------------------- Certificate request (members)
if ($action === 'certificate') {
    $m = requireMember();
    $back = '/portal/certificate-request';
    if (!csrfValid()) { flash('error', 'Your session expired. Please try again.'); redirect($back); }
    if ($why = certRequestBlocker($m)) { flash('error', $why); redirect('/portal'); }
    $options = certNameOptions($m);
    $name    = $options[(string)($_POST['name_order'] ?? '')] ?? reset($options);
    $address = mb_substr(trim((string)($_POST['delivery_address'] ?? '')), 0, 500);
    $phone   = mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 40);
    if ($address === '' || !preg_match('/^[+\d][\d\s-]{6,19}$/', $phone)) { flash('error', 'Please enter the delivery address for your hard copy and a valid phone number.'); redirect($back); }
    $fee = certFee();
    if ($fee <= 0) { flash('error', 'Certificate requests aren’t open yet. Please check back soon.'); redirect('/portal'); }

    $online = ($_POST['method'] ?? '') !== 'bank';
    if ($online && !paystackEnabled()) { flash('error', 'Online payment isn’t available yet. Please pay by bank transfer.'); redirect($back); }
    $charge = $online ? certCharge($fee) : 0.0;
    $req = latestCertRequest((int)$m['id']);
    if ($req) {
        dbRun("UPDATE am_certificate_requests SET name_on_certificate = ?, delivery_address = ?, phone = ?, fee = ?, charge = ? WHERE id = ?", [$name, $address, $phone, $fee, $charge, (int)$req['id']]);
    } else {
        $rid = (int)dbRun("INSERT INTO am_certificate_requests (member_id, name_on_certificate, delivery_address, phone, fee, charge) VALUES (?,?,?,?,?,?)", [(int)$m['id'], $name, $address, $phone, $fee, $charge]);
        $req = dbOne("SELECT * FROM am_certificate_requests WHERE id = ?", [$rid]);
        logActivity('member', (int)$m['id'], memberName($m), 'certificate.requested', 'member', (int)$m['id']);
    }
    $base = ['type' => 'cert', 'member_id' => (int)$m['id'], 'name' => memberPlainName($m), 'email' => $m['email'], 'phone' => $phone, 'purpose' => 'Membership certificate'];

    if (!$online) {
        $pledge = $req['payment_id'] ? dbOne("SELECT * FROM am_payments WHERE id = ? AND status = 'pledged'", [(int)$req['payment_id']]) : null;
        if (!$pledge) {
            $pledge = createPayment($base + ['amount' => $fee, 'method' => 'bank_transfer', 'status' => 'pledged', 'message' => mb_substr(trim((string)($_POST['note'] ?? '')), 0, 500) ?: null]);
            dbRun("UPDATE am_certificate_requests SET payment_id = ? WHERE id = ?", [(int)$pledge['id'], (int)$req['id']]);
            notifyAdmin('Certificate fee paid by bank transfer: ' . memberPlainName($m), '<p>' . e(memberName($m)) . ' (' . e((string)$m['membership_no']) . ') says they have paid <strong>' . e(money($fee)) . '</strong> for their membership certificate by bank transfer. Please confirm it once it reaches the account.</p>',
                'Confirm payment', url('/admin/payments.php?status=pledged'));
        }
        flash('success', 'Thank you. The secretariat will confirm your transfer, then print your certificate.');
        redirect('/portal');
    }
    $payment = createPayment($base + ['amount' => $fee + $charge]);
    dbRun("UPDATE am_certificate_requests SET payment_id = ? WHERE id = ?", [(int)$payment['id'], (int)$req['id']]);
    $url = paystackInitialize($payment);
    if (!$url) { dbRun("UPDATE am_payments SET status = 'failed' WHERE id = ?", [(int)$payment['id']]); flash('error', 'We couldn’t reach the payment provider. Please try again.'); redirect($back); }
    redirect($url, 303);
}

http_response_code(404);
require __DIR__ . '/404.php';
