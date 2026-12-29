<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/penjelasan.php';
require_login();

$id = positive_id($_GET['id'] ?? null);
$admin = current_user()['role'] === 'admin';
$sql = 'SELECT r.id, r.tanggal, r.detail_json, u.nama, u.username FROM riwayat_diagnosa r
        JOIN users u ON u.id = r.user_id WHERE r.id = ?';
$params = [$id];
if (!$admin) {
    $sql .= ' AND r.user_id = ?';
    $params[] = current_user()['id'];
}
$record = query($sql, $params)->fetch();
if (!$record) {
    fail_page(404, 'Laporan tidak ditemukan', 'Laporan tidak tersedia atau Anda tidak memiliki akses.');
}

$detail = json_decode($record['detail_json'], true, 512, JSON_THROW_ON_ERROR);
$results = $detail['hasil'];
$main = $results[0];
$stepCount = array_sum(array_map('count', array_column($results, 'langkah')));
$shown = array_column($results, 'kode_komponen');
$absent = array_filter(query('SELECT kode_komponen, nama_komponen FROM komponen ORDER BY kode_komponen')->fetchAll(),
    static fn(array $row): bool => !in_array($row['kode_komponen'], $shown, true));
$history = url(current_user()['role'] . '/riwayat.php');
app_header('Hasil Diagnosa', 'riwayat');
?>
<div class="d-none d-print-block print-brand">SejukAC · Sistem Pakar Diagnosa Kerusakan AC Rumah</div>
<a class="back-link d-print-none" href="<?= e($history) ?>"><?= icon('arrow-left', 16) ?> Riwayat diagnosa</a>
<div class="heading">
    <div>
        <h1>Hasil Diagnosa</h1>
        <p class="muted mb-0">#<?= $id ?> · <?= e($record['nama']) ?> (@<?= e($record['username']) ?>) · <?= e(date_id($record['tanggal'])) ?></p>
    </div>
    <button class="btn btn-primary d-print-none" id="print-report" data-auto="<?= field($_GET, 'cetak') === '1' ? '1' : '0' ?>"><?= icon('printer', 18) ?> Cetak Laporan</button>
</div>
<?php if (!empty($detail['peringatan'])): ?>
    <p class="alert alert-warning"><?= e($detail['peringatan']) ?></p>
<?php endif; ?>
<?php if ($detail['tanpa_aturan']): ?>
    <p class="alert alert-warning">Gejala tanpa aturan tidak dihitung (<?= e(implode(', ', $detail['tanpa_aturan'])) ?>).</p>
<?php endif; ?>
<div class="row g-4 report-summary">
    <div class="col-lg-7">
        <section class="panel padded main-result h-100">
            <div class="result-label"><?= icon('badge-check', 21) ?> Diagnosa utama · <?= e($main['kode_komponen']) ?></div>
            <div class="result-value">
                <h2><?= e($main['nama_komponen']) ?></h2>
                <strong><?= e(decimal_id($main['persentase'])) ?>%</strong>
            </div>
            <?php progress_bar($main['persentase'], $main['nama_komponen']); ?>
            <div class="solution-title mt-4">
                <?= icon('wrench', 19) ?>
                <h3 class="mb-0">Solusi untuk teknisi · <?= e($main['kode_solusi']) ?></h3>
            </div>
            <?php solution_list($main['solusi']); ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="panel padded h-100">
            <h2>Peringkat komponen</h2>
            <p class="muted">Berdasarkan <?= count($detail['jawaban']) ?> gejala yang dipilih.</p>
            <?php foreach ($results as $index => $item): ?>
                <div class="ranking">
                    <div><span><?= $index + 1 ?>. <?= e($item['nama_komponen']) ?></span><strong><?= e(decimal_id($item['persentase'])) ?>%</strong></div>
                    <?php progress_bar($item['persentase'], $item['nama_komponen']); ?>
                </div>
            <?php endforeach; ?>
            <?php if (isset($results[1]) && $results[1]['persentase'] == $main['persentase']): ?>
                <p class="small muted mt-3 mb-0">Pada persentase yang sama, kode komponen terkecil didahulukan.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
