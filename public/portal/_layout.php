<?php
/**
 * Member portal page shell, using the public site's header and footer.
 *   portalTop('Title', 'active-key', $member|null, 'intro'); … portalBottom();
 */
declare(strict_types=1);

function portalTop(string $title, string $active = '', ?array $member = null, string $intro = ''): void
{
    global $page;
    startSecureSession();   // before any output, so CSRF tokens and flash messages persist
    $page = ['title' => $title . ' — Member Portal', 'description' => 'AMPON member portal.', 'path' => '/portal', 'noindex' => true, 'ads' => false, 'body_class' => 'portal'];
    require dirname(__DIR__) . '/includes/header.php';
    echo '<section class="portal-band"><div class="container"><p class="eyebrow eyebrow--light">Member portal</p><h1 class="portal-title">' . e($title) . '</h1>'
        . ($intro ? '<p class="portal-intro">' . e($intro) . '</p>' : '') . '</div></section>';
    echo '<section class="section section--tight"><div class="container' . ($member ? ' portal-shell' : ' container--narrow') . '">';
    if ($member) {
        $unread = unreadMemberMessages((int)$member['id']);
        $items = ['dashboard' => ['/portal', 'Dashboard', 'target'], 'messages' => ['/portal/messages', 'Messages' . ($unread ? " ($unread)" : ''), 'mail']];
        if ($member['status'] === 'approved') {
            $items['certificate'] = [latestCertRequest((int)$member['id']) ? '/portal#certificate' : '/portal/certificate-request', 'My certificate', 'award'];
            $items['elections'] = ['/portal/elections', 'Elections', 'scale'];
            if (memberArticlesEnabled()) $items['articles'] = ['/portal/articles', 'My articles', 'book'];
        }
        $items += ['profile' => ['/portal/profile', 'My details', 'users'], 'security' => ['/portal/security', 'Security & 2FA', 'shield'], 'password' => ['/portal/password', 'Password', 'eye'], 'logout' => ['/portal/logout', 'Sign out', 'login']];
        echo '<nav class="portal-nav" aria-label="Member portal"><div class="portal-nav__who"><strong>' . e(memberPlainName($member)) . '</strong><span>' . e($member['membership_no'] ?: categoryLabel($member['category']) . ' applicant') . '</span></div><ul>';
        foreach ($items as $k => [$href, $label, $ic]) echo '<li><a href="' . $href . '"' . ($k === $active ? ' aria-current="page"' : '') . '>' . icon($ic, 'icon icon--sm') . e($label) . '</a></li>';
        echo '</ul></nav><div class="portal-main">';
    } else {
        echo '<div>';
    }
    foreach (takeFlash() as [$type, $msg]) {
        echo '<div class="form-status ' . ($type === 'error' ? 'is-error' : 'is-ok') . ' mb-m" role="status">' . e($msg) . '</div>';
    }
}

function portalBottom(): void
{
    echo '</div></div></section>';
    require dirname(__DIR__) . '/includes/footer.php';
}

function portalError(string $msg): void
{
    if ($msg !== '') echo '<div class="form-status is-error mb-m" role="alert">' . e($msg) . '</div>';
}
