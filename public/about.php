<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'About Us — Mission, History & Leadership',
    'description' => 'Founded in 2018, AMPON is Nigeria’s professional association for meteorologists. Discover our mission, objectives, history and leadership.',
    'path'        => '/about',
    'crumbs'      => ['About' => '/about'],
    'schema'      => [['@type' => 'AboutPage', 'url' => abs_url('/about'), 'name' => 'About AMPON', 'about' => ['@id' => 'https://ampon.org/#organization']]],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'kano-airport',
    'eyebrow' => 'About AMPON',
    'title'   => 'Recognition for a profession that <span class="accent">keeps Nigeria safe</span>',
    'lead'    => 'AMPON gives meteorology the recognition it deserves in every sector of national life — and safeguards the interests of the professionals who practise it.',
]);
?>

<section class="section">
  <div class="container split split--wide-text">
    <div class="reveal">
      <p class="eyebrow">Our purpose</p>
      <h2>To advance professional ideas in meteorology — and put them <span class="accent">to work</span></h2>
      <p class="lead mt-s">The purpose of the Association is to advance professional ideas in the field of meteorology and to promote the development, exchange and application of meteorological knowledge.</p>
      <p class="mt-s">We address the needs, wishes and priorities of our members while providing informed advice that shapes those priorities in the direction of advancing meteorology as a whole. AMPON functions as an effective and efficient member association — with clear governance, strong communication to and from members, and a proficient, dedicated team.</p>
    </div>
    <div class="quote reveal">
      <figure>
        <blockquote><p>“We have competent hands, we have the certifications; we are willing; and most importantly, we are ready.”</p></blockquote>
        <figcaption>From the National President’s welcome address to members</figcaption>
      </figure>
    </div>
  </div>
</section>

<section class="section section--tint" id="objectives">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">Our objectives</p>
      <h2>What the Association <span class="accent">stands for</span></h2>
      <p>Set out in Article II of the AMPON Constitution, adopted on <?= e(ORG['adopted']) ?>.</p>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <?php
      $objectives = [
          ['trend', 'Advance the science', 'Promote the advancement of meteorology and related sciences in Nigeria.'],
          ['users', 'Connect professionals', 'Facilitate communication and collaboration among meteorological professionals.'],
          ['cap', 'Educate & train', 'Foster education and training in the meteorological sciences.'],
          ['shield', 'Protect members', 'Advocate for the interests, rights and welfare of meteorological professionals.'],
          ['megaphone', 'Raise awareness', 'Promote public awareness of meteorology and its importance to society.'],
          ['globe', 'Collaborate globally', 'Work with national and international meteorological organisations.'],
          ['database', 'Research & systems', 'Provide a medium for members to contribute through research and systems.'],
          ['building', 'Advise employers', 'Advise employers of meteorological professionals on standards and best practice.'],
          ['scale', 'Shape policy', 'Advise on the implementation of government policy in meteorology.'],
      ];
      foreach ($objectives as $i => [$ic, $t, $d]): ?>
        <article class="card">
          <span class="card-num"><?= sprintf('%02d', $i + 1) ?></span>
          <span class="icon-badge<?= ['', ' icon-badge--sky', ' icon-badge--amber'][$i % 3] ?>"><?= icon($ic) ?></span>
          <h3><?= e($t) ?></h3>
          <p><?= e($d) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Our strength</p>
        <h2>Power in <span class="accent">numbers</span></h2>
      </div>
      <p>AMPON draws its strength from its members. Our size and nationwide presence let us speak with authority, credibility and unity on the issues that affect meteorological professionals and the wider society. As our numbers grow, so does our impact.</p>
    </div>
    <div class="grid grid-4 reveal-stagger">
      <div class="card card--flat text-center"><div class="fact__value fact__value--ink"><span data-count="<?= siteStat('professional') ?>"><?= siteStat('professional') ?></span></div><p class="mt-s">Professional members</p></div>
      <div class="card card--flat text-center"><div class="fact__value fact__value--ink"><?= siteStat('associate') ?></div><p class="mt-s">Associate members</p></div>
      <div class="card card--flat text-center"><div class="fact__value fact__value--ink"><?= siteStat('corporate') ?></div><p class="mt-s">Corporate members</p></div>
      <div class="card card--flat text-center"><div class="fact__value fact__value--ink"><span data-count="<?= siteStat('organisations') ?>"><?= siteStat('organisations') ?></span></div><p class="mt-s">Employer organisations</p></div>
    </div>
  </div>
