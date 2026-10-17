<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Events — Summits, Convention, Workshops & Outreach',
    'description' => 'AMPON events: the national convention and exhibition, mid-year meteorological summit and awards, workshops, school outreach and community programmes. Attend, speak or sponsor.',
    'path'        => '/events',
    'crumbs'      => ['Events' => '/events'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'river-sunset',
    'eyebrow' => 'Events',
    'title'   => 'Where Nigeria’s meteorologists <span class="accent">come together</span>',
    'lead'    => 'Summits, conventions, workshops and outreach that connect professionals, partners and the public around weather and climate.',
    'actions' => '<a class="btn btn--amber btn--lg" href="' . e(EVENTS_URL) . '" target="_blank" rel="noopener">Visit the events hub' . icon('external', 'icon icon--sm') . '</a><a class="btn btn--outline-light btn--lg" href="/partner#enquire">Sponsor an event</a>',
]);
?>

<section class="section">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">What we host</p>
        <h2>A calendar built around <span class="accent">the profession</span></h2>
      </div>
      <p>Our events provide platforms for exchanging experience and ideas, identifying best practice and celebrating excellence in meteorology.</p>
    </div>
    <div class="grid grid-4 reveal-stagger">
      <article class="card"><span class="icon-badge icon-badge--amber"><?= icon('users') ?></span><h3>National convention</h3><p>Our national exhibition, convention and elections, with partners from every sector and international organisations.</p></article>
      <article class="card"><span class="icon-badge"><?= icon('award') ?></span><h3>Summit &amp; awards</h3><p>Presentations, syndicate sessions, workshops, exhibitions and recognition of outstanding contributions.</p></article>
      <article class="card"><span class="icon-badge icon-badge--sky"><?= icon('book') ?></span><h3>Workshops &amp; webinars</h3><p>Capacity-building sessions on new tools, techniques and trends in weather and climate science.</p></article>
      <article class="card"><span class="icon-badge icon-badge--navy"><?= icon('cap') ?></span><h3>Outreach days</h3><p>ProCYM school visits, ProWAM community campaigns and Green Earth planting days.</p></article>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="container split">
    <div class="media-frame media-frame--wide reveal"><?= photo('kano-airport', 'Mallam Aminu Kano International Airport, Kano', ['sizes' => '(min-width: 960px) 50vw, 100vw']) ?></div>
    <div class="reveal">
      <span class="pill pill--amber"><?= icon('calendar', 'icon icon--xs') ?>Past event · 2023</span>
      <h2 class="mt-s">AMPON Mid-Year Meteorological <span class="accent">Summit &amp; Award</span></h2>
      <p class="lead mt-s">A day of presentations, syndicate discussions, workshops, exhibitions, networking and awards, bringing members and partners together in the Federal Capital Territory.</p>
      <ul class="check-list">
        <li><span class="tick"><?= icon('pin') ?></span><span><strong>Venue:</strong> Banquet Hall, National Centre for Women Development, Central Business District, Abuja</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Programme:</strong> presentations, syndicate sessions, Q&amp;A, workshop &amp; exhibitions, gifts &amp; awards</span></li>
      </ul>
      <div class="btn-row mt-m"><a class="link-arrow" href="<?= e(EVENTS_URL) ?>" target="_blank" rel="noopener">See event details<?= icon('arrow-right', 'icon icon--sm') ?></a></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container container--narrow text-center reveal">
    <span class="icon-badge icon-badge--center"><?= icon('bell') ?></span>
    <h2 class="mt-s">Upcoming events are <span class="accent">announced here first</span></h2>
    <p class="lead mt-s">Subscribe to the AMPON briefing at the bottom of this page, or follow us on X and Facebook, to hear about the next convention, summit and outreach near you.</p>
    <div class="btn-row btn-row--center mt-m">
      <a class="btn btn--outline" href="<?= e(ORG['social']['x']) ?>" target="_blank" rel="noopener"><?= icon('x', 'icon icon--sm') ?>Follow on X</a>
      <a class="btn btn--outline" href="<?= e(ORG['social']['facebook']) ?>" target="_blank" rel="noopener"><?= icon('facebook', 'icon icon--sm') ?>Join on Facebook</a>
    </div>
  </div>
</section>

<?= cta_band('Put your brand <span class="accent">in the room</span>', 'Sponsor our convention, summit or awards and connect with Nigeria’s weather and climate professionals.', ['Become an event sponsor', '/partner#enquire']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
