# Fix 53: Leger Nilai menampilkan rekap mapel dan nilai rapor

**Ruang lingkup:** halaman Leger Nilai dan ekspor XLSX untuk satu kelas.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (274 tests, 1467 assertions)`.

## Permintaan

Saat kelas dipilih pada dropdown, tampilan harus langsung menunjukkan:

1. semua nilai mapel;
2. rata-rata;
3. nilai rapor.

Bentuk yang disetujui adalah satu tabel ringkas, tanpa tab menu. Dropdown
`Pilih Kelas` tetap dipakai seperti setelah Fix 52.

## Arti kolom

| Kolom | Cara hitung |
|---|---|
| Satu kolom per mapel | Rata-rata nilai ujian selesai pada mapel itu. Nilai ujian sudah diskalakan ke 100 memakai `max_score` sesi |
| Rata-rata | Rata-rata seluruh nilai ujian selesai di kelas itu, tanpa memperhatikan mapel |
| Nilai Rapor | Rata-rata dari nilai akhir tiap mapel. Mapel dengan banyak ujian tidak lebih berbobot daripada mapel dengan satu ujian |

Kedua kolom sengaja berbeda. Misalnya satu siswa memiliki 80 dan 60 pada
Mapel A serta 90 pada Mapel B. Rata-rata ujian menjadi 76,7, sedangkan Nilai
Rapor menjadi 80,0 karena `(70 + 90) / 2`.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Kolom tabel | Satu kolom per ujian, `Jumlah`, dan `Rata-rata` | Satu kolom per mapel, `Rata-rata`, dan `Nilai Rapor` |
| 2 | Sumber nilai | Nilai ujian ditampilkan apa adanya | Nilai mapel adalah rata-rata ujian selesai pada mapel itu |
| 3 | Keterangan sel | Sheet menjelaskan skor asli dan maksimum | Tooltip menjelaskan jumlah ujian dinilai dari total ujian pada mapel itu |
| 4 | Ekspor XLSX | Header mengikuti judul ujian | Header mengikuti daftar mapel dan dua kolom ringkasan |
| 5 | Empty state | Satu kondisi untuk kelas belum dipilih dan data kosong | Tetap satu tabel, dengan pesan berbeda untuk kelas belum dipilih dan kelas tanpa data |
| 6 | Tes | Mengandalkan class fixture yang sudah punya banyak sesi | Fixture Leger memakai kelas dan siswa baru agar agregat tidak bercampur data uji lain |

Pembatasan guru berdasarkan mapel dan akses wali kelas tidak diubah. Karena
daftar mapel berasal dari ujian yang sudah difilter, guru tetap hanya melihat
mapel yang diampunya, kecuali wali kelas yang melihat seluruh mapel kelasnya.

## Batasan

- Tidak ada migrasi database.
- Tidak ada tab menu.
- Route `/admin/reports/leger` dan `/admin/reports/leger/excel` tetap dipakai.
- Mode latihan, sesi `in_progress`, dan sesi `cancelled` tetap dikecualikan.
- Ujian tanpa `max_score` valid tetap dilewati dan ditampilkan sebagai `-`.
- Nilai Rapor belum memakai bobot mapel atau aturan predikat huruf.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Satu tabel ringkas tanpa tab | PASS |
| Dropdown kelas tetap ada | PASS |
| Rata-rata dan Nilai Rapor dihitung berbeda | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` controller, view, dan tes | PASS |
| Tes terarah Leger Nilai | PASS, `OK (7 tests, 36 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (274 tests, 1467 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 9 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Controllers/Admin/ReportController.php`: lolos.
- `php -l app/Views/admin/reports/leger.php`: lolos.
- `php -l tests/Integration/CbtFeaturesWebRoutesTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/CbtFeaturesWebRoutesTest.php --filter Leger`
  → `OK (7 tests, 36 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (274 tests, 1467 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
