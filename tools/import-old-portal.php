<?php
/**
 * One-off import from the old ampon.org portal database into the new site.
 * Run on the production server, outside the web root:
 *   php import-old-portal.php <docroot> <old-db .cnf> [--commit]
 * Without --commit it only reports what it would do. Safe to repeat: existing emails are skipped.
 *
 * Imports: members (member_nonstudents, member_corporate, and registrations found only in the
 * older `member` table, as pending), phones, employer, state, certificate class, photos,
 * certificate payment history (as member notes) and newsletter subscribers.
 * Old plain-text passwords are never imported; only proper bcrypt hashes are kept.
 */
declare(strict_types=1);

[$docroot, $cnf] = [rtrim($argv[1] ?? '', '/'), $argv[2] ?? ''];
$commit = in_array('--commit', $argv, true);
if (!is_file("$docroot/includes/functions.php") || !is_file($cnf)) {
    fwrite(STDERR, "Usage: php import-old-portal.php <docroot> <old-db .cnf> [--commit]\n");
    exit(1);
}
define('CLI_HOST', 'ampon.org');
require "$docroot/includes/functions.php";
if (!$con) { fwrite(STDERR, "Cannot connect to the new database.\n"); exit(1); }

$c = parse_ini_file($cnf, true, INI_SCANNER_RAW)['client'];
$old = mysqli_connect($c['host'] ?? 'localhost', $c['user'], trim($c['password'], '"'), $c['database']);
mysqli_set_charset($old, 'utf8mb4');
$q = fn(string $sql) => mysqli_query($old, $sql)->fetch_all(MYSQLI_ASSOC);
$key = fn(?string $email) => strtolower(trim((string)$email));

// ------------------------------------------------------------ Lookups
$states = array_column($q("SELECT tblid, name FROM state"), 'name', 'tblid');
$orgs   = array_column($q("SELECT tblid, organization FROM organizations"), 'organization', 'tblid');

$phones = [];
foreach ($q("SELECT m.email, c.tel FROM contacttbl c JOIN member m ON m.tblid = c.memberid WHERE c.tel <> ''") as $r) {
    $phones[$key($r['email'])] = trim($r['tel']);
}

// Certificate history from the old portal, kept as a note on each member.
$notes = [];
$confirmed = array_flip(array_column($q("SELECT paytblid FROM certificate_paymentconfirmation"), 'paytblid'));
foreach ($q("SELECT d.tblid, d.email, d.date, d.membership_type FROM certificate_delivery d") as $d) {
    $notes[$key($d['email'])][] = 'Certificate requested ' . substr((string)$d['date'], 0, 10) . ($d['membership_type'] ? " ({$d['membership_type']})" : '');
    foreach ($q("SELECT tblid, amount, date FROM certificate_payment WHERE cert_id = " . (int)$d['tblid']) as $p) {
        $notes[$key($d['email'])][] = 'Certificate payment NGN ' . number_format((float)$p['amount']) . ' on ' . substr((string)$p['date'], 0, 10)
            . (isset($confirmed[$p['tblid']]) ? ', confirmed by admin' : ', not confirmed');
    }
}

// ------------------------------------------------------------ Members
$stats = ['added' => 0, 'skipped_existing' => 0, 'invalid_email' => 0, 'photos' => 0, 'kept_password' => 0, 'old_numbers' => 0, 'new_numbers' => 0, 'pending' => 0];
$invalid = [];
$seen = [];

$addMember = function (array $v, ?string $photoSrc = null) use (&$stats, &$invalid, &$seen, $commit, $notes, $phones, $key): void {
    $email = $key($v['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $stats['invalid_email']++; $invalid[] = $v['email'] ?: '(blank)'; return; }
    if (isset($seen[$email]) || dbValue("SELECT COUNT(*) FROM am_members WHERE email = ?", [$email])) { $stats['skipped_existing']++; return; }
    $seen[$email] = true;
    $no = trim(preg_replace('#/+#', '/', (string)($v['membership_no'] ?? '')));
    if ($no !== '' && dbValue("SELECT COUNT(*) FROM am_members WHERE membership_no = ?", [$no])) $no = '';
    $v['phone'] = ($v['phone'] ?? '') ?: ($phones[$email] ?? '');
    $note = isset($notes[$email]) ? "Imported from the old portal.\n" . implode("\n", $notes[$email]) : 'Imported from the old portal.';
    $hash = str_starts_with((string)($v['password'] ?? ''), '$2y$') ? $v['password'] : null;

    $stats['added']++;
    if ($hash) $stats['kept_password']++;
    if ($v['status'] === 'pending') $stats['pending']++;
    if ($no !== '') $stats['old_numbers']++;
    elseif ($v['status'] === 'approved') $stats['new_numbers']++;
    if ($photoSrc && is_file($photoSrc)) $stats['photos']++;
    if (!$commit) return;

    $photo = null;
    if ($photoSrc && is_file($photoSrc) && ($info = @getimagesize($photoSrc)) && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        $dir = DATA_DIR . '/private/photos';
        if (!is_dir($dir)) mkdir($dir, 0750, true);
        $name = date('Ymd') . '_' . bin2hex(random_bytes(12)) . ($info[2] === IMAGETYPE_PNG ? '.png' : '.jpg');
        if (copy($photoSrc, "$dir/$name")) $photo = "photos/$name";
    }
    $created = $v['created_at'] ?: date('Y-m-d H:i:s');
    $id = (int)dbRun("INSERT INTO am_members (category, status, surname, first_name, email, phone, password, gender, state, employer, employer_address, cert_class,
                        post_training_centre, org_name, rc_number, website, org_profile, org_address, photo, membership_no, email_verified_at, approved_at, notes, source, created_at)
                      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'import', ?)", [
        $v['category'], $v['status'], mb_substr(trim((string)$v['surname']), 0, 80), mb_substr(trim((string)$v['first_name']), 0, 120), $email,
        mb_substr($v['phone'], 0, 40) ?: null, $hash, $v['gender'] ?? null, $v['state'] ?? null, mb_substr((string)($v['employer'] ?? ''), 0, 200) ?: null,
        mb_substr((string)($v['employer_address'] ?? ''), 0, 255) ?: null, $v['cert_class'] ?? null, mb_substr((string)($v['post_training_centre'] ?? ''), 0, 80) ?: null,
        $v['org_name'] ?? null, $v['rc_number'] ?? null, $v['website'] ?? null, $v['org_profile'] ?? null, mb_substr((string)($v['org_address'] ?? ''), 0, 255) ?: null,
        $photo, $no ?: null, $created, $v['status'] === 'approved' ? ($v['approved_at'] ?: $created) : null, $note, $created,
    ]);
    if ($id && $v['status'] === 'approved' && $no === '') {
        dbRun("UPDATE am_members SET membership_no = ? WHERE id = ?", [nextMembershipNumber($v['category']), $id]);
    }
};
$certClass = fn(?string $c) => ($c = trim((string)$c)) === '' ? null : preg_replace_callback('/^class\s+/i', fn() => 'Class ', $c);
$oldPhoto  = fn(?string $p) => ($p = trim((string)$p)) === '' ? null : (realpath("$docroot/members/" . $p) ?: null);

