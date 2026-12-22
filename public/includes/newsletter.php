<?php
/**
 * Newsletter: double opt-in subscriptions, one-click unsubscribe and batched sending
 * to subscribers, approved members, or both.
 */
declare(strict_types=1);

const NEWSLETTER_AUDIENCES = [
    'subscribers' => 'Newsletter subscribers',
    'members'     => 'Approved members',
    'all'         => 'Subscribers and approved members',
];

/** Returns 'pending' (confirmation sent), 'active' (already subscribed) or 'error'. */
function newsletterSubscribe(string $email, string $name = '', string $source = 'website'): string
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return 'error';
    $sub = dbOne("SELECT * FROM am_subscribers WHERE email = ?", [$email]);
    if ($sub && $sub['status'] === 'active') return 'active';
    if ($sub) {
        $token = $sub['token'];
        dbRun("UPDATE am_subscribers SET status = 'pending', name = COALESCE(NULLIF(?, ''), name), source = ? WHERE id = ?", [$name, $source, (int)$sub['id']]);
    } else {
        $token = bin2hex(random_bytes(16));
        dbRun("INSERT INTO am_subscribers (email, name, status, token, source, ip_address) VALUES (?, ?, 'pending', ?, ?, ?)", [$email, $name ?: null, $token, $source, clientIp()]);
    }
    sendHtmlMail($email, 'Confirm your subscription — the AMPON briefing', emailLayout(
        'Please confirm your subscription',
        '<p>Thanks for signing up to the AMPON briefing — climate insight, programme news and partnership opportunities, a few times a year.</p>
         <p>Click the button below to confirm your email address. If you didn’t sign up, ignore this email and you won’t hear from us.</p>',
        'Confirm subscription', url('/newsletter/confirm/' . $token),
        'You received this because someone entered this address on ' . e(parse_url(SITE_URL, PHP_URL_HOST)) . '.'
    ));
    return 'pending';
}

function newsletterUnsubscribeUrl(string $token): string { return url('/newsletter/unsubscribe/' . $token); }

function newsletterHtml(array $nl, ?string $token): string
{
    $pre  = $nl['preheader'] ? '<div style="display:none;max-height:0;overflow:hidden">' . e($nl['preheader']) . '</div>' : '';
    $foot = $token
        ? 'You are receiving this because you subscribed to the AMPON briefing. <a href="' . e(newsletterUnsubscribeUrl($token)) . '" style="color:#627280">Unsubscribe</a>.'
        : 'You are receiving this as a member of the Association of Meteorological Professionals of Nigeria.';
    return emailLayout(e($nl['subject']), $pre . cleanHtml($nl['body']), '', '', $foot);
}

/** Queues recipients for a newsletter (idempotent) and marks it as sending. */
function newsletterQueue(int $id): int
{
    $nl = dbOne("SELECT * FROM am_newsletters WHERE id = ?", [$id]);
    if (!$nl) return 0;
    if (in_array($nl['audience'], ['subscribers', 'all'], true)) {
        dbRun("INSERT IGNORE INTO am_newsletter_deliveries (newsletter_id, email, token) SELECT ?, email, token FROM am_subscribers WHERE status = 'active'", [$id]);
    }
    if (in_array($nl['audience'], ['members', 'all'], true)) {
        dbRun("INSERT IGNORE INTO am_newsletter_deliveries (newsletter_id, email, token) SELECT ?, email, NULL FROM am_members WHERE status = 'approved'", [$id]);
    }
    $total = (int)dbValue("SELECT COUNT(*) FROM am_newsletter_deliveries WHERE newsletter_id = ?", [$id]);
    dbRun("UPDATE am_newsletters SET status = 'sending', recipients = ? WHERE id = ?", [$total, $id]);
    return $total;
}

/** Sends up to $batch queued deliveries. Called by the admin page and by cron. */
function newsletterSendBatch(int $id, int $batch = 40): array
{
    $nl = dbOne("SELECT * FROM am_newsletters WHERE id = ?", [$id]);
    if (!$nl || $nl['status'] !== 'sending') return ['sent' => 0, 'failed' => 0, 'remaining' => 0];
    // Subscribers who unsubscribed mid-send are skipped.
    dbRun("DELETE d FROM am_newsletter_deliveries d JOIN am_subscribers s ON s.token = d.token WHERE d.newsletter_id = ? AND d.status = 'queued' AND s.status <> 'active'", [$id]);
    $batch = min($batch, bulkMailAllowance());
    if ($batch < 1) {
        $remaining = (int)dbValue("SELECT COUNT(*) FROM am_newsletter_deliveries WHERE newsletter_id = ? AND status = 'queued'", [$id]);
        return ['sent' => 0, 'failed' => 0, 'remaining' => $remaining, 'paused' => $remaining > 0];
    }
    $rows = dbAll("SELECT email, token FROM am_newsletter_deliveries WHERE newsletter_id = ? AND status = 'queued' LIMIT " . $batch, [$id]);
    $sent = $failed = 0;
    foreach ($rows as $r) {
        $headers = $r['token'] ? ['List-Unsubscribe: <' . newsletterUnsubscribeUrl($r['token']) . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click'] : [];
        $ok = sendHtmlMail($r['email'], $nl['subject'], newsletterHtml($nl, $r['token']), '', $headers);
        dbRun("UPDATE am_newsletter_deliveries SET status = ?, sent_at = NOW() WHERE newsletter_id = ? AND email = ?", [$ok ? 'sent' : 'failed', $id, $r['email']]);
        $ok ? $sent++ : $failed++;
    }
    $remaining = (int)dbValue("SELECT COUNT(*) FROM am_newsletter_deliveries WHERE newsletter_id = ? AND status = 'queued'", [$id]);
    $c = dbOne("SELECT SUM(status = 'sent') s, SUM(status = 'failed') f FROM am_newsletter_deliveries WHERE newsletter_id = ?", [$id]);
    dbRun("UPDATE am_newsletters SET sent_count = ?, failed_count = ?" . ($remaining ? '' : ", status = 'sent', sent_at = NOW()") . " WHERE id = ?", [(int)$c['s'], (int)$c['f'], $id]);
    return ['sent' => $sent, 'failed' => $failed, 'remaining' => $remaining, 'paused' => false];
}
