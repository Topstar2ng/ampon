<?php
declare(strict_types=1);
header('Content-Type: application/manifest+json; charset=utf-8');
echo json_encode([
    'name'             => 'AMPON — Association of Meteorological Professionals of Nigeria',
    'short_name'       => 'AMPON',
    'start_url'        => '/',
    'display'          => 'browser',
    'background_color' => '#FAFBF8',
    'theme_color'      => '#0B2A3F',
    'icons'            => [
        ['src' => '/assets/img/brand/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => '/assets/img/brand/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
