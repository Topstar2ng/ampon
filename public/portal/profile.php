<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$m = requireMember();
$editable = ['phone', 'state', 'employer', 'job_title', 'employer_address', 'cert_class', 'institution', 'course', 'graduation_year', 'rc_number', 'website', 'org_profile', 'org_address'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = [];
    foreach ($editable as $f) $v[$f] = trim((string)($_POST[$f] ?? ($m[$f] ?? '')));
    if (!preg_match('/^[+\d][\d\s-]{6,19}$/', $v['phone'])) $errors[] = 'Enter a valid phone number.';
    if (!in_array($v['state'], NG_STATES, true)) $errors[] = 'Choose a state.';
    $v['graduation_year'] = ctype_digit($v['graduation_year']) ? (int)$v['graduation_year'] : null;
    if ($v['website'] !== '' && !filter_var($v['website'], FILTER_VALIDATE_URL)) $errors[] = 'Enter the website as a full address, e.g. https://example.com';
    $photo = $m['photo'];
    if (!$errors && !empty($_FILES['photo']['name'])) {
        $up = uploadPrivate($_FILES['photo'], 'photos', ['image/jpeg' => 'jpg', 'image/png' => 'png'], 2097152);
        if (isset($up['error'])) $errors[] = 'Photo: ' . $up['error']; else $photo = $up['path'];
    }
    if (!$errors) {
        foreach ($v as $k => $val) if ($val === '') $v[$k] = null;
        dbRun("UPDATE am_members SET " . implode(', ', array_map(fn($c) => "$c = ?", array_keys($v))) . ", photo = ? WHERE id = ?", [...array_values($v), $photo, (int)$m['id']]);
        logActivity('member', (int)$m['id'], memberName($m), 'member.profile_updated', 'member', (int)$m['id']);
        flash('success', 'Your details have been updated.');
        redirect('/portal/profile');
    }
    $m = array_merge($m, $v);
}
$sel = fn(string $k, string $val) => (string)($m[$k] ?? '') === $val ? ' selected' : '';
portalTop('My details', 'profile', $m);
if ($errors) echo '<div class="form-status is-error mb-m">' . e(implode(' ', $errors)) . '</div>';
?>
<form class="form-card" method="post" enctype="multipart/form-data"><?= csrfField() ?>
  <h2 class="card-heading">Registered details</h2>
  <dl class="receipt mt-s">
    <dt>Name</dt><dd><?= e(memberName($m)) ?></dd>
    <dt>Email</dt><dd><?= e($m['email']) ?></dd>
    <dt>Category</dt><dd><?= e(categoryLabel($m['category'])) ?></dd>
    <?php if ($m['membership_no']): ?><dt>Membership no.</dt><dd><?= e($m['membership_no']) ?></dd><?php endif; ?>
  </dl>
  <p class="muted small mt-s">To change your name, email or category, please <a href="/contact">contact the secretariat</a> — these appear on your certificate.</p>

  <h2 class="card-heading mt-m">Contact &amp; <?= $m['category'] === 'student' ? 'studies' : ($m['category'] === 'corporate' ? 'organisation' : 'work') ?></h2>
  <div class="form-grid form-grid--2 mt-s">
    <div class="field"><label for="p-phone">Phone</label><input id="p-phone" type="tel" name="phone" value="<?= e($m['phone']) ?>" required></div>
    <div class="field"><label for="p-state">State</label><select id="p-state" name="state"><?php foreach (NG_STATES as $st): ?><option<?= $sel('state', $st) ?>><?= e($st) ?></option><?php endforeach; ?></select></div>
    <?php if (in_array($m['category'], ['professional', 'associate'], true)): ?>
      <div class="field"><label for="p-emp">Employer</label><input id="p-emp" name="employer" value="<?= e($m['employer']) ?>"></div>
      <div class="field"><label for="p-job">Job title / rank</label><input id="p-job" name="job_title" value="<?= e($m['job_title']) ?>"></div>
      <div class="field"><label for="p-cert">Highest certificate class</label><select id="p-cert" name="cert_class"><option value="">—</option><?php foreach (CERT_CLASSES as $c): ?><option<?= $sel('cert_class', $c) ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="p-eaddr">Employer address</label><input id="p-eaddr" name="employer_address" value="<?= e($m['employer_address']) ?>"></div>
    <?php elseif ($m['category'] === 'student'): ?>
      <div class="field"><label for="p-inst">Institution</label><input id="p-inst" name="institution" value="<?= e($m['institution']) ?>"></div>
      <div class="field"><label for="p-course">Course</label><input id="p-course" name="course" value="<?= e($m['course']) ?>"></div>
      <div class="field"><label for="p-grad">Expected graduation year</label><input id="p-grad" name="graduation_year" inputmode="numeric" value="<?= e((string)$m['graduation_year']) ?>"></div>
    <?php else: ?>
      <div class="field"><label for="p-rc">RC number</label><input id="p-rc" name="rc_number" value="<?= e($m['rc_number']) ?>"></div>
      <div class="field"><label for="p-web">Website</label><input id="p-web" type="url" name="website" value="<?= e($m['website']) ?>"></div>
      <div class="field span-2"><label for="p-oaddr">Official address</label><input id="p-oaddr" name="org_address" value="<?= e($m['org_address']) ?>"></div>
      <div class="field span-2"><label for="p-prof">Brief profile</label><textarea id="p-prof" name="org_profile" class="textarea--short"><?= e($m['org_profile']) ?></textarea></div>
    <?php endif; ?>
    <div class="field span-2"><label for="p-photo"><?= $m['category'] === 'corporate' ? 'Logo' : 'Passport photograph' ?> <span class="opt">(upload to replace)</span></label>
      <div style="display:flex;gap:14px;align-items:center"><?php if ($m['photo']): ?><img src="/portal/photo" alt="" width="56" height="68" style="object-fit:cover;border-radius:8px"><?php endif; ?><input id="p-photo" type="file" name="photo" accept="image/jpeg,image/png"></div></div>
  </div>
  <div class="form-foot"><p></p><button class="btn btn--green btn--lg" type="submit">Save changes</button></div>
</form>
<?php portalBottom();
