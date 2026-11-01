<?php
/**
 * Page head + site header. Each page sets $page before including this file:
 *   title, description, path, [image], [schema => array of JSON-LD nodes], [crumbs => [label => path]], [body_class]
 */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

$page = ($page ?? []) + [
    'title'       => ORG['name'],
    'description' => 'The Association of Meteorological Professionals of Nigeria (AMPON) advances weather and climate science, professional standards and climate resilience across Nigeria.',
    'path'        => '/',
    'image'       => '/assets/img/brand/og-default.jpg',
    'schema'      => [],
    'crumbs'      => [],
    'body_class'  => '',
];
// Admin → Pages can override the title and description of any page.
$__meta = pageMetaOverride($page['path']);
if (!empty($__meta['title'])) $page['title'] = $__meta['title'];
if (!empty($__meta['description'])) $page['description'] = $__meta['description'];
$fullTitle = $page['path'] === '/' ? $page['title'] : $page['title'] . ' | AMPON';
if (empty($page['noindex'])) trackPageView($fullTitle);
$canonical = abs_url($page['path']);
$ogImage   = abs_url($page['image']);

$orgId = 'https://ampon.org/#organization';
$graph = [
    [
        '@type'         => 'NGO',
        '@id'           => $orgId,
        'name'          => ORG['name'],
        'alternateName' => ORG['short'],
        'url'           => 'https://ampon.org/',
        'logo'          => abs_url('/assets/img/brand/icon-512.png'),
        'foundingDate'  => (string)ORG['founded'],
        'slogan'        => ORG['tagline'],
        'description'   => 'Professional association uniting meteorologists across Nigeria to advance weather and climate science, professional standards, public awareness and climate resilience.',
        'email'         => org('email'),
        'telephone'     => org('phone'),
        'address'       => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => ORG['address']['street'],
            'addressLocality' => ORG['address']['locality'],
            'addressRegion'   => ORG['address']['region'],
            'addressCountry'  => ORG['address']['country'],
        ],
        'areaServed'    => ['@type' => 'Country', 'name' => 'Nigeria'],
        'knowsAbout'    => ['Meteorology', 'Climate change', 'Weather forecasting', 'Early warning systems', 'Climate resilience', 'Aviation meteorology'],
        'sameAs'        => array_values(array_filter([org('x'), org('facebook')])),
        'contactPoint'  => [[
            '@type' => 'ContactPoint', 'contactType' => 'customer support',
            'telephone' => org('phone'), 'email' => org('email'), 'areaServed' => 'NG', 'availableLanguage' => ['English'],
        ]],
    ],
    [
        '@type'     => 'WebSite',
        '@id'       => 'https://ampon.org/#website',
        'url'       => 'https://ampon.org/',
        'name'      => 'AMPON — ' . ORG['name'],
        'publisher' => ['@id' => $orgId],
        'inLanguage' => 'en-NG',
    ],
    [
        '@type'       => 'WebPage',
        '@id'         => $canonical . '#webpage',
        'url'         => $canonical,
        'name'        => $fullTitle,
        'description' => $page['description'],
        'isPartOf'    => ['@id' => 'https://ampon.org/#website'],
        'about'       => ['@id' => $orgId],
        'primaryImageOfPage' => $ogImage,
        'inLanguage'  => 'en-NG',
    ],
];
if ($page['crumbs']) {
    $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => abs_url('/')]];
    $i = 2;
    foreach ($page['crumbs'] as $label => $path) {
        $items[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $label, 'item' => abs_url($path)];
    }
    $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
}
foreach ($page['schema'] as $node) {
    $graph[] = $node;
}
?><!doctype html>
<html lang="en-NG">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.classList.add('js')</script>
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($page['description']) ?>">
<meta name="robots" content="<?= ALLOW_INDEXING && empty($page['noindex']) ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' ?>">
<?php if (empty($page['noindex'])): ?><link rel="canonical" href="<?= e($canonical) ?>">
<?php endif; ?>
<meta name="theme-color" content="#0B2A3F">
<?php if (GOOGLE_SITE_VERIFICATION): ?><meta name="google-site-verification" content="<?= e(GOOGLE_SITE_VERIFICATION) ?>">
<?php endif; ?>
<?php if (ADS_ENABLED): ?><meta name="google-adsense-account" content="<?= e(ADSENSE_CLIENT) ?>">
<?php endif; ?>

<meta property="og:type" content="website">
<meta property="og:site_name" content="AMPON — <?= e(ORG['name']) ?>">
<meta property="og:locale" content="en_NG">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e($page['description']) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php if (org('x')): ?><meta name="twitter:site" content="@<?= e(basename(org('x'))) ?>"><?php endif; ?>

<link rel="icon" href="/assets/img/brand/icon-32.png" type="image/png" sizes="32x32">
<link rel="icon" href="/favicon.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="/assets/img/brand/icon-180.png">
<link rel="manifest" href="/site.webmanifest">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@1&family=Inter:wght@400;500;600&family=Sora:wght@500;600;700&display=swap">
<link rel="stylesheet" href="<?= asset('css/main.css') ?>">
<script src="<?= asset('js/main.js') ?>" defer></script>
<?php if (ADS_ENABLED && getSetting('adsense_enabled', '1') === '1' && ($page['ads'] ?? true)): ?>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e(ADSENSE_CLIENT) ?>" crossorigin="anonymous"></script>
<?php endif; ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?= $page['head'] ?? '' ?>
</head>
<body class="<?= e($page['body_class']) ?>">
<!--email_off--><?php /* Cloudflare: keep email links as plain mailto: links */ ?>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header" data-header>
  <div class="container header-inner">
    <a class="brand" href="/" aria-label="AMPON — home">
      <img src="/assets/img/brand/ampon-logo-160.png" width="52" height="52" alt="">
      <span class="brand-text"><strong>AMPON</strong><small>Meteorological Professionals<br>of Nigeria</small></span>
    </a>

    <nav class="primary-nav" id="primary-nav" aria-label="Main">
      <ul class="nav-list">
        <?php foreach (NAV as $i => $item): ?>
          <?php if (!empty($item['children'])):
              $open = false;
              foreach ($item['children'] as $c) { $open = $open || is_active($c['href']); } ?>
            <li class="has-dropdown">
              <button class="nav-link<?= $open ? ' is-active' : '' ?>" type="button" aria-expanded="false" aria-controls="dd-<?= $i ?>">
                <?= e($item['label']) ?><?= icon('chevron-down', 'icon icon--xs') ?>
              </button>
              <ul class="dropdown" id="dd-<?= $i ?>">
                <?php foreach ($item['children'] as $c): $ext = str_starts_with($c['href'], 'http'); ?>
                  <li><a href="<?= e($c['href']) ?>"<?= is_active($c['href']) ? ' aria-current="page"' : '' ?>><?= e($c['label']) ?><?= $ext ? icon('external', 'icon icon--xs') : '' ?></a></li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php else: ?>
            <li><a class="nav-link<?= is_active($item['href']) ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= is_active($item['href']) ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
      <div class="nav-actions">
        <a class="btn btn--outline-light btn--sm" href="/partner">Partner with us</a>
        <a class="btn btn--amber btn--sm" href="/donate"><?= icon('heart', 'icon icon--sm') ?>Donate</a>
      </div>
    </nav>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open menu" data-nav-toggle>
      <?= icon('menu', 'icon icon-open') ?><?= icon('close', 'icon icon-close') ?>
    </button>
  </div>
</header>

<main id="main">
