<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$status   = array_key_exists($_GET['status'] ?? '', MEMBER_STATUSES) ? $_GET['status'] : '';
$category = array_key_exists($_GET['category'] ?? '', MEMBER_CATEGORIES) ? $_GET['category'] : '';
$state    = in_array($_GET['state'] ?? '', NG_STATES, true) ? $_GET['state'] : '';
$dues     = in_array($_GET['dues'] ?? '', ['paid', 'unpaid'], true) ? $_GET['dues'] : '';
$q        = trim((string)($_GET['q'] ?? ''));
$year     = (int)date('Y');

$w = []; $p = [];
if ($status)   { $w[] = 'm.status = ?'; $p[] = $status; }
if ($category) { $w[] = 'm.category = ?'; $p[] = $category; }
if ($state)    { $w[] = 'm.state = ?'; $p[] = $state; }
if ($q !== '') {
    $w[] = '(m.surname LIKE ? OR m.first_name LIKE ? OR m.email LIKE ? OR m.membership_no LIKE ? OR m.phone LIKE ? OR m.employer LIKE ? OR m.org_name LIKE ?)';
    array_push($p, ...array_fill(0, 7, "%$q%"));
}
$owedSql = duesOutstandingSql('m');
if ($dues === 'paid')   $w[] = "$owedSql = 0";
if ($dues === 'unpaid') $w[] = "$owedSql > 0";
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

// Bulk approve
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve') {
    $n = 0;
    foreach (array_map('intval', (array)($_POST['ids'] ?? [])) as $id) {
        $m = dbOne("SELECT * FROM am_members WHERE id = ? AND status IN ('pending','unverified')", [$id]);
        if ($m) { approveMember($m, (int)$_SESSION['admin_id']); logAdmin('member.approved', 'member', $id, 'bulk'); $n++; }
    }
    flash('success', "$n member(s) approved and notified.");
    redirect('/admin/members.php?' . http_build_query(array_filter(['status' => $status, 'category' => $category, 'state' => $state, 'q' => $q, 'dues' => $dues])));
}

// Bulk delete of unapproved applications (spam sign-ups); approved members are never touched here
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!adminCan('users')) { flash('error', 'Only a super admin can delete members.'); redirect('/admin/members.php'); }
    $n = 0;
    foreach (array_map('intval', (array)($_POST['ids'] ?? [])) as $id) {
        $m = dbOne("SELECT * FROM am_members WHERE id = ? AND status IN ('pending','unverified')", [$id]);
        if (!$m) continue;
        dbRun("DELETE FROM am_members WHERE id = ?", [$id]);
        dbRun("UPDATE am_payments SET member_id = NULL WHERE member_id = ?", [$id]);
        logAdmin('member.deleted', 'member', $id, memberName($m) . ' ' . $m['email'] . ' (bulk)');
        $n++;
    }
    flash('success', "$n application(s) deleted.");
    redirect('/admin/members.php?' . http_build_query(array_filter(['status' => $status, 'category' => $category, 'state' => $state, 'q' => $q, 'dues' => $dues])));
}

// CSV export of the current filter
if (($_GET['export'] ?? '') === 'csv') {
    logAdmin('members.export', null, null, $where ?: 'all');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ampon-members-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Membership no', 'Category', 'Status', 'Title', 'Surname', 'First/other names', 'Organisation', 'Email', 'Phone', 'State', 'Employer', 'Certificate class', 'Post-training centre', 'Institution', "Dues years owed (to $year)", 'Dues owed (NGN)', 'Approved', 'Registered']);
    foreach (dbAll("SELECT m.*, $owedSql AS owed FROM am_members m $where ORDER BY m.surname, m.first_name", $p) as $m) {
        fputcsv($out, [$m['membership_no'], categoryLabel($m['category']), statusLabel($m['status']), $m['title'], $m['surname'], $m['first_name'], $m['org_name'], $m['email'], $m['phone'], $m['state'], $m['employer'], $m['cert_class'], $m['post_training_centre'], $m['institution'], $m['status'] === 'approved' ? (int)$m['owed'] : '', $m['status'] === 'approved' ? (int)$m['owed'] * duesAmount($m['category']) : '', $m['approved_at'], $m['created_at']]);
    }
    exit;
}

