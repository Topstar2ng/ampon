<?php
/**
 * Shared backend helpers: sessions, CSRF, rate limits, uploads, HTML cleaning,
 * email, activity log. Adapted from the Techdavez CMS.
 */
declare(strict_types=1);

function h(?string $s): string { return e($s); }

/** Visitor IP. Cloudflare sits in front of the site, so prefer its header. */
function clientIp(): string
{
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

function url(string $path = '/'): string { return abs_url($path); }

function redirect(string $to, int $code = 302): void
{
    header('Location: ' . $to, true, $code);
    exit;
}

function jsonReply(bool $ok, string $message, array $extra = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'success' => $ok, 'message' => $message] + $extra);
    exit;
}

function slugify(string $text): string
{
    $text = strtolower(trim(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    return trim(preg_replace('/[\s-]+/', '-', $text), '-') ?: 'item';
}

/** Slug unique within $table (excluding row $id). */
function uniqueSlug(string $table, string $text, int $id = 0): string
{
    $base = mb_substr(slugify($text), 0, 180);
    $slug = $base;
    for ($i = 2; dbValue("SELECT COUNT(*) FROM $table WHERE slug = ? AND id <> ?", [$slug, $id]); $i++) $slug = "$base-$i";
    return $slug;
}

function money(float|int|string|null $amount): string { return '₦' . number_format((float)$amount, 2); }
function niceDate(?string $date, string $format = 'j M Y'): string { return $date ? date($format, strtotime($date)) : '—'; }

function excerptOf(string $html, int $chars = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
    return mb_strlen($t) > $chars ? rtrim(mb_substr($t, 0, $chars - 1)) . '…' : $t;
}

function readingMinutes(string $html): int { return max(1, (int)round(str_word_count(strip_tags($html)) / 220)); }

function lines(string $text): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)))); }

// ---------------------------------------------------------------- Sessions & CSRF

function startSecureSession(): void
{
    if (session_status() !== PHP_SESSION_NONE) return;
    session_name('AMPONSESS');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !IS_LOCAL, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function csrfValid(?string $token = null): bool
{
    startSecureSession();
    $token ??= $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/** One-time message shown on the next page. */
function flash(string $type, string $message): void
{
    startSecureSession();
    $_SESSION['flash'][] = [$type, $message];
}

function takeFlash(): array
{
    startSecureSession();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------------------------------------------------------------- Abuse protection

/** Records an action; returns true when this IP has done it more than $max times in $minutes. */
function rateLimited(string $action, int $max, int $minutes): bool
{
    if (!dbReady()) return false;
    $ip = clientIp();
    $count = (int)dbValue("SELECT COUNT(*) FROM am_rate_limits WHERE action = ? AND ip_address = ? AND created_at > NOW() - INTERVAL ? MINUTE", [$action, $ip, $minutes]);
    if ($count >= $max) return true;
    dbRun("INSERT INTO am_rate_limits (action, ip_address) VALUES (?, ?)", [$action, $ip]);
    if (random_int(1, 50) === 1) dbRun("DELETE FROM am_rate_limits WHERE created_at < NOW() - INTERVAL 2 DAY");
    return false;
}

/** 5 failures per IP or 10 per account in 15 minutes locks further attempts. */
function loginLocked(string $scope, string $email): bool
{
    $row = dbOne("SELECT SUM(ip_address = ?) AS by_ip, SUM(email = ?) AS by_email FROM am_login_attempts WHERE scope = ? AND created_at > NOW() - INTERVAL 15 MINUTE",
                 [clientIp(), strtolower($email), $scope]);
    return (int)($row['by_ip'] ?? 0) >= 5 || (int)($row['by_email'] ?? 0) >= 10;
}

function recordFailedLogin(string $scope, string $email): void
{
    dbRun("INSERT INTO am_login_attempts (scope, email, ip_address) VALUES (?, ?, ?)", [$scope, strtolower($email), clientIp()]);
    dbRun("DELETE FROM am_login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY");
}

function clearFailedLogins(string $scope, string $email): void
{
    dbRun("DELETE FROM am_login_attempts WHERE scope = ? AND (email = ? OR ip_address = ?)", [$scope, strtolower($email), clientIp()]);
}

// ---------------------------------------------------------------- Uploads

/** Public images (news, events, leaders, logos) under /uploads/{subdir}. Content-checked. */
function uploadImage(array $file, string $subdir, int $maxBytes = 5242880): array
{
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return ['error' => 'The image did not upload. Please try again.'];
    if ($file['size'] > $maxBytes) return ['error' => 'Image too large (max ' . round($maxBytes / 1048576) . 'MB).'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime]) || @getimagesize($file['tmp_name']) === false) return ['error' => 'Please upload a JPG, PNG, GIF or WebP image.'];
    $dir = dirname(__DIR__) . '/uploads/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) return ['error' => 'Could not save the image.'];
    return ['path' => "/uploads/$subdir/$name"];
}

/** Private member files (passport photos, ID documents) stored outside the web root. */
function uploadPrivate(array $file, string $subdir, array $allow = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'], int $maxBytes = 4194304): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return ['error' => 'The file did not upload. Please try again.'];
    if ($file['size'] > $maxBytes) return ['error' => 'File too large (max ' . round($maxBytes / 1048576) . 'MB).'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allow[$mime])) return ['error' => 'File type not allowed. Use ' . strtoupper(implode(', ', array_unique($allow))) . '.'];
    if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) return ['error' => 'That image could not be read.'];
    if ($mime === 'application/pdf' && file_get_contents($file['tmp_name'], false, null, 0, 5) !== '%PDF-') return ['error' => 'That PDF could not be read.'];
    $dir = DATA_DIR . '/private/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $name = date('Ymd') . '_' . bin2hex(random_bytes(12)) . '.' . $allow[$mime];
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) return ['error' => 'Could not save the file.'];
    return ['path' => "$subdir/$name"];
}

