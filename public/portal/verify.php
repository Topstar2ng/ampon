<?php
/** Email confirmation link from registration. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$token = (string)($_GET['token'] ?? '');
$m = preg_match('/^[a-f0-9]{40}$/', $token) ? dbOne("SELECT * FROM am_members WHERE verify_token = ?", [$token]) : null;
if ($m) {
    dbRun("UPDATE am_members SET verify_token = NULL, email_verified_at = NOW(), status = IF(status = 'unverified', 'pending', status) WHERE id = ?", [(int)$m['id']]);
    logActivity('member', (int)$m['id'], memberName($m), 'member.email_verified', 'member', (int)$m['id']);
    if ($m['status'] === 'unverified') {
        notifyAdmin('New membership application: ' . memberName($m),
            '<p><strong>' . e(memberName($m)) . '</strong> has applied for <strong>' . e(categoryLabel($m['category'])) . ' membership</strong>.</p><p>' . e(trim(($m['employer'] ?: $m['institution'] ?: $m['org_name'] ?: '') . ' · ' . ($m['state'] ?? ''), ' ·')) . '</p>',
            'Review the application', url('/admin/member.php?id=' . (int)$m['id']));
    }
    flash('success', 'Thank you — your email is confirmed. Your application is now with the Membership Committee.');
    beginMemberLogin(dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$m['id']]));
}
portalTop('Link expired');
?>
<div class="form-card text-center">
  <p class="lead">This confirmation link is invalid or has already been used.</p>
  <p class="mt-s">If you’ve already confirmed, simply <a href="/portal/login">sign in</a>. Otherwise sign in and we’ll offer to resend the link.</p>
</div>
<?php portalBottom();
