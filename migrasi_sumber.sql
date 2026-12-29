SET NAMES utf8mb4;
ALTER TABLE basis_pengetahuan
  ADD COLUMN IF NOT EXISTS sumber_gejala VARCHAR(160) NOT NULL DEFAULT 'Usulan admin',
  ADD COLUMN IF NOT EXISTS asal_bobot VARCHAR(160) NOT NULL DEFAULT 'Rancangan lokal',
  ADD COLUMN IF NOT EXISTS status_validasi VARCHAR(64) NOT NULL DEFAULT 'Belum diuji di lapangan';
START TRANSACTION;
UPDATE gejala SET nama_gejala='Pernah terasa sengatan pada bodi AC. Jangan menyentuhnya untuk menguji.' WHERE kode_gejala='G01' AND nama_gejala='Adanya induksi listrik pada body';
UPDATE gejala SET nama_gejala='Aliran udara indoor lemah sejak AC menyala' WHERE kode_gejala='G02' AND nama_gejala='Hembusan angin yang dihasilkan kurang';
UPDATE gejala SET nama_gejala='Putaran kipas outdoor lemah' WHERE kode_gejala='G03' AND nama_gejala='Putaran pada kipas sudah lemah';
UPDATE gejala SET nama_gejala='AC mati sendiri dan kabel dilaporkan panas. Jangan menyentuh kabel.' WHERE kode_gejala='G06' AND nama_gejala='AC mati sendiri dan kabel terasa panas saat dipegang';
UPDATE gejala SET nama_gejala='Blower indoor berputar tidak stabil' WHERE kode_gejala='G07' AND nama_gejala='Putaran blower dihasilkan kurang maksimal';
UPDATE gejala SET nama_gejala='Udara terasa pengap tanpa bau apek' WHERE kode_gejala='G09' AND nama_gejala='Udara yang dihasilkan kurang segar';
UPDATE gejala SET nama_gejala='Aliran udara indoor awalnya normal lalu melemah' WHERE kode_gejala='G10' AND nama_gejala='Hembusan angin yang dihasilkan kurang maksimal';
UPDATE gejala SET nama_gejala='AC tidak dapat menyala selama pengamatan meski listrik tersedia' WHERE kode_gejala='G15' AND nama_gejala='AC tidak mau menyala dalam waktu lama meskipun listrik tersambung';
UPDATE gejala SET nama_gejala='Kompresor berdengung keras lalu berhenti' WHERE kode_gejala='G17' AND nama_gejala='Kompresor terdengar berdengung keras lalu mati karena overload';
UPDATE gejala SET nama_gejala='Unit outdoor sangat panas saat beroperasi' WHERE kode_gejala='G19' AND nama_gejala='Unit outdoor terasa sangat panas (overheat) dan hembusan kipas outdoor lemah';
UPDATE gejala SET nama_gejala='Suhu ruangan tidak mengikuti pengaturan remote meski AC merespons' WHERE kode_gejala='G22' AND nama_gejala='Suhu ruangan tidak berubah sesuai pengaturan remote (sensor thermistor tidak akurat)';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Induksi pada bodi', b.asal_bobot='Utomo (2021), Tabel 3, hlm. 177'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G01' AND b.cf_pakar=0.80 AND g.nama_gejala='Pernah terasa sengatan pada bodi AC. Jangan menyentuhnya untuk menguji.' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Aliran lemah sejak awal', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G02' AND b.cf_pakar=0.60 AND g.nama_gejala='Aliran udara indoor lemah sejak AC menyala' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Aliran lemah sejak awal', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G02' AND b.cf_pakar=0.70 AND g.nama_gejala='Aliran udara indoor lemah sejak AC menyala' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Lokasi kipas diperjelas', b.asal_bobot='Utomo (2021), Tabel 3, hlm. 177'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G03' AND b.cf_pakar=0.50 AND g.nama_gejala='Putaran kipas outdoor lemah' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Respons remote', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G04' AND b.cf_pakar=0.60 AND g.nama_gejala='Respon penangkap sinyal remote lemah' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Trip outdoor', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K02' AND g.kode_gejala='G05' AND b.cf_pakar=0.80 AND g.nama_gejala='Terjadi trip pada bagian outdoor ketika AC dihidupkan' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Kabel panas', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K02' AND g.kode_gejala='G06' AND b.cf_pakar=0.80 AND g.nama_gejala='AC mati sendiri dan kabel dilaporkan panas. Jangan menyentuh kabel.' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Putaran blower tidak stabil', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K03' AND g.kode_gejala='G07' AND b.cf_pakar=0.70 AND g.nama_gejala='Blower indoor berputar tidak stabil' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Posisi swing', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K03' AND g.kode_gejala='G08' AND b.cf_pakar=0.80 AND g.nama_gejala='Swing pada AC tidak mau menutup' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Pengap tanpa bau', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K03' AND g.kode_gejala='G09' AND b.cf_pakar=0.60 AND g.nama_gejala='Udara terasa pengap tanpa bau apek' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Pengap tanpa bau', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G09' AND b.cf_pakar=0.70 AND g.nama_gejala='Udara terasa pengap tanpa bau apek' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Aliran melemah kemudian', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G10' AND b.cf_pakar=0.60 AND g.nama_gejala='Aliran udara indoor awalnya normal lalu melemah' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Utomo, T1 / Aliran melemah kemudian', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G10' AND b.cf_pakar=0.80 AND g.nama_gejala='Aliran udara indoor awalnya normal lalu melemah' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Alfarizi, T2 G01 / Tidak dingin', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G11' AND b.cf_pakar=0.85 AND g.nama_gejala='AC menyala tetapi udara yang keluar sama sekali tidak dingin' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Alfarizi, T2 G01 / Tidak dingin', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G11' AND b.cf_pakar=0.65 AND g.nama_gejala='AC menyala tetapi udara yang keluar sama sekali tidak dingin' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Alfarizi, T2 G25 / Evaporator beku', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G12' AND b.cf_pakar=0.90 AND g.nama_gejala='Timbul bunga es (frost) pada evaporator atau pipa tembaga' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Tetesan air indoor', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K03' AND g.kode_gejala='G13' AND b.cf_pakar=0.85 AND g.nama_gejala='Air menetes atau bocor dari unit indoor saat AC beroperasi' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Tetesan air indoor', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G13' AND b.cf_pakar=0.55 AND g.nama_gejala='Air menetes atau bocor dari unit indoor saat AC beroperasi' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Getaran dan kebisingan', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G14' AND b.cf_pakar=0.75 AND g.nama_gejala='Unit indoor atau outdoor mengeluarkan suara berisik dan bergetar keras' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Getaran dan kebisingan', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K03' AND g.kode_gejala='G14' AND b.cf_pakar=0.65 AND g.nama_gejala='Unit indoor atau outdoor mengeluarkan suara berisik dan bergetar keras' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G01 / Gagal menyala', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K02' AND g.kode_gejala='G15' AND b.cf_pakar=0.80 AND g.nama_gejala='AC tidak dapat menyala selama pengamatan meski listrik tersedia' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G01 / Gagal menyala', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G15' AND b.cf_pakar=0.70 AND g.nama_gejala='AC tidak dapat menyala selama pengamatan meski listrik tersedia' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G02 / Konteks PCB saja', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G16' AND b.cf_pakar=0.85 AND g.nama_gejala='Lampu indikator PCB berkedip terus-menerus atau tidak merespons' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G02 / Konteks PCB saja', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K02' AND g.kode_gejala='G16' AND b.cf_pakar=0.60 AND g.nama_gejala='Lampu indikator PCB berkedip terus-menerus atau tidak merespons' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G03 / Konteks overload saja', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G17' AND b.cf_pakar=0.85 AND g.nama_gejala='Kompresor berdengung keras lalu berhenti' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G03 / Konteks overload saja', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K02' AND g.kode_gejala='G17' AND b.cf_pakar=0.75 AND g.nama_gejala='Kompresor berdengung keras lalu berhenti' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Alfarizi, T2 G24 / Bau AC', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K03' AND g.kode_gejala='G18' AND b.cf_pakar=0.80 AND g.nama_gejala='AC mengeluarkan bau apek atau tidak sedap saat dinyalakan' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Alfarizi, T2 G24 / Bau AC', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G18' AND b.cf_pakar=0.50 AND g.nama_gejala='AC mengeluarkan bau apek atau tidak sedap saat dinyalakan' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Panas outdoor', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G19' AND b.cf_pakar=0.75 AND g.nama_gejala='Unit outdoor sangat panas saat beroperasi' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Panas outdoor', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G19' AND b.cf_pakar=0.65 AND g.nama_gejala='Unit outdoor sangat panas saat beroperasi' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Noda oli pada pipa', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K04' AND g.kode_gejala='G20' AND b.cf_pakar=0.90 AND g.nama_gejala='Terdapat rembesan oli atau noda berminyak pada sambungan pipa refrigeran' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Usulan proyek / Kondisi kabel', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K02' AND g.kode_gejala='G21' AND b.cf_pakar=0.90 AND g.nama_gejala='Kabel power terlihat longgar, terkelupas, atau muncul bau hangus kelistrikan' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G04 / Konteks sensor saja', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K03' AND g.kode_gejala='G22' AND b.cf_pakar=0.75 AND g.nama_gejala='Suhu ruangan tidak mengikuti pengaturan remote meski AC merespons' AND b.sumber_gejala='Usulan admin';
UPDATE basis_pengetahuan b JOIN komponen k ON k.id=b.komponen_id JOIN gejala g ON g.id=b.gejala_id
SET b.sumber_gejala='Bazikho, T3.2 G04 / Konteks sensor saja', b.asal_bobot='Rancangan lokal'
WHERE k.kode_komponen='K01' AND g.kode_gejala='G22' AND b.cf_pakar=0.55 AND g.nama_gejala='Suhu ruangan tidak mengikuti pengaturan remote meski AC merespons' AND b.sumber_gejala='Usulan admin';
COMMIT;