/** Streams a private file to an authorised viewer. */
function sendPrivateFile(?string $rel): void
{
    $path = $rel ? realpath(DATA_DIR . '/private/' . $rel) : false;
    $root = realpath(DATA_DIR . '/private');
    if (!$path || !$root || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
        http_response_code(404);
        exit('Not found');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=600');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="' . basename($path) . '"');
    readfile($path);
    exit;
}

// ---------------------------------------------------------------- Rich text

/** Allow-list HTML cleaner for admin-written content. */
function cleanHtml(?string $html): string
{
    $html = (string)$html;
    if (trim($html) === '') return '';
    $allowed = ['p','br','strong','b','em','i','u','s','a','ul','ol','li','h2','h3','h4','blockquote','pre','code','img','figure','figcaption','table','thead','tbody','tr','th','td','hr','span','div','sup','sub'];
    $attrs   = ['a' => ['href','title','target','rel'], 'img' => ['src','alt','title','width','height','loading'], 'td' => ['colspan','rowspan'], 'th' => ['colspan','rowspan'], '*' => ['class']];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('__root');
    if (!$root) return '';
    $walk = function (DOMNode $node) use (&$walk, $allowed, $attrs) {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment) { $node->removeChild($child); continue; }
            if (!($child instanceof DOMElement)) continue;
            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script','style','iframe','object','embed','form','input','button','textarea','select','link','meta'], true)) { $node->removeChild($child); continue; }
            $walk($child);
            if (!in_array($tag, $allowed, true)) {
                while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $ok = in_array($name, $attrs[$tag] ?? [], true) || in_array($name, $attrs['*'], true);
                if ($ok && in_array($name, ['href', 'src'], true)) $ok = preg_match('#^(https?://|/|\#|mailto:|tel:)#i', trim($attr->value)) === 1;
                if (!$ok) $child->removeAttribute($attr->name);
            }
            if ($tag === 'a' && $child->getAttribute('target') === '_blank') $child->setAttribute('rel', 'noopener noreferrer');
            if ($tag === 'img' && !$child->hasAttribute('loading')) $child->setAttribute('loading', 'lazy');
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $n) $out .= $doc->saveHTML($n);
    return $out;
}

// ---------------------------------------------------------------- Email

function emailLayout(string $title, string $bodyHtml, string $buttonText = '', string $buttonUrl = '', string $footerNote = ''): string
{
    $btn = $buttonText && $buttonUrl
        ? '<p style="margin:28px 0;text-align:center"><a href="' . e($buttonUrl) . '" style="background:#F5A524;color:#061A2A;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700;display:inline-block">' . e($buttonText) . '</a></p>'
        : '';
    $note = $footerNote ?: 'You are receiving this email because of your interaction with AMPON.';
    return '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#F1F8F3;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0F1E2B">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden">
<tr><td style="background:#0B2A3F;padding:20px 30px">
  <img src="' . e(SITE_URL) . '/assets/img/brand/icon-192.png" width="36" height="36" alt="" style="vertical-align:middle;border:0">
  <span style="color:#ffffff;font-weight:700;letter-spacing:.06em;font-size:17px;vertical-align:middle;margin-left:10px">AMPON</span>
</td></tr>
<tr><td style="padding:32px 30px 8px">
  <h1 style="margin:0 0 18px;font-size:22px;line-height:1.3;color:#0F1E2B">' . $title . '</h1>
  <div style="font-size:15px;line-height:1.7;color:#3A4A57">' . $bodyHtml . '</div>' . $btn . '
</td></tr>
<tr><td style="padding:20px 30px 28px;border-top:1px solid #DFE6EA;font-size:12px;line-height:1.6;color:#627280">
  ' . e(ORG['name']) . '<br>' . e(getSetting('org_address', ORG['address']['street'])) . ' · ' . e(getSetting('org_email', ORG['emails'][0])) . '<br>' . $note . '
</td></tr></table></td></tr></table></body></html>';
}

