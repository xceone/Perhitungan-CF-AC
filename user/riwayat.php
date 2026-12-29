<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('user');
require __DIR__ . '/../includes/history.php';

$data = history_rows((int) current_user()['id'], '', positive_id($_GET['page'] ?? 1));
app_header('Riwayat Diagnosa', 'riwayat');
heading('Riwayat Diagnosa', 'Lihat kembali hasil konsultasi dan cetak laporan Anda.',
    '<a class="btn btn-primary" href="' . e(url('user/konsultasi.php')) . '">' . icon('plus') . ' Mulai Diagnosa</a>');
?>
<section class="panel table-panel">
    <div class="section-heading"><h2>Daftar konsultasi</h2><span class="tag"><?= $data['count'] ?> hasil</span></div>
    <?php history_table($data, false); ?>
</section>
<?php app_footer();