// 1. Current members (old portal's main table).
foreach ($q("SELECT * FROM member_nonstudents ORDER BY id") as $r) {
    $type = strtolower(trim((string)$r['membership_type']));
    $addMember([
        'email' => $r['email'], 'surname' => $r['surname'], 'first_name' => $r['othernames'], 'phone' => trim((string)$r['contact']),
        'password' => $r['password'], 'category' => in_array($type, ['associate', 'student'], true) ? $type : 'professional',
        'status' => (int)$r['status'] === 1 ? 'approved' : 'pending', 'membership_no' => $r['certificate_number'],
        'state' => $states[$r['work_state']] ?? null, 'employer' => $orgs[$r['employer_id']] ?? null, 'employer_address' => $r['employer_address'],
        'cert_class' => $certClass($r['certificate_class']), 'post_training_centre' => $r['post_training_center'],
        'created_at' => $r['created_at'], 'approved_at' => $r['certificate_date'] ? $r['certificate_date'] . ' 00:00:00' : null,
    ], $oldPhoto($r['passport']));
}

// 2. Corporate members.
foreach ($q("SELECT * FROM member_corporate ORDER BY id") as $r) {
    $addMember([
        'email' => $r['email'] ?: $r['contact_email'], 'surname' => $r['surname'], 'first_name' => $r['othernames'], 'phone' => trim((string)$r['contact']),
        'password' => $r['password'], 'category' => 'corporate', 'status' => (int)$r['status'] === 1 ? 'approved' : 'pending',
        'membership_no' => $r['certificate_number'], 'org_name' => $r['company_name'], 'rc_number' => $r['rc_number'] ?: null,
        'website' => $r['official_website'] ?: null, 'org_profile' => $r['official_profile'] ?: null, 'org_address' => $r['official_address'],
        'created_at' => $r['created_at'], 'approved_at' => $r['certificate_date'] ? $r['certificate_date'] . ' 00:00:00' : null,
    ], $oldPhoto($r['passport']));
}

// 3. Registrations that exist only in the older `member` table: imported as pending for an admin to review.
foreach ($q("SELECT * FROM member ORDER BY tblid") as $r) {
    $addMember([
        'email' => $r['email'], 'surname' => $r['sname'], 'first_name' => $r['othernames'], 'category' => 'professional',
        'status' => 'pending', 'created_at' => $r['date'],
    ]);
}

// ------------------------------------------------------------ Newsletter subscribers
$subs = ['added' => 0, 'skipped' => 0, 'invalid' => 0];
$seenSubs = [];
foreach ($q("SELECT email, datetime FROM emailsubscribers WHERE status = 1 ORDER BY tblid") as $r) {
    $email = $key($r['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $subs['invalid']++; continue; }
    if (isset($seenSubs[$email]) || dbValue("SELECT COUNT(*) FROM am_subscribers WHERE email = ?", [$email])) { $subs['skipped']++; continue; }
    $seenSubs[$email] = true;
    $subs['added']++;
    if ($commit) {
        dbRun("INSERT INTO am_subscribers (email, status, token, source, confirmed_at, created_at) VALUES (?, 'active', ?, 'old-site', ?, ?)",
            [$email, bin2hex(random_bytes(16)), $r['datetime'], $r['datetime']]);
    }
}

echo ($commit ? "IMPORTED" : "DRY RUN (nothing written; add --commit)") . "\n";
echo "Members:     " . json_encode($stats) . "\n";
echo "Subscribers: " . json_encode($subs) . "\n";
if ($invalid) echo "Invalid member emails skipped: " . count($invalid) . "\n";
echo "New site totals: members " . dbValue("SELECT COUNT(*) FROM am_members") . ", subscribers " . dbValue("SELECT COUNT(*) FROM am_subscribers") . "\n";
