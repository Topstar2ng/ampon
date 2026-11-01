<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require __DIR__ . '/_layout.php';

$m = requireMember();
if ($m['status'] !== 'approved' || !memberArticlesEnabled()) { flash('error', 'Articles can be submitted by approved members.'); redirect('/portal'); }
$id = (int)($_GET['id'] ?? 0);
$post = $id ? dbOne("SELECT * FROM am_posts WHERE id = ? AND author_member_id = ?", [$id, (int)$m['id']]) : null;
if ($id && !$post) redirect('/portal/articles');
$editable = !$post || in_array($post['status'], ['review', 'returned'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $editable) {
    $back = $post ? "/portal/articles?id=$id" : '/portal/articles?new=1';
    $title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 200);
    $abstract = mb_substr(trim((string)($_POST['abstract'] ?? '')), 0, 400);
    $text = trim((string)($_POST['body'] ?? ''));
    $cat = in_array($_POST['category'] ?? '', MEMBER_ARTICLE_CATEGORIES, true) ? $_POST['category'] : 'Members';
    if (!csrfValid()) { flash('error', 'Your session expired. Please try again.'); redirect($back); }
    if ($title === '' || mb_strlen($text) < 200) { flash('error', 'Give your article a title and at least a few paragraphs (200+ characters).'); redirect($back); }
    if (!$post && rateLimited('member_article', 5, 1440)) { flash('error', 'You can submit up to 5 articles a day.'); redirect($back); }
    $cover = $post['cover_image'] ?? null;
    if (!empty($_FILES['cover']['name'])) {
        $up = uploadImage($_FILES['cover'], 'news');
        if (isset($up['error'])) { flash('error', $up['error']); redirect($back); }
        $cover = $up['path'];
    }
    $doc = $post['document'] ?? null;
    if (!empty($_FILES['document']['name'])) {
        $up = uploadDocument($_FILES['document']);
        if (isset($up['error'])) { flash('error', $up['error']); redirect($back); }
        $doc = $up['path'];
    }
    $body = paragraphsFromText($text);
    if ($post) {
        dbRun("UPDATE am_posts SET title = ?, excerpt = ?, body = ?, category = ?, cover_image = ?, document = ?, status = 'review' WHERE id = ?", [$title, $abstract ?: null, $body, $cat, $cover, $doc, $id]);
    } else {
        $id = (int)dbRun("INSERT INTO am_posts (title, slug, excerpt, body, category, cover_image, document, status, author_name, author_member_id) VALUES (?,?,?,?,?,?,?, 'review', ?, ?)",
            [$title, uniqueSlug('am_posts', $title, 0), $abstract ?: null, $body, $cat, $cover, $doc, memberPlainName($m), (int)$m['id']]);
    }
    logActivity('member', (int)$m['id'], memberName($m), 'article.submitted', 'post', $id, $title);
    notifyAdmin('Article submitted for review: ' . $title, '<p><strong>' . e(memberName($m)) . '</strong> submitted an article for the News section.</p>', 'Review the article', url("/admin/news.php?id=$id"));
    flash('success', 'Thank you. Your article was sent to the editors for review. We’ll email you when it’s published.');
    redirect('/portal/articles');
}

$labels = ['review' => ['Awaiting review', 'pill--amber'], 'returned' => ['Returned for changes', 'pill--amber'], 'published' => ['Published', ''], 'draft' => ['With the editors', 'pill--amber']];

