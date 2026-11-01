<?php
/** Comments on news posts: approve visitors' comments, mark spam, delete, and reply as AMPON. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

const COMMENT_STATUSES = ['pending' => ['Awaiting approval', 'warning'], 'approved' => ['Approved', 'success'], 'spam' => ['Spam', 'muted']];
$status = array_key_exists($_GET['status'] ?? '', COMMENT_STATUSES) ? $_GET['status'] : (isset($_GET['status']) ? '' : 'pending');
$back = '/admin/comments.php?status=' . urlencode($status);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'reply') {
        $c = dbOne("SELECT * FROM am_post_comments WHERE id = ? AND parent_id IS NULL", [(int)($_POST['id'] ?? 0)]);
        $body = mb_substr(trim((string)($_POST['body'] ?? '')), 0, 3000);
        if ($c && $body !== '') {
            dbRun("UPDATE am_post_comments SET status = 'approved' WHERE id = ?", [(int)$c['id']]);
            dbRun("INSERT INTO am_post_comments (post_id, parent_id, admin_id, name, body, status) VALUES (?,?,?,?,?, 'approved')", [(int)$c['post_id'], (int)$c['id'], (int)$_SESSION['admin_id'], 'AMPON', $body]);
            logAdmin('comment.replied', 'post', (int)$c['post_id'], '');
            flash('success', 'Reply posted (and the comment approved).');
        }
        redirect($back);
    }
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $n = 0;
    foreach ($ids as $cid) {
        if ($action === 'delete') $n += (int)dbRun("DELETE FROM am_post_comments WHERE id = ? OR parent_id = ?", [$cid, $cid]) > 0;
        elseif (in_array($action, ['approved', 'spam'], true)) $n += (int)dbRun("UPDATE am_post_comments SET status = ? WHERE id = ?", [$action, $cid]) > 0;
    }
    if ($n) logAdmin('comments.' . $action, null, null, "$n comment(s)");
    flash($n ? 'success' : 'error', $n ? "$n comment(s) updated." : 'Select comments first.');
    redirect($back);
}

$counts = array_column(dbAll("SELECT status, COUNT(*) n FROM am_post_comments GROUP BY status"), 'n', 'status');
$rows = dbAll("SELECT c.*, p.title AS post_title, p.slug, par.name AS parent_name FROM am_post_comments c JOIN am_posts p ON p.id = c.post_id LEFT JOIN am_post_comments par ON par.id = c.parent_id"
    . ($status ? " WHERE c.status = ?" : '') . " ORDER BY c.created_at DESC LIMIT 300", $status ? [$status] : []);

$adminPageTitle = 'Comments';
$adminActive = 'comments';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-tabs">
  <?php foreach (COMMENT_STATUSES as $k => [$l]): ?><a href="?status=<?= $k ?>" class="<?= $status === $k ? 'active' : '' ?>"><?= $l ?> <span><?= (int)($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
  <a href="?status=" class="<?= $status === '' ? 'active' : '' ?>">All <span><?= array_sum($counts) ?></span></a>
</div>
<div class="am-card">
  <p class="am-hint">Members’ comments appear straight away; visitors’ comments wait here for approval. Turn comments or ratings off in <a href="/admin/settings.php#community">Settings → Community</a>.</p>
  <form method="post" id="bulk"><?= csrfField() ?></form>
  <?php if ($rows): ?><div class="am-table-wrap"><table class="am-table">
    <tr><th style="width:28px"><input type="checkbox" onclick="document.querySelectorAll('.pick').forEach(c=>c.checked=this.checked)" aria-label="Select all"></th><th>Comment</th><th>On</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $c): ?><tr>
      <td><input class="pick" type="checkbox" name="ids[]" value="<?= (int)$c['id'] ?>" form="bulk" aria-label="Select"></td>
      <td><strong><?= e($c['name']) ?></strong> <small class="am-muted"><?= e((string)$c['email']) ?><?= $c['member_id'] ? ' · member' : '' ?> · <?= e(niceDate($c['created_at'], 'j M Y, H:i')) ?></small>
        <?= $c['parent_name'] ? '<br><small>Reply to ' . e($c['parent_name']) . '</small>' : '' ?><br><?= nl2br(e(mb_strimwidth($c['body'], 0, 600, '…'))) ?></td>
      <td><a href="/news/<?= e($c['slug']) ?>#comments" target="_blank"><?= e(mb_strimwidth($c['post_title'], 0, 60, '…')) ?></a></td>
      <td><span class="am-badge am-badge-<?= COMMENT_STATUSES[$c['status']][1] ?>"><?= COMMENT_STATUSES[$c['status']][0] ?></span></td>
      <td style="min-width:200px"><?php if (!$c['parent_id'] && !$c['admin_id']): ?><form method="post" class="am-filters"><?= csrfField() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input class="am-input" name="body" placeholder="Reply as AMPON…" required><button class="am-btn am-btn-outline am-btn-sm">Reply</button></form><?php endif; ?></td>
    </tr><?php endforeach; ?>
  </table></div>
  <div class="am-filters" style="margin-top:14px">
    <button class="am-btn am-btn-primary am-btn-sm" form="bulk" name="action" value="approved"><i class="fa fa-check"></i> Approve</button>
    <button class="am-btn am-btn-outline am-btn-sm" form="bulk" name="action" value="spam"><i class="fa fa-ban"></i> Mark spam</button>
    <button class="am-btn am-btn-danger am-btn-sm" form="bulk" name="action" value="delete" data-confirm="Delete the selected comments and their replies?"><i class="fa fa-trash"></i> Delete</button>
  </div>
  <?php else: ?><p class="am-empty">No comments here.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
