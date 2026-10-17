<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Association of Meteorological Professionals of Nigeria | AMPON',
    'description' => 'AMPON unites ' . siteStat('members') . '+ meteorologists across Nigeria to advance weather and climate science, early warnings and climate action. Partner, donate or join us.',
    'path'        => '/',
];
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hero__media"><?= photo('hero-obudu', 'Clouds rolling over the green Obudu mountains in Cross River State, Nigeria', ['eager' => true]) ?></div>
  <div class="container">
    <div class="hero__content">
      <p class="weather-chip"><span class="dot"><?= icon('leaf') ?></span>Climate action · Green Earth · Professional excellence</p>
      <h1>Weather &amp; climate expertise for a safer, <span class="accent">greener Nigeria.</span></h1>
      <p class="hero__lead">The Association of Meteorological Professionals of Nigeria unites the scientists who watch our skies — turning weather and climate knowledge into protection for lives, livelihoods and the land we share.</p>
      <div class="btn-row">
        <a class="btn btn--amber btn--lg" href="/partner">Partner with AMPON<?= icon('arrow-right', 'icon icon--sm') ?></a>
        <a class="btn btn--outline-light btn--lg" href="/membership">Become a member</a>
      </div>
    </div>
    <dl class="hero-stats">
      <div class="hero-stat"><dt class="sr-only">Members</dt><dd class="mt-0"><strong><span data-count="<?= siteStat('members') ?>"><?= siteStat('members') ?></span>+</strong><span class="hero-stat__label">Registered professionals</span></dd></div>
      <div class="hero-stat"><dt class="sr-only">Organisations</dt><dd class="mt-0"><strong><span data-count="<?= siteStat('organisations') ?>"><?= siteStat('organisations') ?></span>+</strong><span class="hero-stat__label">Employer organisations</span></dd></div>
      <div class="hero-stat"><dt class="sr-only">Zones</dt><dd class="mt-0"><strong><?= STATS['zones'] ?></strong><span class="hero-stat__label">Geopolitical zones represented</span></dd></div>
      <div class="hero-stat"><dt class="sr-only">Founded</dt><dd class="mt-0"><strong><?= ORG['founded'] ?></strong><span class="hero-stat__label">Founded · CAC registered <?= ORG['registered'] ?></span></dd></div>
    </dl>
  </div>
</section>

<!-- Who we are -->
<section class="section">
  <div class="container split split--wide-text">
    <div class="reveal">
      <p class="eyebrow">Who we are</p>
      <h2>The professional voice of Nigeria’s <span class="accent">meteorologists</span></h2>
      <p class="lead mt-s">From airport forecast offices to farms, ports, oil fields and military bases, AMPON members are the people who read the atmosphere so the rest of Nigeria can plan, travel, grow and stay safe.</p>
      <p class="mt-s">We exist to give the meteorological profession the recognition it deserves, to uphold the highest standards of practice, and to put the full weight of our nationwide membership behind a resilient, climate-ready Nigeria.</p>
      <ul class="check-list">
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Professional standards</strong> — certification and continuous development aligned with WMO best practice.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>A coherent national voice</strong> — advising employers and government on policy and its implementation.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Science for society</strong> — public awareness, school mentoring and community action on climate.</span></li>
      </ul>
      <div class="btn-row mt-m"><a class="link-arrow" href="/about">Discover our story<?= icon('arrow-right', 'icon icon--sm') ?></a></div>
    </div>
    <div class="media-stack reveal">
      <div class="media-frame media-frame--tall"><?= photo('weather-monitoring', 'A weather monitoring station with instruments in an enclosure', ['sizes' => '(min-width: 960px) 40vw, 80vw']) ?></div>
      <div class="media-frame media-frame--inset"><?= photo('kano-airport', 'Mallam Aminu Kano International Airport, home of the AMPON secretariat', ['sizes' => '(min-width: 960px) 26vw, 50vw']) ?></div>
      <div class="media-badge"><span class="icon-badge"><?= icon('plane') ?></span><div><strong>Headquartered in Kano</strong><span>NiMet Complex, Mallam Aminu Kano Int’l Airport</span></div></div>
    </div>
  </div>
</section>

