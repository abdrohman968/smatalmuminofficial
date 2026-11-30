# Fix 85 - Penjagaan ujian terbit: cegah kosongkan bank soal dan nonaktifkan hapus paksa berriwayat

**Tanggal:** 30 November 2026
**Ruang lingkup:** Pengamanan CBT Jadwal Ujian untuk P0.1 dan P0.2.
**Status:** Deploy produksi selesai. Tidak ada migrasi DB, tidak ada perubahan data ujian/siswa/guru/soal/jawaban/nilai/riwayat.

## Masalah

1. **P0.1**: Ujian berstatus `published` masih bisa disimpan dengan bank soal kosong lewat alokasi soal jika tidak ada sesi aktif. Ini berisiko membuat siswa baru masuk ke ujian tanpa pool soal yang valid.
2. **P0.2**: Admin masih bisa memakai `Hapus Paksa` pada ujian published/berriwayat, yang berpotensi menghapus permanen sesi, jawaban, nilai, token, dan jejak terkait.

## Perubahan

- `app/Controllers/Admin/ExamController.php`
  - `updateQuestions()`: jika ujian `published` dan `question_ids` kosong, tolak `422` dengan pesan: "Ujian yang sudah diterbitkan harus memiliki minimal 1 butir soal. Tambahkan soal, atau ubah status ujian ke Draft/Arsip terlebih dahulu sebelum mengosongkan bank soal ujian." Pool lama tidak diubah.
  - `delete()`: `force=1` ditolak `422` jika ujian `published` atau `sessions_count > 0`, dengan pesan: "Hapus paksa dinonaktifkan untuk ujian yang sudah diterbitkan atau memiliki riwayat pengerjaan. Gunakan fitur Arsip agar data ujian, jawaban, dan nilai tetap aman." Alur `deleteOrArchive` normal tetap dipakai untuk hapus/arsip biasa.
- `app/Views/admin/exams/index.php`
  - Tombol **Hapus Paksa** disembunyikan untuk ujian published atau ujian yang punya riwayat sesi (`sessionsCount > 0`). Tombol hapus/arsip biasa tetap tampil.

## Keamanan data / perilaku

- Tidak ada migrasi database.
- Tidak ada perubahan skema atau data existing.
- Tidak mengubah alur CBT normal: publish/draft/archive, alokasi soal normal, token, monitoring, hasil/laporan, master data.
- Draft tetap boleh dikosongkan bank soalnya (tidak diblokir) selama tidak ada sesi aktif.
- Force delete masih mungkin secara teknis hanya untuk admin pada ujian **non-published** dan **tanpa riwayat sesi**; UI tidak menampilkannya pada kasus published/berriwayat.

## Backup

- Lokal sebelum ubah: `storage/backups/manual/ExamController.php.20261130-205345.p01p02.bak`, `storage/backups/manual/exams-index.php.20261130-205345.p01p02.bak`.
- Produksi sebelum overwrite: `/public_html/storage/backups/manual/ExamController.php.20261130-210751.p01p02.remote.bak`, `/public_html/storage/backups/manual/exams-index.php.20261130-210751.p01p02.remote.bak`.

## Verifikasi lokal

- `php -l app/Controllers/Admin/ExamController.php app/Views/admin/exams/index.php` — PASS.
- `php vendor/bin/phpunit --filter "ExamWebRoutesTest|ExamRepositoryTest" tests/Integration/ExamWebRoutesTest.php tests/Unit/ExamRepositoryTest.php` — **OK (38 tests, 135 assertions)**.

Skenario teruji:
- Published exam + kosongkan bank soal -> 422, pool lama tetap, status tetap published.
- Draft exam + kosongkan bank soal -> diizinkan, pool jadi kosong.
- Force delete exam published tanpa sesi -> 422, data tetap.
- Force delete exam dengan riwayat sesi/jawaban -> 422, exam/sesi/jawaban tetap; delete biasa setelahnya mengarsipkan exam.
- Force delete tetap admin-only untuk kasus yang tidak diblokir aturan P0.2.

## Verifikasi produksi

- Deploy FTP ke `iix1536.idcloudhost.com`, remote `public_html`, `2026-11-30 21:07:51 WIB`.
- SHA-256 lokal = remote:
  - `app/Controllers/Admin/ExamController.php` = `0BEC3642698E26329C704F8530282F1E9B8411032E690D9EAB6EAB4337110074`
  - `app/Views/admin/exams/index.php` = `686F024FE41B4D4A90954D6E9CCB7AA2477A75C0EDC67DF22EA569E2CA4F85EF`
- `https://smatalmuminofficial.my.id/health` -> `200`, `{"status":"ok","timestamp":"2026-11-30T21:10:06+07:00"}`.
- `GET /admin/exams` dan `GET /admin/exams/1/questions` tanpa sesi -> `401` halaman akses dibatasi (aplikasi respons normal, bukan 500).
- File kredensial FTP sementara lokal dihapus setelah deploy.

## Risiko / pekerjaan lanjutan

- P1.3: Leger scope guru non-homeroom perlu guard akses kelas.
- P1.4: Bulk nonaktifkan soal bisa mengurangi soal aktif di pool ujian published.
- P1.5: `MonitoringService::resetHard` belum hapus file proctor shot.
- P1.6: Ujian published masih bisa diedit struktural saat tidak ada sesi aktif (perlu keputusan produk).
- P2: unique `exam_sessions(exam_id,student_id)`, dedupe import soal, UX dependensi hapus master data.
