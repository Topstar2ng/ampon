<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/photos.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/analytics.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/members.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/certificates.php';
require_once __DIR__ . '/elections.php';
require_once __DIR__ . '/community.php';
require_once __DIR__ . '/newsletter.php';

/** HTML-escape. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Absolute URL for a site path. */
function abs_url(string $path = '/'): string
{
    return str_starts_with($path, 'http') ? $path : BASE_URL . $path;
}

function asset(string $path): string
{
    return '/assets/' . ltrim($path, '/') . '?v=' . ASSET_VERSION;
}

function tel(string $phone): string
{
    return 'tel:' . preg_replace('/[^\d+]/', '', $phone);
}

/** Current request path without query string or trailing slash. */
function current_path(): string
{
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $p = preg_replace('/\.php$/', '', $p);
    $p = $p === '/index' ? '/' : $p;
    return $p === '/' ? '/' : rtrim($p, '/');
}

function is_active(string $href): bool
{
    $path = parse_url($href, PHP_URL_PATH) ?: '/';
    return !str_starts_with($href, 'http') && $path === current_path();
}

/**
 * Responsive photo. $name is a key in PHOTOS; sizes describes rendered width.
 * Options: sizes, class, eager (bool), alt overrides.
 */
function photo(string $name, string $alt, array $o = []): string
{
    $p = PHOTOS[$name] ?? null;
    if (!$p) {
        return '';
    }
    $h      = (int)round(1600 * $p['ratio']);
    $sizes  = $o['sizes'] ?? '100vw';
    $eager  = !empty($o['eager']);
    $class  = isset($o['class']) ? ' class="' . e($o['class']) . '"' : '';
    $src    = "/assets/img/photos/{$name}";
    return sprintf(
        '<img%s src="%s-1600.webp" srcset="%s-800.webp 800w, %s-1600.webp 1600w" sizes="%s" width="1600" height="%d" alt="%s" %s decoding="async">',
        $class, $src, $src, $src, e($sizes), $h, e($alt),
        $eager ? 'fetchpriority="high"' : 'loading="lazy"'
    );
}

/** Inline SVG icon (24×24 stroke icons). */
function icon(string $name, string $class = 'icon'): string
{
    static $paths = [
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'menu'        => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close'       => '<path d="M18 6 6 18M6 6l12 12"/>',
        'cloud-rain'  => '<path d="M4 14.9A7 7 0 1 1 15.7 8h1.8a4.5 4.5 0 0 1 2.5 8.2"/><path d="M16 14v6M8 14v6M12 16v6"/>',
        'leaf'        => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
        'shield'      => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'megaphone'   => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'cap'         => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'users'       => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'handshake'   => '<path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/>',
        'globe'       => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20M2 12h20"/>',
        'award'       => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
        'heart'       => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'phone'       => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'        => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'pin'         => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'calendar'    => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'trend'       => '<path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/>',
        'sprout'      => '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
        'droplets'    => '<path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"/><path d="M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97"/>',
        'thermometer' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>',
        'wind'        => '<path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>',
        'waves'       => '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/>',
        'plane'       => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
        'check'       => '<path d="M20 6 9 17l-5-5"/>',
        'copy'        => '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
        'file'        => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4M10 9H8M16 13H8M16 17H8"/>',
        'building'    => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        'broadcast'   => '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
        'external'    => '<path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'bulb'        => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5M9 18h6M10 22h4"/>',
        'target'      => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'scale'       => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1ZM2 16l3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10M12 3v18M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
        'clock'       => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'send'        => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
        'zap'         => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
        'bell'        => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'database'    => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>',
        'eye'         => '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>',
        'book'        => '<path d="M12 7v14M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>',
        'login'       => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
    ];
    static $brands = [
        'facebook' => '<path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/>',
        'x'        => '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>',
    ];
    if (isset($brands[$name])) {
        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' . $brands[$name] . '</svg>';
    }
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Initials for leadership avatars. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\s]/u', '', $name)));
    return strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr(end($parts) ?: '', 0, 1));
}

// ---------------------------------------------------------------- Forms

/** Secret used to sign form tokens; generated once and kept outside the web root. */
function form_secret(): string
{
    $file = DATA_DIR . '/secret.key';
    if (is_readable($file)) {
        return trim((string)file_get_contents($file));
    }
    $key = bin2hex(random_bytes(32));
    if (ensure_data_dir()) {
        @file_put_contents($file, $key, LOCK_EX);
        @chmod($file, 0600);
        return $key;
    }
    return hash('sha256', __DIR__ . php_uname());
}

function ensure_data_dir(): bool
{
    return is_dir(DATA_DIR) || @mkdir(DATA_DIR, 0700, true);
}

/** Stateless signed token: proves the form was rendered by us and how long ago. */
function form_token(string $form): string
{
    $t = (string)time();
    return $t . '.' . hash_hmac('sha256', $form . '|' . $t, form_secret());
}

