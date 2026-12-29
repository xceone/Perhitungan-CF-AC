<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/penjelasan.php';

$user = current_user();
$isAdmin = $user && $user['role'] === 'admin';
$primaryActionUrl = $user
    ? url($isAdmin ? 'admin/dashboard.php' : 'user/konsultasi.php')
    : url('login.php');
$primaryActionLabel = $user
    ? ($isAdmin ? 'Buka Dashboard Admin' : 'Mulai Diagnosa')
    : 'Mulai Diagnosa';

$dbReady = true;
$stats = ['komponen' => 0, 'gejala' => 0, 'aturan' => 0, 'riwayat' => 0];
$components = [];
$symptoms = [];
$rules = [];

try {
    $stats = query('SELECT
        (SELECT COUNT(*) FROM komponen) AS komponen,
        (SELECT COUNT(*) FROM gejala) AS gejala,
        (SELECT COUNT(*) FROM basis_pengetahuan) AS aturan,
        (SELECT COUNT(*) FROM riwayat_diagnosa) AS riwayat')->fetch() ?: $stats;

    $components = query('SELECT k.id, k.kode_komponen, k.nama_komponen, k.kode_solusi, k.solusi,
            COUNT(b.id) AS jumlah_gejala, MAX(b.cf_pakar) AS max_cf
        FROM komponen k
        LEFT JOIN basis_pengetahuan b ON b.komponen_id = k.id
        GROUP BY k.id
        ORDER BY k.kode_komponen')->fetchAll();

    $symptoms = query('SELECT g.kode_gejala, g.nama_gejala,
            EXISTS (SELECT 1 FROM basis_pengetahuan b WHERE b.gejala_id = g.id) AS aktif
        FROM gejala g
        ORDER BY g.kode_gejala')->fetchAll();

    $rules = load_cf_rules();
} catch (Throwable $error) {
    error_log('Landing DB notice: ' . $error->getMessage());
    $dbReady = false;
}

$componentIcons = [
    'K01' => ['cpu', ''],
    'K02' => ['zap', 'orange'],
    'K03' => ['fan', 'teal'],
    'K04' => ['thermometer-snowflake', 'cyan'],
];

if (is_post()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $answers = is_array($_POST['cf'] ?? null) ? $_POST['cf'] : [];
    if (!$dbReady || array_diff(array_keys($answers), array_column($symptoms, 'kode_gejala'))) {
        $result = ['error' => 'Data berubah atau tidak tersedia. Muat ulang halaman.'];
    } else {
        $result = diagnose_cf($answers, $rules);
        foreach ($result['hasil'] as &$item) {
            $item['penjelasan'] = explain_component($item);
        }
        unset($item);
    }
    echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

$example = diagnose_cf(['G01' => .5, 'G03' => 1], $rules);
$demo = empty($example['tanpa_aturan']) ? ($example['hasil'][0] ?? null) : null;
page_start('Dashboard Awal', 'landing-page');
?>
<header class="landing-header">
    <div class="container navbar navbar-expand-lg">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="SejukAC Beranda">
            <svg width="34" height="34" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <?php foreach ([0, 60, 120] as $angle): ?>
                    <path transform="rotate(<?= $angle ?> 20 20)" d="M20 2v36M14 6l6 5 6-5M14 34l6-5 6 5"/>
                <?php endforeach; ?>
            </svg>
            <span>Sejuk<b>AC</b></span>
        </a>

        <div class="nav-auth order-lg-last ms-auto ms-lg-0">
            <?php if ($user): ?>
                <span class="nav-user-pill d-none d-sm-inline-flex">
                    <span class="nav-user-avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></span>
                    <span><?= e($user['nama']) ?></span>
                </span>
                <a class="btn btn-primary btn-sm" href="<?= e(url(home_path())) ?>">
                    <?= icon('layout-dashboard', 16) ?> Dashboard
                </a>
            <?php else: ?>
                <a class="btn btn-light btn-sm" href="<?= e(url('login.php')) ?>">
                    <?= icon('log-in', 16) ?> Masuk
                </a>
                <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">
                    Daftar
                </a>
            <?php endif; ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Buka navigasi">
                <?= icon('menu', 23) ?>
            </button>
        </div>

        <nav class="collapse navbar-collapse" id="landingNav" aria-label="Navigasi beranda">
            <div class="navbar-nav">
                <a class="nav-link" href="#ringkasan">Ringkasan</a>
                <a class="nav-link" href="#komponen">Komponen AC</a>
                <a class="nav-link" href="#simulasi">Simulasi CF</a>
                <a class="nav-link" href="#cara-kerja">Cara Kerja</a>
            </div>
        </nav>
    </div>
</header>

<main>
    <section id="ringkasan" class="hero-section landing-section">
        <div class="container">
            <?php show_messages(); ?>
            <?php if (!$dbReady): ?>
                <div class="alert alert-warning" role="alert">
                    Database <strong>sejuk_ac</strong> belum terhubung. Impor <code>database.sql</code> dan pastikan MySQL XAMPP aktif.
                </div>
            <?php endif; ?>

            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="hero-pill">
                        <?= icon('network', 16) ?> Sistem Pakar AC Rumah · Metode Certainty Factor
                    </div>
                    <h1 class="hero-title">
                        Diagnosa Kerusakan AC Rumah <span>Cepat &amp; Terukur</span>
                    </h1>
                    <p class="hero-lead">
                        Identifikasi kemungkinan kerusakan komponen AC dari gejala yang Anda alami, lengkap dengan peringkat persentase keyakinan CF, rincian perhitungan, dan laporan siap cetak A4.
                    </p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="<?= e($primaryActionUrl) ?>">
                            <?= icon($isAdmin ? 'layout-dashboard' : 'stethoscope', 19) ?>
                            <?= e($primaryActionLabel) ?>
                            <?= icon('arrow-right', 17) ?>
                        </a>
                        <a class="btn btn-light" href="#simulasi">
                            <?= icon('gauge', 18) ?> Coba Simulasi Cepat
                        </a>
                    </div>
                    <div class="hero-note">
                        <span><?= icon('circle-check', 16) ?> Ringan &amp; 100% lokal</span>
                        <span><?= icon('circle-check', 16) ?> Rumus CF transparan</span>
                        <span><?= icon('circle-check', 16) ?> Laporan PDF A4</span>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="panel hero-visual">
                        <div class="hero-media">
                            <img src="<?= e(url('assets/img/sejuk.png')) ?>" alt="Ilustrasi unit AC rumah SejukAC" decoding="async">
                            <span class="hero-media-badge"><?= icon('wind', 14) ?> Analisis Berbasis Gejala</span>
                        </div>
                        <?php if ($demo): ?>
                        <div class="hero-snapshot">
                            <div class="hero-snapshot-top">
                                <small>CONTOH HASIL DIAGNOSA</small>
                                <span class="tag teal">CF Gabungan</span>
                            </div>
                            <div class="hero-snapshot-title">
                                <strong><?= e($demo['kode_komponen'] . ' · ' . $demo['nama_komponen']) ?></strong>
                                <span><?= e(decimal_id($demo['persentase'])) ?>%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Contoh skor CF" aria-valuenow="<?= $demo['persentase'] ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= $demo['persentase'] ?>%"></div>
                            </div>
                            <div class="hero-snapshot-foot">
                                <span>G01 (0,5) + G03 (1,0)</span>
                                <span>Solusi <?= e($demo['kode_solusi']) ?> tersedia</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="kpi-grid" aria-label="Ringkasan basis pengetahuan">
                <div class="panel kpi-card">
                    <span class="icon-box"><?= icon('layers', 22) ?></span>
                    <div>
                        <div class="kpi-value"><?= (int) $stats['komponen'] ?></div>
                        <div class="kpi-label">Kategori Komponen</div>
                        <div class="kpi-sub">Kelompok kerusakan AC</div>
                    </div>
                </div>
                <div class="panel kpi-card">
                    <span class="icon-box teal"><?= icon('activity', 22) ?></span>
                    <div>
                        <div class="kpi-value"><?= (int) $stats['gejala'] ?></div>
                        <div class="kpi-label">Indikator Gejala</div>
                        <div class="kpi-sub">Gejala indoor &amp; outdoor</div>
                    </div>
                </div>
                <div class="panel kpi-card">
                    <span class="icon-box orange"><?= icon('network', 22) ?></span>
                    <div>
                        <div class="kpi-value"><?= (int) $stats['aturan'] ?></div>
                        <div class="kpi-label">Aturan CF</div>
                        <div class="kpi-sub">Bobot relasi gejala</div>
                    </div>
                </div>
                <div class="panel kpi-card">
                    <span class="icon-box cyan"><?= icon('clipboard-check', 22) ?></span>
                    <div>
                        <div class="kpi-value"><?= (int) $stats['riwayat'] ?></div>
                        <div class="kpi-label">Diagnosa Tercatat</div>
                        <div class="kpi-sub">Riwayat konsultasi tersimpan</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="komponen" class="landing-section">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="section-kicker"><?= icon('layers', 15) ?> Basis Pengetahuan</div>
                    <h2>Kelompok Komponen &amp; Solusi AC</h2>
                    <p class="muted">Ringkasan komponen AC yang dicakup sistem pakar beserta jumlah relasi gejala dan rekomendasi penanganan awal.</p>
                </div>
                <a class="section-link" href="<?= e(url($user && !$isAdmin ? 'user/solusi.php' : 'login.php')) ?>">
                    <?= $user && !$isAdmin ? 'Buka katalog solusi' : 'Masuk untuk katalog lengkap' ?> <?= icon('arrow-right', 16) ?>
                </a>
            </div>

            <?php if ($components): ?>
                <div class="row g-3 g-lg-4">
                    <?php foreach ($components as $component):
                        [$symbol, $color] = $componentIcons[$component['kode_komponen']] ?? ['wrench', ''];
                        $maxCf = $component['max_cf'] !== null ? decimal_id((float) $component['max_cf']) : '-';
                        ?>
                        <div class="col-md-6 col-xl-3">
                            <article class="panel comp-card">
                                <div class="comp-head">
                                    <span class="icon-box <?= e($color) ?>"><?= icon($symbol, 23) ?></span>
                                    <span class="code"><?= e($component['kode_komponen']) ?> · <?= e($component['kode_solusi']) ?></span>
                                </div>
                                <h3><?= e($component['nama_komponen']) ?></h3>
                                <div class="comp-meta">
                                    <span class="meta-chip"><?= (int) $component['jumlah_gejala'] ?> gejala</span>
                                    <span class="meta-chip">Bobot maks <?= e($maxCf) ?></span>
                                </div>
                                <?php solution_list($component['solusi']); ?>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="panel">
                    <?php empty_state('Data komponen belum tersedia', 'Impor database.sql untuk memuat komponen dan aturan CF.', 'layers'); ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section id="simulasi" class="landing-section">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="section-kicker"><?= icon('gauge', 15) ?> Pratinjau Interaktif</div>
                    <h2>Simulasi Cepat Certainty Factor</h2>
                    <p class="muted">Pilih satu atau beberapa gejala untuk melihat estimasi kerusakan secara instan di halaman awal. Hasil simulasi tidak disimpan ke riwayat.</p>
                </div>
            </div>

            <p class="small muted">Pilih gejala dalam satu periode. Bedakan aliran lemah sejak awal (G02) dan yang melemah kemudian (G10). Skor menunjukkan dukungan aturan untuk kategori awal. Bobot rancangan belum diuji di lapangan.</p>
            <div id="sim-status" class="alert alert-warning" role="status" hidden></div>
            <div id="cf-simulator" data-endpoint="<?= e(url('index.php')) ?>" data-token="<?= e($_SESSION['csrf_token']) ?>">
                <div class="row g-4 align-items-start">
                    <div class="col-lg-7">
                        <div class="panel sim-panel">
                            <div class="sim-toolbar">
                                <div class="sim-search-wrap">
                                    <?= icon('search', 16) ?>
                                    <input type="search" id="sim-search" class="form-control" placeholder="Cari kode atau gejala AC..." aria-label="Cari gejala AC">
                                </div>
                                <div class="sim-actions">
                                    <button type="button" class="btn btn-light btn-sm" data-sim-demo>
                                        <?= icon('lightbulb', 15) ?> Contoh G01 + G03
                                    </button>
                                    <button type="button" class="btn btn-light btn-sm" id="sim-reset">
                                        <?= icon('rotate-ccw', 15) ?> Reset
                                    </button>
                                </div>
                            </div>

                            <?php if ($symptoms): ?>
                                <div class="sim-list" id="sim-list">
                                    <?php foreach ($symptoms as $symptom):
                                        $code = $symptom['kode_gejala'];
                                        $searchKey = mb_strtolower($code . ' ' . $symptom['nama_gejala']);
                                        ?>
                                        <div class="sim-row" data-code="<?= e($code) ?>" data-search="<?= e($searchKey) ?>">
                                            <label class="sim-label" for="sim-<?= e($code) ?>">
                                                <span class="code"><?= e($code) ?></span>
                                                <span><?= e($symptom['nama_gejala']) ?></span>
                                            </label>
                                            <?php if ($symptom['aktif']): ?>
                                                <select id="sim-<?= e($code) ?>" class="form-select sim-select" data-symptom="<?= e($code) ?>" aria-label="Keyakinan untuk <?= e($code) ?>">
                                                    <?php foreach (CF_SCALE as $val => $label): ?>
                                                        <option value="<?= e($val) ?>">
                                                            <?= e($val === '0' ? 'Tidak dialami (0)' : $label . ' (' . str_replace('.', ',', (string) $val) . ')') ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php else: ?>
                                                <span class="muted small">Belum ada aturan</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div id="sim-search-empty" class="sim-search-empty" hidden>
                                    Gejala tidak ditemukan. Coba kata kunci lain seperti <strong>kipas</strong>, <strong>angin</strong>, atau <strong>G01</strong>.
                                </div>
                            <?php else: ?>
                                <?php empty_state('Gejala belum tersedia', 'Data gejala akan tampil setelah database diimpor.', 'activity'); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <aside class="panel sim-result-panel" aria-live="polite">
                            <div class="sim-result-head">
                                <h3>Hasil Pratinjau CF</h3>
                                <span class="tag" id="sim-count">0 gejala dipilih</span>
                            </div>

                            <div id="sim-empty" class="sim-empty">
                                <span class="icon-box mx-auto"><?= icon('stethoscope', 24) ?></span>
                                <h4>Belum ada gejala dipilih</h4>
                                <p>Ubah tingkat keyakinan pada daftar gejala di sebelah kiri untuk melihat hasil perhitungan Certainty Factor secara langsung.</p>
                                <?php if ($rules): ?>
                                    <button type="button" class="btn btn-primary btn-sm" data-sim-demo>
                                        <?= icon('lightbulb', 16) ?> Coba Contoh (G01 + G03)
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div id="sim-output" hidden>
                                <div class="sim-primary-box">
                                    <div class="sim-primary-top">
                                        <div>
                                            <span class="code" id="sim-main-code">K01</span>
                                            <h4 class="sim-primary-name" id="sim-main-name">-</h4>
                                        </div>
                                        <strong class="sim-primary-pct" id="sim-main-pct">0%</strong>
                                    </div>
                                    <div class="progress" role="progressbar" id="sim-main-progress-wrap" aria-label="Persentase diagnosa utama" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar" id="sim-main-bar" style="width: 0%"></div>
                                    </div>
                                    <p class="sim-why" id="sim-main-why"></p>
                                    <div class="sim-sub-title">Saran Penanganan</div>
                                    <ul class="solution-list" id="sim-main-solution"></ul>
                                </div>

                                <div id="sim-others-wrap" hidden>
                                    <div class="sim-sub-title">Kemungkinan Komponen Lain</div>
                                    <div id="sim-others"></div>
                                </div>

                                <div>
                                    <div class="sim-sub-title">Rincian Hitung CF Utama</div>
                                    <ul class="sim-steps-list" id="sim-steps"></ul>
                                </div>

                                <div id="sim-unmatched" class="sim-note-box" hidden></div>

                                <div class="d-grid mt-3">
                                    <a class="btn btn-primary" href="<?= e($primaryActionUrl) ?>">
                                        <?= icon('printer', 17) ?>
                                        <?= $user && !$isAdmin ? 'Lanjut Konsultasi &amp; Cetak A4' : 'Masuk untuk Simpan &amp; Cetak A4' ?>
                                    </a>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="cara-kerja" class="landing-section">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="section-kicker"><?= icon('book-open', 15) ?> Metodologi</div>
                    <h2>Cara Kerja &amp; Rumus Certainty Factor</h2>
                    <p class="muted">Perhitungan mengikuti standar Certainty Factor tanpa pembulatan nilai antara agar hasil tetap akurat.</p>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="panel method-panel">
                        <h3 class="mb-3">3 Langkah Diagnosa</h3>
                        <div class="step-list">
                            <?php foreach ([
                                ['list-checks', '1. Pilih Gejala AC', 'Amati kondisi unit indoor maupun outdoor seperti hembusan angin, swing, atau kelistrikan.'],
                                ['gauge', '2. Tentukan Tingkat Keyakinan', 'Pilih bobot keyakinan dari 0 (Tidak Tahu) sampai 1,0 (Sangat Yakin) sesuai kondisi nyata.'],
                                ['file-text', '3. Tinjau Hasil &amp; Cetak A4', 'Lihat peringkat komponen, solusi teknis, langkah rumus CF, lalu simpan ke riwayat atau cetak PDF A4.'],
                            ] as [$symbol, $title, $desc]): ?>
                                <div class="step-item">
                                    <span class="icon-box"><?= icon($symbol, 21) ?></span>
                                    <div>
                                        <h3><?= e($title) ?></h3>
                                        <p><?= e($desc) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="panel method-panel">
                        <h3 class="mb-2">Skala Keyakinan &amp; Rumus CF</h3>
                        <p class="muted small mb-0">Setiap gejala dikalikan dengan bobot aturan, lalu digabungkan berurutan per komponen.</p>

                        <div class="scale-grid">
                            <?php foreach (CF_SCALE as $val => $label): ?>
                                <div class="scale-chip">
                                    <strong><?= e(str_replace('.', ',', (string) $val)) ?></strong>
                                    <span><?= e($label) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="formula-box">
                            <div class="formula-line">
                                Nilai CF per gejala:
                                <code>CF[H, E] = CF_aturan × CF_user</code>
                            </div>
                            <div class="formula-line">
                                Penggabungan beberapa gejala pada komponen sama:
                                <code>CF_combine = CF_lama + CF_baru × (1 − CF_lama)</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section pt-2 pb-5">
        <div class="container">
            <div class="cta-banner">
                <div>
                    <h2><?= $user ? 'Lanjutkan aktivitas diagnosa Anda' : 'Siap melakukan diagnosa lengkap &amp; cetak laporan A4?' ?></h2>
                    <p>
                        <?= $user
                            ? 'Buka dashboard untuk melihat riwayat konsultasi, mengelola data, atau memulai diagnosa baru.'
                            : 'Masuk dengan akun Anda atau daftar gratis untuk menyimpan riwayat diagnosa dan mencetak laporan PDF A4.' ?>
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($user): ?>
                        <a class="btn btn-light" href="<?= e(url(home_path())) ?>">
                            <?= icon('layout-dashboard', 18) ?> Buka Dashboard <?= icon('arrow-right', 16) ?>
                        </a>
                    <?php else: ?>
                        <a class="btn btn-light" href="<?= e(url('login.php')) ?>">
                            <?= icon('log-in', 18) ?> Masuk Sekarang
                        </a>
                        <a class="btn btn-outline-light" href="<?= e(url('register.php')) ?>">
                            Daftar Akun Baru
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="container landing-footer">
    <span>© <?= date('Y') ?> SejukAC · Sistem Pakar Diagnosa Kerusakan AC Rumah</span>
    <div class="landing-footer-links">
        <a href="#ringkasan">Atas</a>
        <?php if ($user): ?>
            <a href="<?= e(url(home_path())) ?>">Dashboard</a>
        <?php else: ?>
            <a href="<?= e(url('login.php')) ?>">Masuk</a>
            <a href="<?= e(url('register.php')) ?>">Daftar</a>
        <?php endif; ?>
    </div>
</footer>
<?php
page_end();
