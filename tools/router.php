<?php
// Local dev router mirroring public/.htaccess:
//   php -S localhost:8090 -t public tools/router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = $_SERVER['DOCUMENT_ROOT'];

foreach (['/includes/', '/lib/', '/database/', '/cron/', '/portal/_'] as $blocked) {
    if (str_starts_with($path, $blocked)) { http_response_code(403); exit('Forbidden'); }
}
if ($path !== '/' && is_file($root . $path) && !str_ends_with($path, '.php')) return false;

$routes = [
    '#^/sitemap\.xml$#'                         => ['/sitemap.php'],
    '#^/robots\.txt$#'                          => ['/robots.php'],
    '#^/site\.webmanifest$#'                    => ['/manifest.php'],
    '#^/news/feed/?$#'                          => ['/news-feed.php'],
    '#^/news/([a-z0-9-]+)/?$#'                  => ['/news-post.php', 'slug'],
    '#^/events/([a-z0-9-]+)/?$#'                => ['/event.php', 'slug'],
    '#^/pay/([a-z]+)/?$#'                       => ['/pay.php', 'action'],
    '#^/newsletter/(confirm|unsubscribe)/([a-f0-9]{32})/?$#' => ['/newsletter.php', 'action', 'token'],
    '#^/portal/?$#'                             => ['/portal/index.php'],
    '#^/portal/([a-z0-9-]+)/?$#'                   => ['/portal/$1.php'],
    '#^/admin/?$#'                              => ['/admin/index.php'],
];
foreach ($routes as $re => $target) {
    if (preg_match($re, $path, $m)) {
        $file = $target[0];
        foreach (array_slice($target, 1) as $i => $key) $_GET[$key] = $m[$i + 1];
        if (str_contains($file, '$1')) $file = str_replace('$1', $m[1], $file);
        break;
    }
}
$file ??= $path === '/' ? '/index.php' : (str_ends_with($path, '.php') ? $path : rtrim($path, '/') . '.php');
if (is_file($root . $file)) {
    $_SERVER['SCRIPT_NAME'] = $file;
    $_SERVER['SCRIPT_FILENAME'] = $root . $file;
    chdir(dirname($root . $file));
    require $root . $file;
    return true;
}
http_response_code(404);
require $root . '/404.php';
