<?php
declare(strict_types=1);

function icon(string $name, int $size = 20): string
{
    $src = e(url('assets/img/icons.svg#' . $name));
    return '<svg class="icon" aria-hidden="true" width="' . $size . '" height="' . $size .
        '"><use href="' . $src . '"></use></svg>';
}

function brand(): void
{
    ?>
    <a class="brand" href="<?= e(url(home_path())) ?>" aria-label="SejukAC">
        <svg width="36" height="36" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <?php foreach ([0, 60, 120] as $angle): ?>
                <path transform="rotate(<?= $angle ?> 20 20)" d="M20 2v36M14 6l6 5 6-5M14 34l6-5 6 5"/>
            <?php endforeach; ?>
        </svg>
        <span>Sejuk<b>AC</b></span>
    </a>
    <?php
}

function page_start(string $title, string $class = ''): void
{
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> · SejukAC</title>
        <link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
        <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap.min.css')) ?>">
        <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
        <?php if ($class === 'app-page'): ?>
            <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css?v=2')) ?>">
        <?php elseif ($class === 'landing-page'): ?>
            <link rel="stylesheet" href="<?= e(url('assets/css/landing.css?v=3')) ?>">
        <?php endif; ?>
        <script defer src="<?= e(url('assets/vendor/bootstrap.bundle.min.js')) ?>"></script>
        <script defer src="<?= e(url('assets/js/app.js?v=3')) ?>"></script>
    </head>
    <body class="<?= e($class) ?>">
    <?php
}

function page_end(): void
{
    echo '</body></html>';
}

function show_messages(?string $error = null): void
{
    $messages = [];
    if (isset($_SESSION['flash'])) {
        $messages[] = $_SESSION['flash'];
        unset($_SESSION['flash']);
    }
    if ($error) {
        $messages[] = [$error, 'danger'];
    }
    foreach ($messages as [$message, $type]): ?>
        <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endforeach;
}

function fail_page(int $status, string $title, string $description): void
{
    http_response_code($status);
    page_start($title, 'auth-page');
    ?>
    <main class="panel notice text-center">
        <div class="icon-box mx-auto mb-4"><?= icon('circle-alert', 26) ?></div>
        <h1><?= e($title) ?></h1>
        <p class="muted my-3"><?= e($description) ?></p>
        <a class="btn btn-primary mt-2" href="<?= e(url(home_path())) ?>">Kembali ke beranda</a>
    </main>
    <?php
    page_end();
    exit;
}

function auth_header(string $heading, string $description, ?string $error = null, bool $register = false): void
{
    page_start($heading, 'auth-page');
    ?>
    <main class="auth-shell <?= $register ? 'auth-register' : '' ?>">
        <section class="auth-art" aria-label="Tentang SejukAC">
            <?php brand(); ?>
            <div class="auth-caption">
                <h2>Sistem Pakar Diagnosa<br>Kerusakan AC Rumah</h2>
                <span class="method"><?= icon('network', 17) ?> Metode Certainty Factor</span>
            </div>
        </section>
        <section class="auth-content">
            <div class="auth-inner">
                <h1><?= e($heading) ?></h1>
                <p class="muted auth-intro"><?= e($description) ?></p>
                <?php show_messages($error);
}

function auth_footer(string $message, string $path, string $action): void
{
    ?>
                <div class="auth-switch"><?= e($message) ?> <a href="<?= e(url($path)) ?>"><?= e($action) ?></a></div>
            </div>
        </section>
    </main>
    <?php
    page_end();
}

