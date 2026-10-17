<?php
/**
 * Handles the public website forms (contact, partner, donation notice, newsletter).
 * Saves to the database (Admin → Inbox / Payments / Newsletter), notifies the secretariat,
 * acknowledges the sender, and keeps a backup log outside the web root.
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

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST', true, 405);
    exit('Method not allowed');
}

$formName = (string)($_POST['form'] ?? '');
$form     = FORMS[$formName] ?? null;
if (!$form) respond(false, 'Unknown form.');

// The newsletter form is in every footer: send visitors back to the page they were on.
if ($formName === 'newsletter') {
    $ref = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''));
    if (($ref['host'] ?? '') === parse_url(BASE_URL, PHP_URL_HOST) && !empty($ref['path'])) $form['redirect'] = $ref['path'];
}
$fail = fn(string $msg) => respond(false, $msg, $formName, $form['redirect']);

// Bots fill the hidden field; pretend success so they move on.
if (!empty($_POST['website'])) respond(true, 'Thank you — your message has been received.', $formName, $form['redirect']);
if (!form_token_valid($formName)) $fail('Your session expired. Please refresh the page and try again.');
if (rateLimited('form_' . $formName, 6, 10)) $fail('Too many submissions. Please wait a few minutes and try again.');

$values = [];
foreach ($form['fields'] as $field => $required) {
    $v = mb_substr(trim(str_replace("\0", '', (string)($_POST[$field] ?? ''))), 0, $field === 'message' ? 5000 : 200);
    if ($field !== 'message') $v = trim(preg_replace('/[\r\n\t]+/', ' ', $v));
    if ($required && $v === '') $fail('Please complete all required fields.');
    $values[$field] = $v;
}
if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $fail('Please enter a valid email address.');
$ip = clientIp();

// Backup copy outside the web root.
if (ensure_data_dir()) {
    @file_put_contents(DATA_DIR . '/submissions.jsonl', json_encode(['time' => date('c'), 'form' => $formName, 'ip' => $ip] + $values, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}

// ---------------------------------------------------------------- Newsletter
if ($formName === 'newsletter') {
    $r = dbReady() ? newsletterSubscribe($values['email'], '', 'footer') : 'error';
    if ($r === 'active') respond(true, 'You’re already subscribed — thank you!', $formName, $form['redirect']);
    if ($r === 'pending') respond(true, 'Almost done — check your inbox and click the link to confirm your subscription.', $formName, $form['redirect']);
    $fail('Sorry, we couldn’t subscribe you right now. Please try again later.');
}

// ---------------------------------------------------------------- Save
$msgId = 0;
if (dbReady()) {
    $msgId = (int)dbRun("INSERT INTO am_messages (form, name, email, phone, organisation, subject, topic, interest, budget, amount, purpose, message, ip_address) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)", [
        $formName, $values['name'] ?? null, $values['email'], ($values['phone'] ?? '') ?: null, $values['organisation'] ?? null, $values['subject'] ?? null,
        ($values['topic'] ?? '') ?: null, $values['interest'] ?? null, ($values['budget'] ?? '') ?: null, $values['amount'] ?? null, ($values['purpose'] ?? '') ?: null,
        ($values['message'] ?? '') ?: null, $ip ?: null,
    ]);
    if ($formName === 'donation') {
        $amount = (float)preg_replace('/[^\d.]/', '', $values['amount']);
        if ($amount > 0) {
            createPayment(['type' => 'donation', 'name' => $values['name'], 'email' => $values['email'], 'phone' => $values['phone'] ?: null, 'amount' => $amount,
                'purpose' => $values['purpose'] ?: null, 'method' => 'bank_transfer', 'status' => 'pledged', 'message' => $values['message'] ?: null]);
        }
    }
    logActivity('public', null, $values['name'] ?? $values['email'], 'form.' . $formName, 'message', $msgId ?: null);
}

// ---------------------------------------------------------------- Notify
$rows = '';
foreach ($values as $k => $v) {
    if ($k === 'message' || $v === '') continue;
    $rows .= '<tr><td style="padding:3px 16px 3px 0;color:#627280">' . e(ucfirst($k)) . '</td><td><strong>' . e($v) . '</strong></td></tr>';
}
$body = '<table style="font-size:14px">' . $rows . '</table>' . (!empty($values['message']) ? '<p style="margin-top:16px">' . nl2br(e($values['message'])) . '</p>' : '');
$sent = notifyAdmin($form['subject'] . (!empty($values['organisation']) ? ' — ' . $values['organisation'] : (!empty($values['name']) ? ' — ' . $values['name'] : '')),
    $body, $msgId ? 'Open in the inbox' : '', $msgId ? url('/admin/inbox.php?id=' . $msgId) : '', $values['email']);

// Acknowledge the sender.
$ack = [
    'contact'  => ['We’ve received your message', '<p>Thank you for contacting the Association of Meteorological Professionals of Nigeria. Our secretariat will reply as soon as possible.</p>'],
    'partner'  => ['Thank you for your interest in partnering with AMPON', '<p>We’ve received your partnership enquiry and the secretariat will be in touch to discuss options and next steps.</p>'],
    'donation' => ['Thank you for your generosity', '<p>Thank you for letting us know about your gift. We will confirm by email as soon as it reaches our account.</p><p>Bank: <strong>' . e(org('bank')) . '</strong><br>Account name: <strong>' . e(org('bank_name')) . '</strong><br>Account number: <strong>' . e(org('bank_no')) . '</strong></p>'],
];
sendHtmlMail($values['email'], $ack[$formName][0], emailLayout(e($ack[$formName][0]), $ack[$formName][1]), org('email'));

if (!$sent && !$msgId) {
    respond(true, 'Thank you — your message has been received. If it is urgent, please also e-mail ' . org('email') . '.', $formName, $form['redirect']);
}
$thanks = [
    'contact'  => 'Thank you — your message has been sent. We will reply by email shortly.',
    'partner'  => 'Thank you for your interest in partnering with AMPON. The secretariat will be in touch soon.',
    'donation' => 'Thank you for your generosity! We will confirm receipt of your gift by email.',
];
respond(true, $thanks[$formName], $formName, $form['redirect']);
