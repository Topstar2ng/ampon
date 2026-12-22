<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$tab = ($_GET['tab'] ?? '') === 'subscribers' ? 'subscribers' : 'campaigns';
$id  = (int)($_GET['id'] ?? 0);
$me  = currentAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (in_array($action, ['save', 'test', 'send'], true)) {
        $subject = trim((string)($_POST['subject'] ?? ''));
        if ($subject === '') { flash('error', 'Add a subject line.'); redirect('/admin/newsletter.php?' . ($id ? "id=$id" : 'new=1')); }
        $nl = $id ? dbOne("SELECT * FROM am_newsletters WHERE id = ?", [$id]) : null;
        if ($nl && $nl['status'] !== 'draft') { flash('error', 'This newsletter has already been sent.'); redirect("/admin/newsletter.php?id=$id"); }
        $vals = [$subject, trim((string)($_POST['preheader'] ?? '')) ?: null, cleanHtml((string)($_POST['body'] ?? '')), array_key_exists($_POST['audience'] ?? '', NEWSLETTER_AUDIENCES) ? $_POST['audience'] : 'subscribers'];
        if ($id) dbRun("UPDATE am_newsletters SET subject=?, preheader=?, body=?, audience=? WHERE id = ?", [...$vals, $id]);
        else $id = (int)dbRun("INSERT INTO am_newsletters (subject, preheader, body, audience, created_by) VALUES (?,?,?,?,?)", [...$vals, (int)$me['id']]);
        $nl = dbOne("SELECT * FROM am_newsletters WHERE id = ?", [$id]);
        if ($action === 'test') {
            $ok = sendHtmlMail($me['email'], '[TEST] ' . $nl['subject'], newsletterHtml($nl, 'test0000000000000000000000000000'));
            flash($ok ? 'success' : 'error', $ok ? 'Test sent to ' . $me['email'] . '.' : 'The test email could not be sent.');
        } elseif ($action === 'send') {
            $n = newsletterQueue($id);
            logAdmin('newsletter.sent', 'newsletter', $id, "$n recipients");
            flash('success', "Sending to $n recipient(s). Keep this page open, or let the scheduled job finish it.");
        } else {
            flash('success', 'Draft saved.');
        }
        redirect("/admin/newsletter.php?id=$id");
    }
    if ($action === 'delete_campaign') {
        dbRun("DELETE FROM am_newsletters WHERE id = ? AND status = 'draft'", [$id]);
        flash('success', 'Draft deleted.');
        redirect('/admin/newsletter.php');
    }
    if ($action === 'add_subscriber') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('error', 'Enter a valid email.');
        else {
            dbRun("INSERT INTO am_subscribers (email, name, status, token, source, confirmed_at) VALUES (?, ?, 'active', ?, 'admin', NOW()) ON DUPLICATE KEY UPDATE status = 'active', confirmed_at = NOW()",
                  [$email, trim((string)($_POST['name'] ?? '')) ?: null, bin2hex(random_bytes(16))]);
            flash('success', "$email added.");
        }
        redirect('/admin/newsletter.php?tab=subscribers');
    }
    if (in_array($action, ['unsubscribe', 'delete_subscriber'], true)) {
        $sid = (int)($_POST['sid'] ?? 0);
        $action === 'unsubscribe' ? dbRun("UPDATE am_subscribers SET status = 'unsubscribed' WHERE id = ?", [$sid]) : dbRun("DELETE FROM am_subscribers WHERE id = ?", [$sid]);
        flash('success', $action === 'unsubscribe' ? 'Unsubscribed.' : 'Deleted.');
        redirect('/admin/newsletter.php?tab=subscribers');
    }
}

if ($tab === 'subscribers' && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ampon-subscribers-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Email', 'Name', 'Status', 'Source', 'Confirmed', 'Signed up']);
    foreach (dbAll("SELECT * FROM am_subscribers ORDER BY created_at DESC") as $s) fputcsv($out, [$s['email'], $s['name'], $s['status'], $s['source'], $s['confirmed_at'], $s['created_at']]);
    exit;
}

$adminActive = 'newsletter';
$counts = dbOne("SELECT SUM(status='active') active, SUM(status='pending') pending, SUM(status='unsubscribed') unsub FROM am_subscribers");
$membersCount = (int)dbValue("SELECT COUNT(*) FROM am_members WHERE status = 'approved'");

