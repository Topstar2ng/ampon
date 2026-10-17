<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$myId = (int)$_SESSION['admin_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $uid = (int)($_POST['id'] ?? 0);
    $u = $uid ? dbOne("SELECT * FROM am_admin_users WHERE id = ?", [$uid]) : null;
    if ($action === 'invite') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $role = array_key_exists($_POST['role'] ?? '', ADMIN_ROLES) ? $_POST['role'] : 'viewer';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('error', 'Enter a valid email address.');
        elseif (dbValue("SELECT COUNT(*) FROM am_admin_users WHERE email = ?", [$email])) flash('error', 'That email already has an admin account.');
        else {
            $nid = (int)dbRun("INSERT INTO am_admin_users (email, name, role) VALUES (?,?,?)", [$email, trim((string)($_POST['name'] ?? '')), $role]);
            $link = adminPasswordLink($nid, 72);
            $ok = sendHtmlMail($email, 'You’ve been invited to the AMPON admin panel', emailLayout('Welcome to the AMPON admin panel',
                '<p>' . e($_SESSION['admin_name'] ?? 'An administrator') . ' has given you <strong>' . e(roleLabel($role)) . '</strong> access to the AMPON website admin panel.</p><p>Choose a password to activate your account. This link is valid for 72 hours.</p>',
                'Set my password', $link));
            logAdmin('admin.invited', 'admin', $nid, "$email as $role");
            flash('success', $ok ? "Invitation sent to $email." : "Account created, but the email failed. Send them this link: $link");
        }
    } elseif ($u && $action === 'update' && $uid !== $myId) {
        $role = array_key_exists($_POST['role'] ?? '', ADMIN_ROLES) ? $_POST['role'] : $u['role'];
        dbRun("UPDATE am_admin_users SET role = ?, is_active = ? WHERE id = ?", [$role, !empty($_POST['is_active']) ? 1 : 0, $uid]);
        logAdmin('admin.updated', 'admin', $uid, $u['email'] . " role=$role");
        flash('success', 'Updated.');
    } elseif ($u && $action === 'resend') {
        $link = adminPasswordLink($uid, 72);
        sendHtmlMail($u['email'], 'Set your AMPON admin password', emailLayout('Set your password', '<p>Use the button below to set your password. This link is valid for 72 hours.</p>', 'Set my password', $link));
        flash('success', 'Password link sent to ' . $u['email'] . '.');
    } elseif ($u && $action === 'reset_2fa' && $uid !== $myId) {
        dbRun("UPDATE am_admin_users SET totp_secret = NULL, totp_enabled = 0, recovery_codes = NULL WHERE id = ?", [$uid]);
        dbRun("DELETE FROM am_admin_trusted_devices WHERE admin_id = ?", [$uid]);
        logAdmin('admin.2fa_reset', 'admin', $uid, $u['email']);
        flash('success', 'Two-step verification reset for ' . $u['email'] . '.');
    } elseif ($u && $action === 'delete' && $uid !== $myId) {
        dbRun("DELETE FROM am_admin_users WHERE id = ?", [$uid]);
        dbRun("DELETE FROM am_admin_trusted_devices WHERE admin_id = ?", [$uid]);
        logAdmin('admin.deleted', 'admin', $uid, $u['email']);
        flash('success', 'Admin removed.');
    }
    redirect('/admin/users.php');
}

$users = dbAll("SELECT u.*, (SELECT COUNT(*) FROM am_admin_trusted_devices d WHERE d.admin_id = u.id AND d.expires_at > NOW()) devices FROM am_admin_users u ORDER BY u.is_active DESC, u.name");
$adminPageTitle = 'Admin users';
$adminActive = 'users';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-split">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-user-secret"></i> Admin users</h2>
    <div class="am-table-wrap"><table class="am-table">
      <tr><th>User</th><th>Role</th><th>2FA</th><th>Last sign-in</th><th></th></tr>
      <?php foreach ($users as $u): $self = (int)$u['id'] === $myId; ?>
      <tr>
        <td><strong><?= e($u['name'] ?: '—') ?></strong><?= $self ? ' <span class="am-badge am-badge-info">You</span>' : '' ?><?= !$u['is_active'] ? ' <span class="am-badge am-badge-muted">Deactivated</span>' : '' ?><?= !$u['password'] ? ' <span class="am-badge am-badge-warning">Invited</span>' : '' ?><br><small><?= e($u['email']) ?></small></td>
        <td><?php if ($self): ?><?= e(roleLabel($u['role'])) ?><?php else: ?>
          <form method="post" class="am-filters" style="margin:0"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="update">
            <select class="am-select" name="role" style="min-width:140px;padding:5px 8px"><?php foreach (ADMIN_ROLES as $k => [$l]): ?><option value="<?= $k ?>"<?= $k === $u['role'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <label class="am-check"><input type="checkbox" name="is_active" value="1"<?= $u['is_active'] ? ' checked' : '' ?>> Active</label>
            <button class="am-btn am-btn-outline am-btn-sm">Save</button></form><?php endif; ?></td>
        <td><?= $u['totp_enabled'] ? '<span class="am-badge am-badge-success">On</span>' : '<span class="am-badge am-badge-muted">Off</span>' ?></td>
        <td><small><?= e(niceDate($u['last_login'], 'j M Y, H:i')) ?></small></td>
        <td><?php if (!$self): ?><form method="post" class="am-actions"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="am-btn am-btn-outline am-btn-sm" name="action" value="resend" title="Send a set-password link"><i class="fa fa-key"></i></button>
          <?php if ($u['totp_enabled']): ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="reset_2fa" data-confirm="Reset two-step verification for <?= e($u['email']) ?>? Use this if they lost their phone.">Reset 2FA</button><?php endif; ?>
          <button class="am-btn am-btn-danger am-btn-sm" name="action" value="delete" data-confirm="Remove <?= e($u['email']) ?>?"><i class="fa fa-trash"></i></button></form><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
  </div>
  <div>
    <div class="am-card">
      <h2 class="am-card-title"><i class="fa fa-user-plus"></i> Invite an admin</h2>
      <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="invite">
        <div class="am-form-group"><label>Name</label><input class="am-input" name="name"></div>
        <div class="am-form-group"><label>Email</label><input class="am-input" type="email" name="email" required></div>
        <div class="am-form-group"><label>Role</label><select class="am-select" name="role"><?php foreach (ADMIN_ROLES as $k => [$l]): ?><option value="<?= $k ?>"<?= $k === 'editor' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <button class="am-btn am-btn-primary"><i class="fa fa-paper-plane"></i> Send invitation</button>
      </form>
    </div>
    <div class="am-card">
      <h2 class="am-card-title"><i class="fa fa-info-circle"></i> Roles</h2>
      <dl class="am-dl" style="grid-template-columns:130px 1fr"><?php foreach (ADMIN_ROLES as [$l, $d]): ?><dt><?= e($l) ?></dt><dd><?= e($d) ?></dd><?php endforeach; ?></dl>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