/** Hidden anti-spam fields for every form. */
function form_guard(string $form): string
{
    return '<input type="hidden" name="form" value="' . e($form) . '">'
        . '<input type="hidden" name="token" value="' . e(form_token($form)) . '">'
        . '<div class="hp" aria-hidden="true"><label>Leave this empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

/** Checks the signed token and honeypot from form_guard(): rendered by us, 3 s – 2 days ago. */
function form_token_valid(string $form): bool
{
    if (!empty($_POST['website'])) return false;
    [$ts, $sig] = array_pad(explode('.', (string)($_POST['token'] ?? ''), 2), 2, '');
    $age = time() - (int)$ts;
    return ctype_digit($ts) && hash_equals(hash_hmac('sha256', $form . '|' . $ts, form_secret()), $sig) && $age >= 3 && $age <= 172800;
}

/** "Prove you are human" sum (as on the old portal). The numbers travel signed, so they can't be swapped. */
function human_check_field(string $form): string
{
    [$a, $b] = [random_int(2, 9), random_int(1, 9)];
    $q = "$a|$b|" . hash_hmac('sha256', "$form|$a|$b", form_secret());
    return '<div class="field human-check"><label for="hc-' . e($form) . '">Prove you are human: what is ' . $a . ' + ' . $b . '?</label>'
        . '<input id="hc-' . e($form) . '" name="human_answer" inputmode="numeric" autocomplete="off" required maxlength="3" style="max-width:120px">'
        . '<input type="hidden" name="human_q" value="' . e($q) . '"></div>';
}

function human_check_valid(string $form): bool
{
    [$a, $b, $sig] = array_pad(explode('|', (string)($_POST['human_q'] ?? ''), 3), 3, '');
    return ctype_digit($a) && ctype_digit($b) && hash_equals(hash_hmac('sha256', "$form|$a|$b", form_secret()), $sig)
        && trim((string)($_POST['human_answer'] ?? '')) === (string)((int)$a + (int)$b);
}

/** True when name-type fields look like bot spam: links, markup, money or casino/crypto bait, or absurd length. */
function looks_like_spam(string ...$fields): bool
{
    foreach ($fields as $f) {
        if ($f === '') continue;
        if (mb_strlen($f) > 80 || preg_match('~https?:|www\.|\.(ru|xyz|top|store|click|info)\b|[<>$]|\b(bitcoin|crypto|casino|bonus|earnings|viagra|loan)\b~i', $f)) return true;
    }
    return false;
}

/** Status banner for a form after a non-JS submit (redirected back with ?status=). */
function form_status(string $form): string
{
    if (($_GET['form'] ?? '') !== $form || empty($_GET['status'])) {
        return '<div class="form-status" role="status" aria-live="polite" hidden></div>';
    }
    $ok  = $_GET['status'] === 'sent';
    $msg = $ok ? 'Thank you — your message has been received. We will be in touch shortly.'
               : 'Sorry, we could not send your message. Please check the form and try again, or e-mail us directly.';
    return '<div class="form-status ' . ($ok ? 'is-ok' : 'is-error') . '" role="status" aria-live="polite">' . e($msg) . '</div>';
}

// ---------------------------------------------------------------- Partials

/** Sub-page hero: photo background, eyebrow, H1, lead and breadcrumbs (from $page['crumbs']). */
function page_hero(array $o): string
{
    global $page;
    $crumbs = '<nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li>';
    $n = count($page['crumbs'] ?? []);
    $i = 0;
    foreach ($page['crumbs'] ?? [] as $label => $path) {
        $crumbs .= ++$i === $n ? '<li aria-current="page">' . e($label) . '</li>' : '<li><a href="' . e($path) . '">' . e($label) . '</a></li>';
    }
    $crumbs .= '</ol></nav>';
    $actions = $o['actions'] ?? '';
    return '<section class="page-hero">'
        . '<div class="page-hero__media">' . photo($o['photo'], '', ['eager' => true, 'sizes' => '100vw']) . '</div>'
        . '<div class="container page-hero__inner">' . $crumbs
        . '<p class="eyebrow eyebrow--light">' . e($o['eyebrow']) . '</p>'
        . '<h1 class="page-hero__title">' . $o['title'] . '</h1>'
        . '<p class="page-hero__lead">' . e($o['lead']) . '</p>'
        . ($actions ? '<div class="btn-row">' . $actions . '</div>' : '')
        . '</div></section>';
}

/** Closing call-to-action band used across pages. */
function cta_band(string $title, string $text, array $primary, ?array $secondary = null): string
{
    $html = '<section class="cta-band"><div class="container cta-band__inner reveal">'
        . '<div><h2 class="cta-band__title">' . $title . '</h2><p>' . e($text) . '</p></div><div class="btn-row">'
        . '<a class="btn btn--amber btn--lg" href="' . e($primary[1]) . '">' . e($primary[0]) . icon('arrow-right', 'icon icon--sm') . '</a>';
    if ($secondary) {
        $html .= '<a class="btn btn--outline-light btn--lg" href="' . e($secondary[1]) . '">' . e($secondary[0]) . '</a>';
    }
    return $html . '</div></div></section>';
}
