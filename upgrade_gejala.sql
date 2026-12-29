-- Skrip pembaruan aman (idempotent) untuk database sejuk_ac yang sudah ada.
-- Menambahkan gejala G11-G22 serta 21 aturan CF baru tanpa menghapus akun maupun riwayat diagnosa.
SET NAMES utf8mb4;
START TRANSACTION;
INSERT IGNORE INTO gejala (kode_gejala, nama_gejala) VALUES
('G11', 'AC menyala tetapi udara yang keluar sama sekali tidak dingin'),
('G12', 'Timbul bunga es (frost) pada evaporator atau pipa tembaga'),
('G13', 'Air menetes atau bocor dari unit indoor saat AC beroperasi'),
('G14', 'Unit indoor atau outdoor mengeluarkan suara berisik dan bergetar keras'),
('G15', 'AC tidak mau menyala dalam waktu lama meskipun listrik tersambung'),
('G16', 'Lampu indikator PCB berkedip terus-menerus atau tidak merespons'),
('G17', 'Kompresor terdengar berdengung keras lalu mati karena overload'),
('G18', 'AC mengeluarkan bau apek atau tidak sedap saat dinyalakan'),
('G19', 'Unit outdoor terasa sangat panas (overheat) dan hembusan kipas outdoor lemah'),
('G20', 'Terdapat rembesan oli atau noda berminyak pada sambungan pipa refrigeran'),
('G21', 'Kabel power terlihat longgar, terkelupas, atau muncul bau hangus kelistrikan'),
('G22', 'Suhu ruangan tidak berubah sesuai pengaturan remote (sensor thermistor tidak akurat)');
INSERT IGNORE INTO basis_pengetahuan (komponen_id, gejala_id, cf_pakar)
SELECT k.id, g.id, v.cf_pakar
FROM (
    SELECT 'K04' AS k_kode, 'G11' AS g_kode, 0.85 AS cf_pakar UNION ALL
    SELECT 'K01', 'G11', 0.65 UNION ALL
    SELECT 'K04', 'G12', 0.90 UNION ALL
    SELECT 'K03', 'G13', 0.85 UNION ALL
    SELECT 'K04', 'G13', 0.55 UNION ALL
    SELECT 'K01', 'G14', 0.75 UNION ALL
    SELECT 'K03', 'G14', 0.65 UNION ALL
    SELECT 'K02', 'G15', 0.80 UNION ALL
    SELECT 'K01', 'G15', 0.70 UNION ALL
    SELECT 'K01', 'G16', 0.85 UNION ALL
    SELECT 'K02', 'G16', 0.60 UNION ALL
    SELECT 'K01', 'G17', 0.85 UNION ALL
    SELECT 'K02', 'G17', 0.75 UNION ALL
    SELECT 'K03', 'G18', 0.80 UNION ALL
    SELECT 'K04', 'G18', 0.50 UNION ALL
    SELECT 'K04', 'G19', 0.75 UNION ALL
    SELECT 'K01', 'G19', 0.65 UNION ALL
    SELECT 'K04', 'G20', 0.90 UNION ALL
    SELECT 'K02', 'G21', 0.90 UNION ALL
    SELECT 'K03', 'G22', 0.75 UNION ALL
    SELECT 'K01', 'G22', 0.55
) v
JOIN komponen k ON k.kode_komponen = v.k_kode
JOIN gejala g ON g.kode_gejala = v.g_kode;
COMMIT;
