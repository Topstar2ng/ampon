<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$post = getPostBySlug((string)($_GET['slug'] ?? ''));
if (!$post) { http_response_code(404); require __DIR__ . '/404.php'; exit; }
$pid = (int)$post['id'];

// Comments (members appear at once; visitors' comments are moderated) and star ratings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = postUrl($post);
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'rate' && ratingsEnabled()) {
        $stars = (int)($_POST['rating'] ?? 0);
        if ($stars >= 1 && $stars <= 5 && form_token_valid('rate') && !rateLimited('post_rate', 30, 60)) {
            dbRun("INSERT INTO am_post_ratings (post_id, voter, rating) VALUES (?,?,?) ON DUPLICATE KEY UPDATE rating = VALUES(rating)", [$pid, ratingVoterKey(), $stars]);
        }
        redirect($back . '?rated=1#rating');
    }
    if ($action === 'comment' && commentsEnabled()) {
        $member = currentMember();
        $name   = $member ? memberPlainName($member) : mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        $email  = $member ? $member['email'] : strtolower(trim((string)($_POST['email'] ?? '')));
        $body   = mb_substr(trim((string)($_POST['comment'] ?? '')), 0, 3000);
        $parent = (int)($_POST['parent_id'] ?? 0);
        if ($parent && !dbValue("SELECT COUNT(*) FROM am_post_comments WHERE id = ? AND post_id = ? AND parent_id IS NULL AND status = 'approved'", [$parent, $pid])) $parent = 0;
        $ok = form_token_valid('comment') && !rateLimited('post_comment', 5, 30) && $name !== '' && mb_strlen($body) >= 3
              && filter_var($email, FILTER_VALIDATE_EMAIL) && !looks_like_spam($name);
        if ($ok) {
            $approved = $member && $member['status'] === 'approved';
            $cid = (int)dbRun("INSERT INTO am_post_comments (post_id, parent_id, member_id, name, email, body, status, ip_address) VALUES (?,?,?,?,?,?,?,?)",
                [$pid, $parent ?: null, $member['id'] ?? null, $name, $email, $body, $approved ? 'approved' : 'pending', clientIp()]);
            if (!$approved) notifyAdmin('New comment to approve on “' . $post['title'] . '”', '<p><strong>' . e($name) . '</strong> wrote:</p><p>' . nl2br(e($body)) . '</p>', 'Moderate comments', url('/admin/comments.php'));
            if (!empty($_POST['subscribe']) && !$member) newsletterSubscribe($email, $name, 'comment');
            redirect($back . '?commented=' . ($approved ? 'live' : 'pending') . '#comments');
        }
        redirect($back . '?commented=error#comment-form');
    }
    redirect($back);
}
dbRun("UPDATE am_posts SET views = views + 1 WHERE id = ?", [$pid]);
$comments = commentsEnabled() ? postComments($pid) : [];
$rating   = ratingsEnabled() ? postRating($pid) : ['avg' => 0, 'n' => 0];
$viewer   = currentMember();
$related = dbAll("SELECT * FROM am_posts WHERE status = 'published' AND published_at <= NOW() AND id <> ? ORDER BY (category = ?) DESC, published_at DESC LIMIT 3", [(int)$post['id'], $post['category']]);
$url = abs_url(postUrl($post));

