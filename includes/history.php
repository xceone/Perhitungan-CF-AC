<?php
declare(strict_types=1);

/** Nama komponen diambil dari hasil saat konsultasi, termasuk setelah master diubah. */
function history_rows(?int $userId, string $search = '', int $page = 1, int $perPage = 12): array
{
    $component = "JSON_UNQUOTE(JSON_EXTRACT(r.detail_json, '$.hasil[0].nama_komponen'))";
    $source = ' FROM riwayat_diagnosa r JOIN users u ON u.id = r.user_id';
    $params = [];
    if ($userId !== null) {
        $source .= ' WHERE r.user_id = ?';
        $params[] = $userId;
    } elseif ($search !== '') {
        $source .= " WHERE LOCATE(?, u.nama) > 0 OR LOCATE(?, u.username) > 0
            OR LOCATE(?, CONVERT($component USING utf8mb4) COLLATE utf8mb4_unicode_ci) > 0";
        $params = [$search, $search, $search];
    }
    $count = (int) query('SELECT COUNT(*)' . $source, $params)->fetchColumn();
    $pages = max(1, (int) ceil($count / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;
    $rows = query("SELECT r.id, r.tanggal, r.persentase, u.nama, u.username, $component AS nama_komponen
        $source ORDER BY r.tanggal DESC, r.id DESC LIMIT $perPage OFFSET $offset", $params)->fetchAll();
    return compact('rows', 'count', 'pages', 'page', 'offset');
}

function history_table(array $data, bool $admin, bool $dashboard = false, string $search = ''): void
{
    if (!$data['rows']) {
        if ($search !== '') {
            empty_state('Konsultasi tidak ditemukan', 'Coba nama pengguna atau komponen lain.', 'search');
        } else {
            empty_state('Belum ada konsultasi', 'Hasil diagnosa akan muncul di sini setelah konsultasi pertama.', 'history');
        }
        return;
    }
    ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr>
                <th>No.</th><th>Tanggal konsultasi</th>
                <?php if ($admin): ?><th>Pengguna</th><?php endif; ?>
                <th>Diagnosa utama</th><th>Keyakinan</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($data['rows'] as $index => $row):
                $link = url('user/hasil.php?id=' . (int) $row['id']);
                ?>
                <tr>
                    <td class="text-secondary"><?= $data['offset'] + $index + 1 ?></td>
                    <td class="text-nowrap"><?= e(date_id($row['tanggal'])) ?></td>
                    <?php if ($admin): ?>
                        <td><strong><?= e($row['nama']) ?></strong><div class="small muted">@<?= e($row['username']) ?></div></td>
                    <?php endif; ?>
                    <td><?= e($row['nama_komponen']) ?></td>
                    <td><span class="tag teal"><?= e(decimal_id((float) $row['persentase'])) ?>%</span></td>
                    <td><div class="row-actions">
                        <a href="<?= e($link) ?>" class="btn btn-light btn-sm"><?= icon('eye', 16) ?> Detail</a>
                        <?php if (!$dashboard): ?>
                            <a href="<?= e($link . '&cetak=1') ?>" class="btn btn-light btn-square" title="Cetak laporan" aria-label="Cetak laporan"><?= icon('printer', 17) ?></a>
                            <?php if ($admin): ?>
                                <button class="btn btn-delete btn-square" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="<?= (int) $row['id'] ?>"
                                        data-label="<?= e('konsultasi ' . $row['nama'] . ' pada ' . date_id($row['tanggal'])) ?>" title="Hapus" aria-label="Hapus konsultasi"><?= icon('trash-2', 17) ?></button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$dashboard && $data['pages'] > 1): ?>
        <nav class="pagination-row" aria-label="Halaman riwayat">
            <span>Halaman <?= $data['page'] ?> dari <?= $data['pages'] ?></span>
            <div class="actions">
                <?php foreach ([-1 => 'Sebelumnya', 1 => 'Berikutnya'] as $delta => $label):
                    $target = $data['page'] + $delta;
                    if ($target >= 1 && $target <= $data['pages']): ?>
                        <a href="?<?= e(http_build_query(['q' => $search, 'page' => $target])) ?>" class="btn btn-light btn-sm"><?= e($label) ?></a>
                    <?php endif;
                endforeach; ?>
            </div>
        </nav>
    <?php endif;
}
