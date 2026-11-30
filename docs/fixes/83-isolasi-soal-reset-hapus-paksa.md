# Fix 83 - Isolasi soal, reset login, reset paksa, dan hapus paksa

## Masalah

Tiga masalah muncul saat ujian berjalan:

1. Soal terlihat bocor lintas kelas. Jadwal yang melayani beberapa kelas
   memakai satu pool, dan siswa bisa menerima butir milik kelas lain. Fix 82
   menggabungkan butir identik supaya jadwal XII A dan XII B tidak berlipat,
   tetapi penggabungan itu menyimpan satu versi saja, yaitu milik kelas dengan
   `class_id` terkecil. Filter kelas naif akan menghilangkan soal bersama itu.
2. Tombol Hapus pada kartu Jadwal Ujian hanya mengarsipkan jadwal bila sudah
   ada sesi peserta. Tidak ada jalan untuk menghapus jadwal yang sedang aktif
   bila soal bocor atau ujian error.
3. Menu Monitoring memiliki reset sesi lama, tetapi belum ada aksi reset login
   yang benar-benar mengeluarkan siswa dari akunnya, dan belum ada reset paksa
   yang mengembalikan ujian serta nilai ke nol tanpa menghilangkan jadwal.

Ketiga aksi harus tetap membuat siswa mengerjakan sesuai jadwal yang sudah
ditetapkan. Tidak ada soal baru yang ditambahkan.

## Perubahan

### Isolasi soal per kelas

- `QuestionFingerprint.php` baru berisi pembuatan sidik jari butir dan pengambil
  opsi sekaligus. Logika yang sama kini dipakai `ExamController::bankPool()` dan
  `ExamService`.
- `ExamService::startOrResume()` menyaring pool saat sesi baru dibuat. Butir
  dengan `class_id = 0`, `NULL`, atau sama dengan kelas siswa langsung dipakai.
  Butir milik kelas lain tetap dipakai hanya bila sidik jarinya sama dengan
  butir aktif di kelas siswa atau folder `Umum`.
- `default_points` ikut masuk sidik jari agar poin butir identik tetap konsisten
  dengan aturan Fix 82.
- Sesi lama yang sudah memiliki jawaban tidak diubah. Perbaikan ini berlaku
  untuk sesi baru.
- `poolForStudent()` memakai `class_id` yang sudah ikut diambil dari `SELECT`,
  jadi tidak ada query per butir.

### Hapus paksa jadwal aktif

- `ExamRepository::forceDelete()` menghapus dengan urutan child-first di dalam
  transaksi dan kunci `SELECT ... FOR UPDATE` pada `exams`. Jawaban, opsi
  sesi, snapshot soal, event, foto proctor, presensi, token, kelas, dan pool
  ikut dibersihkan. Berkas foto proctor dihapus dari
  `storage/proctor/{sessionId}/`.
- `ExamController::delete()` menerima `force=1` pada route hapus yang sama.
  Aksi ini admin-only dan dicatat sebagai `exams.delete` dengan `force=true`
  serta judul jadwal.
- `exams/index.php` menampilkan tombol `Hapus Paksa` hanya untuk admin dan hanya
  bila jadwal memiliki sesi. Tombol memakai konfirmasi eksplisit yang menyebut
  jumlah sesi dan konsekuensi penghapusan permanen.
- Hapus biasa tetap memakai perilaku lama, termasuk pengarsipan bila ada riwayat.

### Reset login dan reset paksa di Monitoring

- `MonitoringService::resetLogin()` mengakhiri login siswa lintas perangkat
  dengan mengosongkan `users.last_login_at`, mengembalikan sesi ke
  `in_progress`, dan melepaskan `device_hash`. Jawaban serta nilai tidak
  diubah.
- `Auth::requireLogin()` membandingkan penanda login di session dengan
  `users.last_login_at`. Bila berbeda, siswa dikeluarkan dengan pesan 401.
  `AuthController::completeLogin()` menyimpan penanda sebelum `Auth::login()`.
- `MonitoringService::resetHard()` menghapus `answers`, `cheat_events`, dan
  `proctor_shots`, lalu menolak nilai, agregat, catatan, dan waktu submit.
  `exam_sessions` sengaja dipertahankan supaya siswa dapat masuk lagi dan
  melanjutkan sesuai jadwal. Sesi `submitted` juga boleh direset paksa.
- `MonitoringController` menyediakan aksi tunggal dan massal:
  `resetLogin()`, `resetHard()`, `resetLoginSelected()`, dan
  `resetHardSelected()`. Setiap aksi memakai CSRF, batas 200 id, pengecekan
  scope guru, dan audit tersendiri.
- Route baru ditambahkan tanpa menghapus route lama:
  `/admin/monitoring/reset-login-selected`,
  `/admin/monitoring/reset-hard-selected`,
  `/api/monitoring/sessions/{sessionId}/reset-login`, dan
  `/api/monitoring/sessions/{sessionId}/reset-hard`.
