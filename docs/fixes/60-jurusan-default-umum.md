# Fix 60: Jurusan bawaan diganti menjadi Umum

**Ruang lingkup:** data master jurusan, seeder, template impor, dan migrasi database.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (281 tests, 1532 assertions)`.

## Permintaan

User meminta data jurusan diubah menjadi `Umum`. Yang dimaksud adalah data master,
bukan sekadar label antarmuka. Jadi jurusan bawaan yang tadinya bernama MIPA
harus menjadi satu jurusan bernama `Umum` dan tetap dipakai kelas, mapel, serta
pendaftar PPDB yang sebelumnya merujuk ke jurusan itu.

## Penyebab

Seeder awal membuat jurusan dengan kode `MIPA` dan nama
`Matematika dan Ilmu Pengetahuan Alam`. Template impor jurusan dan kelas juga
memakai contoh jurusan kejuruan. Sekolah memakai sistem ini sebagai kategori
umum, bukan peminatan IPA, sehingga nama dan kodenya menyesatkan.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Seeder | `MIPA`, `Matematika dan Ilmu Pengetahuan Alam` | `UMUM`, `Umum` |
| 2 | Template impor jurusan | Contoh `TKR` dan `AKL` | Satu contoh `UMUM`, `Umum` |
| 3 | Template impor kelas | Contoh `X TKJ 1` dan `XI AKL 2` | Contoh `X UMUM 1` dan `XI UMUM 2` |
| 4 | Template impor siswa | Contoh kelas `XII-MIPA-1` | Contoh kelas `XII-UMUM-1` |
| 5 | Migrasi `000074` | Tidak ada | Mengganti `MIPA` menjadi `UMUM`, atau menggabungkan referensi bila kedua kode ada |
| 6 | Tes | Belum ada jaminan migrasi | Dua tes baru untuk rename dan merge referensi |

## Aturan

- Bila hanya ada `MIPA`, barisnya diganti langsung menjadi `UMUM`, sehingga id
  jurusan tidak berubah dan semua foreign key tetap tersambung.
- Bila `UMUM` dan `MIPA` sama sama ada, referensi di tabel `classes`, `subjects`,
  dan `ppdb_registrants` dipindah ke id `UMUM` lebih dulu. Setelah itu baris
  `MIPA` dihapus. Tidak ada data kelas, mapel, atau pendaftar yang hilang.
- Migrasi idempoten. Menjalankannya dua kali tidak menambah duplikat dan tidak
  mengubah id `UMUM`.
- Route lama dan menu yang sudah ada tidak dihapus. Hanya data bawaan dan
  contoh template yang berubah.
- Tidak ada perubahan zona waktu, konversi waktu, atau akun.
- Tidak ada `.env`, dump SQL, log, upload, atau proctor yang masuk repo.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Data master jurusan menjadi `UMUM` dengan nama `Umum` | PASS |
| Referensi kelas, mapel, dan PPDB tetap tersambung | PASS |
| Migrasi aman dijalankan ulang | PASS |
| Seeder tidak lagi membuat `MIPA` | PASS |
| Template impor memakai contoh `Umum` | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada perubahan zona waktu atau akun | PASS |
| `php -l` untuk migrasi, seeder, service, dan tes | PASS |
| Tes terarah `MajorRepositoryTest` | PASS, `OK (4 tests, 18 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (281 tests, 1532 assertions)` |
| `php bin/console migrate:status` lokal | PASS, `UP-TO-DATE`, 11 migrasi terapan |
| Migrasi produksi | PASS, 11 migrasi terapan setelah deploy |

## Verifikasi

- `php -l` untuk `database/migrations/2026_11_29_000074_rename_default_major_to_umum.php`,
  `database/seeders/DatabaseSeeder.php`, `app/Services/MasterDataImportService.php`,
  `app/Services/StudentImportService.php`, dan `tests/Unit/MajorRepositoryTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Unit/MajorRepositoryTest.php`
  → `OK (4 tests, 18 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (281 tests, 1532 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE` dengan 11 migrasi terapan.
- Database lokal dan pengujian: tabel `majors` hanya berisi `UMUM` dengan nama `Umum`.
- Produksi: migrasi `000074` diterapkan dan tabel `majors` hanya berisi `UMUM`.
