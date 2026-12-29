<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
require __DIR__ . '/../includes/history.php';

$totals = query("SELECT
    (SELECT COUNT(*) FROM users WHERE role = 'user') AS users,
    (SELECT COUNT(*) FROM gejala) AS gejala,
    (SELECT COUNT(*) FROM komponen) AS komponen,
    (SELECT COUNT(*) FROM basis_pengetahuan) AS aturan")->fetch();
$data = history_rows(null, '', 1, 5);
$cards = [
    ['Total User', $totals['users'], 'users', '', null],
    ['Gejala', $totals['gejala'], 'activity', 'teal', 'gejala'],
    ['Komponen', $totals['komponen'], 'layers', 'purple', 'komponen'],
    ['Rule CF', $totals['aturan'], 'network', 'orange', 'pengetahuan'],
    ['Total Konsultasi', $data['count'], 'clipboard-check', 'cyan', 'riwayat'],
];

app_header('Dashboard Admin', 'dashboard');
heading('Dashboard Admin', 'Pantau konsultasi pengguna dan kelola basis pengetahuan AC.');
?>
<div class="stat-grid">
    <?php foreach ($cards as [$label, $value, $symbol, $color, $link]): ?>
        <?php if ($link): ?>
            <a class="panel stat-card" href="<?= e(url('admin/' . $link . '.php')) ?>">
        <?php else: ?>
            <div class="panel stat-card">
        <?php endif; ?>
            <span class="icon-box <?= e($color) ?>"><?= icon($symbol, 23) ?></span>
            <span class="big-stat"><?= (int) $value ?></span>
            <span class="muted"><?= e($label) ?></span>
        <?= $link ? '</a>' : '</div>' ?>
    <?php endforeach; ?>
</div>
<section class="panel table-panel">
    <div class="section-heading">
        <h2>Konsultasi terbaru</h2>
        <a href="<?= e(url('admin/riwayat.php')) ?>">Lihat semua <?= icon('arrow-right', 16) ?></a>
    </div>
    <?php history_table($data, true, true); ?>
</section>
<?php app_footer();
