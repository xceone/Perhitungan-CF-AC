<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect(home_path());
}

$error = null;
$username = field($_POST, 'username');
if (is_post()) {
    $password = $_POST['password'] ?? null;
    if ($username === '' || !is_string($password) || $password === '') {
        $error = 'Masukkan username dan kata sandi Anda.';
    } else {
        $account = query('SELECT id, nama, username, password, role FROM users WHERE username = ?', [$username])->fetch();
        if ($account && strlen($password) <= 72 && !str_contains($password, "\0") && password_verify($password, $account['password'])) {
            session_regenerate_id(true);
            unset($account['password']);
            $_SESSION = ['account' => $account, 'csrf_token' => bin2hex(random_bytes(32))];
            redirect(home_path());
        }
        $error = 'Username atau kata sandi salah. Silakan coba lagi.';
    }
}

auth_header('Selamat datang', 'Masuk ke akun Anda untuk melanjutkan.', $error);
?>
<form method="post" id="login-form">
    <?= csrf_field() ?>
    <?php
    auth_input('username', 'Username', 'user', 'Masukkan username', $username, 'username', 40);
    auth_input('password', 'Kata sandi', 'lock-keyhole', 'Masukkan kata sandi', '', 'current-password', 72);
    ?>
    <div class="form-check remember">
        <input type="checkbox" class="form-check-input" id="remember">
        <label class="form-check-label" for="remember">Ingat username saya</label>
    </div>
    <button class="btn btn-primary w-100 submit-auth">Masuk <?= icon('arrow-right') ?></button>
</form>
<?php auth_footer('Belum punya akun?', 'register.php', 'Daftar sekarang');
