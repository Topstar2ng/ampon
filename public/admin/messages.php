<?php
/**
 * Messages to members: broadcast to all approved members, one category, or a single member.
 * Members read them in the portal inbox (optionally also by email) and can reply.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$adminId = (int)$_SESSION['admin_id'];
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'send') {
        $subject = mb_substr(trim((string)($_POST['subject'] ?? '')), 0, 200);
        $body = cleanHtml((string)($_POST['body'] ?? ''));
        $to = (string)($_POST['to'] ?? 'all');
        $audience = 'all';
        if (str_starts_with($to, 'category:') && isset(MEMBER_CATEGORIES[substr($to, 9)])) $audience = $to;
        if ($to === 'member') {
            $q = trim((string)($_POST['member'] ?? ''));
            $m = $q !== '' ? dbOne("SELECT id FROM am_members WHERE email = ? OR membership_no = ? LIMIT 1", [strtolower($q), $q]) : null;
            if (!$m) { flash('error', 'No member found with that email or membership number.'); redirect('/admin/messages.php?new=1'); }
            $audience = 'member:' . $m['id'];
        }
        if ($subject === '' || trim(strip_tags($body)) === '') { flash('error', 'Enter a subject and a message.'); redirect('/admin/messages.php?new=1'); }
        $n = sendMemberMessage($subject, $body, $audience, !empty($_POST['email_copy']), $adminId);
        logAdmin('member_message.sent', null, null, "$subject → " . messageAudienceLabel($audience) . " ($n)");
        flash($n ? 'success' : 'error', $n ? "Message sent to $n member(s)" . (!empty($_POST['email_copy']) ? '; email copies are going out in the background, up to ' . (int)getSetting('mail_hourly_limit', '150') . ' an hour.' : '.') : 'No members match that audience.');
        redirect('/admin/messages.php');
    }
    if ($action === 'reply' && $id) {
        $body = mb_substr(trim((string)($_POST['body'] ?? '')), 0, 5000);
        $memberId = (int)($_POST['member_id'] ?? 0);
        $msg = dbOne("SELECT * FROM am_member_messages WHERE id = ?", [$id]);
        $m = dbOne("SELECT * FROM am_members WHERE id = ?", [$memberId]);
        if ($msg && $m && $body !== '' && dbValue("SELECT COUNT(*) FROM am_member_message_recipients WHERE message_id = ? AND member_id = ?", [$id, $memberId])) {
            dbRun("INSERT INTO am_member_message_replies (message_id, member_id, admin_id, body) VALUES (?,?,?,?)", [$id, $memberId, $adminId, $body]);
            dbRun("UPDATE am_member_message_recipients SET read_at = NULL WHERE message_id = ? AND member_id = ?", [$id, $memberId]);
            sendHtmlMail($m['email'], 'Re: ' . $msg['subject'], emailLayout('Re: ' . e($msg['subject']), '<p>' . nl2br(e($body)) . '</p>', 'Open my messages', url('/portal/messages?id=' . $id)));
            flash('success', 'Reply sent.');
        }
        redirect("/admin/messages.php?id=$id");
    }
}

$adminActive = 'messages';
$audiences = ['all' => 'All approved members'] + array_combine(array_map(fn($k) => "category:$k", array_keys(MEMBER_CATEGORIES)), array_map(fn($c) => $c['label'] . ' members only', MEMBER_CATEGORIES)) + ['member' => 'One member'];

if (isset($_GET['new'])) {
    $adminPageTitle = 'New message to members';
    $adminUsesEditor = true;
    include __DIR__ . '/includes/admin_head.php'; ?>
    <p style="margin-bottom:14px"><a href="/admin/messages.php">← Messages</a></p>
    <form method="post" class="am-card"><?= csrfField() ?><input type="hidden" name="action" value="send">
      <div class="am-grid am-grid-2">
        <div class="am-form-group"><label>Send to</label><select class="am-select" name="to" onchange="document.getElementById('one-member').style.display=this.value==='member'?'':'none'"><?php foreach ($audiences as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="am-form-group" id="one-member" style="display:none"><label>Member email or membership number</label><input class="am-input" name="member" placeholder="e.g. MMPN/20001 or name@example.com"></div>
      </div>
      <div class="am-form-group"><label>Subject</label><input class="am-input" name="subject" required maxlength="200"></div>
      <div class="am-form-group"><label>Message</label><div data-editor data-field="#bodyField"></div><input type="hidden" name="body" id="bodyField"></div>
      <label class="am-check" style="margin-bottom:14px"><input type="checkbox" name="email_copy" value="1" checked> Also email a copy to each member</label>
      <button class="am-btn am-btn-primary" data-confirm="Send this message?"><i class="fa fa-paper-plane"></i> Send</button>
      <p class="am-hint" style="margin-top:10px">For news to subscribers and the public, use the <a href="/admin/newsletter.php">Newsletter</a>. Messages here appear in each member’s portal inbox, and members can reply.</p>
    </form>
    <?php include __DIR__ . '/includes/admin_foot.php';
    exit;
}

if ($id) {
    $msg = dbOne("SELECT * FROM am_member_messages WHERE id = ?", [$id]);
    if (!$msg) redirect('/admin/messages.php');
    dbRun("UPDATE am_member_message_replies SET read_at = NOW() WHERE message_id = ? AND admin_id IS NULL AND read_at IS NULL", [$id]);
    $stats = dbOne("SELECT COUNT(*) n, COUNT(read_at) seen, COUNT(emailed_at) mailed FROM am_member_message_recipients WHERE message_id = ?", [$id]);
    $threads = [];
    foreach (dbAll("SELECT r.*, m.title, m.first_name, m.surname, m.org_name, m.category, m.membership_no FROM am_member_message_replies r JOIN am_members m ON m.id = r.member_id WHERE r.message_id = ? ORDER BY r.created_at", [$id]) as $r) $threads[(int)$r['member_id']][] = $r;
    $adminPageTitle = $msg['subject'];
    include __DIR__ . '/includes/admin_head.php'; ?>
    <p style="margin-bottom:14px"><a href="/admin/messages.php">← Messages</a></p>
    <div class="am-card">
      <p class="am-hint">To <?= e(messageAudienceLabel($msg['audience'])) ?> · sent <?= e(niceDate($msg['created_at'], 'j M Y, g:ia')) ?> · read by <?= (int)$stats['seen'] ?> of <?= (int)$stats['n'] ?><?= $msg['email_copy'] ? ' · emailed ' . (int)$stats['mailed'] . ' of ' . (int)$stats['n'] : '' ?></p>
      <div class="prose" style="margin-top:12px"><?= cleanHtml($msg['body']) ?></div>
    </div>
    <div class="am-card">
      <h2 class="am-card-title"><i class="fa fa-comments-o"></i> Replies from members</h2>
      <?php if (!$threads): ?><p class="am-empty">No replies yet.</p><?php endif; ?>
      <?php foreach ($threads as $memberId => $rows): ?>
        <div style="border-top:1px solid var(--am-border);padding:12px 0">
          <p><a href="/admin/member.php?id=<?= $memberId ?>"><strong><?= e(memberName($rows[0])) ?></strong></a> <small class="am-muted"><?= e((string)$rows[0]['membership_no']) ?></small></p>
          <?php foreach ($rows as $r): ?><div style="margin:8px 0 0 <?= $r['admin_id'] ? '24px' : '0' ?>;padding:10px 12px;border-radius:10px;background:<?= $r['admin_id'] ? '#EEF6F1' : '#F4F6F8' ?>"><small class="am-muted"><?= $r['admin_id'] ? 'AMPON' : 'Member' ?> · <?= e(niceDate($r['created_at'], 'j M, g:ia')) ?></small><br><?= nl2br(e($r['body'])) ?></div><?php endforeach; ?>
          <form method="post" class="am-filters" style="margin-top:8px"><?= csrfField() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="member_id" value="<?= $memberId ?>">
            <input class="am-input" name="body" placeholder="Reply to this member…" required><button class="am-btn am-btn-primary am-btn-sm">Reply</button></form>
        </div>
      <?php endforeach; ?>
    </div>
    <?php include __DIR__ . '/includes/admin_foot.php';
    exit;
}

$rows = dbAll("SELECT msg.*, (SELECT COUNT(*) FROM am_member_message_recipients r WHERE r.message_id = msg.id AND r.read_at IS NOT NULL) seen,
                      (SELECT COUNT(*) FROM am_member_message_replies x WHERE x.message_id = msg.id AND x.admin_id IS NULL) replies,
                      (SELECT COUNT(*) FROM am_member_message_replies x WHERE x.message_id = msg.id AND x.admin_id IS NULL AND x.read_at IS NULL) unread
               FROM am_member_messages msg ORDER BY msg.created_at DESC LIMIT 200");
$adminPageTitle = 'Messages to members';
include __DIR__ . '/includes/admin_head.php'; ?>
<div class="am-card">
  <div class="am-filters"><span class="am-hint">Messages land in members’ portal inboxes; members can reply.</span><a class="am-btn am-btn-primary" style="margin-left:auto" href="?new=1"><i class="fa fa-plus"></i> New message</a></div>
  <?php if ($rows): ?><div class="am-table-wrap"><table class="am-table">
    <tr><th>Subject</th><th>To</th><th class="num">Read</th><th class="num">Replies</th><th>Sent</th></tr>
    <?php foreach ($rows as $r): ?><tr>
      <td><a href="?id=<?= (int)$r['id'] ?>"><strong><?= e($r['subject']) ?></strong></a></td>
      <td><small><?= e(messageAudienceLabel($r['audience'])) ?></small></td>
      <td class="num"><?= (int)$r['seen'] ?> / <?= (int)$r['recipients'] ?></td>
      <td class="num"><?= (int)$r['replies'] ?><?= $r['unread'] ? ' <span class="am-badge am-badge-warning">' . (int)$r['unread'] . ' new</span>' : '' ?></td>
      <td><small><?= e(niceDate($r['created_at'], 'j M Y, g:ia')) ?></small></td>
    </tr><?php endforeach; ?>
  </table></div><?php else: ?><p class="am-empty">No messages sent yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
