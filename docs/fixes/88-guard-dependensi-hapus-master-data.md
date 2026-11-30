# Fix 88 - Guard Dependensi Hapus Master Data (P2.3)

**Tanggal:** 30 November 2026  
**Ruang lingkup:** P2.3 hardening penghapusan data master siswa, guru, kelas, mata pelajaran, jurusan; termasuk penguatan PPDB accept dan penanganan FK RESTRICT.  
**Status:** Deploy produksi selesai. Tidak ada migrasi DB, tidak ada perubahan data historis/CBT/jawaban/nilai/monitoring/laporan.

## Kebijakan

- Data master dengan dependensi **tidak dapat dihapus**. Admin mendapat pesan 422 yang jelas menyebut dependensi dan mengarahkan ke **Nonaktifkan**.
- Data terkait **tidak ikut terhapus/berubah** saat delete ditolak.
- Data tanpa dependensi tetap dapat dihapus.
- Pemeriksaan dependensi dilakukan di server (Repository + Controller defense in depth), bukan hanya UI.

## Dependensi yang dijaga

| Master | Dependensi yang memblokir delete |
|---|---|
| Siswa | `exam_sessions`, `attendance`, `ppdb_registrants.accepted_student_id` (dicek bila tabel ada) |
| Guru | `questions.created_by`, `exams.created_by`, `exam_tokens.created_by`, `classes.homeroom_teacher_id`, `teacher_subjects` |
| Kelas | `students.class_id`, `exam_classes`, `questions.class_id`, `subjects.class_id` |
| Mata pelajaran | `questions.subject_id`, `exams.subject_id`, `teacher_subjects.subject_id` |
| Jurusan | `classes.major_id`, `subjects.major_id`, `ppdb_registrants.major_id` (dicek bila tabel ada) |

## Penguatan race condition / transaksi

- `Repository::delete()` berjalan dalam `Database::transaction()`.
- Baris master dikunci `SELECT ... FOR UPDATE`, lalu dependensi diperiksa ulang sebelum DELETE.
- Tidak ada DELETE jika dependensi ditemukan.
- `StudentRepository::delete()` dan `TeacherRepository::delete()` menangkap `PDOException` FK RESTRICT, rollback oleh transaksi, lalu mengembalikan `HttpException(422)` yang jelas (tanpa partial delete).
- `PpdbAdminController::accept()` dibuat atomik: lock `ppdb_registrants` row, buat siswa, lock `students` row, update status+`accepted_student_id` dalam transaksi yang sama. Kompatibel dengan lock delete siswa.

## Temuan DB aktual

- Tabel aktual PPDB adalah `ppdb_registrants` (bukan `ppdb_registrations`).
- `ppdb_registrants.accepted_student_id` **tidak memiliki FK** di DB aktual; guard aplikasi memblokir permanent delete siswa yang masih terkait PPDB. Tidak ada migrasi/penambahan FK.
- FK berbahaya pada delete master: beberapa relasi memiliki CASCADE/SET NULL di schema; guard mencegah DELETE dijalankan sehingga efek FK tersebut tidak terpicu. FK `created_by -> users` bersifat RESTRICT/default; kegagalan ditangani sebagai 422 + rollback.

## File berubah

- Controller: `ClassController`, `MajorController`, `PpdbAdminController`, `StudentController`, `SubjectController`, `TeacherController`
- Repository: `ClassRepository`, `MajorRepository`, `StudentRepository`, `SubjectRepository`, `TeacherRepository`
- View: `admin/classes/index.php`, `admin/majors/index.php`, `admin/students/index.php`, `admin/subjects/index.php`, `admin/teachers/index.php`
- Tests: `tests/Unit/ClassRepositoryTest.php`, `tests/Unit/MajorRepositoryTest.php`, `tests/Unit/StudentRepositoryTest.php`, `tests/Unit/SubjectRepositoryTest.php`, `tests/Unit/TeacherRepositoryTest.php`, `tests/Integration/ClassWebRoutesTest.php`, `tests/Integration/MajorWebRoutesTest.php`, `tests/Integration/SubjectWebRoutesTest.php`, `tests/Integration/MasterDeleteRaceTest.php`

## Backup produksi (2026-11-30 23:36:22 WIB, `*.p23.remote.bak`)

- `/public_html/storage/backups/manual/ClassController.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/MajorController.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/PpdbAdminController.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/StudentController.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/SubjectController.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/TeacherController.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/ClassRepository.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/MajorRepository.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/StudentRepository.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/SubjectRepository.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/TeacherRepository.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/classes-index.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/majors-index.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/students-index.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/subjects-index.php.20261130-233622.p23.remote.bak`
- `/public_html/storage/backups/manual/teachers-index.php.20261130-233622.p23.remote.bak`

## Verifikasi

- **PHP lint PASS**: seluruh file PHP P2.3 yang berubah termasuk UI dan test.
- **PHPUnit PASS**: `tests/Unit/StudentRepositoryTest.php tests/Unit/TeacherRepositoryTest.php tests/Unit/ClassRepositoryTest.php tests/Unit/SubjectRepositoryTest.php tests/Unit/MajorRepositoryTest.php tests/Integration/StudentWebRoutesTest.php tests/Integration/TeacherWebRoutesTest.php tests/Integration/ClassWebRoutesTest.php tests/Integration/SubjectWebRoutesTest.php tests/Integration/MajorWebRoutesTest.php tests/Integration/MasterDeleteRaceTest.php` — **OK (38 tests, 182 assertions)**.
- **Produksi**: SHA-256 lokal=remote untuk 16 file (3 view mismatch awal di-reupload dan verified). `GET /health` 200 `{"status":"ok","timestamp":"2026-11-30T23:38:40+07:00"}`. Endpoint `/admin/students,teachers,classes,subjects,majors,ppdb` tanpa sesi mengembalikan 401 (akses dibatasi, bukan 500). Tidak ada tes hapus data riil produksi.

## Sisa risiko

- `ppdb_registrants.accepted_student_id` tidak punya FK DB; integritas bergantung guard aplikasi + transaksi/lock.
- Dependensi berbasis FK `created_by -> users` (RESTRICT) bisa punya window race kecil; DB mencegah kehilangan data dan aplikasi sekarang rollback+422 jelas.
- Race tests menggunakan lock-wait timeout sengaja; durasi suite lebih lama.
