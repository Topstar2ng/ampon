<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$id   = (int)($_GET['id'] ?? 0);
$edit = $id || isset($_GET['new']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete') {
        dbRun("DELETE FROM am_events WHERE id = ?", [$id]);
        logAdmin('event.deleted', 'event', $id);
        flash('success', 'Event deleted.');
        redirect('/admin/events.php');
    }
    $title = trim((string)($_POST['title'] ?? ''));
    $start = trim((string)($_POST['starts_at'] ?? ''));
    $back  = $id ? "/admin/events.php?id=$id" : '/admin/events.php?new=1';
    if ($title === '' || $start === '') { flash('error', 'Enter the event title and start date.'); redirect($back); }
    $image = (string)($_POST['current_image'] ?? '');
    if (!empty($_FILES['image']['name'])) {
        $up = uploadImage($_FILES['image'], 'events');
        if (isset($up['error'])) { flash('error', $up['error']); redirect($back); }
        $image = $up['path'];
    }
    $end = trim((string)($_POST['ends_at'] ?? ''));
    $reg = trim((string)($_POST['registration_url'] ?? ''));
    $vals = [
        $title, uniqueSlug('am_events', trim((string)($_POST['slug'] ?? '')) ?: $title, $id), mb_substr(trim((string)($_POST['summary'] ?? '')), 0, 400) ?: null,
        cleanHtml((string)($_POST['body'] ?? '')), $image ?: null, trim((string)($_POST['venue'] ?? '')) ?: null, trim((string)($_POST['city'] ?? '')) ?: null,
        date('Y-m-d H:i:s', strtotime($start)), $end !== '' ? date('Y-m-d H:i:s', strtotime($end)) : null,
        filter_var($reg, FILTER_VALIDATE_URL) ? $reg : null, ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft', !empty($_POST['featured']) ? 1 : 0,
    ];
    if ($id) {
        dbRun("UPDATE am_events SET title=?, slug=?, summary=?, body=?, image=?, venue=?, city=?, starts_at=?, ends_at=?, registration_url=?, status=?, featured=? WHERE id = ?", [...$vals, $id]);
        logAdmin('event.updated', 'event', $id, $title);
    } else {
        $id = (int)dbRun("INSERT INTO am_events (title, slug, summary, body, image, venue, city, starts_at, ends_at, registration_url, status, featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)", $vals);
        logAdmin('event.created', 'event', $id, $title);
    }
    flash('success', 'Event saved.');
    redirect("/admin/events.php?id=$id");
}

