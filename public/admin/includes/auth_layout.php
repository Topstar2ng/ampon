<?php
/** Minimal page shell for the sign-in screens. Call amAuthTop($title, $intro) … amAuthBottom(). */
function amAuthTop(string $title, string $intro = ''): void
{
    startSecureSession();   // before any output, so CSRF tokens persist
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — AMPON Admin</title>
<link rel="icon" href="/assets/img/brand/icon-32.png" type="image/png" sizes="32x32">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="/admin/css/admin.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="am-login-wrap">
  <div class="am-login-card">
    <div class="am-login-logo"><img src="/assets/img/brand/ampon-logo-160.png" alt="AMPON"></div>
    <h1><?= e($title) ?></h1>
    <?php if ($intro): ?><p><?= e($intro) ?></p><?php endif; ?>
<?php }

function amAuthBottom(): void
{ ?>
    <p style="text-align:center;margin-top:18px;font-size:12.5px"><a href="/">← Back to the website</a></p>
  </div>
</div>
</body>
</html>
<?php }

function amAuthAlert(string $type, string $msg): void
{
    if ($msg !== '') echo '<div class="am-alert am-alert-' . e($type) . '"><span>' . e($msg) . '</span></div>';
}
