<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$range = (int)($_GET['days'] ?? 30);
if (!in_array($range, [7, 30, 90, 365], true)) $range = 30;
$where = "is_bot = 0 AND created_at > NOW() - INTERVAL $range DAY";

$totals = dbOne("SELECT COUNT(*) views, COUNT(DISTINCT ip_hash) visitors FROM am_analytics WHERE $where") ?? ['views' => 0, 'visitors' => 0];
$bots   = (int)dbValue("SELECT COUNT(*) FROM am_analytics WHERE is_bot = 1 AND created_at > NOW() - INTERVAL $range DAY");

$series = [];
$bucket = $range > 90 ? 'month' : 'day';
if ($bucket === 'day') {
    for ($i = $range - 1; $i >= 0; $i--) $series[date('Y-m-d', strtotime("-$i day"))] = 0;
    foreach (dbAll("SELECT DATE(created_at) k, COUNT(*) n FROM am_analytics WHERE $where GROUP BY k") as $r) $series[$r['k']] = (int)$r['n'];
} else {
    for ($i = 11; $i >= 0; $i--) $series[date('Y-m', strtotime("first day of -$i month"))] = 0;
    foreach (dbAll("SELECT DATE_FORMAT(created_at, '%Y-%m') k, COUNT(*) n FROM am_analytics WHERE $where GROUP BY k") as $r) $series[$r['k']] = (int)$r['n'];
}
$max = max(1, ...array_values($series));

$top = fn(string $col, int $limit = 10) => dbAll("SELECT COALESCE(NULLIF($col, ''), '(unknown)') label, COUNT(*) n FROM am_analytics WHERE $where GROUP BY label ORDER BY n DESC LIMIT $limit");
$pages     = dbAll("SELECT page_url label, MAX(page_title) title, COUNT(*) n FROM am_analytics WHERE $where GROUP BY page_url ORDER BY n DESC LIMIT 15");
$sources   = $top('source_type');
$referrers = dbAll("SELECT referrer_domain label, COUNT(*) n FROM am_analytics WHERE $where AND referrer_domain IS NOT NULL AND source_type <> 'internal' GROUP BY label ORDER BY n DESC LIMIT 10");
$countries = $top('country');
$devices   = $top('device_type');
$browsers  = $top('browser', 6);
$botList   = dbAll("SELECT bot_name label, COUNT(*) n FROM am_analytics WHERE is_bot = 1 AND created_at > NOW() - INTERVAL $range DAY GROUP BY label ORDER BY n DESC LIMIT 8");

function meterList(array $rows, int $total): void
{
    if (!$rows) { echo '<p class="am-empty">No data yet.</p>'; return; }
    foreach ($rows as $r) {
        $pct = $total ? round($r['n'] / $total * 100) : 0;
        echo '<div class="am-meter"><span>' . e(ucfirst((string)$r['label'])) . '</span><strong>' . number_format((int)$r['n']) . ' <small class="am-muted">' . $pct . '%</small></strong><div class="am-meter-track"><div class="am-meter-fill" style="width:' . $pct . '%"></div></div></div>';
    }
}

$adminPageTitle = 'Analytics';
$adminActive = 'analytics';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-tabs">
  <?php foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '12 months'] as $d => $l): ?><a href="?days=<?= $d ?>" class="<?= $d === $range ? 'active' : '' ?>"><?= $l ?></a><?php endforeach; ?>
</div>
<div class="am-stats">
  <div class="am-stat"><span class="am-stat-icon green"><i class="fa fa-eye"></i></span><div><h3><?= number_format((int)$totals['views']) ?></h3><p>Page views</p></div></div>
  <div class="am-stat"><span class="am-stat-icon sky"><i class="fa fa-users"></i></span><div><h3><?= number_format((int)$totals['visitors']) ?></h3><p>Unique visitors</p></div></div>
  <div class="am-stat"><span class="am-stat-icon amber"><i class="fa fa-file-o"></i></span><div><h3><?= $totals['visitors'] ? number_format($totals['views'] / $totals['visitors'], 1) : '0' ?></h3><p>Pages per visitor</p></div></div>
  <div class="am-stat"><span class="am-stat-icon navy"><i class="fa fa-android"></i></span><div><h3><?= number_format($bots) ?></h3><p>Bot visits (excluded)</p></div></div>
</div>
<div class="am-card">
  <h2 class="am-card-title"><i class="fa fa-line-chart"></i> Page views by <?= $bucket ?></h2>
  <div class="am-bars"><?php foreach ($series as $k => $n): ?><div class="am-bar" style="height:<?= max(1, round($n / $max * 100)) ?>%"><span><?= e($bucket === 'day' ? date('j M', strtotime($k)) : date('M Y', strtotime($k . '-01'))) ?>: <?= $n ?></span></div><?php endforeach; ?></div>
</div>
<div class="am-grid am-grid-2">
  <div class="am-card"><h2 class="am-card-title"><i class="fa fa-file-text-o"></i> Top pages</h2>
    <table class="am-table"><?php foreach ($pages as $p): ?><tr><td><a href="<?= e($p['label']) ?>" target="_blank"><?= e($p['label']) ?></a><br><small><?= e($p['title']) ?></small></td><td class="num"><?= number_format((int)$p['n']) ?></td></tr><?php endforeach; ?></table>
    <?php if (!$pages): ?><p class="am-empty">No data yet.</p><?php endif; ?>
  </div>
  <div class="am-card"><h2 class="am-card-title"><i class="fa fa-random"></i> Traffic sources</h2><?php meterList($sources, (int)$totals['views']); ?>
    <h3 style="font-size:13px;margin:18px 0 10px">Top referring sites</h3><?php meterList($referrers, (int)$totals['views']); ?></div>
  <div class="am-card"><h2 class="am-card-title"><i class="fa fa-globe"></i> Countries</h2><?php meterList($countries, (int)$totals['views']); ?></div>
  <div class="am-card"><h2 class="am-card-title"><i class="fa fa-mobile"></i> Devices &amp; browsers</h2><?php meterList($devices, (int)$totals['views']); ?><h3 style="font-size:13px;margin:18px 0 10px">Browsers</h3><?php meterList($browsers, (int)$totals['views']); ?></div>
  <div class="am-card"><h2 class="am-card-title"><i class="fa fa-android"></i> Crawlers &amp; bots</h2><?php meterList($botList, $bots); ?><p class="am-hint">Search-engine crawlers (Googlebot, Bingbot) are good: they index the site. Bots are excluded from the figures above.</p></div>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
