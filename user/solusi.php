<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('user');

$components = query('SELECT * FROM komponen ORDER BY kode_komponen')->fetchAll();
$icons = ['K01' => ['cpu', ''], 'K02' => ['zap', 'orange'], 'K03' => ['fan', 'teal'], 'K04' => ['thermometer-snowflake', 'cyan']];
app_header('Katalog Solusi', 'solusi');
heading('Katalog Solusi', 'Temukan saran penanganan berdasarkan kelompok komponen AC.',
    '<a class="btn btn-primary" href="' . e(url('user/konsultasi.php')) . '">' . icon('stethoscope') . ' Mulai Diagnosa</a>');
?>
<p class="tip"><?= icon('info') ?> Gunakan daftar ini sebagai bahan diskusi dengan teknisi AC. Serahkan pemeriksaan dan perbaikan kepada teknisi.</p>
<div class="row g-4">
    <?php foreach ($components as $component):
        [$symbol, $color] = $icons[$component['kode_komponen']] ?? ['wrench', ''];
        ?>
        <div class="col-md-6">
            <section class="panel padded h-100">
                <div class="solution-title">
                    <span class="icon-box <?= e($color) ?>"><?= icon($symbol, 25) ?></span>
                    <div>
                        <small class="muted fw-bold"><?= e($component['kode_komponen']) ?> · <?= e($component['kode_solusi']) ?></small>
                        <h2 class="mb-0 mt-1"><?= e($component['nama_komponen']) ?></h2>
                    </div>
                </div>
                <?php solution_list($component['solusi']); ?>
            </section>
        </div>
    <?php endforeach; ?>
</div>
<?php
if (!$components) {
    empty_state('Solusi belum tersedia', 'Admin belum menambahkan data komponen.', 'book-open');
}
app_footer();
