<?php
/**
 * Membership: categories, statuses, numbering, dues and certificates.
 * Categories and titles follow Article III of the AMPON Constitution.
 */
declare(strict_types=1);

const MEMBER_CATEGORIES = [
    'professional' => ['label' => 'Professional', 'code' => 'MMPN', 'title' => 'Member, Meteorological Professionals of Nigeria'],
    'associate'    => ['label' => 'Associate',    'code' => 'AMPN', 'title' => 'Associate, Meteorological Professionals of Nigeria'],
    'student'      => ['label' => 'Student',      'code' => 'AMPN', 'title' => 'Associate, Meteorological Professionals of Nigeria'],
    'corporate'    => ['label' => 'Corporate',    'code' => 'CMPN', 'title' => 'Corporate, Meteorological Professionals of Nigeria'],
];

const MEMBER_STATUSES = [
    'unverified' => ['Email not verified', 'muted'],
    'pending'    => ['Awaiting approval', 'warning'],
    'approved'   => ['Approved', 'success'],
    'rejected'   => ['Not approved', 'danger'],
    'suspended'  => ['Suspended', 'danger'],
];

const NG_STATES = ['Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara', 'Outside Nigeria'];

const CERT_CLASSES = ['Class I', 'Class II', 'Class III', 'Class IV', 'None'];

function categoryLabel(?string $c): string { return MEMBER_CATEGORIES[$c]['label'] ?? ucfirst((string)$c); }
function statusLabel(?string $s): string { return MEMBER_STATUSES[$s][0] ?? ucfirst((string)$s); }
function statusTone(?string $s): string { return MEMBER_STATUSES[$s][1] ?? 'muted'; }

function memberName(array $m): string
{
    if ($m['category'] === 'corporate' && !empty($m['org_name'])) return $m['org_name'];
    return trim(($m['title'] ? $m['title'] . ' ' : '') . $m['first_name'] . ' ' . $m['surname']);
}

function memberPlainName(array $m): string
{
    return $m['category'] === 'corporate' && !empty($m['org_name']) ? $m['org_name'] : trim($m['first_name'] . ' ' . $m['surname']);
}

/** AMPON/MMPN/2026/0001 — the sequence runs across all categories. */
function nextMembershipNumber(string $category): string
{
    $code = MEMBER_CATEGORIES[$category]['code'] ?? 'AMPN';
    $seq  = (int)dbValue("SELECT COUNT(*) FROM am_members WHERE membership_no IS NOT NULL") + 1;
    do {
        $no = sprintf('AMPON/%s/%s/%04d', $code, date('Y'), $seq++);
    } while (dbValue("SELECT COUNT(*) FROM am_members WHERE membership_no = ?", [$no]));
    return $no;
}

// ---------------------------------------------------------------- Dues

function duesAmount(string $category): float { return (float)getSetting('dues_' . $category, '0'); }

/** Years a member has paid dues for (year => true). */
function duesPaidYears(int $memberId): array
{
    $out = [];
    foreach (dbAll("SELECT year FROM am_dues_years WHERE member_id = ?", [$memberId]) as $r) $out[(int)$r['year']] = true;
    return $out;
}

/** Years a dues payment covers, oldest first. */
function duesPaymentYears(array $p): array
{
    $ys = array_values(array_filter(array_map('intval', explode(',', (string)($p['dues_years'] ?? '')))));
    if (!$ys && !empty($p['dues_year'])) $ys = [(int)$p['dues_year']];
    sort($ys);
    return $ys;
}

/** "2026", "2024–2026" or "2023, 2025". */
function duesYearsLabel(array $years): string
{
    if (!$years) return '';
    sort($years);
    $first = reset($years); $last = end($years);
    if (count($years) > 1 && $last - $first === count($years) - 1) return "{$first}–{$last}";
    return implode(', ', $years);
}

