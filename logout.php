<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
if (!is_post()) {
    header('Allow: POST');
    fail_page(405, 'Gunakan menu akun', 'Pilih Keluar pada menu akun Anda.');
}

$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'domain' => $params['domain'],
    'secure' => $params['secure'],
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_destroy();
redirect('index.php');
