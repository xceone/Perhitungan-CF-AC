<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/config/database.php';
function seed_users(): int
{
    $added = 0;
    $accounts = [
        ['Administrator', 'admin', bin2hex(random_bytes(12)), 'admin'],
        ['Pengguna', 'user', bin2hex(random_bytes(12)), 'user'],
    ];
    db()->beginTransaction();
    try {
        foreach ($accounts as [$name, $username, $password, $role]) {
            if (query('SELECT id FROM users WHERE username = ?', [$username])->fetchColumn()) {
                continue;
            }
            query('INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)',
                [$name, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $added++;
            $created[] = "$username  $password";
        }
        db()->commit();
        foreach ($created ?? [] as $line) echo $line, PHP_EOL;
        return $added;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

echo seed_users() . " akun baru. Simpan kata sandi yang tampil satu kali. Akun lama tetap sama.\n";