/** "count dues from" floor in Settings (0 = none). */
function duesStartFloor(): int { return (int)getSetting('dues_start_year', '0'); }

/** First year a member owes dues: their registration year, but not before the Settings floor. Keep in step with duesOutstandingSql(). */
function duesStartYear(array $m): int
{
    $now = (int)date('Y');
    $reg = (int)substr((string)($m['created_at'] ?? ''), 0, 4);
    if ($reg < 1990 || $reg > $now) $reg = $now;
    return min($now, max($reg, duesStartFloor()));
}

/** Unpaid dues years from the start year up to this year, oldest first. Empty when the category pays no dues. */
function duesOutstandingYears(array $m): array
{
    if (duesAmount($m['category']) <= 0) return [];
    $paid = duesPaidYears((int)$m['id']);
    return array_values(array_filter(range(duesStartYear($m), (int)date('Y')), fn($y) => !isset($paid[$y])));
}

function duesOutstandingTotal(array $m): float
{
    return count(duesOutstandingYears($m)) * duesAmount($m['category']);
}

function duesUpToDate(array $m): bool { return !duesOutstandingYears($m); }

/** Whether a given year is settled (years before the member's start year are not owed). */
function duesPaidFor(array $m, int $year): bool
{
    if (duesAmount($m['category']) <= 0 || $year < duesStartYear($m)) return true;
    return isset(duesPaidYears((int)$m['id'])[$year]);
}

/** SQL for the number of unpaid dues years of member alias $a (0 for categories without dues). Mirrors duesOutstandingYears(). */
function duesOutstandingSql(string $a = 'm'): string
{
    $y = (int)date('Y');
    $floor = duesStartFloor();
    $priced = array_values(array_filter(array_keys(MEMBER_CATEGORIES), fn($c) => duesAmount($c) > 0));
    if (!$priced) return '0';
    $cats = implode(',', array_map(fn($c) => "'" . preg_replace('/[^a-z_]/', '', $c) . "'", $priced));
    $start = "LEAST($y, GREATEST($floor, IF(YEAR($a.created_at) BETWEEN 1990 AND $y, YEAR($a.created_at), $y)))";
    return "(CASE WHEN $a.category IN ($cats) THEN ($y - $start + 1) - (SELECT COUNT(*) FROM am_dues_years dy WHERE dy.member_id = $a.id AND dy.year BETWEEN $start AND $y) ELSE 0 END)";
}

/** Members in good standing: approved, with no outstanding dues years. */
function memberInGoodStanding(array $m): bool
{
    return $m['status'] === 'approved' && duesUpToDate($m);
}

/** Last day the certificate is valid. */
function certificateValidUntil(array $m): string
{
    if (duesAmount($m['category']) <= 0) return date('Y') . '-12-31';
    $years = array_keys(duesPaidYears((int)$m['id']));
    return $years ? max($years) . '-12-31' : date('Y') . '-12-31';
}

function ensureCertCode(array &$m): string
{
    if (!empty($m['cert_code'])) return $m['cert_code'];
    do {
        $code = strtoupper(substr(str_replace(['0', 'O', '1', 'I'], '', bin2hex(random_bytes(10))), 0, 10));
    } while (strlen($code) < 10 || dbValue("SELECT COUNT(*) FROM am_members WHERE cert_code = ?", [$code]));
    dbRun("UPDATE am_members SET cert_code = ? WHERE id = ?", [$code, (int)$m['id']]);
    return $m['cert_code'] = $code;
}

// ---------------------------------------------------------------- Workflow