$counts = array_column(dbAll("SELECT status, COUNT(*) n FROM am_members GROUP BY status"), 'n', 'status');
$total  = (int)dbValue("SELECT COUNT(*) FROM am_members m $where", $p);
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = 30;
$rows   = dbAll("SELECT m.*, $owedSql AS owed FROM am_members m $where ORDER BY FIELD(m.status, 'pending') DESC, m.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$qs     = fn(array $over) => '?' . http_build_query(array_filter(array_merge(['status' => $status, 'category' => $category, 'state' => $state, 'q' => $q, 'dues' => $dues], $over), fn($v) => $v !== '' && $v !== null));

$adminPageTitle = 'Members';
$adminActive = 'members';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-tabs">
  <a href="<?= $qs(['status' => '', 'page' => null]) ?>" class="<?= $status === '' ? 'active' : '' ?>">All <span><?= array_sum($counts) ?></span></a>
  <?php foreach (MEMBER_STATUSES as $k => [$label]): ?><a href="<?= $qs(['status' => $k, 'page' => null]) ?>" class="<?= $status === $k ? 'active' : '' ?>"><?= e($label) ?> <span><?= (int)($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
</div>

<div class="am-card">
  <form class="am-filters" method="get">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input class="am-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email, number, phone, employer…">
    <select class="am-select" name="category" data-autosubmit><option value="">All categories</option><?php foreach (MEMBER_CATEGORIES as $k => $c): ?><option value="<?= $k ?>"<?= $k === $category ? ' selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select>
    <select class="am-select" name="state" data-autosubmit><option value="">All states</option><?php foreach (NG_STATES as $s): ?><option<?= $s === $state ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <select class="am-select" name="dues" data-autosubmit><option value="">Dues: any</option><option value="paid"<?= $dues === 'paid' ? ' selected' : '' ?>>Up to date</option><option value="unpaid"<?= $dues === 'unpaid' ? ' selected' : '' ?>>Owing</option></select>
    <button class="am-btn am-btn-outline"><i class="fa fa-search"></i> Filter</button>
    <span style="margin-left:auto;display:flex;gap:8px">
      <a class="am-btn am-btn-outline" href="<?= $qs(['export' => 'csv']) ?>"><i class="fa fa-download"></i> Export CSV</a>
      <a class="am-btn am-btn-outline" href="/admin/import.php"><i class="fa fa-upload"></i> Import</a>
      <a class="am-btn am-btn-primary" href="/admin/member.php?new=1"><i class="fa fa-plus"></i> Add member</a>
    </span>
  </form>

  <form method="post" id="bulk">
    <?= csrfField() ?>
    <div class="am-table-wrap">
    <table class="am-table">
      <tr><th style="width:28px"><input type="checkbox" onclick="document.querySelectorAll('.pick').forEach(c=>c.checked=this.checked)" aria-label="Select all"></th><th>Member</th><th>Number</th><th>Category</th><th>State · employer</th><th>Status</th><th>Dues</th><th>Registered</th></tr>
      <?php foreach ($rows as $m): ?>
        <tr>
          <td><?php if (in_array($m['status'], ['pending', 'unverified'], true)): ?><input class="pick" type="checkbox" name="ids[]" value="<?= (int)$m['id'] ?>" aria-label="Select"><?php endif; ?></td>
          <td><a href="/admin/member.php?id=<?= (int)$m['id'] ?>"><strong><?= e(memberName($m)) ?></strong></a><br><small><?= e($m['email']) ?></small></td>
          <td><?= e($m['membership_no'] ?: '—') ?></td>
          <td><?= e(categoryLabel($m['category'])) ?></td>
          <td><?= e($m['state'] ?: '—') ?><br><small><?= e($m['category'] === 'student' ? $m['institution'] : ($m['employer'] ?: '')) ?></small></td>
          <td><span class="am-badge am-badge-<?= e(statusTone($m['status'])) ?>"><?= e(statusLabel($m['status'])) ?></span></td>
          <td><?= $m['status'] !== 'approved' ? '<small class="am-muted">—</small>' : ((int)$m['owed'] === 0 ? '<span class="am-badge am-badge-success">Up to date</span>' : '<span class="am-badge am-badge-warning" title="' . e(money((int)$m['owed'] * duesAmount($m['category']))) . '">Owes ' . (int)$m['owed'] . ' yr' . ((int)$m['owed'] === 1 ? '' : 's') . '</span>') ?></td>
          <td><small><?= e(niceDate($m['created_at'])) ?></small></td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
    <?php if (!$rows): ?><p class="am-empty">No members match these filters.</p><?php endif; ?>
    <div class="am-filters" style="margin-top:14px">
      <button class="am-btn am-btn-primary am-btn-sm" name="action" value="approve" data-confirm="Approve the selected applications and email each member their number?"><i class="fa fa-check"></i> Approve selected</button>
      <?php if (adminCan('users')): ?><button class="am-btn am-btn-danger am-btn-sm" name="action" value="delete" data-confirm="Permanently delete the selected applications? Use this for spam sign-ups."><i class="fa fa-trash"></i> Delete selected</button><?php endif; ?>
      <span class="am-muted" style="margin-left:auto"><?= number_format($total) ?> member(s)</span>
      <?php if ($total > $per): ?>
        <?php if ($page > 1): ?><a class="am-btn am-btn-outline am-btn-sm" href="<?= $qs(['page' => $page - 1]) ?>">← Previous</a><?php endif; ?>
        <span class="am-muted">Page <?= $page ?> of <?= (int)ceil($total / $per) ?></span>
        <?php if ($page * $per < $total): ?><a class="am-btn am-btn-outline am-btn-sm" href="<?= $qs(['page' => $page + 1]) ?>">Next →</a><?php endif; ?>
      <?php endif; ?>
    </div>
  </form>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
