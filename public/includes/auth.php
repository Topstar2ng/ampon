<?php
/**
 * Admin roles, permissions, two-factor trusted devices, and member sessions.
 */
declare(strict_types=1);

const ADMIN_ROLES = [
    'super_admin' => ['Super admin', 'Everything, including admin users, settings and system tools.'],
    'admin'       => ['Admin', 'Everything except admin users and system tools.'],
    'membership'  => ['Membership officer', 'Members, approvals, certificates, payments and the inbox.'],
    'finance'     => ['Finance', 'Payments, donations and dues, plus analytics.'],
    'editor'      => ['Editor', 'News, events, leadership, affiliations, page SEO and the newsletter.'],
    'viewer'      => ['Viewer', 'Dashboard and analytics only.'],
];

const ROLE_SECTIONS = [
    'super_admin' => ['*'],
    'admin'       => ['dashboard', 'analytics', 'members', 'payments', 'inbox', 'content', 'newsletter', 'settings'],
    'membership'  => ['dashboard', 'members', 'payments', 'inbox'],
    'finance'     => ['dashboard', 'analytics', 'payments'],
    'editor'      => ['dashboard', 'analytics', 'content', 'newsletter'],
    'viewer'      => ['dashboard', 'analytics'],
];

// Admin script (relative to /admin/) => section. Unmapped scripts are super-admin only.
const ADMIN_PAGE_SECTIONS = [
    'dashboard.php' => 'dashboard', 'account.php' => 'self', 'logout.php' => 'self',
    'analytics.php' => 'analytics',
    'members.php' => 'members', 'member.php' => 'members', 'member-file.php' => 'members', 'import.php' => 'members',
    'payments.php' => 'payments',
    'certificates.php' => 'members', 'elections.php' => 'members', 'messages.php' => 'members',
    'comments.php' => 'content',
    'inbox.php' => 'inbox',
    'news.php' => 'content', 'events.php' => 'content', 'leaders.php' => 'content', 'affiliations.php' => 'content', 'pages.php' => 'content',
    'ajax/upload_image.php' => 'content',
    'newsletter.php' => 'newsletter', 'ajax/newsletter_batch.php' => 'newsletter',
    'settings.php' => 'settings', 'activity.php' => 'settings',
    'users.php' => 'users',
    'system.php' => 'system', 'migrate.php' => 'system',
];

function roleLabel(string $role): string { return ADMIN_ROLES[$role][0] ?? ucfirst($role); }

function currentAdmin(): ?array
{
    static $a = false;
    if ($a !== false) return $a;
    if (empty($_SESSION['admin_id'])) return $a = null;
    return $a = dbOne("SELECT id, email, name, role, is_active, totp_enabled FROM am_admin_users WHERE id = ?", [(int)$_SESSION['admin_id']]);
}

function adminCan(string $section, ?string $role = null): bool
{
    if ($section === 'self') return true;
    $role ??= currentAdmin()['role'] ?? '';
    $allowed = ROLE_SECTIONS[$role] ?? [];
    return in_array('*', $allowed, true) || in_array($section, $allowed, true);
}

function currentAdminSection(): ?string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $base   = str_replace('\\', '/', dirname(__DIR__)) . '/admin/';
    return ADMIN_PAGE_SECTIONS[ltrim(str_replace($base, '', $script), '/')] ?? null;
}

function isAdminLoggedIn(): bool
{
    startSecureSession();
    if (empty($_SESSION['admin_id'])) return false;
    $a = currentAdmin();
    if (!$a || !$a['is_active']) { unset($_SESSION['admin_id'], $_SESSION['admin_name']); return false; }
    return true;
}

function adminForbidden(): void
{
    http_response_code(403);
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/')) jsonReply(false, 'You do not have access to this section.');
    $adminPageTitle = 'No access';
    include dirname(__DIR__) . '/admin/includes/admin_head.php';
    echo '<div class="am-card"><h2 class="am-card-title"><i class="fa fa-lock"></i> No access</h2><p>Your role (' . e(roleLabel(currentAdmin()['role'] ?? '')) . ') doesn’t include this section. Ask a super admin if you need access.</p><p><a href="/admin/dashboard.php">Back to the dashboard</a></p></div>';
    include dirname(__DIR__) . '/admin/includes/admin_foot.php';
    exit;
}

