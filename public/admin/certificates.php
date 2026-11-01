<?php
/**
 * Certificate requests: print the paid ones, mark them issued (emails the member and unlocks the soft copy),
 * then mark the hard copy delivered. Fee and rules: Settings → Certificates.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$status = array_key_exists($_GET['status'] ?? '', CERT_REQUEST_STATUSES) ? $_GET['status'] : (isset($_GET['status']) ? '' : 'paid');
$q      = trim((string)($_GET['q'] ?? ''));
$back   = '/admin/certificates.php?' . http_build_query(['status' => $status] + array_filter(['q' => $q]));

$w = []; $p = [];
if ($status) { $w[] = 'r.status = ?'; $p[] = $status; }
if ($q !== '') {
    $w[] = '(m.surname LIKE ? OR m.first_name LIKE ? OR m.email LIKE ? OR m.membership_no LIKE ? OR r.name_on_certificate LIKE ? OR m.org_name LIKE ?)';
    array_push($p, ...array_fill(0, 6, "%$q%"));
}
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$from  = "FROM am_certificate_requests r JOIN am_members m ON m.id = r.member_id LEFT JOIN am_payments pay ON pay.id = r.payment_id";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminId = (int)$_SESSION['admin_id'];
    $action  = (string)($_POST['action'] ?? '');
    $n = 0;
    foreach (array_map('intval', (array)($_POST['ids'] ?? [])) as $id) {
        $r = dbOne("SELECT * FROM am_certificate_requests WHERE id = ?", [$id]);
        if (!$r) continue;
        if ($action === 'issue' && certIssue($r, $adminId)) {
            logAdmin('certificate.issued', 'member', (int)$r['member_id'], '');
            $n++;
        } elseif ($action === 'delivered' && $r['status'] === 'issued') {
            dbRun("UPDATE am_certificate_requests SET status = 'delivered', delivered_at = NOW() WHERE id = ?", [$id]);
            logAdmin('certificate.delivered', 'member', (int)$r['member_id'], '');
            $n++;
        } elseif ($action === 'cancel' && in_array($r['status'], ['unpaid', 'paid'], true)) {
            dbRun("UPDATE am_certificate_requests SET status = 'cancelled' WHERE id = ?", [$id]);
            logAdmin('certificate.cancelled', 'member', (int)$r['member_id'], $r['status'] === 'paid' ? 'was paid — refund manually if needed' : '');
            $n++;
        }
    }
    $done = ['issue' => 'issued and the members emailed', 'delivered' => 'marked as delivered', 'cancel' => 'cancelled'][$action] ?? 'updated';
    flash($n ? 'success' : 'error', $n ? "$n request(s) $done." : 'Nothing changed. Select requests in the right stage first.');
    redirect($back);
}

// CSV of the current list, e.g. the paid requests to send to the printer
if (($_GET['export'] ?? '') === 'csv') {
    logAdmin('certificates.export', null, null, $status ?: 'all');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ampon-certificates-' . ($status ?: 'all') . '-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Name on certificate', 'Membership no', 'Category', 'Email', 'Phone', 'Delivery address', 'Status', 'Amount paid', 'Payment reference', 'Paid', 'Issued', 'Delivered']);
    foreach (dbAll("SELECT r.*, m.*, r.status AS req_status, r.phone AS req_phone, pay.amount AS paid_amount, pay.reference $from $where ORDER BY r.paid_at, r.id", $p) as $r) {
        fputcsv($out, [$r['name_on_certificate'] ?: memberName($r), $r['membership_no'], categoryLabel($r['category']), $r['email'], $r['req_phone'] ?: $r['phone'], $r['delivery_address'],
            CERT_REQUEST_STATUSES[$r['req_status']][0], $r['paid_amount'], $r['reference'], $r['paid_at'], $r['issued_at'], $r['delivered_at']]);
    }
    exit;
}

$counts = array_column(dbAll("SELECT status, COUNT(*) n FROM am_certificate_requests GROUP BY status"), 'n', 'status');
$rows   = dbAll("SELECT r.*, m.title, m.first_name, m.surname, m.org_name, m.category, m.email, m.membership_no, m.phone AS member_phone,
                        pay.amount AS paid_amount, pay.reference, pay.status AS pay_status
                 $from $where ORDER BY FIELD(r.status, 'paid', 'unpaid', 'issued', 'delivered', 'cancelled'), COALESCE(r.paid_at, r.created_at) DESC LIMIT 300", $p);
$qs = fn(array $over) => '?' . http_build_query(array_filter(array_merge(['status' => $status, 'q' => $q], $over), fn($v) => $v !== null));

$adminPageTitle = 'Certificate requests';
$adminActive = 'certificates';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-tabs">
  <?php foreach (CERT_REQUEST_STATUSES as $k => [$label]): ?><a href="<?= $qs(['status' => $k]) ?>" class="<?= $status === $k ? 'active' : '' ?>"><?= e($label) ?> <span><?= (int)($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
  <a href="<?= $qs(['status' => '']) ?>" class="<?= $status === '' ? 'active' : '' ?>">All <span><?= array_sum($counts) ?></span></a>
</div>

<div class="am-card">
  <form class="am-filters" method="get">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <input class="am-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email, membership number…">
    <button class="am-btn am-btn-outline"><i class="fa fa-search"></i> Search</button>
    <span style="margin-left:auto;display:flex;gap:8px">
      <a class="am-btn am-btn-outline" href="<?= $qs(['export' => 'csv']) ?>"><i class="fa fa-download"></i> Export CSV for printing</a>
      <?php if (adminCan('settings')): ?><a class="am-btn am-btn-outline" href="/admin/settings.php#certificates"><i class="fa fa-cog"></i> Fee &amp; rules</a><?php endif; ?>
    </span>
  </form>
  <p class="am-hint" style="margin:-4px 0 12px">Fee <?= e(money(certFee())) ?><?= certChargePercent() > 0 ? ' + ' . e((string)certChargePercent()) . '% processing charge online' : '' ?> · <?= certRequiresDues() ? 'this year’s dues required' : 'dues not required' ?> to request. Bank transfers reported by members appear under <a href="/admin/payments.php?status=pledged">Payments → Pledged</a>; confirming one moves the request to “Paid”.</p>

  <form method="post">
    <?= csrfField() ?>
    <div class="am-table-wrap">
    <table class="am-table">
      <tr><th style="width:28px"><input type="checkbox" onclick="document.querySelectorAll('.pick').forEach(c=>c.checked=this.checked)" aria-label="Select all"></th><th>Member</th><th>Name on certificate</th><th>Hard copy delivery</th><th class="num">Paid</th><th>Status</th><th>Dates</th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php if (in_array($r['status'], ['unpaid', 'paid', 'issued'], true)): ?><input class="pick" type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" aria-label="Select"><?php endif; ?></td>
          <td><a href="/admin/member.php?id=<?= (int)$r['member_id'] ?>"><strong><?= e(memberName($r)) ?></strong></a><br><small><?= e($r['membership_no'] ?: '—') ?> · <?= e($r['email']) ?></small></td>
          <td><?= e($r['name_on_certificate'] ?: memberName($r)) ?><?= $r['legacy'] ? '<br><small class="am-muted">Old portal</small>' : '' ?></td>
          <td><?= $r['delivery_address'] ? nl2br(e($r['delivery_address'])) : '<span class="am-muted">—</span>' ?><?= ($r['phone'] ?: $r['member_phone']) ? '<br><small>' . e($r['phone'] ?: $r['member_phone']) . '</small>' : '' ?></td>
          <td class="num"><?= $r['paid_amount'] !== null ? e(money($r['paid_amount'])) . '<br><small><a href="/admin/payments.php?q=' . e(urlencode((string)$r['reference'])) . '">' . e($r['reference']) . '</a>' . ($r['pay_status'] === 'pledged' ? ' · transfer to confirm' : '') . '</small>' : '<span class="am-muted">—</span>' ?></td>
          <td><span class="am-badge am-badge-<?= e(CERT_REQUEST_STATUSES[$r['status']][1]) ?>"><?= e(CERT_REQUEST_STATUSES[$r['status']][0]) ?></span><?= $r['admin_note'] ? '<br><small>' . e($r['admin_note']) . '</small>' : '' ?></td>
          <td><small>Requested <?= e(niceDate($r['created_at'])) ?><?= $r['paid_at'] ? '<br>Paid ' . e(niceDate($r['paid_at'])) : '' ?><?= $r['issued_at'] ? '<br>Issued ' . e(niceDate($r['issued_at'])) : '' ?><?= $r['delivered_at'] ? '<br>Received ' . e(niceDate($r['delivered_at'])) : '' ?></small></td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
    <?php if (!$rows): ?><p class="am-empty">No certificate requests here.</p><?php endif; ?>
    <div class="am-filters" style="margin-top:14px">
      <button class="am-btn am-btn-primary am-btn-sm" name="action" value="issue" data-confirm="Mark the selected paid requests as issued? Each member is emailed that their soft copy is ready."><i class="fa fa-certificate"></i> Mark issued</button>
      <button class="am-btn am-btn-outline am-btn-sm" name="action" value="delivered"><i class="fa fa-truck"></i> Mark hard copy delivered</button>
      <button class="am-btn am-btn-danger am-btn-sm" name="action" value="cancel" data-confirm="Cancel the selected requests? Paid fees are not refunded automatically."><i class="fa fa-times"></i> Cancel</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
