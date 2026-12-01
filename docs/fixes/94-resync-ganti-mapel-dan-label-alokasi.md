# Fix 94 — Resync Bank Saat Ganti Mapel Jadwal + Label Kelas di Alokasi Soal

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (1 Desember 2026, 14:08 WIB, bersama Fix 95).
Ruang lingkup: `ExamController`, `QuestionController`, view
`exams/questions.php`, support baru `GradeLabel`, dan dua tes integrasi.
Tanpa migrasi database, tanpa perubahan data.

## Masalah (hasil audit Bank Soal → Jadwal Ujian → Monitoring)

1. **Pool kosong senyap saat ganti mapel.** `ExamRepository::update`
   menghapus seluruh `exam_question_pool` ketika `subject_id` berubah, tetapi
   `ExamController::update` tidak melakukan resync dan flash hanya
   "Konfigurasi ujian diperbarui". Guru baru sadar saat siswa/preview menerima
   0 soal.
2. **Alokasi Bank Soal tanpa label kelas.** Halaman
   `/admin/exams/{id}/questions` menampilkan seluruh soal mapel tanpa
   informasi kelas asal — tidak konsisten dengan sinkronisasi otomatis yang
   kelas-scope, dan guru tidak tahu soal berasal dari rombel mana.

Monitoring dan laporan diperiksa: filter kelas memakai Data Kelas (peserta
per rombel) — sudah benar, tidak diubah.

## Perubahan

- `app/Controllers/Admin/ExamController.php`:
  - `update()`: saat mapel berubah, `bankPool()` dijalankan ulang untuk
    mapel+kelas baru dan dikirim sebagai `$questionPool` (repository
    menimpa pool). Flash memberi tahu jumlah soal hasil resync, atau
    peringatan bila mapel baru belum punya soal aktif. Saat mapel TIDAK
    berubah, `$questionPool = null` — alokasi manual guru tetap utuh.
  - `showQuestions()`: query menambah `class_id`/`grade_level`/`class_name`
    (LEFT JOIN classes) dan setiap baris mendapat `class_label` via
    `questionClassLabel()` — "Umum" tanpa kelas, angka romawi jenjang
    (XII/XCIX) untuk kelas berjenjang, nama kelas bila tanpa jenjang.
- `app/Views/admin/exams/questions.php`: kolom **Kelas** pada tabel
  alokasi (empty-state colspan 4 → 5).
- `app/Support/GradeLabel.php` (baru): konversi jenjang → romawi; logika
  lama di `QuestionController::gradeLabel()` kini mendelegasikan ke sini
  (DRY).
- Tes baru:
  - `testChangingExamSubjectResyncsQuestionPool` — ganti mapel A(2 soal) →
    B(3 soal): flash "Bank soal disinkronkan ulang: 3 soal" dan pool = 3;
  - `testAllocationPageShowsClassLabelForQuestions` — baris soal kelas
    jenjang 99 menampilkan "XCIX", soal tanpa kelas menampilkan "Umum".

## Verifikasi

- `php -l` seluruh berkas yang diubah: lolos.
- `php vendor/bin/phpunit tests/Integration/ExamWebRoutesTest.php` →
  `OK (46 tests, 169 assertions)`.
- `php vendor/bin/phpunit` → `OK (413 tests, 2297 assertions)`.

## Risiko yang Tersisa

- Resync hanya terjadi saat mapel berubah; menambah/menghapus kelas pada
  jadwal lama tetap tidak menarik soal otomatis (alokasi manual lewat
  halaman Alokasi Bank Soal) — perilaku ini disengaja agar pilihan guru
  tidak ditimpa.
- Label kelas di alokasi memakai jenjang romawi; soal kelas tanpa
  `grade_level` tampil sebagai nama kelas apa adanya.

## Deploy produksi & Commit Git

- Commit: `af3409a` (bersama Fix 95 — file berbagi).
- Deploy: 1 Desember 2026, 14:08 WIB; `QuestionController.php` →
  `C237FF6D82E12D3580DD409CAED6F26953FE7C71DACE74F557D93B3D634DE41E`,
  `ExamController.php` → `1299E248BC3E903205C2FBDD1BFBFD8FA597CC3115AAAA52D714076F269DC09D`,
  `exams/questions.php` → `11AE3A35B196ED9174E774A8FA7C538B2AD743C03B8BF8420917D7ECF46A5935`,
  `GradeLabel.php` → `25A52F5641A36E9FB77E79C7488C061E78A497F3625631C471979B89EC1CBABF`.
- `/health` → 200.
