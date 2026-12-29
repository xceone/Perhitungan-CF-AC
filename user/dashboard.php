<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('user');
require __DIR__ . '/../includes/history.php';

$user = current_user();
$data = history_rows((int) $user['id'], '', 1, 1);
$last = $data['rows'][0] ?? null;

app_header('Dashboard', 'dashboard');
?>
<section class="welcome">
    <div>
        <div class="welcome-kicker"><?= icon('wind', 19) ?> Sistem Pakar AC Rumah</div>
        <h1>Halo, <?= e($user['nama']) ?>!</h1>
        <p>Kenali kemungkinan kerusakan AC Anda dari gejala yang dirasakan.</p>
        <a class="btn btn-light" href="<?= e(url('user/konsultasi.php')) ?>"><?= icon('stethoscope') ?> Mulai Diagnosa <?= icon('arrow-right', 18) ?></a>
    </div>
</section>
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-md-4">
        <section class="panel dashboard-card">
            <div class="stat-label"><span class="icon-box"><?= icon('clipboard-check', 23) ?></span> Total konsultasi</div>
            <div class="big-stat"><?= (int) $data['count'] ?></div>
            <a href="<?= e(url('user/riwayat.php')) ?>">Lihat riwayat <?= icon('arrow-right', 16) ?></a>
        </section>
    </div>
    <div class="col-md-8">
        <section class="panel dashboard-card">
            <div class="stat-label"><span class="icon-box teal"><?= icon('activity', 23) ?></span> Diagnosa terakhir</div>
            <?php if ($last): ?>
                <div class="last-result">
                    <h2><?= e($last['nama_komponen']) ?></h2><span class="tag teal"><?= e(decimal_id((float) $last['persentase'])) ?>%</span>
                </div>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span class="muted"><?= e(date_id($last['tanggal'])) ?></span>
                    <a href="<?= e(url('user/hasil.php?id=' . (int) $last['id'])) ?>">Lihat hasil <?= icon('arrow-right', 16) ?></a>
                </div>
            <?php else: ?>
                <h2 class="mt-3">Belum ada hasil diagnosa</h2>
                <p class="muted mb-0">Mulai konsultasi pertama untuk melihat hasil dan rekomendasi solusi.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
<section class="panel padded">
    <div class="section-heading"><h2>Cara menggunakan SejukAC</h2><a href="<?= e(url('user/solusi.php')) ?>">Katalog solusi <?= icon('arrow-right', 16) ?></a></div>
    <div class="row gy-4">
        <?php foreach ([
            ['list-checks', 'Pilih gejala', 'Amati gejala yang sudah Anda rasakan pada AC.'],
            ['gauge', 'Tentukan keyakinan', 'Pilih seberapa yakin Anda terhadap setiap gejala.'],
            ['file-text', 'Lihat hasil', 'Tinjau peringkat kerusakan, solusi, dan perhitungan CF.'],
        ] as $i => [$symbol, $title, $description]): ?>
            <div class="col-md-4 step">
                <span class="icon-box"><?= icon($symbol, 22) ?></span>
                <div><h3><?= $i + 1 ?>. <?= e($title) ?></h3><p class="muted mb-0"><?= e($description) ?></p></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php app_footer();
