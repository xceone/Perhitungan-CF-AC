<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_role('admin');

// Hanya nama tabel dan kolom di daftar ini yang boleh masuk ke dalam sintaks SQL.
const MASTER_TABLES = [
    'komponen' => ['komponen', ['kode_komponen', 'nama_komponen', 'kode_solusi', 'solusi'], 'Komponen'],
    'gejala' => ['gejala', ['kode_gejala', 'nama_gejala'], 'Gejala'],
    'pengetahuan' => ['basis_pengetahuan', ['komponen_id', 'gejala_id', 'cf_pakar', 'sumber_gejala', 'asal_bobot'], 'Aturan CF'],
];

function validate_master(string $page, array $values): ?string
{
    if (in_array('', $values, true)) {
        return 'Lengkapi semua kolom sebelum menyimpan.';
    }
    if ($page === 'pengetahuan') {
        if (mb_strlen($values['sumber_gejala']) > 160 || mb_strlen($values['asal_bobot']) > 160) {
            return 'Batasi tiap keterangan sumber hingga 160 karakter.';
        }
        if (!positive_id($values['komponen_id']) || !positive_id($values['gejala_id'])) {
            return 'Pilih komponen dan gejala yang tersedia.';
        }
        if (!preg_match('/^(?:0\.[1-9][0-9]?|1(?:\.0{1,2})?)$/D', $values['cf_pakar'])) {
            return 'Bobot aturan harus antara 0,1 dan 1,0 dengan maksimal dua angka desimal.';
        }
        if (str_contains(strtolower($values['asal_bobot']), 'utomo')) {
            $pair = query('SELECT k.kode_komponen, g.kode_gejala FROM komponen k CROSS JOIN gejala g
                WHERE k.id = ? AND g.id = ?', [$values['komponen_id'], $values['gejala_id']])->fetch();
            $reference = ['G01' => 0.8, 'G03' => 0.5];
            if (!$pair || $pair['kode_komponen'] !== 'K01' ||
                ($reference[$pair['kode_gejala']] ?? null) !== (float) $values['cf_pakar']) {
                return 'Angka Utomo Tabel 3 hanya berlaku untuk G01–K01 (0,80) dan G03–K01 (0,50). Perbarui asal angka ini.';
            }
        }
        return null;
    }
    if ($page === 'gejala') {
        if (!preg_match('/^G[0-9]{2,9}$/D', $values['kode_gejala'])) {
            return 'Kode gejala harus berupa G diikuti 2–9 digit, misalnya G11.';
        }
        if (mb_strlen($values['nama_gejala']) > 255) {
            return 'Nama gejala maksimal 255 karakter.';
        }
        return null;
    }
    if (!preg_match('/^K[0-9]{2,9}$/D', $values['kode_komponen']) || !preg_match('/^S[0-9]{2,9}$/D', $values['kode_solusi'])) {
        return 'Gunakan K dan S diikuti 2–9 digit untuk kode komponen dan kode solusi, misalnya K05 dan S05.';
    }
    if (mb_strlen($values['nama_komponen']) > 120 || mb_strlen($values['solusi']) > 10000) {
        return 'Batas nama komponen 120 karakter dan batas solusi 10.000 karakter.';
    }
    return null;
}

/** Saat validasi gagal, data dikembalikan untuk mengisi modal yang sama. */
function handle_master(string $page): ?array
{
    if (!is_post()) {
        return null;
    }
    [$table, $columns, $label] = MASTER_TABLES[$page];
    $action = field($_POST, 'action');
    $id = positive_id($_POST['id'] ?? null);
    $path = "admin/$page.php";
    if (!in_array($action, ['create', 'update', 'delete'], true) || ($action !== 'create' && !$id)) {
        fail_page(400, 'Permintaan tidak valid', 'Periksa kembali tindakan dan data yang dipilih.');
    }
    if ($action !== 'create' && !query("SELECT id FROM $table WHERE id = ?", [$id])->fetch()) {
        flash('Data sudah tidak tersedia.', 'warning');
        redirect($path);
    }
    $values = [];
    foreach ($columns as $key) {
        $value = field($_POST, $key);
        if (str_starts_with($key, 'kode_')) {
            $value = strtoupper($value);
        }
        $values[$key] = $key === 'cf_pakar' ? str_replace(',', '.', $value) : $value;
    }
    $error = $action === 'delete' ? null : validate_master($page, $values);
    if (!$error) {
        try {
            if ($action === 'delete') {
                query("DELETE FROM $table WHERE id = ?", [$id]);
                flash("$label berhasil dihapus.");
            } elseif ($action === 'create') {
                $names = implode(', ', $columns);
                $marks = implode(', ', array_fill(0, count($columns), '?'));
                query("INSERT INTO $table ($names) VALUES ($marks)", array_values($values));
                flash("$label berhasil ditambahkan.");
            } else {
                if ($page === 'pengetahuan') {
                    $columns[] = 'status_validasi';
                    $values['status_validasi'] = 'Belum diuji di lapangan';
                }
                $assignments = implode(' = ?, ', $columns) . ' = ?';
                $params = array_values($values);
                $params[] = $id;
                query("UPDATE $table SET $assignments WHERE id = ?", $params);
                flash("$label berhasil diperbarui.");
            }
            redirect($path);
        } catch (PDOException $exception) {
            $code = $exception->errorInfo[1] ?? 0;
            if ($code === 1451) {
                flash('Komponen ini masih digunakan sebagai diagnosa utama dalam riwayat dan tidak dapat dihapus.', 'warning');
                redirect($path);
            }
            if ($code === 1062) {
                $error = $page === 'pengetahuan' ? 'Relasi komponen dan gejala ini sudah ada.' : 'Kode ini sudah digunakan. Pilih kode lain.';
            } elseif ($code === 1452) {
                $error = 'Komponen atau gejala sudah tidak tersedia. Silakan pilih kembali.';
            } else {
                throw $exception;
            }
        }
    }
    $values['id'] = $action === 'update' ? $id : '';
    return ['values' => $values, 'error' => $error];
}

function master_header(string $page, string $title, string $description): void
{
    $label = MASTER_TABLES[$page][2];
    app_header($title, $page);
    heading($title, $description,
        '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editor">' . icon('plus') . ' Tambah ' . e($label) . '</button>');
}

function master_actions(array $row, string $label): void
{
    ?>
    <div class="row-actions">
        <button class="btn btn-light btn-square" title="Edit" aria-label="<?= e('Edit ' . $label) ?>"
                data-bs-toggle="modal" data-bs-target="#editor" data-record="<?= e(json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
            <?= icon('pencil', 16) ?>
        </button>
        <button class="btn btn-delete btn-square" title="Hapus" aria-label="<?= e('Hapus ' . $label) ?>"
                data-bs-toggle="modal" data-bs-target="#deleteModal" data-label="<?= e($label) ?>" data-id="<?= (int) $row['id'] ?>">
            <?= icon('trash-2', 17) ?>
        </button>
    </div>
    <?php
}

function editor_start(string $page, ?array $invalid): void
{
    $name = MASTER_TABLES[$page][2];
    ?>
    <div class="modal fade" id="editor" tabindex="-1" aria-labelledby="editor-title" aria-hidden="true"
         data-name="<?= e($name) ?>" data-invalid="<?= $invalid ? e(json_encode($invalid['values'], JSON_THROW_ON_ERROR)) : '' ?>">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="id">
                <div class="modal-header">
                    <h2 class="modal-title" id="editor-title">Tambah <?= e($name) ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <?php if ($invalid): ?><div class="alert alert-danger" role="alert"><?= e($invalid['error']) ?></div><?php endif; ?>
    <?php
}

function editor_end(string $warning): void
{
    ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><?= icon('check', 17) ?> Simpan</button>
                </div>
            </form>
        </div>
    </div>
    <?php delete_modal($warning);
    app_footer();
}

function delete_modal(string $warning): void
{
    ?>
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="delete-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" required>
                <div class="modal-header">
                    <h2 class="modal-title" id="delete-title">Hapus data?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p>Anda akan menghapus <strong class="text-break" data-delete-label></strong>.</p>
                    <p class="muted mb-0"><?= e($warning) ?></p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-danger" type="submit"><?= icon('trash-2', 17) ?> Hapus</button>
                </div>
            </form>
        </div>
    </div>
    <?php
}
