<?php
/**
 * Elections: positions, contestant applications (vetted by admins), secret one-vote-per-position ballots, results.
 * The stage follows the election's dates. Eligibility rules: Settings → Elections.
 */
declare(strict_types=1);

const ELECTION_TYPES = ['National', 'Zonal', 'BOT'];
const ELECTION_STAGES = [
    'upcoming'     => ['Upcoming', 'muted'],
    'applications' => ['Applications open', 'info'],
    'screening'    => ['Screening candidates', 'warning'],
    'voting'       => ['Voting open', 'success'],
    'closed'       => ['Closed', 'muted'],
];
const CANDIDATE_STATUSES = [
    'pending'   => ['Awaiting screening', 'warning'],
    'approved'  => ['Cleared to contest', 'success'],
    'rejected'  => ['Not cleared', 'danger'],
    'withdrawn' => ['Withdrawn', 'muted'],
];

function electionStage(array $e, ?int $now = null): string
{
    $now ??= time();
    if ($now < strtotime($e['application_start'])) return 'upcoming';
    if ($now <= strtotime($e['application_end'])) return 'applications';
    if ($now < strtotime($e['voting_start'])) return 'screening';
    if ($now <= strtotime($e['voting_end'])) return 'voting';
    return 'closed';
}

function electionTitle(array $e): string
{
    return $e['title'] . ($e['type'] === 'Zonal' && $e['zone'] ? ' (' . $e['zone'] . ')' : '');
}

function electionPositions(int $electionId): array
{
    return dbAll("SELECT * FROM am_election_positions WHERE election_id = ? ORDER BY sort_order, id", [$electionId]);
}

/** No outstanding dues years (with $orLastYear, only the current year may still be unpaid). Categories without dues count as paid. */
function electionDuesOk(array $m, bool $orLastYear = false): bool
{
    $owed = duesOutstandingYears($m);
    return !$owed || ($orLastYear && $owed === [(int)date('Y')]);
}

/** Why the member can't contest, or null. */
function contestBlocker(array $m): ?string
{
    if ($m['status'] !== 'approved') return 'Only approved members can contest.';
    if (getSetting('election_contest_professional_only', '1') === '1' && $m['category'] !== 'professional') return 'Only professional members can contest.';
    if (getSetting('election_contest_requires_dues', '1') === '1' && !electionDuesOk($m)) return 'Please settle your outstanding dues before applying to contest.';
    return null;
}

/** Why the member can't vote, or null. */
function voteBlocker(array $m): ?string
{
    if ($m['status'] !== 'approved') return 'Only approved members can vote.';
    if (getSetting('election_vote_requires_certificate', '1') === '1' && !certificateIssued($m)) return 'Voting is open to members who hold their membership certificate.';
    if (getSetting('election_vote_requires_dues', '1') === '1' && !electionDuesOk($m, true)) return 'Please settle your outstanding dues (all years before ' . date('Y') . ') to vote.';
    return null;
}

/** Records one vote per position in a single transaction. $choices: position_id => candidate_id. Returns an error or null. */
function castVotes(array $election, array $m, array $choices): ?string
{
    $con = db();
    if (electionStage($election) !== 'voting') return 'Voting is not open for this election.';
    if ($why = voteBlocker($m)) return $why;
    $valid = [];
    foreach ($choices as $pid => $cid) {
        $pid = (int)$pid; $cid = (int)$cid;
        if (!$cid) continue;
        $ok = dbValue("SELECT COUNT(*) FROM am_election_candidates c JOIN am_election_positions p ON p.id = c.position_id
                       WHERE c.id = ? AND c.position_id = ? AND c.status = 'approved' AND p.election_id = ?", [$cid, $pid, (int)$election['id']]);
        if (!$ok) return 'One of your choices is not a valid candidate. Please reload the ballot.';
        if (dbValue("SELECT COUNT(*) FROM am_election_voters WHERE position_id = ? AND member_id = ?", [$pid, (int)$m['id']])) continue;
        $valid[$pid] = $cid;
    }
    if (!$valid) return 'Choose at least one candidate you haven’t already voted for.';
    mysqli_begin_transaction($con);
    foreach ($valid as $pid => $cid) {
        // The primary key on (position_id, member_id) makes a second vote fail even under a race.
        if (!dbRun("INSERT INTO am_election_voters (election_id, position_id, member_id) VALUES (?,?,?)", [(int)$election['id'], $pid, (int)$m['id']])) {
            mysqli_rollback($con);
            return 'You have already voted for one of these positions.';
        }
        dbRun("INSERT INTO am_election_ballots (election_id, position_id, candidate_id) VALUES (?,?,?)", [(int)$election['id'], $pid, $cid]);
    }
    mysqli_commit($con);
    logActivity('member', (int)$m['id'], memberName($m), 'election.voted', 'election', (int)$election['id'], count($valid) . ' position(s)');
    return null;
}

/** Results: position rows with candidates (votes, share) ordered by votes. */
function electionResults(int $electionId): array
{
    $out = [];
    foreach (electionPositions($electionId) as $p) {
        $cands = dbAll("SELECT c.*, m.title AS m_title, m.first_name, m.surname, m.org_name, m.category, m.membership_no,
                               (SELECT COUNT(*) FROM am_election_ballots b WHERE b.candidate_id = c.id) votes
                        FROM am_election_candidates c JOIN am_members m ON m.id = c.member_id
                        WHERE c.position_id = ? AND c.status = 'approved' ORDER BY votes DESC, m.surname", [(int)$p['id']]);
        $total = array_sum(array_column($cands, 'votes'));
        foreach ($cands as &$c) $c['share'] = $total ? round($c['votes'] / $total * 100, 1) : 0;
        $out[] = $p + ['candidates' => $cands, 'total' => $total];
    }
    return $out;
}

/** Name of a candidate row joined with member columns (m_title, first_name, surname). */
function candidateName(array $c): string
{
    return trim(($c['m_title'] ? $c['m_title'] . ' ' : '') . $c['first_name'] . ' ' . $c['surname']);
}
