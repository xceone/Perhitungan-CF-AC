# SejukAC — Diagnosis awal kerusakan AC rumah

Aplikasi PHP 8.1 dan MariaDB dengan Bootstrap lokal. Empat kategori, 22 gejala dan 34 relasi merupakan data awal. Perubahan admin dapat mengubah hasil. Kategori dan skor CF membantu teknisi meninjau kemungkinan kerusakan. Akurasi lapangan belum diukur.

## Menjalankan instalasi yang sudah aktif

Jalankan Apache dan MySQL di XAMPP, lalu buka [SejukAC](http://localhost/Sistem_Pakar/). Gunakan akun pribadi. Jangan mengimpor skema lagi. Simulasi beranda memanggil PHP tanpa mencatat riwayat. Setelah masuk, konsultasi menyimpan hasil. Periksa rincian CF dan cetak dengan kertas A4 potret, skala 100% serta header dan footer browser nonaktif.

## Instalasi baru

1. Gunakan XAMPP dengan ekstensi pdo_mysql dan mbstring. Salin isi folder ke C:\xampp\htdocs\Sistem_Pakar. Aktifkan Apache dan MariaDB.
2. Buat database kosong sejuk_ac dengan kolasi utf8mb4_unicode_ci. Impor [database.sql](database.sql) satu kali melalui phpMyAdmin. Skema tidak memuat akun pribadi.
3. Buat pengguna lokal sejuk_app dengan kata sandi acak. Berikan SELECT dan INSERT pada users, SELECT, INSERT dan DELETE pada riwayat_diagnosa serta SELECT, INSERT, UPDATE dan DELETE pada gejala, komponen dan basis_pengetahuan. Gunakan akun administrasi terpisah untuk migrasi.
4. Konfigurasi DB_USER dan DB_PASS pada lingkungan Apache dan terminal. Alternatif XAMPP standar adalah berkas C:\xampp\sejukac-local.php di luar htdocs yang mengembalikan array PHP dengan kunci user dan password. Gunakan nilai yang sama dengan akun database. Contoh struktur di bawah harus diisi sendiri. Jangan sertakan berkas ini saat mengumpulkan proyek.
5. Jalankan perintah penyiapan dari folder aplikasi. Terminal menampilkan kata sandi acak satu kali untuk akun admin dan user yang baru dibuat. Simpan secara privat. Eksekusi berikutnya melewati akun lama. Akses peramban ke skrip ini ditolak.
6. Nilai bawaan DB_HOST, DB_PORT dan DB_NAME adalah 127.0.0.1, 3306 dan sejuk_ac. Periksa ekstensi, hak database dan konfigurasi sebelum menjalankan aplikasi. Untuk distribusi publik gunakan HTTPS dan nonaktifkan akses langsung ke folder internal.

~~~php
<?php
return ['user' => 'sejuk_app', 'password' => 'GANTI_DENGAN_RAHASIA_LOKAL'];
~~~

~~~powershell
C:\xampp\php\php.exe seed_users.php
~~~

## Migrasi dan pemulihan MariaDB

Cadangkan database dengan akun administrasi dan salin folder aplikasi serta konfigurasi terpisah. Periksa bahwa dump memuat lima tabel dan data. Simpan di lokasi privat di luar htdocs. Contoh berikut meminta kata sandi lewat terminal.

~~~powershell
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction --result-file="$HOME\Documents\sejuk-cadangan.sql" sejuk_ac
~~~

Untuk versi 10 gejala, jalankan [upgrade_gejala.sql](upgrade_gejala.sql) lebih dahulu. Untuk versi 22 gejala, langsung jalankan [migrasi_sumber.sql](migrasi_sumber.sql) pada database yang dipilih, lalu salin kode terbaru. Skrip migrasi memakai ADD COLUMN IF NOT EXISTS dari MariaDB. Periksa gejala yang pernah dikustomisasi secara manual. Migrasi memberi atribusi hanya jika kode, nama dan bobot sesuai. Jumlah akun dan riwayat harus tetap sama. Riwayat lama tetap memakai salinan data awal.

Jika perlu kembali, impor dump ke database kosong lain melalui phpMyAdmin. Pastikan hitungan tabel dan sampel laporan sesuai, atur izin akun untuk database pemulihan, lalu arahkan DB_NAME ke salinan itu bersama versi aplikasi yang sesuai. Jangan menimpa data aktif saat menguji pemulihan.

## Metode dan batas interpretasi

- Skala pengguna mengikuti Utomo (2021), Tabel 4, yaitu 0, 0,3, 0,5, 0,7 dan 1. Bukti positif e = bobot aturan × keyakinan pengguna. Nilai awal nol. Gabungkan sekali per relasi dengan CF baru = CF lama + e × (1 − CF lama). Skor tiap kategori berdiri sendiri.
- Sumber dan bobot setiap pasangan tersedia di menu Basis Pengetahuan dan Lampiran A laporan. Utomo Tabel 1 mendasari 13 relasi awal. Tabel 3 memberi G01–K01 sebesar 0,80 dan G03–K01 sebesar 0,50. T01 memakai kode Tabel 3 dan 5. Narasi menyebut G02 dan mengulang bukti kedua untuk mencapai 85%. SejukAC menghitung tiap bukti sekali sehingga memperoleh 70%.
- Sebanyak 32 bobot lainnya adalah parameter prototipe. Belum ada bukti elisitasi numerik oleh teknisi. G15, G16, G17 dan G22 mengadaptasi konteks Bazikho dkk. (2022), Tabel 3.2. G11, G12 dan G18 mengadaptasi Alfarizi dkk. (2026), Tabel 2 tentang AC mobil. G13, G14, G19, G20 dan G21 merupakan usulan lokal.
- Tiga belas pasangan tidak dapat dipilih bersamaan dalam periode yang sama. G02/G10 membedakan waktu, G09/G18 membedakan bau, dan G15 bertentangan dengan G02, G03, G07, G10, G11, G12, G13, G14, G18, G19 atau G22. G15 tetap dapat digabung dengan G05, G06 dan G17 karena ketiganya dapat menyertai kegagalan menyala. Pertahankan arti kode tersebut saat mengubah master. Konfigurasi ada di includes/cf_engine.php.
- Halaman hasil dan simulasi menjelaskan alasan setiap komponen muncul, yaitu gejala pendukung, perubahan skor dan asal bobot. Teksnya disusun includes/penjelasan.php dari langkah yang tersimpan.
- Peringkat memakai persentase dua desimal, kemudian kode menaik jika seri. Selisih hingga lima poin memunculkan peringatan. Ambang ini adalah keputusan desain. Banyak bukti positif dapat menjenuhkan skor. Aplikasi tidak menghitung bukti negatif.

## Replikasi pengujian

~~~powershell
C:\xampp\php\php.exe tests\cf_engine_test.php
C:\xampp\php\php.exe tests\regresi.php
~~~

Tes pertama memakai data contoh tanpa database dan memuat 13 asersi. Tes kedua hanya membaca database dengan data awal. Hasil acuan 10/10 skenario sesuai, 3.488 kombinasi cocok, dan 208 konflik ditolak. T02 memakai G11 = 0,7, G12 = 1 dan G20 = 0,5. Hasil K04 97,77% dan K01 45,50%. Contoh PDF T01 dan T02 berada di output/pdf.

### Uji browser di lingkungan terpisah

Buat database pengujian kosong, impor database.sql dan gunakan akun khusus uji. Pasang Node.js, Playwright dan Chrome di komputer penguji. Jalankan dari folder aplikasi. Pastikan DB_NAME, DB_USER dan DB_PASS mengarah ke database uji yang sama saat membuat akun dan menjalankan server. Jangan gunakan database aktif. Uji menambahkan akun serta laporan dan mengubah data contoh.

~~~powershell
$env:DB_NAME = 'sejuk_uji'
$env:SEJUK_TEST_DIR = Join-Path $env:TEMP 'sejuk-uji'
New-Item -ItemType Directory -Force $env:SEJUK_TEST_DIR
C:\xampp\php\php.exe seed_users.php | Set-Content -Encoding utf8NoBOM "$env:SEJUK_TEST_DIR\demo"
C:\xampp\php\php.exe -S 127.0.0.1:18139 tests/router.php
~~~

Jalankan node tests/browser.cjs dari terminal kedua dengan SEJUK_TEST_DIR yang sama. Gunakan PowerShell 7. Hasil PASS memeriksa simulasi, konflik, peran, privasi, riwayat, registrasi, CRUD dan ekspor PDF. Hentikan server sesudah pengujian. Berkas demo bersifat pribadi.

## Validasi lanjutan

Gunakan [lembar validasi](docs/validasi.csv) untuk mencatat kasus servis tanpa data pribadi. Tetapkan versi aturan sebelum uji dan minta teknisi memberi label terpisah tanpa melihat skor. Catat kasus ganda dan tak terklasifikasi. Bandingkan kedua versi pada set yang sama. Pisahkan penilaian pakar dari pengujian fungsi perangkat lunak.

Lisensi Bootstrap, Lucide dan Plus Jakarta Sans tersedia di assets/vendor. Lihat [asal ilustrasi](docs/ilustrasi.md).
