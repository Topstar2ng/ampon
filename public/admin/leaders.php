<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'save');
    $rid = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        dbRun("DELETE FROM am_leaders WHERE id = ?", [$rid]);
        logAdmin('leader.deleted', 'leader', $rid);
        flash('success', 'Removed.');
        redirect('/admin/leaders.php');
    }
    if ($action === 'order') {
        foreach ((array)($_POST['order'] ?? []) as $lid => $o) dbRun("UPDATE am_leaders SET sort_order = ? WHERE id = ?", [(int)$o, (int)$lid]);
        flash('success', 'Order saved.');
        redirect('/admin/leaders.php');
    }
    $name = trim((string)($_POST['name'] ?? ''));
    $role = trim((string)($_POST['role'] ?? ''));
    if ($name === '' || $role === '') { flash('error', 'Enter a name and role.'); redirect('/admin/leaders.php' . ($rid ? "?id=$rid" : '')); }
    $photo = (string)($_POST['current_photo'] ?? '');
    if (!empty($_FILES['photo']['name'])) {
        $up = uploadImage($_FILES['photo'], 'leaders', 3145728);
        if (isset($up['error'])) { flash('error', $up['error']); redirect('/admin/leaders.php' . ($rid ? "?id=$rid" : '')); }
        $photo = $up['path'];
    }
    if (!empty($_POST['remove_photo'])) $photo = '';
    $vals = [$name, $role, trim((string)($_POST['bio'] ?? '')) ?: null, $photo ?: null, (int)($_POST['sort_order'] ?? 0), !empty($_POST['is_active']) ? 1 : 0];
    if ($rid) { dbRun("UPDATE am_leaders SET name=?, role=?, bio=?, photo=?, sort_order=?, is_active=? WHERE id = ?", [...$vals, $rid]); logAdmin('leader.updated', 'leader', $rid, $name); }
    else { $rid = (int)dbRun("INSERT INTO am_leaders (name, role, bio, photo, sort_order, is_active) VALUES (?,?,?,?,?,?)", $vals); logAdmin('leader.created', 'leader', $rid, $name); }
    flash('success', 'Saved. The About page and certificates use this list.');
    redirect('/admin/leaders.php');
}

$rows = dbAll("SELECT * FROM am_leaders ORDER BY sort_order, id");
$cur  = $id ? dbOne("SELECT * FROM am_leaders WHERE id = ?", [$id]) : null;
$cur ??= ['id' => 0, 'name' => '', 'role' => '', 'bio' => '', 'photo' => '', 'sort_order' => (count($rows) + 1) * 10, 'is_active' => 1];

$adminPageTitle = 'Leadership';
$adminActive = 'leaders';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-split">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-users"></i> Executive council <span class="am-right am-muted">Shown on the About page, in this order</span></h2>
    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="order">
    <table class="am-table">
      <tr><th style="width:80px">Order</th><th></th><th>Name</th><th>Role</th><th>Visible</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><input class="am-input" type="number" name="order[<?= (int)$r['id'] ?>]" value="<?= (int)$r['sort_order'] ?>" style="width:70px;padding:5px 8px"></td>
          <td><?php if ($r['photo']): ?><img class="am-avatar" src="<?= e($r['photo']) ?>" alt=""><?php else: ?><span class="am-avatar"><?= e(initials($r['name'])) ?></span><?php endif; ?></td>
          <td><strong><?= e($r['name']) ?></strong></td>
          <td><?= e($r['role']) ?></td>
          <td><?= $r['is_active'] ? '<span class="am-badge am-badge-success">Yes</span>' : '<span class="am-badge am-badge-muted">Hidden</span>' ?></td>
          <td class="num"><a class="am-btn am-btn-outline am-btn-sm" href="?id=<?= (int)$r['id'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <?php if ($rows): ?><button class="am-btn am-btn-outline am-btn-sm" style="margin-top:12px">Save order</button><?php endif; ?>
    </form>
    <p class="am-hint" style="margin-top:12px">The names with the roles “National President” and “Secretary General” are printed as signatories on membership certificates.</p>
  </div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-<?= $cur['id'] ? 'pencil' : 'plus' ?>"></i> <?= $cur['id'] ? 'Edit' : 'Add a leader' ?></h2>
    <form method="post" enctype="multipart/form-data"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$cur['id'] ?>">
      <div class="am-form-group"><label>Name</label><input class="am-input" name="name" value="<?= e($cur['name']) ?>" required></div>
      <div class="am-form-group"><label>Role</label><input class="am-input" name="role" value="<?= e($cur['role']) ?>" required placeholder="e.g. National Treasurer"></div>
      <div class="am-form-group"><label>Short bio <small style="display:inline">(optional)</small></label><textarea class="am-textarea" name="bio" style="min-height:70px"><?= e($cur['bio']) ?></textarea></div>
      <input type="hidden" name="current_photo" value="<?= e($cur['photo']) ?>">
      <div class="am-form-group"><label>Photo</label><div class="am-img-preview" id="ph"><?php if ($cur['photo']): ?><img src="<?= e($cur['photo']) ?>" alt=""><?php endif; ?></div><input class="am-input" type="file" name="photo" accept="image/*" data-preview="#ph" style="margin-top:6px"><small>Square, at least 300×300px.</small>
        <?php if ($cur['photo']): ?><label class="am-check" style="margin-top:6px"><input type="checkbox" name="remove_photo" value="1"> Remove photo</label><?php endif; ?></div>
      <div class="am-form-row">
        <div class="am-form-group"><label>Order</label><input class="am-input" type="number" name="sort_order" value="<?= (int)$cur['sort_order'] ?>"></div>
        <div class="am-form-group"><label class="am-check" style="margin-top:26px"><input type="checkbox" name="is_active" value="1"<?= $cur['is_active'] ? ' checked' : '' ?>> Show on website</label></div>
      </div>
      <button class="am-btn am-btn-primary"><i class="fa fa-save"></i> Save</button>
      <?php if ($cur['id']): ?><a class="am-btn am-btn-outline" href="/admin/leaders.php">Cancel</a>
        <button class="am-btn am-btn-danger" name="action" value="delete" data-confirm="Remove <?= e($cur['name']) ?>?" style="float:right"><i class="fa fa-trash"></i></button><?php endif; ?>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
