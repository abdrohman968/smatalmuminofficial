# Fix 86 - Guard Leger scope, soal ujian terbit, dan cleanup proctor resetHard

**Tanggal:** 30 November 2026
**Ruang lingkup:** P1.3, P1.4, P1.5 pada CBT/Hasil & Monitoring.
**Status:** Deploy produksi selesai. Tidak ada migrasi DB, tidak ada perubahan data ujian/siswa/guru/soal/jawaban/nilai/riwayat.

## Perubahan

- **P1.3 Leger scope** (`app/Controllers/Admin/ReportController.php`)
  - `assertLegerClass($classId,$user)` memvalidasi akses kelas: admin boleh; guru harus wali kelas kelas tsb atau punya ujian scoped pada kelas tsb (`exam_classes` + `TeacherScope::examWhere`). Jika tidak: `403`.
  - Diterapkan ke `leger`, `exportLegerExcel`, `exportLegerPdf`.
- **P1.4 Soal pada ujian terbit tidak bisa dinonaktifkan diam-diam** (`app/Repositories/QuestionRepository.php`, `app/Controllers/Admin/QuestionController.php`)
  - Repo `findPublishedExamConflicts()` mendeteksi soal di `exam_question_pool` milik exam `status='published'`.
  - `toggleStatus` (menonaktifkan) dan bulk `deactivate` ditolak dengan pesan jelas menyebut ujian terbit; admin/guru diminta ubah ujian ke Draft/Arsip atau keluarkan soal dari pool dulu. Aktivasi dan alur hapus existing tetap.
- **P1.5 ResetHard hapus file proctor** (`app/Services/MonitoringService.php`)
  - Kumpulkan `proctor_shots.image_path`, hapus row DB dalam transaksi, `unlink` file setelah commit (best-effort). Mencegah orphan file storage.

## Backup produksi

- `/public_html/storage/backups/manual/ReportController.php.20261130-220701.p13p15.remote.bak`
- `/public_html/storage/backups/manual/QuestionRepository.php.20261130-220701.p13p15.remote.bak`
- `/public_html/storage/backups/manual/QuestionController.php.20261130-220701.p13p15.remote.bak`
- `/public_html/storage/backups/manual/MonitoringService.php.20261130-220701.p13p15.remote.bak`

## Verifikasi lokal

- `php -l` PASS untuk 4 file PHP.
- `php vendor/bin/phpunit tests/Integration/ReportWebRoutesTest.php tests/Integration/MonitoringWebRoutesTest.php` — **OK (27 tests, 103 assertions)** setelah perbaikan fixture student/class yang gagal karena data test DB (bukan regresi fitur).
- `php vendor/bin/phpunit tests/Integration/QuestionWebRoutesTest.php` — **OK (27 tests, 131 assertions)**.
- `php vendor/bin/phpunit tests/Integration/ExamWebRoutesTest.php tests/Unit/ExamRepositoryTest.php` — **OK (38 tests, 135 assertions)**.

## Verifikasi produksi

- Deploy FTP `iix1536.idcloudhost.com:/public_html`, **2026-11-30 22:07:01 WIB**.
- SHA-256 lokal = remote untuk 4 file (match true).
- `GET /health` -> `200 ok 2026-11-30T22:07:53+07:00`.
- `GET /admin/reports/leger` dan `/admin/questions` tanpa sesi -> `401` (normal).

## Risiko / lanjutan

- P1.4 mengubah perilaku: soal dalam pool ujian terbit tidak bisa dinonaktifkan sampai dikeluarkan dari pool atau ujian di-draft/arsip.
- P1.6 masih pending keputusan produk: field apa yang boleh diedit saat ujian published tanpa sesi aktif.