- Checkbox Monitoring kini mencakup `in_progress`, `submitted`, `expired`, dan
  `cancelled`. Bilah massal menyediakan tiga aksi: Reset Login Terpilih, Buka
  Sesi Terpilih, dan Reset Paksa Terpilih.
- Halaman Monitoring utama dan detail memiliki modalReset Login serta Reset
  Paksa dengan alasan wajib.

### Penanda localStorage dan redirect siswa

- `sessionState()` mengambil penanda reset paksa dari id terakhir
  `activity_logs` untuk `monitoring.reset_hard` pada sesi itu. Penanda ini
  stabil saat reset login dan berubah saat reset paksa, sehingga jawaban yang
  tertahan di localStorage selamat dari reset login tetapi dibuang setelah
  reset paksa. Tidak ada kolom atau migrasi baru.
- `exam.php` memakai penanda itu sebagai namespace localStorage dan menyimpan
  indeks butir terakhir. Setelah reset login dan login ulang, siswa kembali ke
  butir terakhir yang dibuka.
- Semua respons 401 pada state, answer, dan finish sekarang mengalihkan siswa
  ke `/login?next=/student/exam/{sessionId}`.

## Alasan keputusan

- Sidik jari dipakai bersama supaya aturan gabungan Fix 82 tidak bertentangan
  dengan isolasi kelas Fix 83.
- Sesi lama tidak disentuh demi integritas jawaban dan riwayat nilai.
- Hapus paksa sengaja memakai route lama dengan penanda `force=1`, jadi tidak
  ada route baru yang perlu diingat admin.
- Reset login mempertahankan jawaban, sedangkan reset paksa menghapusnya. Keduanya
  mengembalikan sesi ke `in_progress` agar jadwal tetap menjadi satu-satunya
  sumber akses ujian.
- Penanda reset memakai `activity_logs`, bukan `updated_at`, karena heartbeat
  mengubah `updated_at` setiap beberapa detik.
