<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect(home_path());
}

$error = null;
$name = field($_POST, 'nama');
$username = field($_POST, 'username');
if (is_post()) {
    $password = $_POST['password'] ?? null;
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $error = 'Nama lengkap harus terdiri dari 2 hingga 100 karakter.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/D', $username)) {
        $error = 'Gunakan 3–40 karakter berupa huruf, angka, titik, garis bawah, atau tanda hubung untuk username.';
    } elseif (!is_string($password) || mb_strlen(trim($password)) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Kata sandi minimal 8 karakter dan maksimal 72 byte.';
    } elseif ($password !== ($_POST['konfirmasi'] ?? null)) {
        $error = 'Konfirmasi kata sandi belum sesuai.';
    } elseif (in_array(strtolower($username), ['admin', 'user'], true)) {
        $error = 'Username ini sudah dicadangkan. Gunakan username lain.';
    } else {
        try {
            query("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'user')",
                [$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
            flash('Akun berhasil dibuat. Silakan masuk.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            $error = 'Username sudah dipakai. Silakan pilih username lain.';
        }
    }
}

auth_header('Buat akun', 'Daftar untuk mulai mendiagnosa AC rumah Anda.', $error, true);
?>
<form method="post">
    <?= csrf_field() ?>
    <?php
    auth_input('nama', 'Nama lengkap', 'circle-user-round', 'Masukkan nama lengkap', $name, 'name', 100);
    auth_input('username', 'Username', 'user', 'Pilih username', $username, 'username', 40);
    auth_input('password', 'Kata sandi', 'lock-keyhole', 'Minimal 8 karakter', '', 'new-password', 72);
    auth_input('konfirmasi', 'Konfirmasi kata sandi', 'lock-keyhole', 'Ulangi kata sandi', '', 'new-password', 72);
    ?>
    <button class="btn btn-primary w-100 submit-auth">Daftar <?= icon('arrow-right') ?></button>
</form>
<?php auth_footer('Sudah punya akun?', 'login.php', 'Masuk');
