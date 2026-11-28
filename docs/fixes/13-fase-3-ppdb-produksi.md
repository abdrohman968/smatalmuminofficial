# Fase 3 — PPDB/SPMB Produksi

Tanggal: 23 November 2026
Status: Selesai. `php vendor/bin/phpunit` → `OK (177 tests, 1095 assertions)`.

## Perubahan

| # | Masalah | Perbaikan |
|---|---|---|
| 1 | Sandi awal pendaftar yang diterima = tanggal lahir (mudah ditebak). | Password acak (`App\Core\Password::temporary()`), ditampilkan sekali di flash admin. |
| 2 | Turnstile opsional → formulir publik tetap terbuka tanpa captcha di produksi. | `TurnstileService::required()` aktif di produksi (atau `TURNSTILE_REQUIRED=true`). Bila key kosong, formulir gagal-tertutup dengan pesan yang jelas. Peringatan di halaman pengaturan PPDB dan `/health`. |
| 3 | Validasi unggah dokumen kurang ketat (file kosong lolos). | `PpdbDocService::store()` menolak file kosong (422) selain validasi MIME/ukuran yang sudah ada. |

## File yang Diubah
- `app/Controllers/Admin/PpdbAdminController.php` (accept, showPengaturan)
- `app/Controllers/PpdbController.php` (register, view data)
- `app/Controllers/HealthController.php`
- `app/Services/TurnstileService.php`, `app/Services/PpdbDocService.php`
- `app/Views/ppdb/register.php`, `app/Views/admin/ppdb/pengaturan.php`
- `.env.example`, `.env.production.example`
- `tests/Integration/PpdbWebRoutesTest.php`

## Catatan
- Turnstile tetap opsional di local/testing; produksi gagal-tertutup bila key kosong.
- Sandi awal ditampilkan sekali lewat flash; bila terlewat, gunakan Reset Password.

## Verifikasi
- `php -l` seluruh file: bersih.
- `php vendor/bin/phpunit --no-coverage`: `OK (177 tests, 1095 assertions)`.