function approveMember(array $m, int $adminId): string
{
    $no = $m['membership_no'] ?: nextMembershipNumber($m['category']);
    dbRun("UPDATE am_members SET status = 'approved', membership_no = ?, approved_at = NOW(), approved_by = ?, rejection_reason = NULL WHERE id = ?", [$no, $adminId, (int)$m['id']]);
    $m['membership_no'] = $no;
    ensureCertCode($m);
    $dues = duesAmount($m['category']);
    sendHtmlMail($m['email'], 'Your AMPON membership has been approved', emailLayout(
        'Welcome to AMPON, ' . e($m['category'] === 'corporate' ? ($m['org_name'] ?: 'colleague') : $m['first_name']) . '!',
        '<p>We are delighted to confirm that your application for <strong>' . e(categoryLabel($m['category'])) . ' membership</strong> has been approved.</p>
         <p>Your membership number is <strong>' . e($no) . '</strong>.</p>'
         . ($dues > 0 ? '<p>Please pay your ' . date('Y') . ' annual dues of <strong>' . e(money($dues)) . '</strong> from the member portal' . (certRequiresDues() ? ', then request your membership certificate there.' : '. You can also request your membership certificate there.') . '</p>'
                      : '<p>You can now request your membership certificate from the member portal.</p>'),
        'Go to the member portal', url('/portal')
    ));
    return $no;
}

function rejectMember(array $m, string $reason): void
{
    dbRun("UPDATE am_members SET status = 'rejected', rejection_reason = ? WHERE id = ?", [$reason, (int)$m['id']]);
    sendHtmlMail($m['email'], 'Your AMPON membership application', emailLayout(
        'About your membership application',
        '<p>Thank you for applying to join the Association of Meteorological Professionals of Nigeria.</p>
         <p>After review, we are unable to approve your application at this time' . ($reason ? ' for the following reason:</p><blockquote style="border-left:3px solid #F5A524;margin:0;padding:6px 14px;color:#3A4A57">' . nl2br(e($reason)) . '</blockquote><p>' : '. ') . 'You can update your details and contact the secretariat if you have any questions.</p>',
        'Update my application', url('/portal')
    ));
}

function sendMemberVerification(array $m): void
{
    $token = bin2hex(random_bytes(20));
    dbRun("UPDATE am_members SET verify_token = ? WHERE id = ?", [$token, (int)$m['id']]);
    sendHtmlMail($m['email'], 'Confirm your email — AMPON membership', emailLayout(
        'Please confirm your email address',
        '<p>Thank you for applying for <strong>' . e(categoryLabel($m['category'])) . ' membership</strong> of AMPON.</p>
         <p>Click the button below to confirm your email address. Your application will then go to the Membership Committee for review.</p>',
        'Confirm my email', url('/portal/verify?token=' . $token),
        'You received this because this address was used to apply for AMPON membership.'
    ));
}

function sendMemberPasswordReset(array $m): void
{
    $token = bin2hex(random_bytes(32));
    dbRun("UPDATE am_members SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 2 HOUR) WHERE id = ?", [hash('sha256', $token), (int)$m['id']]);
    sendHtmlMail($m['email'], 'Reset your AMPON portal password', emailLayout(
        'Reset your password',
        '<p>We received a request to reset the password for your AMPON member portal account.</p><p>This link is valid for 2 hours. If you didn’t ask for it, you can ignore this email.</p>',
        'Choose a new password', url('/portal/reset?token=' . $token)
    ));
}

/** Members imported from the old portal get an email to set their password. */
function sendMemberActivation(array $m): void
{
    $token = bin2hex(random_bytes(32));
    dbRun("UPDATE am_members SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 14 DAY) WHERE id = ?", [hash('sha256', $token), (int)$m['id']]);
    sendHtmlMail($m['email'], 'Activate your new AMPON member portal account', emailLayout(
        'Your new AMPON member portal',
        '<p>AMPON has moved to a new website and member portal. Your membership' . ($m['membership_no'] ? ' (<strong>' . e($m['membership_no']) . '</strong>)' : '') . ' has been carried over.</p>
         <p>Set a password to activate your account. You can then pay your dues, update your profile and get your membership certificate.</p>',
        'Activate my account', url('/portal/reset?token=' . $token . '&activate=1'),
        'This link is valid for 14 days.'
    ));
}
