# Fix 09 — Pembersihan Dead Code & File Sensitif

**Tanggal:** 16 November 2026
**Prioritas:** Sedang (kebersihan kode + kebocoran session ID)

## Masalah

1. **`cookie.txt` & `cookie_local.txt` di root proyek** — berisi session ID PHP
   (PHPSESSID) yang masih valid dari sesi pengujian sebelumnya. File ini
   sebenarnya sudah masuk daftar deny `.htaccess`, tapi lebih baik tidak ada
   sama sekali di dalam proyek.
2. **`app/Controllers/LandingController.php` + `app/Views/landing.php`** —
   sisa versi lama sebelum rekonstruksi situs. Controller di-import di
   `routes/web.php:8` tetapi tidak pernah didaftarkan ke route mana pun
   (`/` diarahkan ke `HomeController`). View berisi palette & tombol WA
   sendiri yang bisa saling tumpang-tindih jika suatu saat diaktifkan tanpa
   disadari.
3. **`public/assets/js/exam.js`** — 133 baris versi lama engine ujian yang
   tidak pernah di-include oleh view mana pun; halaman ujian memakai inline
   JS `student/exam.php` yang jauh lebih lengkap. Risiko: jika kelak
   di-include tanpa di-update, hanya mendukung radio + esai (tanpa matching,
   multiple_choice, true_false, short_answer).

## Perubahan

- Hapus file: `cookie.txt`, `cookie_local.txt`,
  `app/Controllers/LandingController.php`, `app/Views/landing.php`,
  `public/assets/js/exam.js`.
- `routes/web.php` — hapus `use App\Controllers\LandingController;`.
- Tidak ada perubahan route atau perilaku runtime (semua file sudah tak terpakai).

## Dampak

- Root proyek bebas dari file berisi kredensial/session.
- `grep -r "LandingController|exam.js"` di app/routes/tests → nol hasil.
- Ukuran proyek sedikit turun; tidak ada jalur kode yang berubah.

## Cara Verifikasi

1. `php -l` pada file yang berubah (routes) → no syntax errors.
2. Suite penuh → `OK (160 tests, 742 assertions)`.
3. Buka halaman publik & admin → tidak ada link/fitur yang hilang (tidak ada
   referensi ke file yang dihapus).
