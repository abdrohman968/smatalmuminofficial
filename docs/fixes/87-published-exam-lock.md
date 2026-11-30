# Fix 87 - Published Exam Lock (P1.6)

**Tanggal:** 30 November 2026  
**Ruang lingkup:** P1.6 kebijakan kunci ujian Published pada CBT Jadwal Ujian.  
**Status:** Deploy produksi selesai. Tidak ada migrasi DB, tidak ada perubahan data ujian/siswa/guru/soal/jawaban/nilai/riwayat.

## Kebijakan

### A. Boleh saat Published
- `closes_at` **hanya boleh diperpanjang**, tidak boleh dipercepat. Termasuk saat ada sesi `in_progress`.
- Token ujian tetap bisa diterbitkan/rotasi/revoke (tidak diubah).
- Perubahan `closes_at` dicatat audit log `exams.extend_close` dengan `from_closes_at`, `to_closes_at`, `active_sessions_count`.

### B. Wajib Draft → Edit → Publish kembali
- Nama ujian, mata pelajaran, kelas peserta, kumpulan/alokasi soal, durasi, `opens_at`, pengaturan penilaian/tampil nilai, pengacakan soal/jawaban, proktor, kebijakan akses/percobaan (`max_tab_warnings`, `max_attempts`, `is_practice`).
- `updateQuestions()` menolak ujian published; UI dan repo juga menolak.

### C. Perlindungan riwayat
- Belum ada sesi pengerjaan: boleh ubah status ke Draft (dengan syarat lock lain terpenuhi).
- Ada sesi aktif (`in_progress`): blokir perubahan struktural dan perubahan status draft/archive; **kecuali** perpanjangan `closes_at` pada ujian published.
- Ada riwayat sesi selesai (`submitted`/`expired`): tidak boleh ubah konfigurasi struktural, tidak boleh kembali ke Draft dari Published. Arahkan admin membuat salinan ujian baru. Tidak ada penghapusan/reset jawaban/nilai.

## Implementasi

- `app/Controllers/Admin/ExamController.php`
  - `update()`: cabang published extend-only; deteksi perubahan struktural; sesi aktif hanya boleh extend closes_at; riwayat selesai blokir struktural.
  - `publishedStructuralChanges()`: membandingkan field struktural dan `class_ids`.
  - `updateQuestions()`: blokir published/finished/active.
  - `updateStatus()`: blokir `published -> draft` jika ada finished session.
- `app/Repositories/ExamRepository.php`
  - `update()`: guard transaksi dengan lock exam + cek sesi aktif/selesai; published hanya `closes_at` dan tidak boleh dipercepat; extend-only diizinkan saat ada sesi aktif.
  - `updateStatus()`: blokir `published -> draft` saat finished sessions.
- `app/Views/admin/exams/edit.php`, `_edit_modal.php`, `_form_fields.php`
  - Published: hanya `closes_at` editable (`min` = closes_at saat ini), field struktural disabled, tombol "Simpan Perpanjangan".
  - Active sessions: hard lock. Finished history: hard lock struktural dengan arahan salinan ujian baru.
- `app/Core/Request.php`
  - tambah `has()` untuk deteksi field checkbox/form eksplisit.

## Backup produksi

- `/public_html/storage/backups/manual/ExamController.php.20261130-223656.p16.remote.bak`
- `/public_html/storage/backups/manual/ExamRepository.php.20261130-223656.p16.remote.bak`
- `/public_html/storage/backups/manual/edit.php.20261130-223656.p16.remote.bak`
- `/public_html/storage/backups/manual/_form_fields.php.20261130-223656.p16.remote.bak`
- `/public_html/storage/backups/manual/_edit_modal.php.20261130-223656.p16.remote.bak`
- `/public_html/storage/backups/manual/Request.php.20261130-223656.p16.remote.bak`

## Verifikasi lokal

- `php -l` PASS untuk semua file PHP yang diubah.
- `php vendor/bin/phpunit tests/Integration/ExamWebRoutesTest.php` — **OK (41 tests, 142 assertions)**.
- Cakupan tes P1.6: extend closes_at published; tolak percepat closes_at; tolak perubahan struktural published; published+finished session tidak boleh kembali Draft; finished session blokir edit struktural meski draft; published tidak boleh ubah pool langsung; **published + sesi aktif tetap boleh extend closes_at**, audit `exams.extend_close` tercatat, perubahan struktural tetap 409, percepat closes_at tetap 422.

## Verifikasi produksi

- Deploy FTP `iix1536.idcloudhost.com:/public_html`, **2026-11-30 22:36:56 WIB**.
- SHA-256 lokal = remote untuk 6 file (match true).
- `GET /health` -> `200 ok 2026-11-30T22:38:05+07:00`.
- `GET /admin/exams` dan `/admin/exams/1/questions` tanpa sesi -> `401` (normal).

## Dampak / catatan

- Monitoring dan penambahan waktu individual tidak diubah.
- Token ujian tetap dapat dikelola saat published.
- Tidak ada field "keterangan internal admin" pada skema exam saat ini; tidak ditambah agar tidak ada perubahan DB/produk.
- Tidak ada perubahan jawaban/nilai/riwayat siswa.