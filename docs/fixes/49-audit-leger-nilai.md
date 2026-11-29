# Fix 49: Audit Leger Nilai, skor setara 100 dan validasi kelas

**Ruang lingkup:** submenu Hasil & Laporan / Leger Nilai, meliputi halaman matriks,
ekspor XLSX, pembatasan guru, dan helper ekspor bersama.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (273 tests, 1455 assertions)`.
**Catatan:** perilaku ekspor tanpa `class_id` yang semula 422 disupersede Fix 58
menjadi redirect ke halaman Leger dengan pesan `Pilih kelas terlebih dahulu.`

## Masalah

Audit menemukan empat hal yang membuat Leger Nilai menyesatkan atau bisa gagal:

1. Matriks mengambil `MAX(es.score)` mentah. Sesi ujian menyalin `points` dari
   `exam_question_pool`, dan `question_limit` serta `randomize_questions` bisa
   membuat `max_score` tiap sesi berbeda. Skor 80 dari maks 100 lalu dianggap
   lebih baik daripada 75 dari maks 80, padahal persentasenya 80% berbanding
   93,75%.
2. Kolom Jumlah dan Rata-rata menjumlahkan skor mentah lintas ujian dengan
   maksimum berbeda. Angkanya tidak bisa dipakai untuk membandingkan siswa
   atau kelas.
3. `class_id` tidak divalidasi. Halaman dan ekspor menerima id kelas apa saja,
   termasuk kelas nonaktif. Ekspor untuk kelas yang tidak ditemukan menghasilkan
   berkas bernama `Kelas` dengan matriks kosong.
4. Judul sheet XLSX memakai `'Leger Nilai - ' . $className` apa adanya. Nama
   kelas panjang atau berisi karakter terlarang Excel bisa membuat
   `PhpSpreadsheet` menolak judul dan ekspor gagal 500.

Selain itu, header kolom ujian hanya menampilkan `subject_code`. Bila kode mapel
kosong, kolom tampak tanpa label walaupun tooltip-nya berisi judul ujian.

## Perubahan

| # | Temuan | Dampak | Penanganan | Lokasi | Bukti |
|---|---|---|---|---|---|
| 1 | `MAX(es.score)` memakai skor mentah | Remedial dengan maks lebih kecil bisa kalah walaupun persentasenya lebih tinggi | Query mengambil semua sesi selesai, lalu memilih persentase tertinggi per siswa dan ujian. Tie diputus oleh `session_id` terbesar | `ReportController::legerMatrix`, `isBetterLegerScore` | `testLegerPicksBestAttemptByPercentage` |
| 2 | Skor lintas ujian tidak sejajar | Jumlah dan rata-rata menyesatkan | Nilai yang disimpan di `scoreMap` adalah persentase terhadap `max_score` sesi, dibulatkan dua desimal. Tampilan dan ekspor memakai nilai itu | `ReportController.php`, `leger.php` | `testLegerNormalizesScoreToSessionMaximum` |
| 3 | Skor asli tidak terlihat | Guru tidak bisa menelusuri asal nilai | Tiap sel menampilkan persentase, dengan `data-tip` berisi skor asli dan nilai maksimum | `leger.php` | `testLegerNormalizesScoreToSessionMaximum` |
| 4 | `class_id` tidak divalidasi | Ekspor kelas hapus atau nonaktif menghasilkan berkas kosong | `assertLegerClass()` menolak id kosong dengan 422 dan kelas tidak ditemukan atau nonaktif dengan 404, dipakai halaman dan ekspor | `ReportController.php` | `testLegerRejectsUnknownClass` |
| 5 | Judul sheet bisa melebihi 31 karakter | Ekspor XLSX gagal pada nama kelas panjang | `sendXlsx()` membersihkan karakter terlarang, memotong judul jadi 31 karakter, dan memakai `Sheet` bila hasilnya kosong | `ReportController::sendXlsx` | `testLegerExportHandlesLongClassName` |
| 6 | Header hanya memakai kode mapel | Kolom kosong saat kode mapel tidak diisi | Header memakai `kode - judul`, jatuh ke judul bila kode kosong, dan tooltip menyebut skala 100 | `leger.php`, `ReportController::exportLegerExcel` | tinjauan kode dan tes render Leger |

Kolom Jumlah dan Rata-rata tetap dipertahankan. Keduanya sekarang dihitung dari
nilai setara 100, sehingga tidak mencampur skor dengan maksimum berbeda.

Karena `max_score` bisa null pada data lama, sesi dengan `score` null,
`max_score` null, atau `max_score` nol dilewati dan ditampilkan sebagai `-`.

## Batasan

- Tidak ada migrasi database. Kolom `score` dan `max_score` tidak diubah.
- Route lama `/admin/reports/leger` dan `/admin/reports/leger/excel` tetap dipakai.
- Akses wali kelas lintas mapel dan pembatasan guru berdasarkan mapel tidak diubah.
- Modus latihan tetap dikecualikan dari matriks.
- Penamaan berkas ekspor tetap memakai waktu lokal Asia/Jakarta.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Teks baru bebas em dash dan klaim berlebihan | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` untuk controller, view, dan tes | PASS |
| Tes terarah Leger Nilai | PASS, `OK (6 tests, 24 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (273 tests, 1455 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 9 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Controllers/Admin/ReportController.php`: lolos.
- `php -l app/Views/admin/reports/leger.php`: lolos.
- `php -l tests/Integration/CbtFeaturesWebRoutesTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/CbtFeaturesWebRoutesTest.php --filter Leger`
  → `OK (6 tests, 24 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (273 tests, 1455 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
