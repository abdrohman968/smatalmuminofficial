# Fix 44: Audit Monitoring: akurasi data, performa, dan pengamanan aksi

**Tanggal:** 29 November 2026
**Ruang lingkup:** audit read-only menu Monitoring lanjutan, lalu perbaikan 16 temuan
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (257 tests, 1396 assertions)`.
**Migrasi:** `2026_11_29_000071_add_monitoring_session_indexes.php` wajib dipakai sebelum rilis.
**Cache-buster:** tidak berubah (`20261127q`).

Audit ini mencakup halaman Monitoring global, detail per ujian, endpoint polling,
integritas, kamera, presensi, penambahan waktu, terminasi, reset, dan reset
terpilih. Route lama tidak dihapus. Fokus perubahan ada di akurasi agregat,
pembatasan aksi, dan biaya query saat polling berjalan tiap 10 detik.

## Daftar temuan

| No | Temuan | Dampak | Penanganan | File utama | Tes regresi |
|---|---|---|---|---|---|
| 1 | Sesi dibatalkan lalu dimulai lagi membuat lebih dari satu baris per siswa | Statistik dan tabel peserta menghitung siswa yang sama dua kali | Agregat dan daftar peserta memakai sesi terakhir per siswa (`MAX(id)` per `exam_id`) | `MonitoringService.php` | `testSummaryAndParticipantsUseLatestSessionPerStudent` |
| 2 | Calon peserta dihitung dari join siswa tanpa filter `is_active` | Jumlah peserta dan tabel menampilkan akun nonaktif | Join `users` memakai `u.is_active = 1` di ringkasan, daftar, dan halaman global | `MonitoringService.php`, `MonitoringController.php` | suite Monitoring + tinjauan query |
| 3 | Halaman global memakai subquery correlated per siswa untuk sesi terakhir dan hitungan soal per baris | Lambat saat ribuan siswa; tiap baris mengulang subquery | `LEFT JOIN` derived table sesi terakhir dan derived table hitungan soal per ujian; filter scope lewat `EXISTS` pada kelas peserta | `MonitoringController.php` | `testTeacherScopeIncludesStudentWithoutAnySession` |
| 4 | Endpoint poll mengirim `participants` dan `pagination` yang tidak dipakai frontend | Transfer JSON tiap 10 detik membengkak | `poll()` hanya mengembalikan `metrics` dan `server_time` | `MonitoringController.php` | `testPollReturnsMetricsOnly` |
| 5 | Filter `flagged` menerima nilai apa pun | Nilai bukan 0/1 membuat filter tidak konsisten antara controller dan service | Dinormalisasi ke `0`/`1` di controller dan service | `MonitoringController.php`, `MonitoringService.php` | suite Monitoring |
| 6 | `addTime()` bisa mendorong `ends_at` melewati `closes_at` dan menganggap waktu lokal sebagai UTC | Sesi berjalan setelah jendela ujian tutup | Cek `window_open` dari `UTC_TIMESTAMP()`, `ends_at` dibatasi `LEAST(..., closes_at)` dan dihitung dari `GREATEST(ends_at, UTC_TIMESTAMP())` | `MonitoringService.php` | `testAddTimeCapsAtExamClose`, `testAddTimeRejectsClosedWindow`, `testAddTimeRouteRejectsClosedExamWindow` |
| 7 | Batas penambahan waktu di UI 180 menit, service 120 menit | Form mengirim nilai yang pasti ditolak server | `max` input disamakan ke 120 | `monitoring/index.php` | tinjauan view + `testAddTimeCapsAtExamClose` |
| 8 | Terminasi menulis `CURRENT_TIMESTAMP()` pada kolom waktu UTC | Cap waktu audit sesi bisa bergeser dari waktu server | Memakai `UTC_TIMESTAMP()` seperti aksi reset lainnya | `MonitoringService.php` | suite Monitoring |
| 9 | Reset bisa mengaktifkan sesi setelah jendela ujian tutup dan membuat `ends_at` melewati `closes_at` | Siswa masuk ke ujian yang sudah tidak sah | Guard `window_open` dan `ends_at` dibatasi `closes_at` saat reset | `MonitoringService.php` | `testResetRejectsClosedWindow` |
| 10 | Presensi bisa dicatat untuk siswa di luar kelas ujian; catatan tidak dipotong | Data absen palsu dan potensi error panjang kolom | Validasi peserta aktif pada `exam_classes`, `notes` dipotong 255 karakter dengan `mb_substr()` | `MonitoringService.php` | `testAttendanceRejectsNonParticipantAndTrimsNotes`, `testAttendanceRouteRejectsNonParticipant` |
| 11 | `session_ids` reset terpilih memakai `intval()` dan tanpa batas jumlah | `"12abc"` berubah jadi id 12; payload besar bisa membebani loop | Hanya digit positif yang diterima, unik, maksimal 200 id per aksi | `MonitoringController.php` | `testResetSelectedRejectsMalformedIds`, `testResetSelectedRejectsMoreThan200Ids` |
| 12 | Log integritas mengambil seluruh `cheat_events` | Respons detail bisa sangat besar pada sesi bermasalah | Batasi 200 event terakhir, urutan `occurred_at DESC, id DESC` | `MonitoringService.php` | `testIntegrityDetailsLimitsRecentEvents` |
| 13 | Status online di halaman global memakai ambang 90 detik dan fallback `updated_at`, service memakai 60 detik | Indikator online tidak sinkron dengan tabel/detail | Ambang disamakan ke 60 detik dan sumbernya `last_heartbeat_at` atau `started_at` | `monitoring/index.php` | tinjauan view + suite Monitoring |
| 14 | Tidak ada indeks komposit untuk agregasi sesi terakhir | Derived table `student_id`/`exam_id` menyebabkan full scan | Indeks `(student_id, id)` dan `(exam_id, student_id, id)` ditambahkan lewat migrasi, schema, dan baseline | migrasi `000071`, `schema.sql`, baseline `000010` | `php bin/console migrate:status` |
| 15 | Filter mapel pada halaman global hanya menyaring kelas, bukan sesi yang ditampilkan | Siswa bisa menampilkan judul ujian mapel lain saat filter mapel aktif | Derived table sesi terakhir ikut dibatasi scope mapel guru dan `subject_id` filter | `MonitoringController.php` | `testSubjectFilterUsesSessionFromThatSubject` |
| 16 | Checkbox reset massal muncul untuk sesi `in_progress`, padahal SQL hanya memproses `expired`/`cancelled` | Sesi sedang berjalan bisa dicentang, tetapi aksi massal hanya melaporkan 0 sesi | Checkbox hanya dirender untuk `expired`/`cancelled`, sesuai kondisi aksi massal | `monitoring/index.php` | `testBulkResetCheckboxOnlyForExpiredOrCancelledSessions` |

## 44.1 Sesi terakhir sebagai satu-satunya sumber kebenaran

`exam_sessions` sengaja menyimpan riwayat. Sesi `cancelled`/`expired` yang
dimulai ulang meninggalkan baris lama, sehingga `COUNT(*)` dan join langsung
menggandakan siswa. Kini baik ringkasan maupun daftar peserta memilih `MAX(id)`
untuk pasangan `exam_id` + `student_id`. Siswa yang belum memulai tetap muncul
dengan `session_status = null` lewat `LEFT JOIN`.

Pada halaman global, scope guru tidak lagi bergantung pada sesi. Scope diubah
menjadi `EXISTS` pada `exam_classes` yang menautkan kelas siswa ke ujian pada
mapel yang diampu guru. Akibatnya siswa yang belum memulai ujian tetap terlihat,
tetapi siswa dari kelas/mapel lain tidak ikut tampil. Derived table sesi terakhir
juga dibatasi mapel yang sama, sehingga saat filter mapel aktif yang tampil
adalah sesi ujian mapel itu, bukan sesi siswa yang kebetulan lebih baru di mapel
lain. Siswa tanpa sesi pada mapel terpilih tetap tampil dengan kolom sesi kosong.

## 44.2 Polling ringan

`show.php` hanya memakai `metrics` dan `server_time` dari `/api/monitoring/exams/{id}/poll`.
Tabel peserta dirender sekali dari halaman detail dan tidak diperbaharui oleh
poll. Endpoint kini tidak lagi menjalankan `paginateParticipants()` atau
mengirim array peserta/pagination. Filter `flagged` tetap dinormalisasi karena
dipakai halaman detail dan service.

## 44.3 Aksi pengawas dibatasi jendela ujian

`addTime()` dan `resetSession()` memeriksa `closes_at` di database menggunakan
`UTC_TIMESTAMP()`, bukan `strtotime()` lokal. Penambahan waktu dihitung dari
waktu sesi yang masih relevan (`GREATEST(ends_at, UTC_TIMESTAMP())`) lalu dibatasi
`closes_at`. Reset mempertahankan sisa waktu bila masih ada; bila habis, sesi
dibuka dengan durasi ujian tetapi tetap tidak boleh melewati `closes_at`.

Rate limit dan scope guru pada endpoint tetap seperti Fix 2/Fix 27; audit tidak
mengubah middleware maupun kontrak route.

## 44.4 Validasi presensi dan reset massal

Presensi kini menolak `student_id` yang tidak terdaftar aktif pada kelas ujian,
dan catatan dipotong sesuai panjang kolom `varchar(255)`. Reset terpilih menolak
token id berupa teks, nol, negatif, duplikat, dan lebih dari 200 id. Pesan galat
muncul lewat flash error yang sudah dipakai halaman Monitoring.

## 44.5 Indeks dan migrasi

Migrasi `2026_11_29_000071_add_monitoring_session_indexes.php` menambahkan dua
indeks komposit hanya bila belum ada:

- `idx_sessions_student_id (student_id, id)` untuk agregasi sesi terakhir global;
- `idx_sessions_exam_student_id (exam_id, student_id, id)` untuk agregasi per ujian.

Definisi yang sama juga ditambahkan ke `database/schema.sql` dan baseline
`2026_11_14_000010_baseline_platform.sql` agar instalasi baru tidak perlu
menjalankan migrasi terpisah. Kolom dan constraint lama tidak diubah.

## Verifikasi

- `php -l` lolos untuk controller, service, view, migrasi, dan dua file tes.
- `php vendor/bin/phpunit` → `OK (257 tests, 1396 assertions)`, exit code 0.
- `php bin/console migrate:status` → `STATUS: UP-TO-DATE`, 8 migrasi terapan.
- Tidak ada route lama yang dihapus; cache-buster CSS tetap `20261127q`.
- Status rilis: siap diliris, belum online. Deploy produksi masih menunggu
  kredensial hosting/DB, checklist hari-H, dan smoke test sesuai `DEPLOY.md`.
