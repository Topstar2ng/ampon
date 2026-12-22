<?php
/**
 * Certificate requests: a member applies and pays for the membership certificate; the secretariat
 * prints it, marks it issued (which unlocks the soft copy PDF) and the hard copy is handed over.
 * Settings → Certificates: cert_fee, cert_charge_enabled, cert_charge_percent, cert_require_dues.
 */
declare(strict_types=1);

const CERT_REQUEST_STATUSES = [
    'unpaid'    => ['Awaiting payment', 'warning'],
    'paid'      => ['Paid — to be printed', 'info'],
    'issued'    => ['Issued', 'success'],
    'delivered' => ['Hard copy received', 'success'],
    'cancelled' => ['Cancelled', 'muted'],
];

function certFee(): float { return max(0.0, (float)getSetting('cert_fee', '0')); }

/** Processing charge percentage added to online payments (0 when switched off). */
function certChargePercent(): float
{
    return getSetting('cert_charge_enabled', '1') === '1' ? max(0.0, (float)getSetting('cert_charge_percent', '0')) : 0.0;
}

function certCharge(float $fee): float { return round($fee * certChargePercent() / 100, 2); }

function certRequiresDues(): bool { return getSetting('cert_require_dues', '1') === '1'; }

/** The member's most recent request that wasn't cancelled. */
function latestCertRequest(int $memberId): ?array
{
    return dbOne("SELECT * FROM am_certificate_requests WHERE member_id = ? AND status <> 'cancelled' ORDER BY id DESC LIMIT 1", [$memberId]);
}

function certificateIssued(array $m): bool
{
    return (bool)dbValue("SELECT COUNT(*) FROM am_certificate_requests WHERE member_id = ? AND status IN ('issued','delivered')", [(int)$m['id']]);
}

/** Soft copy (PDF) download: approved, certificate issued, and dues settled when Settings require them. */
function certificateDownloadable(array $m): bool
{
    return $m['status'] === 'approved' && certificateIssued($m) && (!certRequiresDues() || duesUpToDate($m));
}

/** Why the member can't request a certificate right now, or null if they can. */
function certRequestBlocker(array $m): ?string
{
    if ($m['status'] !== 'approved') return 'You can request your certificate once your membership is approved.';
    $r = latestCertRequest((int)$m['id']);
    if ($r && $r['status'] !== 'unpaid') return 'You have already requested your certificate.';
    if (certRequiresDues() && ($owed = duesOutstandingYears($m))) return 'Please settle your outstanding dues (' . duesYearsLabel($owed) . ', ' . money(count($owed) * duesAmount($m['category'])) . ') before requesting your certificate.';
    return null;
}

/** Name order choices for the certificate: key => printed name. */
function certNameOptions(array $m): array
{
    if ($m['category'] === 'corporate' && !empty($m['org_name'])) return ['org' => $m['org_name']];
    $title = $m['title'] ? $m['title'] . ' ' : '';
    return [
        'first'   => trim($title . $m['first_name'] . ' ' . $m['surname']),
        'surname' => trim($title . $m['surname'] . ' ' . $m['first_name']),
    ];
}

/** Name printed on the certificate: the one chosen on the issued request, else the member's name. */
function certificateName(array $m): string
{
    $name = dbValue("SELECT name_on_certificate FROM am_certificate_requests WHERE member_id = ? AND status IN ('issued','delivered','paid') AND name_on_certificate IS NOT NULL ORDER BY id DESC LIMIT 1", [(int)$m['id']]);
    return $name ?: memberName($m);
}

/** Called when a certificate payment is confirmed (Paystack or admin). */
function certPaymentReceived(array $payment): void
{
    if (!$payment['member_id']) return;
    // The member may have reported a transfer and then paid online (or the reverse): any confirmed payment settles the request.
    dbRun("UPDATE am_certificate_requests SET status = 'paid', paid_at = NOW(), payment_id = ? WHERE member_id = ? AND status = 'unpaid'", [(int)$payment['id'], (int)$payment['member_id']]);
    dbRun("UPDATE am_payments SET status = 'cancelled', notes = CONCAT_WS('\n', notes, ?) WHERE member_id = ? AND type = 'cert' AND status IN ('pledged','pending') AND id <> ?",
        ['Superseded by ' . $payment['reference'], (int)$payment['member_id'], (int)$payment['id']]);
}

/** Marks a paid request as issued and emails the member that the soft copy is ready. */
function certIssue(array $req, int $adminId): bool
{
    if ($req['status'] !== 'paid') return false;
    dbRun("UPDATE am_certificate_requests SET status = 'issued', issued_at = NOW(), issued_by = ? WHERE id = ? AND status = 'paid'", [$adminId, (int)$req['id']]);
    $m = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$req['member_id']]);
    if ($m) {
        sendHtmlMail($m['email'], 'Your AMPON membership certificate is ready', emailLayout(
            'Your certificate is ready',
            '<p>Dear ' . e($m['first_name'] ?: memberPlainName($m)) . ',</p>
             <p>Your AMPON membership certificate has been issued. You can download the soft copy from the member portal now.</p>'
             . ($req['delivery_address'] ? '<p>Your hard copy will be delivered to: <strong>' . e($req['delivery_address']) . '</strong>. Please confirm in the portal once you receive it.</p>' : ''),
            'Download my certificate', url('/portal')
        ));
    }
    return true;
}
