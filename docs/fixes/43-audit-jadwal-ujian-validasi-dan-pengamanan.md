# Fix 43: Audit Jadwal Ujian: validasi input, pengamanan ujian, dan kerapian status

**Tanggal:** 29 November 2026
**Ruang lingkup:** 13 temuan terbuka dari audit Jadwal Ujian (temuan #1 sudah diselesaikan di Fix 42)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (243 tests, 1367 assertions)`.
**Migrasi:** tidak ada. **Cache-buster:** tidak berubah (`20261127q`).

Dokumen ini menuntaskan sisa audit Jadwal Ujian yang sebelumnya dibagi menjadi tiga
batch: validasi input, pengamanan ujian dan token, serta kerapian status/audit.
Route lama tidak dihapus. Perubahan difokuskan pada server-side; tampilan modal
sudah ditangani di Fix 42.

## Daftar temuan

| No | Temuan | Dampak | Penanganan | File utama | Tes regresi |
|---|---|---|---|---|---|
| 2 | Ganti `subject_id` tidak membersihkan `exam_question_pool` lama | Soal mapel lama tetap terpakai saat ujian pindah mapel | Pool dihapus di dalam transaksi `ExamRepository::update()` yang sama dengan perubahan mapel, plus audit `exams.pool_cleared` | `ExamRepository.php`, `ExamController.php` | `testChangingSubjectClearsPreviousQuestionPool` |
| 3 | `class_ids` tidak divalidasi | ID negatif/duplikat/kelas hapus bisa masuk dan merusak alokasi peserta | `sanitizeClassIds()`: scalar digit positif, unik, ada di DB, aktif; kelas nonaktif hanya boleh bila memang sudah terpasang pada ujian | `ExamController.php` | `testStoreRejectsMalformedClassIds`, `testStoreRejectsUnknownClassId` |
| 4 | Tidak ada batas server | Judul/durasi/peringatan/percobaan/poin/kuota bisa di luar batas kolom atau logika ujian | `assertExamLimits()`, `parseUsageLimit()`, validasi poin desimal, serta batas kuota di `TokenService::issue()` | `ExamController.php`, `TokenService.php` | `testStoreRejectsTitleBeyondServerLimit`, `testStoreRejectsDurationBeyondServerLimit`, `testUsageLimitZeroIsRejected`, `testRejectsZeroAndExcessiveUsageLimit` |
| 5 | Publish tanpa cek token aktif dan jendela waktu | Draft bisa dipublish meski siswa tidak bisa masuk atau ujian sudah lewat | Sebelum publish: token harus aktif, belum kedaluwarsa, kuota belum habis; `closes_at` harus masih di masa depan | `ExamController.php`, `TokenService.php`, `ExamRepository.php` | `testPublishesDraftExamThroughStatusRoute`, `testPublishRejectsExamWithoutUsableToken`, `testPublishRejectsClosedExamWindow` |
| 6 | Mapel/kelas nonaktif hilang dari form edit | Simpan edit mengganti identitas secara diam-diam | Edit memuat mapel/kelas nonaktif yang masih dipakai ujian; label diberi `(nonaktif)` | `ExamController.php`, `_subject_options.php`, `_form_fields.php` | `testEditFormKeepsInactiveSubjectAndClassSelected` |
| 7 | `token_plain` ditampilkan ulang di index/questions | Rahasia token bocor ke halaman yang tidak perlu | Repository dan `listByExam()` tidak lagi mengembalikan plaintext/ter-enkrip; index/questions hanya menautkan ke halaman Token | `ExamRepository.php`, `TokenService.php`, `index.php`, `questions.php` | `testIndexAndQuestionPagesDoNotRedisplayPlainToken`, `testListByExamOmitsPlainToken` |
| 8 | Guard sesi aktif rentan TOCTOU | Konfigurasi bisa berubah tepat saat siswa mulai | `ExamRepository::update()`/`updateStatus()` mengunci baris ujian `FOR UPDATE`, lalu memeriksa sesi `in_progress` dalam transaksi yang sama; `ExamService` menyamakan urutan lock ujian → sesi | `ExamRepository.php`, `ExamService.php` | `testChangingPublishedExamBackToDraftIsRejectedWhenSessionIsActive`, suite ujian penuh |
| 9 | Tebakan token siswa tanpa pembatasan | Token bisa brute-force | `TokenAttemptLimiter`: 8 kegagalan per siswa per ujian dalam 5 menit → 429; counter dihapus setelah start berhasil | `TokenAttemptLimiter.php`, `StudentExamController.php` | `testTokenGuessingIsRateLimitedOnStudentStartRoute`, `TokenAttemptLimiterTest` |
| 10 | `published → draft` tidak dicek sesi aktif | Siswa yang sedang mengerjakan bisa kehilangan ujian | Guard sesi aktif berlaku untuk transisi `draft` dan `archived`, baik di controller maupun repository | `ExamController.php`, `ExamRepository.php` | `testChangingPublishedExamBackToDraftIsRejectedWhenSessionIsActive` |
| 11 | Parameter `token` di `update()` tanpa UI; rotasi tidak transaksional | Token bisa berubah diam-diam atau rotasi setengah jalan | Field `token` dihapus dari alur update; `TokenService::rotate()` membungkus cabut + terbitkan dalam satu transaksi | `ExamController.php`, `TokenService.php` | `testUpdateDoesNotRotateTokenFromHiddenField`, `testRotatesTokenRevokingOldTokens` |
| 12 | Status kedaluwarsa baru muncul setelah token dipakai | Tabel token menampilkan "Aktif" padahal sudah tidak bisa dipakai | `refreshExpired()` dipanggil saat halaman token dibuka dan sebelum pemeriksaan publish; tidak menambah `usage_count` | `TokenService.php`, `ExamController.php` | `testTokenPageDowngradesExpiredTokenWithoutUsingIt`, `testRefreshExpiredDowngradesTokenWithoutConsumingIt` |
| 13 | Token awal saat create tidak dicatat sebagai `tokens.issue` | Audit tidak lengkap | Create mencatat `exams.create` dan `tokens.issue` dengan `source = exam_create` | `ExamController.php` | Suite integritas audit existing + tinjauan kode |
| 14 | `revokeToken()` tidak memastikan ujian ada | Token milik ujian lain bisa dicoba dicabut lewat URL | Controller memuat exam lebih dulu (404 bila tidak ada), lalu `revoke()` mengembalikan `false` bila token bukan aktif milik ujian itu | `ExamController.php`, `TokenService.php` | `testRevokeTokenChecksExamExists`, `testRevokeReturnsFalseForUnknownToken` |

## 43.1 Validasi input dan batas server

`sanitizeClassIds()` menolang nilai bukan digit, `<= 0`, duplikat, kelas tidak
ditemukan, serta kelas nonaktif yang belum terpasang. Kelas nonaktif yang masih
dipakai ujian tetap diizinkan agar edit lama tidak gagal.

`assertExamLimits()` membatasi judul 180 karakter, durasi 1–600 menit,
peringatan pindah tab 1–20, dan percobaan 1–10. `parseUsageLimit()` menolak `0`
dan nilai di atas 100000. Poin soal kini harus angka hingga dua desimal dalam
rentang `0–99999.99`. `TokenService::issue()` memakai batas kuota yang sama agar
pemanggil lain tidak bisa melewati controller.

Sebagai pengaman tambahan, `assertSubjectUsable()` menolak `subject_id` yang
tidak ada atau nonaktif, kecuali mapel nonaktif yang memang masih dipakai ujian
yang sedang diedit. Ini mencegah FK error 500 menjadi pengganti pesan validasi.

## 43.2 Publish dan status

Publish sekarang memeriksa empat hal sebelum mengubah status: bank soal tidak
kosong, kelas peserta ada, token aktif yang masih bisa dipakai, dan `closes_at`
belum lewat. Status `active` yang sudah terlewat masa berlakunya diturunkan ke
`expired` tanpa memakan kuota.

Guard sesi aktif berlaku untuk `draft` dan `archived`. Pemeriksaan dipindahkan
ke dalam transaksi repository dengan `FOR UPDATE` agar tidak ada jendela antara
cek controller dan tulisan status. `ExamService::startOrResume()` kini mengunci
ujian terlebih dahulu, lalu sesi, sehingga urutan lock konsisten dengan
perubahan konfigurasi.

## 43.3 Token mentah hanya sekali

`token_plain` tidak lagi dihasilkan oleh `ExamRepository::paginate()`,
`ExamRepository::find()`, atau `TokenService::listByExam()`. Halaman index dan
Bank Soal ujian hanya menampilkan status "Token aktif tersedia" atau tautan ke
kelola token. Plaintext tetap muncul sekali lewat flash saat create dan lewat
alert sekali pakai setelah issue/rotate di halaman Token, sesuai klaim yang sudah
ada di `tokens.php`.

`TokenService::activePlainForExam()` dihapus karena tidak ada pemanggil lagi dan
berpotensi dipakai ulang untuk menampilkan token secara tidak sengaja.

## 43.4 Rate-limit tebakan token

`TokenAttemptLimiter` memakai `App\Core\RateLimiter` yang sudah ada. Kunci
memakai `studentId` dan `examId`, bukan IP, sehingga siswa yang berpindah jaringan
tetap terhitung. Kegagalan 422 yang menyebut token menambah counter; start yang
berhasil menghapus counter. Mode `testing` tetap menonaktifkan file counter, dan
tes menetapkan `APP_ENV=local` secara sementara lalu membersihkan kuncinya.

## Verifikasi

- `php -l` lolos untuk semua file PHP yang diubah.
- `php vendor/bin/phpunit` → `OK (243 tests, 1367 assertions)`, exit code 0.
- `php bin/console migrate:status` → `STATUS: UP-TO-DATE`, 7 migrasi terapan.
- Folder `storage/logs/rate_limits` kosong setelah tes; tidak ada counter uji
  yang tertinggal.
- Tidak ada perubahan CSS, cache-buster, atau route. Template Word/Excel, route
  lama, dan halaman create/edit standalone tidak disentuh.

## Catatan rilis

Masuk paket rilis CBT/Ujian yang sama dengan Fix 17–42. Migrasi wajib tetap
`2026_11_27_000070_drop_session_option_source_fk.php`. Deployment produksi masih
menunggu kredensial hosting dan DB dari user serta checklist hari-H di
[DEPLOY.md](../../DEPLOY.md).
