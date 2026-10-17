<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

const SEO_PAGES = [
    '/' => 'index.php', '/about' => 'about.php', '/climate-action' => 'climate-action.php', '/programmes' => 'programmes.php',
    '/membership' => 'membership.php', '/partner' => 'partner.php', '/donate' => 'donate.php', '/news' => 'news.php',
    '/events' => 'events.php', '/contact' => 'contact.php', '/constitution' => 'constitution.php', '/verify' => 'verify.php', '/privacy' => 'privacy.php',
];

/** Default title/description written in the page file. */
function pageDefaults(string $file): array
{
    $src = (string)@file_get_contents(dirname(__DIR__) . '/' . $file);
    preg_match("/'title'\s*=>\s*'((?:[^'\\\\]|\\\\.)*)'/", $src, $t);
    preg_match("/'description'\s*=>\s*'((?:[^'\\\\]|\\\\.)*)'/", $src, $d);
    return ['title' => stripslashes($t[1] ?? ''), 'description' => preg_replace("/'\s*\.\s*siteStat\('members'\)\s*\.\s*'/", (string)siteStat('members'), stripslashes($d[1] ?? ''))];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (SEO_PAGES as $path => $file) {
        $t = mb_substr(trim((string)($_POST['title'][$path] ?? '')), 0, 70);
        $d = mb_substr(trim((string)($_POST['description'][$path] ?? '')), 0, 170);
        if ($t === '' && $d === '') dbRun("DELETE FROM am_page_meta WHERE path = ?", [$path]);
        else dbRun("INSERT INTO am_page_meta (path, title, description) VALUES (?,?,?) ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description)", [$path, $t ?: null, $d ?: null]);
    }
    logAdmin('seo.updated');
    flash('success', 'Search settings saved.');
    redirect('/admin/pages.php');
}

$over = [];
foreach (dbAll("SELECT * FROM am_page_meta") as $r) $over[$r['path']] = $r;
$host = parse_url(SITE_URL, PHP_URL_HOST);

$adminPageTitle = 'Pages & SEO';
$adminActive = 'pages';
include __DIR__ . '/includes/admin_head.php';
?>
<div class="am-alert am-alert-info"><i class="fa fa-lightbulb-o"></i><span>Leave a field blank to keep the built-in wording (shown greyed). Good titles are under 60 characters; descriptions 120–160. News posts and events have their own SEO fields.</span></div>
<form method="post"><?= csrfField() ?>
<?php foreach (SEO_PAGES as $path => $file): $def = pageDefaults($file); $o = $over[$path] ?? []; ?>
  <div class="am-card">
    <h2 class="am-card-title"><i class="fa fa-file-text-o"></i> <?= e($path) ?> <a class="am-right" href="<?= e($path) ?>" target="_blank">View ↗</a></h2>
    <div class="am-grid am-grid-2">
      <div>
        <div class="am-form-group"><label>Title</label><input class="am-input" name="title[<?= e($path) ?>]" maxlength="70" data-count-chars value="<?= e($o['title'] ?? '') ?>" placeholder="<?= e($def['title']) ?>"></div>
        <div class="am-form-group"><label>Description</label><textarea class="am-textarea" name="description[<?= e($path) ?>]" maxlength="170" data-count-chars style="min-height:64px" placeholder="<?= e($def['description']) ?>"><?= e($o['description'] ?? '') ?></textarea></div>
      </div>
      <div style="font-family:Arial,sans-serif;padding:14px 16px;border:1px solid var(--am-border);border-radius:10px;align-self:start">
        <div style="font-size:12px;color:#4d5156"><?= e($host . ($path === '/' ? '' : $path)) ?></div>
        <div style="font-size:18px;color:#1a0dab;margin:2px 0"><?= e(($o['title'] ?? '') ?: $def['title']) ?><?= $path === '/' ? '' : ' | AMPON' ?></div>
        <div style="font-size:13px;color:#4d5156;line-height:1.5"><?= e(mb_strimwidth(($o['description'] ?? '') ?: $def['description'], 0, 160, '…')) ?></div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
<button class="am-btn am-btn-primary"><i class="fa fa-save"></i> Save all</button>
</form>
<?php include __DIR__ . '/includes/admin_foot.php';
