<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

header('Content-Type: application/rss+xml; charset=utf-8');
$posts = getPosts(['limit' => 20]);
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title>AMPON News</title>
  <link><?= e(abs_url('/news')) ?></link>
  <atom:link href="<?= e(abs_url('/news/feed')) ?>" rel="self" type="application/rss+xml"/>
  <description>News and updates from the Association of Meteorological Professionals of Nigeria</description>
  <language>en-NG</language>
<?php foreach ($posts as $p): ?>
  <item>
    <title><?= e($p['title']) ?></title>
    <link><?= e(abs_url(postUrl($p))) ?></link>
    <guid isPermaLink="true"><?= e(abs_url(postUrl($p))) ?></guid>
    <pubDate><?= date(DATE_RSS, strtotime($p['published_at'])) ?></pubDate>
    <category><?= e($p['category']) ?></category>
    <description><?= e($p['excerpt'] ?: excerptOf((string)$p['body'], 300)) ?></description>
  </item>
<?php endforeach; ?>
</channel>
</rss>