<!-- Why it matters: investor case -->
<section class="section section--dark on-dark">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow eyebrow--light">Why it matters</p>
        <h2>Every hour of warning is <span class="accent">lives and livelihoods saved</span></h2>
      </div>
      <p>Climate change is a weather story first. Floods, droughts and heatwaves are becoming more frequent and more severe across Nigeria. Investing in the people who forecast them is one of the highest-return climate investments a nation can make.</p>
    </div>
    <div class="facts reveal-stagger">
      <div class="fact">
        <div class="fact__value"><span data-count="600">600</span><small>+</small></div>
        <p class="fact__label">lives lost and more than 1.3 million people displaced in Nigeria’s 2022 floods.</p>
        <p class="fact__src">Federal Ministry of Humanitarian Affairs / UNICEF, 2022</p>
      </div>
      <div class="fact">
        <div class="fact__value">30<small>%</small></div>
        <p class="fact__label">less damage when communities receive just 24 hours’ warning of a storm or heatwave.</p>
        <p class="fact__src">Global Commission on Adaptation, 2019</p>
      </div>
      <div class="fact">
        <div class="fact__value">9<small>×</small></div>
        <p class="fact__label">return: early warning systems deliver up to nine times their cost in benefits.</p>
        <p class="fact__src">World Meteorological Organization</p>
      </div>
      <div class="fact">
        <div class="fact__value">2060</div>
        <p class="fact__label">Nigeria’s net-zero commitment — a transition that runs on accurate climate data.</p>
        <p class="fact__src">Nigeria Long-Term Low Emission Development Strategy</p>
      </div>
    </div>
    <div class="btn-row mt-l reveal">
      <a class="btn btn--amber btn--lg" href="/partner">Invest in climate resilience<?= icon('arrow-right', 'icon icon--sm') ?></a>
      <a class="btn btn--outline-light btn--lg" href="/climate-action">Our climate agenda</a>
    </div>
  </div>
</section>

<!-- What we do -->
<section class="section">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">What we do</p>
      <h2>Six ways we advance meteorology <span class="accent">for Nigeria</span></h2>
      <p>Guided by our constitution and powered by members in every region, our work spans the profession, policy and the public.</p>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <article class="card">
        <span class="icon-badge"><?= icon('shield') ?></span>
        <h3>Standards &amp; certification</h3>
        <p>A rigorous certification pathway that recognises competence and builds public trust in Nigerian meteorologists.</p>
      </article>
      <article class="card">
        <span class="icon-badge icon-badge--sky"><?= icon('cloud-rain') ?></span>
        <h3>Climate resilience</h3>
        <p>Championing early warnings, climate literacy and green action so communities can prepare for a changing climate.</p>
      </article>
      <article class="card">
        <span class="icon-badge icon-badge--amber"><?= icon('megaphone') ?></span>
        <h3>Advocacy &amp; policy</h3>
        <p>Using the numerical weight and reach of our membership to advise employers and government on sound meteorological policy.</p>
      </article>
      <article class="card">
        <span class="icon-badge icon-badge--navy"><?= icon('cap') ?></span>
        <h3>Education &amp; mentoring</h3>
        <p>Inspiring the next generation through Project Catch Young Meteorologists in secondary schools nationwide.</p>
      </article>
      <article class="card">
        <span class="icon-badge"><?= icon('users') ?></span>
        <h3>Events &amp; networking</h3>
        <p>Summits, conventions and workshops where professionals exchange ideas and share best practice.</p>
      </article>
      <article class="card">
        <span class="icon-badge icon-badge--amber"><?= icon('heart') ?></span>
        <h3>Member welfare &amp; community</h3>
        <p>Protecting members’ rights and welfare, and reaching out to communities through AMPON Charity.</p>
      </article>
    </div>
  </div>
</section>

