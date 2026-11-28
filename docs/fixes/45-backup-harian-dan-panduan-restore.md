# Fix 45: Backup harian lengkap dan panduan restore

**Ruang lingkup:** perlindungan data aplikasi sebelum rilis, termasuk ketakutan
kehilangan data seperti yang pernah terjadi. Bukan perbaikan bug UI.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (263 tests, 1424 assertions)`.

## Masalah

Commit GitHub hanya menyimpan kode, schema, dan migrasi. Data siswa, soal,
jawaban, nilai, gambar, dan snapshot proctor tidak ikut ter-commit. perintah
`php bin/console backup` yang lama hanya membuat dump `.sql` dan tidak menyimpan
berkas unggahan. Tanpa salinan di luar server, data bisa hilang permanen.

Repo GitHub juga bersifat public sesuai keputusan pemilik, jadi backup data
tidak boleh masuk ke repo itu.

## Perubahan

| # | Temuan | Dampak | Penanganan | Lokasi | Bukti |
|---|---|---|---|---|---|
| 1 | Backup lama hanya dump database | Gambar soal, avatar, branding, dan snapshot proctor tidak bisa dipulihkan | Bundle harian menggabungkan dump `.sql` dan arsip `storage/uploads/` + `storage/proctor/` | `BackupBundleService.php` | `testCreateMakesVerifiableBundleWithUploadsAndProctor` |
| 2 | Tidak ada jaminan berkas backup utuh | Dump bisa terpotong atau arsip rusak tanpa terdeteksi | Manifest SHA-256 dan perintah `verify` memeriksa hash, header dump, dan zip | `BackupBundleService.php`, `bin/backup-daily` | `testVerifyRejectsModifiedDump`, `testVerifyRejectsMissingFilesArchive` |
| 3 | Rotasi hanya berlaku untuk `.sql` lama | Bundle baru dan lama bisa menumpuk tidak terkontrol | Rotasi berdasarkan manifest, simpan `BACKUP_KEEP` bundle terakhir, `LATEST` ikut diperbarui | `BackupBundleService.php` | `testPruneKeepsOnlyNewestBundles` |
| 4 | Belum ada cara aman memulihkan berkas | Ekstraksi zip manual bisa menimpa path di luar root aplikasi | `restore-files` mewajibkan `--yes`, verifikasi hash dulu, menolak nama berkas dengan `..`,backslash, atau awalan `/` | `BackupBundleService.php`, `bin/backup-daily` | `testRestoreFilesRejectsUnsafeZipAndRestoresSafeFiles` |
| 5 | Snapshot proctor bisa membuat zip terlalu besar | Storage hosting penuh saat masa ujian | `BACKUP_INCLUDE_PROCTOR=false` menyisihkan proctor dari arsip, uploads tetap masuk | `BackupBundleService.php`, `.env*` | `testCreateCanSkipProctorArchive` |
| 6 | Tidak ada panduan operasional | Restore manual rawan salah database, charset, atau folder tujuan | `docs/BACKUP-RESTORE.md` memuat penjadwalan, verifikasi, restore database, restore berkas, dan smoke test | `docs/BACKUP-RESTORE.md`, `DEPLOY.md`, `README.md` | tinjauan dokumen |
| 7 | Backup bisa dijalankan dua kali bersamaan | Dua proses menulis manifest dan `LATEST` secara bersamaan | Lock `flock` pada `storage/backups/.backup.lock` | `bin/backup-daily` | uji manual CLI |

## Perintah baru

```bash
php bin/backup-daily create
php bin/backup-daily verify latest
php bin/backup-daily list
php bin/backup-daily prune
php bin/backup-daily restore-files YYYYMMDD-HHMMSS --yes
```

Alias di console: `backup:daily`, `backup:verify`, `backup:list`, dan
`backup:restore-files`. Perintah lama `php bin/console backup` tetap dipertahankan.

Penjadwalan:

- Linux/cPanel: `scripts/backup-daily.sh` lewat cron jam 02:00.
- Windows: `scripts/backup-daily.bat` lewat Task Scheduler.
- Salinan offsite: `scripts/backup-offsite.sh` memakai `rclone`.

## Batasan

- Backup harian bersifat snapshot. Data yang dibuat setelah bundle terakhir belum
  tercakup sampai bundle berikutnya dibuat.
- `.env` tidak ikut masuk bundle karena berisi kredensial. Simpan terpisah.
- Repo GitHub tetap public. Hanya kode dan dokumentasi yang dikirim ke sana.
- Belum ada notifikasi otomatis bila backup gagal. Kegagalan tercatat di
  `storage/logs/backup.log` dan perlu dicek saat checklist hari-H.

## Verifikasi

- `php -l` lolos untuk `BackupBundleService.php`, `bin/backup-daily`,
  `bin/console`, dan tes baru.
- Uji CLI lokal: `create`, `verify latest`, `list`, `backup:list`, dan
  `backup:verify` semuanya sukses. Bundle contoh: `20261128-231421`, database
  147051 bytes, arsip 4515371 bytes.
- `php vendor/bin/phpunit` → `OK (263 tests, 1424 assertions)`, exit code 0.
- Migration status tidak berubah: tetap `UP-TO-DATE`.
