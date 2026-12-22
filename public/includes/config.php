<?php
/**
 * Site-wide configuration for ampon.org.
 * Edit organisation facts, contact details and leadership here — every page reads from this file.
 */
declare(strict_types=1);

date_default_timezone_set('Africa/Lagos');

// ---------------------------------------------------------------- Environment
const PRODUCTION_HOSTS = ['ampon.org', 'www.ampon.org'];
const KNOWN_HOSTS      = ['ampon.org', 'www.ampon.org', 'ampon.techdavez.com', 'localhost:8090', '127.0.0.1:8090'];

// Server-only secrets (database, etc.) live in config.local.php, which is not in git.
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

$__host = strtolower((string)($_SERVER['HTTP_HOST'] ?? (defined('CLI_HOST') ? CLI_HOST : 'ampon.org')));
if (!in_array($__host, KNOWN_HOSTS, true)) {
    $__host = 'ampon.org';
}
define('IS_PRODUCTION', in_array($__host, PRODUCTION_HOSTS, true));
define('IS_LOCAL', str_starts_with($__host, 'localhost') || str_starts_with($__host, '127.'));
define('BASE_URL', IS_PRODUCTION ? 'https://ampon.org' : ((IS_LOCAL ? 'http' : 'https') . '://' . $__host));
define('SITE_URL', BASE_URL);
define('SITE_NAME', 'AMPON');

// Search engines must not index anything except production.
define('ALLOW_INDEXING', IS_PRODUCTION);

// Member portal (sign in, registration, dues, certificates) is part of this site.
define('PORTAL_URL', '');
define('EVENTS_URL', 'https://events.ampon.org/');

// Form submissions are e-mailed here and also logged outside the web root.
define('MAIL_TO', 'mail2ampon@gmail.com');
define('MAIL_FROM', 'no-reply@' . (IS_PRODUCTION ? 'ampon.org' : 'techdavez.com'));
define('MAIL_FROM_NAME', 'AMPON');
// Bounces (undeliverable mail) come back here. no-reply@ampon.org has no mailbox, so they were lost.
define('MAIL_BOUNCE', IS_PRODUCTION ? 'mail2ampon@ampon.org' : MAIL_FROM);
define('DATA_DIR', dirname(__DIR__, 2) . '/ampon-data');

// Google AdSense (Auto ads), carried over from the previous ampon.org.
// Loads on production only: staging is not an approved AdSense site.
define('ADSENSE_CLIENT', 'ca-pub-4636956940282386');
define('ADS_ENABLED', IS_PRODUCTION);

// Optional: paste the content value of Google Search Console's HTML-tag verification here.
define('GOOGLE_SITE_VERIFICATION', '');

// Bump when CSS/JS change so browsers fetch the new files.
define('ASSET_VERSION', '1.1.3');

// ---------------------------------------------------------------- Organisation
const ORG = [
    'name'       => 'Association of Meteorological Professionals of Nigeria',
    'short'      => 'AMPON',
    'tagline'    => 'Standards & Humanity',
    'founded'    => 2018,
    'registered' => 2019,
    'adopted'    => 'Saturday, 9 February 2019',
    'address'    => [
        'street'   => 'NiMet Complex, Mallam Aminu Kano International Airport',
        'locality' => 'Kano',
        'region'   => 'Kano State',
        'country'  => 'NG',
    ],
    'phones'  => ['+234 803 801 1953', '+234 802 774 8733'],
    'emails'  => ['mail2ampon@gmail.com', 'mail2ampon@ampon.org'],
    'social'  => [
        'facebook' => 'https://www.facebook.com/groups/257215688608526',
        // x.com/AmponNig (from the old site) no longer exists; set the confirmed handle in Admin → Settings.
        'x'        => '',
    ],
    'bank' => [
        'bank'    => 'United Bank for Africa (UBA)',
        'name'    => 'Association of Meteorological Professionals of Nigeria',
        'account' => '1022696369',
    ],
];

// Membership figures (update as the register grows).
const STATS = [
    'members'       => 359,
    'professional'  => 354,
    'associate'     => 3,
    'corporate'     => 2,
    'organisations' => 10,
    'zones'         => 6,
];

// Interim Executive Council (2023 –).
const LEADERSHIP = [
    ['name' => 'Ridwan Bashir',          'role' => 'National President'],
    ['name' => 'Ogunjobi O. Temitope',   'role' => 'Secretary General'],
    ['name' => 'Akpoke Victor',          'role' => 'Deputy Secretary General'],
    ['name' => 'Isah Abdullahi',         'role' => 'National Treasurer'],
    ['name' => 'Fasasi Jide Mutiu',      'role' => 'Deputy National Treasurer'],
    ['name' => 'Gandi Tijjani Ibrahim',  'role' => 'Public Relations Officer'],
    ['name' => 'Daniel Zecharia',        'role' => 'Deputy Public Relations Officer'],
];

const FOUNDERS = [
    'Ogunjobi O. Temitope', 'Akubo Ben', 'Suleiman Musa', 'Banki Jonathan', 'Isa Ngoba', 'the late Itaketo Ubong',
];

// Sectors our members serve in.
const SECTORS = [
    'Aviation', 'Agriculture', 'Marine & Ports', 'Oil & Gas', 'Telecommunications', 'Defence',
    'Water Resources', 'Research & Academia', 'Disaster Management', 'Renewable Energy', 'Sports', 'Media & Broadcast',
];

// Affiliations shown on the site.
const AFFILIATIONS = [
    ['name' => 'Nigerian Meteorological Agency (NiMet)', 'url' => 'https://nimet.gov.ng', 'logo' => 'nimet.png',
     'text' => 'The federal agency that advises government on meteorology and issues the weather and climate forecasts Nigeria depends on.'],
    ['name' => 'Nigerian Air Force', 'url' => 'https://airforce.mil.ng', 'logo' => 'nigerian-air-force.png',
     'text' => 'The air branch of the Nigerian Armed Forces, where many AMPON members deliver operational weather support.'],
    ['name' => 'American Meteorological Society', 'url' => 'https://www.ametsoc.org', 'logo' => 'ams.jpg',
     'text' => 'The premier scientific and professional society for the atmospheric, oceanic and hydrologic sciences.'],
    ['name' => 'Nigerian Air Traffic Controllers’ Association', 'url' => 'https://natcanigeria.org', 'logo' => 'natca.png',
     'text' => 'The professional body of Nigeria’s air traffic controllers — our closest partners in aviation safety.'],
];

// Primary navigation. 'children' render as dropdowns.
const NAV = [
    ['label' => 'About', 'href' => '/about', 'children' => [
        ['label' => 'Who we are',   'href' => '/about'],
        ['label' => 'Our history',  'href' => '/about#history'],
        ['label' => 'Leadership',   'href' => '/about#leadership'],
        ['label' => 'Constitution', 'href' => '/constitution'],
    ]],
    ['label' => 'Climate Action', 'href' => '/climate-action'],
    ['label' => 'Programmes',     'href' => '/programmes'],
    ['label' => 'Membership', 'href' => '/membership', 'children' => [
        ['label' => 'Why join AMPON',          'href' => '/membership'],
        ['label' => 'Apply for membership',    'href' => '/portal/register'],
        ['label' => 'Member sign in',          'href' => '/portal/login'],
        ['label' => 'Verify a certificate',    'href' => '/verify'],
    ]],
    ['label' => 'News',    'href' => '/news'],
    ['label' => 'Events',  'href' => '/events'],
    ['label' => 'Contact', 'href' => '/contact'],
];