- Tidak ada penambahan soal, kolom, migrasi, CSS, JS, atau cache-buster. Nilai
  `app.css?v=20261130d` dan `app.js?v=20261129a` tetap dipakai.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` pada 16 berkas yang diubah | PASS |
| `php vendor/bin/phpunit` | PASS, `OK (333 tests, 1932 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| `git diff --check` | PASS, hanya peringatan konversi LF ke CRLF |

Tes baru dan pembaruan:

- `StudentExamEngineTest::testPoolKeepsOnlyStudentClassQuestionsButAllowsIdenticalSharedQuestion`
  membuktikan siswa kelas B menerima butir bersama hasil gabungan Fix 82 dan
  menolak butir khusus kelas A.
- `ExamWebRoutesTest::testForceDeleteRemovesActiveExamWithSessionsAndAnswers`
  membuktikan hapus paksa menghilangkan jadwal aktif beserta sesi dan jawaban.
- `ExamWebRoutesTest::testForceDeleteIsAdminOnly` membuktikan guru ditolak.
- `MonitoringWebRoutesTest` menguji reset login yang mempertahankan jawaban dan
  memaksa logout, reset paksa yang mengosongkan jawaban serta nilai tetapi
  mempertahankan sesi, penanda reset paksa yang hanya berubah saat reset paksa,
  aksi massal, dan checkbox untuk empat status sesi.

## Verifikasi produksi

- Deploy via FTP 13 berkas runtime. Hash SHA-256 lokal sama dengan produksi:
  - `app/Services/QuestionFingerprint.php`
    `C8FB4CD7CB42F62799C7118C0376953F004D4486FC77C8D4377E56700AF10084`
  - `app/Services/ExamService.php`
    `0BF4FB35B371133A957A442E743F5050FA4E01B98F4209C2CA5B3D4A2C340FC0`
  - `app/Services/MonitoringService.php`
    `4BD7380556D789CDE02CB537780AE3CDCF3447213CD301C0E7734D3DD613D950`
  - `app/Controllers/Admin/ExamController.php`
    `D46424F2B94401B95EB5E9A63E2DA67E3E227C5F2E1D8322E6F3410441A65583`
  - `app/Controllers/Admin/MonitoringController.php`
    `E42FFC9D7EEF21324B32E8B9DD0E9912B75C7531100BEFA447611794FB4516F3`
  - `app/Controllers/AuthController.php`
    `044F243A14E93166F2A44307F5B6C8AB22F4DF64C66EE1B9D4E2D56CC9D71FEE`
  - `app/Core/Auth.php`
    `C132153F05D9DE01BAAFE383E00DE600AF95689C1679A03AFCC1CB1A20CA8724`
  - `app/Repositories/ExamRepository.php`
    `350C065A11E8CE397C3317F55F2BB631D865435B8D190C168370DE0CF7D239D3`
  - `routes/web.php`
    `729E955F8AD145921A428F234561CF44BBB044BA640CF8E466D891A71F6C16EC`
  - `app/Views/admin/exams/index.php`
    `B3E406D963C35C689FDCB1F67ADEAEC392F07B716CF23602443627338A30FEA4`
  - `app/Views/admin/monitoring/index.php`
    `2A74A191905CBB0498578A8E5374450E3D1A503639C4690E3DC53583C6364E5E`
  - `app/Views/admin/monitoring/show.php`
    `B2C64A21DC5BFF986EFDBA7E9B64D8CC4E2FD155439308E5ABCAF263C3293BF8`
  - `app/Views/student/exam.php`
    `FD58F7DE0BBA5DF4921AF75959D138592E8D0EC84ACA4E84C6305847328265A0`
- `/health` sebelum deploy `200` pada `2026-11-30T11:46:50+07:00`, sesudah
  deploy `200` pada `2026-11-30T11:47:21+07:00`, dan akhir `200` pada
  `2026-11-30T11:54:46+07:00`.
- Chrome headless produksi selesai pada `2026-11-30T11:54 WIB` dengan
  `ALL_PASS=true`:
  - login admin berhasil;
  - jadwal uji PJOK dibuat untuk XII A dan XII B, pool awal 45 butir, token
    8 karakter tampil di flash dan kartu;
  - probe menambah dua butir unik uji dan 45 salinan kelas 4 supaya kondisi
    produksi yang identik dapat diuji, tanpa mengubah jadwal user;
  - publish jadwal berhasil;
  - siswa kelas 4 memulai ujian dan menerima butir bersama 45 butir, butir unik
    kelas 4, dan tidak menerima butir unik kelas 3;
  - siswa kelas 3 memulai ujian dan menerima butir bersama 45 butir, butir unik
    kelas 3, dan tidak menerima butir unik kelas 4;
  - kartu jadwal menampilkan tombol `Hapus Paksa` setelah ada sesi;
  - halaman Monitoring menampilkan tombol `Reset login` dan `Reset paksa`;
  - reset login mengeluarkan siswa, `last_login_at` menjadi null, `device_hash`
    terlepas, jawaban dan nilai 80 tetap tersimpan, penanda reset paksa tidak
    berubah;
  - reset paksa mengosongkan jawaban, `answered_count`, dan nilai, status tetap
    `in_progress`, penanda reset paksa berubah;
  - bulk reset login pada sesi lain berhasil;
  - hapus paksa menghapus jadwal beserta sesi secara permanen;
  - dua berkas probe dihapus dari FTP dan kini mengembalikan `404`;
  - tanpa error console aplikasi dan tanpa respons 4xx atau 5xx.
- Peringatan `ViewTransition opt-in disabled` dari navigasi otomatis CDP
  sudah dikenal sejak Fix 74 dan tidak dihitung sebagai error aplikasi.
- Jadwal produksi milik user tidak diubah. Jadwal uji, siswa uji, butir uji,
  dan salinan uji dibersihkan setelah smoke.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS, teks baru memakai titik dan koma |
| R-03, tidak ada overflow atau perubahan area sentuh | PASS, kontrol baru memakai kelas dan tata letak yang sudah ada |
| R-17, tidak ada angka hiasan | PASS, angka 45, 46, 47, dan 80 berasal dari data uji nyata |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS, CSS dan JS tidak diubah |
| R-24, tidak ada tautan navigasi baru | PASS, route lama tetap dipertahankan |
| R-25, kontras tidak berubah | PASS, memakai `btn-danger` dan `alert-danger` yang sudah ada |
| R-26, semua kontrol punya perilaku nyata | PASS, checkbox, modal, dan tiga tombol massal memanggil endpoint nyata |
| R-27, empty state tidak berubah | PASS |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus tidak berubah | PASS, kontrol memakai button dan textarea standar |
| R-33, tidak ada patch skrip eksternal | PASS, perubahan langsung di sumber |
| R-34, tidak ada theme toggle baru | PASS |
| R-35, aplikasi dijalankan dan alur diklik | PASS, smoke Chrome mencakup create, publish, dua sesi siswa, reset login, reset paksa, bulk, dan hapus paksa |
| R-36, tidak ada klaim performa atau keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, halaman Monitoring dan kartu jadwal tetap memakai gaya lama |
| R-38, konten memakai data nyata | PASS, status, jumlah butir, dan nilai berasal dari produksi |
| R-39, tidak ada markup kontrol baru tanpa fungsi | PASS, setiap tombol dan checkbox terhubung ke aksi |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan tidak berubah | PASS |
| R-04, ikon baru memakai set SVG yang sudah ada | PASS |
| R-05/R-14/R-20/R-29/R-31, komposisi dan identitas sesuai isi | PASS, label aksi menjelaskan konsekuensi reset dan hapus |
| R-06/R-08/R-09/R-10/R-11/R-13/R-15/R-16/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS |

**Delivery Gate: PASS.**
