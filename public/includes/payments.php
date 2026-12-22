<?php
/**
 * Payments: donations and membership dues, online via Paystack or recorded manually.
 * Paystack keys are set in Admin → Settings. Amounts are always checked on the server.
 */
declare(strict_types=1);

const PAYMENT_STATUSES = [
    'pending'   => ['Pending', 'warning'],
    'paid'      => ['Paid', 'success'],
    'pledged'   => ['Pledged', 'info'],
    'failed'    => ['Failed', 'danger'],
    'cancelled' => ['Cancelled', 'muted'],
];
const PAYMENT_METHODS = ['paystack' => 'Paystack (online)', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'other' => 'Other'];
const DONATION_PURPOSES = ['Where it’s needed most', 'Climate action & Green Earth', 'ProCYM — young meteorologists', 'ProWAM — public awareness', 'Training & scholarships', 'AMPON Charity', 'Event sponsorship'];

function paystackEnabled(): bool
{
    return getSetting('paystack_public_key') !== '' && getSetting('paystack_secret_key') !== '';
}

function paystackTestMode(): bool
{
    return str_starts_with(getSetting('paystack_secret_key'), 'sk_test_');
}

function newPaymentReference(string $type): string
{
    do {
        $ref = 'AMP-' . (['dues' => 'DUE', 'cert' => 'CRT'][$type] ?? 'DON') . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    } while (dbValue("SELECT COUNT(*) FROM am_payments WHERE reference = ?", [$ref]));
    return $ref;
}

/** Short description of what a payment was for, e.g. "Dues 2026", "Certificate", "Donation". */
function paymentLabel(array $p): string
{
    return match ($p['type']) { 'dues' => 'Dues ' . duesYearsLabel(duesPaymentYears($p)), 'cert' => 'Certificate', default => 'Donation' };
}

/** Creates a payment row and returns it. */
function createPayment(array $p): array
{
    $ref = newPaymentReference($p['type']);
    $id = dbRun("INSERT INTO am_payments (reference, type, member_id, name, email, phone, amount, purpose, dues_year, dues_years, method, status, message, notes, recorded_by, paid_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
        $ref, $p['type'], $p['member_id'] ?? null, $p['name'] ?? null, $p['email'] ?? null, $p['phone'] ?? null,
        (float)$p['amount'], $p['purpose'] ?? null, $p['dues_year'] ?? null, $p['dues_years'] ?? null, $p['method'] ?? 'paystack', $p['status'] ?? 'pending',
        $p['message'] ?? null, $p['notes'] ?? null, $p['recorded_by'] ?? null, ($p['status'] ?? '') === 'paid' ? date('Y-m-d H:i:s') : null,
    ]);
    return dbOne("SELECT * FROM am_payments WHERE id = ?", [(int)$id]);
}

function paystackRequest(string $method, string $path, ?array $body = null): ?array
{
    $ch = curl_init('https://api.paystack.co' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . getSetting('paystack_secret_key'), 'Content-Type: application/json'],
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) { error_log("Paystack $path failed: $err"); return null; }
    return json_decode((string)$raw, true);
}

/** Starts a Paystack checkout; returns the authorisation URL or null. */
function paystackInitialize(array $payment): ?string
{
    $res = paystackRequest('POST', '/transaction/initialize', [
        'email'        => $payment['email'],
        'amount'       => (int)round((float)$payment['amount'] * 100),   // kobo
        'currency'     => 'NGN',
        'reference'    => $payment['reference'],
        'callback_url' => url('/pay/callback'),
        'metadata'     => [
            'payment_id' => (int)$payment['id'],
            'type'       => $payment['type'],
            'custom_fields' => [
                ['display_name' => 'Purpose', 'variable_name' => 'purpose', 'value' => $payment['type'] === 'dues' ? 'Membership dues ' . duesYearsLabel(duesPaymentYears($payment)) : ($payment['type'] === 'cert' ? 'Membership certificate' : (string)$payment['purpose'])],
            ],
        ],
    ]);
    return !empty($res['status']) ? ($res['data']['authorization_url'] ?? null) : null;
}

