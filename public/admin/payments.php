<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$type   = in_array($_GET['type'] ?? '', ['dues', 'cert', 'donation'], true) ? $_GET['type'] : '';
$status = array_key_exists($_GET['status'] ?? '', PAYMENT_STATUSES) ? $_GET['status'] : '';
$method = array_key_exists($_GET['method'] ?? '', PAYMENT_METHODS) ? $_GET['method'] : '';
$year   = (int)($_GET['year'] ?? 0);
$q      = trim((string)($_GET['q'] ?? ''));
$adminId = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $p = dbOne("SELECT * FROM am_payments WHERE id = ?", [(int)($_POST['id'] ?? 0)]);
    if ($action === 'mark_paid' && $p) {
        markPaymentPaid($p, '', '', $adminId);
        if (trim((string)($_POST['note'] ?? '')) !== '') dbRun("UPDATE am_payments SET notes = CONCAT_WS('\n', notes, ?) WHERE id = ?", [trim((string)$_POST['note']), (int)$p['id']]);
        flash('success', 'Payment ' . $p['reference'] . ' marked as received. A receipt was emailed.');
    } elseif ($action === 'cancel' && $p && $p['status'] !== 'paid') {
        dbRun("UPDATE am_payments SET status = 'cancelled' WHERE id = ?", [(int)$p['id']]);
        logAdmin('payment.cancelled', 'payment', (int)$p['id'], $p['reference']);
        flash('success', 'Payment cancelled.');
    } elseif ($action === 'verify' && $p && $p['method'] === 'paystack') {
        $after = paystackVerify($p['reference']);
        flash($after && $after['status'] === 'paid' ? 'success' : 'info', 'Paystack says: ' . ($after ? PAYMENT_STATUSES[$after['status']][0] : 'not found'));
    } elseif ($action === 'record') {
        $amount = (float)str_replace(',', '', (string)($_POST['amount'] ?? '0'));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if ($amount <= 0 || trim((string)($_POST['name'] ?? '')) === '') {
            flash('error', 'Enter the donor’s name and the amount.');
        } else {
            $pay = createPayment(['type' => 'donation', 'name' => trim((string)$_POST['name']), 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
                'phone' => trim((string)($_POST['phone'] ?? '')) ?: null, 'amount' => $amount, 'purpose' => trim((string)($_POST['purpose'] ?? '')) ?: null,
                'method' => array_key_exists($_POST['method'] ?? '', PAYMENT_METHODS) ? $_POST['method'] : 'bank_transfer', 'notes' => trim((string)($_POST['note'] ?? '')) ?: null, 'recorded_by' => $adminId]);
            markPaymentPaid($pay, '', '', $adminId);
            flash('success', 'Donation recorded' . ($pay['email'] ? ' and a receipt emailed.' : '.'));
        }
    }
    redirect('/admin/payments.php?' . http_build_query(array_filter(compact('type', 'status', 'method', 'q') + ['year' => $year ?: ''])));
}

