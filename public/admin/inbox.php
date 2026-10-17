<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

const MESSAGE_FORMS = ['contact' => 'Contact', 'partner' => 'Partnership', 'donation' => 'Donation notice'];
const MESSAGE_STATUSES = ['new' => ['New', 'warning'], 'read' => ['Read', 'muted'], 'replied' => ['Replied', 'success'], 'archived' => ['Archived', 'muted']];

$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = dbOne("SELECT * FROM am_messages WHERE id = ?", [(int)($_POST['id'] ?? 0)]);
    $action = (string)($_POST['action'] ?? '');
    if ($msg && $action === 'reply') {
        $body = trim((string)($_POST['body'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? '')) ?: 'Re: your message to AMPON';
        if ($body === '') { flash('error', 'Write a reply first.'); redirect("/admin/inbox.php?id={$msg['id']}"); }
        $html = '<p>' . nl2br(e($body)) . '</p><p style="color:#627280;margin-top:24px">— ' . e($_SESSION['admin_name'] ?? 'AMPON') . ', AMPON Secretariat</p>'
              . ($msg['message'] ? '<hr style="border:0;border-top:1px solid #DFE6EA;margin:24px 0"><p style="color:#627280;font-size:13px">You wrote:</p><blockquote style="color:#627280;font-size:13px;border-left:3px solid #DFE6EA;margin:0;padding-left:12px">' . nl2br(e($msg['message'])) . '</blockquote>' : '');
        $ok = sendHtmlMail($msg['email'], $subject, emailLayout(e($subject), $html), org('email'));
        if ($ok) {
            dbRun("UPDATE am_messages SET status = 'replied', notes = CONCAT_WS('\n\n', notes, ?) WHERE id = ?", ['[' . date('j M Y H:i') . ' reply by ' . ($_SESSION['admin_name'] ?? 'admin') . "]\n" . $body, (int)$msg['id']]);
            logAdmin('message.replied', 'message', (int)$msg['id']);
            flash('success', 'Reply sent to ' . $msg['email'] . '.');
        } else {
            flash('error', 'The email could not be sent. Check the mail settings.');
        }
        redirect("/admin/inbox.php?id={$msg['id']}");
    }
    if ($msg && isset(MESSAGE_STATUSES[$action])) {
        dbRun("UPDATE am_messages SET status = ? WHERE id = ?", [$action, (int)$msg['id']]);
        flash('success', 'Marked as ' . strtolower(MESSAGE_STATUSES[$action][0]) . '.');
    }
    if ($msg && $action === 'notes') {
        dbRun("UPDATE am_messages SET notes = ? WHERE id = ?", [trim((string)($_POST['notes'] ?? '')), (int)$msg['id']]);
        flash('success', 'Notes saved.');
        redirect("/admin/inbox.php?id={$msg['id']}");
    }
    if ($msg && $action === 'delete') {
        dbRun("DELETE FROM am_messages WHERE id = ?", [(int)$msg['id']]);
        logAdmin('message.deleted', 'message', (int)$msg['id'], $msg['email']);
        flash('success', 'Message deleted.');
    }
    redirect('/admin/inbox.php' . (!empty($_POST['back']) ? '?' . $_POST['back'] : ''));
}