$adminActive = 'events';
if ($edit) {
    $ev = $id ? dbOne("SELECT * FROM am_events WHERE id = ?", [$id]) : null;
    if ($id && !$ev) redirect('/admin/events.php');
    $ev ??= ['title' => '', 'slug' => '', 'summary' => '', 'body' => '', 'image' => '', 'venue' => '', 'city' => '', 'starts_at' => '', 'ends_at' => '', 'registration_url' => '', 'status' => 'draft', 'featured' => 0];
    $dt = fn($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
    $adminPageTitle = $id ? 'Edit event' : 'New event';
    $adminUsesEditor = true;
    include __DIR__ . '/includes/admin_head.php';
    ?>
    <p style="margin-bottom:14px"><a href="/admin/events.php">← All events</a><?php if ($id && $ev['status'] === 'published'): ?> · <a href="/events/<?= e($ev['slug']) ?>" target="_blank">View on site ↗</a><?php endif; ?></p>
    <form method="post" enctype="multipart/form-data"><?= csrfField() ?>
    <div class="am-split">
      <div class="am-card">
        <div class="am-form-group"><label>Event title</label><input class="am-input" name="title" value="<?= e($ev['title']) ?>" data-slug-source="#slug" required style="font-size:18px;font-weight:600"></div>
        <div class="am-form-group"><label>URL</label><div style="display:flex;align-items:center;gap:6px"><span class="am-muted">/events/</span><input class="am-input" id="slug" name="slug" value="<?= e($ev['slug']) ?>"></div></div>
        <div class="am-form-row">
          <div class="am-form-group"><label>Starts</label><input class="am-input" type="datetime-local" name="starts_at" value="<?= $dt($ev['starts_at']) ?>" required><small>Set the time to 00:00 if it isn’t known yet.</small></div>
          <div class="am-form-group"><label>Ends <small style="display:inline">(optional)</small></label><input class="am-input" type="datetime-local" name="ends_at" value="<?= $dt($ev['ends_at']) ?>"></div>
        </div>
        <div class="am-form-row">
          <div class="am-form-group"><label>Venue</label><input class="am-input" name="venue" value="<?= e($ev['venue']) ?>"></div>
          <div class="am-form-group"><label>City</label><input class="am-input" name="city" value="<?= e($ev['city']) ?>"></div>
        </div>
        <div class="am-form-group"><label>Summary</label><textarea class="am-textarea" name="summary" maxlength="400" data-count-chars style="min-height:70px"><?= e($ev['summary']) ?></textarea></div>
        <div class="am-form-group"><label>Programme &amp; details</label><div data-editor data-field="#bodyField"><?= cleanHtml($ev['body']) ?></div><input type="hidden" name="body" id="bodyField"></div>
      </div>
      <div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-paper-plane"></i> Publish</h2>
          <div class="am-form-group"><label>Status</label><select class="am-select" name="status"><option value="draft">Draft</option><option value="published"<?= $ev['status'] === 'published' ? ' selected' : '' ?>>Published</option></select></div>
          <div class="am-form-group"><label>Registration / tickets link</label><input class="am-input" type="url" name="registration_url" value="<?= e($ev['registration_url']) ?>" placeholder="https://"></div>
          <label class="am-check" style="margin-bottom:14px"><input type="checkbox" name="featured" value="1"<?= $ev['featured'] ? ' checked' : '' ?>> Highlight on the home page</label>
          <button class="am-btn am-btn-primary am-btn-block"><i class="fa fa-save"></i> Save event</button>
        </div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-image"></i> Image</h2>
          <input type="hidden" name="current_image" value="<?= e($ev['image']) ?>">
          <div class="am-img-preview" id="imgPrev"><?php if ($ev['image']): ?><img src="<?= e($ev['image']) ?>" alt=""><?php endif; ?></div>
          <input class="am-input" type="file" name="image" accept="image/*" data-preview="#imgPrev" style="margin-top:8px">
        </div>
      </div>
    </div>
    </form>
    <?php if ($id): ?><form method="post"><?= csrfField() ?><button class="am-btn am-btn-danger am-btn-sm" name="action" value="delete" data-confirm="Delete this event?"><i class="fa fa-trash"></i> Delete event</button></form><?php endif; ?>
    <?php
    include __DIR__ . '/includes/admin_foot.php';
    exit;
}

$rows = dbAll("SELECT * FROM am_events ORDER BY starts_at DESC");
$adminPageTitle = 'Events';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-card">
  <div class="am-filters"><span class="am-muted"><?= count($rows) ?> event(s)</span><a class="am-btn am-btn-primary" style="margin-left:auto" href="?new=1"><i class="fa fa-plus"></i> New event</a></div>
  <div class="am-table-wrap"><table class="am-table">
    <tr><th>Event</th><th>Date</th><th>Where</th><th>Status</th></tr>
    <?php foreach ($rows as $r): $past = strtotime($r['ends_at'] ?: $r['starts_at']) < strtotime('today'); ?>
      <tr>
        <td><a href="?id=<?= (int)$r['id'] ?>"><strong><?= e($r['title']) ?></strong></a><?= $r['featured'] ? ' <span class="am-badge am-badge-info">Highlighted</span>' : '' ?></td>
        <td><?= e(eventDate($r)) ?><br><small><?= $past ? 'Past' : 'Upcoming' ?></small></td>
        <td><?= e(trim(($r['venue'] ?? '') . ', ' . ($r['city'] ?? ''), ', ')) ?></td>
        <td><?= $r['status'] === 'published' ? '<span class="am-badge am-badge-success">Published</span>' : '<span class="am-badge am-badge-muted">Draft</span>' ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="am-empty">No events yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
