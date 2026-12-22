<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$id    = (int)($_GET['id'] ?? 0);
$isNew = isset($_GET['new']);
$m     = $id ? dbOne("SELECT * FROM am_members WHERE id = ?", [$id]) : null;
if (!$m && !$isNew) { flash('error', 'Member not found.'); redirect('/admin/members.php'); }
$adminId = (int)$_SESSION['admin_id'];

const MEMBER_EDIT_FIELDS = ['category', 'title', 'surname', 'first_name', 'email', 'phone', 'gender', 'state', 'employer', 'employer_address', 'job_title', 'cert_class',
    'post_training_centre', 'institution', 'course', 'admission_year', 'graduation_year', 'org_name', 'rc_number', 'website', 'org_profile', 'org_address', 'membership_no'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $v = [];
        foreach (MEMBER_EDIT_FIELDS as $f) $v[$f] = trim((string)($_POST[$f] ?? ''));
        $v['email'] = strtolower($v['email']);
        $errors = [];
        if (!isset(MEMBER_CATEGORIES[$v['category']])) $errors[] = 'Choose a category.';
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if ($v['category'] !== 'corporate' && ($v['surname'] === '' || $v['first_name'] === '')) $errors[] = 'Enter the surname and first name.';
        if ($v['category'] === 'corporate' && $v['org_name'] === '') $errors[] = 'Enter the organisation name.';
        if (dbValue("SELECT COUNT(*) FROM am_members WHERE email = ? AND id <> ?", [$v['email'], $id])) $errors[] = 'Another member already uses that email.';
        if ($v['membership_no'] !== '' && dbValue("SELECT COUNT(*) FROM am_members WHERE membership_no = ? AND id <> ?", [$v['membership_no'], $id])) $errors[] = 'That membership number is already in use.';
        if ($errors) {
            flash('error', implode(' ', $errors));
        } else {
            $v['admission_year']  = $v['admission_year'] !== '' ? (int)$v['admission_year'] : null;
            $v['graduation_year'] = $v['graduation_year'] !== '' ? (int)$v['graduation_year'] : null;
            $v['membership_no']   = $v['membership_no'] !== '' ? $v['membership_no'] : null;
            foreach ($v as $k => $val) if ($val === '') $v[$k] = null;
            $cols = array_keys($v);
            if ($isNew) {
                $status = in_array($_POST['status'] ?? '', ['pending', 'approved'], true) ? $_POST['status'] : 'pending';
                $id = (int)dbRun("INSERT INTO am_members (" . implode(',', $cols) . ", status, source, email_verified_at) VALUES (" . rtrim(str_repeat('?,', count($cols)), ',') . ", 'pending', 'admin', NOW())", array_values($v));
                logAdmin('member.created', 'member', $id);
                $m = dbOne("SELECT * FROM am_members WHERE id = ?", [$id]);
                if ($status === 'approved') { approveMember($m, $adminId); logAdmin('member.approved', 'member', $id); }
                if (!empty($_POST['send_activation'])) sendMemberActivation(dbOne("SELECT * FROM am_members WHERE id = ?", [$id]));
                flash('success', 'Member added.');
            } else {
                dbRun("UPDATE am_members SET " . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . " WHERE id = ?", [...array_values($v), $id]);
                logAdmin('member.updated', 'member', $id);
                flash('success', 'Details saved.');
            }
            redirect("/admin/member.php?id=$id");
        }
        redirect($isNew ? '/admin/member.php?new=1' : "/admin/member.php?id=$id");
    }

    if (!$m) redirect('/admin/members.php');
    switch ($action) {
        case 'approve':
            if (!empty($_POST['membership_no'])) {
                $no = trim((string)$_POST['membership_no']);
                if (dbValue("SELECT COUNT(*) FROM am_members WHERE membership_no = ? AND id <> ?", [$no, $id])) { flash('error', 'That membership number is already in use.'); break; }
                dbRun("UPDATE am_members SET membership_no = ? WHERE id = ?", [$no, $id]);
                $m['membership_no'] = $no;
            }
            $no = approveMember($m, $adminId);
            logAdmin('member.approved', 'member', $id, $no);
            flash('success', "Approved as $no. The member has been emailed.");
            break;
        case 'reject':
            rejectMember($m, trim((string)($_POST['reason'] ?? '')));
            logAdmin('member.rejected', 'member', $id, (string)($_POST['reason'] ?? ''));
            flash('success', 'Application declined and the applicant notified.');
            break;
        case 'suspend':
            dbRun("UPDATE am_members SET status = 'suspended' WHERE id = ?", [$id]);
            logAdmin('member.suspended', 'member', $id, (string)($_POST['reason'] ?? ''));
            flash('success', 'Membership suspended.');
            break;
        case 'reinstate':
            dbRun("UPDATE am_members SET status = 'approved' WHERE id = ?", [$id]);
            logAdmin('member.reinstated', 'member', $id);
            flash('success', 'Membership reinstated.');
            break;
        case 'record_dues':
            $from = (int)($_POST['year_from'] ?? date('Y'));
            $to   = (int)($_POST['year_to'] ?? $from);
            $amount = (float)str_replace(',', '', (string)($_POST['amount'] ?? '0'));
            if ($amount <= 0) { flash('error', 'Enter the amount received.'); break; }
            if ($from < 1990 || $to < $from || $to > (int)date('Y') + 1) { flash('error', 'Check the years: “to” must be the same as or after “from”.'); break; }
            $already = array_intersect(range($from, $to), array_keys(duesPaidYears($id)));
            if ($already) { flash('error', 'Dues for ' . duesYearsLabel($already) . ' are already recorded as paid.'); break; }
            $years = range($from, $to);
            $pay = createPayment(['type' => 'dues', 'member_id' => $id, 'name' => memberPlainName($m), 'email' => $m['email'], 'phone' => $m['phone'], 'amount' => $amount,
                'dues_year' => $to, 'dues_years' => implode(',', $years), 'method' => array_key_exists($_POST['method'] ?? '', PAYMENT_METHODS) ? $_POST['method'] : 'bank_transfer', 'status' => 'pending',
                'notes' => trim((string)($_POST['note'] ?? '')), 'recorded_by' => $adminId]);
            markPaymentPaid($pay, '', '', $adminId);
            flash('success', 'Dues for ' . duesYearsLabel($years) . ' recorded and a receipt emailed.');
            break;
        case 'notes':
            dbRun("UPDATE am_members SET notes = ? WHERE id = ?", [trim((string)($_POST['notes'] ?? '')), $id]);
            flash('success', 'Notes saved.');
            break;
        case 'resend_verification':
            sendMemberVerification($m);
            flash('success', 'Verification email sent.');
            break;
        case 'mark_verified':
            dbRun("UPDATE am_members SET status = 'pending', email_verified_at = NOW(), verify_token = NULL WHERE id = ? AND status = 'unverified'", [$id]);
            logAdmin('member.verified_manually', 'member', $id);
            flash('success', 'Email marked as verified. The application is now awaiting approval.');
            break;
        case 'reset_2fa':
            disableMemberTwoFactor($id);
            logAdmin('member.2fa_reset', 'member', $id);
            sendHtmlMail($m['email'], 'Two-step verification was reset', emailLayout('Two-step verification was reset',
                (memberTwoFactorRequired()
                    ? '<p>At your request, the AMPON secretariat has removed the authenticator app from your member portal account. When you sign in, we’ll now email you a code instead. You can set up an app again under Security.</p>'
                    : '<p>At your request, the AMPON secretariat has turned off two-step verification on your member portal account. You can turn it on again under Security after you sign in.</p>')
                . '<p>If you didn’t ask for this, contact the secretariat straight away.</p>'));
            flash('success', memberTwoFactorRequired() ? 'Authenticator app removed. This member will get sign-in codes by email, and has been emailed.' : 'Two-step verification turned off for this member, and they have been emailed.');
            break;
        case 'reset_password':
            $m['password'] ? sendMemberPasswordReset($m) : sendMemberActivation($m);
            logAdmin('member.reset_sent', 'member', $id);
            flash('success', $m['password'] ? 'Password reset email sent.' : 'Account activation email sent.');
            break;
        case 'delete':
            if (!adminCan('users')) { flash('error', 'Only a super admin can delete members.'); break; }
            dbRun("DELETE FROM am_members WHERE id = ?", [$id]);
            dbRun("UPDATE am_payments SET member_id = NULL WHERE member_id = ?", [$id]);
            logAdmin('member.deleted', 'member', $id, memberName($m) . ' ' . $m['email']);
            flash('success', 'Member deleted. Their payment records were kept.');
            redirect('/admin/members.php');
    }
    redirect("/admin/member.php?id=$id");
}