</section>

<section class="section section--tint" id="history">
  <div class="container split">
    <div class="reveal">
      <p class="eyebrow">Our history</p>
      <h2>From a shared vision to a <span class="accent">national body</span></h2>
      <p class="lead mt-s">AMPON was established in <?= ORG['founded'] ?> by meteorological experts who saw the need for a unified platform for collaboration, professional development and knowledge exchange.</p>
      <p class="mt-s">Our founding members — <?= e(implode(', ', array_slice(FOUNDERS, 0, -1))) ?> and <?= e(FOUNDERS[count(FOUNDERS) - 1]) ?> of the Nigerian Meteorological Agency (NiMet) — laid the foundation on which the Association stands today.</p>
      <p class="mt-s">Today our members serve in aviation, agriculture, the military, oil and gas, research, the environment and other climate-related industries, and AMPON is recognised as one of the most influential professional associations in Nigeria.</p>
    </div>
    <ol class="timeline reveal">
      <li><span class="timeline__year"><?= ORG['founded'] ?></span><h3>AMPON is founded</h3><p>A group of visionary meteorologists establishes a unified home for the profession.</p></li>
      <li><span class="timeline__year"><?= ORG['registered'] ?></span><h3>Registered &amp; constituted</h3><p>Formal registration with the Corporate Affairs Commission; the constitution is adopted on 9 February 2019.</p></li>
      <li><span class="timeline__year">2021</span><h3>A truly national structure</h3><p>A volunteer committee representing all six geopolitical zones strengthens the Association’s organisation.</p></li>
      <li><span class="timeline__year">2023</span><h3>Interim Executive Council</h3><p>An Interim Executive Council is elected to lead AMPON towards its first national election, and the Mid-Year Meteorological Summit &amp; Award is held in Abuja.</p></li>
      <li><span class="timeline__year">Next</span><h3>Certification &amp; climate leadership</h3><p>A globally respected certification programme, fair remuneration for certified professionals, and a stronger national voice on climate.</p></li>
    </ol>
  </div>
</section>

<section class="section" id="leadership">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Leadership</p>
        <h2>The Interim <span class="accent">Executive Council</span></h2>
      </div>
      <p>Elected in 2023 to guide the Association and prepare for its first national election to establish substantive leadership. Governance is overseen by a Board of Trustees under the AMPON Constitution.</p>
    </div>
    <div class="people reveal-stagger">
      <?php foreach (getLeaders() as $i => $p): ?>
        <div class="person<?= $i === 0 ? ' person--lead' : '' ?>">
          <?php if (!empty($p['photo'])): ?><img class="person__avatar" src="<?= e($p['photo']) ?>" alt="<?= e($p['name']) ?>" width="56" height="56" loading="lazy"><?php else: ?><span class="person__avatar" aria-hidden="true"><?= e(initials($p['name'])) ?></span><?php endif; ?>
          <div><h3><?= e($p['name']) ?></h3><p><?= e($p['role']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="btn-row mt-m reveal"><a class="link-arrow" href="/constitution">Read the AMPON Constitution<?= icon('arrow-right', 'icon icon--sm') ?></a></div>
  </div>
</section>

<section class="section section--tint" id="affiliations">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Affiliations</p>
        <h2>Influence that reaches <span class="accent">beyond our membership</span></h2>
      </div>
      <p>Through affiliations in aviation, climate science, environmental management, disaster risk reduction, education and research, AMPON creates pathways for knowledge exchange, professional training and policy engagement.</p>
    </div>
    <div class="partner-grid reveal-stagger">
      <?php foreach (getAffiliations() as $a): ?>
        <a class="partner" href="<?= e($a['url']) ?>" target="_blank" rel="noopener">
          <img src="<?= e($a['logo']) ?>" alt="<?= e($a['name']) ?> logo" width="64" height="64" loading="lazy">
          <h3><?= e($a['name']) ?></h3>
          <p><?= e($a['text']) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?= cta_band('Help us build the future of <span class="accent">Nigerian meteorology</span>', 'Whether you are a meteorologist, a student, an employer or a partner, there is a place for you in AMPON.', ['Become a member', '/membership'], ['Partner with us', '/partner']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
