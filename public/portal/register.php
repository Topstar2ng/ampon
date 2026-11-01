<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

if (currentMember()) redirect('/portal');
$employers    = lines(getSetting('employers'));
$institutions = lines(getSetting('institutions'));
$centres      = lines(getSetting('training_centres'));
$v = array_map(fn($x) => is_string($x) ? trim($x) : '', $_POST) + ['category' => (string)($_GET['type'] ?? 'professional')];
if (!isset(MEMBER_CATEGORIES[$v['category']])) $v['category'] = 'professional';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cat = $v['category'];
    $individual = $cat !== 'corporate';
    if (!csrfValid() || !empty($_POST['website_hp']) || !form_token_valid('register')) $errors[] = 'Your session expired. Please try again.';
    elseif (rateLimited('register', 5, 60)) $errors[] = 'Too many applications from this connection. Please try again later.';
    elseif (looks_like_spam($v['surname'] ?? '', $v['first_name'] ?? '', $v['title'] ?? '', $v['employer'] ?? '', $v['employer_other'] ?? '', $v['job_title'] ?? '', $v['org_name'] ?? '')) $errors[] = 'Please enter your real name and details, without links.';
    $email = strtolower($v['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    elseif (dbValue("SELECT COUNT(*) FROM am_members WHERE email = ?", [$email])) $errors[] = 'An account with this email already exists. <a href="/portal/login">Sign in</a> or <a href="/portal/forgot">reset your password</a>.';
    if (($v['surname'] ?? '') === '' || ($v['first_name'] ?? '') === '') $errors[] = $individual ? 'Enter your surname and first name.' : 'Enter the contact person’s surname and first name.';
    if (!preg_match('/^[+\d][\d\s-]{6,19}$/', $v['phone'] ?? '')) $errors[] = 'Enter a valid phone number.';
    if (!in_array($v['state'] ?? '', NG_STATES, true)) $errors[] = 'Choose a state.';
    if (strlen((string)($_POST['password'] ?? '')) < 8) $errors[] = 'Choose a password of at least 8 characters.';
    elseif (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) $errors[] = 'The passwords don’t match.';
    if (empty($_POST['consent'])) $errors[] = 'Please confirm the declaration.';
    if (!human_check_valid('register')) $errors[] = 'Please answer the “prove you are human” question correctly.';

    $employer = ($v['employer'] ?? '') === '__other' ? ($v['employer_other'] ?? '') : ($v['employer'] ?? '');
    $institution = ($v['institution'] ?? '') === '__other' ? ($v['institution_other'] ?? '') : ($v['institution'] ?? '');
    if (in_array($cat, ['professional', 'associate'], true) && $employer === '') $errors[] = 'Enter your employer (or choose Unemployed/Retired).';
    if ($cat === 'professional') {
        if (!in_array($v['cert_class'] ?? '', array_diff(CERT_CLASSES, ['None']), true)) $errors[] = 'Professional membership requires a Class I–IV certificate. Choose Associate membership if you don’t hold one.';
        if (($v['post_training_centre'] ?? '') === '') $errors[] = 'Choose your post-training centre.';
    }
    if ($cat === 'student') {
        if ($institution === '' || ($v['course'] ?? '') === '') $errors[] = 'Enter your institution and course of study.';
        if (!ctype_digit($v['admission_year'] ?? '') || !ctype_digit($v['graduation_year'] ?? '')) $errors[] = 'Enter your admission and expected graduation years.';
        if (empty($_FILES['document']['name'])) $errors[] = 'Upload your student ID or admission letter.';
    }
    if ($cat === 'corporate' && (($v['org_name'] ?? '') === '' || ($v['org_address'] ?? '') === '' || ($v['org_profile'] ?? '') === '')) $errors[] = 'Enter the organisation’s name, address and a brief profile.';
    if ($individual && empty($_FILES['photo']['name'])) $errors[] = 'Upload a passport photograph.';

    $photo = $doc = null;
    if (!$errors && !empty($_FILES['photo']['name'])) {
        $up = uploadPrivate($_FILES['photo'], 'photos', ['image/jpeg' => 'jpg', 'image/png' => 'png'], 2097152);
        if (isset($up['error'])) $errors[] = 'Photo: ' . $up['error']; else $photo = $up['path'];
    }
    if (!$errors && !empty($_FILES['document']['name'])) {
        $up = uploadPrivate($_FILES['document'], 'documents');
        if (isset($up['error'])) $errors[] = 'Document: ' . $up['error']; else $doc = $up['path'];
    }

    if (!$errors) {
        $id = (int)dbRun("INSERT INTO am_members (category, status, title, surname, first_name, email, phone, password, gender, state, employer, employer_address, job_title, cert_class,
                post_training_centre, institution, course, admission_year, graduation_year, org_name, rc_number, website, org_profile, org_address, photo, document)
                VALUES (?, 'unverified', ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
            $cat, ($v['title'] ?? '') ?: null, $v['surname'], $v['first_name'], $email, $v['phone'], password_hash((string)$_POST['password'], PASSWORD_DEFAULT),
            ($v['gender'] ?? '') ?: null, $v['state'], $individual ? ($employer ?: null) : null, ($v['employer_address'] ?? '') ?: null, ($v['job_title'] ?? '') ?: null,
            $cat === 'professional' || $cat === 'associate' ? (($v['cert_class'] ?? '') ?: null) : null, $cat === 'professional' ? $v['post_training_centre'] : null,
            $cat === 'student' ? $institution : null, $cat === 'student' ? $v['course'] : null,
            $cat === 'student' ? (int)$v['admission_year'] : null, $cat === 'student' ? (int)$v['graduation_year'] : null,
            $cat === 'corporate' ? $v['org_name'] : null, $cat === 'corporate' ? (($v['rc_number'] ?? '') ?: null) : null,
            $cat === 'corporate' && filter_var($v['website_url'] ?? '', FILTER_VALIDATE_URL) ? $v['website_url'] : null,
            $cat === 'corporate' ? $v['org_profile'] : null, $cat === 'corporate' ? $v['org_address'] : null, $photo, $doc,
        ]);
        if ($id) {
            $m = dbOne("SELECT * FROM am_members WHERE id = ?", [$id]);
            logActivity('member', $id, memberName($m), 'member.registered', 'member', $id, categoryLabel($cat));
            sendMemberVerification($m);
            startSecureSession();
            $_SESSION['registered_email'] = $email;
            redirect('/portal/register?done=1');
        }
        $errors[] = 'Something went wrong saving your application. Please try again.';
    }
}

