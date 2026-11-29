# Fix 54: Hapus kelas seeder `XII-MIPA-1` yang kosong

**Ruang lingkup:** dropdown `Pilih Kelas` pada Leger Nilai, seeder database, dan migrasi rilis.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (274 tests, 1467 assertions)`.

## Permintaan

Dropdown `Pilih Kelas` menampilkan `XII-MIPA-1`. User menanyakan apakah kelas itu
masih memiliki data lain. Bila tidak ada, kelas tersebut harus dihapus permanen.

## Pemeriksaan data

Query pada database lokal `smatalmuminofficial` sebelum perubahan:

```text
id  name          students  exams  sessions
3   X             37        0      0
4   XI            32        0      0
5   XII A         20        0      0
6   XII B         24        0      0
8   XII-MIPA-1    0         0      0
```

Kelas `XII-MIPA-1` juga tidak memiliki wali kelas. Tidak ada ujian, sesi,
atau siswa yang memakainya. Kelas itu hanya dibuat oleh
`database/seeders/DatabaseSeeder.php`, dan siswa demo yang dulu ditempatkan di
sana sudah tidak ada di database lokal.

Database pengujian `smatalmuminofficial_test` masih memakai `XII-MIPA-1` sebagai
fixture bersama dua siswa uji. Migrasi sengaja tidak menghapus kelas yang masih
dipakai supaya suite tes tetap stabil.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Database lokal | `XII-MIPA-1` ada sebagai kelas kosong | Baris kelas dihapus lewat migrasi `000073` |
| 2 | `DatabaseSeeder.php` | Selalu membuat `XII-MIPA-1` dan menempatkan siswa demo di sana | Tidak membuat kelas di produksi. Saat demo aktif, seeder membuat `Kelas Demo` dan langsung mengisinya dengan siswa demo |
| 3 | Migrasi rilis | Belum ada migrasi pembersih | `2026_11_29_000073_remove_empty_seeded_class.php` ditambahkan |
| 4 | `DEPLOY.md` | Daftar migrasi wajib belum memuat `000072` | Daftar memuat `000070`, `000071`, `000072`, dan `000073`, serta jumlah tes terkini |
| 5 | `docs/fixes/00-INDEX.md` | Baseline 9 migrasi | Baseline 10 migrasi terapan |

Migrasi `000073` hanya menghapus kelas bila semua kondisi ini terpenuhi:

- nama `XII-MIPA-1` dan tahun ajaran `2026/2027`;
- `homeroom_teacher_id` kosong;
- tidak ada baris di `students`, `exam_classes`, `questions`, dan `subjects` yang merujuk ke kelas itu.

Bila salah satu kondisi tidak terpenuhi, migrasi tidak melakukan apa pun.
Dengan demikian, data admin yang sengaja memakai nama itu tidak ikut terhapus.

## Dampak

- Dropdown `Pilih Kelas` tidak lagi menampilkan `XII-MIPA-1` pada database lokal.
- Seeder ulang tidak menciptakan kelas kosong baru di produksi.
- Database yang sudah memakai `XII-MIPA-1` untuk siswa atau ujian tidak berubah.
- Route dan halaman lain tidak diubah.

## Batasan

- Kelas lain yang kosong, seperti `X`, `XI`, `XII A`, dan `XII B`, sengaja dibiarkan karena memiliki siswa.
- Tidak ada perubahan pada logika Leger Nilai dari Fix 53.
- Tidak ada zona waktu atau konversi waktu baru.
- Migrasi produksi tetap wajib didahului backup yang bisa dipulihkan.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| `XII-MIPA-1` lokal terbukti tidak punya siswa, ujian, sesi, dan wali kelas | PASS |
| Baris kelas lokal terhapus | PASS |
| Seeder tidak membuat `XII-MIPA-1` lagi | PASS |
| Seeder demo tetap membuat siswa dengan kelas yang tidak kosong | PASS |
| Migrasi aman untuk kelas yang masih dipakai | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` seeder dan migrasi | PASS |
| Seluruh suite PHPUnit | PASS, `OK (274 tests, 1467 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 10 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l database/seeders/DatabaseSeeder.php`: lolos.
- `php -l database/migrations/2026_11_29_000073_remove_empty_seeded_class.php`: lolos.
- Seeder dijalankan pada database sementara hasil impor `database/schema.sql`.
  Hasilnya hanya satu kelas, `Kelas Demo`, dengan satu siswa. Query nama
  `XII-MIPA-1` tidak mengembalikan baris.
- `php bin/console migrate`: menjalankan `000073` dan menghapus kelas id 8.
- `SELECT id, name FROM classes ORDER BY id` pada `smatalmuminofficial`:
  hanya `3 X`, `4 XI`, `5 XII A`, dan `6 XII B`.
- `SELECT COUNT(*) FROM schema_migrations`: `10`.
- `php bin/console migrate:status`: `UP-TO-DATE`.
- `php vendor/bin/phpunit`: `OK (274 tests, 1467 assertions)`, exit code 0.
