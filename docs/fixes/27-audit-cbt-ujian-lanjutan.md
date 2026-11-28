# Fix 27 — Audit Lanjutan Menu CBT / Ujian (tujuh temuan baru)

**Tanggal:** 27 November 2026
**Ruang lingkup:** Master Data, Manajemen Soal, Monitoring, Hasil & Laporan
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (198 tests, 1187 assertions)`.
**Migrasi:** tidak ada. **Cache-buster:** tidak berubah (`app.css?v=20261127b`),
karena tidak ada perubahan CSS/JS eksternal.

Dokumen ini melanjutkan [22-audit-manajemen-soal-lanjutan.md](22-audit-manajemen-soal-lanjutan.md).
Temuan di bawah baru ditemukan saat audit ulang penuh menu **CBT / Ujian** dan
sudah dikerjakan berurutan. Semua perbaikan dibatasi pada hal yang terbukti di
kode; perilaku yang sudah benar tidak diubah.

## Ringkasan

| No | Temuan | Prioritas | File utama | Tes regresi |
|---|---|---|---|---|
| 27.1 | Tanggal jadwal invalid bisa memicu error 500 | Tinggi | `TokenService.php`, `ExamController.php` | `TokenServiceTest`, `ExamWebRoutesTest` |
| 27.2 | Alokasi soal menerima soal mapel lain / nonaktif | Tinggi | `ExamController.php` | `ExamWebRoutesTest` |
| 27.3 | Form edit ujian menampilkan semua mapel ke guru | Rendah | `ExamController.php` | `ExamWebRoutesTest` |
| 27.4 | Rate-limit event pengawasan tidak aktif | Sedang | `CheatEventService.php` | `CheatEventServiceTest` |
| 27.5 | Snapshot kamera WebP salah MIME + rate-limit tak guarded | Sedang | `ProctorShotService.php`, `StudentExamController.php`, `MonitoringController.php` | `ProctorShotServiceTest` |
| 27.6 | Nama peserta disisipkan ke literal JS dengan `addslashes` | Sedang | `monitoring/show.php` | `MonitoringWebRoutesTest` |
| 27.7 | `answerId` invalid melewati pengecekan scope | Rendah | `ReportController.php` | `ReportWebRoutesTest` |

---

## 27.1 — Tanggal jadwal invalid ditolak dengan HTTP 422

**Temuan lama.** `ExamController::store()`/`update()` memanggil
`new DateTimeImmutable($raw, new DateTimeZone('Asia/Jakarta'))` tanpa try/catch.
String seperti `garbage` melempar `Exception` dan berujung 500. `TokenService::toUtc()`
juga menerima string relatif (`tomorrow`) dan diam-diam menggeser tanggal mustahil
(`2030-02-30` menjadi `2030-03-02`) karena PHP hanya memberi *warning*.

**Perbaikan.**
- `TokenService::toUtc(mixed $value, string $errorMessage = ...)` sekarang:
  - menerima hanya `YYYY-MM-DD HH:MM(:SS)` atau format `T` dari `datetime-local`;
  - menolak string relatif dan tanggal mustahil lewat `DateTimeImmutable::getLastErrors()`;
  - mengembalikan 422 dengan pesan yang bisa disesuaikan pemanggil.
- `ExamController::parseExamTime()` memakai `toUtc()`, lalu mengubah hasil UTC
  menjadi `DateTimeImmutable`. Dipakai di `store()` dan `update()`, sehingga
  jendela ujian dan expiry token memakai satu aturan yang sama.

**Tes.** `TokenServiceTest::testRejectsMalformedAndImpossibleWallClock` dan
`ExamWebRoutesTest::testExamStoreRejectsInvalidWallClockWithHttp422`.

## 27.2 — Alokasi soal divalidasi terhadap mapel dan status aktif

**Temuan lama.** `ExamController::updateQuestions()` mengambil `question_ids[]`
langsung dari request. Request yang dimanipulasi bisa memasukkan soal mapel lain
atau soal nonaktif ke `exam_question_pool`, sehingga siswa menerima soal di luar
mapel ujian. ID duplikat dan nol juga tidak difilter.

**Perbaikan.** Sebelum menulis pool:
- ID dibersihkan (`> 0`) dan di-unikkan;
- semua ID diverifikasi `subject_id = ujian` **dan** `is_active = 1`;
- poin kustom negatif ditolak 422.

UI memang hanya menawarkan soal aktif mapel ujian; perbaikan ini menerapkan
aturan yang sama di server.

**Tes.** `ExamWebRoutesTest::testRejectsQuestionPoolFromAnotherSubject` —
memastikan pool tidak berubah setelah request ditolak.

## 27.3 — Form edit ujian mengikuti scope guru

**Temuan lama.** `showEdit()` sudah memanggil `TeacherScope::assertExamAccess()`
untuk ujian yang diedit, tetapi `$allSubjects = $this->subjects->allActive()`
tidak difilter. Guru melihat/memilih mapel yang tidak diampu di dropdown.

**Perbaikan.** Filter dengan `TeacherScope::subjectIds()` seperti di `index()`
dan `showCreate()`. Admin (`null`) tetap melihat semua mapel.

**Tes.** `ExamWebRoutesTest::testEditFormOnlyOffersTeacherMappedSubjects`.

## 27.4 — Rate-limit event pengawasan benar-benar aktif

**Temuan lama.** `CheatEventService::record()` hanya memanggil
`RateLimiter::hit(...)` tanpa `tooManyAttempts()`, jadi tidak pernah menolak event.
Selain itu tidak ada guard `RateLimiter::enabled()`, sehingga counter file bisa
terpengaruh saat tes berulang.

**Perbaikan.** Cek `tooManyAttempts()` sebelum `hit()`; event ke-31 dalam 60 detik
mendapat 429 dan **tidak disimpan**; seluruh blok dibungkus
`RateLimiter::enabled()`. Konstanta `RATE_LIMIT_MAX`/`RATE_LIMIT_WINDOW`
didefinisikan di kelas.

**Tes.** `CheatEventServiceTest::testRateLimitsEventsPerSession` — menyimpan
30 event, menolak yang ke-31, memastikan jumlah baris tetap 30, lalu membersihkan
counter dan env.

## 27.5 — Snapshot kamera: MIME WebP dan rate-limit konsisten

**Temuan lama.**
- `MonitoringController::cameraShot()` mengirim `image/jpeg` untuk semua berkas,
  padahal `ProctorShotService` menyimpan `.png`, `.jpg`, dan `.webp`.
- Endpoint proctor shot siswa memanggil `RateLimiter` tanpa guard `enabled()`.

**Perbaikan.**
- `ProctorShotService::contentType()` memetakan ekstensi ke MIME yang benar;
  `MonitoringController` memakainya.
- Rate limit proctor shot dibungkus `RateLimiter::enabled()`, selaras dengan
  login, kontak, dan event pengawasan.

**Tes.** `ProctorShotServiceTest::testStreamsEachSnapshotWithItsOwnMimeType`.

## 27.6 — Nama peserta aman sebagai literal JavaScript

**Temuan lama.** `monitoring/show.php` membangun atribut `onclick` dengan
`htmlspecialchars(addslashes($nama), ENT_QUOTES)`. `addslashes` tidak mengubah
newline, sehingga nama dengan baris baru bisa memutus literal JS dan merusak
seluruh halaman monitoring.

**Perbaikan.** Satu `$jsName` per baris dibuat dengan `json_encode()` +
`JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE`,
lalu dienkripsi lagi untuk atribut HTML dengan `htmlspecialchars()`. Keempat
tombol (kamera, tambah waktu, batalkan, reset) memakai `$jsName`.

**Tes.** `MonitoringWebRoutesTest::testMonitoringEncodesParticipantNameAsJsLiteral`
— nama mengandung apostrof dan newline dirender sebagai `\u0027` dan `\\n`,
bukan newline mentah.

## 27.7 — Koreksi esai: jawaban invalid kini 404 sebelum scope

**Temuan lama.** `ReportController::submitManualGrade()` melewati
`TeacherScope::assertExamAccess()` bila query jawaban tidak menemukan baris
(`examId = 0`). `GradingService::gradeEssay()` akhirnya melempar 404, jadi tidak
ada bypass data, tetapi urutan pengecekan tidak konsisten dengan `recalculate()`.

**Perbaikan.** Jika `examId === 0`, lempar 404 lebih dulu; scope selalu dipanggil
untuk jawaban yang valid.

**Tes.** `ReportWebRoutesTest::testManualGradeRejectsUnknownAnswerWithHttp404`.

## Verifikasi

- `php vendor/bin/phpunit` → `OK (198 tests, 1187 assertions)`.
- `php -l` lolos untuk semua file PHP yang diubah.
- `php bin/console migrate:status` → `UP-TO-DATE` (tidak ada migrasi baru).
- Tidak ada perubahan CSS/JS eksternal; cache-buster tetap `?v=20261127b`.

## Catatan rilis

Perbaikan ini termasuk dalam paket rilis CBT/Ujian bersama catatan `17`–`26`.
Sebelum online, tetap ikuti [DEPLOY.md](../../DEPLOY.md), terutama migrasi
wajib `2026_11_27_000070_drop_session_option_source_fk.php` dan konfigurasi
`.env` produksi. Deployment aktual masih menunggu akses hosting dari user.
