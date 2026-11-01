<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

const POST_CATEGORIES = ['News', 'Announcements', 'Climate', 'Programmes', 'Events', 'Members', 'Press'];
const POST_STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'review' => 'Awaiting review (member article)', 'returned' => 'Returned to author for changes'];

$id   = (int)($_GET['id'] ?? 0);
$edit = $id || isset($_GET['new']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'save');
    if ($action === 'delete') {
        $p = dbOne("SELECT title FROM am_posts WHERE id = ?", [$id]);
        dbRun("DELETE FROM am_posts WHERE id = ?", [$id]);
        logAdmin('post.deleted', 'post', $id, (string)($p['title'] ?? ''));
        flash('success', 'Post deleted.');
        redirect('/admin/news.php');
    }
    $title = trim((string)($_POST['title'] ?? ''));
    if ($title === '') { flash('error', 'Give the post a title.'); redirect($id ? "/admin/news.php?id=$id" : '/admin/news.php?new=1'); }
    $cover = (string)($_POST['current_cover'] ?? '');
    if (!empty($_FILES['cover']['name'])) {
        $up = uploadImage($_FILES['cover'], 'news');
        if (isset($up['error'])) { flash('error', $up['error']); redirect($id ? "/admin/news.php?id=$id" : '/admin/news.php?new=1'); }
        $cover = $up['path'];
    }
    if (!empty($_POST['remove_cover'])) $cover = '';
    $doc = (string)($_POST['current_document'] ?? '');
    if (!empty($_FILES['document']['name'])) {
        $up = uploadDocument($_FILES['document']);
        if (isset($up['error'])) { flash('error', $up['error']); redirect($id ? "/admin/news.php?id=$id" : '/admin/news.php?new=1'); }
        $doc = $up['path'];
    }
    if (!empty($_POST['remove_document'])) $doc = '';
    $before = $id ? dbOne("SELECT status, author_member_id FROM am_posts WHERE id = ?", [$id]) : null;
    $status = array_key_exists($_POST['status'] ?? '', POST_STATUSES) ? $_POST['status'] : 'draft';
    $note = mb_substr(trim((string)($_POST['review_note'] ?? '')), 0, 500) ?: null;
    $pub = trim((string)($_POST['published_at'] ?? ''));
    $pubAt = $pub !== '' ? date('Y-m-d H:i:s', strtotime($pub)) : ($status === 'published' ? date('Y-m-d H:i:s') : null);
    $body = cleanHtml((string)($_POST['body'] ?? ''));
    $excerpt = trim((string)($_POST['excerpt'] ?? '')) ?: excerptOf($body, 220);
    $vals = [
        $title, uniqueSlug('am_posts', trim((string)($_POST['slug'] ?? '')) ?: $title, $id), mb_substr($excerpt, 0, 400), $body, $cover ?: null,
        in_array($_POST['category'] ?? '', POST_CATEGORIES, true) ? $_POST['category'] : 'News', $status, !empty($_POST['featured']) ? 1 : 0,
        mb_substr(trim((string)($_POST['meta_title'] ?? '')), 0, 70) ?: null, mb_substr(trim((string)($_POST['meta_description'] ?? '')), 0, 170) ?: null,
        trim((string)($_POST['author_name'] ?? '')) ?: null, $pubAt,
    ];
    if ($id) {
        dbRun("UPDATE am_posts SET title=?, slug=?, excerpt=?, body=?, cover_image=?, category=?, status=?, featured=?, meta_title=?, meta_description=?, author_name=?, published_at=? WHERE id = ?", [...$vals, $id]);
        dbRun("UPDATE am_posts SET document = ?, review_note = ? WHERE id = ?", [$doc ?: null, $note, $id]);
        logAdmin('post.updated', 'post', $id, $title);
        // Tell a member author when their article is published or sent back.
        if ($before && $before['author_member_id'] && $before['status'] !== $status && in_array($status, ['published', 'returned'], true)
            && ($author = dbOne("SELECT * FROM am_members WHERE id = ?", [(int)$before['author_member_id']]))) {
            $post = dbOne("SELECT * FROM am_posts WHERE id = ?", [$id]);
            sendHtmlMail($author['email'], $status === 'published' ? 'Your article is published' : 'Your article needs a few changes', emailLayout(
                $status === 'published' ? 'Your article is live' : 'Changes requested',
                '<p>Dear ' . e($author['first_name']) . ',</p><p>Your article <strong>' . e($title) . '</strong> '
                . ($status === 'published' ? 'has been published on the AMPON website. Thank you for contributing!' : 'was returned by the editors.') . '</p>'
                . ($status === 'returned' && $note ? '<p><em>' . nl2br(e($note)) . '</em></p><p>You can edit and resubmit it from the member portal.</p>' : ''),
                $status === 'published' ? 'Read it on the site' : 'Edit my article', $status === 'published' ? url(postUrl($post)) : url("/portal/articles?id=$id")));
        }
    } else {
        $id = (int)dbRun("INSERT INTO am_posts (title, slug, excerpt, body, cover_image, category, status, featured, meta_title, meta_description, author_name, published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)", $vals);
        dbRun("UPDATE am_posts SET document = ?, review_note = ? WHERE id = ?", [$doc ?: null, $note, $id]);
        logAdmin('post.created', 'post', $id, $title);
    }
    flash('success', $status === 'published' ? (strtotime((string)$pubAt) > time() ? 'Saved — scheduled for ' . niceDate($pubAt, 'j M Y, g:ia') . '.' : 'Published.') : ['draft' => 'Draft saved.', 'review' => 'Saved — still awaiting review.', 'returned' => 'Returned to the author.'][$status]);
    redirect("/admin/news.php?id=$id");
}

