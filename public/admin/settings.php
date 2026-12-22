<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

// key => [label, type, hint]
const SETTINGS_GROUPS = [
    'organisation' => ['Organisation & contacts', 'fa-building', [
        'org_address' => ['Address', 'text', 'Shown in the footer, contact page and emails.'],
        'org_email' => ['Main email', 'email', ''], 'org_email_2' => ['Second email', 'email', ''],
        'org_phone' => ['Main phone', 'text', ''], 'org_phone_2' => ['Second phone', 'text', ''],
        'social_x' => ['X (Twitter) URL', 'url', 'Leave blank to hide the X icon. Enter the full address, e.g. https://x.com/handle.'], 'social_facebook' => ['Facebook URL', 'url', ''],
    ]],
    'figures' => ['Figures shown on the website', 'fa-bar-chart', [
        'stat_members' => ['Total members (home page)', 'number', ''], 'stat_organisations' => ['Employer organisations', 'number', ''],
        'stat_professional' => ['Professional members (About page)', 'number', ''], 'stat_associate' => ['Associate members', 'number', ''], 'stat_corporate' => ['Corporate members', 'number', ''],
    ]],
    'dues' => ['Membership dues (per year, ₦)', 'fa-id-card-o', [
        'dues_professional' => ['Professional', 'number', ''], 'dues_associate' => ['Associate', 'number', ''],
        'dues_student' => ['Student', 'number', ''], 'dues_corporate' => ['Corporate', 'number', 'Set 0 if a category pays no dues; certificates are then issued on approval.'],
        'dues_start_year' => ['Count dues from (year)', 'number', 'Dues are owed for every year from the year a member registered up to this year, but never for years before this one. Members who registered earlier start owing from this year.'],
    ]],
    'certificates' => ['Membership certificate requests', 'fa-certificate', [
        'cert_fee' => ['Application fee (₦)', 'number', 'What a member pays to request the certificate (printed hard copy plus soft copy). Set 0 to close requests.'],
        'cert_charge_enabled' => ['Add a processing charge to online payments', 'check', 'Untick to absorb the Paystack charge instead of passing it on.'],
        'cert_charge_percent' => ['Processing charge (%)', 'number', 'Added on top of the fee for Paystack payments. Bank transfers pay the fee only.'],
        'cert_require_dues' => ['Require dues to be paid up to date first', 'check', 'Members must clear all outstanding dues years before requesting, and to download the soft copy.'],
    ]],
    'elections' => ['Elections', 'fa-check-square-o', [
        'election_contest_professional_only' => ['Only professional members can contest', 'check', ''],
        'election_contest_requires_dues' => ['Contestants must have no outstanding dues', 'check', ''],
        'election_vote_requires_certificate' => ['Voters must hold their membership certificate', 'check', 'As on the old portal: only certified members vote.'],
        'election_vote_requires_dues' => ['Voters must have no outstanding dues (this year’s may still be unpaid)', 'check', ''],
    ]],
    'community' => ['Community', 'fa-comments-o', [
        'comments_enabled' => ['Allow comments on news posts', 'check', 'Members’ comments appear at once; visitors’ comments wait in Admin → Comments.'],
        'ratings_enabled' => ['Show star ratings on news posts', 'check', ''],
        'member_articles_enabled' => ['Let members submit articles from the portal', 'check', 'Submissions wait in Admin → News for an editor to publish.'],
    ]],
    'bank' => ['Bank account (shown on Donate and in the portal)', 'fa-university', [
        'bank_name' => ['Bank', 'text', ''], 'bank_account_name' => ['Account name', 'text', ''], 'bank_account_no' => ['Account number', 'text', ''],
    ]],
    'payments' => ['Online payments — Paystack', 'fa-credit-card', [
        'paystack_public_key' => ['Public key', 'text', 'From Paystack → Settings → API Keys & Webhooks. Starts with pk_test_ or pk_live_.'],
        'paystack_secret_key' => ['Secret key', 'secret', 'Starts with sk_test_ or sk_live_. Leave blank to keep the current key.'],
    ]],
    'lists' => ['Registration form lists (one per line)', 'fa-list', [
        'employers' => ['Employers', 'textarea', 'Applicants can also type an employer that isn’t listed.'],
        'institutions' => ['Institutions (students)', 'textarea', ''],
        'training_centres' => ['Post-training centres', 'textarea', ''],
    ]],
    'email' => ['Email', 'fa-envelope', [
        'notify_email' => ['Send notifications to', 'email', 'New applications, messages and payments are emailed here.'],
        'mail_hourly_limit' => ['Most emails per hour', 'number', 'Newsletters and message copies pause when this many emails have gone out in the last hour, then carry on automatically. Our host drops anything over about 200 an hour, so keep it below that.'],
        'smtp_host' => ['SMTP host', 'text', 'Optional. Leave blank to use the server’s mail system.'],
        'smtp_port' => ['SMTP port', 'number', '465 for SSL, 587 for STARTTLS.'],
        'smtp_secure' => ['SMTP security', 'select:ssl,tls,none', ''],
        'smtp_user' => ['SMTP username', 'text', ''], 'smtp_pass' => ['SMTP password', 'secret', 'Leave blank to keep the current password.'],
    ]],
    'security' => ['Security, privacy & ads', 'fa-shield', [
        'admin_2fa_required' => ['Require two-step verification for every admin', 'check', 'Only a super admin can change this.'],
        'member_2fa_required' => ['Require two-step verification for every member', 'check', 'Members confirm each sign-in on a new browser with a code sent by email, or with an authenticator app if they set one up. Only a super admin can change this.'],
        'analytics_ip_days' => ['Keep visitor IP addresses for (days)', 'number', 'Older visits keep their statistics but lose the IP address.'],
        'adsense_enabled' => ['Show Google AdSense ads on ampon.org', 'check', 'Ads never show on staging.'],
    ]],
];
// Security switches that only a super admin may change (others see them read-only).
const SUPER_ADMIN_SETTINGS = ['admin_2fa_required', 'member_2fa_required'];
$isSuper = (currentAdmin()['role'] ?? '') === 'super_admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'test_mail') {
        $to = currentAdmin()['email'];
        $ok = sendHtmlMail($to, 'AMPON test email', emailLayout('It works!', '<p>This test email was sent from the AMPON website settings.</p>'));
        flash($ok ? 'success' : 'error', $ok ? "Test email sent to $to." : 'Sending failed — check the SMTP details (the error is in System → Email log).');
        redirect('/admin/settings.php#email');
    }
    $changed = [];
    foreach (SETTINGS_GROUPS as [$title, $icon, $fields]) {
        foreach ($fields as $key => [$label, $type]) {
            if (!$isSuper && in_array($key, SUPER_ADMIN_SETTINGS, true)) continue;
            if ($type === 'check') $val = !empty($_POST[$key]) ? '1' : '0';
            elseif ($type === 'secret') { $val = trim((string)($_POST[$key] ?? '')); if ($val === '') continue; }
            else $val = trim((string)($_POST[$key] ?? ''));
            if ($type === 'number') $val = (string)(float)str_replace(',', '', $val === '' ? '0' : $val);
            if (getSetting($key) !== $val) $changed[] = $key;
            setSetting($key, $val);
        }
    }
    if (!empty($_POST['clear_paystack'])) { setSetting('paystack_secret_key', ''); setSetting('paystack_public_key', ''); $changed[] = 'paystack (cleared)'; }
    logAdmin('settings.updated', null, null, implode(', ', $changed));
    flash('success', 'Settings saved.');
    redirect('/admin/settings.php');
}