/** Every admin page calls this first. */
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) redirect('/admin/?msg=' . rawurlencode('Please sign in'));
    if (!empty($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 7200) {
        session_unset();
        session_destroy();
        redirect('/admin/?msg=' . rawurlencode('Your session expired'));
    }
    $_SESSION['last_activity'] = time();
    if (getSetting('admin_2fa_required', '0') === '1' && !currentAdmin()['totp_enabled'] && currentAdminSection() !== 'self') {
        redirect('/admin/account.php?setup2fa=1');
    }
    if (!adminCan(currentAdminSection() ?? '__super_only__')) adminForbidden();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValid()) {
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/')) jsonReply(false, 'Your session expired. Reload the page.');
        flash('error', 'Your session expired. Please try again.');
        redirect($_SERVER['REQUEST_URI'] ?? '/admin/dashboard.php');
    }
}

function finishAdminLogin(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['admin_2fa_pending']);
    $_SESSION['admin_id']      = (int)$user['id'];
    $_SESSION['admin_name']    = $user['name'] ?: $user['email'];
    $_SESSION['last_activity'] = time();
    dbRun("UPDATE am_admin_users SET last_login = NOW() WHERE id = ?", [(int)$user['id']]);
    logActivity('admin', (int)$user['id'], $user['name'] ?: $user['email'], 'admin.login', 'admin', (int)$user['id']);
}

// Trusted devices: skip the 2FA code on this browser for 30 days.
const TRUST_COOKIE = 'am_admin_trust';

function rememberAdminDevice(int $adminId, int $days = 30): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $info = parseUserAgent($_SERVER['HTTP_USER_AGENT'] ?? '');
    dbRun("INSERT INTO am_admin_trusted_devices (admin_id, selector, validator, label, ip_address, expires_at) VALUES (?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ? DAY))",
          [$adminId, $selector, hash('sha256', $validator), trim($info['browser'] . ' on ' . $info['os']), clientIp(), $days]);
    setcookie(TRUST_COOKIE, "$selector:$validator", ['expires' => time() + $days * 86400, 'path' => '/admin', 'secure' => !IS_LOCAL, 'httponly' => true, 'samesite' => 'Strict']);
}

function isTrustedAdminDevice(int $adminId): bool
{
    if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $_COOKIE[TRUST_COOKIE] ?? '', $m)) return false;
    $row = dbOne("SELECT id, validator FROM am_admin_trusted_devices WHERE selector = ? AND admin_id = ? AND expires_at > NOW()", [$m[1], $adminId]);
    if (!$row || !hash_equals($row['validator'], hash('sha256', $m[2]))) return false;
    dbRun("UPDATE am_admin_trusted_devices SET last_used = NOW() WHERE id = ?", [(int)$row['id']]);
    return true;
}

function forgetAdminDevices(int $adminId): void
{
    dbRun("DELETE FROM am_admin_trusted_devices WHERE admin_id = ?", [$adminId]);
    setcookie(TRUST_COOKIE, '', ['expires' => time() - 3600, 'path' => '/admin', 'secure' => !IS_LOCAL, 'httponly' => true, 'samesite' => 'Strict']);
}

/** One-time recovery codes: returns the plain codes once; stores only hashes. */
function newRecoveryCodes(int $adminId): array
{
    $plain = [];
    for ($i = 0; $i < 8; $i++) $plain[] = strtoupper(substr(bin2hex(random_bytes(5)), 0, 5) . '-' . substr(bin2hex(random_bytes(5)), 0, 5));
    dbRun("UPDATE am_admin_users SET recovery_codes = ? WHERE id = ?", [json_encode(array_map(fn($c) => password_hash($c, PASSWORD_DEFAULT), $plain)), $adminId]);
    return $plain;
}

function useRecoveryCode(int $adminId, string $code): bool
{
    $code = strtoupper(trim($code));
    $hashes = json_decode((string)dbValue("SELECT recovery_codes FROM am_admin_users WHERE id = ?", [$adminId]), true) ?: [];
    foreach ($hashes as $i => $hash) {
        if (password_verify($code, $hash)) {
            unset($hashes[$i]);
            dbRun("UPDATE am_admin_users SET recovery_codes = ? WHERE id = ?", [json_encode(array_values($hashes)), $adminId]);
            return true;
        }
    }
    return false;
}

