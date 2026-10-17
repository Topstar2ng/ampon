<?php
/**
 * Handles every website form (contact, partner, donation, newsletter).
 * Responds with JSON for fetch() requests, otherwise redirects back to the form.
 */
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

const FORMS = [
    'contact' => [
        'subject'  => 'Website enquiry',
        'redirect' => '/contact',
        'fields'   => ['name' => 1, 'email' => 1, 'topic' => 0, 'subject' => 1, 'message' => 1],
    ],
    'partner' => [
        'subject'  => 'Partnership enquiry',
        'redirect' => '/partner#enquire',
        'fields'   => ['organisation' => 1, 'name' => 1, 'email' => 1, 'phone' => 0, 'interest' => 1, 'budget' => 0, 'message' => 1],
    ],
    'donation' => [
        'subject'  => 'Donation notification',
        'redirect' => '/donate#give',
        'fields'   => ['name' => 1, 'email' => 1, 'phone' => 0, 'amount' => 1, 'purpose' => 0, 'message' => 0],
    ],
    'newsletter' => [
        'subject'  => 'Newsletter subscription',
        'redirect' => '/',
        'fields'   => ['email' => 1],
    ],
];

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $message, string $form = '', string $redirect = '/'): never
{
    global $wantsJson;
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($ok ? 200 : 422);
        echo json_encode(['ok' => $ok, 'message' => $message]);
        exit;
    }
    [$path, $hash] = array_pad(explode('#', $redirect, 2), 2, '');
    $sep = str_contains($path, '?') ? '&' : '?';
    header('Location: ' . $path . $sep . http_build_query(['form' => $form, 'status' => $ok ? 'sent' : 'error']) . ($hash ? "#$hash" : ''), true, 303);
    exit;
}

function clean(string $v, int $max): string
{
    $v = trim(str_replace("\0", '', $v));
    return mb_substr($v, 0, $max);
}

function one_line(string $v): string
{
    return trim(preg_replace('/[\r\n\t]+/', ' ', $v));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST', true, 405);
    exit('Method not allowed');
}

$formName = (string)($_POST['form'] ?? '');
$form     = FORMS[$formName] ?? null;
if (!$form) {
    respond(false, 'Unknown form.');
}
// Newsletter lives in the footer of every page: return visitors to the page they were on.
if ($formName === 'newsletter') {
    $ref = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''));
    if (($ref['host'] ?? '') === parse_url(BASE_URL, PHP_URL_HOST) && !empty($ref['path'])) {
        $form['redirect'] = $ref['path'];
    }
}
$fail = fn(string $msg) => respond(false, $msg, $formName, $form['redirect']);

// Bots fill the hidden field; pretend success so they move on.
if (!empty($_POST['website'])) {
    respond(true, 'Thank you — your message has been received.', $formName, $form['redirect']);
}

// Signed token: must be ours, older than 3 seconds and younger than 2 days.
[$ts, $sig] = array_pad(explode('.', (string)($_POST['token'] ?? ''), 2), 2, '');
$age = time() - (int)$ts;
if (!ctype_digit($ts) || !hash_equals(hash_hmac('sha256', $formName . '|' . $ts, form_secret()), $sig) || $age < 3 || $age > 172800) {
    $fail('Your session expired. Please refresh the page and try again.');
}

// Rate limit: 6 submissions per IP per 10 minutes.
// Behind Cloudflare, REMOTE_ADDR is the proxy; use the visitor's address it forwards.
$ip = (string)filter_var($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '', FILTER_VALIDATE_IP) ?: ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
if (ensure_data_dir()) {
    $rlFile = DATA_DIR . '/ratelimit.json';
    $fh = fopen($rlFile, 'c+');
    if ($fh && flock($fh, LOCK_EX)) {
        $data = json_decode(stream_get_contents($fh) ?: '{}', true) ?: [];
        $now  = time();
        foreach ($data as $k => $times) {
            $data[$k] = array_values(array_filter($times, fn($t) => $t > $now - 600));
            if (!$data[$k]) unset($data[$k]);
        }
        $key = hash('sha256', $ip);
        if (count($data[$key] ?? []) >= 6) {
            flock($fh, LOCK_UN);
            fclose($fh);
            $fail('Too many submissions. Please wait a few minutes and try again.');
        }
        $data[$key][] = $now;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data));
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

// Validate fields.
$values = [];
foreach ($form['fields'] as $field => $required) {
    $max   = $field === 'message' ? 5000 : 200;
    $value = clean((string)($_POST[$field] ?? ''), $max);
    if ($field !== 'message') {
        $value = one_line($value);
    }
    if ($required && $value === '') {
        $fail('Please complete all required fields.');
    }
    $values[$field] = $value;
}
if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
    $fail('Please enter a valid email address.');
}

// Always keep a copy outside the web root, so nothing is lost if mail fails.
$record = ['time' => date('c'), 'form' => $formName, 'ip' => $ip, 'host' => BASE_URL] + $values;
if (ensure_data_dir()) {
    @file_put_contents(DATA_DIR . '/submissions.jsonl', json_encode($record, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    if ($formName === 'newsletter') {
        @file_put_contents(DATA_DIR . '/newsletter.csv', date('c') . ',' . $values['email'] . "\n", FILE_APPEND | LOCK_EX);
    }
}

// E-mail the secretariat.
$subjectLine = '[AMPON website] ' . $form['subject'];
if (!empty($values['organisation'])) {
    $subjectLine .= ' — ' . $values['organisation'];
} elseif (!empty($values['name'])) {
    $subjectLine .= ' — ' . $values['name'];
}
$body = $form['subject'] . " received from " . BASE_URL . "\n\n";
foreach ($values as $k => $v) {
    if ($k === 'message') continue;
    $body .= str_pad(ucfirst($k) . ':', 14) . ($v !== '' ? $v : '—') . "\n";
}
if (isset($values['message'])) {
    $body .= "\nMessage:\n" . ($values['message'] !== '' ? $values['message'] : '—') . "\n";
}
$body .= "\n--\nSent " . date('j M Y, H:i T') . " · IP " . $ip . "\n";

$replyName = one_line(preg_replace('/[<>"]/', '', $values['name'] ?? ''));
$headers = [
    'From: AMPON Website <' . MAIL_FROM . '>',
    'Reply-To: ' . ($replyName ? mb_encode_mimeheader($replyName, 'UTF-8') . ' ' : '') . '<' . $values['email'] . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: AMPON-website',
];

$sent = IS_LOCAL
    ? true
    : @mail(MAIL_TO, mb_encode_mimeheader($subjectLine, 'UTF-8'), $body, implode("\r\n", $headers), '-f' . MAIL_FROM);

if (!$sent) {
    // The submission is saved; tell the visitor it was received but offer the direct address too.
    respond(true, 'Thank you — your message has been received. If it is urgent, please also e-mail ' . ORG['emails'][0] . '.', $formName, $form['redirect']);
}

$thanks = [
    'contact'    => 'Thank you — your message has been sent. We will reply by email shortly.',
    'partner'    => 'Thank you for your interest in partnering with AMPON. The secretariat will be in touch soon.',
    'donation'   => 'Thank you for your generosity! We will confirm receipt of your gift by email.',
    'newsletter' => 'You’re subscribed. Welcome to the AMPON briefing!',
];
respond(true, $thanks[$formName], $formName, $form['redirect']);
