<?php
/** Admin layout top. Pages set $adminPageTitle, $adminActive, optional $adminUsesEditor. */
$adminPageTitle = $adminPageTitle ?? 'Admin';
$adminActive    = $adminActive ?? '';

$badge = ['members' => 0, 'inbox' => 0, 'payments' => 0, 'certificates' => 0, 'elections' => 0, 'messages' => 0, 'news' => 0, 'comments' => 0];
if (dbReady()) {
    $badge['members']  = (int)dbValue("SELECT COUNT(*) FROM am_members WHERE status = 'pending'");
    $badge['inbox']    = (int)dbValue("SELECT COUNT(*) FROM am_messages WHERE status = 'new'");
    $badge['payments'] = (int)dbValue("SELECT COUNT(*) FROM am_payments WHERE status = 'pledged'");
    $badge['certificates'] = (int)dbValue("SELECT COUNT(*) FROM am_certificate_requests WHERE status = 'paid'");
    $badge['elections'] = (int)dbValue("SELECT COUNT(*) FROM am_election_candidates WHERE status = 'pending'");
    $badge['messages']  = (int)dbValue("SELECT COUNT(*) FROM am_member_message_replies WHERE admin_id IS NULL AND read_at IS NULL");
    $badge['news']      = (int)dbValue("SELECT COUNT(*) FROM am_posts WHERE status = 'review'");
    $badge['comments']  = (int)dbValue("SELECT COUNT(*) FROM am_post_comments WHERE status = 'pending'");
}

