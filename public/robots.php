<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

header('Content-Type: text/plain; charset=utf-8');
if (!ALLOW_INDEXING) {
    // Staging and local copies must never be indexed.
    echo "User-agent: *\nDisallow: /\n";
    exit;
}
echo <<<TXT
# AdSense crawler: full access so ads match page content
User-agent: Mediapartners-Google
Allow: /

User-agent: *
Allow: /
Disallow: /submit
Disallow: /includes/

Sitemap: https://ampon.org/sitemap.xml

TXT;
