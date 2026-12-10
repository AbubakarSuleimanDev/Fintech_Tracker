<?php
/**
 * Dynamic Web App Manifest (served as a real, same-origin URL so Chrome
 * treats the app as installable).
 */
require_once __DIR__ . '/includes/config.php';
$basePath = BASE_URL;

header('Content-Type: application/manifest+json');
echo json_encode([
    'name'             => 'ZATMIHA',
    'short_name'       => 'ZATMIHA',
    'description'      => 'Weekly Contribution Management',
    'id'               => $basePath . '/',
    'scope'            => $basePath . '/',
    'start_url'        => $basePath . '/index.php',
    'display'          => 'standalone',
    'prefer_related_applications' => false,
    'background_color' => '#0f172a',
    'theme_color'      => '#059669',
    'icons' => [
        [
            'src'   => $basePath . '/assets/img/icon-192x192.png',
            'sizes' => '192x192',
            'type'  => 'image/png',
        ],
        [
            'src'   => $basePath . '/assets/img/icon-512x512.png',
            'sizes' => '512x512',
            'type'  => 'image/png',
        ],
    ],
]);