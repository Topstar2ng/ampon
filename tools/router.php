<?php
// Local dev router mirroring public/.htaccess: php -S localhost:8080 -t public tools/router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = $_SERVER['DOCUMENT_ROOT'];
if ($path !== '/' && is_file($root . $path)) {
    if (str_starts_with($path, '/includes/')) { http_response_code(403); exit; }
    if (!str_ends_with($path, '.php')) return false;
}
$map = ['/sitemap.xml' => '/sitemap.php', '/robots.txt' => '/robots.php', '/site.webmanifest' => '/manifest.php'];
$file = $map[$path] ?? ($path === '/' ? '/index.php' : rtrim($path, '/') . (str_ends_with($path, '.php') ? '' : '.php'));
if (is_file($root . $file)) { chdir(dirname($root . $file)); require $root . $file; return true; }
http_response_code(404); require $root . '/404.php';
