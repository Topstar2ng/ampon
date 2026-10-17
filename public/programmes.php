<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Programmes — ProCYM, ProWAM, Certification & Awards',
    'description' => 'AMPON programmes: Project Catch Young Meteorologists (ProCYM) school mentoring, Project Weather and Me (ProWAM) public awareness, professional certification, training, awards and AMPON Charity.',
    'path'        => '/programmes',
    'image'       => '/assets/img/photos/students-weather-station-1600.webp',
    'crumbs'      => ['Programmes' => '/programmes'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'weather-monitoring',
    'eyebrow' => 'Our programmes',
    'title'   => 'Meteorology that reaches <span class="accent">classrooms and communities</span>',
    'lead'    => 'From mentoring the next generation of forecasters to certifying the professionals who serve today, our programmes put weather and climate science to work for Nigeria.',
]);

$programmes = [
    [
        'id' => 'procym', 'tag' => 'Education', 'photo' => 'students-weather-station',
        'alt' => 'Secondary school students gathered around an automatic weather station during a lesson',
        'title' => 'Project Catch Young Meteorologists <span class="accent">(ProCYM)</span>',
        'lead' => 'Sensitising, introducing and nurturing Nigerian secondary school students in science — especially the atmospheric physics of meteorology.',
        'body' => 'ProCYM brings practising meteorologists into government and private secondary schools to mentor students, run hands-on science activities and open their eyes to careers in weather and climate. Every outreach is designed by a team of practising scientists and educators with one purpose in mind: to combine fun and fascination with quality learning.',
        'points' => ['School visits and mentoring by practising meteorologists', 'Hands-on activities with weather instruments', 'Career guidance into meteorology and the physical sciences', 'Climate literacy and Green Earth tree planting'],
        'cta' => ['Sponsor a school visit', '/partner#enquire'],
    ],
    [
        'id' => 'prowam', 'tag' => 'Public awareness', 'photo' => 'farmer-field',
        'alt' => 'A farmer standing in a green wheat field in northern Nigeria',
        'title' => 'Project Weather and Me <span class="accent">(ProWAM)</span>',
        'lead' => 'A public sensitisation programme on how our health, businesses and daily lives depend on weather information.',
        'body' => 'Without accurate weather information, decisions about planting, travel, events and business operations become risky — and can lead to substantial losses. ProWAM helps people understand forecasts and warnings, and take the right action to protect their health, property and livelihoods.',
        'points' => ['Community, market and media campaigns', 'Understanding forecasts, alerts and seasonal outlooks', 'Weather, health and safety guidance', 'Climate-smart decisions for farmers and businesses'],
        'cta' => ['Bring ProWAM to your community', '/contact'],
    ],
    [
        'id' => 'certification', 'tag' => 'Professional standards', 'photo' => 'storm-clouds',
        'alt' => 'Towering storm clouds lit by the sun',
        'title' => 'AMPON <span class="accent">Certification</span>',
        'lead' => 'A rigorous, globally respected benchmark for excellence in meteorological practice in Nigeria.',
        'body' => 'Our certification programme serves the public’s need to identify broadcast and consulting meteorologists who communicate complex weather, water and climate information with competence — as well as educators raising scientific literacy. It assesses skills, knowledge and experience, giving professionals a recognised pathway to demonstrate competence, and AMPON advocates for fair remuneration of certified professionals across all sectors.',
        'points' => ['Assessment of skills, knowledge and experience', 'Recognition for broadcast, consulting and operational meteorologists', 'Membership certificates for registered members', 'Advocacy for fair remuneration of WMO-certified staff'],
        'cta' => ['Apply for your certificate', PORTAL_URL . '/applycertificate.html'],
    ],
    [
        'id' => 'charity', 'tag' => 'Community', 'photo' => 'community-planting',
        'alt' => 'Young volunteers planting a mango tree together',
        'title' => 'AMPON <span class="accent">Charity</span>',
        'lead' => 'Taking action for the common good — and putting smiles on people’s faces.',
        'body' => 'AMPON Charity leverages the numerical weight and geographical reach of our membership to support communities in need, from social outreach and community development to relief for those affected by extreme weather.',
        'points' => ['Community development and social outreach', 'Support for communities affected by floods and extreme weather', 'Green Earth planting and clean-up days', 'Member-led volunteering in every zone'],
        'cta' => ['Support AMPON Charity', '/donate'],
    ],
];
?>

<section class="section">
  <div class="container">
    <?php foreach ($programmes as $i => $p): ?>
      <article class="split<?= $i % 2 ? ' split--reverse' : '' ?><?= $i ? ' mt-l' : '' ?>" id="<?= e($p['id']) ?>">
        <div class="media-frame media-frame--wide reveal"><?= photo($p['photo'], $p['alt'], ['sizes' => '(min-width: 960px) 50vw, 100vw']) ?></div>
        <div class="reveal">
          <span class="pill"><?= e($p['tag']) ?></span>
          <h2 class="mt-s"><?= $p['title'] ?></h2>
          <p class="lead mt-s"><?= e($p['lead']) ?></p>
          <p class="mt-s"><?= e($p['body']) ?></p>
          <ul class="check-list">
            <?php foreach ($p['points'] as $pt): ?>
              <li><span class="tick"><?= icon('check') ?></span><span><?= e($pt) ?></span></li>
            <?php endforeach; ?>
          </ul>
          <div class="btn-row mt-m"><a class="btn btn--green" href="<?= e($p['cta'][1]) ?>"><?= e($p['cta'][0]) ?><?= icon('arrow-right', 'icon icon--sm') ?></a></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="section section--tint" id="training">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">Continuous development</p>
      <h2>Training, awards and <span class="accent">recognition</span></h2>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <article class="card">
        <span class="icon-badge"><?= icon('book') ?></span>
        <h3>Training &amp; CPD</h3>
        <p>Workshops, conferences, capacity-building sessions and online courses on emerging trends and innovations in meteorology.</p>
      </article>
      <article class="card" id="awards">
        <span class="icon-badge icon-badge--amber"><?= icon('award') ?></span>
        <h3>Awards &amp; honours</h3>
        <p>Celebrating the men, women, students and teams whose work has advanced meteorology and atmospheric science in Nigeria. Members and friends are invited to nominate deserving colleagues.</p>
      </article>
      <article class="card">
        <span class="icon-badge icon-badge--sky"><?= icon('file') ?></span>
        <h3>Research &amp; publication</h3>
        <p>Supporting members on their journey of articles, research, journals and publications, in line with the AMPON Constitution.</p>
      </article>
    </div>
  </div>
</section>

<?= cta_band('Help a programme <span class="accent">grow</span>', 'Every programme can scale with the right partner. Sponsor a school visit, a campaign, a training course or an award.', ['Become a programme partner', '/partner'], ['Donate', '/donate']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
