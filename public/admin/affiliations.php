<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'save');
    $rid = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        dbRun("DELETE FROM am_affiliations WHERE id = ?", [$rid]);
        logAdmin('affiliation.deleted', 'affiliation', $rid);
        flash('success', 'Removed.');
        redirect('/admin/affiliations.php');
    }
    $name = trim((string)($_POST['name'] ?? ''));
    if ($name === '') { flash('error', 'Enter the organisation’s name.'); redirect('/admin/affiliations.php' . ($rid ? "?id=$rid" : '')); }
    $logo = (string)($_POST['current_logo'] ?? '');
    if (!empty($_FILES['logo']['name'])) {
        $up = uploadImage($_FILES['logo'], 'partners', 2097152);
        if (isset($up['error'])) { flash('error', $up['error']); redirect('/admin/affiliations.php' . ($rid ? "?id=$rid" : '')); }
        $logo = $up['path'];
    }
    $url = trim((string)($_POST['url'] ?? ''));
    $vals = [$name, filter_var($url, FILTER_VALIDATE_URL) ? $url : null, $logo ?: null, mb_substr(trim((string)($_POST['description'] ?? '')), 0, 400) ?: null, (int)($_POST['sort_order'] ?? 0), !empty($_POST['is_active']) ? 1 : 0];
    if ($rid) { dbRun("UPDATE am_affiliations SET name=?, url=?, logo=?, description=?, sort_order=?, is_active=? WHERE id = ?", [...$vals, $rid]); logAdmin('affiliation.updated', 'affiliation', $rid, $name); }
    else { $rid = (int)dbRun("INSERT INTO am_affiliations (name, url, logo, description, sort_order, is_active) VALUES (?,?,?,?,?,?)", $vals); logAdmin('affiliation.created', 'affiliation', $rid, $name); }
    flash('success', 'Saved.');
    redirect('/admin/affiliations.php');
}

$rows = dbAll("SELECT * FROM am_affiliations ORDER BY sort_order, id");
$cur  = $id ? dbOne("SELECT * FROM am_affiliations WHERE id = ?", [$id]) : null;
$cur ??= ['id' => 0, 'name' => '', 'url' => '', 'logo' => '', 'description' => '', 'sort_order' => (count($rows) + 1) * 10, 'is_active' => 1];

$adminPageTitle = 'Affiliations';
$adminActive = 'affiliations';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-split">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-handshake-o"></i> Affiliations &amp; partners <span class="am-right am-muted">Home and About pages</span></h2>
    <table class="am-table">
      <tr><th></th><th>Organisation</th><th>Order</th><th>Visible</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php if ($r['logo']): ?><img src="<?= e($r['logo']) ?>" alt="" style="width:44px;height:44px;object-fit:contain"><?php endif; ?></td>
          <td><strong><?= e($r['name']) ?></strong><br><small><?= e($r['url']) ?></small></td>
          <td><?= (int)$r['sort_order'] ?></td>
          <td><?= $r['is_active'] ? '<span class="am-badge am-badge-success">Yes</span>' : '<span class="am-badge am-badge-muted">Hidden</span>' ?></td>
          <td class="num"><a class="am-btn am-btn-outline am-btn-sm" href="?id=<?= (int)$r['id'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-<?= $cur['id'] ? 'pencil' : 'plus' ?>"></i> <?= $cur['id'] ? 'Edit' : 'Add an organisation' ?></h2>
    <form method="post" enctype="multipart/form-data"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$cur['id'] ?>">
      <div class="am-form-group"><label>Name</label><input class="am-input" name="name" value="<?= e($cur['name']) ?>" required></div>
      <div class="am-form-group"><label>Website</label><input class="am-input" type="url" name="url" value="<?= e($cur['url']) ?>" placeholder="https://"></div>
      <div class="am-form-group"><label>Description</label><textarea class="am-textarea" name="description" maxlength="400" style="min-height:80px"><?= e($cur['description']) ?></textarea></div>
      <input type="hidden" name="current_logo" value="<?= e($cur['logo']) ?>">
      <div class="am-form-group"><label>Logo</label><div class="am-img-preview" id="lg"><?php if ($cur['logo']): ?><img src="<?= e($cur['logo']) ?>" alt=""><?php endif; ?></div><input class="am-input" type="file" name="logo" accept="image/*" data-preview="#lg" style="margin-top:6px"><small>PNG with a transparent background works best.</small></div>
      <div class="am-form-row">
        <div class="am-form-group"><label>Order</label><input class="am-input" type="number" name="sort_order" value="<?= (int)$cur['sort_order'] ?>"></div>
        <div class="am-form-group"><label class="am-check" style="margin-top:26px"><input type="checkbox" name="is_active" value="1"<?= $cur['is_active'] ? ' checked' : '' ?>> Show on website</label></div>
      </div>
      <button class="am-btn am-btn-primary"><i class="fa fa-save"></i> Save</button>
      <?php if ($cur['id']): ?><a class="am-btn am-btn-outline" href="/admin/affiliations.php">Cancel</a>
        <button class="am-btn am-btn-danger" name="action" value="delete" data-confirm="Remove <?= e($cur['name']) ?>?" style="float:right"><i class="fa fa-trash"></i></button><?php endif; ?>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