if ($id || isset($_GET['new'])) {
    $nl = $id ? dbOne("SELECT * FROM am_newsletters WHERE id = ?", [$id]) : null;
    if ($id && !$nl) redirect('/admin/newsletter.php');
    $nl ??= ['subject' => '', 'preheader' => '', 'body' => '', 'audience' => 'subscribers', 'status' => 'draft', 'recipients' => 0, 'sent_count' => 0, 'failed_count' => 0];
    $draft = $nl['status'] === 'draft';
    $adminPageTitle = $id ? $nl['subject'] : 'New newsletter';
    $adminUsesEditor = $draft;
    include __DIR__ . '/includes/admin_head.php';
    ?>
    <p style="margin-bottom:14px"><a href="/admin/newsletter.php">← All newsletters</a></p>
    <?php if (!$draft): ?>
      <div class="am-card">
        <h2 class="am-card-title"><i class="fa fa-paper-plane"></i> <?= $nl['status'] === 'sending' ? 'Sending…' : 'Sent ' . e(niceDate($nl['sent_at'], 'j M Y, H:i')) ?></h2>
        <div class="am-meter"><span id="prog-label"><?= (int)$nl['sent_count'] ?> of <?= (int)$nl['recipients'] ?> sent<?= $nl['failed_count'] ? ', ' . (int)$nl['failed_count'] . ' failed' : '' ?></span><strong></strong>
          <div class="am-meter-track"><div class="am-meter-fill" id="prog" style="width:<?= $nl['recipients'] ? round(($nl['sent_count'] + $nl['failed_count']) / $nl['recipients'] * 100) : 100 ?>%"></div></div></div>
        <p class="am-hint">Audience: <?= e(NEWSLETTER_AUDIENCES[$nl['audience']]) ?></p>
      </div>
      <div class="am-card"><h2 class="am-card-title">Preview</h2><iframe srcdoc="<?= e(newsletterHtml($nl, null)) ?>" style="width:100%;height:640px;border:1px solid var(--am-border);border-radius:10px"></iframe></div>
      <?php if ($nl['status'] === 'sending') $adminFootScripts = '<script>(function step(){AM.post("/admin/ajax/newsletter_batch.php",{id:' . (int)$id . '}).then(function(j){if(!j.ok)return;document.getElementById("prog").style.width=j.pct+"%";document.getElementById("prog-label").textContent=j.label;if(j.remaining>0)setTimeout(step,j.paused?60000:500);else location.reload();});})();</script>'; ?>
    <?php else: ?>
      <form method="post"><?= csrfField() ?>
      <div class="am-split">
        <div class="am-card">
          <div class="am-form-group"><label>Subject line</label><input class="am-input" name="subject" value="<?= e($nl['subject']) ?>" required style="font-size:17px;font-weight:600"></div>
          <div class="am-form-group"><label>Preview text <small style="display:inline">(shown after the subject in most inboxes)</small></label><input class="am-input" name="preheader" maxlength="200" value="<?= e($nl['preheader']) ?>"></div>
          <div class="am-form-group"><label>Message</label><div data-editor data-field="#bodyField"><?= cleanHtml($nl['body']) ?></div><input type="hidden" name="body" id="bodyField"></div>
        </div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-users"></i> Audience</h2>
          <?php foreach (NEWSLETTER_AUDIENCES as $k => $l):
              $n = $k === 'subscribers' ? (int)$counts['active'] : ($k === 'members' ? $membersCount : (int)$counts['active'] + $membersCount); ?>
            <label class="am-check" style="margin-bottom:8px"><input type="radio" name="audience" value="<?= $k ?>"<?= $nl['audience'] === $k ? ' checked' : '' ?>> <?= e($l) ?> <span class="am-muted">(<?= $k === 'all' ? 'up to ' : '' ?><?= $n ?>)</span></label>
          <?php endforeach; ?>
          <div style="display:grid;gap:8px;margin-top:16px">
            <button class="am-btn am-btn-outline" name="action" value="save"><i class="fa fa-save"></i> Save draft</button>
            <button class="am-btn am-btn-outline" name="action" value="test"><i class="fa fa-flask"></i> Send me a test</button>
            <button class="am-btn am-btn-primary" name="action" value="send" data-confirm="Send this newsletter now? This can’t be undone."><i class="fa fa-paper-plane"></i> Send now</button>
          </div>
          <?php if ($id): ?><button class="am-btn am-btn-danger am-btn-sm" style="margin-top:16px" name="action" value="delete_campaign" data-confirm="Delete this draft?">Delete draft</button><?php endif; ?>
        </div>
      </div>
      </form>
    <?php endif; ?>
    <?php
    include __DIR__ . '/includes/admin_foot.php';
    exit;
}

$adminPageTitle = 'Newsletter';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-stats">
  <div class="am-stat"><span class="am-stat-icon green"><i class="fa fa-users"></i></span><div><h3><?= (int)$counts['active'] ?></h3><p>Active subscribers</p></div></div>
  <div class="am-stat"><span class="am-stat-icon amber"><i class="fa fa-clock-o"></i></span><div><h3><?= (int)$counts['pending'] ?></h3><p>Awaiting confirmation</p></div></div>
  <div class="am-stat"><span class="am-stat-icon navy"><i class="fa fa-id-card-o"></i></span><div><h3><?= $membersCount ?></h3><p>Approved members</p></div></div>
