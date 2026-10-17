<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

header('Content-Type: text/plain; charset=utf-8');
if (!ALLOW_INDEXING) {
    // Staging and local copies must never be indexed.
    echo "User-agent: *\nDisallow: /\n";
    exit;
}
echo "User-agent: *\nAllow: /\nDisallow: /submit\nDisallow: /includes/\n\nSitemap: " . BASE_URL . "/sitemap.xml\n";
