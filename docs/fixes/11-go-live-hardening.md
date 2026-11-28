# Fase 1 — Kesiapan Go-Live

Tanggal: 23 November 2026
Status: Selesai. `php vendor/bin/phpunit` → `OK (172 tests, 809 assertions)`.

Fase ini menutup celah yang akan langsung terasa saat aplikasi disebar ke
siswa, tanpa bergantung pada kredensial hosting. Semua perubahan bersifat
kode/konfigurasi lokal.

## Ringkasan Perbaikan

| # | Masalah | Perbaikan | Lokasi |
|---|---|---|---|
| 1 | Rate limit login 5 percobaan **per IP**. Satu IP sekolah (NAT) dipakai puluhan siswa → beberapa salah ketik mengunci seluruh kelas. | Dua lapis: per akun 5 percobaan, per IP 50 percobaan (admin: 5/30). Bisa diatur lewat `.env`. | `app/Controllers/AuthController.php`, `.env.example` |
| 2 | Counter rate limit direset setelah login sukses apa pun, sehingga penyerang bisa menghapus jejaknya dengan login ke akun sendiri. | Hanya counter **akun** yang direset saat login sukses; counter IP dibiarkan sampai kedaluwarsa. | `AuthController.php` |
| 3 | Sesi siswa bisa ter-logout di tengah ujian karena `session.gc_maxlifetime` hosting default 24 menit. | `gc_maxlifetime` disamakan dengan `SESSION_LIFETIME` + buffer 30 menit. | `public/index.php`, `.env.example` |
| 4 | URL canonical/sitemap/JSON-LD memakai `http://` di balik HTTPS terminator (Cloudflare/Nginx). | `Url::scheme()` menghormati `HTTPS`, `X-Forwarded-Proto` dari `TRUSTED_PROXIES`, lalu `APP_URL`; dipakai SiteController dan SitemapController. | `app/Core/Url.php`, `SiteController.php`, `SitemapController.php` |
| 5 | Seeder menimpa branding pilihan admin, mereset password akun, dan membuat akun demo berpassword publik di produksi. | Seeder idempoten: pengaturan yang ada tidak ditimpa, password lama tidak direset, akun demo hanya di local/testing atau `SEED_DEMO_ACCOUNTS=true`. Admin produksi wajib `SEED_ADMIN_PASSWORD`. | `database/seeders/DatabaseSeeder.php`, `bin/console` |
| 6 | Backup database bisa diunduh lewat GET tanpa CSRF, sehingga tautan/iframe lintas situs dapat memicu unduhan berisi hash password. | Endpoint menjadi POST + verifikasi CSRF; tombol di halaman pengaturan memakai form. | `SettingsController.php`, `routes/web.php`, `app/Views/admin/settings.php` |
| 7 | Panduan deploy menyuruh impor `database/schema.sql` seolah lengkap. File itu hanya baseline 24 tabel; aplikasi butuh 32 tabel. | `DEPLOY.md` menegaskan migrasi wajib dan impor schema hanya alternatif yang tetap harus diikuti migrasi. | `DEPLOY.md` |
| 8 | Tidak ada template konfigurasi produksi; risiko `.env` lokal (debug, DB root, `SESSION_SECURE=false`) ikut terunggah. | `.env.production.example` berisi produksi aman: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https`, `SESSION_SECURE=true`, `APP_FORCE_HTTPS=true`, `APP_KEY` kosong (wajib diisi). | `.env.production.example` |
| 9 | Dump SQL dan log lama tersimpan di repo: berisi hash password, data uji, dan jejak sesi. | `storage/backups/*.sql`, `storage/logs/*.log`, dan `storage/logs/rate_limits/*` dibersihkan; `.gitkeep` dipertahankan. | `storage/` |
| 10 | Dua tes memakai teks UI yang sudah berubah, membuat suite merah padahal aplikasi benar. | Assertion disesuaikan dengan teks saat ini. | `tests/Integration/AuthWebRoutesTest.php`, `QuestionWebRoutesTest.php` |

## Konfigurasi Baru

```env
SESSION_LIFETIME=7200
LOGIN_MAX_ATTEMPTS_PER_ACCOUNT=5
LOGIN_MAX_ATTEMPTS_PER_IP=50
ADMIN_LOGIN_MAX_ATTEMPTS_PER_ACCOUNT=5
ADMIN_LOGIN_MAX_ATTEMPTS_PER_IP=30
SEED_ADMIN_PASSWORD=
SEED_DEMO_ACCOUNTS=false
```

Nilai di atas sudah ditambahkan ke `.env.example` dan
`.env.production.example`. Jika siswa terkunci, hapus file terkait di
`storage/logs/rate_limits/` atau tunggu 5 menit.

## Yang Masih Harus Dilakukan Saat Deploy

Fase ini tidak bisa menutup hal-hal berikut karena butuh kredensial/domain:

1. Isi `.env` produksi dari `.env.production.example` (DB, `APP_KEY`, `APP_URL`).
2. Buat akun siswa dan bagikan password awal yang **bukan NIS**.
3. Ganti password `admin` dan pastikan akun `guru`/`siswa` demo tidak ada.
4. Pasang cron `php bin/console schedule` tiap 5 menit.
5. Aktifkan Turnstile untuk formulir SPMB (`TURNSTILE_SITE_KEY`/`SECRET_KEY`).
6. Jalankan `php bin/console migrate` sampai `UP-TO-DATE`, lalu `seed`.

## Verifikasi

- `php -l` pada semua file yang diubah: bersih.
- `php vendor/bin/phpunit --no-coverage`: `OK (172 tests, 809 assertions)`.
