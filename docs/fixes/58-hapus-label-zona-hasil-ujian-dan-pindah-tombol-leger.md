# Fix 58: Hapus label zona waktu di Hasil Ujian dan pindahkan tombol unduh Leger

**Ruang lingkup:** view `results.php`, `ReportController.php` (ekspor Excel dan PDF), view `leger.php`, stylesheet `app.css`, cache-buster layout, dan tes terkait.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (276 tests, 1494 assertions)`.

## Permintaan

1. Pada menu Hasil Ujian, teks `(ASIA/JAKARTA)` di kolom waktu selesai dihapus,
   cukup label `WAKTU SELESAI` saja.
2. Pada halaman Leger Nilai, tombol Ekspor Excel dan Cetak PDF dipindahkan ke
   kanan atas sejajar sub teks judul Leger Nilai, tanpa membuat baris baru.

## Penyebab

1. Fix 47 menambahkan label zona waktu ke header kolom dan header ekspor sebagai
   penanda bahwa semua waktu sudah tersimpan sebagai jam lokal. Setelah Fix 48
   semua waktu memang lokal WIB tanpa konversi, jadi label itu hanya menambah
   lebar kolom dan tidak lagi menjelaskan apa pun.
2. Tombol unduh Leger berada di `table-heading`, sehingga hanya muncul setelah
   kelas dipilih dan tabel tampil. User ingin tombol itu berada di baris judul,
   sejajar sub teks, sehingga posisinya jelas dan konsisten dengan halaman
   Hasil Ujian.
3. Pemindahan pertama menaruh tombol di `page-head` yang memakai
   `justify-content: space-between` dan `flex-wrap: wrap`. Sub teks judul yang
   panjang membuat lebar `page-title` melebihi kontainer, sehingga blok tombol
   turun menjadi baris kedua.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Header tabel Hasil Ujian | `WAKTU SELESAI (ASIA/JAKARTA)` | `WAKTU SELESAI` |
| 2 | Header Excel Hasil Ujian | `Waktu Selesai (Asia/Jakarta)` | `Waktu Selesai` |
| 3 | Header PDF Hasil Ujian | `Waktu Selesai (Asia/Jakarta)` | `Waktu Selesai` |
| 4 | Posisi tombol Leger | Di dalam `table-heading`, hanya saat tabel tampil | Di `page-head`, sejajar sub teks judul Leger Nilai |
| 5 | Tombol Leger saat belum pilih kelas | Tombol tidak ada | Tombol tetap tidak dirender, karena ekspor tanpa `class_id` ditolak 422 |
| 6 | Tes header hasil ujian | Mengklaim label `(ASIA/JAKARTA)` ada | Mengklaim `WAKTU SELESAI` ada dan `(ASIA/JAKARTA)` tidak ada |
| 7 | Baris judul Leger | `page-title` dan tombol bisa turun ke baris baru karena `flex-wrap: wrap` | Modifier `page-head--leger` membuat `page-title` menyusut (`flex: 1 1 auto; min-width: 0`) dan tombol tidak menyusut (`flex-shrink: 0`), jadi tetap satu baris |
| 8 | Cache-buster CSS | `20261129c` | `20261129d` pada layout admin dan siswa |

## Aturan

- Zona waktu aplikasi tidak berubah. Perubahan ini hanya menghapus tampilan
  teks label, bukan mengubah penyimpanan atau konversi waktu.
- Label `Dari tanggal (Asia/Jakarta)`, `Sampai tanggal (Asia/Jakarta)`, dan
  `Waktu (Asia/Jakarta)` pada halaman log audit tidak disentuh karena bukan
  bagian dari permintaan ini.
- Tombol unduh Leger hanya dirender saat kelas sudah dipilih, sehingga tidak ada
  tautan yang langsung menuju respons 422.
- Judul, sub teks, dan tombol unduh Leger berada pada satu baris yang sama.
  Pengecualian hanya di ponsel 720px ke bawah, di mana `.page-head` memang
  ditumpuk vertikal oleh aturan global.
- Tidak ada route, migrasi, atau skema database yang berubah.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Kolom waktu selesai Hasil Ujian hanya `WAKTU SELESAI` | PASS |
| Ekspor Excel dan PDF Hasil Ujian tanpa teks zona waktu | PASS |
| Tombol Ekspor Excel dan Cetak PDF berada di baris judul Leger | PASS |
| Tombol tidak turun ke baris baru di bawah judul | PASS, `page-head--leger` menjaga satu baris |
| Tombol tidak muncul sebelum kelas dipilih | PASS |
| Zona waktu dan format waktu tidak berubah | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` file PHP yang diubah, termasuk kedua layout | PASS |
| Cache-buster CSS ikut diperbarui | PASS, `20261129d` |
| Tes terarah Hasil Ujian | PASS, `OK (12 tests, 43 assertions)` |
| Tes terarah Leger Nilai | PASS, `OK (9 tests, 62 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (276 tests, 1494 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 10 migrasi terapan |

## Verifikasi

- `php -l app/Views/admin/reports/results.php`: lolos.
- `php -l app/Views/admin/reports/leger.php`: lolos.
- `php -l app/Controllers/Admin/ReportController.php`: lolos.
- `php -l tests/Integration/ReportWebRoutesTest.php`: lolos.
- `php -l app/Views/layouts/admin.php` dan `app/Views/layouts/student.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit --filter "CbtFeaturesWebRoutesTest|ReportWebRoutesTest"`
  → `OK (30 tests, 140 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (276 tests, 1494 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
