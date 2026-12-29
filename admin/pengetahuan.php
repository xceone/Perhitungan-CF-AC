<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin.php';
$invalid = handle_master('pengetahuan');
$rows = query('SELECT b.*, k.kode_komponen, k.nama_komponen, g.kode_gejala, g.nama_gejala
    FROM basis_pengetahuan b JOIN komponen k ON k.id = b.komponen_id
    JOIN gejala g ON g.id = b.gejala_id ORDER BY g.kode_gejala, k.kode_komponen')->fetchAll();
$components = query('SELECT id, kode_komponen, nama_komponen FROM komponen ORDER BY kode_komponen')->fetchAll();
$symptoms = query('SELECT * FROM gejala ORDER BY kode_gejala')->fetchAll();

master_header('pengetahuan', 'Basis Pengetahuan', 'T1 berarti Tabel 1. Sumber gejala menjelaskan konteks. Periksa kembali asal bobot setiap kali mengubah aturan.');
?>
<section class="panel table-panel">
    <div class="section-heading"><h2>Aturan Certainty Factor</h2><span class="tag"><?= count($rows) ?> aturan</span></div>
    <?php if (!$rows): ?>
        <?php empty_state('Belum ada aturan', 'Pastikan komponen dan gejala sudah tersedia sebelum membuat aturan.', 'network'); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Gejala</th><th>Komponen</th><th>Bobot CF</th><th>Sumber dan validasi</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><div class="d-flex align-items-center gap-2"><span class="code"><?= e($row['kode_gejala']) ?></span><?= e($row['nama_gejala']) ?></div></td>
                        <td class="master-name"><?= e($row['kode_komponen'] . ' · ' . $row['nama_komponen']) ?></td>
                        <td><span class="tag teal"><?= e(decimal_id((float) $row['cf_pakar'])) ?></span></td>
                        <td class="small"><?= e($row['sumber_gejala']) ?><br>Bobot — <?= e($row['asal_bobot']) ?><br><?= e($row['status_validasi']) ?></td>
                        <td><?php master_actions($row, 'aturan ' . $row['kode_gejala'] . ' → ' . $row['kode_komponen']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php editor_start('pengetahuan', $invalid); ?>
<div class="mb-3">
    <label class="form-label" for="gejala_id">Gejala</label>
    <select class="form-select" name="gejala_id" id="gejala_id" required>
        <option value="">Pilih gejala</option>
        <?php foreach ($symptoms as $symptom): ?>
            <option value="<?= (int) $symptom['id'] ?>"><?= e($symptom['kode_gejala'] . ' · ' . $symptom['nama_gejala']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label class="form-label" for="komponen_id">Komponen</label>
    <select class="form-select" name="komponen_id" id="komponen_id" required>
        <option value="">Pilih komponen</option>
        <?php foreach ($components as $component): ?>
            <option value="<?= (int) $component['id'] ?>"><?= e($component['kode_komponen'] . ' · ' . $component['nama_komponen']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<label class="form-label" for="cf_pakar">Bobot CF</label>
<input type="number" class="form-control" name="cf_pakar" id="cf_pakar" min="0.1" max="1" step="0.01" required aria-describedby="cf-help">
<div id="cf-help" class="form-text">Masukkan nilai 0,1 hingga 1,0 dengan maksimal dua angka desimal.</div>
<label class="form-label mt-3" for="sumber_gejala">Rujukan gejala atau usulan lokal</label>
<input class="form-control" name="sumber_gejala" id="sumber_gejala" maxlength="160" required>
<label class="form-label mt-3" for="asal_bobot">Asal angka bobot atau alasan penetapan</label>
<input class="form-control" name="asal_bobot" id="asal_bobot" maxlength="160" required>
<?php editor_end('Aturan ini tidak lagi digunakan untuk konsultasi baru. Laporan yang sudah tersimpan tetap tersedia.');
