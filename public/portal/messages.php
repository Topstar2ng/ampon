<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$m  = requireMember();
$id = (int)($_GET['id'] ?? 0);
$msg = $id ? dbOne("SELECT msg.*, r.read_at FROM am_member_messages msg JOIN am_member_message_recipients r ON r.message_id = msg.id AND r.member_id = ? WHERE msg.id = ?", [(int)$m['id'], $id]) : null;
if ($id && !$msg) redirect('/portal/messages');

if ($msg && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reply') {
    $body = mb_substr(trim((string)($_POST['body'] ?? '')), 0, 5000);
    if (!csrfValid()) flash('error', 'Your session expired. Please try again.');
    elseif ($body === '') flash('error', 'Write a reply first.');
    elseif (rateLimited('member_reply', 10, 60)) flash('error', 'Too many replies. Please wait a little.');
    else {
        dbRun("INSERT INTO am_member_message_replies (message_id, member_id, body) VALUES (?,?,?)", [$id, (int)$m['id'], $body]);
        notifyAdmin('Member reply: ' . $msg['subject'], '<p><strong>' . e(memberName($m)) . '</strong> replied:</p><p>' . nl2br(e($body)) . '</p>', 'Read and reply', url('/admin/messages.php?id=' . $id));
        flash('success', 'Your reply was sent to the secretariat.');
    }
    redirect("/portal/messages?id=$id");
}

if ($msg) {
    if (!$msg['read_at']) dbRun("UPDATE am_member_message_recipients SET read_at = NOW() WHERE message_id = ? AND member_id = ?", [$id, (int)$m['id']]);
    $replies = dbAll("SELECT * FROM am_member_message_replies WHERE message_id = ? AND member_id = ? ORDER BY created_at", [$id, (int)$m['id']]);
    portalTop($msg['subject'], 'messages', $m);
    ?>
    <p class="mb-m"><a href="/portal/messages">← All messages</a></p>
    <div class="form-card">
      <p class="muted small">From AMPON · <?= e(niceDate($msg['created_at'], 'j F Y, g:ia')) ?></p>
      <div class="prose mt-s"><?= cleanHtml($msg['body']) ?></div>
    </div>
    <?php foreach ($replies as $r): ?>
      <div class="form-card mt-s" style="<?= $r['admin_id'] ? '' : 'margin-left:24px' ?>">
        <p class="muted small"><?= $r['admin_id'] ? 'AMPON' : 'You' ?> · <?= e(niceDate($r['created_at'], 'j M Y, g:ia')) ?></p>
        <p class="mt-s"><?= nl2br(e($r['body'])) ?></p>
      </div>
    <?php endforeach; ?>
    <form method="post" class="form-card mt-m"><?= csrfField() ?><input type="hidden" name="action" value="reply">
      <div class="field"><label for="msg-reply">Reply to the secretariat</label><textarea id="msg-reply" name="body" rows="4" required maxlength="5000"></textarea></div>
      <button class="btn btn--green mt-s"><?= icon('send', 'icon icon--sm') ?>Send reply</button>
    </form>
    <?php
    portalBottom();
    exit;
}

$list = dbAll("SELECT msg.id, msg.subject, msg.created_at, r.read_at,
                      (SELECT COUNT(*) FROM am_member_message_replies x WHERE x.message_id = msg.id AND x.member_id = r.member_id) replies
               FROM am_member_message_recipients r JOIN am_member_messages msg ON msg.id = r.message_id
               WHERE r.member_id = ? ORDER BY msg.created_at DESC", [(int)$m['id']]);
portalTop('Messages', 'messages', $m);
?>
<div class="form-card">
  <?php if ($list): ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Subject</th><th>Date</th><th></th></tr></thead>
      <tbody><?php foreach ($list as $r): ?><tr>
        <td><a href="/portal/messages?id=<?= (int)$r['id'] ?>"><?= $r['read_at'] ? e($r['subject']) : '<strong>' . e($r['subject']) . '</strong>' ?></a><?= $r['replies'] ? ' <span class="muted small">· ' . (int)$r['replies'] . ' repl' . ($r['replies'] == 1 ? 'y' : 'ies') . '</span>' : '' ?></td>
        <td><?= e(niceDate($r['created_at'])) ?></td>
        <td><?= $r['read_at'] ? '' : '<span class="pill pill--amber">New</span>' ?></td>
      </tr><?php endforeach; ?></tbody>
    </table></div>
  <?php else: ?><p class="muted">No messages yet. Announcements from the secretariat will appear here.</p><?php endif; ?>
</div>
<?php portalBottom();
