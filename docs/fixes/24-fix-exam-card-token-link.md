# Fix 24 — Tautan Kelola Token dari Kartu Jadwal Ujian

**Tanggal:** 27 November 2026
**Urutan:** Lanjutan audit Manajemen Soal No. 7 (lihat
[22-audit-manajemen-soal-lanjutan.md](22-audit-manajemen-soal-lanjutan.md))
**Prioritas:** Sedang (navigasi operasional)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (189 tests, 1161 assertions)`.

## Masalah (data lama)

Kartu di `app/Views/admin/exams/index.php` menampilkan token plaintext, tetapi
tidak punya tautan ke halaman kelola token. Tautan `/admin/exams/{id}/tokens`
hanya muncul di dalam halaman token itu sendiri (`tokens.php`), sehingga admin
harus hafal URL untuk mengatur kuota, masa berlaku, rotasi, atau pencabutan.

Ini melengkapi alur yang dibuka di [perbaikan No. 1](17-fix-exam-status-publish.md):
draft → publikasi → token.

## Perubahan

- `app/Views/admin/exams/index.php`
  - Menambah satu ikon tautan di `.exam-card-tools`, sebelum ikon Monitoring:
    `href="/admin/exams/{id}/tokens"`, `data-tip="Kelola token ujian"`,
    `aria-label="Kelola token ujian"`, ikon kunci.
  - Berlaku untuk semua status (`draft`, `published`, `archived`), karena token
    sudah diterbitkan otomatis saat ujian dibuat.
- `tests/Integration/ExamWebRoutesTest.php`
  - `testRendersExamIndexRoute()` kini memastikan href dan tooltip tautan token
    ikut dirender bersama tombol Publikasikan.

## Keputusan Implementasi

- **Tidak** menambah tombol ke `.exam-card-footer` yang ber-grid 2 kolom:
  tombol Publikasikan/Arsipkan dan Edit/Hapus tetap tidak bergeser.
- **Tidak** menambah CSS baru: ikon memakai gaya `.exam-card-tool` yang sudah
  ada (28px visual, area sentuh 44px lewat `::after`), sehingga tidak perlu
  menaikkan cache-buster `app.css`.
- Tidak ada perubahan controller/route; route `GET /admin/exams/{id}/tokens` sudah
  ada dan dilindungi `auth` + `role:admin,teacher` + `TeacherScope`.

## Dampak & Catatan Data

- Tidak ada migrasi atau perubahan data.
- Halaman token yang dituju sudah menampilkan masa berlaku dalam `WIB`
  sejak [perbaikan No. 4](20-fix-token-expiry-timezone.md).

## Verifikasi

`php vendor/bin/phpunit tests/Integration/ExamWebRoutesTest.php` → 9 tes lulus.
Manual: buka **Jadwal Ujian**, klik ikon kunci pada kartu mana pun → masuk ke
halaman **Token Ujian** untuk ujian tersebut.
