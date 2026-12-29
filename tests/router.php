<?php
declare(strict_types=1);

// Router khusus pratinjau lokal. Server bawaan PHP mengabaikan .htaccess.
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/' || preg_match('~^/(?:login|index|register|logout|seed_users|(?:admin|user)/[a-z]+)\.php$~D', $path)
    || preg_match('~^/assets/(?:css|js|img|vendor)/[a-zA-Z0-9._-]+\.(?:css|js|png|svg|woff2)$~D', $path)) {
    return false;
}
http_response_code(404);
echo 'Halaman tidak ditemukan.';
