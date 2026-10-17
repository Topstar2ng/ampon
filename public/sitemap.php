<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$pages = [
    '/'               => ['index.php', '1.0', 'weekly'],
    '/about'          => ['about.php', '0.9', 'monthly'],
    '/climate-action' => ['climate-action.php', '0.9', 'monthly'],
    '/partner'        => ['partner.php', '0.9', 'monthly'],
    '/programmes'     => ['programmes.php', '0.8', 'monthly'],
    '/membership'     => ['membership.php', '0.8', 'monthly'],
    '/donate'         => ['donate.php', '0.8', 'monthly'],
    '/events'         => ['events.php', '0.7', 'weekly'],
    '/contact'        => ['contact.php', '0.6', 'yearly'],
    '/constitution'   => ['constitution.php', '0.5', 'yearly'],
    '/privacy'        => ['privacy.php', '0.2', 'yearly'],
    '/credits'        => ['credits.php', '0.1', 'yearly'],
];
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($pages as $path => [$file, $priority, $freq]) {
    printf("  <url><loc>%s</loc><lastmod>%s</lastmod><changefreq>%s</changefreq><priority>%s</priority></url>\n",
        e(abs_url($path)), date('Y-m-d', filemtime(__DIR__ . '/' . $file)), $freq, $priority);
}
echo "</urlset>\n";