$page = [
    'title'       => $post['meta_title'] ?: $post['title'],
    'description' => $post['meta_description'] ?: ($post['excerpt'] ?: excerptOf((string)$post['body'], 155)),
    'path'        => postUrl($post),
    'image'       => postImage($post),
    'crumbs'      => ['News' => '/news', $post['title'] => postUrl($post)],
    'schema'      => [[
        '@type' => 'NewsArticle', 'headline' => mb_substr($post['title'], 0, 110), 'image' => [abs_url(postImage($post))],
        'datePublished' => date('c', strtotime($post['published_at'])), 'dateModified' => date('c', strtotime($post['updated_at'])),
        'author' => ['@type' => 'Organization', 'name' => $post['author_name'] ?: 'AMPON'], 'publisher' => ['@id' => 'https://ampon.org/#organization'],
        'mainEntityOfPage' => $url, 'articleSection' => $post['category'],
    ]],
];
require __DIR__ . '/includes/header.php';
?>
<article>
  <header class="page-hero">
    <div class="page-hero__media"><img src="<?= e(postImage($post)) ?>" alt="" fetchpriority="high"></div>
    <div class="container page-hero__inner">
      <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/news">News</a></li><li aria-current="page"><?= e($post['category']) ?></li></ol></nav>
      <p class="eyebrow eyebrow--light"><?= e($post['category']) ?></p>
      <h1 class="page-hero__title"><?= e($post['title']) ?></h1>
      <p class="page-hero__lead"><?= e(niceDate($post['published_at'], 'j F Y')) ?> · <?= e($post['author_name'] ?: 'AMPON') ?> · <?= readingMinutes((string)$post['body']) ?> min read</p>
    </div>
  </header>
  <section class="section">
    <div class="container container--narrow">
      <?php if ($post['excerpt']): ?><p class="lead"><?= e($post['excerpt']) ?></p><?php endif; ?>
      <div class="prose mt-m"><?= cleanHtml((string)$post['body']) ?></div>
      <?php if (!empty($post['document'])): ?><p class="mt-m"><a class="btn btn--outline" href="<?= e($post['document']) ?>" target="_blank" rel="noopener"><?= icon('file', 'icon icon--sm') ?>Download the full document (PDF)</a></p><?php endif; ?>
      <?php if (ratingsEnabled()): ?>
        <form method="post" class="rating mt-l" id="rating"><?= form_guard('rate') ?><input type="hidden" name="action" value="rate">
          <span class="muted small">Rate this article:</span>
          <?php for ($i = 1; $i <= 5; $i++): ?><button class="rating__star<?= $i <= round($rating['avg']) ? ' is-on' : '' ?>" name="rating" value="<?= $i ?>" aria-label="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">★</button><?php endfor; ?>
          <span class="muted small"><?= $rating['n'] ? e(number_format($rating['avg'], 1)) . ' from ' . $rating['n'] . ' rating' . ($rating['n'] > 1 ? 's' : '') : 'No ratings yet' ?><?= isset($_GET['rated']) ? ' · Thanks for rating!' : '' ?></span>
        </form>
      <?php endif; ?>
      <div class="share mt-l">
        <span class="muted small">Share:</span>
        <a href="https://x.com/intent/post?<?= e(http_build_query(['text' => $post['title'], 'url' => $url])) ?>" target="_blank" rel="noopener" aria-label="Share on X"><?= icon('x') ?></a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= e(urlencode($url)) ?>" target="_blank" rel="noopener" aria-label="Share on Facebook"><?= icon('facebook') ?></a>
        <a href="https://wa.me/?text=<?= e(urlencode($post['title'] . ' ' . $url)) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><?= icon('send') ?></a>
      </div>
    </div>
  </section>
  <?php if (commentsEnabled()): ?>
  <section class="section section--tight" id="comments">
    <div class="container container--narrow">
      <h2>Comments <span class="muted">(<?= array_sum(array_map(fn($c) => 1 + count($c['replies']), $comments)) ?>)</span></h2>
      <?php if (($_GET['commented'] ?? '') === 'pending'): ?><div class="form-status is-ok mt-s" role="status">Thank you — your comment will appear once a moderator approves it.</div><?php endif; ?>
      <?php if (($_GET['commented'] ?? '') === 'live'): ?><div class="form-status is-ok mt-s" role="status">Thank you — your comment is posted.</div><?php endif; ?>
      <?php if (($_GET['commented'] ?? '') === 'error'): ?><div class="form-status is-error mt-s" role="status">Your comment couldn’t be posted. Please fill in every field and try again.</div><?php endif; ?>
      <?php foreach ($comments as $c): ?>
        <div class="comment mt-m">
          <p class="comment__who"><strong><?= e($c['name']) ?></strong><?= $c['member_id'] ? ' <span class="pill">Member</span>' : '' ?><?= $c['admin_id'] ? ' <span class="pill">AMPON</span>' : '' ?> <span class="muted small"><?= e(niceDate($c['created_at'], 'j M Y')) ?></span></p>
          <p class="mt-s"><?= nl2br(e($c['body'])) ?></p>
          <?php foreach ($c['replies'] as $r): ?>
            <div class="comment comment--reply mt-s"><p class="comment__who"><strong><?= e($r['name']) ?></strong><?= $r['admin_id'] ? ' <span class="pill">AMPON</span>' : ($r['member_id'] ? ' <span class="pill">Member</span>' : '') ?> <span class="muted small"><?= e(niceDate($r['created_at'], 'j M Y')) ?></span></p><p class="mt-s"><?= nl2br(e($r['body'])) ?></p></div>
          <?php endforeach; ?>
          <details class="mt-s"><summary class="small">Reply</summary>
            <form method="post" class="mt-s"><?= form_guard('comment') ?><input type="hidden" name="action" value="comment"><input type="hidden" name="parent_id" value="<?= (int)$c['id'] ?>">
              <?php if (!$viewer): ?><div class="form-grid form-grid--2"><div class="field"><label>Name</label><input name="name" required maxlength="120"></div><div class="field"><label>Email <span class="opt">(not shown)</span></label><input type="email" name="email" required></div></div><?php endif; ?>
              <div class="field mt-s"><label>Your reply</label><textarea name="comment" rows="3" required maxlength="3000"></textarea></div>
              <button class="btn btn--outline btn--sm mt-s">Post reply</button>
            </form></details>
        </div>
      <?php endforeach; ?>
      <form method="post" class="form-card mt-m" id="comment-form"><?= form_guard('comment') ?><input type="hidden" name="action" value="comment">
        <h3>Leave a comment</h3>
        <?php if ($viewer): ?><p class="muted small mt-s">Commenting as <?= e(memberPlainName($viewer)) ?>.</p>
        <?php else: ?><div class="form-grid form-grid--2 mt-s"><div class="field"><label for="c-name">Name</label><input id="c-name" name="name" required maxlength="120"></div><div class="field"><label for="c-email">Email <span class="opt">(not shown)</span></label><input id="c-email" type="email" name="email" required></div></div><?php endif; ?>
        <div class="field mt-s"><label for="c-body">Comment</label><textarea id="c-body" name="comment" rows="4" required maxlength="3000"></textarea></div>
        <?php if (!$viewer): ?><label class="consent mt-s"><input type="checkbox" name="subscribe" value="1"> <span>Send me the AMPON newsletter</span></label><p class="muted small mt-s">Comments from visitors appear after moderation. <a href="/portal/login">Members can sign in</a> to post straight away.</p><?php endif; ?>
        <button class="btn btn--green mt-s">Post comment</button>
      </form>
    </div>
  </section>
  <?php endif; ?>
</article>
<?php if ($related): ?>
<section class="section section--tint">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Keep reading</p><h2>More from <span class="accent">AMPON</span></h2></div>
    <div class="grid grid-3">
      <?php foreach ($related as $p): ?>
        <a class="photo-card" href="<?= e(postUrl($p)) ?>">
          <div class="photo-card__media"><img src="<?= e(postImage($p)) ?>" alt="" loading="lazy" width="800" height="600"><span class="photo-card__tag"><?= e($p['category']) ?></span></div>
          <div class="photo-card__body"><p class="muted small"><?= e(niceDate($p['published_at'], 'j F Y')) ?></p><h3 class="mt-s"><?= e($p['title']) ?></h3><span class="link-arrow">Read more<?= icon('arrow-right', 'icon icon--sm') ?></span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
