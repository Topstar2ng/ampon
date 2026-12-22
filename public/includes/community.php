<?php
/**
 * Messages to members (portal inbox with optional email copy), comments and star ratings on news posts,
 * and articles written by members (reviewed by an editor before publishing).
 */
declare(strict_types=1);

// ---------------------------------------------------------------- Messages to members

/** Audience keys: 'all', 'category:<key>' or 'member:<id>'. */
function messageAudienceLabel(string $audience): string
{
    if ($audience === 'all') return 'All approved members';
    [$kind, $val] = array_pad(explode(':', $audience, 2), 2, '');
    if ($kind === 'category') return categoryLabel($val) . ' members';
    if ($kind === 'member' && ($m = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$val]))) return memberName($m);
    return $audience;
}

/** Saves a message, addresses it to the audience and returns the number of recipients. Email copies go out via cron. */
function sendMemberMessage(string $subject, string $body, string $audience, bool $emailCopy, int $adminId): int
{
    [$kind, $val] = array_pad(explode(':', $audience, 2), 2, '');
    if ($audience === 'all') $ids = array_column(dbAll("SELECT id FROM am_members WHERE status = 'approved'"), 'id');
    elseif ($kind === 'category' && isset(MEMBER_CATEGORIES[$val])) $ids = array_column(dbAll("SELECT id FROM am_members WHERE status = 'approved' AND category = ?", [$val]), 'id');
    elseif ($kind === 'member') $ids = array_column(dbAll("SELECT id FROM am_members WHERE id = ?", [(int)$val]), 'id');
    else $ids = [];
    if (!$ids) return 0;
    $mid = (int)dbRun("INSERT INTO am_member_messages (subject, body, audience, email_copy, recipients, sent_by) VALUES (?,?,?,?,?,?)",
        [$subject, $body, $audience, $emailCopy ? 1 : 0, count($ids), $adminId]);
    foreach (array_chunk($ids, 200) as $chunk) {
        $rows = implode(',', array_fill(0, count($chunk), '(?, ?)'));
        $params = [];
        foreach ($chunk as $id) array_push($params, $mid, (int)$id);
        dbRun("INSERT IGNORE INTO am_member_message_recipients (message_id, member_id) VALUES $rows", $params);
    }
    return count($ids);
}

function unreadMemberMessages(int $memberId): int
{
    return (int)dbValue("SELECT COUNT(*) FROM am_member_message_recipients WHERE member_id = ? AND read_at IS NULL", [$memberId]);
}

/** Sends pending email copies of member messages (called from cron). */
function sendMessageEmailBatch(int $limit = 40): int
{
    $limit = min($limit, bulkMailAllowance());
    if ($limit < 1) return 0;
    $rows = dbAll("SELECT r.message_id, r.member_id, msg.subject, msg.body, m.email, m.first_name, m.org_name, m.category, m.surname, m.title
                   FROM am_member_message_recipients r JOIN am_member_messages msg ON msg.id = r.message_id JOIN am_members m ON m.id = r.member_id
                   WHERE msg.email_copy = 1 AND r.emailed_at IS NULL ORDER BY r.message_id LIMIT $limit");
    foreach ($rows as $r) {
        sendHtmlMail($r['email'], $r['subject'], emailLayout(e($r['subject']), cleanHtml($r['body']) . '<p style="color:#627280;font-size:13px">You can also read and reply to this message in the member portal.</p>', 'Open my messages', url('/portal/messages?id=' . (int)$r['message_id'])));
        dbRun("UPDATE am_member_message_recipients SET emailed_at = NOW() WHERE message_id = ? AND member_id = ?", [(int)$r['message_id'], (int)$r['member_id']]);
    }
    return count($rows);
}

// ---------------------------------------------------------------- Comments and ratings on news posts

function commentsEnabled(): bool { return getSetting('comments_enabled', '1') === '1'; }
function ratingsEnabled(): bool { return getSetting('ratings_enabled', '1') === '1'; }

/** Approved comments for a post: top-level comments, each with its approved replies in 'replies'. */
function postComments(int $postId): array
{
    $all = dbAll("SELECT * FROM am_post_comments WHERE post_id = ? AND status = 'approved' ORDER BY created_at", [$postId]);
    $top = [];
    foreach ($all as $c) if (!$c['parent_id']) $top[(int)$c['id']] = $c + ['replies' => []];
    foreach ($all as $c) if ($c['parent_id'] && isset($top[(int)$c['parent_id']])) $top[(int)$c['parent_id']]['replies'][] = $c;
    return array_values($top);
}

/** Average rating and count for a post. */
function postRating(int $postId): array
{
    $r = dbOne("SELECT ROUND(AVG(rating), 1) avg, COUNT(*) n FROM am_post_ratings WHERE post_id = ?", [$postId]);
    return ['avg' => (float)($r['avg'] ?? 0), 'n' => (int)($r['n'] ?? 0)];
}

/** One rating per member, or per browser for visitors (cookie, falling back to IP and user agent). */
function ratingVoterKey(): string
{
    if ($m = currentMember()) return hash('sha256', 'member|' . $m['id']);
    $cookie = (string)($_COOKIE['amp_rater'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $cookie)) {
        // No cookie yet (or cookies blocked): derive it from IP and browser so repeat visits map to the same voter.
        $cookie = substr(hash_hmac('sha256', clientIp() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''), form_secret()), 0, 32);
        setcookie('amp_rater', $cookie, ['expires' => time() + 31536000, 'path' => '/', 'secure' => !IS_LOCAL, 'httponly' => true, 'samesite' => 'Lax']);
    }
    return hash('sha256', 'visitor|' . $cookie);
}

// ---------------------------------------------------------------- Member articles

function memberArticlesEnabled(): bool { return getSetting('member_articles_enabled', '1') === '1'; }

/** Categories members may submit to (a subset of the editor's list). */
const MEMBER_ARTICLE_CATEGORIES = ['Climate', 'Programmes', 'Members', 'News'];

/** Public PDF attached to an article (paper, report). Returns ['path' => '/uploads/documents/…'] or ['error' => …]. */
function uploadDocument(array $file, int $maxBytes = 5242880): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return ['error' => 'The document did not upload. Please try again.'];
    if ($file['size'] > $maxBytes) return ['error' => 'Document too large (max ' . round($maxBytes / 1048576) . 'MB).'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if ($mime !== 'application/pdf' || file_get_contents($file['tmp_name'], false, null, 0, 5) !== '%PDF-') return ['error' => 'Please attach a PDF.'];
    $dir = dirname(__DIR__) . '/uploads/documents';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) return ['error' => 'Could not save the document.'];
    return ['path' => "/uploads/documents/$name"];
}

/** Plain text from a member's textarea → simple paragraphs for the article body. */
function paragraphsFromText(string $text): string
{
    $paras = preg_split('/\R{2,}/', trim($text)) ?: [];
    return implode("\n", array_map(fn($p) => '<p>' . nl2br(e(trim($p))) . '</p>', array_filter($paras, fn($p) => trim($p) !== '')));
}
