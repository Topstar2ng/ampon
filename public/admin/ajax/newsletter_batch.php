<?php
/** Sends the next batch of a newsletter; polled by the newsletter page while it is open. */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/functions.php';
requireAdmin();

$id = (int)($_POST['id'] ?? 0);
$r  = newsletterSendBatch($id, 25);
$nl = dbOne("SELECT recipients, sent_count, failed_count FROM am_newsletters WHERE id = ?", [$id]);
if (!$nl) jsonReply(false, 'Not found');
$done = (int)$nl['sent_count'] + (int)$nl['failed_count'];
jsonReply(true, 'ok', [
    'remaining' => $r['remaining'],
    'paused'    => !empty($r['paused']),
    'pct'       => $nl['recipients'] ? round($done / $nl['recipients'] * 100) : 100,
    'label'     => $nl['sent_count'] . ' of ' . $nl['recipients'] . ' sent' . ($nl['failed_count'] ? ', ' . $nl['failed_count'] . ' failed' : '')
                 . (!empty($r['paused']) ? '. Paused for the hourly email limit; it carries on automatically, even if you close this page.' : ''),
]);
