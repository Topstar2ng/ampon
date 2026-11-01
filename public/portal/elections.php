<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$m  = requireMember();
$id = (int)($_GET['id'] ?? 0);
$e  = $id ? dbOne("SELECT * FROM am_elections WHERE id = ?", [$id]) : null;
if ($id && !$e) redirect('/portal/elections');

if ($e && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = "/portal/elections?id=$id";
    if (!csrfValid()) { flash('error', 'Your session expired. Please try again.'); redirect($back); }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'apply') {
        $pid = (int)($_POST['position_id'] ?? 0);
        $manifesto = mb_substr(trim((string)($_POST['manifesto'] ?? '')), 0, 5000);
        if (electionStage($e) !== 'applications') flash('error', 'Applications are not open for this election.');
        elseif ($why = contestBlocker($m)) flash('error', $why);
        elseif (!dbValue("SELECT COUNT(*) FROM am_election_positions WHERE id = ? AND election_id = ?", [$pid, $id])) flash('error', 'Choose a position.');
        elseif (mb_strlen($manifesto) < 50) flash('error', 'Please write a short manifesto (at least 50 characters).');
        elseif (dbValue("SELECT COUNT(*) FROM am_election_candidates WHERE election_id = ? AND member_id = ? AND status <> 'withdrawn'", [$id, (int)$m['id']])) flash('error', 'You have already applied in this election.');
        else {
            dbRun("DELETE FROM am_election_candidates WHERE election_id = ? AND member_id = ? AND status = 'withdrawn'", [$id, (int)$m['id']]);
            dbRun("INSERT INTO am_election_candidates (election_id, position_id, member_id, manifesto) VALUES (?,?,?,?)", [$id, $pid, (int)$m['id'], $manifesto]);
            logActivity('member', (int)$m['id'], memberName($m), 'election.applied', 'election', $id);
            notifyAdmin('New election application: ' . memberPlainName($m), '<p>' . e(memberName($m)) . ' applied to contest for <strong>' . e((string)dbValue("SELECT title FROM am_election_positions WHERE id = ?", [$pid])) . '</strong> in the ' . e(electionTitle($e)) . '.</p>', 'Screen applications', url("/admin/elections.php?id=$id"));
            flash('success', 'Your application was received. The electoral committee will screen it and email you the outcome.');
        }
    } elseif ($action === 'withdraw') {
        if (dbRun("UPDATE am_election_candidates SET status = 'withdrawn' WHERE election_id = ? AND member_id = ? AND status = 'pending'", [$id, (int)$m['id']])) flash('success', 'Your application was withdrawn.');
    } elseif ($action === 'vote') {
        $err = castVotes($e, $m, (array)($_POST['vote'] ?? []));
        flash($err ? 'error' : 'success', $err ?: 'Thank you — your vote has been recorded. Your choices are secret.');
    }
    redirect($back);
}

portalTop($e ? electionTitle($e) : 'Elections', 'elections', $m);

if (!$e):
    $list = dbAll("SELECT * FROM am_elections ORDER BY voting_start DESC");
    ?>
    <?php if (!$list): ?><div class="form-card"><p class="muted">There are no elections at the moment. You’ll be notified when one is announced.</p></div><?php endif; ?>
    <?php foreach ($list as $r): $s = electionStage($r); ?>
      <a class="form-card election-row mb-m" href="/portal/elections?id=<?= (int)$r['id'] ?>" style="display:block">
        <p class="eyebrow"><?= e($r['type']) ?> · <?= (int)$r['year'] ?></p>
        <h2 class="card-heading"><?= e(electionTitle($r)) ?></h2>
        <p class="mt-s"><span class="pill<?= $s === 'voting' ? '' : ' pill--amber' ?>"><?= e(ELECTION_STAGES[$s][0]) ?></span>
          <span class="muted small">Applications <?= e(niceDate($r['application_start'], 'j M')) ?>–<?= e(niceDate($r['application_end'], 'j M')) ?> · Voting <?= e(niceDate($r['voting_start'], 'j M, g:ia')) ?>–<?= e(niceDate($r['voting_end'], 'j M Y, g:ia')) ?></span></p>
      </a>
    <?php endforeach; ?>
    <?php portalBottom(); exit;
endif;

$stage     = electionStage($e);
$positions = electionPositions($id);
$mine      = dbOne("SELECT c.*, p.title AS position FROM am_election_candidates c JOIN am_election_positions p ON p.id = c.position_id WHERE c.election_id = ? AND c.member_id = ? AND c.status <> 'withdrawn'", [$id, (int)$m['id']]);
$voted     = array_column(dbAll("SELECT position_id FROM am_election_voters WHERE election_id = ? AND member_id = ?", [$id, (int)$m['id']]), 'position_id', 'position_id');
$cands     = [];
foreach (dbAll("SELECT c.*, m.title AS m_title, m.first_name, m.surname, m.membership_no FROM am_election_candidates c JOIN am_members m ON m.id = c.member_id WHERE c.election_id = ? AND c.status = 'approved' ORDER BY m.surname", [$id]) as $c) $cands[(int)$c['position_id']][] = $c;
?>
<p class="mb-m"><a href="/portal/elections">← All elections</a></p>
<div class="form-card">
  <p><span class="pill<?= $stage === 'voting' ? '' : ' pill--amber' ?>"><?= e(ELECTION_STAGES[$stage][0]) ?></span></p>
  <dl class="receipt mt-s">
    <dt>Applications</dt><dd><?= e(niceDate($e['application_start'], 'j M Y, g:ia')) ?> – <?= e(niceDate($e['application_end'], 'j M Y, g:ia')) ?></dd>
    <dt>Voting</dt><dd><?= e(niceDate($e['voting_start'], 'j M Y, g:ia')) ?> – <?= e(niceDate($e['voting_end'], 'j M Y, g:ia')) ?></dd>
    <dt>Positions</dt><dd><?= e(implode(', ', array_column($positions, 'title')) ?: '—') ?></dd>
  </dl>
  <?php if ($e['description']): ?><div class="mt-m"><?= nl2br(e($e['description'])) ?></div><?php endif; ?>
