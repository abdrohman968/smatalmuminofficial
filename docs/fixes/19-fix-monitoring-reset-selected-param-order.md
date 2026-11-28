# Fix 19 — Reset Terpilih Monitoring Guru Gagal Karena Urutan Parameter

**Tanggal:** 27 November 2026
**Prioritas:** Tinggi (TeacherScope monitoring)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (187 tests, 1151 assertions)`.

## Masalah (data lama)

`MonitoringController::resetSelected()` menyusun SQL dengan placeholder
`session_ids` lebih dulu, lalu scope mapel guru:

```sql
WHERE ls.id IN (?, ?, ...) ... AND e.subject_id IN (?, ...)
```

tetapi mengeksekusi `array_merge($scopeParams, $ids)` — urutan terbalik.
Untuk guru (scope bukan null), `subject_id` mengikat `ls.id` dan `session_id`
mengikat `e.subject_id`, sehingga `rowCount() = 0`: sesi tidak pernah aktif
kembali, pesan sukses menyesatkan. Admin tidak terkena karena `scopeParams`
kosong, sehingga bug lolos dari tes lama.

## Perubahan

- `app/Controllers/Admin/MonitoringController.php:213`:
  `execute(array_merge($ids, $scopeParams))`, dengan komentar urutan placeholder.
- `tests/Integration/MonitoringWebRoutesTest.php`: tes baru login sebagai guru,
  membuat mapel scope dengan id sengaja berbeda dari `session_id`, menandai
  sesi `expired`, POST `/admin/monitoring/reset-selected`, lalu memastikan
  status jadi `in_progress`. Tes gagal (`expired`) bila urutan lama dikembalikan.
- `tearDown` test monitoring kini membersihkan exam/session/guru/mata pelajaran
  uji agar tidak menyisakan data lama antar-run.

## Dampak & Catatan Data

- Perbaikan hanya untuk eksekusi berikutnya; sesi yang sudah terkena bug tidak
  diubah otomatis. Guru/admin bisa mengulang aksi reset terpilih bila perlu.
- Admin tetap berfungsi seperti sebelumnya (`scopeParams = []`).
- Pengaman lain (`status IN ('expired','cancelled')`, `e.status = 'published'`,
  `closes_at > UTC_TIMESTAMP()`) tidak berubah.

## Verifikasi

`php vendor/bin/phpunit tests/Integration/MonitoringWebRoutesTest.php` → 3 tes
lulus, termasuk tes regresi guru.
