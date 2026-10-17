<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$upcoming = getEvents('upcoming');
$past     = getEvents('past', 12);

$page = [
    'title'       => 'Events — Summits, Convention & Outreach',
    'description' => 'AMPON’s national convention, summits, awards, workshops and outreach days. Attend, speak or sponsor events for Nigeria’s meteorologists.',
    'path'        => '/events',
    'crumbs'      => ['Events' => '/events'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'river-sunset',
    'eyebrow' => 'Events',
    'title'   => 'Where Nigeria’s meteorologists <span class="accent">come together</span>',
    'lead'    => 'Summits, conventions, workshops and outreach that connect professionals, partners and the public around weather and climate.',
    'actions' => '<a class="btn btn--amber btn--lg" href="' . ($upcoming ? '#upcoming' : '/partner#enquire') . '">' . ($upcoming ? 'See upcoming events' : 'Sponsor an event') . icon('arrow-right', 'icon icon--sm') . '</a>',
]);

function eventCard(array $ev): string
{
    $img = $ev['image'] ?: '/assets/img/photos/storm-clouds-1600.webp';
    return '<a class="event-card" href="' . e(eventUrl($ev)) . '">'
        . '<div class="event-card__date"><span>' . e(date('M', strtotime($ev['starts_at']))) . '</span><strong>' . e(date('j', strtotime($ev['starts_at']))) . '</strong><span>' . e(date('Y', strtotime($ev['starts_at']))) . '</span></div>'
        . '<div class="event-card__media"><img src="' . e($img) . '" alt="" loading="lazy" width="800" height="500"></div>'
        . '<div class="event-card__body"><h3>' . e($ev['title']) . '</h3><p class="muted small">' . icon('pin', 'icon icon--xs') . ' ' . e(trim(($ev['venue'] ?? '') . ', ' . ($ev['city'] ?? ''), ', ')) . '</p>'
        . ($ev['summary'] ? '<p class="mt-s">' . e($ev['summary']) . '</p>' : '') . '<span class="link-arrow mt-s">Details' . icon('arrow-right', 'icon icon--sm') . '</span></div></a>';
}
?>

<section class="section" id="upcoming">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div><p class="eyebrow">Upcoming</p><h2>Coming <span class="accent">up</span></h2></div>
      <p>Save the date — and if your organisation would like to speak, exhibit or sponsor, <a href="/partner#enquire">get in touch</a>.</p>
    </div>
    <?php if ($upcoming): ?>
      <div class="event-list reveal-stagger"><?php foreach ($upcoming as $ev) echo eventCard($ev); ?></div>
    <?php else: ?>
      <div class="form-card text-center reveal">
        <span class="icon-badge icon-badge--center"><?= icon('bell') ?></span>
        <h3 class="mt-s">New dates are announced here first</h3>
        <p class="mt-s">Subscribe to the AMPON briefing below, or follow us on X and Facebook, to hear about the next convention, summit and outreach near you.</p>
        <div class="btn-row btn-row--center mt-m">
          <?php if (org('x')): ?><a class="btn btn--outline" href="<?= e(org('x')) ?>" target="_blank" rel="noopener"><?= icon('x', 'icon icon--sm') ?>Follow on X</a><?php endif; ?>
          <a class="btn btn--outline" href="<?= e(org('facebook')) ?>" target="_blank" rel="noopener"><?= icon('facebook', 'icon icon--sm') ?>Join on Facebook</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section--tint">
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

<?php if ($past): ?>
<section class="section">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow">Past events</p><h2>Where we’ve <span class="accent">been</span></h2></div>
    <div class="event-list reveal-stagger"><?php foreach ($past as $ev) echo eventCard($ev); ?></div>
  </div>
</section>
<?php endif; ?>

<?= cta_band('Put your brand <span class="accent">in the room</span>', 'Sponsor our convention, summit or awards and connect with Nigeria’s weather and climate professionals.', ['Become an event sponsor', '/partner#enquire']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