/** Confirms a payment with Paystack and records it. Safe to call more than once. */
function paystackVerify(string $reference): ?array
{
    $payment = dbOne("SELECT * FROM am_payments WHERE reference = ?", [$reference]);
    if (!$payment) return null;
    if ($payment['status'] === 'paid') return $payment;
    $res  = paystackRequest('GET', '/transaction/verify/' . rawurlencode($reference));
    $data = $res['data'] ?? [];
    $expected = (int)round((float)$payment['amount'] * 100);
    if (!empty($res['status']) && ($data['status'] ?? '') === 'success' && (int)($data['amount'] ?? 0) === $expected && ($data['currency'] ?? '') === 'NGN') {
        markPaymentPaid($payment, (string)($data['id'] ?? ''), (string)($data['channel'] ?? ''));
    } elseif (in_array($data['status'] ?? '', ['failed', 'abandoned', 'reversed'], true)) {
        dbRun("UPDATE am_payments SET status = 'failed', gateway_ref = ? WHERE id = ? AND status = 'pending'", [(string)($data['id'] ?? ''), (int)$payment['id']]);
    }
    return dbOne("SELECT * FROM am_payments WHERE id = ?", [(int)$payment['id']]);
}

function markPaymentPaid(array $payment, string $gatewayRef = '', string $channel = '', ?int $adminId = null): void
{
    $updated = dbRun("UPDATE am_payments SET status = 'paid', paid_at = NOW(), gateway_ref = COALESCE(NULLIF(?, ''), gateway_ref), channel = COALESCE(NULLIF(?, ''), channel), recorded_by = COALESCE(?, recorded_by)
                      WHERE id = ? AND status <> 'paid'", [$gatewayRef, $channel, $adminId, (int)$payment['id']]);
    if (!$updated) return;   // already recorded
    $payment = dbOne("SELECT * FROM am_payments WHERE id = ?", [(int)$payment['id']]);
    logActivity($adminId ? 'admin' : 'system', $adminId, $adminId ? (string)($_SESSION['admin_name'] ?? 'Admin') : 'Paystack', 'payment.paid', 'payment', (int)$payment['id'], $payment['reference'] . ' ' . money($payment['amount']));

    if ($payment['type'] === 'cert') certPaymentReceived($payment);
    if ($payment['type'] === 'dues' && $payment['member_id']) {
        foreach (duesPaymentYears($payment) as $y) dbRun("INSERT IGNORE INTO am_dues_years (member_id, year, payment_id) VALUES (?, ?, ?)", [(int)$payment['member_id'], $y, (int)$payment['id']]);
    }

    $what = match ($payment['type']) {
        'dues'  => 'membership dues for ' . duesYearsLabel(duesPaymentYears($payment)),
        'cert'  => 'membership certificate (hard and soft copy)',
        default => 'donation' . ($payment['purpose'] ? ' (' . $payment['purpose'] . ')' : ''),
    };
    $afterText = match ($payment['type']) {
        'dues'  => '<p>Thank you for keeping your membership active. You can request or download your membership certificate in the member portal.</p>',
        'cert'  => '<p>The secretariat will now print your certificate. We’ll email you when it is issued: the soft copy can then be downloaded from the member portal, and the hard copy will be delivered to the address you gave.</p>',
        default => '<p>Your generosity helps AMPON advance weather and climate science for a safer, greener Nigeria.</p>',
    };
    $toPortal = in_array($payment['type'], ['dues', 'cert'], true);
    if ($payment['email']) {
        sendHtmlMail($payment['email'], 'Payment received — thank you', emailLayout(
            'Thank you' . ($payment['name'] ? ', ' . e(strtok($payment['name'], ' ')) : '') . '!',
            '<p>We have received your payment of <strong>' . e(money($payment['amount'])) . '</strong> for your ' . e($what) . '.</p>
             <table style="font-size:14px;color:#3A4A57"><tr><td style="padding:2px 16px 2px 0">Reference</td><td><strong>' . e($payment['reference']) . '</strong></td></tr>
             <tr><td style="padding:2px 16px 2px 0">Date</td><td>' . e(niceDate($payment['paid_at'], 'j M Y, g:ia')) . '</td></tr></table>'
             . $afterText,
            $toPortal ? 'Open the member portal' : '', $toPortal ? url('/portal') : ''
        ));
    }
    notifyAdmin('Payment received: ' . money($payment['amount']) . ' (' . strtolower(paymentLabel($payment)) . ')',
        '<p><strong>' . e($payment['name'] ?: $payment['email']) . '</strong> paid <strong>' . e(money($payment['amount'])) . '</strong> for ' . e($what) . '.</p><p>Reference: ' . e($payment['reference']) . '</p>',
        $payment['type'] === 'cert' ? 'View certificate requests' : 'View payments', url($payment['type'] === 'cert' ? '/admin/certificates.php?status=paid' : '/admin/payments.php'));
}
