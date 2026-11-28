# Fix 17 — Tombol Publikasi/Arsip Jadwal Ujian

**Tanggal:** 27 November 2026
**Prioritas:** Tinggi (alur ujian siswa tidak bisa dimulai)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (187 tests, 1151 assertions)`.

## Masalah (data lama)

Route `POST /admin/exams/{id}/status` sudah ada di `routes/web.php:306`, dan
`ExamController::updateStatus()` sudah memvalidasi status, tetapi **tidak ada
satu pun form/view yang mengirim ke route itu**. Create ujian selalu menulis
`status = 'draft'` (`ExamController.php:139`), sementara siswa hanya melihat
ujian `published` (`StudentExamController.php:179`). Akibatnya jadwal baru
mustahil dipakai tanpa mengubah database manual.

## Perubahan

- `app/Views/admin/exams/index.php`
  - Draft dengan minimal 1 soal dan 1 kelas: tombol **Publikasikan** (form POST
    `_csrf` + `status=published` ke `/admin/exams/{id}/status`, dengan konfirmasi).
  - Draft tanpa soal/kelas: hint **"Tambahkan minimal 1 soal dan 1 kelas sebelum
    publikasi."** (tombol sengaja tidak ditampilkan).
  - Published: tombol **Arsipkan** (`status=archived`, ikut konfirmasi).
- `app/Controllers/Admin/ExamController.php::updateStatus()`
  - Menolak arsip bila `active_sessions_count > 0` (422) agar siswa yang sedang
    mengerjakan tidak terputus.
  - Validasi publikasi (bank soal dan kelas tidak kosong) sudah ada, kini
    benar-benar terjangkau lewat UI.
- `public/assets/css/app.css` + cache-buster `?v=20261127a` di layout
  `admin.php`/`student.php`: gaya `.exam-card-status-form`,
  `.exam-card-publish-hint`, `.exam-card-btn.is-publish`, `.is-archive`.
- `tests/Integration/ExamWebRoutesTest.php`: 3 tes baru — render tombol &
  action, POST publish sukses, publish tanpa soal ditolak 422. `setUp` kini
  menyiapkan soal + kelas, `tearDown` membersihkan data uji.

## Dampak & Catatan Data

- Tidak ada migrasi: status lama di database tetap terbaca apa adanya
  (`draft`/`published`/`archived`).
- Jangan lagi menganggap "tidak ada tombol" sebagai bug UI terpisah; tombol
  kini memakai route/status yang sudah ada sejak awal.
- Guru tetap dibatasi `TeacherScope::assertExamAccess()` saat mengubah status.

## Verifikasi Manual

1. Buat ujian, isi kelas + alokasi soal, kembali ke **Jadwal Ujian** →
   **Publikasikan** → konfirmasi → badge jadi `published`, siswa melihatnya.
2. Draft tanpa soal/kelas → tidak ada tombol, hanya hint.
3. Ada sesi `in_progress` → **Arsipkan** ditolak dengan pesan 422.
