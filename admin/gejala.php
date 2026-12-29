<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin.php';
$invalid = handle_master('gejala');
$rows = query('SELECT g.*, (SELECT COUNT(*) FROM basis_pengetahuan b WHERE b.gejala_id = g.id) AS jumlah
    FROM gejala g ORDER BY g.kode_gejala')->fetchAll();

master_header('gejala', 'Gejala', 'Kelola daftar gejala yang dapat dipilih saat konsultasi.');
?>
<section class="panel table-panel">
    <div class="section-heading"><h2>Daftar gejala</h2><span class="tag"><?= count($rows) ?> gejala</span></div>
    <?php if (!$rows): ?>
        <?php empty_state('Belum ada gejala', 'Tambahkan gejala pertama.', 'activity'); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Nama gejala</th><th>Aturan CF</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><span class="code"><?= e($row['kode_gejala']) ?></span></td>
                        <td><?= e($row['nama_gejala']) ?></td>
                        <td><span class="tag <?= $row['jumlah'] ? 'teal' : '' ?>"><?= (int) $row['jumlah'] ?> aturan</span></td>
                        <td><?php master_actions($row, $row['kode_gejala'] . ' · ' . $row['nama_gejala']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php editor_start('gejala', $invalid); ?>
<div class="mb-3">
    <label class="form-label" for="kode_gejala">Kode gejala</label>
    <input id="kode_gejala" class="form-control text-uppercase" name="kode_gejala" maxlength="10" placeholder="G11" pattern="[Gg][0-9]{2,9}" required>
</div>
<label class="form-label" for="nama_gejala">Nama gejala</label>
<textarea id="nama_gejala" rows="3" class="form-control" name="nama_gejala" maxlength="255" required></textarea>
<div class="form-text">Hubungkan gejala baru dengan komponen di Basis Pengetahuan agar dapat dipilih saat konsultasi.</div>
<?php editor_end('Semua aturan yang memakai gejala ini juga akan dihapus. Laporan yang sudah tersimpan tetap tersedia.');
