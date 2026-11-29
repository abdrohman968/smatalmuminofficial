# Fix 56: Perkecil filter dan kartu statistik Leger Nilai

**Ruang lingkup:** halaman Leger Nilai, `app.css`, cache-buster stylesheet, dan tes terkait.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (276 tests, 1493 assertions)`.

## Permintaan

User meminta ukuran dropdown kelas dan kartu statistik diperkecil agar fokus
pembaca tetap pada tabel Leger Nilai.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Class form filter | `filter-card` | Ditambah modifier `filter-card--leger` |
| 2 | Lebar grid filter | `minmax(220px,1fr)` dan `minmax(220px,1.5fr)`, melebar penuh | `minmax(170px,240px)` dan `minmax(220px,400px)`, tetap ringkas |
| 3 | Tinggi dan font dropdown | 42px, 13,5px | 34px, 13px |
| 4 | Kotak pencarian | 42px | 34px |
| 5 | Kartu statistik | `stats-grid` lebar penuh, padding 20px, ikon 44px, nilai 24px | Modifier `stats-grid--leger`: maksimal 220px per kartu, padding 10px 12px, ikon 32px, nilai 18px, label 11,5px, keterangan 10,5px |
| 6 | Jarak kartu | gap 16px, margin bawah 16px | gap 10px, margin bawah 12px |
| 7 | Ponsel di bawah 720px | Ikuti gaya global | Kontrol tetap 44px dan font 16px agar zoom fokus tidak aktif; kartu jadi kolom kecil |
| 8 | Cache-buster CSS | `20261129a` | `20261129b` pada layout admin dan siswa |
| 9 | Tes Leger | Memeriksa isi halaman | Ditambah pemeriksaan `filter-card--leger` dan `stats-grid--leger` |

## Aturan

- Modifier hanya dipakai di halaman Leger, sehingga halaman lain tidak berubah.
- Perubahan hanya menyentuh tampilan. Aturan hitung Fix 49, Fix 53, dan
  Fix 55 tidak berubah.
- Di ponsel, font input tetap 16px sesuai aturan yang sudah ada agar fokus
  keyboard tidak memperbesar tampilan.
- Tidak ada migrasi database dan tidak ada perubahan zona waktu.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Dropdown kelas lebih kecil | PASS |
| Kartu statistik lebih kecil dan tidak melebar penuh | PASS |
| Tabel Leger tetap menjadi fokus utama | PASS |
| Gaya lain tidak ikut berubah | PASS, modifier terbatas pada halaman Leger |
| Ponsel tetap nyaman disentuh | PASS, kontrol 44px dan font 16px |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` view dan tes | PASS |
| Tes terarah Leger Nilai | PASS, `OK (9 tests, 62 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (276 tests, 1493 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 10 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Views/admin/reports/leger.php`: lolos.
- `php -l tests/Integration/CbtFeaturesWebRoutesTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/CbtFeaturesWebRoutesTest.php --filter Leger`
  → `OK (9 tests, 62 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (276 tests, 1493 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
