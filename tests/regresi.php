<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/cf_engine.php';
$rules = load_cf_rules();
function expect_result(bool $ok, string $name): void {
    if (!$ok) throw new RuntimeException("Periksa $name dan versi data");
}
$codes = array_values(array_unique(array_column($rules, 'kode_gejala')));
expect_result(count($rules)===34 && count($codes)===22, 'basis awal');
$cases = json_decode(file_get_contents(__DIR__.'/skenario.json'),true,512,JSON_THROW_ON_ERROR);
foreach ($cases as $id=>[$answers,$target,$pct]) {
    $top = diagnose_cf($answers,$rules)['hasil'][0];
    expect_result($top['kode_komponen']===$target && $top['persentase']==$pct,$id);
    echo "$id $target $pct%\n";
}
expect_result(diagnose_cf(['G02'=>.5,'G13'=>.7],$rules)['hasil'][0]['persentase']===60.03,'pembulatan');
expect_result(!empty(diagnose_cf(array_fill_keys($codes,1),$rules)['error']),'semua gejala');
$valid = $rejected = 0;
$levels = [.3,.5,.7,1];
foreach ($codes as $i=>$a) foreach (array_slice($codes,$i+1) as $b)
foreach ($levels as $x) foreach ($levels as $y) {
    $r = diagnose_cf([$a=>$x,$b=>$y],$rules);
    if ($r['error']) {
        expect_result(str_contains($r['error'],'Pilih salah satu'),"$a $b");
        ++$rejected;
        continue;
    }
    // Kontrol independen dua bukti dengan aritmetika bilangan bulat per seribu.
    $left = [];
    foreach ($rules as $rule) {
        $level = [$a=>$x,$b=>$y][$rule['kode_gejala']] ?? 0;
        if (!$level) continue;
        $k = $rule['kode_komponen'];
        $left[$k] = ($left[$k] ?? 1000000) * (1000-(int)round($level*$rule['cf_pakar']*1000)) / 1000;
    }
    ksort($left);
    asort($left);
    $scores = array_map(fn($v)=>intdiv(1000000-(int)$v+50,100)/100,$left);
    $actual = array_column($r['hasil'],'persentase','kode_komponen');
    expect_result($actual==$scores && $r['hasil'][0]['persentase']==reset($scores),"$a $b");
    ++$valid;
}
expect_result($valid===3488 && $rejected===208,'jumlah pasangan');
echo "$valid kombinasi sesuai, $rejected konflik ditolak.\n";
