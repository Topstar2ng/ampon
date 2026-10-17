<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$year = (int)date('Y');
$s = dbOne("SELECT
    (SELECT COUNT(*) FROM am_members WHERE status = 'approved') approved,
    (SELECT COUNT(*) FROM am_members WHERE status = 'pending') pending,
    (SELECT COUNT(*) FROM am_members WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) new_month,
    (SELECT COALESCE(SUM(amount),0) FROM am_payments WHERE status = 'paid' AND type = 'dues' AND YEAR(paid_at) = ?) dues,
    (SELECT COALESCE(SUM(amount),0) FROM am_payments WHERE status = 'paid' AND type = 'donation' AND YEAR(paid_at) = ?) donations,
    (SELECT COUNT(*) FROM am_payments WHERE status = 'pledged') pledges,
    (SELECT COUNT(*) FROM am_messages WHERE status = 'new') messages,
    (SELECT COUNT(*) FROM am_subscribers WHERE status = 'active') subscribers,
    (SELECT COUNT(*) FROM am_analytics WHERE is_bot = 0 AND created_at > NOW() - INTERVAL 30 DAY) views,
    (SELECT COUNT(DISTINCT ip_hash) FROM am_analytics WHERE is_bot = 0 AND created_at > NOW() - INTERVAL 30 DAY) visitors", [$year, $year]) ?? [];

$days = [];
for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach (dbAll("SELECT DATE(created_at) d, COUNT(*) n FROM am_analytics WHERE is_bot = 0 AND created_at > CURDATE() - INTERVAL 29 DAY GROUP BY d") as $r) $days[$r['d']] = (int)$r['n'];
$max = max(1, ...array_values($days));

$pending  = dbAll("SELECT * FROM am_members WHERE status = 'pending' ORDER BY created_at ASC LIMIT 6");
$payments = dbAll("SELECT * FROM am_payments ORDER BY created_at DESC LIMIT 6");
$activity = dbAll("SELECT * FROM am_activity_log ORDER BY id DESC LIMIT 8");

$adminPageTitle = 'Dashboard';
$adminActive = 'dashboard';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-stats">
  <a class="am-stat" href="/admin/members.php?status=approved"><span class="am-stat-icon green"><i class="fa fa-id-card-o"></i></span><div><h3><?= number_format((int)$s['approved']) ?></h3><p>Approved members</p></div></a>
  <a class="am-stat" href="/admin/members.php?status=pending"><span class="am-stat-icon amber"><i class="fa fa-user-plus"></i></span><div><h3><?= (int)$s['pending'] ?></h3><p>Awaiting approval</p></div></a>
  <a class="am-stat" href="/admin/payments.php?type=dues"><span class="am-stat-icon navy"><i class="fa fa-money"></i></span><div><h3><?= e(money($s['dues'])) ?></h3><p>Dues collected in <?= $year ?></p></div></a>
  <a class="am-stat" href="/admin/payments.php?type=donation"><span class="am-stat-icon green"><i class="fa fa-heart"></i></span><div><h3><?= e(money($s['donations'])) ?></h3><p>Donations in <?= $year ?></p></div></a>
  <a class="am-stat" href="/admin/inbox.php"><span class="am-stat-icon sky"><i class="fa fa-inbox"></i></span><div><h3><?= (int)$s['messages'] ?></h3><p>New messages</p></div></a>
  <a class="am-stat" href="/admin/analytics.php"><span class="am-stat-icon navy"><i class="fa fa-eye"></i></span><div><h3><?= number_format((int)$s['views']) ?></h3><p>Page views · 30 days (<?= number_format((int)$s['visitors']) ?> visitors)</p></div></a>
</div>

<div class="am-card">
  <h2 class="am-card-title"><i class="fa fa-line-chart"></i> Website traffic — last 30 days <a class="am-right" href="/admin/analytics.php">Full analytics →</a></h2>
  <div class="am-bars">
    <?php foreach ($days as $d => $n): ?><div class="am-bar" style="height:<?= max(1, round($n / $max * 100)) ?>%"><span><?= e(date('j M', strtotime($d))) ?>: <?= $n ?></span></div><?php endforeach; ?>
  </div>
  <div class="am-bar-axis"><span><?= e(date('j M', strtotime(array_key_first($days)))) ?></span><span>Today</span></div>
</div>

<div class="am-grid am-grid-2">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-user-plus"></i> Applications awaiting approval <a class="am-right" href="/admin/members.php?status=pending">All →</a></h2>
    <?php if ($pending): ?>
      <table class="am-table"><?php foreach ($pending as $m): ?>
        <tr><td><a href="/admin/member.php?id=<?= (int)$m['id'] ?>"><strong><?= e(memberName($m)) ?></strong></a><br><small><?= e(categoryLabel($m['category'])) ?> · <?= e($m['state'] ?: '—') ?></small></td><td class="num"><small><?= e(niceDate($m['created_at'])) ?></small></td></tr>
      <?php endforeach; ?></table>
    <?php else: ?><p class="am-empty">No applications waiting. 🎉</p><?php endif; ?>
  </div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-money"></i> Latest payments <a class="am-right" href="/admin/payments.php">All →</a></h2>
    <?php if ($payments): ?>
      <table class="am-table"><?php foreach ($payments as $p): ?>
        <tr><td><strong><?= e($p['name'] ?: $p['email']) ?></strong><br><small><?= $p['type'] === 'dues' ? 'Dues ' . (int)$p['dues_year'] : 'Donation' ?> · <?= e($p['reference']) ?></small></td>
            <td class="num"><?= e(money($p['amount'])) ?><br><span class="am-badge am-badge-<?= e(PAYMENT_STATUSES[$p['status']][1] ?? 'muted') ?>"><?= e(PAYMENT_STATUSES[$p['status']][0] ?? $p['status']) ?></span></td></tr>
      <?php endforeach; ?></table>
    <?php else: ?><p class="am-empty">No payments yet.</p><?php endif; ?>
  </div>
</div>

<div class="am-grid am-grid-2">
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-history"></i> Recent activity <?php if (adminCan('settings')): ?><a class="am-right" href="/admin/activity.php">All →</a><?php endif; ?></h2>
    <ul class="am-timeline"><?php foreach ($activity as $a): ?><li><?= e($a['actor_name']) ?> · <strong><?= e($a['action']) ?></strong><?= $a['details'] ? ' — ' . e($a['details']) : '' ?><small><?= e(niceDate($a['created_at'], 'j M Y, H:i')) ?></small></li><?php endforeach; ?></ul>
  </div>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-check-square-o"></i> At a glance</h2>
    <dl class="am-dl">
      <dt>New applications this month</dt><dd><?= (int)$s['new_month'] ?></dd>
      <dt>Pledges to confirm</dt><dd><?= (int)$s['pledges'] ?> <?php if ($s['pledges']): ?><a href="/admin/payments.php?status=pledged">review</a><?php endif; ?></dd>
      <dt>Newsletter subscribers</dt><dd><?= (int)$s['subscribers'] ?></dd>
      <dt>Online payments</dt><dd><?= paystackEnabled() ? '<span class="am-badge am-badge-success">Paystack ' . (paystackTestMode() ? 'test mode' : 'live') . '</span>' : '<span class="am-badge am-badge-warning">Not set up</span> <a href="/admin/settings.php#payments">Add Paystack keys</a>' ?></dd>
      <dt>Membership dues</dt><dd><?php $set = array_filter(array_keys(MEMBER_CATEGORIES), fn($c) => duesAmount($c) > 0); echo $set ? count($set) . ' of 4 categories priced' : '<span class="am-badge am-badge-warning">Not priced</span> <a href="/admin/settings.php#dues">Set dues</a>'; ?></dd>
    </dl>
  </div>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
