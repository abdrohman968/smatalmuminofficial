# Fix 89 - Guard Sesi Ganda `exam_sessions` (P2.1)

**Tanggal:** 01 Desember 2026  
**Ruang lingkup:** P2.1 race-condition guard untuk start/resume sesi ujian siswa.  
**Status:** Deploy produksi selesai. Tidak ada migrasi DB, tidak ada unique index, tidak ada perubahan data historis/jawaban/nilai/monitoring/laporan.

## Masalah

Dua request start bersamaan (klik ganda, refresh, retry, perangkat/browser berbeda) dapat berlomba membuat sesi ujian untuk kombinasi `exam_id + student_id` yang sama.

## Solusi

- **Satu jalur produksi**: `ExamService::startOrResume()` adalah satu-satunya INSERT `exam_sessions` di `app/`.
- **Transaksi + lock per siswa**: `SELECT id, class_id FROM students WHERE id = ? FOR UPDATE` memserialisasi start/resume per siswa; siswa lain tidak diblokir global.
- **Recheck setelah lock**: `SELECT id, status FROM exam_sessions WHERE exam_id=? AND student_id=? FOR UPDATE`.
  - `in_progress`: resume sesi yang sama (device binding existing tetap dicek).
  - `submitted`/`expired`: tolak 409 sesuai `max_attempts`; tidak membuat sesi baru otomatis.
  - `cancelled`: tidak dihitung sebagai percobaan selesai (sesuai kebijakan existing).
- **Lock exam hanya saat create sesi baru**: `SELECT id FROM exams WHERE id = ? FOR UPDATE` sebelum validasi/create; resume in-progress tidak mengunci exam.
- **Snapshot atomik**: insert session + `exam_session_questions` + `exam_session_options` dalam transaksi yang sama; error apa pun rollback penuh.

## max_attempts (sebelum vs sesudah)

Perilaku dipertahankan sama:
- `max_attempts=1`, selesai submitted/expired → 409.
- `max_attempts=2`, setelah submitted pertama bisa retake; setelah kedua habis → 409.
- `in_progress` → resume session yang sama.
- `cancelled` → tidak dihitung, siswa bisa mulai lagi sesuai aturan.

## File berubah

- `app/Services/ExamService.php`
- `tests/Integration/ExamSessionConcurrencyTest.php` (dokumentasi/pengujian lokal)

## Backup produksi

- `/public_html/storage/backups/manual/ExamService.php.20261201-001335.p21.remote.bak` (SHA-256 `0bf4fb35b371133a957a442e743f5050fa4e01b98f4209c2ca5b3d4a2c340fc0`)

## Verifikasi

- **PHP lint PASS**: `ExamService.php`, `ExamSessionConcurrencyTest.php`.
- **PHPUnit PASS**: `ExamSessionConcurrencyTest`, `StudentExamEngineTest`, `ExamSnapshotTest`, `FullExamLifecycleE2ETest`, `CbtFeaturesWebRoutesTest` — **OK (43 tests, 220 assertions)**.
- **Concurrency 2 koneksi DB**: Request A memegang lock siswa, membuat sesi+commit; Request B menunggu lock lalu mendapat session ID yang sama. Terverifikasi 1 `exam_sessions`, 1 snapshot question, 2 snapshot options, 0 answers duplikat.
- **Produksi**: SHA-256 lokal=remote `b977fb6a85f3c0e8435d685415b7b3cf08b3d612f37cb23eb0c5c73c91cffcc2`. `GET /health` 200 `{"status":"ok","timestamp":"2026-12-01T00:13:57+07:00"}`. `GET /login` 200, `GET /admin/login` 200. Tidak ada tes pada data siswa/ujian aktif riil.

## Risiko tersisa

- Tanpa unique index DB (batasan P2.1), guard bergantung pada transaksi+lock siswa+jalur terpusat. INSERT `exam_sessions` di luar `ExamService` akan melewati guard.
- Lock exam hanya pada create-sesi-baru; ada serialisasi kecil per exam saat create baru, bukan untuk resume.
- Tes concurrency memvalidasi lock/recheck; bukan load test multi-process produksi penuh.
