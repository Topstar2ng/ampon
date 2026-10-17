<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$ev = getEventBySlug((string)($_GET['slug'] ?? ''));
if (!$ev) { http_response_code(404); require __DIR__ . '/404.php'; exit; }
$isPast = strtotime($ev['ends_at'] ?: $ev['starts_at']) < strtotime('today');
$img = $ev['image'] ?: '/assets/img/photos/storm-clouds-1600.webp';
$where = trim(($ev['venue'] ?? '') . ', ' . ($ev['city'] ?? ''), ', ');

$schema = [
    '@type' => 'Event', 'name' => $ev['title'], 'startDate' => date('c', strtotime($ev['starts_at'])),
    'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'image' => [abs_url($img)], 'description' => $ev['summary'] ?: excerptOf((string)$ev['body'], 200),
    'organizer' => ['@id' => 'https://ampon.org/#organization'],
    'location' => ['@type' => 'Place', 'name' => $ev['venue'] ?: ($ev['city'] ?: 'Nigeria'), 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $ev['city'] ?: '', 'addressCountry' => 'NG']],
];
if ($ev['ends_at']) $schema['endDate'] = date('c', strtotime($ev['ends_at']));
if ($ev['registration_url']) $schema['offers'] = ['@type' => 'Offer', 'url' => $ev['registration_url'], 'availability' => 'https://schema.org/InStock'];

$page = [
    'title'       => $ev['title'],
    'description' => $ev['summary'] ?: excerptOf((string)$ev['body'], 155),
    'path'        => eventUrl($ev),
    'image'       => $img,
    'crumbs'      => ['Events' => '/events', $ev['title'] => eventUrl($ev)],
    'schema'      => [$schema],
];
require __DIR__ . '/includes/header.php';
?>
<header class="page-hero">
  <div class="page-hero__media"><img src="<?= e($img) ?>" alt="" fetchpriority="high"></div>
  <div class="container page-hero__inner">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/events">Events</a></li><li aria-current="page"><?= $isPast ? 'Past event' : 'Upcoming' ?></li></ol></nav>
    <p class="eyebrow eyebrow--light"><?= $isPast ? 'Past event' : 'Upcoming event' ?></p>
    <h1 class="page-hero__title"><?= e($ev['title']) ?></h1>
    <p class="page-hero__lead"><?= e(eventDate($ev)) ?><?= $where ? ' · ' . e($where) : '' ?></p>
    <?php if (!$isPast && $ev['registration_url']): ?><div class="btn-row"><a class="btn btn--amber btn--lg" href="<?= e($ev['registration_url']) ?>" target="_blank" rel="noopener">Register<?= icon('external', 'icon icon--sm') ?></a></div><?php endif; ?>
  </div>
</header>
<section class="section">
  <div class="container split split--wide-text split--top">
    <div>
      <?php if ($ev['summary']): ?><p class="lead"><?= e($ev['summary']) ?></p><?php endif; ?>
      <div class="prose mt-m"><?= cleanHtml((string)$ev['body']) ?></div>
    </div>
    <aside class="form-card">
      <h2 class="card-heading">Event details</h2>
      <dl class="receipt mt-s">
        <dt>Date</dt><dd><?= e(eventDate($ev)) ?></dd>
        <?php if ($ev['venue']): ?><dt>Venue</dt><dd><?= e($ev['venue']) ?></dd><?php endif; ?>
        <?php if ($ev['city']): ?><dt>City</dt><dd><?= e($ev['city']) ?></dd><?php endif; ?>
      </dl>
      <div class="btn-row mt-m">
        <?php if (!$isPast && $ev['registration_url']): ?><a class="btn btn--green" href="<?= e($ev['registration_url']) ?>" target="_blank" rel="noopener">Register</a><?php endif; ?>
        <a class="btn btn--outline" href="/partner#enquire">Sponsor this event</a>
      </div>
    </aside>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
