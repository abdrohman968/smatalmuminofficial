# P1-02 — Rate Limit Formulir Publik

**Tanggal:** 16 November 2026

## Temuan

POST `/ppdb/register`, POST `/ppdb/check`, dan POST `/kontak` tidak punya
pembatasan selain CSRF/honeypot — bot bisa membanjiri pendaftaran, mengisi
tabel pendaftar dengan sampah, dan mengenumerasi nomor pendaftaran berurut
lewat cek status.

## Perbaikan

Menggunakan `RateLimiter` berbasis file yang sudah ada (pola login siswa/admin):

| Endpoint | Batas | Jendela |
|---|---|---|
| `POST /ppdb/register` (`PpdbController::register`) | 5 pengiriman / IP | 3600 s |
| `POST /ppdb/check` (`PpdbController::check`) | 10 pencarian / IP | 300 s |
| `POST /kontak` (`ContactController::submit`) | 5 pesan / IP | 3600 s |

- Ketika terlampaui → `HttpException(429)` dengan pesan tunggu dalam detik.
- IP yang dipakai adalah `Request::ip()` hasil P1-01 (tidak bisa dipalsukan).
- **Rate limit dinonaktifkan otomatis pada `APP_ENV=testing`** (helper baru
  `RateLimiter::enabled()`) agar pengujian berulang tidak saling memblokir
  karena counter tersimpan di `storage/logs/rate_limits/` dan menempel
  antar-run. File counter kadaluarsa dibersihkan oleh
  `php bin/console schedule` (Fase 2).

## Verifikasi

- Kirim formulir lebih dari batas per jam dari IP yang sama → halaman/pesan 429.
- Suite pengujian tetap lulus (rate limit di-skip saat testing).