/** Set-password link for invitations and resets. */
function adminPasswordLink(int $adminId, int $hours = 72): string
{
    $token = bin2hex(random_bytes(20));
    dbRun("UPDATE am_admin_users SET invite_token = ?, invite_expires = DATE_ADD(NOW(), INTERVAL ? HOUR) WHERE id = ?", [$token, $hours, $adminId]);
    return url('/admin/password.php?token=' . $token);
}

// ---------------------------------------------------------------- Members

function currentMember(): ?array
{
    static $m = false;
    if ($m !== false) return $m;
    startSecureSession();
    if (empty($_SESSION['member_id'])) return $m = null;
    // Suspended members can still sign in to see their status; features are gated per page.
    return $m = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$_SESSION['member_id']]);
}

function requireMember(): array
{
    $m = currentMember();
    if (!$m) redirect('/portal/login?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/portal'));
    if (!empty($_SESSION['member_last']) && time() - $_SESSION['member_last'] > 7200) {
        unset($_SESSION['member_id']);
        redirect('/portal/login?msg=' . rawurlencode('Your session expired. Please sign in again.'));
    }
    $_SESSION['member_last'] = time();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValid()) {
        flash('error', 'Your session expired. Please try again.');
        redirect($_SERVER['REQUEST_URI'] ?? '/portal');
    }
    return $m;
}

function loginMember(array $m): void
{
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['member_id'] = (int)$m['id'];
    $_SESSION['member_last'] = time();
    dbRun("UPDATE am_members SET last_login = NOW() WHERE id = ?", [(int)$m['id']]);
    logActivity('member', (int)$m['id'], memberName($m), 'member.login', 'member', (int)$m['id']);
}

// ---------------------------------------------------------------- Member two-step verification
// Required for every member while Settings → "Require two-step verification for every member" is on (super admins only).
// Members with an authenticator app use its codes (or a recovery code); everyone else gets a code by email.
const MEMBER_TRUST_COOKIE = 'am_member_trust';
const MEMBER_EMAIL_CODE_MINUTES = 10;

function memberTwoFactorRequired(): bool { return getSetting('member_2fa_required', '0') === '1'; }

/** Whether this member must pass a second step when signing in. */
function memberNeedsSecondStep(array $m): bool { return !empty($m['totp_enabled']) || memberTwoFactorRequired(); }

/**
 * The only way a member becomes signed in after proving their identity (password, reset link, email link).
 * When two-step verification applies, it asks for the code first.
 */
function beginMemberLogin(array $m, string $next = '/portal'): void
{
    if (memberNeedsSecondStep($m) && !isTrustedMemberDevice((int)$m['id'])) {
        startSecureSession();
        session_regenerate_id(true);
        unset($_SESSION['member_id']);
        $_SESSION['member_2fa_pending'] = ['id' => (int)$m['id'], 'at' => time(), 'next' => $next];
        redirect('/portal/2fa');
    }
    loginMember($m);
    redirect($next);
}

function rememberMemberDevice(int $memberId, int $days = 30): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $info = parseUserAgent($_SERVER['HTTP_USER_AGENT'] ?? '');
    dbRun("INSERT INTO am_member_trusted_devices (member_id, selector, validator, label, ip_address, expires_at) VALUES (?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ? DAY))",
          [$memberId, $selector, hash('sha256', $validator), trim($info['browser'] . ' on ' . $info['os']), clientIp(), $days]);
    setcookie(MEMBER_TRUST_COOKIE, "$selector:$validator", ['expires' => time() + $days * 86400, 'path' => '/portal', 'secure' => !IS_LOCAL, 'httponly' => true, 'samesite' => 'Strict']);
}