function siteMailer(): ?SMTPMailer
{
    static $mailer = false;
    if ($mailer !== false) return $mailer;
    $host = getSetting('smtp_host');
    if ($host === '') return $mailer = null;
    require_once dirname(__DIR__) . '/lib/SMTPMailer.php';
    return $mailer = new SMTPMailer($host, (int)getSetting('smtp_port', '465'), getSetting('smtp_user'), getSetting('smtp_pass'), getSetting('smtp_secure', 'ssl'));
}

/** Sends HTML mail from our own address (SMTP when configured, else mail()). Logged in am_email_log. */
function sendHtmlMail(string $to, string $subject, string $html, string $replyTo = '', array $extraHeaders = []): bool
{
    $clean = fn($v) => trim(str_replace(["\r", "\n"], ' ', (string)$v));
    $to = $clean($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $headers = $extraHeaders;
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: <' . $replyTo . '>';
    $error = '';
    $mailer = siteMailer();
    if ($mailer) {
        $ok = $mailer->send(MAIL_FROM, MAIL_FROM_NAME, $to, $clean($subject), $html, $headers);
        if (!$ok) $error = $mailer->lastError;
    } else {
        // Base64 in 76-character lines: the server's mail system rejects any line over 4096 characters,
        // which long newsletters (HTML on one line) easily exceed.
        $all = array_merge(['MIME-Version: 1.0', 'Content-Type: text/html; charset=UTF-8', 'Content-Transfer-Encoding: base64', 'From: =?UTF-8?B?' . base64_encode(MAIL_FROM_NAME) . '?= <' . MAIL_FROM . '>'], $headers);
        $ok = @mail($to, '=?UTF-8?B?' . base64_encode($clean($subject)) . '?=', rtrim(chunk_split(base64_encode($html), 76, "\r\n")), implode("\r\n", $all), '-f' . MAIL_BOUNCE);
        if (!$ok) $error = 'mail() returned false';
    }
    if (dbReady()) dbRun("INSERT INTO am_email_log (to_email, subject, status, error) VALUES (?, ?, ?, ?)", [$to, mb_substr($clean($subject), 0, 250), $ok ? 'sent' : 'failed', $error ?: null]);
    return $ok;
}

/**
 * How many bulk emails (newsletters, message copies) may go out right now. The host allows about
 * 200 emails per hour per domain and silently drops the rest, so bulk mail stops at Settings →
 * mail_hourly_limit (all mail in the last hour counts) and leaves the remainder for sign-in codes etc.
 */
function bulkMailAllowance(): int
{
    $limit = max(1, (int)getSetting('mail_hourly_limit', '150'));
    $used = (int)dbValue("SELECT COUNT(*) FROM am_email_log WHERE created_at > NOW() - INTERVAL 1 HOUR");
    return max(0, $limit - $used);
}

function notifyAdmin(string $subject, string $bodyHtml, string $buttonText = '', string $buttonUrl = '', string $replyTo = ''): bool
{
    $to = getSetting('notify_email', MAIL_TO);
    return sendHtmlMail($to, $subject, emailLayout(e($subject), $bodyHtml, $buttonText, $buttonUrl, 'Admin notification from ' . e(parse_url(SITE_URL, PHP_URL_HOST)) . '.'), $replyTo);
}

// ---------------------------------------------------------------- Activity log

function logActivity(string $actorType, ?int $actorId, string $actorName, string $action, ?string $entityType = null, ?int $entityId = null, string $details = ''): void
{
    if (!dbReady()) return;
    dbRun("INSERT INTO am_activity_log (actor_type, actor_id, actor_name, action, entity_type, entity_id, details, ip_address) VALUES (?,?,?,?,?,?,?,?)",
          [$actorType, $actorId, mb_substr($actorName, 0, 160), $action, $entityType, $entityId, mb_substr($details, 0, 500), clientIp()]);
}

function logAdmin(string $action, ?string $entityType = null, ?int $entityId = null, string $details = ''): void
{
    logActivity('admin', isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null, (string)($_SESSION['admin_name'] ?? 'Admin'), $action, $entityType, $entityId, $details);
}

function activityFor(string $entityType, int $entityId, int $limit = 50): array
{
    return dbAll("SELECT * FROM am_activity_log WHERE entity_type = ? AND entity_id = ? ORDER BY id DESC LIMIT " . $limit, [$entityType, $entityId]);
}