// Certificate download (approved members)
if ($m && ($_GET['certificate'] ?? '') === '1' && $m['status'] === 'approved') {
    require_once dirname(__DIR__) . '/includes/pdf.php';
    logAdmin('member.certificate', 'member', $id);
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="AMPON-certificate-' . preg_replace('/[^A-Za-z0-9]+/', '-', (string)$m['membership_no']) . '.pdf"');
    echo certificatePdf($m);
    exit;
}

$m ??= ['category' => 'professional', 'status' => 'pending'] + array_fill_keys(MEMBER_EDIT_FIELDS, '');
$payments = $id ? dbAll("SELECT * FROM am_payments WHERE member_id = ? ORDER BY created_at DESC", [$id]) : [];
$history  = $id ? activityFor('member', $id) : [];
$sel = fn($a, $b) => (string)$a === (string)$b ? ' selected' : '';
$field = function (string $name, string $label, string $type = 'text', array $opts = []) use ($m, $sel): void {
    echo '<div class="am-form-group"><label for="f-' . $name . '">' . e($label) . '</label>';
    if ($type === 'select') {
        echo '<select class="am-select" id="f-' . $name . '" name="' . $name . '"><option value="">—</option>';
        foreach ($opts as $k => $o) { $val = is_int($k) ? $o : $k; echo '<option value="' . e($val) . '"' . $sel($m[$name] ?? '', $val) . '>' . e($o) . '</option>'; }
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo '<textarea class="am-textarea" id="f-' . $name . '" name="' . $name . '">' . e((string)($m[$name] ?? '')) . '</textarea>';
    } else {
        echo '<input class="am-input" id="f-' . $name . '" type="' . $type . '" name="' . $name . '" value="' . e((string)($m[$name] ?? '')) . '">';
    }
    echo '</div>';
};

