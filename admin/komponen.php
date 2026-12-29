<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin.php';
$invalid = handle_master('komponen');
$rows = query('SELECT * FROM komponen ORDER BY kode_komponen')->fetchAll();

master_header('komponen', 'Komponen & Solusi', 'Kelola kelompok kerusakan AC dan saran penanganannya.');
?>
<section class="panel table-panel">
    <div class="section-heading"><h2>Daftar komponen</h2><span class="tag"><?= count($rows) ?> komponen</span></div>
    <?php if (!$rows): ?>
        <?php empty_state('Belum ada komponen', 'Tambahkan komponen dan solusi pertama.', 'layers'); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Nama komponen</th><th>Solusi</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><span class="code"><?= e($row['kode_komponen']) ?></span></td>
                        <td class="master-name fw-semibold"><?= e($row['nama_komponen']) ?></td>
                        <td class="master-solution"><span class="tag teal"><?= e($row['kode_solusi']) ?></span><?php solution_list($row['solusi']); ?></td>
                        <td><?php master_actions($row, $row['kode_komponen'] . ' · ' . $row['nama_komponen']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php editor_start('komponen', $invalid); ?>
<div class="row mb-3">
    <div class="col-6">
        <label class="form-label" for="kode_komponen">Kode komponen</label>
        <input id="kode_komponen" class="form-control text-uppercase" name="kode_komponen" maxlength="10" placeholder="K05" pattern="[Kk][0-9]{2,9}" required>
    </div>
    <div class="col-6">
        <label class="form-label" for="kode_solusi">Kode solusi</label>
        <input id="kode_solusi" class="form-control text-uppercase" name="kode_solusi" maxlength="10" placeholder="S05" pattern="[Ss][0-9]{2,9}" required>
    </div>
</div>
<div class="mb-3">
    <label class="form-label" for="nama_komponen">Nama komponen</label>
    <input id="nama_komponen" class="form-control" name="nama_komponen" maxlength="120" required>
</div>
<label class="form-label" for="solusi">Solusi</label>
<textarea class="form-control" name="solusi" id="solusi" rows="6" maxlength="10000" required aria-describedby="solution-help"></textarea>
<div class="form-text" id="solution-help">Tulis satu saran penanganan per baris.</div>
<?php editor_end('Solusi dan semua aturan terkait akan ikut terhapus. Komponen yang menjadi diagnosa utama dalam riwayat dilindungi.');
