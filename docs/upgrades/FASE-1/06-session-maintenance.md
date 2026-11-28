# P1-06 — SESSION_LIFETIME Aktif + Mode Pemeliharaan Menutup Semua Rute

**Tanggal:** 16 November 2026

## Temuan

1. `config/app.php` membaca `SESSION_LIFETIME`, tetapi
   `Auth::checkSessionTimeout()` tetap hardcoded 7200 — pengaturan .env
   tidak berpengaruh apa pun.
2. Mode pemeliharaan hanya dicek pada **login siswa**
   (`AuthController::login`). Siswa yang sudah login tetap bisa memakai
   `/student/dashboard`, dan semua rute publik lain tetap hidup saat sekolah
   bermaksud menutup sistem.

## Perbaikan

### SESSION_LIFETIME

`Auth::checkSessionTimeout(?int $maxIdleSeconds = null)` — bila parameter
tidak diisi, durasi idle diambil dari `SESSION_LIFETIME` (.env, default 7200;
nilai <= 0 di-fallback ke 7200). Semua pemanggil lama otomatis ikut
pengaturan ini.

### Maintenance mode global (public/index.php, sebelum dispatch)

- `Settings::bool('maintenance_mode')` dicek untuk **semua request**:
  selain `/admin/*`, `/health`, dan `/api/health` → `HttpException(503)`
  "Sistem sedang dalam mode pemeliharaan".
- Halaman 503 kini menampilkan pesan (503 ditambahkan ke daftar status yang
  menampilkan detail) dan label "Mode pemeliharaan".
- **Fail-open**: bila DB tidak bisa dibaca untuk cek pengaturan, situs tetap
  jalan (tidak boleh mati total karena pengaturan pemeliharaan).
- Admin tetap bisa login/mengelola via `/admin/*` untuk mematikan mode
  pemeliharaan.

## Verifikasi

1. Set `maintenance_mode=1` di Pengaturan → buka `/`, `/berita`, dashboard
   siswa → 503; `/admin/dashboard` & `/admin/login` tetap normal; `/health`
   tetap 200.
2. Set `SESSION_LIFETIME=60` → sesi admin terlogout setelah idle 1 menit.