$adminPageTitle = $isNew ? 'Add member' : memberName($m);
$adminActive = 'members';
include __DIR__ . '/includes/admin_head.php';
?>
<p style="margin-bottom:14px"><a href="/admin/members.php">← All members</a></p>

<div class="am-split">
<div>
  <?php if (!$isNew): ?>
  <div class="am-card">
    <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap">
      <?php if ($m['photo']): ?><img src="/admin/member-file.php?id=<?= $id ?>&f=photo" alt="" style="width:96px;height:118px;object-fit:cover;border-radius:10px;border:1px solid var(--am-border)"><?php else: ?><span class="am-avatar" style="width:96px;height:96px;font-size:26px"><?= e(initials(memberPlainName($m))) ?></span><?php endif; ?>
      <div style="flex:1;min-width:220px">
        <h2 style="font-size:20px"><?= e(memberName($m)) ?></h2>
        <p class="am-muted"><?= e(categoryLabel($m['category'])) ?> member · <?= e($m['membership_no'] ?: 'No number yet') ?></p>
        <p style="margin-top:8px"><span class="am-badge am-badge-<?= e(statusTone($m['status'])) ?>"><?= e(statusLabel($m['status'])) ?></span>
          <?php if ($m['status'] === 'approved'): ?><?php $owed = duesOutstandingYears($m); ?><?= !$owed ? ' <span class="am-badge am-badge-success">Dues up to date</span>' : ' <span class="am-badge am-badge-warning">Owes ' . count($owed) . ' year' . (count($owed) === 1 ? '' : 's') . ' (' . e(duesYearsLabel($owed)) . '): ' . e(money(count($owed) * duesAmount($m['category']))) . '</span>' ?><?php endif; ?>
          <?php if ($m['source'] === 'import'): ?> <span class="am-badge am-badge-info">Imported</span><?php endif; ?></p>
        <?php if ($m['status'] === 'rejected' && $m['rejection_reason']): ?><p class="am-hint">Reason: <?= e($m['rejection_reason']) ?></p><?php endif; ?>
      </div>
      <div class="am-actions" style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if ($m['status'] === 'approved'): ?><a class="am-btn am-btn-outline" href="?id=<?= $id ?>&certificate=1" target="_blank"><i class="fa fa-certificate"></i> Certificate</a><?php endif; ?>
      </div>
    </div>

    <?php if (in_array($m['status'], ['pending', 'unverified', 'rejected'], true)): ?>
      <div class="am-grid am-grid-2" style="margin-top:20px">
        <form method="post" style="background:#F1F8F3;padding:16px;border-radius:12px"><?= csrfField() ?><input type="hidden" name="action" value="approve">
          <h3 style="font-size:14px;margin-bottom:8px"><i class="fa fa-check"></i> Approve</h3>
          <div class="am-form-group"><label>Membership number</label><input class="am-input" name="membership_no" value="<?= e($m['membership_no']) ?>" placeholder="Leave blank to assign the next number"></div>
          <?php if ($m['status'] === 'unverified'): ?><p class="am-hint" style="margin-bottom:10px">This applicant hasn’t confirmed their email yet.</p><?php endif; ?>
          <button class="am-btn am-btn-primary" data-confirm="Approve this application and email the member?">Approve &amp; notify</button>
        </form>
        <?php if ($m['status'] !== 'rejected'): ?>
        <form method="post" style="background:#FBF3F2;padding:16px;border-radius:12px"><?= csrfField() ?><input type="hidden" name="action" value="reject">
          <h3 style="font-size:14px;margin-bottom:8px"><i class="fa fa-times"></i> Decline</h3>
          <div class="am-form-group"><label>Reason (sent to the applicant)</label><textarea class="am-textarea" name="reason" style="min-height:70px" placeholder="e.g. Please upload a clearer copy of your certificate."></textarea></div>
          <button class="am-btn am-btn-danger" data-confirm="Decline this application and email the applicant?">Decline</button>
        </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-pencil"></i> <?= $isNew ? 'New member' : 'Member details' ?></h2>
    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="save">
      <div class="am-form-row">
        <?php $field('category', 'Category', 'select', array_map(fn($c) => $c['label'], MEMBER_CATEGORIES)); ?>
        <?php $field('membership_no', 'Membership number'); ?>
        <?php $field('title', 'Title', 'select', ['Mr', 'Mrs', 'Ms', 'Miss', 'Dr', 'Prof', 'Engr', 'Capt', 'Sqn Ldr', 'Wg Cdr', 'Gp Capt']); ?>
      </div>
      <div class="am-form-row">
        <?php $field('surname', 'Surname'); ?><?php $field('first_name', 'First / other names'); ?>
        <?php $field('gender', 'Gender', 'select', ['Male', 'Female']); ?>
      </div>
      <div class="am-form-row">
        <?php $field('email', 'Email', 'email'); ?><?php $field('phone', 'Phone', 'tel'); ?><?php $field('state', 'State', 'select', NG_STATES); ?>
      </div>
      <div data-cat="professional associate"><h3 style="font-size:13px;margin:10px 0 10px;color:var(--am-muted);text-transform:uppercase;letter-spacing:.06em">Professional</h3>
      <div class="am-form-row">
        <?php $field('employer', 'Employer'); ?><?php $field('job_title', 'Job title / rank'); ?>
        <?php $field('cert_class', 'Highest certificate class', 'select', CERT_CLASSES); ?>
        <?php $field('post_training_centre', 'Post-training centre', 'select', array_merge(lines(getSetting('training_centres')), ['N/A'])); ?>
      </div>
      <?php $field('employer_address', 'Employer address'); ?>
      </div><div data-cat="student"><h3 style="font-size:13px;margin:10px 0 10px;color:var(--am-muted);text-transform:uppercase;letter-spacing:.06em">Student</h3>
      <div class="am-form-row">
        <?php $field('institution', 'Institution'); ?><?php $field('course', 'Course of study'); ?>
        <?php $field('admission_year', 'Admission year', 'number'); ?><?php $field('graduation_year', 'Expected graduation', 'number'); ?>
      </div>
      </div><div data-cat="corporate"><h3 style="font-size:13px;margin:10px 0 10px;color:var(--am-muted);text-transform:uppercase;letter-spacing:.06em">Corporate</h3>
      <div class="am-form-row">
        <?php $field('org_name', 'Organisation name'); ?><?php $field('rc_number', 'RC number'); ?><?php $field('website', 'Website', 'url'); ?>
      </div>
      <?php $field('org_address', 'Official address'); ?>
      <?php $field('org_profile', 'Brief profile', 'textarea'); ?>
      </div>
      <?php if ($isNew): ?>
        <div class="am-form-row">
          <div class="am-form-group"><label>Status</label><select class="am-select" name="status"><option value="pending">Awaiting approval</option><option value="approved">Approved (assign number now)</option></select></div>
          <div class="am-form-group"><label class="am-check" style="margin-top:26px"><input type="checkbox" name="send_activation" value="1" checked> Email the member a link to activate their portal account</label></div>
        </div>
      <?php endif; ?>
      <button class="am-btn am-btn-primary"><i class="fa fa-save"></i> <?= $isNew ? 'Add member' : 'Save details' ?></button>
    </form>
  </div>