function amNav(string $icon, string $label, string $href, string $key, string $active, int $badge = 0): void
{
    $rel = ltrim(str_replace('/admin/', '', $href), '/');
    if (str_starts_with($href, '/admin/') && !adminCan(ADMIN_PAGE_SECTIONS[$rel] ?? '__super_only__')) return;
    echo '<div class="am-nav-item' . ($key === $active ? ' active' : '') . '"><a href="' . e($href) . '"' . ($href === '/' ? ' target="_blank"' : '') . '><i class="fa ' . e($icon) . '"></i> ' . e($label)
        . ($badge ? '<span class="am-nav-badge">' . $badge . '</span>' : '') . '</a></div>';
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<title><?= e($adminPageTitle) ?> — AMPON Admin</title>
<link rel="icon" href="/assets/img/brand/icon-32.png" type="image/png" sizes="32x32">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<?php if (!empty($adminUsesEditor)): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<style>.ql-toolbar.ql-snow{border-radius:9px 9px 0 0;background:#F8FAF9;border-color:var(--am-border)}.ql-container.ql-snow{border-radius:0 0 9px 9px;border-color:var(--am-border);font:inherit}.ql-editor{min-height:340px;font-size:15px;line-height:1.7}</style>
<?php endif; ?>
<link rel="stylesheet" href="/admin/css/admin.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="am-layout">
<aside class="am-sidebar">
  <a class="am-sidebar-brand" href="/admin/dashboard.php">
    <img src="/assets/img/brand/ampon-logo-160.png" alt="">
    <span><strong>AMPON</strong><small>Admin panel</small></span>
  </a>
  <nav class="am-nav" aria-label="Admin">
    <div class="am-nav-section">Overview</div>
    <?php amNav('fa-dashboard', 'Dashboard', '/admin/dashboard.php', 'dashboard', $adminActive); ?>
    <?php amNav('fa-bar-chart', 'Analytics', '/admin/analytics.php', 'analytics', $adminActive); ?>

    <div class="am-nav-section">Membership</div>
    <?php amNav('fa-id-card-o', 'Members', '/admin/members.php', 'members', $adminActive, $badge['members']); ?>
    <?php amNav('fa-certificate', 'Certificates', '/admin/certificates.php', 'certificates', $adminActive, $badge['certificates']); ?>
    <?php amNav('fa-money', 'Payments', '/admin/payments.php', 'payments', $adminActive, $badge['payments']); ?>
    <?php amNav('fa-inbox', 'Inbox', '/admin/inbox.php', 'inbox', $adminActive, $badge['inbox']); ?>
    <?php amNav('fa-envelope-o', 'Messages to members', '/admin/messages.php', 'messages', $adminActive, $badge['messages']); ?>
    <?php amNav('fa-check-square-o', 'Elections', '/admin/elections.php', 'elections', $adminActive, $badge['elections']); ?>

    <div class="am-nav-section">Website</div>
    <?php amNav('fa-newspaper-o', 'News', '/admin/news.php', 'news', $adminActive, $badge['news']); ?>
    <?php amNav('fa-comments-o', 'Comments', '/admin/comments.php', 'comments', $adminActive, $badge['comments']); ?>
    <?php amNav('fa-calendar', 'Events', '/admin/events.php', 'events', $adminActive); ?>
    <?php amNav('fa-users', 'Leadership', '/admin/leaders.php', 'leaders', $adminActive); ?>
    <?php amNav('fa-handshake-o', 'Affiliations', '/admin/affiliations.php', 'affiliations', $adminActive); ?>
    <?php amNav('fa-search', 'Pages & SEO', '/admin/pages.php', 'pages', $adminActive); ?>
    <?php amNav('fa-paper-plane', 'Newsletter', '/admin/newsletter.php', 'newsletter', $adminActive); ?>

    <div class="am-nav-section">System</div>
    <?php amNav('fa-sliders', 'Settings', '/admin/settings.php', 'settings', $adminActive); ?>
    <?php amNav('fa-user-secret', 'Admin users', '/admin/users.php', 'users', $adminActive); ?>
    <?php amNav('fa-history', 'Activity log', '/admin/activity.php', 'activity', $adminActive); ?>
    <?php amNav('fa-server', 'System', '/admin/system.php', 'system', $adminActive); ?>
    <?php amNav('fa-user', 'My account', '/admin/account.php', 'account', $adminActive); ?>
    <?php amNav('fa-external-link', 'View website', '/', '', $adminActive); ?>
  </nav>
  <div class="am-sidebar-footer"><a href="/admin/logout.php"><i class="fa fa-sign-out"></i> Sign out</a></div>
</aside>

<main class="am-main">
<?php if (!IS_PRODUCTION): ?><div class="am-staging">Staging site — changes here do not affect ampon.org</div><?php endif; ?>
<div class="am-topbar">
  <div style="display:flex;align-items:center;gap:12px">
    <button class="am-menu-toggle" id="amMenuToggle" type="button" aria-label="Menu">☰</button>
    <h1 class="am-topbar-title"><?= e($adminPageTitle) ?></h1>
  </div>
  <div class="am-topbar-actions">
    <span class="am-topbar-user">Signed in as <strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong> · <?= e(roleLabel(currentAdmin()['role'] ?? '')) ?></span>
    <?php if ($badge['members'] && adminCan('members')): ?><a class="am-btn am-btn-amber am-btn-sm" href="/admin/members.php?status=pending"><i class="fa fa-user-plus"></i> <?= $badge['members'] ?> to approve</a><?php endif; ?>
    <?php if ($badge['inbox'] && adminCan('inbox')): ?><a class="am-btn am-btn-outline am-btn-sm" href="/admin/inbox.php"><i class="fa fa-envelope"></i> <?= $badge['inbox'] ?> new</a><?php endif; ?>
  </div>
</div>
<div class="am-content">
<?php foreach (takeFlash() as [$type, $msg]): ?>
  <div class="am-alert am-alert-<?= e($type) ?>"><i class="fa fa-<?= $type === 'error' ? 'exclamation-circle' : ($type === 'success' ? 'check-circle' : 'info-circle') ?>"></i><span><?= e($msg) ?></span></div>
<?php endforeach; ?>