<!-- Climate & green earth -->
<section class="section section--tint">
  <div class="container split split--reverse">
    <div class="reveal">
      <p class="eyebrow">Climate action &amp; Green Earth</p>
      <h2>Meteorologists see climate change <span class="accent">first</span></h2>
      <p class="lead mt-s">Our members record the longer dry spells in the north, the heavier downpours in the south and the creeping heat in our cities. We turn that evidence into action.</p>
      <ul class="check-list">
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Early warnings that reach the last mile</strong> — in support of the UN’s Early Warnings for All goal.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Climate literacy in every school</strong> — so young Nigerians grow up climate-aware.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Green Earth action</strong> — tree planting, land restoration and clean-energy advocacy.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Science for policy</strong> — evidence that supports Nigeria’s path to net zero.</span></li>
      </ul>
      <div class="btn-row mt-m">
        <a class="btn btn--green" href="/climate-action">Explore our climate agenda<?= icon('arrow-right', 'icon icon--sm') ?></a>
      </div>
    </div>
    <div class="media-stack reveal">
      <div class="media-frame media-frame--tall"><?= photo('tree-planting', 'A volunteer planting a tree seedling in Rivers State, Nigeria', ['sizes' => '(min-width: 960px) 40vw, 80vw']) ?></div>
      <div class="media-frame media-frame--inset"><?= photo('earth-from-space', 'Storm clouds over Africa seen from the International Space Station', ['sizes' => '(min-width: 960px) 26vw, 50vw']) ?></div>
      <div class="media-badge"><span class="icon-badge"><?= icon('sprout') ?></span><div><strong>Green Earth</strong><span>Restoring the land that shapes our weather</span></div></div>
    </div>
  </div>
</section>

<!-- Programmes -->
<section class="section">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Flagship programmes</p>
        <h2>Science that reaches <span class="accent">people</span></h2>
      </div>
      <p>Our programmes take meteorology out of the forecast office and into classrooms, markets and communities across Nigeria.</p>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <a class="photo-card" href="/programmes#procym">
        <div class="photo-card__media"><?= photo('students-weather-station', 'Secondary school students learning to read an automatic weather station', ['sizes' => '(min-width: 1000px) 33vw, (min-width: 640px) 50vw, 100vw']) ?><span class="photo-card__tag">ProCYM</span></div>
        <div class="photo-card__body">
          <h3>Project Catch Young Meteorologists</h3>
          <p>Mentoring secondary school students in atmospheric science and sparking the careers of tomorrow’s forecasters.</p>
          <span class="link-arrow">Learn more<?= icon('arrow-right', 'icon icon--sm') ?></span>
        </div>
      </a>
      <a class="photo-card" href="/programmes#prowam">
        <div class="photo-card__media"><?= photo('farmer-field', 'A farmer standing in a green wheat field in northern Nigeria', ['sizes' => '(min-width: 1000px) 33vw, (min-width: 640px) 50vw, 100vw']) ?><span class="photo-card__tag">ProWAM</span></div>
        <div class="photo-card__body">
          <h3>Project Weather and Me</h3>
          <p>A public awareness campaign on how weather information protects health, businesses, harvests and travel.</p>
          <span class="link-arrow">Learn more<?= icon('arrow-right', 'icon icon--sm') ?></span>
        </div>
      </a>
      <a class="photo-card" href="/programmes#certification">
        <div class="photo-card__media"><?= photo('storm-clouds', 'Dramatic storm clouds gathering in the sky', ['sizes' => '(min-width: 1000px) 33vw, (min-width: 640px) 50vw, 100vw']) ?><span class="photo-card__tag">Certification</span></div>
        <div class="photo-card__body">
          <h3>AMPON Certification</h3>
          <p>A benchmark of excellence for broadcast, consulting and operational meteorologists and educators.</p>
          <span class="link-arrow">Learn more<?= icon('arrow-right', 'icon icon--sm') ?></span>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- Sectors -->
<section class="section section--tight section--sky" aria-labelledby="sectors-title">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">Where our members serve</p>
      <h2 id="sectors-title">One profession, <span class="accent">every sector</span></h2>
    </div>
  </div>
  <div class="marquee" aria-label="Sectors served by AMPON members">
    <ul class="marquee__track">
      <?php $sectorIcons = ['plane', 'sprout', 'waves', 'zap', 'broadcast', 'shield', 'droplets', 'book', 'bell', 'sun', 'trend', 'megaphone'];
      for ($r = 0; $r < 2; $r++): foreach (SECTORS as $i => $s): ?>
        <li class="chip"<?= $r ? ' aria-hidden="true"' : '' ?>><?= icon($sectorIcons[$i % count($sectorIcons)]) ?><?= e($s) ?></li>
      <?php endforeach; endfor; ?>
    </ul>
  </div>
</section>

