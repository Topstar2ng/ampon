<?php
/** Newsletter double opt-in confirmation and one-click unsubscribe. */
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$action = ($_GET['action'] ?? '') === 'unsubscribe' ? 'unsubscribe' : 'confirm';
$token  = (string)($_GET['token'] ?? '');
$sub    = preg_match('/^[a-f0-9]{32}$/', $token) ? dbOne("SELECT * FROM am_subscribers WHERE token = ?", [$token]) : null;

// One-click unsubscribe from mail clients (RFC 8058) posts to the same URL.
if ($sub && $action === 'unsubscribe') {
    dbRun("UPDATE am_subscribers SET status = 'unsubscribed' WHERE id = ?", [(int)$sub['id']]);
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { http_response_code(200); exit('Unsubscribed'); }
} elseif ($sub && $sub['status'] !== 'active') {
    dbRun("UPDATE am_subscribers SET status = 'active', confirmed_at = NOW() WHERE id = ?", [(int)$sub['id']]);
}

$page = ['title' => $action === 'unsubscribe' ? 'Unsubscribed' : 'Subscription confirmed', 'description' => 'AMPON briefing subscription.', 'path' => '/newsletter', 'noindex' => true, 'ads' => false];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero--compact">
  <div class="page-hero__media"><?= photo('green-savanna', '', ['eager' => true]) ?></div>
  <div class="container page-hero__inner">
    <p class="eyebrow eyebrow--light">The AMPON briefing</p>
    <h1 class="page-hero__title"><?php if (!$sub): ?>Link <span class="accent">expired</span><?php elseif ($action === 'unsubscribe'): ?>You’ve been <span class="accent">unsubscribed</span><?php else: ?>You’re <span class="accent">subscribed!</span><?php endif; ?></h1>
    <p class="page-hero__lead"><?php if (!$sub): ?>This link is invalid. You can subscribe again from the form at the bottom of any page.<?php elseif ($action === 'unsubscribe'): ?>You won’t receive the AMPON briefing any more. Changed your mind? Subscribe again below.<?php else: ?>Thank you — you’ll receive climate insight, programme news and partnership opportunities a few times a year.<?php endif; ?></p>
    <div class="btn-row"><a class="btn btn--amber btn--lg" href="/news">Read the latest news<?= icon('arrow-right', 'icon icon--sm') ?></a></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