</div>

<?php if (!$isNew): ?>
<div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-info-circle"></i> Account</h2>
    <dl class="am-dl" style="grid-template-columns:120px 1fr">
      <dt>Registered</dt><dd><?= e(niceDate($m['created_at'], 'j M Y')) ?></dd>
      <dt>Email verified</dt><dd><?= $m['email_verified_at'] ? e(niceDate($m['email_verified_at'])) : 'No' ?></dd>
      <dt>Approved</dt><dd><?= e(niceDate($m['approved_at'])) ?></dd>
      <dt>Last sign-in</dt><dd><?= e(niceDate($m['last_login'], 'j M Y, H:i')) ?></dd>
      <dt>Portal access</dt><dd><?= $m['password'] ? 'Active' : 'Not activated' ?></dd>
      <dt>Two-step login</dt><dd><?= !empty($m['totp_enabled']) ? '<span class="am-badge am-badge-success">Authenticator app</span>' : (memberTwoFactorRequired() ? '<span class="am-badge am-badge-success">Email code</span>' : 'Off') ?></dd>
      <?php if ($m['document']): ?><dt>Document</dt><dd><a href="/admin/member-file.php?id=<?= $id ?>&f=document" target="_blank">View upload</a></dd><?php endif; ?>
    </dl>
    <div style="display:grid;gap:8px;margin-top:14px">
      <?php if ($m['status'] === 'unverified'): ?>
        <form method="post"><?= csrfField() ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="resend_verification"><i class="fa fa-envelope"></i> Resend verification email</button></form>
        <form method="post"><?= csrfField() ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="mark_verified"><i class="fa fa-check"></i> Mark email as verified</button></form>
      <?php endif; ?>
      <?php if (!empty($m['totp_enabled'])): ?><form method="post"><?= csrfField() ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="reset_2fa" data-confirm="Remove this member’s authenticator app? Only do this after confirming their identity (e.g. they lost their phone).<?= memberTwoFactorRequired() ? ' They will get sign-in codes by email instead.' : '' ?>"><i class="fa fa-shield"></i> Reset authenticator app</button></form><?php endif; ?>
      <form method="post"><?= csrfField() ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="reset_password"><i class="fa fa-key"></i> <?= $m['password'] ? 'Send password reset' : 'Send activation email' ?></button></form>
      <?php if ($m['status'] === 'approved'): ?>
        <form method="post"><?= csrfField() ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="suspend" data-confirm="Suspend this membership?"><i class="fa fa-pause"></i> Suspend membership</button></form>
      <?php elseif ($m['status'] === 'suspended'): ?>
        <form method="post"><?= csrfField() ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="reinstate"><i class="fa fa-play"></i> Reinstate membership</button></form>
      <?php endif; ?>
      <?php if (adminCan('users')): ?><form method="post"><?= csrfField() ?><button class="am-btn am-btn-danger am-btn-sm" name="action" value="delete" data-confirm="Permanently delete this member? Payment records are kept."><i class="fa fa-trash"></i> Delete member</button></form><?php endif; ?>
    </div>
  </div>

  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-money"></i> Dues &amp; payments</h2>
    <?php if ($payments): ?><table class="am-table">
      <?php foreach ($payments as $p): ?><tr><td><?= e(paymentLabel($p)) ?><br><small><?= e(PAYMENT_METHODS[$p['method']] ?? $p['method']) ?> · <?= e(niceDate($p['paid_at'] ?: $p['created_at'])) ?></small></td><td class="num"><?= e(money($p['amount'])) ?><br><span class="am-badge am-badge-<?= e(PAYMENT_STATUSES[$p['status']][1]) ?>"><?= e(PAYMENT_STATUSES[$p['status']][0]) ?></span></td></tr><?php endforeach; ?>
    </table><?php else: ?><p class="am-muted">No payments yet.</p><?php endif; ?>
    <form method="post" style="margin-top:16px;border-top:1px solid var(--am-border);padding-top:14px"><?= csrfField() ?><input type="hidden" name="action" value="record_dues">
      <h3 style="font-size:13px;margin-bottom:8px">Record a dues payment</h3>
      <div class="am-form-row">
        <?php $owedNow = duesOutstandingYears($m); $rate = duesAmount($m['category']); ?>
        <div class="am-form-group"><label>From year</label><input class="am-input" type="number" name="year_from" value="<?= $owedNow ? $owedNow[0] : date('Y') ?>"></div>
        <div class="am-form-group"><label>To year</label><input class="am-input" type="number" name="year_to" value="<?= $owedNow ? end($owedNow) : date('Y') ?>"></div>
      </div>
      <div class="am-form-group"><label>Amount (₦)</label><input class="am-input" name="amount" value="<?= $owedNow ? count($owedNow) * $rate : ($rate ?: '') ?>" required>
        <small>Dues are <?= e(money($rate)) ?> a year, owed from <?= duesStartYear($m) ?>.<?= $owedNow ? ' Outstanding: ' . e(duesYearsLabel($owedNow)) . '.' : ' Nothing outstanding.' ?></small></div>
      <div class="am-form-group"><label>Method</label><select class="am-select" name="method"><?php foreach (PAYMENT_METHODS as $k => $l): if ($k === 'paystack') continue; ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="am-form-group"><label>Note</label><input class="am-input" name="note" placeholder="e.g. Teller no. / bank reference"></div>
      <button class="am-btn am-btn-primary am-btn-sm" data-confirm="Record this payment and email a receipt?">Record payment</button>
    </form>
  </div>

  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-sticky-note-o"></i> Internal notes</h2>
    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="notes"><textarea class="am-textarea" name="notes" placeholder="Only admins can see these notes."><?= e($m['notes']) ?></textarea><button class="am-btn am-btn-outline am-btn-sm" style="margin-top:8px">Save notes</button></form>
  </div>

  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-history"></i> History</h2>
    <ul class="am-timeline"><?php foreach ($history as $h): ?><li><strong><?= e($h['action']) ?></strong> · <?= e($h['actor_name']) ?><?= $h['details'] ? ' — ' . e($h['details']) : '' ?><small><?= e(niceDate($h['created_at'], 'j M Y, H:i')) ?></small></li><?php endforeach; ?></ul>
    <?php if (!$history): ?><p class="am-muted">No activity yet.</p><?php endif; ?>
  </div>
</div>
<?php endif; ?>
</div>
<?php
$adminFootScripts = '<script>(function(){var c=document.getElementById("f-category");if(!c)return;function s(){document.querySelectorAll("[data-cat]").forEach(function(d){d.hidden=d.dataset.cat.split(" ").indexOf(c.value)<0;});}c.addEventListener("change",s);s();})();</script>';
include __DIR__ . '/includes/admin_foot.php';