<section class="panel padded reasons mt-4">
    <h2>Mengapa komponen ini muncul?</h2>
    <p class="muted">Komponen muncul jika minimal satu gejala yang Anda pilih terhubung dengannya. Skor kecil berarti dukungannya lemah.</p>
    <div class="reason-grid">
        <?php foreach ($results as $item):
            $reason = explain_component($item);
            ?>
            <article class="reason">
                <div class="reason-head">
                    <h3><?= e($item['kode_komponen'] . ' · ' . $item['nama_komponen']) ?></h3>
                    <strong><?= e(decimal_id($item['persentase'])) ?>%</strong>
                </div>
                <p><?= e($reason['alasan']) ?></p>
                <ul>
                    <?php foreach ($reason['rincian'] as $detail): ?>
                        <li>
                            <b><?= e($detail['gejala']) ?></b>
                            <span><?= e($detail['hitung']) ?></span>
                            <span>Skor <?= e($detail['skor']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p><?= e($reason['ringkasan']) ?></p>
                <p class="small muted mb-0">Asal bobot: <?= e($reason['asal']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($absent): ?>
        <p class="reason-absent"><b>Tidak muncul:</b> <?= e(implode(', ', array_map(static fn(array $row): string => $row['kode_komponen'] . ' · ' . $row['nama_komponen'], $absent))) ?>. Tidak ada gejala pilihan Anda yang terhubung dengannya.</p>
    <?php endif; ?>
</section>
<p class="tip my-4"><?= icon('info') ?> Skor CF menunjukkan dukungan untuk kategori awal. Akurasi lapangan belum diukur. Mintalah teknisi AC memeriksa unit sebelum melakukan perbaikan.</p>
<section class="panel padded calculations <?= $stepCount >= 3 ? 'long-report' : '' ?>">
    <h2>Rincian perhitungan CF</h2>
    <p class="muted">CF Gejala = Bobot CF × CF User. Nilai awal CF lama = 0.
        <span class="d-print-block">CF Combine = CF lama + CF Gejala × (1 − CF lama).</span>
    </p>
    <div class="accordion" id="steps">
        <?php foreach ($results as $index => $item): ?>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button <?= $index ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse"
                            data-bs-target="#steps-<?= $index ?>" aria-expanded="<?= $index ? 'false' : 'true' ?>" aria-controls="steps-<?= $index ?>">
                        <?= e($item['kode_komponen'] . ' · ' . $item['nama_komponen']) ?> (<?= e(decimal_id($item['persentase'])) ?>%)
                    </button>
                </h3>
                <div id="steps-<?= $index ?>" class="accordion-collapse collapse <?= $index ? '' : 'show' ?>">
                    <div class="table-responsive">
                        <table class="table table-steps mb-0">
                            <thead><tr><th>No.</th><th>Gejala</th><th>Bobot CF</th><th>CF User</th><th>CF Gejala</th><th>CF Combine</th></tr></thead>
                            <tbody>
                            <?php foreach ($item['langkah'] as $step => $row): ?>
                                <tr>
                                    <td><?= $step + 1 ?></td>
                                    <td><?= e($row['kode_gejala'] . ' · ' . $row['nama_gejala']) ?></td>
                                    <td><?= e(decimal_id($row['cf_pakar'])) ?>
                                    <small class="d-block"><?= e($row['asal_bobot'] ?? 'Arsip lama') ?></small></td>
                                    <td><?= e(decimal_id($row['cf_user'])) ?></td>
                                    <td><?= e(decimal_id($row['cf_gejala'], 4)) ?></td>
                                    <td>
                                        <strong><?= e(decimal_id($row['cf_combine_step'], 10)) ?></strong>
                                        <?php if ($step):
                                            $old = decimal_id($row['cf_old'], 10);
                                            ?>
                                            <small class="muted d-block"><?= e($old) ?> + <?= e(decimal_id($row['cf_gejala'], 4)) ?> × (1 − <?= e($old) ?>)</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="small muted mt-3 mb-0">Nilai antara ditampilkan hingga 10 desimal. Persentase dihitung dari CF akhir × 100 dan dibulatkan hingga dua desimal.</p>
</section>
<?php app_footer();
