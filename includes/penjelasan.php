<?php
declare(strict_types=1);
require_once __DIR__ . '/cf_engine.php';

/**
 * Menjelaskan mengapa satu komponen muncul pada hasil diagnosa.
 * Semua angka diambil dari langkah perhitungan yang tersimpan, bukan dihitung ulang.
 */
function explain_component(array $item): array
{
    $percent = static fn(float $value): string => decimal_id($value * 100) . '%';
    $code = $item['kode_komponen'];
    $chosen = $details = $origins = [];
    $strongest = null;
    foreach ($item['langkah'] as $step) {
        $level = '';
        foreach (CF_SCALE as $value => $label) {
            if (abs((float) $value - $step['cf_user']) < 1e-9) {
                $level = $label;
            }
        }
        $chosen[] = $step['kode_gejala'] . ($level ? " ($level)" : '');
        $details[] = [
            'gejala' => $step['kode_gejala'] . ' · ' . $step['nama_gejala'],
            'hitung' => 'Bobot ' . decimal_id($step['cf_pakar']) . ' × keyakinan ' . decimal_id($step['cf_user'])
                . ' = dukungan ' . $percent($step['cf_gejala']),
            'skor' => $percent($step['cf_old']) . ' → ' . $percent($step['cf_combine_step']),
        ];
        $origins[($step['asal_bobot'] ?? '') ?: 'Tidak tercatat'][] = $step['kode_gejala'];
        if (!$strongest || $step['cf_gejala'] > $strongest['cf_gejala']) {
            $strongest = $step;
        }
    }
    $last = array_pop($chosen);
    $names = $chosen ? implode(', ', $chosen) . ' dan ' . $last : $last;
    if (!$chosen) {
        $summary = 'Hanya satu gejala yang mendukung, jadi tidak ada penggabungan. Skornya sama dengan dukungan gejala itu.';
    } else {
        $summary = 'Penyumbang terbesar adalah ' . $strongest['kode_gejala'] . ' dengan dukungan ' . $percent($strongest['cf_gejala'])
            . '. Setiap gejala berikutnya hanya mengisi sebagian sisa menuju 100%, jadi dukungan tidak dijumlahkan langsung.';
    }
    $source = [];
    foreach ($origins as $origin => $codes) {
        $source[] = implode(', ', $codes) . ' — ' . $origin;
    }
    return [
        'alasan' => "$code muncul karena Anda memilih $names, yang terhubung ke $code di basis pengetahuan.",
        'rincian' => $details,
        'ringkasan' => $summary,
        'asal' => implode('; ', $source),
    ];
}
