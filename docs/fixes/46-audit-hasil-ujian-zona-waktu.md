# Fix 46: Audit Hasil Ujian, konversi UTC ke WIB

**Ruang lingkup:** submenu Hasil & Laporan / Hasil Ujian, termasuk daftar hasil,
ekspor Excel, ekspor PDF, rekap per ujian, dan PDF per siswa.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (267 tests, 1433 assertions)`.

## Masalah

`exam_sessions.submitted_at` dan `started_at` ditulis memakai `UTC_TIMESTAMP()`
atau `DateTimeImmutable('now', UTC)`. Aplikasi menetapkan zona waktu default
`Asia/Jakarta`, tetapi laporan membaca nilai UTC itu dengan
`date('d M Y H:i', strtotime(...))`. Akibatnya, jam yang tampil dan ikut ke
berkas ekspor mundur 7 jam dari WIB.

Contoh: sesi yang dikirim pukul `2026-11-29 00:30:00` UTC, yaitu `07:30 WIB`,
ditampilkan sebagai `29 Nov 2026 00:30`.

## Perubahan

| # | Temuan | Dampak | Penanganan | Lokasi | Bukti |
|---|---|---|---|---|---|
| 1 | `submitted_at` UTC dibaca sebagai WIB | Waktu selesai salah 7 jam di tabel hasil | `DisplayTime::jakarta()` mengubah dari UTC ke Asia/Jakarta sebelum dirender | `app/Core/DisplayTime.php`, `results.php` | `testResultsViewShowsSubmissionTimeInJakarta` |
| 2 | Excel hasil ujian memakai `date(strtotime())` | Waktu selesai di berkas ekspor ikut mundur 7 jam | Ekspor memakai helper yang sama | `ReportController.php` | `testConvertsStoredUtcToJakarta` |
| 3 | PDF hasil ujian memakai `date(strtotime())` | Waktu selesai di PDF salah | Ekspor PDF memakai helper yang sama | `ReportController.php` | `php -l`, tinjauan kode |
| 4 | Rekap ujian menampilkan "Kirim" dengan jam UTC | Guru melihat waktu pengiriman yang terlalu awal | Tabel rekap memakai helper | `recap.php` | `testRecapViewShowsSubmissionTimeInJakarta` |
| 5 | PDF rekap dan PDF per siswa memakai jam UTC | Laporan cetak tidak cocok dengan daftar | `ReportService` memakai helper untuk tanggal cetak dan waktu selesai/mulai | `ReportService.php` | `testConvertsStoredUtcToJakarta` |
| 6 | Tanggal cetak bergantung pada zona waktu default PHP | Bisa berubah bila konfigurasi aplikasi berubah | `DisplayTime::nowJakarta()` menetapkan Asia/Jakarta secara eksplisit | `DisplayTime.php`, `ReportService.php` | `testConvertsStoredUtcToJakarta` |

Nama berkas ekspor tetap memakai waktu lokal untuk penamaan, bukan data yang
ditampilkan. Tanggal `opens_at` di pemilih ujian sudah dikonversi dengan benar
sebelum fix ini, jadi tidak diubah.

## Batasan

- Fix ini hanya menyasar Hasil Ujian. Submenu Leger Nilai dan Analisis Soal
  akan diaudit terpisah.
- Data lama tidak dimigrasi. Kolom tetap menyimpan UTC seperti sebelumnya;
  yang berubah hanya cara tampilannya.
- Helper menganggap nilai tanggal di database valid. Nilai kosong ditampilkan
  sebagai `-`.

## Verifikasi

- `php -l` lolos untuk helper, controller, service, dua view, dan dua file tes.
- Tes terarah: `OK (13 tests, 39 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (267 tests, 1433 assertions)`,
  exit code 0.
- `php bin/console migrate:status` tetap `UP-TO-DATE`; tidak ada migrasi baru.
