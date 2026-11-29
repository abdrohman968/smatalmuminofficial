# Fix 52: Kembalikan Leger Nilai ke tampilan semula tanpa tab

**Ruang lingkup:** Leger Nilai, stylesheet bersama, tes Leger, dan indeks catatan perbaikan.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (273 tests, 1455 assertions)`.

## Alasan

Perubahan pada Fix 50 dan Fix 51 menambah tab jenis laporan, tab kelas,
ringkasan kelas, tampilan per siswa, dan tampilan rapor. Hasilnya dinilai
terlalu berantakan. Permintaan terbaru adalah kembali ke tampilan sebelum
perubahan tersebut, yaitu satu matriks Leger Nilai tanpa tab menu.

Fix 50 dan Fix 51 tetap disimpan sebagai riwayat, tetapi tidak dipakai lagi.
Keduanya disupersede oleh Fix 52.

## Yang dikembalikan

| Bagian | Keadaan setelah Fix 52 |
|---|---|
| Halaman Leger | Satu matriks siswa x ujian untuk satu kelas, tanpa tab |
| Filter | Satu dropdown `Pilih Kelas`, seperti sebelum Fix 50 |
| Controller | `leger()` dan `exportLegerExcel()` kembali ke versi Fix 49 |
| Tampilan | `leger.php` kembali ke versi Fix 49 |
| CSS | Gaya tab Leger dihapus, cache-buster kembali ke `20261127q` |
| Tes Leger | Enam tes Leger versi Fix 49 dipulihkan |
| Ekspor | Ekspor XLSX matriks kelas seperti Fix 49 |

Perbaikan Fix 49 tetap berlaku: skor disetarakan ke skala 100 memakai
`max_score` sesi, percobaan terbaik dipilih berdasarkan persentase, `class_id`
divalidasi, dan judul sheet XLSX aman.

## Yang tetap dipertahankan

Perbaikan kecil pada `tests/Integration/ExamWebRoutesTest.php` dari Fix 50
tidak dikembalikan. Tes `testIndexAndQuestionPagesDoNotRedisplayPlainToken`
memakai pencarian judul supaya tidak gagal hanya karena fixture berada di
halaman kedua saat database uji memiliki lebih dari dua belas ujian. Perbaikan
ini tidak mengubah aplikasi dan menjaga suite tetap lulus.

## Batasan

- Tidak ada migrasi database.
- Route lama tidak dihapus.
- Tidak ada konversi waktu baru.
- Tidak ada perubahan pada fitur lain.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Tidak ada tab menu Leger yang tersisa | PASS |
| Tampilan dan controller sesuai Fix 49 | PASS |
| Tes token deterministik tetap ada | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| Seluruh suite PHPUnit | PASS, `OK (273 tests, 1455 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 9 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php vendor/bin/phpunit` → `OK (273 tests, 1455 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
- `php -l` untuk controller, view, layout, dan tes: lolos.
- Pemeriksaan manual kode: tidak ada `leger-tab`, `leger-class-tabs`, atau
  `mode=student` di `leger.php`.