if (isset($_GET['done'])) {
    startSecureSession();
    portalTop('Check your email', '', null);
    ?>
    <div class="form-card text-center">
      <span class="icon-badge icon-badge--center"><?= icon('mail') ?></span>
      <h2 class="mt-s">One more step</h2>
      <p class="lead mt-s">We’ve sent a confirmation link to <strong><?= e($_SESSION['registered_email'] ?? 'your email') ?></strong>.</p>
      <p class="mt-s">Click it to confirm your address — your application then goes to the Membership Committee. You’ll get an email when it has been reviewed.</p>
      <p class="muted small mt-m">No email after a few minutes? Check your spam folder, or <a href="/portal/login">sign in</a> to resend it.</p>
    </div>
    <?php
    portalBottom();
    exit;
}

$sel = fn(string $k, string $val) => ($v[$k] ?? '') === $val ? ' selected' : '';
portalTop('Apply for membership', '', null, 'Join Nigeria’s community of meteorological professionals. It takes about five minutes.');
?>
<?php if ($errors): ?><div class="form-status is-error mb-m" role="alert"><strong>Please check the form:</strong><ul class="mt-s"><?php foreach ($errors as $er): ?><li><?= str_contains($er, '<a ') ? $er : e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form class="form-card" method="post" enctype="multipart/form-data" data-register>
  <?= csrfField() ?>
  <div class="hp" aria-hidden="true"><label>Leave empty<input name="website_hp" tabindex="-1" autocomplete="off"></label></div>
  <input type="hidden" name="token" value="<?= e(form_token('register')) ?>">

  <fieldset class="reg-step">
    <legend>1. Membership category</legend>
    <div class="cat-picker">
      <?php foreach (MEMBER_CATEGORIES as $k => $c): ?>
        <label><input type="radio" name="category" value="<?= $k ?>"<?= $v['category'] === $k ? ' checked' : '' ?>>
          <span><strong><?= e($c['label']) ?></strong><small><?= e(['professional' => 'Class I–IV certificate holders', 'associate' => 'Interested in meteorology', 'student' => 'Currently enrolled students', 'corporate' => 'Organisations & MDAs'][$k]) ?></small><em><?= e($c['code']) ?></em></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <fieldset class="reg-step" data-for="corporate">
    <legend>2. Organisation</legend>
    <div class="form-grid form-grid--2">
      <div class="field span-2"><label for="r-org">Company, organisation or MDA name</label><input id="r-org" name="org_name" value="<?= e($v['org_name'] ?? '') ?>"></div>
      <div class="field"><label for="r-rc">RC number <span class="opt">(optional)</span></label><input id="r-rc" name="rc_number" value="<?= e($v['rc_number'] ?? '') ?>"></div>
      <div class="field"><label for="r-web">Website <span class="opt">(optional)</span></label><input id="r-web" type="url" name="website_url" placeholder="https://" value="<?= e($v['website_url'] ?? '') ?>"></div>
      <div class="field span-2"><label for="r-oaddr">Official address</label><input id="r-oaddr" name="org_address" value="<?= e($v['org_address'] ?? '') ?>"></div>
      <div class="field span-2"><label for="r-prof">Brief profile</label><textarea id="r-prof" name="org_profile" class="textarea--short"><?= e($v['org_profile'] ?? '') ?></textarea></div>
    </div>
  </fieldset>

  <fieldset class="reg-step">
    <legend><span data-for="professional associate student">2</span><span data-for="corporate">3</span>. <span data-for="professional associate student">Your details</span><span data-for="corporate">Contact person</span></legend>
    <div class="form-grid form-grid--2">
      <div class="field"><label for="r-title">Title</label><select id="r-title" name="title"><option value="">—</option><?php foreach (['Mr', 'Mrs', 'Ms', 'Miss', 'Dr', 'Prof', 'Engr', 'Capt'] as $t): ?><option<?= $sel('title', $t) ?>><?= $t ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="r-gender">Gender</label><select id="r-gender" name="gender"><option value="">—</option><option<?= $sel('gender', 'Male') ?>>Male</option><option<?= $sel('gender', 'Female') ?>>Female</option></select></div>
      <div class="field"><label for="r-sur">Surname</label><input id="r-sur" name="surname" autocomplete="family-name" value="<?= e($v['surname'] ?? '') ?>" required></div>
      <div class="field"><label for="r-first">First / other names</label><input id="r-first" name="first_name" autocomplete="given-name" value="<?= e($v['first_name'] ?? '') ?>" required></div>
      <div class="field"><label for="r-email">Email</label><input id="r-email" type="email" name="email" autocomplete="email" value="<?= e($v['email'] ?? '') ?>" required></div>
      <div class="field"><label for="r-phone">Phone</label><input id="r-phone" type="tel" name="phone" autocomplete="tel" value="<?= e($v['phone'] ?? '') ?>" required></div>
      <div class="field span-2"><label for="r-state"><span data-for="professional associate corporate">Work state</span><span data-for="student">State</span></label><select id="r-state" name="state" required><option value="">Choose…</option><?php foreach (NG_STATES as $st): ?><option<?= $sel('state', $st) ?>><?= e($st) ?></option><?php endforeach; ?></select></div>
    </div>
  </fieldset>

  <fieldset class="reg-step" data-for="professional associate">
    <legend>3. Work</legend>
    <div class="form-grid form-grid--2">
      <div class="field span-2"><label for="r-emp">Employer / organisation</label>
        <select id="r-emp" name="employer" data-other="#r-emp-other"><option value="">Choose…</option><?php foreach ($employers as $em): ?><option<?= $sel('employer', $em) ?>><?= e($em) ?></option><?php endforeach; ?><option<?= $sel('employer', 'Unemployed') ?>>Unemployed</option><option<?= $sel('employer', 'Retired') ?>>Retired</option><option value="__other"<?= $sel('employer', '__other') ?>>Other (type it below)</option></select></div>
      <div class="field span-2" id="r-emp-other"><label for="r-empo">Employer name</label><input id="r-empo" name="employer_other" value="<?= e($v['employer_other'] ?? '') ?>"></div>
      <div class="field"><label for="r-job">Job title / rank <span class="opt">(optional)</span></label><input id="r-job" name="job_title" value="<?= e($v['job_title'] ?? '') ?>"></div>
      <div class="field"><label for="r-cert">Highest certificate class</label><select id="r-cert" name="cert_class"><option value="">Choose…</option><?php foreach (CERT_CLASSES as $c): ?><option<?= $sel('cert_class', $c) ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="field span-2" data-for="professional"><label for="r-ptc">6-month post-training centre</label><select id="r-ptc" name="post_training_centre"><option value="">Choose…</option><?php foreach ($centres as $c): ?><option<?= $sel('post_training_centre', $c) ?>><?= e($c) ?></option><?php endforeach; ?><option<?= $sel('post_training_centre', 'N/A') ?>>N/A</option></select><p class="field-hint">Professional membership requires a Class I–IV certificate and at least six months’ post-training in aviation meteorology.</p></div>
      <div class="field span-2"><label for="r-eaddr">Employer address <span class="opt">(optional)</span></label><input id="r-eaddr" name="employer_address" value="<?= e($v['employer_address'] ?? '') ?>"></div>
    </div>
  </fieldset>

  <fieldset class="reg-step" data-for="student">
    <legend>3. Studies</legend>
    <div class="form-grid form-grid--2">
      <div class="field span-2"><label for="r-inst">Institution</label>
        <select id="r-inst" name="institution" data-other="#r-inst-other"><option value="">Choose…</option><?php foreach ($institutions as $in): ?><option<?= $sel('institution', $in) ?>><?= e($in) ?></option><?php endforeach; ?><option value="__other"<?= $sel('institution', '__other') ?>>Not in the list</option></select></div>
      <div class="field span-2" id="r-inst-other"><label for="r-insto">Full name of institution <span class="opt">(no abbreviations)</span></label><input id="r-insto" name="institution_other" value="<?= e($v['institution_other'] ?? '') ?>"></div>
      <div class="field span-2"><label for="r-course">Course of study</label><input id="r-course" name="course" value="<?= e($v['course'] ?? '') ?>"></div>
      <div class="field"><label for="r-adm">Admission year</label><input id="r-adm" name="admission_year" inputmode="numeric" maxlength="4" value="<?= e($v['admission_year'] ?? '') ?>"></div>
      <div class="field"><label for="r-grad">Expected graduation year</label><input id="r-grad" name="graduation_year" inputmode="numeric" maxlength="4" value="<?= e($v['graduation_year'] ?? '') ?>"></div>
    </div>
  </fieldset>

  <fieldset class="reg-step">
    <legend>Uploads</legend>
    <div class="form-grid form-grid--2">
      <div class="field"><label for="r-photo"><span data-for="professional associate student">Passport photograph</span><span data-for="corporate">Logo <span class="opt">(optional)</span></span></label><input id="r-photo" type="file" name="photo" accept="image/jpeg,image/png"><p class="field-hint">JPG or PNG, up to 2MB. Printed on your certificate.</p></div>
      <div class="field"><label for="r-doc"><span data-for="student">Student ID or admission letter</span><span data-for="professional associate corporate">Supporting document <span class="opt">(optional)</span></span></label><input id="r-doc" type="file" name="document" accept="image/jpeg,image/png,application/pdf"><p class="field-hint" data-for="professional associate">e.g. a copy of your certificate. PDF, JPG or PNG, up to 4MB.</p><p class="field-hint" data-for="student corporate">PDF, JPG or PNG, up to 4MB.</p></div>
    </div>
  </fieldset>

  <fieldset class="reg-step">
    <legend>Portal password</legend>
    <div class="form-grid form-grid--2">
      <div class="field"><label for="r-pw">Password</label><input id="r-pw" type="password" name="password" minlength="8" autocomplete="new-password" required></div>
      <div class="field"><label for="r-pw2">Confirm password</label><input id="r-pw2" type="password" name="password2" minlength="8" autocomplete="new-password" required></div>
    </div>
  </fieldset>

  <?= human_check_field('register') ?>
  <label class="consent"><input type="checkbox" name="consent" value="1"<?= !empty($v['consent']) ? ' checked' : '' ?>> <span>I confirm that the information is correct, and I agree to abide by the <a href="/constitution" target="_blank">AMPON Constitution</a> and the <a href="/privacy" target="_blank">privacy policy</a>.</span></label>
  <div class="form-foot"><p>Already registered? <a href="/portal/login">Sign in</a></p><button class="btn btn--green btn--lg" type="submit">Submit application<?= icon('arrow-right', 'icon icon--sm') ?></button></div>
</form>
<script>
(function () {
  var form = document.querySelector('[data-register]');
  function sync() {
    var cat = form.querySelector('input[name=category]:checked').value;
    form.querySelectorAll('[data-for]').forEach(function (el) { el.hidden = el.dataset.for.split(' ').indexOf(cat) < 0; });
    form.querySelectorAll('[data-other]').forEach(function (s) { document.querySelector(s.dataset.other).hidden = s.value !== '__other'; });
  }
  form.addEventListener('change', sync);
  sync();
})();
</script>
<?php portalBottom();
