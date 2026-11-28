# P1-10 — Health Endpoint: Informasi Minimal untuk Anonim

**Tanggal:** 16 November 2026

## Temuan

`GET /health` (publik) membocorkan detail sistem ke siapa pun: nama aplikasi,
status koneksi DB, keterbacaan folder storage, dan versi PHP — informasi
reconnaissance bagi penyerang.

## Perbaikan (HealthController)

- **Pengunjung anonim** hanya menerima:
  ```json
  {"status":"ok","timestamp":"...Z"}
  ```
  Status HTTP tetap 200/503 sehingga monitor uptime (UptimeRobot, dsb.)
  tetap berfungsi tanpa login.
- **Pengguna yang sudah login** (sesi aktif — admin/guru/siswa) menerima
  payload lengkap seperti sebelumnya: `app`, `checks.database`,
  `checks.storage`, `php_version`.

## Verifikasi

- Test diperbarui `tests/Integration/HealthCheckTest.php`:
  - `testHealthCheckReturns200AndValidJson` kini mensimulasikan login
    (detail tampil);
  - `testHealthCheckMinimalForGuest` baru — memastikan anonim **tidak**
    menerima `app`/`checks`.
- `curl https://domain/health` tanpa cookie → hanya status + timestamp.
