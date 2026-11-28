# Fase 4 — Operasional (kode)

Tanggal: 23 November 2026
Status: Selesai. `php vendor/bin/phpunit` → `OK (177 tests, 1095 assertions)`.

Bagian yang butuh hosting (cron nyata, uji domain produksi) belum bisa
dieksekusi; yang berikut sudah disiapkan di kode.

## Perubahan

| # | Fitur | Detail |
|---|---|---|
| 1 | Backup CLI | `php bin/console backup` (alias `backup:create`) membuat dump `.sql` ke `storage/backups/backup-YYYYmmdd-HHis.sql`, lalu memangkas backup lama sesuai `BACKUP_KEEP` (default 7). |
| 2 | Rotasi backup | `DatabaseBackupService::prune()` menyimpan N backup terakhir berdasarkan nama file. |
| 3 | Heartbeat scheduler | `php bin/console schedule` menulis `storage/logs/schedule.last` (timestamp + hasil) setelah berjalan. |
| 4 | Status cron di health | `/health` (autentikasi) melaporkan `checks.cron.status` (`ok`/`stale`/`never`) dan `last_run`. Stale jika lebih dari 10 menit sejak jalan terakhir. |
| 5 | Refactor backup | `SettingsController::backup` memakai `DatabaseBackupService` (format output sama, tes lulus). |

## Perintah cron yang disarankan

```
*/5 * * * * cd /path/ke/aplikasi && php bin/console schedule >> storage/logs/cron.log 2>&1
0 2 * * * cd /path/ke/aplikasi && php bin/console backup >> storage/logs/backup.log 2>&1
```

## Variabel baru
- `BACKUP_KEEP` (default 7) di `.env` / `.env.production.example`.

## Verifikasi
- `php bin/console schedule` dan `php bin/console backup` berjalan.
- `php -l` seluruh file: bersih.
- `php vendor/bin/phpunit --no-coverage`: `OK (177 tests, 1095 assertions)`.
- `storage/logs` dan `storage/backups` dibersihkan setelah uji.
