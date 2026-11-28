# Upgrade 04 — Retensi Jejak Audit (`activity_logs`) di Scheduler

**Tanggal:** 16 November 2026

## Latar

Audit Fase 1 menambah pencatatan audit yang lebih rajin (perubahan
pengaturan, ganti sandi, verifikasi dokumen), tapi tabel `activity_logs`
belum punya pembersihan otomatis — akan tumbuh tanpa batas di tahun-tahun
pertama operasi.

## Perubahan

### `app/Services/ScheduleService.php`
Tugas keempat `purgeAuditLogs()`:
- Menghapus baris `activity_logs` lebih tua dari `AUDIT_RETENTION_DAYS`
  hari (default 365).
- `LIMIT 500` per jalan dengan loop — hemat I/O pada backlog besar; cron
  berikutnya melanjutkan sisa.
- Ditambahkan ke output `run()` dan log `schedule.run`.

### `bin/console`
Output perintah `schedule` kini menampilkan `log audit dibersihkan: N`.

### `.env.example`
Kunci baru `AUDIT_RETENTION_DAYS=365` beserta penjelasan.

## Dampak

- Ukuran tabel audit terkendali; kepatuhan jejak (UM PDP & praktik
  pembatasan penyimpanan) tetap terpenuhi selama masa retensi terkonfigurasi.
- Penampil Log Aktivitas di admin tetap hanya-baca; penghapusan hanya lewat
  scheduler, bukan tangan admin.

## Cara Verifikasi

`php bin/console schedule` → output memuat `log audit dibersihkan: N`.
Untuk uji nyata: sisipkan baris `activity_logs` dengan `created_at` lebih
lama dari `AUDIT_RETENTION_DAYS`, jalankan schedule, baris terhapus.
