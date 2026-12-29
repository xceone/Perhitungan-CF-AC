<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/cf_engine.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

function rule(int $id, string $symptom, float $weight): array
{
    return [
        'komponen_id' => $id, 'kode_komponen' => "K0$id",
        'nama_komponen' => $id === 1 ? 'Komponen Utama' : 'Komponen Pendingin',
        'kode_solusi' => "S0$id", 'solusi' => 'Pemeriksaan oleh teknisi',
        'kode_gejala' => $symptom, 'nama_gejala' => $symptom, 'cf_pakar' => $weight,
    ];
}

$rules = [rule(1, 'G01', .8), rule(1, 'G02', .6), rule(4, 'G02', .7), rule(1, 'G03', .5)];
$result = diagnose_cf(['G01' => '0.5', 'G02' => 0, 'G03' => 1.0], $rules);
$primary = $result['hasil'][0];
check(count($result['hasil']) === 1 && $primary['kode_komponen'] === 'K01', 'K01, gejala nol diabaikan');
check(array_column($primary['langkah'], 'cf_gejala') === [.4, .5], 'CF G01 = 0.4 dan G03 = 0.5');
check(abs($primary['langkah'][1]['cf_combine_step'] - .7) < 1e-12 && $primary['persentase'] === 70.0, 'CF Combine = 0.7 (70%)');
foreach ([[], ['G01' => 0], ['G01' => 0.4], ['G01' => ['1']], ['G99' => 1]] as $case) {
    $invalid = diagnose_cf($case, $rules);
    check($invalid['error'] && !$invalid['hasil'], 'Tolak ' . json_encode($case));
}
$shared = diagnose_cf(['G02' => '0.7'], $rules);
check(array_column($shared['hasil'], 'persentase') === [49.0, 42.0], 'Satu gejala, dua komponen terurut');
$three = diagnose_cf(['G01' => .3, 'G02' => .5, 'G03' => .7], $rules);
check($three['hasil'][0]['persentase'] === 65.42, 'Tiga iterasi tanpa pembulatan antara');
$tied = diagnose_cf(['G02' => 1], [rule(4, 'G02', .6), rule(1, 'G02', .6)]);
check($tied['hasil'][0]['kode_komponen'] === 'K01', 'Nilai seri diurutkan berdasarkan kode');

// Uji gejala perluasan (G11, G12, G20 -> K04 Komponen Pendingin)
$coolingRules = [
    rule(4, 'G11', .85), rule(1, 'G11', .65),
    rule(4, 'G12', .90), rule(4, 'G20', .90),
];
$coolRes = diagnose_cf(['G11' => '0.7', 'G12' => '1.0', 'G20' => '0.5'], $coolingRules);
// K04: e1=0.595, e2=0.90 -> c2=0.595+0.90*0.405=0.9595, e3=0.45 -> c3=0.9595+0.45*0.0405=0.977725 (97.77%)
check($coolRes['hasil'][0]['kode_komponen'] === 'K04' && $coolRes['hasil'][0]['persentase'] === 97.77, 'Perluasan K04 (G11+G12+G20) = 97.77%');
check($coolRes['hasil'][1]['kode_komponen'] === 'K01' && $coolRes['hasil'][1]['persentase'] === 45.5, 'Perluasan K01 sekunder (G11) = 45.5%');