$adminPageTitle = 'Settings';
$adminActive = 'settings';
include __DIR__ . '/includes/admin_head.php';
?>
<form method="post"><?= csrfField() ?>
<div class="am-grid am-grid-2">
<?php foreach (SETTINGS_GROUPS as $gid => [$title, $icon, $fields]): ?>
  <div class="am-card" id="<?= $gid ?>">
    <h2 class="am-card-title"><i class="fa <?= $icon ?>"></i> <?= e($title) ?></h2>
    <?php if ($gid === 'payments'): ?>
      <p style="margin-bottom:12px"><?= paystackEnabled() ? '<span class="am-badge am-badge-success">Connected — ' . (paystackTestMode() ? 'test mode' : 'live') . '</span>' : '<span class="am-badge am-badge-warning">Not connected</span>' ?></p>
    <?php endif; ?>
    <?php foreach ($fields as $key => [$label, $type, $hint]): $val = getSetting($key); ?>
      <div class="am-form-group">
        <?php if ($type === 'check'): ?>
          <label class="am-check"><input type="checkbox" name="<?= $key ?>" value="1"<?= $val === '1' ? ' checked' : '' ?><?= !$isSuper && in_array($key, SUPER_ADMIN_SETTINGS, true) ? ' disabled' : '' ?>> <?= e($label) ?></label>
        <?php else: ?>
          <label for="s-<?= $key ?>"><?= e($label) ?></label>
          <?php if ($type === 'textarea'): ?><textarea class="am-textarea" id="s-<?= $key ?>" name="<?= $key ?>"><?= e($val) ?></textarea>
          <?php elseif (str_starts_with($type, 'select:')): ?><select class="am-select" id="s-<?= $key ?>" name="<?= $key ?>"><?php foreach (explode(',', substr($type, 7)) as $o): ?><option<?= $o === $val ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
          <?php elseif ($type === 'secret'): ?><input class="am-input" id="s-<?= $key ?>" type="password" name="<?= $key ?>" autocomplete="new-password" placeholder="<?= $val !== '' ? '•••••••• saved (ends ' . e(substr($val, -4)) . ')' : 'Not set' ?>">
          <?php else: ?><input class="am-input" id="s-<?= $key ?>" type="<?= $type === 'number' ? 'text' : $type ?>"<?= $type === 'number' ? ' inputmode="decimal"' : '' ?> name="<?= $key ?>" value="<?= e($type === 'number' && str_contains($val, '.') ? rtrim(rtrim($val, '0'), '.') : $val) ?>"><?php endif; ?>
        <?php endif; ?>
        <?php if ($hint): ?><small><?= e($hint) ?></small><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if ($gid === 'payments'): ?>
      <div class="am-alert am-alert-info" style="margin-top:6px"><i class="fa fa-link"></i><span>In Paystack, set the <strong>Webhook URL</strong> to <code><?= e(url('/pay/webhook')) ?></code> and the <strong>Callback URL</strong> to <code><?= e(url('/pay/callback')) ?></code>.</span></div>
      <?php if (paystackEnabled()): ?><label class="am-check"><input type="checkbox" name="clear_paystack" value="1"> Disconnect Paystack (remove both keys)</label><?php endif; ?>
    <?php endif; ?>
    <?php if ($gid === 'email'): ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="test_mail" formnovalidate><i class="fa fa-paper-plane"></i> Send me a test email</button><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<div style="position:sticky;bottom:0;background:var(--am-bg);padding:14px 0"><button class="am-btn am-btn-primary"><i class="fa fa-save"></i> Save settings</button></div>
</form>
<?php include __DIR__ . '/includes/admin_foot.php';
