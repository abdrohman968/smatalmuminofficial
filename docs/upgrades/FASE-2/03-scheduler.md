# Upgrade 03 — Scheduler Ringan (`php bin/console schedule`)

**Tanggal:** 16 November 2026

## Latar

Audit: lazy expiry tanpa scheduler — sesi ujian yang waktunya lewat tetap
`in_progress` sampai siswa/guru menyentuh sesi; snapshot kamera proctor
menumpuk tanpa retensi; file counter rate-limiter menumpuk di storage.

## Perubahan

### Service baru: `app/Services/ScheduleService.php`
Tiga tugas idempoten, kegagalan satu item tidak menghentikan batch:

1. **Auto-finish sesi expired** — delegasi ke method baru
   `ExamService::expireDueSessions(limit=200)`: pilih sesi `in_progress`
   dengan `ends_at <= UTC_TIMESTAMP()`, panggil `finish(id, studentId, true)`
   (sudah ada transaksi + FOR UPDATE + idempoten). Gagal per-sesi dicatat
   `schedule.expire_session_failed` dan dilanjutkan.
2. **Purge proctor shots** — baris `proctor_shots` lebih tua dari
   `PROCTOR_RETENTION_DAYS` (default 30 hari) dihapus (LIMIT 500 per jalan),
   file fisik di `storage/proctor/{sessionId}/` ikut dihapus (anti-traversal),
   folder sesi yang kosong dirapikan.
3. **Purge file rate-limiter** — `storage/logs/rate_limits/*.json` lebih dari
   sehari dihapus.

### CLI: `bin/console`
- Case baru `schedule` + daftar help, output ringkas jumlah item.

## Dampak

- Laporan/leger menangkap sesi yang waktu habis tanpa harus menunggu
  interaksi; monitoring tidak lagi menampilkan sesi zombie.
- Storage tidak tumbuh tanpa batas.

## Cara Verifikasi

`php bin/console schedule` →
`[OK] Sesi ujian diakhiri otomatis: N | snapshot proctor dibersihkan: N | file rate-limit dibersihkan: N`
(pada lingkungan dev: 79 file rate-limit lama terverifikasi terbersihkan).

## Pasang Cron (produksi)

```
*/5 * * * * cd /path/ke/proyek && php bin/console schedule >> storage/logs/schedule.log 2>&1
```
Jalankan tiap 1–5 menit; aman dijalankan berulang.
