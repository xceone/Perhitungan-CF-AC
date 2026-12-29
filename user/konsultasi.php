<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('user');
require __DIR__ . '/../includes/cf_engine.php';

$symptoms = query('SELECT g.kode_gejala, g.nama_gejala,
    EXISTS (SELECT 1 FROM basis_pengetahuan b WHERE b.gejala_id = g.id) AS aktif
    FROM gejala g ORDER BY g.kode_gejala')->fetchAll();
$activeCount = array_sum(array_column($symptoms, 'aktif'));
$answers = is_array($_POST['cf'] ?? null) ? $_POST['cf'] : [];
$error = null;
if (is_post()) {
    if (array_diff(array_keys($answers), array_column($symptoms, 'kode_gejala'))) {
        $error = 'Daftar gejala berubah. Periksa pilihan Anda lalu coba lagi.';
    } else {
        $rules = load_cf_rules();
        $diagnosis = diagnose_cf($answers, $rules);
        $error = $diagnosis['error'];
        if (!$error) {
            $main = $diagnosis['hasil'][0];
            query('INSERT INTO riwayat_diagnosa (user_id, tanggal, komponen_utama_id, nilai_cf, persentase, detail_json)
                VALUES (?, ?, ?, ?, ?, ?)', [
                current_user()['id'], date('Y-m-d H:i:s'), $main['komponen_id'],
                round($main['nilai_cf'], 4), $main['persentase'],
                json_encode($diagnosis, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);
            redirect('user/hasil.php?id=' . db()->lastInsertId());
        }
    }
}

app_header('Konsultasi', 'konsultasi');
heading('Konsultasi AC', 'Pilih tingkat keyakinan Anda untuk setiap gejala. Biarkan “Tidak Tahu” jika gejala tidak dialami.');
show_messages($error);
?>
<p class="tip"><?= icon('info') ?> Pilih gejala dalam satu periode. Bedakan aliran lemah sejak awal (G02) dan yang melemah kemudian (G10). Skor menunjukkan dukungan aturan untuk kategori awal. Bobot rancangan belum diuji di lapangan. Jangan menyentuh kabel atau bodi AC untuk menguji gejala.</p>
<?php if (!$symptoms): ?>
    <div class="panel"><?php empty_state('Gejala belum tersedia', 'Silakan hubungi admin.'); ?></div>
<?php else: ?>
    <form method="post" id="consultation">
        <?= csrf_field() ?>
        <section class="panel symptom-panel">
            <div class="section-heading"><h2>Daftar gejala</h2><span class="tag"><?= count($symptoms) ?> gejala</span></div>
            <?php foreach ($symptoms as $symptom):
                $code = $symptom['kode_gejala'];
                $checked = field($answers, $code);
                if (!array_key_exists($checked, CF_SCALE)) {
                    $checked = '0';
                }
                ?>
                <div class="symptom">
                    <div class="symptom-name" id="label-<?= e($code) ?>"><span class="code"><?= e($code) ?></span><?= e($symptom['nama_gejala']) ?></div>
                    <?php if ($symptom['aktif']): ?>
                        <div class="levels" role="radiogroup" aria-labelledby="label-<?= e($code) ?>">
                            <?php foreach (CF_SCALE as $value => $label): ?>
                                <label class="level">
                                    <input type="radio" name="cf[<?= e($code) ?>]" value="<?= e($value) ?>" <?= $checked === (string) $value ? 'checked' : '' ?>>
                                    <span><?= e($label) ?><small><?= e(str_replace('.', ',', (string) $value)) ?></small></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <span class="muted">Belum ada aturan untuk gejala ini.</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
        <div class="panel consultation-bar">
            <div>
                <strong aria-live="polite"><span id="chosen-count">0</span> dari <?= (int) $activeCount ?> gejala dipilih</strong>
                <div id="selection-error" role="alert" class="text-danger small mt-1" hidden>Pilih minimal satu gejala dengan keyakinan di atas “Tidak Tahu”.</div>
            </div>
            <div class="actions">
                <button type="reset" class="btn btn-light"><?= icon('rotate-ccw', 17) ?> Reset</button>
                <button type="submit" class="btn btn-primary" <?= $activeCount ? '' : 'disabled' ?>>Lihat Hasil <?= icon('arrow-right', 18) ?></button>
            </div>
        </div>
    </form>
<?php endif; ?>
<?php app_footer();
