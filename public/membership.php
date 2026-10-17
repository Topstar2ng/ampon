<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$faqs = [
    ['Who can join AMPON?', 'Membership is open to individuals and organisations interested in meteorology and related sciences, and to those who support the objectives of the Association. No one is denied membership on the grounds of sex, religion, political belief or ethnic origin.'],
    ['What do I need for Professional Membership?', 'Formal education or equivalent experience in meteorology or a related science, a Class IV, III, II or I certificate, and a minimum of six months’ post-training experience in aviation meteorology.'],
    ['I work outside NiMet — can I still join?', 'Yes. AMPON members work in aviation, agriculture, marine, telecommunications, sports, petroleum, the military, research and more. The Association serves all members with equality and fairness.'],
    ['How is my application approved?', 'Applications are submitted online to the Membership Committee and approved by the National Executive Committee. Once approved, you can apply for your membership certificate through the member portal.'],
    ['Are there membership dues?', 'Yes. Members pay annual dues as determined by the National Executive Committee, into the official registered account of the Association or through salary deduction.'],
];

$page = [
    'title'       => 'Membership — Join the Association of Meteorological Professionals',
    'description' => 'Join AMPON as a Professional (MMPN), Associate, Student or Corporate (CMPN) member. Networking, certification, professional development and a national voice for meteorologists in Nigeria.',
    'path'        => '/membership',
    'crumbs'      => ['Membership' => '/membership'],
    'schema'      => [[
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
    ]],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'river-sunset',
    'eyebrow' => 'Membership',
    'title'   => 'Your profession. <span class="accent">Your association.</span>',
    'lead'    => 'Join ' . STATS['members'] . '+ meteorological professionals across Nigeria — and gain the networks, recognition and representation your expertise deserves.',
    'actions' => '<a class="btn btn--amber btn--lg" href="' . e(PORTAL_URL) . '/register.php">Apply now' . icon('arrow-right', 'icon icon--sm') . '</a><a class="btn btn--outline-light btn--lg" href="' . e(PORTAL_URL) . '/signin.php">' . icon('login', 'icon icon--sm') . 'Member sign in</a>',
]);
?>

<section class="section">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">Why join</p>
      <h2>What membership <span class="accent">gives you</span></h2>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <article class="card"><span class="icon-badge"><?= icon('users') ?></span><h3>A nationwide network</h3><p>Connect with peers in every zone and sector, and share experience and best practice at our events.</p></article>
      <article class="card"><span class="icon-badge icon-badge--amber"><?= icon('award') ?></span><h3>Recognition &amp; titles</h3><p>Use your post-nominal title, earn certification and be considered for AMPON awards and fellowship.</p></article>
      <article class="card"><span class="icon-badge icon-badge--sky"><?= icon('shield') ?></span><h3>Representation</h3><p>A collective voice with employers and government on remuneration, welfare and professional standards.</p></article>
      <article class="card"><span class="icon-badge icon-badge--navy"><?= icon('book') ?></span><h3>Professional growth</h3><p>Workshops, conferences and courses — plus support for your research and publications.</p></article>
      <article class="card"><span class="icon-badge"><?= icon('globe') ?></span><h3>Global connections</h3><p>Links with international meteorological organisations and opportunities beyond Nigeria.</p></article>
      <article class="card"><span class="icon-badge icon-badge--amber"><?= icon('heart') ?></span><h3>Purpose</h3><p>Mentor young scientists, serve communities and help lead Nigeria’s response to climate change.</p></article>
    </div>
  </div>
</section>

<section class="section section--tint" id="categories">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Membership categories</p>
        <h2>Find the membership <span class="accent">that fits</span></h2>
      </div>
      <p>Four categories, as defined in Article III of the AMPON Constitution. Each comes with its own title and rights.</p>
    </div>
    <div class="grid grid-4 reveal-stagger">
      <article class="card tier tier--featured">
        <h3 class="tier__title">Professional</h3>
        <div class="tier__award"><span class="membership-title">MMPN</span></div>
        <p>For individuals with formal education or equivalent experience in meteorology or related sciences, holding a Class IV, III, II or I certificate with at least six months’ post-training in aviation meteorology.</p>
        <dl><dt>Title</dt><dd>Member, Meteorological Professionals of Nigeria</dd><dt class="mt-s">Rights</dt><dd>Vote, hold office and take part in all activities</dd></dl>
      </article>
      <article class="card tier">
        <h3 class="tier__title">Associate</h3>
        <div class="tier__award"><span class="membership-title">AMPN</span></div>
        <p>For anyone with an interest in meteorology from any field of study or experience who does not yet meet the requirements for Professional Membership.</p>
        <dl><dt>Title</dt><dd>Associate, Meteorological Professionals of Nigeria</dd><dt class="mt-s">Rights</dt><dd>Take part in activities and hold appointed office</dd></dl>
      </article>
      <article class="card tier">
        <h3 class="tier__title">Student</h3>
        <div class="tier__award"><span class="membership-title">AMPN</span></div>
        <p>For students currently enrolled in an academic programme in meteorology or a related science. Access resources, mentors, career pathways and discounted event rates.</p>
        <dl><dt>Title</dt><dd>Associate, Meteorological Professionals of Nigeria</dd><dt class="mt-s">Rights</dt><dd>Take part in all activities</dd></dl>
      </article>
      <article class="card tier">
        <h3 class="tier__title">Corporate</h3>
        <div class="tier__award"><span class="membership-title">CMPN</span></div>
        <p>For organisations, companies, institutions and MDAs with an interest in meteorology and the work of the Association. Gain visibility and access to expertise.</p>
        <dl><dt>Title</dt><dd>Corporate, Meteorological Professionals of Nigeria</dd><dt class="mt-s">Rights</dt><dd>Take part in activities; partnership benefits</dd></dl>
      </article>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">How to join</p>
      <h2>Four steps to <span class="accent">membership</span></h2>
    </div>
    <div class="steps reveal-stagger">
      <div class="step"><h3>Apply online</h3><p>Choose your category and complete the registration form on the member portal.</p></div>
      <div class="step"><h3>Committee review</h3><p>The Membership Committee reviews your qualifications and supporting documents.</p></div>
      <div class="step"><h3>NEC approval</h3><p>Your admission is approved by the National Executive Committee.</p></div>
      <div class="step"><h3>Get certified</h3><p>Pay your dues and apply for your membership certificate through the portal.</p></div>
    </div>
    <div class="btn-row btn-row--center mt-l reveal">
      <a class="btn btn--green btn--lg" href="<?= e(PORTAL_URL) ?>/register.php">Start your application<?= icon('arrow-right', 'icon icon--sm') ?></a>
      <a class="btn btn--outline btn--lg" href="<?= e(PORTAL_URL) ?>/applycertificate.html">Apply for certificate</a>
    </div>
  </div>
</section>

<section class="section section--tint" id="faq">
  <div class="container container--narrow">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">Questions</p>
      <h2>Membership <span class="accent">FAQ</span></h2>
    </div>
    <div class="faq reveal">
      <?php foreach ($faqs as $i => [$q, $a]): ?>
        <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?><?= icon('chevron-down') ?></summary><p><?= e($a) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?= cta_band('Ready to <span class="accent">join us?</span>', 'Applications take a few minutes. Have your certificate details and a passport photograph ready.', ['Apply for membership', PORTAL_URL . '/register.php'], ['Ask a question', '/contact']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
