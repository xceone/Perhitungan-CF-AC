<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');

$directory = dirname($_SERVER['SCRIPT_NAME']);
if (in_array(basename($_SERVER['SCRIPT_FILENAME'], '.php'), ['login', 'logout', 'register', 'index', 'seed_users'], true)) {
    $basePath = $directory;
} else {
    $basePath = dirname($directory);
}
define('BASE_PATH', rtrim(str_replace('\\', '/', $basePath), '/'));

session_name('sejukac2_' . substr(sha1(BASE_PATH), 0, 10));
session_set_cookie_params([
    'lifetime' => 0,
    'path' => BASE_PATH . '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('Content-Type: text/html; charset=UTF-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function field(array $data, string $key): string
{
    return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
}

function positive_id(mixed $value): int
{
    return (int) filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [$message, $type];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function current_user(): ?array
{
    return $_SESSION['account'] ?? null;
}

function home_path(): string
{
    return current_user() ? current_user()['role'] . '/dashboard.php' : 'index.php';
}

function require_login(): void
{
    if (!current_user()) {
        flash('Silakan masuk untuk mengakses halaman ini.', 'warning');
        redirect('login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if (current_user()['role'] !== $role) {
        fail_page(403, 'Akses dibatasi', 'Akun Anda tidak memiliki izin untuk membuka halaman ini.');
    }
}

require_once __DIR__ . '/layout.php';

set_exception_handler(static function (Throwable $error): void {
    error_log((string) $error);
    fail_page(500, 'Permintaan belum berhasil', 'Coba lagi atau periksa koneksi MySQL dan impor database.sql sesuai panduan instalasi.');
});

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
if (is_post() && !hash_equals($_SESSION['csrf_token'], field($_POST, 'csrf_token'))) {
    fail_page(403, 'Formulir telah kedaluwarsa', 'Silakan buka kembali halaman dan kirim ulang formulir.');
}
