<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin.php';
require __DIR__ . '/../includes/history.php';

$search = mb_substr(field($_GET, 'q'), 0, 120);
$page = positive_id($_GET['page'] ?? 1);
if (is_post()) {
    $id = positive_id($_POST['id'] ?? null);
    if (!$id || field($_POST, 'action') !== 'delete') {
        fail_page(400, 'Permintaan tidak valid', 'Pilih riwayat yang akan dihapus.');
    }
    $deleted = query('DELETE FROM riwayat_diagnosa WHERE id = ?', [$id])->rowCount();
    flash($deleted ? 'Riwayat konsultasi berhasil dihapus.' : 'Riwayat sudah tidak tersedia.', $deleted ? 'success' : 'warning');
    redirect('admin/riwayat.php?' . http_build_query(['q' => $search, 'page' => $page]));
}

$data = history_rows(null, $search, $page);
app_header('Riwayat Konsultasi', 'riwayat');
heading('Riwayat Konsultasi', 'Telusuri hasil diagnosa seluruh pengguna.');
?>
<section class="panel table-panel">
    <div class="section-heading">
        <h2><?= $data['count'] ?> konsultasi</h2>
        <form method="get" class="search-form" role="search">
            <div class="input-icon">
                <?= icon('search', 18) ?>
                <input class="form-control" type="search" name="q" maxlength="120" value="<?= e($search) ?>" aria-label="Nama, username atau komponen" placeholder="Nama, username, atau komponen">
            </div>
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($search !== ''): ?><a class="btn btn-light" href="<?= e(url('admin/riwayat.php')) ?>">Reset</a><?php endif; ?>
        </form>
    </div>
    <?php history_table($data, true, false, $search); ?>
</section>
<?php
delete_modal('Laporan dan rincian perhitungannya akan dihapus secara permanen dari riwayat pengguna.');
app_footer();
