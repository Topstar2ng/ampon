<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$cat  = trim((string)($_GET['category'] ?? ''));
$q    = trim((string)($_GET['q'] ?? ''));
$pg   = max(1, (int)($_GET['page'] ?? 1));
$opts = ['category' => $cat, 'q' => $q, 'page' => $pg];
$posts = getPosts($opts);
$total = countPosts($opts);
$cats  = postCategories();
$pages = (int)ceil($total / POSTS_PER_PAGE);

$page = [
    'title'       => 'News & Updates' . ($cat ? " — $cat" : '') . ($pg > 1 ? " (page $pg)" : ''),
    'description' => 'News, announcements and climate updates from the Association of Meteorological Professionals of Nigeria (AMPON).',
    'path'        => '/news' . ($pg > 1 || $cat ? '?' . http_build_query(array_filter(['category' => $cat, 'page' => $pg > 1 ? $pg : null])) : ''),
    'crumbs'      => ['News' => '/news'],
    'noindex'     => $q !== '',
    'head'        => '<link rel="alternate" type="application/rss+xml" title="AMPON News" href="/news/feed">',
];
require __DIR__ . '/includes/header.php';
echo page_hero([
    'photo'   => 'earth-from-space',
    'eyebrow' => 'News & updates',
    'title'   => 'News from <span class="accent">AMPON</span>',
    'lead'    => 'Announcements, climate insight, programme stories and updates for members and partners.',
]);
?>
<section class="section">
  <div class="container">
    <div class="news-toolbar">
      <nav class="chip-row" aria-label="Categories">
        <a class="chip<?= $cat === '' ? ' chip--active' : '' ?>" href="/news">All</a>
        <?php foreach ($cats as $c => $n): ?><a class="chip<?= $cat === $c ? ' chip--active' : '' ?>" href="/news?category=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?>
      </nav>
      <form class="news-search" role="search" action="/news"><label class="sr-only" for="n-q">Search news</label><input id="n-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search news…"><button class="btn btn--outline btn--sm">Search</button></form>
    </div>

    <?php if ($posts): ?>
      <div class="grid grid-3 reveal-stagger mt-m">
        <?php foreach ($posts as $p): ?>
          <a class="photo-card" href="<?= e(postUrl($p)) ?>">
            <div class="photo-card__media"><img src="<?= e(postImage($p)) ?>" alt="" loading="lazy" width="800" height="600"><span class="photo-card__tag"><?= e($p['category']) ?></span></div>
            <div class="photo-card__body">
              <p class="muted small"><?= e(niceDate($p['published_at'], 'j F Y')) ?> · <?= readingMinutes((string)$p['body']) ?> min read</p>
              <h2 class="card-heading mt-s"><?= e($p['title']) ?></h2>
              <p class="mt-s"><?= e($p['excerpt'] ?: excerptOf((string)$p['body'])) ?></p>
              <span class="link-arrow">Read more<?= icon('arrow-right', 'icon icon--sm') ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($pages > 1): ?>
        <nav class="pager mt-l" aria-label="Pages">
          <?php for ($i = 1; $i <= $pages; $i++): ?><a href="/news?<?= e(http_build_query(array_filter(['category' => $cat, 'q' => $q, 'page' => $i > 1 ? $i : null]))) ?>"<?= $i === $pg ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="form-card text-center mt-m"><p class="lead"><?= $q ? 'No news matches “' . e($q) . '”.' : 'News will appear here soon.' ?></p><p class="mt-s">Subscribe to the AMPON briefing below to hear first.</p></div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