</div>

<?php if ($mine): ?>
  <div class="notice mt-m"><?= icon('award') ?><div><strong>Your application: <?= e($mine['position']) ?></strong> — <?= e(CANDIDATE_STATUSES[$mine['status']][0]) ?>.<?= $mine['review_note'] ? '<br>' . nl2br(e($mine['review_note'])) : '' ?>
    <?php if ($mine['status'] === 'pending' && $stage === 'applications'): ?><form method="post" class="mt-s"><?= csrfField() ?><button class="btn btn--outline btn--sm" name="action" value="withdraw" onclick="return confirm('Withdraw your application?')">Withdraw application</button></form><?php endif; ?></div></div>
<?php endif; ?>

<?php if ($stage === 'applications' && !$mine): ?>
  <div class="form-card mt-m">
    <h2 class="card-heading">Contest in this election</h2>
    <?php if ($why = contestBlocker($m)): ?><p class="muted mt-s"><?= e($why) ?></p>
    <?php elseif (!$positions): ?><p class="muted mt-s">Positions will be announced soon.</p>
    <?php else: ?>
      <form method="post" class="mt-s"><?= csrfField() ?><input type="hidden" name="action" value="apply">
        <div class="field"><label for="el-pos">Position</label><select id="el-pos" name="position_id" required><option value="">Choose…</option><?php foreach ($positions as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['title']) ?></option><?php endforeach; ?></select></div>
        <div class="field mt-s"><label for="el-man">Manifesto</label><textarea id="el-man" name="manifesto" rows="6" required minlength="50" maxlength="5000" placeholder="Why you are standing and what you will do for AMPON"></textarea></div>
        <button class="btn btn--green mt-s">Submit application</button>
      </form>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($stage === 'voting'): ?>
  <div class="form-card mt-m">
    <h2 class="card-heading">Ballot</h2>
    <?php if ($why = voteBlocker($m)): ?><p class="muted mt-s"><?= e($why) ?></p>
    <?php else: ?>
      <p class="muted small mt-s">Choose one candidate per position. Your vote is secret and can’t be changed once cast.</p>
      <form method="post" class="mt-s"><?= csrfField() ?><input type="hidden" name="action" value="vote">
        <?php $open = 0; foreach ($positions as $p): $pid = (int)$p['id']; ?>
          <fieldset class="reg-step"><legend><?= e($p['title']) ?></legend>
            <?php if (isset($voted[$pid])): ?><p class="pill"><?= icon('check', 'icon icon--xs') ?>You have voted</p>
            <?php elseif (empty($cands[$pid])): ?><p class="muted small">No cleared candidates.</p>
            <?php else: $open++; ?><div class="cat-picker">
              <?php foreach ($cands[$pid] as $c): ?><label><input type="radio" name="vote[<?= $pid ?>]" value="<?= (int)$c['id'] ?>"><span><strong><?= e(candidateName($c)) ?></strong><small><?= e((string)$c['membership_no']) ?></small></span></label><?php endforeach; ?>
            </div>
            <?php foreach ($cands[$pid] as $c): if (!$c['manifesto']) continue; ?><details class="mt-s"><summary class="small"><?= e(candidateName($c)) ?>’s manifesto</summary><p class="small mt-s"><?= nl2br(e($c['manifesto'])) ?></p></details><?php endforeach; ?>
            <?php endif; ?>
          </fieldset>
        <?php endforeach; ?>
        <?php if ($open): ?><button class="btn btn--amber btn--block" onclick="return confirm('Cast your vote? It can’t be changed afterwards.')"><?= icon('check', 'icon icon--sm') ?>Cast my vote</button><?php endif; ?>
      </form>
    <?php endif; ?>
  </div>
<?php elseif (in_array($stage, ['screening', 'applications'], true) && $cands): ?>
  <div class="form-card mt-m">
    <h2 class="card-heading">Cleared candidates</h2>
    <?php foreach ($positions as $p): if (empty($cands[(int)$p['id']])) continue; ?>
      <h3 class="mt-m small"><?= e($p['title']) ?></h3>
      <ul class="mt-s"><?php foreach ($cands[(int)$p['id']] as $c): ?><li><?= e(candidateName($c)) ?></li><?php endforeach; ?></ul>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($stage === 'closed'): ?>
  <div class="form-card mt-m">
    <h2 class="card-heading">Results</h2>
    <?php if (!$e['results_published']): ?><p class="muted mt-s">Voting has closed. Results will appear here once the electoral committee publishes them.</p>
    <?php else: foreach (electionResults($id) as $p): ?>
      <h3 class="mt-m small"><?= e($p['title']) ?> <span class="muted">· <?= (int)$p['total'] ?> vote(s)</span></h3>
      <div class="table-wrap mt-s"><table class="data-table"><tbody>
        <?php $tie = isset($p['candidates'][1]) && $p['candidates'][1]['votes'] === $p['candidates'][0]['votes'];
              foreach ($p['candidates'] as $i => $c): ?><tr><td><?= $i === 0 && $c['votes'] > 0 && !$tie ? '<strong>' . e(candidateName($c)) . '</strong> (elected)' : e(candidateName($c)) ?></td><td><?= (int)$c['votes'] ?></td><td><?= $c['share'] ?>%</td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endforeach; endif; ?>
  </div>
<?php endif; ?>
<?php portalBottom();