function auth_input(string $key, string $label, string $symbol, string $hint, string $value, string $autocomplete, int $limit): void
{
    $secret = str_contains($autocomplete, 'password');
    ?>
    <div class="auth-field">
        <label for="<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
        <div class="input-icon">
            <?= icon($symbol) ?>
            <input class="form-control" type="<?= $secret ? 'password' : 'text' ?>" id="<?= e($key) ?>" name="<?= e($key) ?>"
                   autocomplete="<?= e($autocomplete) ?>" placeholder="<?= e($hint) ?>" required
                   maxlength="<?= $limit ?>" value="<?= $secret ? '' : e($value) ?>" <?= $autocomplete === 'new-password' ? 'minlength="8"' : '' ?>>
            <?php if ($secret): ?>
                <button type="button" class="reveal" data-toggle-password="<?= e($key) ?>" aria-label="Tampilkan <?= e(strtolower($label)) ?>" aria-pressed="false">
                    <?= icon('eye') ?><?= icon('eye-off') ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function app_header(string $title, string $active): void
{
    $user = current_user();
    $admin = $user['role'] === 'admin';
    $links = $admin ? [
        'dashboard' => ['layout-dashboard', 'Dashboard'],
        'komponen' => ['layers', 'Komponen'],
        'gejala' => ['activity', 'Gejala'],
        'pengetahuan' => ['network', 'Basis Pengetahuan'],
        'riwayat' => ['history', 'Riwayat'],
    ] : [
        'dashboard' => ['layout-dashboard', 'Dashboard'],
        'konsultasi' => ['stethoscope', 'Konsultasi'],
        'riwayat' => ['history', 'Riwayat'],
        'solusi' => ['book-open', 'Solusi'],
    ];
    page_start($title, 'app-page');
    ?>
    <header class="app-header d-print-none">
        <div class="container navbar navbar-expand-lg">
            <?php brand(); ?>
            <div class="dropdown account order-lg-last">
                <button class="account-button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></span>
                    <span class="d-none d-xl-block text-start"><strong><?= e($user['nama']) ?></strong><small><?= $admin ? 'Admin' : 'Pengguna' ?></small></span>
                    <?= icon('chevron-down', 16) ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <div class="px-3 py-2 text-break"><strong><?= e($user['nama']) ?></strong><div class="small muted">@<?= e($user['username']) ?></div></div>
                    <hr class="dropdown-divider">
                    <form action="<?= e(url('logout.php')) ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="dropdown-item text-danger"><?= icon('log-out', 17) ?> Keluar</button>
                    </form>
                </div>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Navigasi"><?= icon('menu', 24) ?></button>
            <nav class="collapse navbar-collapse" id="mainNav" aria-label="Menu utama">
                <div class="navbar-nav">
                    <?php foreach ($links as $path => [$symbol, $label]): ?>
                        <a href="<?= e(url($user['role'] . '/' . $path . '.php')) ?>" class="nav-link <?= $active === $path ? 'active' : '' ?>"
                           <?= $active === $path ? 'aria-current="page"' : '' ?>><?= icon($symbol, 18) ?><?= e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </nav>
        </div>
    </header>
    <main class="container app-main">
        <?php show_messages();
}

function app_footer(): void
{
    ?>
    </main>
    <footer class="container app-footer d-print-none">
        <span>© <?= date('Y') ?> SejukAC</span>
        <span>Sistem Pakar Diagnosa Kerusakan AC Rumah</span>
    </footer>
    <?php
    page_end();
}

function heading(string $title, string $description, string $actions = ''): void
{
    ?>
    <div class="heading">
        <div><h1><?= e($title) ?></h1><p class="muted mb-0"><?= e($description) ?></p></div>
        <?php if ($actions): ?><div class="actions d-print-none"><?= $actions ?></div><?php endif; ?>
    </div>
    <?php
}

function date_id(string $date): string
{
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $time = strtotime($date);
    return date('d', $time) . ' ' . $months[(int) date('n', $time) - 1] . date(' Y, H:i', $time) . ' WIB';
}

function decimal_id(float $value, int $digits = 2): string
{
    return rtrim(rtrim(number_format($value, $digits, ',', ''), '0'), ',');
}

function progress_bar(float $value, string $name): void
{
    $value = max(0, min($value, 100));
    ?>
    <div class="progress" role="progressbar" aria-label="<?= e($name) ?>" aria-valuenow="<?= e($value) ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width: <?= e($value) ?>%"></div>
    </div>
    <?php
}

function solution_list(string $solution): void
{
    echo '<ul class="solution-list">';
    foreach (preg_split('/\R/u', $solution) as $line) {
        if (trim($line) !== '') {
            echo '<li>' . e(trim($line)) . '</li>';
        }
    }
    echo '</ul>';
}

function empty_state(string $title, string $text, string $symbol = 'clipboard-list'): void
{
    ?>
    <div class="empty-state">
        <span class="icon-box"><?= icon($symbol, 25) ?></span>
        <h3><?= e($title) ?></h3>
        <p class="muted mb-0"><?= e($text) ?></p>
    </div>
    <?php
}
