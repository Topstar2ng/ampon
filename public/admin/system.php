<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/database/migrate.php';
requireAdmin();

$results = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'migrate') {
    $results = amRunMigrations(db());
    logAdmin('system.migrate', null, null, count($results) . ' migration(s)');
}

$pending = amPendingMigrations(db());
$applied = dbAll("SELECT * FROM am_migrations ORDER BY id DESC");
$mail    = dbAll("SELECT * FROM am_email_log ORDER BY id DESC LIMIT 25");
$diskFree = @disk_free_space(__DIR__);
$dataOk  = is_dir(DATA_DIR) && is_writable(DATA_DIR);
$upOk    = is_writable(dirname(__DIR__) . '/uploads');
$cronLast = getSetting('cron_last_run');
$checks = [
    'PHP version' => [PHP_VERSION, version_compare(PHP_VERSION, '8.1', '>=')],
    'Database' => [mysqli_get_server_info(db()), true],
    'Private data folder' => [$dataOk ? 'Writable (outside the web root)' : 'Not writable: ' . DATA_DIR, $dataOk],
    'Uploads folder' => [$upOk ? 'Writable' : 'Not writable', $upOk],
    'cURL (Paystack)' => [function_exists('curl_init') ? 'Available' : 'Missing', function_exists('curl_init')],
    'Scheduled job (cron)' => [$cronLast ? 'Last ran ' . niceDate($cronLast, 'j M Y, H:i') : 'Not yet run — see the README', $cronLast && strtotime($cronLast) > time() - 1800],
    'Upload limit' => [ini_get('upload_max_filesize') . ' per file', true],
    'Free disk space' => [$diskFree ? round($diskFree / 1073741824, 1) . ' GB' : 'n/a', true],
];

$adminPageTitle = 'System';
$adminActive = 'system';
include __DIR__ . '/includes/admin_head.php';
?>
<?php if ($results !== null): ?>
  <div class="am-alert am-alert-<?= in_array(false, array_column($results, 'ok'), true) ? 'error' : 'success' ?>"><span><?= $results ? implode('<br>', array_map(fn($r) => ($r['ok'] ? '✓ ' : '✕ ') . e($r['name']) . ' — ' . e($r['message']), $results)) : 'Nothing to update.' ?></span></div>
<?php endif; ?>
<div class="am-grid am-grid-2">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-heartbeat"></i> Health</h2>
    <dl class="am-dl"><?php foreach ($checks as $k => [$v, $ok]): ?><dt><?= e($k) ?></dt><dd><?= $ok ? '<span style="color:var(--am-success)">●</span>' : '<span style="color:var(--am-danger)">●</span>' ?> <?= e($v) ?></dd><?php endforeach; ?></dl>
  </div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-database"></i> Database updates</h2>
    <?php if ($pending): ?>
      <p><?= count($pending) ?> update(s) waiting: <?= e(implode(', ', array_map(fn($f) => basename($f, '.php'), $pending))) ?></p>
      <form method="post" style="margin-top:12px"><?= csrfField() ?><button class="am-btn am-btn-primary" name="action" value="migrate" data-confirm="Run the pending database updates now?"><i class="fa fa-play"></i> Run updates</button></form>
    <?php else: ?><p><span class="am-badge am-badge-success">Up to date</span></p><?php endif; ?>
    <ul class="am-timeline" style="margin-top:14px"><?php foreach ($applied as $a): ?><li><?= e($a['migration']) ?><small><?= e(niceDate($a['applied_at'], 'j M Y, H:i')) ?></small></li><?php endforeach; ?></ul>
  </div>
</div>
<div class="am-card">
  <h2 class="am-card-title"><i class="fa fa-envelope-o"></i> Email log (latest 25)</h2>
  <table class="am-table"><tr><th>When</th><th>To</th><th>Subject</th><th>Result</th></tr>
  <?php foreach ($mail as $m): ?><tr><td><small><?= e(niceDate($m['created_at'], 'j M Y, H:i')) ?></small></td><td><?= e($m['to_email']) ?></td><td><?= e($m['subject']) ?></td><td><?= $m['status'] === 'sent' ? '<span class="am-badge am-badge-success">Sent</span>' : '<span class="am-badge am-badge-danger" title="' . e($m['error']) . '">Failed</span><br><small>' . e($m['error']) . '</small>' ?></td></tr><?php endforeach; ?>
  </table>
  <?php if (!$mail): ?><p class="am-empty">No emails sent yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
