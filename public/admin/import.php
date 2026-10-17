<?php
/**
 * Imports members from a CSV (e.g. an export of the old ampon.org portal).
 * Existing emails are skipped. Imported members can be emailed an activation link.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

const IMPORT_COLUMNS = [
    'email' => 'Email (required)', 'surname' => 'Surname', 'first_name' => 'First / other names', 'title' => 'Title', 'phone' => 'Phone',
    'category' => 'Category (professional, associate, student, corporate)', 'status' => 'Status (approved or pending)', 'membership_no' => 'Membership number',
    'state' => 'State', 'employer' => 'Employer', 'cert_class' => 'Certificate class', 'institution' => 'Institution', 'org_name' => 'Organisation name',
];

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['csv'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        flash('error', 'Please choose a CSV file.');
        redirect('/admin/import.php');
    }
    $fh = fopen($file['tmp_name'], 'r');
    $head = fgetcsv($fh) ?: [];
    $head = array_map(fn($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$h))), $head);
    $alias = ['first name' => 'first_name', 'firstname' => 'first_name', 'other names' => 'first_name', 'last name' => 'surname', 'lastname' => 'surname',
              'membership no' => 'membership_no', 'membership number' => 'membership_no', 'organisation' => 'org_name', 'organization' => 'org_name', 'email address' => 'email', 'phone number' => 'phone'];
    $map = [];
    foreach ($head as $i => $h) { $key = $alias[$h] ?? str_replace(' ', '_', $h); if (isset(IMPORT_COLUMNS[$key])) $map[$i] = $key; }
    if (!in_array('email', $map, true)) {
        flash('error', 'The CSV needs an "email" column. Found: ' . implode(', ', $head));
        redirect('/admin/import.php');
    }
    $added = $skipped = $invalid = 0;
    $activate = !empty($_POST['send_activation']);
    $catMap = ['professional' => 'professional', 'non-student' => 'professional', 'associate' => 'associate', 'student' => 'student', 'corporate' => 'corporate'];
    while (($row = fgetcsv($fh)) !== false) {
        $v = array_fill_keys(array_keys(IMPORT_COLUMNS), '');
        foreach ($map as $i => $k) $v[$k] = trim((string)($row[$i] ?? ''));
        $v['email'] = strtolower($v['email']);
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) { $invalid++; continue; }
        if (dbValue("SELECT COUNT(*) FROM am_members WHERE email = ?", [$v['email']]) || ($v['membership_no'] && dbValue("SELECT COUNT(*) FROM am_members WHERE membership_no = ?", [$v['membership_no']]))) { $skipped++; continue; }
        $cat = $catMap[strtolower($v['category'])] ?? 'professional';
        $status = strtolower($v['status']) === 'pending' ? 'pending' : 'approved';
        $id = dbRun("INSERT INTO am_members (category, status, title, surname, first_name, email, phone, state, employer, cert_class, institution, org_name, membership_no, email_verified_at, approved_at, source)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, NOW(), ?, 'import')",
            [$cat, $status, $v['title'] ?: null, $v['surname'], $v['first_name'], $v['email'], $v['phone'] ?: null, $v['state'] ?: null, $v['employer'] ?: null,
             $v['cert_class'] ?: null, $v['institution'] ?: null, $v['org_name'] ?: null, $v['membership_no'] ?: null, $status === 'approved' ? date('Y-m-d H:i:s') : null]);
        if (!$id) { $invalid++; continue; }
        $m = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$id]);
        if ($status === 'approved' && !$m['membership_no']) {
            dbRun("UPDATE am_members SET membership_no = ? WHERE id = ?", [nextMembershipNumber($cat), (int)$id]);
            $m = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$id]);
        }
        if ($activate) sendMemberActivation($m);
        $added++;
    }
    fclose($fh);
    logAdmin('members.import', null, null, "$added added, $skipped skipped, $invalid invalid");
    $result = compact('added', 'skipped', 'invalid', 'activate');
}

$adminPageTitle = 'Import members';
$adminActive = 'members';
include __DIR__ . '/includes/admin_head.php';
?>
<p style="margin-bottom:14px"><a href="/admin/members.php">← All members</a></p>
<?php if ($result): ?>
<div class="am-alert am-alert-success"><i class="fa fa-check-circle"></i><span><strong><?= $result['added'] ?></strong> member(s) imported<?= $result['activate'] ? ' and sent activation emails' : '' ?>. <?= $result['skipped'] ?> skipped (already registered), <?= $result['invalid'] ?> row(s) without a valid email.</span></div>
<?php endif; ?>
<div class="am-grid am-grid-2">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-upload"></i> Upload a CSV</h2>
    <form method="post" enctype="multipart/form-data"><?= csrfField() ?>
      <div class="am-form-group"><label>CSV file</label><input class="am-input" type="file" name="csv" accept=".csv,text/csv" required></div>
      <label class="am-check" style="margin-bottom:14px"><input type="checkbox" name="send_activation" value="1"> Email each imported member a link to activate their portal account</label>
      <button class="am-btn am-btn-primary"><i class="fa fa-upload"></i> Import</button>
    </form>
  </div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-table"></i> Expected columns</h2>
    <p>The first row must be headings. Only <code>email</code> is required; other columns are optional and can be in any order.</p>
    <ul style="margin:12px 0 0 18px;line-height:1.9"><?php foreach (IMPORT_COLUMNS as $k => $l): ?><li><code><?= e($k) ?></code> — <?= e($l) ?></li><?php endforeach; ?></ul>
    <p class="am-hint" style="margin-top:10px">Members without a status are imported as approved. Approved members without a number get the next AMPON number. Emails already registered are skipped, so the import is safe to repeat.</p>
  </div>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