</div>
<div class="am-tabs"><a href="?" class="<?= $tab === 'campaigns' ? 'active' : '' ?>">Newsletters</a><a href="?tab=subscribers" class="<?= $tab === 'subscribers' ? 'active' : '' ?>">Subscribers</a></div>

<?php if ($tab === 'campaigns'): $rows = dbAll("SELECT * FROM am_newsletters ORDER BY created_at DESC"); ?>
<div class="am-card">
  <div class="am-filters"><a class="am-btn am-btn-primary" style="margin-left:auto" href="?new=1"><i class="fa fa-plus"></i> New newsletter</a></div>
  <table class="am-table"><tr><th>Subject</th><th>Audience</th><th>Status</th><th class="num">Sent</th><th>Date</th></tr>
  <?php foreach ($rows as $r): ?><tr><td><a href="?id=<?= (int)$r['id'] ?>"><strong><?= e($r['subject']) ?></strong></a></td><td><?= e(NEWSLETTER_AUDIENCES[$r['audience']] ?? $r['audience']) ?></td>
    <td><span class="am-badge am-badge-<?= $r['status'] === 'sent' ? 'success' : ($r['status'] === 'sending' ? 'warning' : 'muted') ?>"><?= e(ucfirst($r['status'])) ?></span></td>
    <td class="num"><?= (int)$r['sent_count'] ?><?= $r['recipients'] ? ' / ' . (int)$r['recipients'] : '' ?></td><td><small><?= e(niceDate($r['sent_at'] ?: $r['created_at'])) ?></small></td></tr><?php endforeach; ?>
  </table>
  <?php if (!$rows): ?><p class="am-empty">No newsletters yet.</p><?php endif; ?>
</div>
<?php else:
  $sq = trim((string)($_GET['q'] ?? ''));
  $subs = $sq !== '' ? dbAll("SELECT * FROM am_subscribers WHERE email LIKE ? OR name LIKE ? ORDER BY created_at DESC LIMIT 300", ["%$sq%", "%$sq%"]) : dbAll("SELECT * FROM am_subscribers ORDER BY created_at DESC LIMIT 300"); ?>
<div class="am-split">
<div class="am-card">
  <form class="am-filters" method="get"><input type="hidden" name="tab" value="subscribers"><input class="am-input" type="search" name="q" value="<?= e($sq) ?>" placeholder="Search…"><button class="am-btn am-btn-outline">Search</button>
    <a class="am-btn am-btn-outline" style="margin-left:auto" href="?tab=subscribers&export=csv"><i class="fa fa-download"></i> Export CSV</a></form>
  <table class="am-table"><tr><th>Email</th><th>Status</th><th>Source</th><th>Since</th><th></th></tr>
  <?php foreach ($subs as $s): ?><tr><td><strong><?= e($s['email']) ?></strong><?= $s['name'] ? '<br><small>' . e($s['name']) . '</small>' : '' ?></td>
    <td><span class="am-badge am-badge-<?= $s['status'] === 'active' ? 'success' : ($s['status'] === 'pending' ? 'warning' : 'muted') ?>"><?= e(ucfirst($s['status'])) ?></span></td>
    <td><?= e($s['source']) ?></td><td><small><?= e(niceDate($s['created_at'])) ?></small></td>
    <td><form method="post" class="am-actions"><?= csrfField() ?><input type="hidden" name="sid" value="<?= (int)$s['id'] ?>">
      <?php if ($s['status'] === 'active'): ?><button class="am-btn am-btn-outline am-btn-sm" name="action" value="unsubscribe">Unsubscribe</button><?php endif; ?>
      <button class="am-btn am-btn-outline am-btn-sm" name="action" value="delete_subscriber" data-confirm="Delete <?= e($s['email']) ?>?"><i class="fa fa-trash"></i></button></form></td></tr><?php endforeach; ?>
  </table>
  <?php if (!$subs): ?><p class="am-empty">No subscribers yet.</p><?php endif; ?>
</div>
<div class="am-card">
  <h2 class="am-card-title"><i class="fa fa-user-plus"></i> Add a subscriber</h2>
  <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="add_subscriber">
    <div class="am-form-group"><label>Email</label><input class="am-input" type="email" name="email" required></div>
    <div class="am-form-group"><label>Name</label><input class="am-input" name="name"></div>
    <button class="am-btn am-btn-primary">Add</button>
    <p class="am-hint" style="margin-top:10px">Only add people who have agreed to receive the newsletter. Website sign-ups confirm by email first.</p>
  </form>
</div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/admin_foot.php';
