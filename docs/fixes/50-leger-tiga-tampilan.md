# Fix 50: Leger Nilai dengan tiga tampilan

**Ruang lingkup:** submenu Hasil & Laporan / Leger Nilai.
**Status:** Dibatalkan oleh Fix 52. Perubahan ini tidak dipakai lagi. Catatan
dipertahankan hanya sebagai riwayat audit.

## Permintaan

Leger Nilai perlu menyajikan tiga sudut pandang tanpa mengganti halaman:

1. nilai per siswa;
2. nilai per kelas;
3. nilai semua mapel untuk rapor.

Pilihan yang disetujui adalah tab berdampingan, bukan tiga dropdown terpisah.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Kontrol | Hanya satu matriks kelas | Tab `Per Kelas`, `Per Siswa`, dan `Semua Mapel` di bawah judul halaman |
| 2 | Per Kelas | Matriks siswa x ujian saja | Matriks tetap ada, ditambah ringkasan rata-rata, terendah, tertinggi, dan jumlah siswa selesai per ujian |
| 3 | Per Siswa | Tidak ada | Pilih kelas lalu siswa. Tabel menampilkan mapel, ujian, skor asli, maksimum, nilai skala 100, dan waktu selesai Asia/Jakarta |
| 4 | Semua Mapel | Tidak ada | Pilih kelas lalu siswa. Nilai tiap ujian dalam satu mapel dirata-ratakan menjadi satu nilai akhir rapor |
| 5 | Ekspor | Selalu matriks kelas | Ekspor mengikuti tab aktif: matriks plus ringkasan, daftar nilai siswa, atau daftar nilai rapor |
| 6 | Validasi | Hanya kelas yang divalidasi | Siswa harus aktif dan berada di kelas terpilih. Siswa tidak ditemukan ditolak 404, siswa belum dipilih ditolak 422 |
| 7 | Tampilan | Satu stylesheet lama | Cache-buster CSS diperbarui ke `20261129r` di layout admin dan siswa |

Tab memakai tautan GET, sehingga filter tetap bisa dibagikan dan tombol
kembali browser berfungsi. Saat pindah tab, `class_id` dipertahankan dan
`student_id` dibawa hanya bila tab memerlukan siswa.

Nilai akhir rapor dihitung dari nilai ujian yang sudah diskalakan ke 100.
Ujian tanpa sesi selesai tidak masuk rata-rata. Kolom `Ujian Dinilai`
menampilkan jumlah ujian yang dinilai dari total ujian pada mapel tersebut.

Mode lama `mode=rapor` diterima sebagai alias `subjects` agar tautan lama
tidak putus. Route `/admin/reports/leger` dan `/admin/reports/leger/excel`
tetap dipakai tanpa perubahan nama.

## Perbaikan tes terkait

`testIndexAndQuestionPagesDoNotRedisplayPlainToken` sebelumnya bergantung pada
urutan halaman daftar ujian. Saat database uji memiliki lebih dari dua belas
ujian dengan `opens_at` lebih baru, ujian fixture tidak muncul di halaman
pertama dan tes gagal walaupun aplikasi benar. Tes sekarang memakai parameter
pencarian `Integration Web Exam Test` supaya hasilnya deterministik.

## Batasan

- Tidak ada migrasi database.
- Rapor masih menampilkan satu baris per mapel, bukan cetak rapor resmi.
- Bobot tiap ujian belum ditambahkan. Semua ujian dalam satu mapel berbobot sama.
- Mode latihan tetap dikecualikan.
- Pembatasan guru berdasarkan mapel dan akses wali kelas tidak diubah.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Teks baru bebas em dash dan klaim berlebihan | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` controller, view, layout, dan tes | PASS |
| Tes terarah Leger Nilai | PASS, `OK (9 tests, 42 assertions)` |
| Tes daftar ujian yang diperbaiki | PASS, `OK (1 test, 4 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (276 tests, 1473 assertions)` |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Controllers/Admin/ReportController.php`: lolos.
- `php -l app/Views/admin/reports/leger.php`: lolos.
- `php -l app/Views/layouts/admin.php` dan `student.php`: lolos.
- `php -l tests/Integration/CbtFeaturesWebRoutesTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/CbtFeaturesWebRoutesTest.php --filter Leger`
  → `OK (9 tests, 42 assertions)`.
- Tes deterministik: `php vendor/bin/phpunit tests/Integration/ExamWebRoutesTest.php --filter testIndexAndQuestionPagesDoNotRedisplayPlainToken`
  → `OK (1 test, 4 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (276 tests, 1473 assertions)`, exit code 0.
