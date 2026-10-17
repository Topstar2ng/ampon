<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Photo Credits & Licences',
    'description' => 'Credits and open licences for the photographs used on the website of the Association of Meteorological Professionals of Nigeria (AMPON).',
    'path'        => '/credits',
    'crumbs'      => ['Photo credits' => '/credits'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'hero-obudu',
    'eyebrow' => 'Credits',
    'title'   => 'Photo <span class="accent">credits</span>',
    'lead'    => 'Our thanks to the photographers who share their work under open licences on Wikimedia Commons.',
]);
?>

<section class="section">
  <div class="container">
    <div class="grid grid-3">
      <?php foreach (PHOTOS as $name => $p): ?>
        <figure class="photo-card">
          <div class="photo-card__media"><?= photo($name, '', ['sizes' => '(min-width: 1000px) 33vw, (min-width: 640px) 50vw, 100vw']) ?></div>
          <figcaption class="photo-card__body">
            <h2 class="h-small"><?= e(preg_replace('/\.(jpe?g|png)$/i', '', $p['title'])) ?></h2>
            <p class="small">By <?= e($p['author']) ?> ·
              <?php if ($p['license_url']): ?><a href="<?= e($p['license_url']) ?>" rel="license noopener" target="_blank"><?= e($p['license']) ?></a><?php else: ?><?= e($p['license']) ?><?php endif; ?>
              · <a href="<?= e($p['source']) ?>" target="_blank" rel="noopener">Source</a></p>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
    <p class="source-note">Images have been resized and cropped for this website. Licensed under the terms shown; CC BY-SA images remain available under the same licence.</p>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
