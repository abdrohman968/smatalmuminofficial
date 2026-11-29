# Fix 57: Samakan tinggi search-box dan dropdown kelas Leger

**Ruang lingkup:** stylesheet `app.css` pada bagian filter Leger Nilai dan cache-buster.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (276 tests, 1493 assertions)`.

## Permintaan

User meminta tinggi search-box disamakan dengan tinggi dropdown kelas
(`filter-select`) di halaman Leger Nilai, jadi kedotaknya sama besar.

## Penyebab

Fix 56 hanya mengatur `min-height: 34px`, tetapi ada aturan global
`.filter-select { height: 44px }` yang spesifikasinya tetap menang untuk
properti `height`. Akibatnya:

| Kontrol | Tinggi sebelumnya |
|---|---|
| Dropdown kelas | 44px, dari aturan global `height: 44px` |
| Search-box | 34px, dari `min-height` hasil Fix 56 |

Selisihnya 10px sehingga kedua kotak tidak sejajar.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Variabel tinggi | Tidak ada | `--leger-control-h` dideklarasikan di `.filter-card--leger`, nilai 34px |
| 2 | Dropdown kelas | `min-height` saja, `height` global 44px tetap berlaku | `height` dan `min-height` memakai variabel yang sama |
| 3 | Search-box | `min-height` saja | `height` dan `min-height` memakai variabel yang sama |
| 4 | Sudut dan latar dropdown | Radius 8px dan latar putih dari aturan global | Radius `--radius-md` dan latar `#f7f9fa`, sama dengan search-box |
| 5 | Panah dropdown | Gambar panah hilang karena aturan global memakai shorthand `background` | Panah dipasang ulang di aturan Leger |
| 6 | Ponsel di bawah 720px | Tinggi diatur lewat `min-height` terpisah | Variabel diubah ke 44px untuk kedua kontrol |
| 7 | Cache-buster CSS | `20261129b` | `20261129c` pada layout admin dan siswa |

## Aturan

- Tinggi kedua kontrol diambil dari satu variabel, sehingga perubahan ukuran
  berikutnya cukup mengubah satu nilai dan tetap otomatis sejajar.
- Aturan hanya berlaku di halaman Leger lewat modifier `filter-card--leger`.
- Di ponsel kedua kontrol sama-sama 44px dan font 16px agar zoom fokus tidak
  aktif.
- Tidak ada perubahan pada aturan hitung, route, atau database.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Tinggi search-box sama dengan dropdown kelas | PASS |
| Kedua kontrol memakai satu sumber nilai tinggi | PASS |
| Sudut dan latar kedua kotak sama | PASS |
| Halaman lain tidak berubah | PASS, aturan dibatasi `filter-card--leger` |
| Ponsel tetap 44px dan font 16px | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` layout admin dan siswa | PASS |
| Tes terarah Leger Nilai | PASS, `OK (9 tests, 62 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (276 tests, 1493 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 10 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Views/layouts/admin.php`: lolos.
- `php -l app/Views/layouts/student.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/CbtFeaturesWebRoutesTest.php --filter Leger`
  → `OK (9 tests, 62 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (276 tests, 1493 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
