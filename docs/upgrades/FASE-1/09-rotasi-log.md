# P1-09 — Rotasi Log Harian + Batas Ukuran

**Tanggal:** 16 November 2026

## Temuan

`Logger` menulis ke satu `storage/logs/app.log` tanpa batas ukuran dan tanpa
rotasi — file bisa tumbuh puluhan/seratusan MB, berat dibuka editor, dan
tidak ada mekanisme pembersihan.

## Perbaikan (app/Core/Logger.php)

- **Rotasi harian**: log kini ditulis ke `app-YYYY-MM-DD.log` (tanggal UTC).
  Berkas `app.log` lama tidak lagi ditulis.
- **Roll ukuran intra-hari**: bila file hari itu melampaui 5 MB, digeser ke
  `app-YYYY-MM-DD-His.log` dan hari itu mulai file baru.
- **Pembersihan otomatis**: berkas `app-*.log` lebih tua dari
  `LOG_KEEP_DAYS` (.env, default **14** hari) dihapus. Pembersihan dibatasi
  maksimal **sekali per jam proses** (static counter) agar tidak membaca
  direktori pada tiap baris log.
- Redaksi data sensitif (`Logger::redact`) tidak berubah.

## Konfigurasi (.env.example)

```env
LOG_KEEP_DAYS=14
```

## Catatan Operasional

- Nama file berubah (`app-YYYY-MM-DD.log`); skrip eksternal yang men-tail
  `app.log` perlu disesuaikan (mis. `tail -f storage/logs/app-$(date -u +%F).log`).
- `ScheduleService` (Fase 2) tetap membersihkan counter rate-limit; retensi
  log aplikasi kini ditangani Logger sendiri sehingga scheduler tidak perlu
  menangani berkas log.

## Verifikasi

1. Trigger log (login gagal) → muncul `storage/logs/app-2026-11-16.log`.
2. Set `LOG_KEEP_DAYS=1`, tulis log dengan mtime lama → berkas terhapus pada
   log berikutnya (setelah window throttle satu jam).