$w = []; $p = [];
if ($type)   { $w[] = 'type = ?'; $p[] = $type; }
if ($status) { $w[] = 'status = ?'; $p[] = $status; }
if ($method) { $w[] = 'method = ?'; $p[] = $method; }
if ($year)   { $w[] = 'YEAR(COALESCE(paid_at, created_at)) = ?'; $p[] = $year; }
if ($q !== '') { $w[] = '(name LIKE ? OR email LIKE ? OR reference LIKE ? OR gateway_ref LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

if (($_GET['export'] ?? '') === 'csv') {
    logAdmin('payments.export');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ampon-payments-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Reference', 'Type', 'Name', 'Email', 'Phone', 'Amount (NGN)', 'Purpose / dues year', 'Method', 'Channel', 'Status', 'Paid at', 'Created', 'Gateway ref', 'Notes']);
    foreach (dbAll("SELECT * FROM am_payments $where ORDER BY created_at DESC", $p) as $r) {
        fputcsv($out, [$r['reference'], $r['type'], $r['name'], $r['email'], $r['phone'], $r['amount'], $r['type'] === 'dues' ? $r['dues_year'] : ($r['type'] === 'cert' ? 'Membership certificate' : $r['purpose']), $r['method'], $r['channel'], $r['status'], $r['paid_at'], $r['created_at'], $r['gateway_ref'], $r['notes']]);
    }
    exit;
}

$sum = dbOne("SELECT COALESCE(SUM(CASE WHEN status='paid' THEN amount END),0) paid, COUNT(CASE WHEN status='paid' THEN 1 END) n_paid,
              COALESCE(SUM(CASE WHEN status='pledged' THEN amount END),0) pledged, COUNT(CASE WHEN status='pending' THEN 1 END) n_pending FROM am_payments $where", $p);
$total = (int)dbValue("SELECT COUNT(*) FROM am_payments $where", $p);
$page  = max(1, (int)($_GET['page'] ?? 1));
$per   = 40;
$rows  = dbAll("SELECT pm.*, (SELECT m.membership_no FROM am_members m WHERE m.id = pm.member_id) membership_no FROM am_payments pm $where ORDER BY pm.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$years = array_column(dbAll("SELECT DISTINCT YEAR(created_at) y FROM am_payments ORDER BY y DESC"), 'y');
$base = ['type' => $type, 'status' => $status, 'method' => $method, 'q' => $q, 'year' => $year ?: ''];
$qs = fn(array $o) => '?' . http_build_query(array_filter(array_merge($base, $o), fn($v) => $v !== '' && $v !== null));

$adminPageTitle = 'Payments';
$adminActive = 'payments';
include __DIR__ . '/includes/admin_head.php';
?>
<?php if (!paystackEnabled()): ?><div class="am-alert am-alert-warning"><i class="fa fa-credit-card"></i><span>Online payments are off until Paystack keys are added in <a href="/admin/settings.php#payments">Settings</a>. Visitors can still pledge and pay by bank transfer.</span></div><?php elseif (paystackTestMode()): ?><div class="am-alert am-alert-info"><i class="fa fa-flask"></i><span>Paystack is in <strong>test mode</strong>: no real money is charged.</span></div><?php endif; ?>

<div class="am-tabs">
  <a href="<?= $qs(['type' => '', 'page' => null]) ?>" class="<?= !$type ? 'active' : '' ?>">All</a>
  <a href="<?= $qs(['type' => 'dues', 'page' => null]) ?>" class="<?= $type === 'dues' ? 'active' : '' ?>">Membership dues</a>
  <a href="<?= $qs(['type' => 'cert', 'page' => null]) ?>" class="<?= $type === 'cert' ? 'active' : '' ?>">Certificates</a>
  <a href="<?= $qs(['type' => 'donation', 'page' => null]) ?>" class="<?= $type === 'donation' ? 'active' : '' ?>">Donations</a>
</div>

<div class="am-stats">
  <div class="am-stat"><span class="am-stat-icon green"><i class="fa fa-check"></i></span><div><h3><?= e(money($sum['paid'])) ?></h3><p><?= (int)$sum['n_paid'] ?> payment(s) received</p></div></div>
  <a class="am-stat" href="<?= $qs(['status' => 'pledged']) ?>"><span class="am-stat-icon amber"><i class="fa fa-handshake-o"></i></span><div><h3><?= e(money($sum['pledged'])) ?></h3><p>Pledged — awaiting confirmation</p></div></a>
  <a class="am-stat" href="<?= $qs(['status' => 'pending']) ?>"><span class="am-stat-icon sky"><i class="fa fa-clock-o"></i></span><div><h3><?= (int)$sum['n_pending'] ?></h3><p>Online checkouts not completed</p></div></a>
</div>

<div class="am-card">
  <form class="am-filters" method="get">
    <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
    <input class="am-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email or reference…">
    <select class="am-select" name="status" data-autosubmit><option value="">Any status</option><?php foreach (PAYMENT_STATUSES as $k => [$l]): ?><option value="<?= $k ?>"<?= $k === $status ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <select class="am-select" name="method" data-autosubmit><option value="">Any method</option><?php foreach (PAYMENT_METHODS as $k => $l): ?><option value="<?= $k ?>"<?= $k === $method ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <select class="am-select" name="year" data-autosubmit><option value="">Any year</option><?php foreach ($years as $y): ?><option<?= (int)$y === $year ? ' selected' : '' ?>><?= (int)$y ?></option><?php endforeach; ?></select>
    <button class="am-btn am-btn-outline"><i class="fa fa-search"></i> Filter</button>
    <span style="margin-left:auto;display:flex;gap:8px">
      <a class="am-btn am-btn-outline" href="<?= $qs(['export' => 'csv']) ?>"><i class="fa fa-download"></i> Export CSV</a>
      <button class="am-btn am-btn-primary" type="button" data-open-modal="recordModal"><i class="fa fa-plus"></i> Record donation</button>
    </span>
  </form>
  <div class="am-table-wrap">
  <table class="am-table">
    <tr><th>Reference</th><th>From</th><th>For</th><th class="num">Amount</th><th>Method</th><th>Status</th><th>Date</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><code><?= e($r['reference']) ?></code></td>
        <td><?php if ($r['member_id']): ?><a href="/admin/member.php?id=<?= (int)$r['member_id'] ?>"><strong><?= e($r['name']) ?></strong></a><?php else: ?><strong><?= e($r['name'] ?: '—') ?></strong><?php endif; ?><br><small><?= e($r['email']) ?><?= $r['phone'] ? ' · ' . e($r['phone']) : '' ?></small></td>
        <td><?= e(paymentLabel($r)) . '<br><small>' . e($r['type'] === 'donation' ? (string)$r['purpose'] : (string)$r['membership_no']) . '</small>' ?><?= $r['message'] ? '<br><small title="' . e($r['message']) . '">💬 ' . e(mb_strimwidth($r['message'], 0, 40, '…')) . '</small>' : '' ?></td>
        <td class="num"><strong><?= e(money($r['amount'])) ?></strong></td>
        <td><?= e(PAYMENT_METHODS[$r['method']] ?? $r['method']) ?><?= $r['channel'] ? '<br><small>' . e($r['channel']) . '</small>' : '' ?></td>
        <td><span class="am-badge am-badge-<?= e(PAYMENT_STATUSES[$r['status']][1] ?? 'muted') ?>"><?= e(PAYMENT_STATUSES[$r['status']][0] ?? $r['status']) ?></span></td>
        <td><small><?= e(niceDate($r['paid_at'] ?: $r['created_at'], 'j M Y, H:i')) ?></small></td>
        <td><div class="am-actions">
          <?php if (in_array($r['status'], ['pledged', 'pending'], true)): ?>
            <?php if ($r['method'] === 'paystack' && paystackEnabled()): ?><form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="am-btn am-btn-outline am-btn-sm" name="action" value="verify" title="Ask Paystack for the latest status"><i class="fa fa-refresh"></i></button></form><?php endif; ?>
            <form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="am-btn am-btn-primary am-btn-sm" name="action" value="mark_paid" data-confirm="Confirm that <?= e(money($r['amount'])) ?> has been received? A receipt will be emailed.">Received</button></form>
            <form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="am-btn am-btn-outline am-btn-sm" name="action" value="cancel" data-confirm="Cancel this payment record?">Cancel</button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php if (!$rows): ?><p class="am-empty">No payments match these filters.</p><?php endif; ?>
  <?php if ($total > $per): ?><div class="am-filters" style="margin-top:14px;justify-content:flex-end">
    <?php if ($page > 1): ?><a class="am-btn am-btn-outline am-btn-sm" href="<?= $qs(['page' => $page - 1]) ?>">← Previous</a><?php endif; ?>
    <span class="am-muted">Page <?= $page ?> of <?= (int)ceil($total / $per) ?></span>
    <?php if ($page * $per < $total): ?><a class="am-btn am-btn-outline am-btn-sm" href="<?= $qs(['page' => $page + 1]) ?>">Next →</a><?php endif; ?>
  </div><?php endif; ?>
</div>

<div class="am-modal-backdrop" id="recordModal">
  <form class="am-modal" method="post"><?= csrfField() ?><input type="hidden" name="action" value="record">
    <div class="am-modal-header"><h3>Record a donation received offline</h3><button class="am-modal-close" type="button" data-close-modal>×</button></div>
    <div class="am-modal-body">
      <div class="am-form-row">
        <div class="am-form-group"><label>Donor name</label><input class="am-input" name="name" required></div>
        <div class="am-form-group"><label>Amount (₦)</label><input class="am-input" name="amount" inputmode="decimal" required></div>
      </div>
      <div class="am-form-row">
        <div class="am-form-group"><label>Email <small style="display:inline">(for the receipt)</small></label><input class="am-input" type="email" name="email"></div>
        <div class="am-form-group"><label>Phone</label><input class="am-input" name="phone"></div>
      </div>
      <div class="am-form-row">
        <div class="am-form-group"><label>Purpose</label><select class="am-select" name="purpose"><?php foreach (DONATION_PURPOSES as $d): ?><option><?= e($d) ?></option><?php endforeach; ?></select></div>
        <div class="am-form-group"><label>Method</label><select class="am-select" name="method"><?php foreach (PAYMENT_METHODS as $k => $l): if ($k === 'paystack') continue; ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="am-form-group"><label>Note</label><input class="am-input" name="note" placeholder="Bank reference, teller number…"></div>
    </div>
    <div class="am-modal-footer"><button class="am-btn am-btn-outline" type="button" data-close-modal>Cancel</button><button class="am-btn am-btn-primary">Record donation</button></div>
  </form>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