$adminActive = 'inbox';
if ($id) {
    $msg = dbOne("SELECT * FROM am_messages WHERE id = ?", [$id]);
    if (!$msg) redirect('/admin/inbox.php');
    if ($msg['status'] === 'new') { dbRun("UPDATE am_messages SET status = 'read' WHERE id = ?", [$id]); $msg['status'] = 'read'; }
    $adminPageTitle = $msg['subject'] ?: (MESSAGE_FORMS[$msg['form']] ?? 'Message') . ' from ' . ($msg['name'] ?: $msg['email']);
    include __DIR__ . '/includes/admin_head.php';
    $fields = ['Name' => $msg['name'], 'Email' => $msg['email'], 'Phone' => $msg['phone'], 'Organisation' => $msg['organisation'], 'Topic' => $msg['topic'],
               'Interest' => $msg['interest'], 'Budget' => $msg['budget'], 'Amount' => $msg['amount'], 'Purpose' => $msg['purpose'], 'Received' => niceDate($msg['created_at'], 'j M Y, H:i')];
    ?>
    <p style="margin-bottom:14px"><a href="/admin/inbox.php">← Inbox</a></p>
    <div class="am-split">
      <div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-envelope-open-o"></i> <?= e(MESSAGE_FORMS[$msg['form']] ?? $msg['form']) ?> <span class="am-badge am-badge-<?= MESSAGE_STATUSES[$msg['status']][1] ?>"><?= MESSAGE_STATUSES[$msg['status']][0] ?></span></h2>
          <dl class="am-dl"><?php foreach ($fields as $k => $v): if ($v === null || $v === '') continue; ?><dt><?= e($k) ?></dt><dd><?= $k === 'Email' ? '<a href="mailto:' . e($v) . '">' . e($v) . '</a>' : e($v) ?></dd><?php endforeach; ?></dl>
          <?php if ($msg['message']): ?><div style="margin-top:18px;padding:16px;background:#F8FAF9;border-radius:10px;white-space:pre-wrap"><?= e($msg['message']) ?></div><?php endif; ?>
          <?php if ($msg['form'] === 'donation'): ?><p class="am-hint" style="margin-top:12px">When the transfer arrives, confirm it under <a href="/admin/payments.php?status=pledged">Payments → Pledged</a>.</p><?php endif; ?>
        </div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-reply"></i> Reply by email</h2>
          <form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="reply">
            <div class="am-form-group"><label>Subject</label><input class="am-input" name="subject" value="Re: <?= e($msg['subject'] ?: 'your message to AMPON') ?>"></div>
            <div class="am-form-group"><label>Message</label><textarea class="am-textarea" name="body" style="min-height:180px" placeholder="Dear <?= e(strtok((string)$msg['name'], ' ') ?: 'colleague') ?>,"></textarea></div>
            <button class="am-btn am-btn-primary"><i class="fa fa-send"></i> Send reply</button>
            <small>Sent from <?= e(MAIL_FROM) ?>; replies go to <?= e(org('email')) ?>.</small>
          </form>
        </div>
      </div>
      <div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-tag"></i> Status</h2>
          <form method="post" style="display:flex;gap:6px;flex-wrap:wrap"><?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="">
            <?php foreach (MESSAGE_STATUSES as $k => [$l]): if ($k === $msg['status']) continue; ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="<?= $k ?>">Mark <?= strtolower($l) ?></button><?php endforeach; ?>
            <button class="am-btn am-btn-danger am-btn-sm" name="action" value="delete" data-confirm="Delete this message?"><i class="fa fa-trash"></i></button>
          </form>
        </div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-sticky-note-o"></i> Notes &amp; replies</h2>
          <form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="notes">
            <textarea class="am-textarea" name="notes" style="min-height:160px"><?= e($msg['notes']) ?></textarea>
            <button class="am-btn am-btn-outline am-btn-sm" style="margin-top:8px">Save notes</button>
          </form>
        </div>
      </div>
    </div>
    <?php
    include __DIR__ . '/includes/admin_foot.php';
    exit;
}

$status = isset(MESSAGE_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$form   = isset(MESSAGE_FORMS[$_GET['form'] ?? '']) ? $_GET['form'] : '';
$q      = trim((string)($_GET['q'] ?? ''));
$w = [$status ? 'status = ?' : "status <> 'archived'"]; $p = $status ? [$status] : [];
if ($form) { $w[] = 'form = ?'; $p[] = $form; }
if ($q !== '') { $w[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ? OR organisation LIKE ?)'; array_push($p, ...array_fill(0, 5, "%$q%")); }
$rows = dbAll("SELECT * FROM am_messages WHERE " . implode(' AND ', $w) . " ORDER BY created_at DESC LIMIT 200", $p);
$counts = array_column(dbAll("SELECT status, COUNT(*) n FROM am_messages GROUP BY status"), 'n', 'status');

$adminPageTitle = 'Inbox';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-tabs">
  <a href="?" class="<?= !$status ? 'active' : '' ?>">Open</a>
  <?php foreach (MESSAGE_STATUSES as $k => [$l]): ?><a href="?status=<?= $k ?>" class="<?= $status === $k ? 'active' : '' ?>"><?= $l ?> <span><?= (int)($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
</div>
<div class="am-card">
  <form class="am-filters" method="get">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input class="am-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search messages…">
    <select class="am-select" name="form" data-autosubmit><option value="">All forms</option><?php foreach (MESSAGE_FORMS as $k => $l): ?><option value="<?= $k ?>"<?= $k === $form ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
    <button class="am-btn am-btn-outline"><i class="fa fa-search"></i> Search</button>
  </form>
  <div class="am-table-wrap"><table class="am-table">
    <tr><th>From</th><th>Subject</th><th>Form</th><th>Status</th><th>Received</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr style="<?= $r['status'] === 'new' ? 'font-weight:600' : '' ?>">
        <td><a href="?id=<?= (int)$r['id'] ?>"><?= e($r['name'] ?: $r['email']) ?></a><br><small><?= e($r['organisation'] ?: $r['email']) ?></small></td>
        <td><?= e($r['subject'] ?: ($r['interest'] ?: ($r['purpose'] ?: '—'))) ?><br><small><?= e(mb_strimwidth((string)$r['message'], 0, 90, '…')) ?></small></td>
        <td><?= e(MESSAGE_FORMS[$r['form']] ?? $r['form']) ?></td>
        <td><span class="am-badge am-badge-<?= MESSAGE_STATUSES[$r['status']][1] ?>"><?= MESSAGE_STATUSES[$r['status']][0] ?></span></td>
        <td><small><?= e(niceDate($r['created_at'], 'j M Y, H:i')) ?></small></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="am-empty">No messages here.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
