<?php
/**
 * Privacy-friendly visitor analytics: page views, sources, devices and countries (adapted from the Techdavez CMS).
 */
declare(strict_types=1);

const BOT_PATTERNS = [
    'Googlebot' => 'googlebot|google-inspectiontool|googleother|apis-google|adsbot-google|mediapartners-google',
    'Bingbot' => 'bingbot|bingpreview|msnbot', 'Yandex' => 'yandex', 'Baidu' => 'baiduspider', 'DuckDuckGo' => 'duckduckbot',
    'Applebot' => 'applebot', 'AhrefsBot' => 'ahrefs', 'SemrushBot' => 'semrush', 'MJ12bot' => 'mj12bot', 'DotBot' => 'dotbot',
    'GPTBot' => 'gptbot|chatgpt-user|oai-searchbot', 'ClaudeBot' => 'claudebot|claude-web|anthropic', 'PerplexityBot' => 'perplexity',
    'Bytespider' => 'bytespider', 'Facebook' => 'facebookexternalhit|facebookcatalog|meta-externalagent', 'WhatsApp' => 'whatsapp',
    'Twitter' => 'twitterbot', 'LinkedIn' => 'linkedinbot', 'Telegram' => 'telegrambot', 'Slack' => 'slackbot', 'Discord' => 'discordbot',
    'Uptime monitor' => 'uptimerobot|pingdom|statuscake|site24x7|better ?uptime', 'Headless browser' => 'headlesschrome|phantomjs|puppeteer|playwright',
    'Script' => 'curl|wget|python-requests|python-urllib|go-http-client|okhttp|java/|libwww|httpclient|axios|node-fetch|scrapy',
];

function parseUserAgent(string $ua): array
{
    $l = strtolower($ua);
    $botName = null;
    foreach (BOT_PATTERNS as $name => $re) if (preg_match('#' . $re . '#i', $ua)) { $botName = $name; break; }
    if (!$botName && ($ua === '' || preg_match('/bot|crawl|spider|slurp|scan|fetch|preview|monitor/i', $ua))) $botName = 'Other bot';
    $os = 'Other';
    foreach (['Windows' => 'windows', 'iOS' => 'iphone|ipad|ipod', 'Android' => 'android', 'macOS' => 'mac os x|macintosh', 'ChromeOS' => 'cros', 'Linux' => 'linux'] as $n => $re) {
        if (preg_match('#' . $re . '#', $l)) { $os = $n; break; }
    }
    $browser = 'Other';
    foreach (['Edge' => 'edg/|edge/', 'Opera' => 'opr/|opera', 'Samsung Internet' => 'samsungbrowser', 'UC Browser' => 'ucbrowser', 'Firefox' => 'firefox|fxios', 'Chrome' => 'chrome|crios', 'Safari' => 'safari'] as $n => $re) {
        if (preg_match('#' . $re . '#', $l)) { $browser = $n; break; }
    }
    if ($botName) $device = 'bot';
    elseif (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $ua)) $device = 'tablet';
    elseif (preg_match('/mobi|iphone|ipod|android.*mobile|windows phone|opera mini/i', $ua)) $device = 'mobile';
    else $device = 'desktop';
    return ['is_bot' => $botName !== null, 'bot_name' => $botName, 'device' => $device, 'browser' => $browser, 'os' => $os];
}

function classifyReferrer(string $referrer, string $query): array
{
    parse_str($query, $q);
    $host = strtolower((string)parse_url($referrer, PHP_URL_HOST));
    $host = preg_replace('/^(www|m|l|lm)\./', '', $host);
    $own  = preg_replace('/^www\./', '', (string)parse_url(SITE_URL, PHP_URL_HOST));
    $out  = ['domain' => $host ?: null, 'type' => 'direct', 'utm_source' => $q['utm_source'] ?? null, 'utm_campaign' => $q['utm_campaign'] ?? null];
    if (!empty($q['utm_source']) || !empty($q['utm_medium'])) $out['type'] = 'campaign';
    elseif ($host === '') $out['type'] = 'direct';
    elseif ($host === $own || str_ends_with($host, '.' . $own)) $out['type'] = 'internal';
    elseif (preg_match('/(^|\.)(google|bing|yahoo|duckduckgo|yandex|baidu|ecosia|brave|startpage)\./', $host)) $out['type'] = 'search';
    elseif (preg_match('/(facebook|fb\.|instagram|t\.co$|twitter|x\.com|linkedin|lnkd|whatsapp|wa\.me|t\.me|telegram|youtube|tiktok|pinterest|reddit|threads)/', $host)) $out['type'] = 'social';
    else $out['type'] = 'referral';
    return $out;
}

/** Location from Cloudflare headers (country always; city/region if enabled in Cloudflare). */
function visitorLocation(): array
{
    $cc = strtoupper(substr((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''), 0, 2));
    if (!preg_match('/^[A-Z]{2}$/', $cc) || in_array($cc, ['XX', 'T1'], true)) $cc = null;
    $country = $cc && class_exists('Locale') ? (Locale::getDisplayRegion('-' . $cc, 'en') ?: $cc) : $cc;
    $clean = fn($v) => ($v = trim(urldecode((string)$v))) !== '' ? mb_substr($v, 0, 120) : null;
    return ['country_code' => $cc, 'country' => $country, 'region' => $clean($_SERVER['HTTP_CF_REGION'] ?? ''), 'city' => $clean($_SERVER['HTTP_CF_IPCITY'] ?? '')];
}

/** Records a public page view. Never breaks the page. */
function trackPageView(string $title): void
{
    if (!dbReady() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    try {
        $ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip  = clientIp();
        $dev = parseUserAgent($ua);
        $src = classifyReferrer($_SERVER['HTTP_REFERER'] ?? '', $_SERVER['QUERY_STRING'] ?? '');
        $loc = visitorLocation();
        dbRun("INSERT INTO am_analytics (page_url, page_title, ip_hash, ip_address, referrer, ua_short, is_bot, bot_name, country_code, country, region, city,
               device_type, browser, os, referrer_domain, source_type, utm_source, utm_campaign) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
            mb_substr(current_path(), 0, 500), mb_substr($title, 0, 200), hash('sha256', $ip . form_secret()), $ip ?: null,
            mb_substr($_SERVER['HTTP_REFERER'] ?? '', 0, 500), mb_substr($ua, 0, 150), (int)$dev['is_bot'], $dev['bot_name'],
            $loc['country_code'], $loc['country'], $loc['region'], $loc['city'], $dev['device'], $dev['browser'], $dev['os'],
            $src['domain'] ? mb_substr($src['domain'], 0, 190) : null, $src['type'],
            $src['utm_source'] ? mb_substr($src['utm_source'], 0, 80) : null, $src['utm_campaign'] ? mb_substr($src['utm_campaign'], 0, 120) : null,
        ]);
    } catch (Throwable) { /* never break the page */ }
}