if ($post || isset($_GET['new'])) {
    $v = $post ?? ['title' => '', 'excerpt' => '', 'body' => '', 'category' => 'Members', 'document' => null, 'cover_image' => null, 'status' => 'review', 'review_note' => null];
    $plain = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br />'], ["\n\n", "\n", "\n"], (string)$v['body'])), ENT_QUOTES | ENT_HTML5));
    portalTop($post ? 'Edit article' : 'Write an article', 'articles', $m, 'Share research, field notes or news with the AMPON community. Editors review every article before it is published.');
    ?>
    <p class="mb-m"><a href="/portal/articles">← My articles</a></p>
    <?php if ($post && $post['status'] === 'returned' && $post['review_note']): ?><div class="notice notice--amber"><?= icon('bell') ?><div><strong>Editor’s note:</strong><br><?= nl2br(e($post['review_note'])) ?></div></div><?php endif; ?>
    <?php if (!$editable): ?><div class="notice"><?= icon('check') ?><div>This article is <?= $post['status'] === 'published' ? 'published' : 'with the editors' ?> and can no longer be edited here.<?= $post['status'] === 'published' ? ' <a href="' . e(postUrl($post)) . '">View it on the site</a>.' : '' ?></div></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form-card"><?= csrfField() ?>
      <fieldset<?= $editable ? '' : ' disabled' ?>>
      <div class="field"><label for="a-title">Title</label><input id="a-title" name="title" value="<?= e($v['title']) ?>" required maxlength="200"></div>
      <div class="form-grid form-grid--2 mt-s">
        <div class="field"><label for="a-cat">Category</label><select id="a-cat" name="category"><?php foreach (MEMBER_ARTICLE_CATEGORIES as $c): ?><option<?= $c === $v['category'] ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="a-cover">Cover image <span class="opt">(optional)</span></label><input id="a-cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></div>
      </div>
      <div class="field mt-s"><label for="a-abs">Abstract / summary <span class="opt">(optional, up to 400 characters)</span></label><textarea id="a-abs" name="abstract" rows="2" maxlength="400"><?= e((string)$v['excerpt']) ?></textarea></div>
      <div class="field mt-s"><label for="a-body">Article</label><textarea id="a-body" name="body" rows="14" required placeholder="Leave a blank line between paragraphs."><?= e($plain) ?></textarea></div>
      <div class="field mt-s"><label for="a-doc">Attach a PDF <span class="opt">(optional — full paper or report, max 5MB)</span></label><input id="a-doc" type="file" name="document" accept="application/pdf"><?= $v['document'] ? '<p class="muted small">Current: <a href="' . e($v['document']) . '" target="_blank">attached PDF</a></p>' : '' ?></div>
      <?php if ($editable): ?><button class="btn btn--green mt-m"><?= icon('send', 'icon icon--sm') ?><?= $post ? 'Resubmit for review' : 'Submit for review' ?></button><?php endif; ?>
      </fieldset>
    </form>
    <?php
    portalBottom();
    exit;
}

$list = dbAll("SELECT id, title, slug, status, category, created_at, published_at FROM am_posts WHERE author_member_id = ? ORDER BY created_at DESC", [(int)$m['id']]);
portalTop('My articles', 'articles', $m);
?>
<div class="form-card">
  <div class="btn-row"><a class="btn btn--green" href="/portal/articles?new=1"><?= icon('book', 'icon icon--sm') ?>Write an article</a></div>
  <?php if ($list): ?>
    <div class="table-wrap mt-m"><table class="data-table">
      <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Date</th></tr></thead>
      <tbody><?php foreach ($list as $r): [$lab, $cls] = $labels[$r['status']] ?? [$r['status'], 'pill--amber']; ?><tr>
        <td><a href="<?= $r['status'] === 'published' ? e(postUrl($r)) : '/portal/articles?id=' . (int)$r['id'] ?>"><?= e($r['title']) ?></a></td>
        <td><?= e($r['category']) ?></td><td><span class="pill <?= $cls ?>"><?= e($lab) ?></span></td>
        <td><?= e(niceDate($r['published_at'] ?: $r['created_at'])) ?></td>
      </tr><?php endforeach; ?></tbody>
    </table></div>
  <?php else: ?><p class="muted mt-m">You haven’t submitted any articles yet.</p><?php endif; ?>
</div>
<?php portalBottom();
