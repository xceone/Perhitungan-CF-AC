<?php
declare(strict_types=1);

const CF_SCALE = [
    '0' => 'Tidak Tahu',
    '0.3' => 'Sedikit Yakin',
    '0.5' => 'Cukup Yakin',
    '0.7' => 'Yakin',
    '1.0' => 'Sangat Yakin',
];

/** Input berupa [kode_gejala => tingkat keyakinan] dan baris relasi hasil JOIN. */
function diagnose_cf(array $answers, array $rules): array
{
    $selected = [];
    $levels = array_map('floatval', array_keys(CF_SCALE));
    foreach ($answers as $code => $value) {
        if (!is_numeric($value) || !in_array((float) $value, $levels, true)) {
            return ['error' => 'Pilih tingkat keyakinan dari skala yang tersedia.', 'hasil' => []];
        }
        if ((float) $value > 0) {
            $selected[$code] = (float) $value;
        }
    }
    if (!$selected) {
        return ['error' => 'Pilih minimal satu gejala dengan keyakinan di atas “Tidak Tahu”.', 'hasil' => []];
    }

    // Satu konsultasi menggambarkan satu periode pengamatan.
    // G15 (AC tidak dapat menyala) bertentangan dengan gejala yang hanya teramati saat AC beroperasi.
    foreach ([['G02','G10'], ['G09','G18'], ['G11','G15'], ['G13','G15'],
              ['G02','G15'], ['G10','G15'], ['G07','G15'], ['G15','G22'],
              ['G03','G15'], ['G12','G15'], ['G14','G15'], ['G15','G18'], ['G15','G19']] as [$a,$b]) {
        if (isset($selected[$a], $selected[$b])) {
            return ['error' => "Pilih salah satu dari $a dan $b untuk periode yang sama. Atur gejala lainnya ke Tidak Tahu.", 'hasil' => []];
        }
    }

    $components = [];
    $matched = [];
    foreach ($rules as $rule) {
        $code = $rule['kode_gejala'];
        if (!isset($selected[$code])) {
            continue;
        }
        $matched[$code] = true;
        $key = $rule['kode_komponen'];
        $components[$key] ??= [
            'komponen_id' => (int) $rule['komponen_id'],
            'kode_komponen' => $key,
            'nama_komponen' => $rule['nama_komponen'],
            'kode_solusi' => $rule['kode_solusi'],
            'solusi' => $rule['solusi'],
            'nilai_cf' => 0.0,
            'langkah' => [],
        ];

        $expert = (float) $rule['cf_pakar'];
        $evidence = $expert * $selected[$code];
        $old = $components[$key]['nilai_cf'];
        // Jangan membulatkan hasil antara. Langkah pertama setara dengan CF lama nol.
        $combined = $old + $evidence * (1 - $old);
        $components[$key]['langkah'][] = [
            'kode_gejala' => $code,
            'nama_gejala' => $rule['nama_gejala'],
            'cf_pakar' => $expert,
            'sumber_gejala' => $rule['sumber_gejala'] ?? '',
            'asal_bobot' => $rule['asal_bobot'] ?? '',
            'status_validasi' => $rule['status_validasi'] ?? '',
            'persentase_step' => round($combined * 100, 2),
            'cf_user' => $selected[$code],
            'cf_gejala' => $evidence,
            'cf_old' => $old,
            'cf_combine_step' => $combined,
        ];
        $components[$key]['nilai_cf'] = $combined;
        $components[$key]['persentase'] = round($combined * 100, 2);
    }
    if (!$components) {
        return ['error' => 'Belum ada aturan untuk gejala yang dipilih. Silakan hubungi admin.', 'hasil' => []];
    }
    usort($components, static function (array $a, array $b): int {
        return ($b['persentase'] <=> $a['persentase']) ?: strcmp($a['kode_komponen'], $b['kode_komponen']);
    });
    $warning = '';
    if (isset($components[1]) && $components[0]['persentase'] - $components[1]['persentase'] <= 5) {
        $warning = 'Selisih dua skor tertinggi maksimal 5 poin. Tinjau keduanya bersama teknisi. Urutan seri mengikuti kode.';
    }
    return [
        'peringatan' => $warning,
        'error' => null,
        'jawaban' => $selected,
        'tanpa_aturan' => array_keys(array_diff_key($selected, $matched)),
        'hasil' => $components,
    ];
}

function load_cf_rules(): array
{
    return query('SELECT b.komponen_id, b.cf_pakar, b.asal_bobot, b.sumber_gejala, b.status_validasi, g.kode_gejala, g.nama_gejala,
                k.kode_komponen, k.nama_komponen, k.kode_solusi, k.solusi
            FROM basis_pengetahuan b JOIN komponen k ON k.id = b.komponen_id
            JOIN gejala g ON g.id = b.gejala_id ORDER BY g.kode_gejala, k.kode_komponen')->fetchAll();
}
