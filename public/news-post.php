<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$post = getPostBySlug((string)($_GET['slug'] ?? ''));
if (!$post) { http_response_code(404); require __DIR__ . '/404.php'; exit; }
dbRun("UPDATE am_posts SET views = views + 1 WHERE id = ?", [(int)$post['id']]);
$related = dbAll("SELECT * FROM am_posts WHERE status = 'published' AND published_at <= NOW() AND id <> ? ORDER BY (category = ?) DESC, published_at DESC LIMIT 3", [(int)$post['id'], $post['category']]);
$url = abs_url(postUrl($post));

$page = [
    'title'       => $post['meta_title'] ?: $post['title'],
    'description' => $post['meta_description'] ?: ($post['excerpt'] ?: excerptOf((string)$post['body'], 155)),
    'path'        => postUrl($post),
    'image'       => postImage($post),
    'crumbs'      => ['News' => '/news', $post['title'] => postUrl($post)],
    'schema'      => [[
        '@type' => 'NewsArticle', 'headline' => mb_substr($post['title'], 0, 110), 'image' => [abs_url(postImage($post))],
        'datePublished' => date('c', strtotime($post['published_at'])), 'dateModified' => date('c', strtotime($post['updated_at'])),
        'author' => ['@type' => 'Organization', 'name' => $post['author_name'] ?: 'AMPON'], 'publisher' => ['@id' => 'https://ampon.org/#organization'],
        'mainEntityOfPage' => $url, 'articleSection' => $post['category'],
    ]],
];
require __DIR__ . '/includes/header.php';
?>
<article>
  <header class="page-hero">
    <div class="page-hero__media"><img src="<?= e(postImage($post)) ?>" alt="" fetchpriority="high"></div>
    <div class="container page-hero__inner">
      <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/news">News</a></li><li aria-current="page"><?= e($post['category']) ?></li></ol></nav>
      <p class="eyebrow eyebrow--light"><?= e($post['category']) ?></p>
      <h1 class="page-hero__title"><?= e($post['title']) ?></h1>
      <p class="page-hero__lead"><?= e(niceDate($post['published_at'], 'j F Y')) ?> · <?= e($post['author_name'] ?: 'AMPON') ?> · <?= readingMinutes((string)$post['body']) ?> min read</p>
    </div>
  </header>
  <section class="section">
    <div class="container container--narrow">
      <?php if ($post['excerpt']): ?><p class="lead"><?= e($post['excerpt']) ?></p><?php endif; ?>
      <div class="prose mt-m"><?= cleanHtml((string)$post['body']) ?></div>
      <div class="share mt-l">
        <span class="muted small">Share:</span>
        <a href="https://x.com/intent/post?<?= e(http_build_query(['text' => $post['title'], 'url' => $url, 'via' => 'AmponNig'])) ?>" target="_blank" rel="noopener" aria-label="Share on X"><?= icon('x') ?></a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= e(urlencode($url)) ?>" target="_blank" rel="noopener" aria-label="Share on Facebook"><?= icon('facebook') ?></a>
        <a href="https://wa.me/?text=<?= e(urlencode($post['title'] . ' ' . $url)) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><?= icon('send') ?></a>
      </div>
    </div>
  </section>
</article>
<?php if ($related): ?>
<section class="section section--tint">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Keep reading</p><h2>More from <span class="accent">AMPON</span></h2></div>
    <div class="grid grid-3">
      <?php foreach ($related as $p): ?>
        <a class="photo-card" href="<?= e(postUrl($p)) ?>">
          <div class="photo-card__media"><img src="<?= e(postImage($p)) ?>" alt="" loading="lazy" width="800" height="600"><span class="photo-card__tag"><?= e($p['category']) ?></span></div>
          <div class="photo-card__body"><p class="muted small"><?= e(niceDate($p['published_at'], 'j F Y')) ?></p><h3 class="mt-s"><?= e($p['title']) ?></h3><span class="link-arrow">Read more<?= icon('arrow-right', 'icon icon--sm') ?></span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
