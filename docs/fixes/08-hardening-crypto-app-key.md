# Fix 08 — Pengerasan APP_KEY (Fail-Fast Produksi)

**Tanggal:** 16 November 2026
**Prioritas:** Tinggi (keamanan kriptografi)

## Masalah

`Crypto::key()` (`app/Core/Crypto.php:14-18`) menggunakan fallback string
hardcoded `'ujiantadz-local-fallback-key'` ketika `APP_KEY` kosong — tanpa
peringatan apa pun. `Crypto` dipakai `TokenService` dan `ExamRepository` untuk
mengenkripsi token ujian; dengan fallback, **siapa pun yang membaca source
code dapat mendekripsi token** yang tersimpan di database.

Skenario nyata: deploy lupa mengisi `APP_KEY` (`.env.example` memang kosong
tanpa instruksi) → sistem tetap jalan dengan enkripsi tepu.

## Perubahan

- `app/Core/Crypto.php`
  - `APP_KEY` kosong + lingkungan produksi (`APP_DEBUG` false **dan** `APP_ENV`
    bukan `local|development|dev|testing`) → lempar `RuntimeException` dengan
    pesan instruksi generate kunci (fail-fast).
  - Mode debug/local/testing tetap boleh memakai fallback agar development &
    PHPUnit tidak terganggu.
- `.env.example`
  - Komentar di atas `APP_KEY=`: wajib diisi produksi + perintah generate
    (`php -r "echo bin2hex(random_bytes(32));"`) + catatan fail-fast.
- `tests/Unit/CryptoKeyHardeningTest.php` (baru)
  - `testThrowsWhenAppKeyEmptyInProduction` — RuntimeException saat produksi.
  - `testStillAllowsFallbackInLocalDebugMode` — fallback tetap hidup di mode debug.
  - Test mem-backup/restore `$_ENV` agar tidak bocor ke test lain.

## Dampak

- Salah konfigurasi kunci kripto kini terdeteksi seketika saat deploy produksi,
  bukan setelah token disimpan dalam bentuk yang dapat didekripsi umum.
- `.env` lokal saat ini sudah berisi `APP_KEY` valid + `APP_ENV=local` — tidak
  ada dampak runtime di lingkungan kerja.

## Cara Verifikasi

`php vendor/phpunit/phpunit/phpunit --filter CryptoKeyHardening` → 2 kasus lulus.
