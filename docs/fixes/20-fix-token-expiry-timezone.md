# Fix 20 — Masa Berlaku Token Tersimpan di Zona Waktu Salah

**Tanggal:** 27 November 2026
**Prioritas:** Tinggi (token ujian)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (187 tests, 1151 assertions)`.

## Masalah (data lama)

`config/app.php` dan `public/index.php` memakai `Asia/Jakarta`, sehingga
`new DateTimeImmutable($expiresAtRaw)` pada `issueToken()`/`rotateToken()`
menghasilkan **jam lokal WIB** lalu ditulis apa adanya ke
`exam_tokens.expires_at` (DATETIME tanpa zona). Padahal pembacaan memaksa UTC:

- `TokenService::consumeLocked()` memakai `strtotime($expires_at . ' UTC')`;
- halaman token menampilkan `strtotime($expires_at . ' UTC')`.

Akibatnya token yang dibuat dengan masa berlaku 09:00 WIB dianggap kedaluwarsa
pada 09:00 UTC (= 16:00 WIB), atau sebaliknya tergantung arah pandang admin.
Sementara itu jadwal ujian sudah benar: `opens_at`/`closes_at` dikonversi
Jakarta → UTC saat create (`ExamController.php:123-124`).

## Perubahan

- `app/Services/TokenService.php`: helper baru `TokenService::toUtc()` mengubah
  nilai `datetime-local` (wall clock Asia/Jakarta) ke UTC sekali di boundary;
  mengembalikan `null` untuk input kosong dan 422 untuk format invalid.
- `app/Controllers/Admin/ExamController.php`: `issueToken()` dan `rotateToken()`
  memakai helper itu (menggantikan `DateTimeImmutable` + `format()` lokal).
  Audit log kini mencatat nilai UTC yang benar-benar tersimpan.
- `app/Views/admin/exams/tokens.php`: timestamp token (`created_at`,
  `expires_at`) ditampilkan dari UTC → Asia/Jakarta dan diberi label `WIB`.
- `tests/Unit/TokenServiceTest.php`: konversi 09:00 WIB → 02:00 UTC.
- `tests/Integration/ExamWebRoutesTest.php`: POST terbit token dengan
  `expires_at=2030-01-01 09:00` → database menyimpan `2030-01-01 02:00:00`.

## Keputusan Migrasi Historical Data

**Tidak ada backfill.** Token lama sengaja dibiarkan apa adanya: menurut
interpretasi lama mereka kedaluwarsa 7 jam lebih lambat dari niat pembuatnya,
jadi risikonya bersifat *lenient* (token masih bisa dipakai lebih lama), bukan
menolak siswa lebih awal. Menggeser data lama ke UTC bisa memutus sesi aktif.
Token baru dan token yang di-rotate setelah perbaikan memakai UTC konsisten.
Jika perlu membersihkan token lama, cabut/revoke eksplisit dari halaman token.

## Verifikasi

1. Terbitkan token dengan masa berlaku 1 jam dari sekarang (WIB) → tampil
   sesuai jam setempat berlabel `WIB`.
2. Siswa memakai token sebelum jam itu → diterima; setelahnya → 422 kedaluwarsa.
3. `php vendor/bin/phpunit tests/Unit/TokenServiceTest.php
   tests/Integration/ExamWebRoutesTest.php` → lulus.
