-- Impor ke database kosong bernama sejuk_ac. Akun dibuat melalui seed_users.php.
-- Basis pengetahuan diperluas (4 komponen, 22 gejala, 34 aturan CF)
-- dengan adaptasi dan usulan lokal dari kajian Utomo (2021), Bazikho dkk. (2022), dan Alfarizi dkk. (2026).
SET NAMES utf8mb4;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(40) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE komponen (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_komponen VARCHAR(10) NOT NULL UNIQUE,
    nama_komponen VARCHAR(120) NOT NULL,
    kode_solusi VARCHAR(10) NOT NULL,
    solusi TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gejala (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_gejala VARCHAR(10) NOT NULL UNIQUE,
    nama_gejala VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE basis_pengetahuan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    komponen_id INT UNSIGNED NOT NULL,
    gejala_id INT UNSIGNED NOT NULL,
    cf_pakar DECIMAL(3,2) NOT NULL,
    sumber_gejala VARCHAR(160) NOT NULL DEFAULT 'Usulan admin',
    asal_bobot VARCHAR(160) NOT NULL DEFAULT 'Rancangan lokal',
    status_validasi VARCHAR(64) NOT NULL DEFAULT 'Belum diuji di lapangan',
    UNIQUE KEY uq_relasi (komponen_id, gejala_id),
    CONSTRAINT fk_rule_komponen FOREIGN KEY (komponen_id) REFERENCES komponen(id) ON DELETE CASCADE,
    CONSTRAINT fk_rule_gejala FOREIGN KEY (gejala_id) REFERENCES gejala(id) ON DELETE CASCADE,
    CONSTRAINT ck_bobot CHECK (cf_pakar BETWEEN 0.10 AND 1.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE riwayat_diagnosa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    tanggal DATETIME NOT NULL,
    komponen_utama_id INT UNSIGNED NOT NULL,
    nilai_cf DECIMAL(5,4) NOT NULL,
    persentase DECIMAL(5,2) NOT NULL,
    detail_json LONGTEXT NOT NULL,
    INDEX idx_waktu (tanggal, id),
    INDEX idx_user_waktu (user_id, tanggal, id),
    CONSTRAINT fk_riwayat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_riwayat_utama FOREIGN KEY (komponen_utama_id) REFERENCES komponen(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO komponen (id, kode_komponen, nama_komponen, kode_solusi, solusi) VALUES
(1, 'K01', 'Komponen Utama', 'S01', 'Kompresor rusak atau macet: bongkar dan cek tekanan kompresi, overload, serta tosen klep; ganti kompresor jika rusak parah.
Motor blower atau fan bermasalah: cek bearing, ganti kapasitor motor, atau ganti unit motor blower.
Modul PCB / inverter: periksa jalur tegangan dengan multitester, cek IC power dan sensor penerima, bersihkan serta solder ulang komponen.'),
(2, 'K02', 'Komponen Kelistrikan', 'S02', 'Periksa MCB, kapasitas daya listrik rumah, dan ganti kabel power yang panas, longgar, atau terkelupas dengan ukuran kabel sesuai standar.
Cek kapasitor starting dan overload protector kompresor menggunakan multitester; ganti bila nilai kapasitas turun atau putus.'),
(3, 'K03', 'Komponen Pendukung', 'S03', 'Filter indoor & evaporator: lakukan pencucian rutin agar udara segar, tidak berbau, dan aliran blower kembali optimal.
Saluran drainase & talang air: bersihkan sumbatan lendir/debu untuk menghentikan kebocoran air indoor.
Motor swing, kapasitor fan, dan sensor thermistor: periksa konektor dan ganti komponen bila rusak atau tidak akurat.'),
(4, 'K04', 'Komponen Pendingin', 'S04', 'Cek tekanan refrigeran (freon) dengan manifold gauge, cari titik kebocoran atau rembesan oli pada pipa dan sambungan flare, lakukan pengelasan/perbaikan lalu isi ulang freon.
Bersihkan sirip evaporator dan kondensor outdoor untuk mengatasi pembekuan (bunga es) maupun overheat.');

INSERT INTO gejala (id, kode_gejala, nama_gejala) VALUES
(1, 'G01', 'Pernah terasa sengatan pada bodi AC. Jangan menyentuhnya untuk menguji.'),
(2, 'G02', 'Aliran udara indoor lemah sejak AC menyala'),
(3, 'G03', 'Putaran kipas outdoor lemah'),
(4, 'G04', 'Respon penangkap sinyal remote lemah'),
(5, 'G05', 'Terjadi trip pada bagian outdoor ketika AC dihidupkan'),
(6, 'G06', 'AC mati sendiri dan kabel dilaporkan panas. Jangan menyentuh kabel.'),
(7, 'G07', 'Blower indoor berputar tidak stabil'),
(8, 'G08', 'Swing pada AC tidak mau menutup'),
(9, 'G09', 'Udara terasa pengap tanpa bau apek'),
(10, 'G10', 'Aliran udara indoor awalnya normal lalu melemah'),
(11, 'G11', 'AC menyala tetapi udara yang keluar sama sekali tidak dingin'),
(12, 'G12', 'Timbul bunga es (frost) pada evaporator atau pipa tembaga'),
(13, 'G13', 'Air menetes atau bocor dari unit indoor saat AC beroperasi'),
(14, 'G14', 'Unit indoor atau outdoor mengeluarkan suara berisik dan bergetar keras'),
(15, 'G15', 'AC tidak dapat menyala selama pengamatan meski listrik tersedia'),
(16, 'G16', 'Lampu indikator PCB berkedip terus-menerus atau tidak merespons'),
(17, 'G17', 'Kompresor berdengung keras lalu berhenti'),
(18, 'G18', 'AC mengeluarkan bau apek atau tidak sedap saat dinyalakan'),
(19, 'G19', 'Unit outdoor sangat panas saat beroperasi'),
(20, 'G20', 'Terdapat rembesan oli atau noda berminyak pada sambungan pipa refrigeran'),
(21, 'G21', 'Kabel power terlihat longgar, terkelupas, atau muncul bau hangus kelistrikan'),
(22, 'G22', 'Suhu ruangan tidak mengikuti pengaturan remote meski AC merespons');

INSERT INTO basis_pengetahuan (gejala_id,komponen_id,cf_pakar,sumber_gejala,asal_bobot) VALUES
(1,1,0.80,'Utomo, T1 / Induksi pada bodi','Utomo (2021), Tabel 3, hlm. 177'),
(2,1,0.60,'Utomo, T1 / Aliran lemah sejak awal','Rancangan lokal'),
(2,4,0.70,'Utomo, T1 / Aliran lemah sejak awal','Rancangan lokal'),
(3,1,0.50,'Utomo, T1 / Lokasi kipas diperjelas','Utomo (2021), Tabel 3, hlm. 177'),
(4,1,0.60,'Utomo, T1 / Respons remote','Rancangan lokal'),
(5,2,0.80,'Utomo, T1 / Trip outdoor','Rancangan lokal'),
(6,2,0.80,'Utomo, T1 / Kabel panas','Rancangan lokal'),
(7,3,0.70,'Utomo, T1 / Putaran blower tidak stabil','Rancangan lokal'),
(8,3,0.80,'Utomo, T1 / Posisi swing','Rancangan lokal'),
(9,3,0.60,'Utomo, T1 / Pengap tanpa bau','Rancangan lokal'),
(9,4,0.70,'Utomo, T1 / Pengap tanpa bau','Rancangan lokal'),
(10,1,0.60,'Utomo, T1 / Aliran melemah kemudian','Rancangan lokal'),
(10,4,0.80,'Utomo, T1 / Aliran melemah kemudian','Rancangan lokal'),
(11,4,0.85,'Alfarizi, T2 G01 / Tidak dingin','Rancangan lokal'),
(11,1,0.65,'Alfarizi, T2 G01 / Tidak dingin','Rancangan lokal'),
(12,4,0.90,'Alfarizi, T2 G25 / Evaporator beku','Rancangan lokal'),
(13,3,0.85,'Usulan proyek / Tetesan air indoor','Rancangan lokal'),
(13,4,0.55,'Usulan proyek / Tetesan air indoor','Rancangan lokal'),
(14,1,0.75,'Usulan proyek / Getaran dan kebisingan','Rancangan lokal'),
(14,3,0.65,'Usulan proyek / Getaran dan kebisingan','Rancangan lokal'),
(15,2,0.80,'Bazikho, T3.2 G01 / Gagal menyala','Rancangan lokal'),
(15,1,0.70,'Bazikho, T3.2 G01 / Gagal menyala','Rancangan lokal'),
(16,1,0.85,'Bazikho, T3.2 G02 / Konteks PCB saja','Rancangan lokal'),
(16,2,0.60,'Bazikho, T3.2 G02 / Konteks PCB saja','Rancangan lokal'),
(17,1,0.85,'Bazikho, T3.2 G03 / Konteks overload saja','Rancangan lokal'),
(17,2,0.75,'Bazikho, T3.2 G03 / Konteks overload saja','Rancangan lokal'),
(18,3,0.80,'Alfarizi, T2 G24 / Bau AC','Rancangan lokal'),
(18,4,0.50,'Alfarizi, T2 G24 / Bau AC','Rancangan lokal'),
(19,4,0.75,'Usulan proyek / Panas outdoor','Rancangan lokal'),
(19,1,0.65,'Usulan proyek / Panas outdoor','Rancangan lokal'),
(20,4,0.90,'Usulan proyek / Noda oli pada pipa','Rancangan lokal'),
(21,2,0.90,'Usulan proyek / Kondisi kabel','Rancangan lokal'),
(22,3,0.75,'Bazikho, T3.2 G04 / Konteks sensor saja','Rancangan lokal'),
(22,1,0.55,'Bazikho, T3.2 G04 / Konteks sensor saja','Rancangan lokal');
COMMIT;
