# Fix 48: Semua waktu aplikasi memakai Asia/Jakarta

**Ruang lingkup:** seluruh aplikasi, database, CLI, tampilan, dan pengujian.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (269 tests, 1441 assertions)`.
**Keputusan:** penulisan dan perbandingan waktu memakai jam lokal Asia/Jakarta (WIB). Tidak ada konversi zona waktu saat runtime.

Pendekatan lama pada Fix 46/47, yaitu menyimpan UTC lalu mengonversi ke
Asia/Jakarta saat ditampilkan, tidak dipakai lagi dan disupersede oleh fix ini.
Catatan keduanya dihapus dari dokumen ini agar yang terbaca hanya pendekatan
terbaru.

## Perubahan yang diminta

| # | Permintaan | Penanganan | Lokasi utama |
|---|---|---|---|
| 1 | Zona waktu database mengikuti lokasi sekolah | Sesi MySQL memakai `+07:00` untuk koneksi web, CLI, dan koneksi yang disuntikkan ke tes | `Database.php` |
| 2 | Skema dan migrasi dasar tidak lagi menulis UTC | Header, `SET time_zone`, dan penanda `stored_timezone` disesuaikan ke Asia/Jakarta | `schema.sql`, migrasi `000010`, migrasi `000020` |
| 3 | Penulisan waktu database memakai jam lokal | `UTC_TIMESTAMP()` diganti `NOW()`, `UNIX_TIMESTAMP(NOW())` disederhanakan jadi `UNIX_TIMESTAMP()` | seluruh service, controller, repository, dan `MigrationRunner.php` |
| 4 | Input datetime-local disimpan apa adanya | `TokenService::toUtc()` diganti `TokenService::parseLocal()`. `ExamController` memakai `DateTimeZone('Asia/Jakarta')` | `TokenService.php`, `ExamController.php` |
| 5 | Perbandingan jendela ujian dan monitoring memakai jam lokal | `DateTimeImmutable` dibuat dengan zona Asia/Jakarta tanpa `setTimezone()` | `ExamService.php`, `ExamController.php` |
| 6 | Tampilan tidak mengubah nilai database | `DisplayTime::jakarta()` diganti `LocalTime::format()`. Helper baru membaca nilai apa adanya | `LocalTime.php`, report controller/service, views hasil dan jadwal |
| 7 | Grafik, kalender, dan audit tidak memakai `CONVERT_TZ` | Query memakai `DATE_FORMAT` langsung dan filter tanggal memakai batas lokal | `AdminController.php`, `AuditLogController.php`, `audit.php` |
| 8 | Waktu mesin, log, backup, dan health ikut jam lokal | `gmdate()` diganti `date()`, label `UTC` diganti `Asia/Jakarta`, offset ISO tetap benar | `Logger.php`, `HealthController.php`, `BackupBundleService.php`, `bin/backup-daily`, `AccountDocService.php` |
| 9 | PHP CLI dan pengujian punya zona default yang sama | `date_default_timezone_set()` ditambahkan di `bin/console` dan `bin/backup-daily`; `phpunit.xml` menetapkan `date.timezone` | `bin/console`, `bin/backup-daily`, `phpunit.xml` |

## Rincian

- `Database::connection()` dan `Database::setConnection()` sama-sama menjalankan
  `SET time_zone = '+07:00'`. Koneksi yang dibuat langsung oleh tes juga melalui
  `setConnection()`, sehingga perilakunya sama dengan aplikasi.
- `UNIX_TIMESTAMP()` membaca kolom `DATETIME` dengan time_zone sesi. Setelah
  sesi memakai `+07:00`, epoch yang dihasilkan cocok dengan jam yang tersimpan.
- `LocalTime::format()` hanya memformat string. Tidak ada `setTimezone()`,
  `CONVERT_TZ`, atau penambahan jam di helper tampilan.
- `LocalTime::now()` dipakai untuk tanggal cetak. Nilainya berasal dari jam
  Asia/Jakarta sesuai pengaturan PHP.
- `TokenService::parseLocal()` tetap menolak format relatif dan tanggal mustahil,
  sehingga jadwal cacat masih menjadi 422.
- Label di audit, token, dan dokumen akun sekarang menulis `Asia/Jakarta`.
  Singkatan `WIB` masih dipakai pada label ringkas di halaman token.

## Migrasi data

Migrasi baru `2026_11_29_000072_store_local_timezone.php` wajib dijalankan pada
database yang sudah berisi data lama. Migrasi ini:

1. Menambahkan tujuh jam pada kolom `DATETIME` yang sebelumnya menyimpan jam UTC.
2. Tidak menyentuh kolom `TIMESTAMP`, karena MySQL mengonversinya otomatis
   mengikuti time_zone sesi.
3. Tidak menyentuh kolom `DATE` seperti `birth_date`.
4. Menulis penanda `stored_timezone = 'Asia/Jakarta'` di `school_settings`.

Instalasi baru dari `schema.sql` atau dari seluruh migrasi sudah memiliki penanda
tersebut, sehingga migrasi `000072` tidak menggeser data dua kali.

Sebelum menjalankan migrasi pada database produksi, ambil backup yang bisa
dipulihkan sesuai `docs/BACKUP-RESTORE.md`. Urutan rilis wajib tetap mencakup
migrasi `000070`, `000071`, dan `000072`.

## Batasan

- Route lama tidak dihapus. Template Excel lama `/admin/questions/import/template`
  dan template Word `/admin/questions/import/template/word` tetap tersedia.
- Untuk data yang sudah dientri ulang setelah perubahan ini, jangan menjalankan
  penggeseran `+7 HOUR` manual. Penanda `stored_timezone` menjadi penentu apakah
  migrasi perlu berjalan.
- Deploy produksi belum dilakukan. Kredensial hosting dan database produksi masih
  diperlukan, diikuti checklist hari-H dan smoke test produksi.

## Verifikasi

- `php -l` lolos untuk seluruh file PHP yang diubah, termasuk `bin/console` dan
  `bin/backup-daily`.
- Audit kode: tidak ada lagi `UTC_TIMESTAMP()`, `toUtc()`, `DisplayTime`,
  `CONVERT_TZ`, `setTimezone()`, atau `gmdate()` di `app/` dan `tests/`.
- Database pengujian dibuat ulang dari seluruh migrasi lalu di-seed agar penanda
  `stored_timezone` dan data contoh konsisten dengan zona lokal.
- Tes terarah: `OK (78 tests, 235 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (269 tests, 1441 assertions)`,
  exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE` dengan 9 migrasi terapan.

## Delivery Gate

- **Functionality:** PASS. Penulisan, perbandingan, dan tampilan waktu memakai
  jam lokal yang sama.
- **Safety:** PASS. Migrasi bersifat sekali jalan dan dikunci penanda. Backup
  wajib diambil sebelum rilis.
- **Regression:** PASS. Seluruh suite lulus tanpa penurunan jumlah assertion.
- **Deployment:** PASS untuk kesiapan kode. Status online belum dinyatakan karena
  kredensial produksi dan smoke test belum tersedia.
- **Kesimpulan:** PASS.
