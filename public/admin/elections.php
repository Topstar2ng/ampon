<?php
/**
 * Elections: create an election with its application and voting windows, add positions,
 * screen contestant applications, then publish the results. The stage follows the dates.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$adminId = (int)$_SESSION['admin_id'];
$e = $id ? dbOne("SELECT * FROM am_elections WHERE id = ?", [$id]) : null;
if ($id && !$e) redirect('/admin/elections.php');
$self = $id ? "/admin/elections.php?id=$id" : '/admin/elections.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $f = fn(string $k) => trim((string)($_POST[$k] ?? ''));
        $dt = fn(string $k) => $f($k) !== '' && strtotime($f($k)) ? date('Y-m-d H:i:s', strtotime($f($k))) : null;
        $vals = [$f('title'), in_array($f('type'), ELECTION_TYPES, true) ? $f('type') : 'National', $f('zone') ?: null, (int)$f('year') ?: (int)date('Y'), $f('description') ?: null,
                 $dt('application_start'), $dt('application_end'), $dt('voting_start'), $dt('voting_end')];
        if ($vals[0] === '' || in_array(null, array_slice($vals, 5), true)) { flash('error', 'Enter a title and all four dates.'); redirect($self . ($id ? '' : '?new=1')); }
        if (!($vals[5] < $vals[6] && $vals[6] <= $vals[7] && $vals[7] < $vals[8])) { flash('error', 'Dates must run in order: applications open, applications close, voting opens, voting closes.'); redirect($self . ($id ? '' : '?new=1')); }
        if ($id) {
            dbRun("UPDATE am_elections SET title=?, type=?, zone=?, year=?, description=?, application_start=?, application_end=?, voting_start=?, voting_end=? WHERE id = ?", [...$vals, $id]);
            logAdmin('election.updated', 'election', $id, $vals[0]);
        } else {
            $id = (int)dbRun("INSERT INTO am_elections (title, type, zone, year, description, application_start, application_end, voting_start, voting_end, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)", [...$vals, $adminId]);
            logAdmin('election.created', 'election', $id, $vals[0]);
        }
        flash('success', 'Election saved.');
        redirect("/admin/elections.php?id=$id");
    }
    if (!$e) redirect('/admin/elections.php');
    $votes = (int)dbValue("SELECT COUNT(*) FROM am_election_voters WHERE election_id = ?", [$id]);
    switch ($action) {
        case 'add_position':
            $t = trim((string)($_POST['position_title'] ?? ''));
            if ($t !== '') dbRun("INSERT INTO am_election_positions (election_id, title, sort_order) VALUES (?,?,?)", [$id, mb_substr($t, 0, 120), (int)dbValue("SELECT COALESCE(MAX(sort_order),0)+1 FROM am_election_positions WHERE election_id = ?", [$id])]);
            break;
        case 'save_positions':
            foreach ((array)($_POST['pos'] ?? []) as $pid => $row) {
                dbRun("UPDATE am_election_positions SET title = ?, sort_order = ? WHERE id = ? AND election_id = ?", [mb_substr(trim((string)($row['title'] ?? '')), 0, 120) ?: 'Position', (int)($row['sort'] ?? 0), (int)$pid, $id]);
            }
            flash('success', 'Positions saved.');
            break;
        case 'delete_position':
            $pid = (int)($_POST['position_id'] ?? 0);
            if (dbValue("SELECT COUNT(*) FROM am_election_voters WHERE position_id = ?", [$pid])) { flash('error', 'Votes have been cast for this position, so it can’t be removed.'); break; }
            dbRun("DELETE FROM am_election_candidates WHERE position_id = ? AND election_id = ?", [$pid, $id]);
            dbRun("DELETE FROM am_election_positions WHERE id = ? AND election_id = ?", [$pid, $id]);
            flash('success', 'Position removed.');
            break;
        case 'review':
            $c = dbOne("SELECT * FROM am_election_candidates WHERE id = ? AND election_id = ?", [(int)($_POST['candidate_id'] ?? 0), $id]);
            $to = ($_POST['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
            if ($c && ($to === 'approved' || !dbValue("SELECT COUNT(*) FROM am_election_ballots WHERE candidate_id = ?", [(int)$c['id']]))) {
                $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 500) ?: null;
                dbRun("UPDATE am_election_candidates SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?", [$to, $note, $adminId, (int)$c['id']]);
                $m = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$c['member_id']]);
                $pos = dbValue("SELECT title FROM am_election_positions WHERE id = ?", [(int)$c['position_id']]);
                if ($m) sendHtmlMail($m['email'], $to === 'approved' ? 'You have been cleared to contest' : 'Your election application', emailLayout(
                    $to === 'approved' ? 'You’re cleared to contest' : 'About your application',
                    '<p>Dear ' . e($m['first_name']) . ',</p><p>Your application to contest for <strong>' . e((string)$pos) . '</strong> in the <strong>' . e(electionTitle($e)) . '</strong> '
                    . ($to === 'approved' ? 'has been cleared. Voting opens on ' . e(niceDate($e['voting_start'], 'j F Y, g:ia')) . '.' : 'was not cleared.') . '</p>'
                    . ($note ? '<p>' . nl2br(e($note)) . '</p>' : ''),
                    'Open the member portal', url('/portal/elections')));
                logAdmin('election.candidate_' . $to, 'election', $id, ($m ? memberName($m) : '') . ' — ' . $pos);
                flash('success', $to === 'approved' ? 'Candidate cleared and notified.' : 'Application declined and the member notified.');
            } else flash('error', 'That candidate already has votes and can’t be declined now.');
            break;
        case 'publish':
            dbRun("UPDATE am_elections SET results_published = ? WHERE id = ?", [empty($e['results_published']) ? 1 : 0, $id]);
            logAdmin(empty($e['results_published']) ? 'election.results_published' : 'election.results_hidden', 'election', $id, $e['title']);
            flash('success', empty($e['results_published']) ? 'Results published to members.' : 'Results hidden from members.');
            break;
        case 'delete':
            if ($votes) { flash('error', 'Votes have been cast, so this election can’t be deleted.'); break; }
            foreach (['am_election_candidates', 'am_election_positions'] as $t) dbRun("DELETE FROM $t WHERE election_id = ?", [$id]);
            dbRun("DELETE FROM am_elections WHERE id = ?", [$id]);
            logAdmin('election.deleted', 'election', $id, $e['title']);
            flash('success', 'Election deleted.');
            redirect('/admin/elections.php');
    }
    redirect($self);
}

// CSV of results
if ($e && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ampon-election-' . $id . '-results.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [electionTitle($e) . ' — results exported ' . date('j M Y, H:i')]);
    fputcsv($out, ['Position', 'Candidate', 'Membership no', 'Votes', 'Share %']);
    foreach (electionResults($id) as $p) foreach ($p['candidates'] as $c) fputcsv($out, [$p['title'], candidateName($c), $c['membership_no'], $c['votes'], $c['share']]);
    exit;
}

$adminActive = 'elections';
$dtv = fn(?string $v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';

if ($e || isset($_GET['new'])) {
    $adminPageTitle = $e ? electionTitle($e) : 'New election';
    include __DIR__ . '/includes/admin_head.php';
    $v = $e ?? ['title' => '', 'type' => 'National', 'zone' => '', 'year' => date('Y'), 'description' => '', 'application_start' => null, 'application_end' => null, 'voting_start' => null, 'voting_end' => null];
    ?>
    <p style="margin-bottom:14px"><a href="/admin/elections.php">← All elections</a></p>
    <?php if ($e): $stage = electionStage($e); $voters = (int)dbValue("SELECT COUNT(DISTINCT member_id) FROM am_election_voters WHERE election_id = ?", [$id]); ?>
      <div class="am-stats">
        <div class="am-stat"><span class="am-stat-icon sky"><i class="fa fa-flag"></i></span><div><h3><span class="am-badge am-badge-<?= ELECTION_STAGES[$stage][1] ?>"><?= ELECTION_STAGES[$stage][0] ?></span></h3><p>Stage (follows the dates)</p></div></div>
        <div class="am-stat"><span class="am-stat-icon amber"><i class="fa fa-users"></i></span><div><h3><?= (int)dbValue("SELECT COUNT(*) FROM am_election_candidates WHERE election_id = ? AND status = 'pending'", [$id]) ?></h3><p>Applications to screen</p></div></div>
        <div class="am-stat"><span class="am-stat-icon green"><i class="fa fa-check-square-o"></i></span><div><h3><?= $voters ?></h3><p>Members have voted</p></div></div>
      </div>
    <?php endif; ?>

    <div class="am-grid am-grid-2">
      <form method="post" class="am-card"><?= csrfField() ?><input type="hidden" name="action" value="save">
        <h2 class="am-card-title"><i class="fa fa-calendar"></i> Election details</h2>
        <div class="am-form-group"><label>Title</label><input class="am-input" name="title" value="<?= e($v['title']) ?>" required placeholder="e.g. 2027 National Executive Election"></div>
        <div class="am-grid am-grid-2">
          <div class="am-form-group"><label>Type</label><select class="am-select" name="type"><?php foreach (ELECTION_TYPES as $t): ?><option<?= $t === $v['type'] ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
          <div class="am-form-group"><label>Year</label><input class="am-input" type="number" name="year" value="<?= (int)$v['year'] ?>"></div>
        </div>
        <div class="am-form-group"><label>Zone <small class="am-muted">(zonal elections)</small></label><input class="am-input" name="zone" value="<?= e((string)$v['zone']) ?>"></div>
        <div class="am-grid am-grid-2">
          <div class="am-form-group"><label>Applications open</label><input class="am-input" type="datetime-local" name="application_start" value="<?= $dtv($v['application_start']) ?>" required></div>
          <div class="am-form-group"><label>Applications close</label><input class="am-input" type="datetime-local" name="application_end" value="<?= $dtv($v['application_end']) ?>" required></div>
          <div class="am-form-group"><label>Voting opens</label><input class="am-input" type="datetime-local" name="voting_start" value="<?= $dtv($v['voting_start']) ?>" required></div>
          <div class="am-form-group"><label>Voting closes</label><input class="am-input" type="datetime-local" name="voting_end" value="<?= $dtv($v['voting_end']) ?>" required></div>
        </div>
        <div class="am-form-group"><label>Information for members <small class="am-muted">(optional)</small></label><textarea class="am-textarea" name="description" rows="3"><?= e((string)$v['description']) ?></textarea></div>
        <button class="am-btn am-btn-primary"><i class="fa fa-save"></i> Save election</button>
      </form>

      <?php if ($e): $positions = electionPositions($id); ?>
      <div class="am-card">
        <h2 class="am-card-title"><i class="fa fa-sitemap"></i> Positions</h2>
        <?php if ($positions): ?>
          <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="save_positions">
            <table class="am-table"><tr><th style="width:70px">Order</th><th>Position</th><th></th></tr>
              <?php foreach ($positions as $p): ?><tr>
                <td><input class="am-input" type="number" name="pos[<?= (int)$p['id'] ?>][sort]" value="<?= (int)$p['sort_order'] ?>"></td>
                <td><input class="am-input" name="pos[<?= (int)$p['id'] ?>][title]" value="<?= e($p['title']) ?>"></td>
                <td><button class="am-btn am-btn-outline am-btn-sm" form="del-pos-<?= (int)$p['id'] ?>" data-confirm="Remove this position and its applications?"><i class="fa fa-trash"></i></button></td>
              </tr><?php endforeach; ?>
            </table>
            <button class="am-btn am-btn-outline am-btn-sm" style="margin-top:10px">Save positions</button>
          </form>
          <?php foreach ($positions as $p): ?><form method="post" id="del-pos-<?= (int)$p['id'] ?>"><?= csrfField() ?><input type="hidden" name="action" value="delete_position"><input type="hidden" name="position_id" value="<?= (int)$p['id'] ?>"></form><?php endforeach; ?>
        <?php else: ?><p class="am-empty">No positions yet. Add the offices members can contest for.</p><?php endif; ?>
        <form method="post" class="am-filters" style="margin-top:14px"><?= csrfField() ?><input type="hidden" name="action" value="add_position">
          <input class="am-input" name="position_title" placeholder="e.g. National President" required>
          <button class="am-btn am-btn-primary am-btn-sm"><i class="fa fa-plus"></i> Add position</button>
        </form>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($e):
      $apps = dbAll("SELECT c.*, p.title AS position, m.title AS m_title, m.first_name, m.surname, m.membership_no, m.email
                     FROM am_election_candidates c JOIN am_election_positions p ON p.id = c.position_id JOIN am_members m ON m.id = c.member_id
                     WHERE c.election_id = ? ORDER BY FIELD(c.status, 'pending', 'approved', 'rejected', 'withdrawn'), p.sort_order, m.surname", [$id]); ?>
      <div class="am-card">
        <h2 class="am-card-title"><i class="fa fa-id-badge"></i> Contestant applications</h2>
        <?php if ($apps): ?>
          <div class="am-table-wrap"><table class="am-table">
            <tr><th>Member</th><th>Position</th><th>Manifesto</th><th>Status</th><th></th></tr>
            <?php foreach ($apps as $c): ?><tr>
              <td><a href="/admin/member.php?id=<?= (int)$c['member_id'] ?>"><strong><?= e(candidateName($c)) ?></strong></a><br><small><?= e((string)$c['membership_no']) ?></small></td>
              <td><?= e($c['position']) ?></td>
              <td><small><?= nl2br(e(mb_strimwidth((string)$c['manifesto'], 0, 400, '…'))) ?></small></td>
              <td><span class="am-badge am-badge-<?= CANDIDATE_STATUSES[$c['status']][1] ?>"><?= CANDIDATE_STATUSES[$c['status']][0] ?></span><?= $c['review_note'] ? '<br><small>' . e($c['review_note']) . '</small>' : '' ?></td>
              <td style="min-width:220px"><?php if (in_array($c['status'], ['pending', 'approved', 'rejected'], true)): ?>
                <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="review"><input type="hidden" name="candidate_id" value="<?= (int)$c['id'] ?>">
                  <input class="am-input" name="note" placeholder="Note to the member (optional)" style="margin-bottom:6px">
                  <?php if ($c['status'] !== 'approved'): ?><button class="am-btn am-btn-primary am-btn-sm" name="decision" value="approved">Clear</button><?php endif; ?>
                  <?php if ($c['status'] !== 'rejected'): ?><button class="am-btn am-btn-outline am-btn-sm" name="decision" value="rejected">Decline</button><?php endif; ?>
                </form><?php endif; ?></td>
            </tr><?php endforeach; ?>
          </table></div>
        <?php else: ?><p class="am-empty">No applications yet. Members apply from the portal while applications are open.</p><?php endif; ?>
      </div>

      <div class="am-card">
        <h2 class="am-card-title"><i class="fa fa-bar-chart"></i> Results
          <span class="am-right" style="display:flex;gap:8px">
            <a class="am-btn am-btn-outline am-btn-sm" href="?id=<?= $id ?>&amp;export=csv"><i class="fa fa-download"></i> CSV</a>
            <form method="post"><?= csrfField() ?><button class="am-btn am-btn-<?= $e['results_published'] ? 'outline' : 'primary' ?> am-btn-sm" name="action" value="publish"<?= $e['results_published'] ? '' : ' data-confirm="Publish the results to all members?"' ?>><i class="fa fa-bullhorn"></i> <?= $e['results_published'] ? 'Hide results' : 'Publish results' ?></button></form>
          </span></h2>
        <p class="am-hint">Live tallies are visible to admins only. <?= $e['results_published'] ? '<strong>Members can see the results.</strong>' : 'Members see results once you publish them.' ?></p>
        <?php foreach (electionResults($id) as $p): ?>
          <h3 style="font-size:14px;margin:16px 0 6px"><?= e($p['title']) ?> <small class="am-muted">· <?= (int)$p['total'] ?> vote(s)</small></h3>
          <?php if ($p['candidates']): ?><table class="am-table"><?php foreach ($p['candidates'] as $i => $c): ?>
            <tr><td><?= $i === 0 && $c['votes'] > 0 ? '🏆 ' : '' ?><?= e(candidateName($c)) ?></td><td class="num"><?= (int)$c['votes'] ?></td><td style="width:40%"><div style="background:var(--am-border);border-radius:6px;height:8px"><div style="background:var(--am-green,#178A55);height:8px;border-radius:6px;width:<?= $c['share'] ?>%"></div></div></td><td class="num"><?= $c['share'] ?>%</td></tr>
          <?php endforeach; ?></table><?php else: ?><p class="am-muted">No cleared candidates.</p><?php endif; ?>
        <?php endforeach; ?>
      </div>

      <form method="post" style="margin-top:8px"><?= csrfField() ?><button class="am-btn am-btn-danger am-btn-sm" name="action" value="delete" data-confirm="Delete this election, its positions and applications?"><i class="fa fa-trash"></i> Delete election</button> <small class="am-muted">Only possible before any votes are cast.</small></form>
    <?php endif; ?>
    <?php
    include __DIR__ . '/includes/admin_foot.php';
    exit;
}

$rows = dbAll("SELECT e.*, (SELECT COUNT(*) FROM am_election_positions p WHERE p.election_id = e.id) positions,
                      (SELECT COUNT(*) FROM am_election_candidates c WHERE c.election_id = e.id AND c.status = 'pending') pending,
                      (SELECT COUNT(DISTINCT member_id) FROM am_election_voters v WHERE v.election_id = e.id) voters
               FROM am_elections e ORDER BY e.voting_start DESC");
$adminPageTitle = 'Elections';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-card">
  <div class="am-filters">
    <span class="am-hint">Rules for contesting and voting are in <a href="/admin/settings.php#elections">Settings → Elections</a>.</span>
    <a class="am-btn am-btn-primary" style="margin-left:auto" href="?new=1"><i class="fa fa-plus"></i> New election</a>
  </div>
  <?php if ($rows): ?>
    <div class="am-table-wrap"><table class="am-table">
      <tr><th>Election</th><th>Stage</th><th>Applications</th><th>Voting</th><th class="num">Positions</th><th class="num">To screen</th><th class="num">Voted</th></tr>
      <?php foreach ($rows as $r): $s = electionStage($r); ?><tr>
        <td><a href="?id=<?= (int)$r['id'] ?>"><strong><?= e(electionTitle($r)) ?></strong></a><br><small><?= e($r['type']) ?> · <?= (int)$r['year'] ?><?= $r['results_published'] ? ' · results published' : '' ?></small></td>
        <td><span class="am-badge am-badge-<?= ELECTION_STAGES[$s][1] ?>"><?= ELECTION_STAGES[$s][0] ?></span></td>
        <td><small><?= e(niceDate($r['application_start'], 'j M')) ?> – <?= e(niceDate($r['application_end'], 'j M Y')) ?></small></td>
        <td><small><?= e(niceDate($r['voting_start'], 'j M, g:ia')) ?> – <?= e(niceDate($r['voting_end'], 'j M Y, g:ia')) ?></small></td>
        <td class="num"><?= (int)$r['positions'] ?></td><td class="num"><?= (int)$r['pending'] ?></td><td class="num"><?= (int)$r['voters'] ?></td>
      </tr><?php endforeach; ?>
    </table></div>
  <?php else: ?><p class="am-empty">No elections yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
