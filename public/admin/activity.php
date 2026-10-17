<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$actor = in_array($_GET['actor'] ?? '', ['admin', 'member', 'system', 'public'], true) ? $_GET['actor'] : '';
$q = trim((string)($_GET['q'] ?? ''));
$w = []; $p = [];
if ($actor) { $w[] = 'actor_type = ?'; $p[] = $actor; }
if ($q !== '') { $w[] = '(actor_name LIKE ? OR action LIKE ? OR details LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
$rows = dbAll("SELECT * FROM am_activity_log " . ($w ? 'WHERE ' . implode(' AND ', $w) : '') . " ORDER BY id DESC LIMIT 300", $p);
$links = ['member' => '/admin/member.php?id=', 'post' => '/admin/news.php?id=', 'event' => '/admin/events.php?id=', 'message' => '/admin/inbox.php?id=', 'newsletter' => '/admin/newsletter.php?id='];

$adminPageTitle = 'Activity log';
$adminActive = 'activity';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-card">
  <form class="am-filters" method="get">
    <input class="am-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Person, action or detail…">
    <select class="am-select" name="actor" data-autosubmit><option value="">Everyone</option><?php foreach (['admin' => 'Admins', 'member' => 'Members', 'system' => 'System & Paystack', 'public' => 'Public'] as $k => $l): ?><option value="<?= $k ?>"<?= $k === $actor ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
    <button class="am-btn am-btn-outline">Filter</button>
  </form>
  <div class="am-table-wrap"><table class="am-table">
    <tr><th>When</th><th>Who</th><th>Action</th><th>Item</th><th>Details</th><th>IP</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr><td><small><?= e(niceDate($r['created_at'], 'j M Y, H:i')) ?></small></td><td><?= e($r['actor_name']) ?><br><small><?= e($r['actor_type']) ?></small></td><td><code><?= e($r['action']) ?></code></td>
        <td><?php if ($r['entity_type'] && $r['entity_id']): ?><?= isset($links[$r['entity_type']]) ? '<a href="' . $links[$r['entity_type']] . (int)$r['entity_id'] . '">' . e($r['entity_type']) . ' #' . (int)$r['entity_id'] . '</a>' : e($r['entity_type']) . ' #' . (int)$r['entity_id'] ?><?php endif; ?></td>
        <td><small><?= e($r['details']) ?></small></td><td><small><?= e($r['ip_address']) ?></small></td></tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="am-empty">Nothing logged yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
