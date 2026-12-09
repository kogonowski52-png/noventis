<?php
// Wyłącznie dla wbudowanego serwera PHP.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (is_string($path) && str_starts_with($path, '/assets/') && !str_contains($path, '..')
    && is_file(__DIR__ . $path)) {
    return false;
}
require __DIR__ . '/index.php';
