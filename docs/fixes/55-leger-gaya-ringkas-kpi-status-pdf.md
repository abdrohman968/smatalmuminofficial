# Fix 55: Gaya ringkas Leger Nilai sesuai contoh visual

**Ruang lingkup:** halaman Leger Nilai, ekspor Excel, ekspor PDF, dan tes terkait.
**Acuan:** `visual/view_leger_nilai.png`.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (276 tests, 1491 assertions)`.

## Permintaan

User meminta agar gaya dan fitur akademik pada gambar contoh diterapkan, tetapi
dengan pendekatan yang sudah disepakati:

- satu tabel ringkas;
- dropdown `Pilih Kelas` tetap ada;
- tanpa tab menu;
- `Rata-rata` dan `Nilai Rapor` tetap dibedakan.

## Fitur yang ditambahkan

| Fitur | Perilaku |
|---|---|
| Kartu ringkasan | Jumlah Siswa, Rata-rata Kelas, Nilai Tertinggi, dan Kelengkapan Nilai |
| Kelompok header | `NILAI AKHIR PER MATA PELAJARAN` membungkus kolom mapel |
| Kode mapel | Header memakai kode pendek, nama lengkap tetap ada di tooltip |
| Pencarian | Mencocokkan nama siswa atau NIS, dengan debounce bawaan filter otomatis |
| Status kelengkapan | Badge `Lengkap` bila semua mapel sudah punya nilai akhir, selain itu `Belum Lengkap` |
| Nilai kosong | Ditampilkan sebagai `-` merah |
| Pagination | 25 siswa per halaman, pencarian dan kelas tetap dipertahankan |
| Ekspor Excel | Mengikuti pencarian dan menambah kolom `Keterangan` |
| Cetak PDF | Route baru `/admin/reports/leger/pdf`, memakai header berkelompok |
| Pratinjau | Membuka dialog cetak browser untuk tampilan halaman saat ini |

## Aturan hitung

| Metrik | Cara hitung |
|---|---|
| Jumlah Siswa | Seluruh siswa aktif pada kelas terpilih |
| Rata-rata Kelas | Rata-rata `Nilai Rapor` siswa yang sudah memiliki nilai rapor |
| Nilai Tertinggi | Nilai rapor tertinggi pada kelas |
| Kelengkapan Nilai | Persentase siswa yang memiliki nilai akhir pada semua mapel |
| Rata-rata per siswa | Rata-rata seluruh nilai ujian, tetap seperti Fix 53 |
| Nilai Rapor per siswa | Rata-rata nilai akhir tiap mapel, tetap seperti Fix 53 |

Statistik kelas dihitung dari seluruh kelas, bukan hanya baris pada halaman
pagination. Pencarian hanya memengaruhi tabel, ekspor, dan PDF.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | `ReportController::leger()` | Mengirim seluruh baris sekaligus | Menghitung statistik, pencarian, dan pagination 25 baris |
| 2 | `legerSummary()` | Baris berisi nilai akhir dan rapor | Ditambah penanda `complete` dan kode mapel |
| 3 | `exportLegerExcel()` | Seluruh siswa tanpa status | Mengikuti pencarian dan menambah `Keterangan` |
| 4 | Route ekspor | Hanya Excel | Ditambah PDF ber-Dompdf |
| 5 | `leger.php` | Tabel datar dan satu tombol Excel | Kartu statistik, header berkelompok, badge, pencarian, pagination, PDF, dan pratinjau |
| 6 | `app.css` | Nilai kosong seperti teks biasa | Kelas `.leger-missing` untuk nilai kosong merah |
| 7 | Cache-buster CSS | `20261127q` | `20261129a` pada layout admin dan siswa |
| 8 | Tes | 7 tes Leger | 9 tes Leger, termasuk statistik, pencarian, PDF, dan pagination |
| 9 | Isolasi tes hasil | Fixture `Report Route Exam Test` menumpuk antar run | Dihapus di `tearDown()` |

## Batasan

- Tidak ada tab `Per Mapel`, `Per Siswa`, atau `Analisis Nilai`.
- Tidak ada filter tahun ajaran, semester, atau status nilai. Kolom `semester`
  belum tersedia di database.
- `Pratinjau` memakai dialog cetak browser, bukan halaman pratinjau terpisah.
- PDF memuat seluruh baris hasil pencarian, bukan hanya halaman aktif.
- Tidak ada migrasi database baru.
- Tidak ada perubahan zona waktu atau konversi runtime.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Satu tabel ringkas tanpa tab | PASS |
| Dropdown kelas tetap ada | PASS |
| Kartu statistik akademik tampil | PASS |
| Header kolom mapel berkelompok | PASS |
| Pencarian nama dan NIS bekerja | PASS |
| Status kelengkapan bekerja | PASS |
| Pagination bekerja | PASS |
| Ekspor Excel mengikuti pencarian | PASS |
| Route PDF baru berfungsi | PASS |
| Pratinjau memakai dialog cetak | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` controller, view, routes, dan dua berkas tes | PASS |
| Tes terarah Leger Nilai | PASS, `OK (9 tests, 60 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (276 tests, 1491 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 10 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Controllers/Admin/ReportController.php`: lolos.
- `php -l app/Views/admin/reports/leger.php`: lolos.
- `php -l routes/web.php`: lolos.
- `php -l tests/Integration/CbtFeaturesWebRoutesTest.php`: lolos.
- `php -l tests/Integration/ReportWebRoutesTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/CbtFeaturesWebRoutesTest.php --filter Leger`
  → `OK (9 tests, 60 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (276 tests, 1491 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
- Setelah suite penuh, jumlah exam dan sesi `Report Route Exam Test` pada
  database pengujian kembali `0`, sehingga fixture tidak menumpuk.