function isTrustedMemberDevice(int $memberId): bool
{
    if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $_COOKIE[MEMBER_TRUST_COOKIE] ?? '', $m)) return false;
    $row = dbOne("SELECT id, validator FROM am_member_trusted_devices WHERE selector = ? AND member_id = ? AND expires_at > NOW()", [$m[1], $memberId]);
    if (!$row || !hash_equals($row['validator'], hash('sha256', $m[2]))) return false;
    dbRun("UPDATE am_member_trusted_devices SET last_used = NOW() WHERE id = ?", [(int)$row['id']]);
    return true;
}

function forgetMemberDevices(int $memberId): void
{
    dbRun("DELETE FROM am_member_trusted_devices WHERE member_id = ?", [$memberId]);
    setcookie(MEMBER_TRUST_COOKIE, '', ['expires' => time() - 3600, 'path' => '/portal', 'secure' => !IS_LOCAL, 'httponly' => true, 'samesite' => 'Strict']);
}

function newMemberRecoveryCodes(int $memberId): array
{
    $plain = [];
    for ($i = 0; $i < 8; $i++) $plain[] = strtoupper(substr(bin2hex(random_bytes(5)), 0, 5) . '-' . substr(bin2hex(random_bytes(5)), 0, 5));
    dbRun("UPDATE am_members SET recovery_codes = ? WHERE id = ?", [json_encode(array_map(fn($c) => password_hash($c, PASSWORD_DEFAULT), $plain)), $memberId]);
    return $plain;
}

function useMemberRecoveryCode(int $memberId, string $code): bool
{
    $code = strtoupper(trim($code));
    $hashes = json_decode((string)dbValue("SELECT recovery_codes FROM am_members WHERE id = ?", [$memberId]), true) ?: [];
    foreach ($hashes as $i => $hash) {
        if (password_verify($code, $hash)) {
            unset($hashes[$i]);
            dbRun("UPDATE am_members SET recovery_codes = ? WHERE id = ?", [json_encode(array_values($hashes)), $memberId]);
            return true;
        }
    }
    return false;
}

function memberLoginCodeHash(int $memberId, string $code): string
{
    return hash_hmac('sha256', $memberId . '|' . $code, form_secret());
}

/** Emails a 6-digit sign-in code for the pending sign-in in the session (valid MEMBER_EMAIL_CODE_MINUTES). */
function sendMemberLoginCode(array $m): bool
{
    $code = (string)random_int(100000, 999999);
    $_SESSION['member_2fa_pending']['email_hash'] = memberLoginCodeHash((int)$m['id'], $code);
    $_SESSION['member_2fa_pending']['email_at'] = time();
    $_SESSION['member_2fa_pending']['at'] = time();
    return sendHtmlMail($m['email'], 'Your AMPON sign-in code', emailLayout('Your sign-in code',
        '<p>Use this code to finish signing in to the AMPON member portal:</p>
         <p style="font-size:28px;font-weight:700;letter-spacing:6px;margin:12px 0">' . $code . '</p>
         <p>It expires in ' . MEMBER_EMAIL_CODE_MINUTES . ' minutes. If you didn’t try to sign in, change your password: someone may know it.</p>'));
}

function checkMemberLoginCode(int $memberId, string $code): bool
{
    $p = $_SESSION['member_2fa_pending'] ?? [];
    if (empty($p['email_hash']) || time() - (int)($p['email_at'] ?? 0) > MEMBER_EMAIL_CODE_MINUTES * 60) return false;
    return hash_equals((string)$p['email_hash'], memberLoginCodeHash($memberId, $code));
}

/** "ab****yz@gmail.com" */
function maskedEmail(string $email): string
{
    [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');
    $len = mb_strlen($user);
    $shown = $len <= 3 ? mb_substr($user, 0, 1) . '***' : mb_substr($user, 0, 2) . str_repeat('*', max(2, $len - 4)) . mb_substr($user, -2);
    return $shown . '@' . $domain;
}

/** Turns the member's authenticator app off (member choice, or an admin helping someone who lost their phone). Email codes still apply while 2FA is required. */
function disableMemberTwoFactor(int $memberId): void
{
    dbRun("UPDATE am_members SET totp_secret = NULL, totp_enabled = 0, recovery_codes = NULL WHERE id = ?", [$memberId]);
    dbRun("DELETE FROM am_member_trusted_devices WHERE member_id = ?", [$memberId]);
}