<!-- Partner & invest -->
<section class="section">
  <div class="container split">
    <div class="reveal">
      <p class="eyebrow">Partner &amp; invest</p>
      <h2>Put your support where it <span class="accent">multiplies</span></h2>
      <p class="lead mt-s">Companies, development partners, foundations and agencies partner with AMPON to reach a nationwide network of weather and climate experts — and to fund resilience that shows up in the data.</p>
      <div class="btn-row mt-m">
        <a class="btn btn--green btn--lg" href="/partner">See partnership options<?= icon('arrow-right', 'icon icon--sm') ?></a>
        <a class="btn btn--outline btn--lg" href="/donate">Make a donation</a>
      </div>
    </div>
    <div class="grid reveal-stagger">
      <div class="info-item"><span class="icon-badge"><?= icon('target') ?></span><div><h3>Programme sponsorship</h3><p>Fund ProCYM school visits, ProWAM campaigns or climate-literacy outreach in a state of your choice.</p></div></div>
      <div class="info-item"><span class="icon-badge icon-badge--sky"><?= icon('cloud-rain') ?></span><div><h3>Climate resilience projects</h3><p>Back school and community weather stations, early-warning outreach and Green Earth restoration.</p></div></div>
      <div class="info-item"><span class="icon-badge icon-badge--amber"><?= icon('calendar') ?></span><div><h3>Events &amp; convention</h3><p>Sponsor our national convention, summits and awards — and meet the profession face to face.</p></div></div>
      <div class="info-item"><span class="icon-badge icon-badge--navy"><?= icon('database') ?></span><div><h3>Research &amp; expertise</h3><p>Collaborate with practising meteorologists on climate risk, data and sector-specific advisories.</p></div></div>
    </div>
  </div>
</section>

<?php $latest = getPosts(['limit' => 3]); $nextEvent = getEvents('upcoming', 1)[0] ?? null; ?>
<?php if ($latest || $nextEvent): ?>
<!-- News & events -->
<section class="section">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Latest from AMPON</p>
        <h2>News &amp; <span class="accent">events</span></h2>
      </div>
      <p>Announcements, climate insight and dates for the diary. <a href="/news">All news</a> · <a href="/events">All events</a></p>
    </div>
    <?php if ($nextEvent): ?>
      <a class="event-card reveal mb-m" href="<?= e(eventUrl($nextEvent)) ?>">
        <div class="event-card__date"><span><?= e(date('M', strtotime($nextEvent['starts_at']))) ?></span><strong><?= e(date('j', strtotime($nextEvent['starts_at']))) ?></strong><span><?= e(date('Y', strtotime($nextEvent['starts_at']))) ?></span></div>
        <div class="event-card__media"><img src="<?= e($nextEvent['image'] ?: '/assets/img/photos/storm-clouds-1600.webp') ?>" alt="" loading="lazy" width="800" height="500"></div>
        <div class="event-card__body"><span class="pill pill--amber">Upcoming event</span><h3 class="mt-s"><?= e($nextEvent['title']) ?></h3><p class="muted small"><?= e(eventDate($nextEvent)) ?><?= $nextEvent['city'] ? ' · ' . e($nextEvent['city']) : '' ?></p></div>
      </a>
    <?php endif; ?>
    <?php if ($latest): ?>
      <div class="grid grid-3 reveal-stagger">
        <?php foreach ($latest as $p): ?>
          <a class="photo-card" href="<?= e(postUrl($p)) ?>">
            <div class="photo-card__media"><img src="<?= e(postImage($p)) ?>" alt="" loading="lazy" width="800" height="600"><span class="photo-card__tag"><?= e($p['category']) ?></span></div>
            <div class="photo-card__body"><p class="muted small"><?= e(niceDate($p['published_at'], 'j F Y')) ?></p><h3 class="mt-s"><?= e($p['title']) ?></h3><p class="mt-s"><?= e($p['excerpt'] ?: excerptOf((string)$p['body'])) ?></p><span class="link-arrow">Read more<?= icon('arrow-right', 'icon icon--sm') ?></span></div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Affiliations -->
<section class="section section--tint">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Affiliations</p>
        <h2>Connected across Nigeria <span class="accent">and the world</span></h2>
      </div>
      <p>Our affiliations with agencies and professional bodies in aviation, defence and atmospheric science connect members to knowledge, training and opportunity.</p>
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

<?= cta_band('Join Nigeria’s community of <span class="accent">weather &amp; climate</span> professionals', 'Professional, associate, student and corporate memberships are open to everyone who shares our commitment to meteorology and a resilient Nigeria.', ['Apply for membership', '/membership'], ['Contact the secretariat', '/contact']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