$adminActive = 'news';
if ($edit) {
    $p = $id ? dbOne("SELECT * FROM am_posts WHERE id = ?", [$id]) : null;
    if ($id && !$p) redirect('/admin/news.php');
    $p ??= ['title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'cover_image' => '', 'category' => 'News', 'status' => 'draft', 'featured' => 0, 'meta_title' => '', 'meta_description' => '', 'author_name' => 'AMPON Secretariat', 'published_at' => null];
    $adminPageTitle = $id ? 'Edit post' : 'New post';
    $adminUsesEditor = true;
    include __DIR__ . '/includes/admin_head.php';
    ?>
    <p style="margin-bottom:14px"><a href="/admin/news.php">← All posts</a><?php if ($id && $p['status'] === 'published'): ?> · <a href="/news/<?= e($p['slug']) ?>" target="_blank">View on site ↗</a><?php endif; ?></p>
    <form method="post" enctype="multipart/form-data"><?= csrfField() ?>
    <div class="am-split">
      <div class="am-card">
        <div class="am-form-group"><label for="title">Title</label><input class="am-input" id="title" name="title" value="<?= e($p['title']) ?>" data-slug-source="#slug" required style="font-size:18px;font-weight:600"></div>
        <div class="am-form-group"><label for="slug">URL</label><div style="display:flex;align-items:center;gap:6px"><span class="am-muted">/news/</span><input class="am-input" id="slug" name="slug" value="<?= e($p['slug']) ?>"></div></div>
        <div class="am-form-group"><label>Article</label><div data-editor data-field="#bodyField"><?= cleanHtml($p['body']) ?></div><input type="hidden" name="body" id="bodyField"></div>
        <div class="am-form-group"><label for="excerpt">Summary</label><textarea class="am-textarea" id="excerpt" name="excerpt" maxlength="400" data-count-chars style="min-height:80px" placeholder="Shown on the news page and in search results. Leave blank to use the opening lines."><?= e($p['excerpt']) ?></textarea></div>
      </div>
      <div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-paper-plane"></i> Publish</h2>
          <?php if (!empty($p['author_member_id'])): ?><p class="am-alert am-alert-info" style="margin-bottom:12px"><i class="fa fa-user"></i><span>Written by member <a href="/admin/member.php?id=<?= (int)$p['author_member_id'] ?>"><?= e((string)$p['author_name']) ?></a>. Publishing or returning it emails the author.</span></p><?php endif; ?>
          <div class="am-form-group"><label>Status</label><select class="am-select" name="status"><?php foreach (POST_STATUSES as $k => $l): if (in_array($k, ['review', 'returned'], true) && empty($p['author_member_id'])) continue; ?><option value="<?= $k ?>"<?= $p['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
          <?php if (!empty($p['author_member_id'])): ?><div class="am-form-group"><label>Note to the author <small class="am-muted">(when returning)</small></label><textarea class="am-textarea" name="review_note" style="min-height:70px"><?= e((string)($p['review_note'] ?? '')) ?></textarea></div><?php endif; ?>
          <div class="am-form-group"><label>Publish date</label><input class="am-input" type="datetime-local" name="published_at" value="<?= $p['published_at'] ? date('Y-m-d\TH:i', strtotime($p['published_at'])) : '' ?>"><small>Set a future date to schedule.</small></div>
          <div class="am-form-group"><label>Category</label><select class="am-select" name="category"><?php foreach (POST_CATEGORIES as $c): ?><option<?= $c === $p['category'] ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
          <div class="am-form-group"><label>Author</label><input class="am-input" name="author_name" value="<?= e($p['author_name']) ?>"></div>
          <label class="am-check" style="margin-bottom:14px"><input type="checkbox" name="featured" value="1"<?= $p['featured'] ? ' checked' : '' ?>> Feature at the top of the news page</label>
          <button class="am-btn am-btn-primary am-btn-block"><i class="fa fa-save"></i> Save</button>
        </div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-image"></i> Cover image</h2>
          <input type="hidden" name="current_cover" value="<?= e($p['cover_image']) ?>">
          <div class="am-img-preview" id="coverPrev"><?php if ($p['cover_image']): ?><img src="<?= e($p['cover_image']) ?>" alt=""><?php endif; ?></div>
          <input class="am-input" type="file" name="cover" accept="image/*" data-preview="#coverPrev" style="margin-top:8px">
          <small class="am-hint">Landscape, at least 1200×630px. Also used when the post is shared.</small>
          <?php if ($p['cover_image']): ?><label class="am-check" style="margin-top:8px"><input type="checkbox" name="remove_cover" value="1"> Remove image</label><?php endif; ?>
        </div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-file-pdf-o"></i> Attached PDF</h2>
          <input type="hidden" name="current_document" value="<?= e((string)($p['document'] ?? '')) ?>">
          <?php if (!empty($p['document'])): ?><p><a href="<?= e($p['document']) ?>" target="_blank">View attached PDF ↗</a></p><label class="am-check"><input type="checkbox" name="remove_document" value="1"> Remove PDF</label><?php endif; ?>
          <input class="am-input" type="file" name="document" accept="application/pdf" style="margin-top:8px">
          <small class="am-hint">Optional: a full paper or report readers can download.</small>
        </div>
        <div class="am-card">
          <h2 class="am-card-title"><i class="fa fa-search"></i> Search engines</h2>
          <div class="am-form-group"><label>SEO title</label><input class="am-input" name="meta_title" maxlength="70" data-count-chars value="<?= e($p['meta_title']) ?>" placeholder="Defaults to the post title"></div>
          <div class="am-form-group"><label>Meta description</label><textarea class="am-textarea" name="meta_description" maxlength="170" data-count-chars style="min-height:70px" placeholder="Defaults to the summary"><?= e($p['meta_description']) ?></textarea></div>
        </div>
      </div>
    </div>
    </form>
    <?php if ($id): ?><form method="post" style="margin-top:4px"><?= csrfField() ?><button class="am-btn am-btn-danger am-btn-sm" name="action" value="delete" data-confirm="Delete this post permanently?"><i class="fa fa-trash"></i> Delete post</button></form><?php endif; ?>
    <?php
    include __DIR__ . '/includes/admin_foot.php';
    exit;
}

$rows = dbAll("SELECT id, title, slug, category, status, featured, published_at, views, cover_image, author_member_id, author_name FROM am_posts ORDER BY status = 'review' DESC, COALESCE(published_at, created_at) DESC");
$adminPageTitle = 'News';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-card">
  <div class="am-filters"><span class="am-muted"><?= count($rows) ?> post(s)</span><a class="am-btn am-btn-primary" style="margin-left:auto" href="?new=1"><i class="fa fa-plus"></i> New post</a></div>
  <div class="am-table-wrap"><table class="am-table">
    <tr><th></th><th>Title</th><th>Category</th><th>Status</th><th>Date</th><th class="num">Views</th></tr>
    <?php foreach ($rows as $r):
        $scheduled = $r['status'] === 'published' && strtotime((string)$r['published_at']) > time(); ?>
      <tr>
        <td><?php if ($r['cover_image']): ?><img class="am-thumb" src="<?= e($r['cover_image']) ?>" alt=""><?php endif; ?></td>
        <td><a href="?id=<?= (int)$r['id'] ?>"><strong><?= e($r['title']) ?></strong></a><?= $r['featured'] ? ' <span class="am-badge am-badge-info">Featured</span>' : '' ?><br><small>/news/<?= e($r['slug']) ?></small></td>
        <td><?= e($r['category']) ?></td>
        <td><?= $scheduled ? '<span class="am-badge am-badge-info">Scheduled</span>' : ['published' => '<span class="am-badge am-badge-success">Published</span>', 'review' => '<span class="am-badge am-badge-warning">Awaiting review</span>', 'returned' => '<span class="am-badge am-badge-muted">Returned to author</span>'][$r['status']] ?? '<span class="am-badge am-badge-muted">Draft</span>' ?><?= $r['author_member_id'] ? '<br><small>by ' . e((string)$r['author_name']) . '</small>' : '' ?></td>
        <td><small><?= e(niceDate($r['published_at'], 'j M Y, H:i')) ?></small></td>
        <td class="num"><?= number_format((int)$r['views']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="am-empty">No posts yet. <a href="?new=1">Write the first one</a>.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/admin_foot.php';
