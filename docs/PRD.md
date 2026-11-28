# Product Requirements Document (PRD)

## Ujiantadz v2 — Sistem Computer-Based Test Sekolah

| Dokumen | Nilai |
|---|---|
| Produk | Ujiantadz v2 |
| Jenis | Product Requirements Document |
| Versi dokumen | 1.0 |
| Status | Draft untuk validasi dan baseline pengembangan |
| Platform | Web responsif, PHP 8.2+, MySQL/MariaDB |
| Pengguna utama | Admin sekolah, guru, siswa |
| Konteks implementasi | SMA Terpadu Al-Mu'min; identitas sekolah dapat dikonfigurasi |

---

## 1. Ringkasan produk

Ujiantadz v2 adalah aplikasi Computer-Based Test (CBT) berbasis web untuk membantu sekolah mengelola proses ujian dari persiapan sampai pelaporan. Sistem menyediakan pengelolaan data akademik, bank soal, jadwal dan token ujian, pelaksanaan ujian oleh siswa, pemantauan sesi, pencatatan kehadiran, penilaian, analisis hasil, serta ekspor laporan.

Produk dibangun dengan PHP 8.2+ dan MySQL/MariaDB menggunakan pola MVC, service layer, PDO, serta Composer. Antarmuka mengikuti visual referensi yang diberikan: admin dashboard terang, sidebar hijau, konten putih/abu netral, tabel lapang, kartu statistik, modal yang fokus, dan portal siswa yang sederhana.

**Prinsip produk:**

1. Data dan keputusan penting ujian ditentukan serta divalidasi di server.
2. Siswa memperoleh antarmuka ujian yang fokus, mudah dipahami, dan tidak membingungkan.
3. Guru dan admin dapat mengelola ribuan data melalui pencarian, filter, pagination, dan import massal.
4. Setiap aksi penting dapat ditelusuri melalui log yang proporsional.
5. Indikator browser terkait fokus ujian digunakan sebagai bahan pengawasan, bukan bukti otomatis bahwa siswa melakukan kecurangan.

## 2. Latar belakang dan masalah

Pengelolaan ujian secara manual atau dengan berbagai aplikasi yang terpisah menimbulkan beberapa kendala:

- Data siswa, kelas, mata pelajaran, dan ujian berpotensi tersebar di banyak file.
- Pembuatan soal dan penyalinan soal antarujian memerlukan pekerjaan berulang.
- Distribusi token, pemeriksaan kehadiran, dan pemantauan peserta membutuhkan koordinasi manual.
- Jawaban dan hasil ujian perlu direkap kembali sebelum dapat dianalisis.
- Pengawas membutuhkan gambaran status peserta secara cepat ketika ujian berlangsung.
- Sekolah membutuhkan jejak audit agar perubahan jadwal, token, dan data ujian dapat ditelusuri.

Ujiantadz v2 menyatukan alur tersebut dalam satu sistem dengan pembatasan hak akses sesuai peran.

## 3. Tujuan dan indikator keberhasilan

### 3.1 Tujuan

- Menyediakan sumber data tunggal untuk data akademik dan penyelenggaraan ujian.
- Mempercepat pembuatan ujian melalui penggunaan ulang bank soal dan import Excel.
- Menjaga konsistensi waktu ujian melalui timestamp server.
- Mengurangi kehilangan jawaban melalui autosave dan mekanisme pemulihan sesi.
- Membantu pengawas memantau kehadiran, status sesi, dan kejadian browser.
- Menghasilkan rekap nilai dan laporan PDF yang dapat dipertanggungjawabkan.

### 3.2 KPI produk awal

Target berikut adalah **sasaran penerimaan awal** dan harus diverifikasi melalui pengujian pada server sekolah, bukan dianggap sebagai kapasitas yang otomatis tercapai.

| KPI | Target awal | Cara verifikasi |
|---|---:|---|
| Kelengkapan import siswa | 100% baris valid masuk atau ditampilkan sebagai gagal dengan alasan | Uji import file representatif |
| Konsistensi timer | Waktu tersisa berasal dari `ends_at` server | Uji refresh, tab kembali, dan jam perangkat yang diubah |
| Autosave jawaban | Jawaban terkonfirmasi tersimpan dan dapat dimuat kembali | Uji jaringan normal dan refresh halaman |
| Integritas sesi | Maksimal satu sesi aktif per siswa per ujian | Uji request bersamaan dan login ganda |
| Otorisasi | Tidak ada akses lintas peran tanpa izin | Pengujian negatif seluruh endpoint privat |
| Pelaporan | Rekap PDF cocok dengan data hasil di database | Uji rekonsiliasi hasil |
| Kinerja data master | Pagination dan filter berjalan tanpa memuat seluruh data | Uji dataset 10.000 siswa dan 100.000 soal sebagai benchmark awal |
| Kesiapan beban ujian | Target kapasitas serentak ditetapkan setelah load test | Load test pada infrastruktur target sekolah |

## 4. Pengguna, peran, dan hak akses

### 4.1 Peran

| Peran | Tujuan penggunaan | Hak akses utama |
|---|---|---|
| Admin | Mengelola operasional aplikasi dan ujian sekolah | Pengaturan sistem, akun, data master, bank soal, ujian, token, monitoring, absensi, laporan, audit log |
| Guru | Menyiapkan dan mengevaluasi ujian sesuai penugasan | Mengelola soal/mapel yang ditugaskan, membuat ujian, melihat monitoring dan hasil kelas yang menjadi tanggung jawabnya |
| Siswa | Mengikuti ujian yang ditugaskan | Melihat jadwal, melakukan check-in, memasukkan token, mengerjakan ujian, melihat hasil sesuai kebijakan ujian |

Hak akses harus diperiksa di server pada setiap route dan setiap objek yang diminta. Menyembunyikan menu di frontend bukan mekanisme otorisasi.

### 4.2 Batas data

- Guru hanya dapat mengelola data dan hasil sesuai penugasan/otorisasi.
- Siswa hanya dapat membaca ujian, sesi, soal, dan jawabannya sendiri.
- Kunci jawaban, nilai benar per butir, dan pembahasan tidak dikirim selama ujian berlangsung.
- Admin dengan kewenangan khusus dapat mengakses data lintas kelas; aksi sensitif dicatat pada audit log.

## 5. Ruang lingkup produk

### 5.1 MVP — wajib untuk rilis operasional awal

**A. Autentikasi dan otorisasi**

- Login dan logout untuk admin, guru, dan siswa.
- Penyimpanan password dengan `password_hash()` dan verifikasi `password_verify()`.
- Session regeneration setelah login.
- Middleware autentikasi, role-based access control (RBAC), dan CSRF pada seluruh request mutasi.
- Status akun aktif/nonaktif dan pencatatan login terakhir.

**B. Data master**

- Manajemen admin/guru/siswa.
- Manajemen jurusan/program, kelas, tahun ajaran, dan mata pelajaran.
- Import siswa dari Excel dengan validasi, preview, ringkasan konflik, dan hasil per baris.
- Pencarian, filter, pagination, dan aksi massal yang aman.
- Validasi NIS/NISN/username unik sesuai kebijakan sekolah.

**C. Bank soal**

- CRUD soal berdasarkan mata pelajaran dan pembuat.
- Tipe soal MVP: pilihan ganda satu jawaban benar dan esai.
- Dukungan gambar pada soal/opsi melalui upload yang divalidasi.
- Bobot nilai, tingkat kesulitan, status aktif, serta pembahasan.
- Import soal Excel menggunakan template resmi dan preview sebelum commit.
- Validasi kunci jawaban dan jumlah opsi.
- Penghapusan lunak/nonaktifkan soal yang telah digunakan; hindari menghapus data yang menjadi referensi hasil ujian.

**D. Manajemen ujian**

- Membuat ujian dengan mapel, judul, instruksi, durasi, jendela aktif, kelas peserta, dan kumpulan soal.
- Mengatur jumlah soal, randomisasi urutan soal, dan randomisasi pilihan jawaban.
- Menerbitkan, mencabut, dan membatasi penggunaan token.
- Mengatur kapan nilai dan pembahasan dapat dilihat siswa.
- Status ujian: draft, published, archived.
- Mencegah ujian dipublikasikan jika konfigurasi tidak valid.

**E. Portal siswa dan sesi ujian**

- Dashboard daftar ujian yang tersedia dan statusnya.
- Check-in/absensi ujian.
- Masuk ujian menggunakan token yang valid.
- Snapshot soal dan opsi per sesi agar urutan tetap sama saat halaman dimuat ulang.
- Timer berdasarkan waktu server (`started_at` dan `ends_at`).
- Autosave jawaban dan indikator status penyimpanan.
- Navigasi nomor soal, penanda soal, dan ringkasan jawaban.
- Submit manual dengan konfirmasi serta submit otomatis ketika waktu habis.
- Resume sesi yang masih sah setelah refresh atau gangguan koneksi.

**F. Monitoring dan integritas ujian**

- Daftar peserta per ujian dengan status belum mulai, sedang mengerjakan, selesai, waktu habis, atau dibatalkan.
- Ringkasan kehadiran, jumlah jawaban tersimpan, sisa waktu, dan jumlah indikator kejadian browser.
- Pencatatan `visibilitychange`, keluar fullscreen, kehilangan fokus jendela, serta percobaan copy/paste/context menu jika diaktifkan.
- Penandaan sesi untuk ditinjau berdasarkan ambang kebijakan, tanpa memberikan vonis otomatis.
- Detail kronologi kejadian per peserta.
- Tindakan pengawas yang berizin: catatan, tandai untuk review, atau batalkan sesi sesuai SOP.

**G. Penilaian dan laporan**

- Penilaian otomatis untuk pilihan ganda.
- Penilaian manual esai oleh guru.
- Nilai, jumlah benar, jumlah dijawab, nilai maksimum, dan status penilaian.
- Rekap individu, per kelas, per mapel, dan per ujian.
- Analisis butir dasar: jumlah benar/salah/kosong dan persentase benar.
- Ekspor laporan PDF.
- Pembahasan ditampilkan hanya jika pengaturan ujian mengizinkan.

**H. Pengaturan sistem**

- Nama sekolah, nama aplikasi, logo, favicon, warna tema.
- Zona waktu tampilan sekolah.
- Mode maintenance dengan pesan informasi.
- Pengaturan identitas dan format laporan.

### 5.2 Fitur lanjutan setelah MVP

- PG kompleks, benar/salah, menjodohkan, dan isian singkat.
- Paket soal adaptif atau beberapa paket setara.
- Analisis butir lanjutan, tingkat kesukaran, daya pembeda, dan reliabilitas.
- Integrasi SSO atau sinkronisasi data dari sistem sekolah lain.
- PWA/offline queue untuk autosave terbatas jika kebutuhan dan risiko sudah dianalisis.
- Notifikasi terjadwal dan antrean pekerjaan untuk laporan berukuran besar.
- Multi-sekolah/tenant apabila dibutuhkan.

## 6. Alur bisnis utama

### 6.1 Persiapan ujian oleh admin/guru

1. Admin memastikan data tahun ajaran, kelas, siswa, guru, dan mapel sudah benar.
2. Guru membuat atau memilih soal dari bank soal.
3. Guru membuat ujian, memilih kelas, durasi, waktu buka/tutup, dan kebijakan hasil.
4. Sistem memvalidasi jumlah soal, bobot, opsi, kunci jawaban, jadwal, dan hak akses.
5. Guru/admin memublikasikan ujian dan menerbitkan token.
6. Token asli hanya ditampilkan saat diterbitkan; database menyimpan hash token.

### 6.2 Pelaksanaan ujian oleh siswa

1. Siswa login dan membuka dashboard.
2. Siswa memilih ujian yang tersedia dan melakukan check-in.
3. Siswa memasukkan token.
4. Server memverifikasi identitas, kelas, jadwal, status ujian, token, batas penggunaan, dan sesi yang sudah ada.
5. Server membuat sesi dan snapshot soal/opsi dalam transaksi database.
6. Browser menampilkan soal dan timer berdasarkan sisa waktu dari server.
7. Jawaban disimpan melalui endpoint dengan validasi kepemilikan sesi.
8. Siswa menyelesaikan ujian atau server mengakhiri sesi saat tenggat tercapai.
9. Server menilai soal objektif dan menyimpan hasil.

### 6.3 Monitoring dan tindak lanjut

1. Pengawas membuka monitoring ujian.
2. Sistem menampilkan status peserta dan kejadian browser yang diterima server.
3. Pengawas dapat membuka detail kronologi, memberi catatan, dan menandai sesi untuk review.
4. Guru memeriksa jawaban esai jika ada.
5. Admin/guru menerbitkan hasil sesuai izin.
6. Laporan diunduh sebagai PDF dan dapat diarsipkan.

## 7. Aturan bisnis kritis

| ID | Aturan |
|---|---|
| BR-001 | Satu siswa hanya memiliki satu sesi ujian untuk satu ujian. Gunakan unique constraint `(exam_id, student_id)` dan transaksi untuk mencegah race condition. |
| BR-002 | Sesi yang masih `in_progress` dapat dilanjutkan oleh pemilik sesi selama belum melewati `ends_at`. |
| BR-003 | Waktu selesai dihitung server. Jam perangkat siswa tidak boleh menjadi sumber kebenaran timer. |
| BR-004 | Sesi dan snapshot soal/opsi dibuat dalam satu transaksi. |
| BR-005 | Urutan soal dan opsi tidak berubah ketika sesi di-resume. |
| BR-006 | Kunci jawaban tidak dikirim pada payload ujian siswa. |
| BR-007 | Token disimpan dalam bentuk hash dan tidak dicatat dalam log. |
| BR-008 | Jawaban hanya dapat diubah selama sesi berstatus `in_progress` dan waktu server belum habis. |
| BR-009 | Submit bersifat idempotent: request berulang tidak boleh menggandakan penilaian atau merusak hasil. |
| BR-010 | Siswa hanya dapat mengakses sesi miliknya sendiri. |
| BR-011 | Perubahan bank soal setelah sesi dimulai tidak mengubah snapshot sesi tersebut. |
| BR-012 | Indikator browser tidak boleh otomatis dianggap sebagai bukti pelanggaran akademik. |
| BR-013 | Nilai dan pembahasan ditampilkan berdasarkan konfigurasi ujian dan status publikasi hasil. |
| BR-014 | File unggahan tidak boleh dieksekusi sebagai script dan tidak boleh diakses langsung tanpa otorisasi bila bersifat privat. |
| BR-015 | Semua aksi sensitif admin/guru dicatat secukupnya dalam activity log. |

## 8. Kebutuhan fungsional dan kriteria penerimaan

### 8.1 Autentikasi

- **FR-AUTH-01:** Pengguna dapat login dengan kredensial yang valid.
  - AC: password salah menghasilkan pesan generik; tidak membocorkan apakah username terdaftar.
- **FR-AUTH-02:** Sistem mengatur akses berdasarkan role.
  - AC: akses langsung ke URL terlarang menghasilkan HTTP 403 atau redirect yang sesuai.
- **FR-AUTH-03:** Pengguna dapat logout.
  - AC: session server diinvalidasi dan halaman privat tidak dapat dibuka kembali tanpa login.

### 8.2 Data master

- **FR-DATA-01:** Admin dapat membuat, membaca, memperbarui, menonaktifkan, mencari, dan memfilter data.
  - AC: validasi unik berjalan di server; daftar memakai pagination.
- **FR-DATA-02:** Admin dapat mengimpor siswa dari Excel.
  - AC: sistem menampilkan preview, baris valid, baris gagal, dan alasan gagal sebelum commit.
- **FR-DATA-03:** Import dapat dijalankan ulang secara aman.
  - AC: duplikasi username/NISN ditangani sesuai strategi yang dipilih (skip/update/error), tidak menggandakan akun secara diam-diam.

### 8.3 Bank soal

- **FR-Q-01:** Guru dapat membuat soal pilihan ganda dan esai.
  - AC: soal pilihan ganda harus memiliki minimal dua opsi dan tepat satu opsi benar pada MVP.
- **FR-Q-02:** Guru dapat mengunggah gambar.
  - AC: tipe konten, ekstensi, dimensi, dan ukuran divalidasi; nama file disimpan secara acak.
- **FR-Q-03:** Guru dapat mengimpor soal Excel.
  - AC: template, preview, validasi mapel, tipe soal, bobot, opsi, dan kunci tersedia.

### 8.4 Ujian

- **FR-EX-01:** Guru dapat membuat ujian dan menugaskan kelas.
  - AC: ujian tidak dapat dipublikasikan jika jadwal tidak valid atau bank soal kosong.
- **FR-EX-02:** Admin/guru dapat menerbitkan token.
  - AC: token dapat dicabut; penggunaan dan masa berlaku diperiksa di server.
- **FR-EX-03:** Sistem mengacak soal/opsi sesuai konfigurasi.
  - AC: hasil randomisasi disimpan dalam tabel snapshot dan tetap sama setelah reload.

### 8.5 Pelaksanaan ujian

- **FR-RUN-01:** Siswa dapat memulai ujian menggunakan token yang sah.
  - AC: server memvalidasi akun, kelas, jadwal, token, dan sesi eksisting.
- **FR-RUN-02:** Timer menampilkan sisa waktu server.
  - AC: reload tidak mengulang durasi; sesi otomatis berakhir ketika batas waktu terlewati.
- **FR-RUN-03:** Jawaban tersimpan otomatis.
  - AC: UI menunjukkan status menyimpan/tersimpan/gagal; jawaban tersimpan dapat dipulihkan setelah refresh.
- **FR-RUN-04:** Siswa dapat mengakhiri ujian.
  - AC: sistem menampilkan ringkasan jumlah dijawab dan belum dijawab sebelum submit.

### 8.6 Monitoring dan laporan

- **FR-MON-01:** Pengawas melihat status sesi peserta.
  - AC: status diperoleh dari data server dan waktu heartbeat terakhir, bukan hanya status animasi frontend.
- **FR-MON-02:** Sistem merekam indikator browser.
  - AC: setiap event memiliki sesi, tipe, waktu, sumber, dan metadata terbatas.
- **FR-REP-01:** Guru/admin dapat melihat hasil.
  - AC: nilai dihitung dari snapshot dan aturan penilaian yang berlaku.
- **FR-REP-02:** Sistem dapat mengekspor PDF.
  - AC: total peserta, nilai, dan statistik pada PDF cocok dengan query laporan.

## 9. Kebutuhan nonfungsional

### 9.1 Kinerja dan skala

- Semua daftar besar memakai pagination server-side dan indeks database yang relevan.
- Endpoint ujian meminimalkan payload dan query berulang.
- Dashboard menggunakan agregasi yang efisien; cache dapat ditambahkan bila diperlukan.
- Target jumlah peserta serentak ditentukan melalui load test pada spesifikasi server, database, jaringan sekolah, dan perangkat klien sebenarnya.
- Sistem harus tetap konsisten ketika dua request jawaban atau start session tiba hampir bersamaan.

### 9.2 Keamanan

- HTTPS wajib pada deployment produksi.
- Prepared statements untuk seluruh query dinamis.
- CSRF token untuk request mutasi berbasis session.
- Cookie session `HttpOnly`, `Secure` (HTTPS), dan `SameSite` yang sesuai.
- Rate limiting pada login, validasi token, dan endpoint event.
- Validasi ownership pada setiap request sesi/jawaban.
- Kunci jawaban, token asli, secret, serta password tidak pernah masuk log.
- Upload memakai allowlist MIME/ekstensi, batas ukuran, nama acak, dan penyimpanan non-public.
- Audit dependency Composer dan update patch keamanan.

### 9.3 Reliabilitas

- Gunakan transaksi untuk start session, snapshot, token usage, dan finalisasi ujian.
- Autosave memberikan konfirmasi server; jangan menganggap jawaban tersimpan hanya karena state lokal berubah.
- Kegagalan jaringan ditampilkan jelas dan dapat dicoba ulang secara aman.
- Backup database dan file penting dijadwalkan serta diuji pemulihannya.
- Sistem memiliki log error aplikasi dan pemantauan kapasitas storage.

### 9.4 Kompatibilitas dan aksesibilitas

- Mendukung Chrome/Edge versi stabil yang digunakan sekolah; browser lain diuji sebelum dinyatakan didukung.
- Tampilan responsif pada desktop, Chromebook, tablet, dan ponsel.
- Navigasi keyboard, label form, focus state, kontras, dan pesan validasi harus jelas.
- Ukuran tombol sentuh memadai dan tidak bergantung pada hover.

### 9.5 Privasi

- Mengumpulkan data yang diperlukan untuk akun, ujian, keamanan, dan audit.
- Tidak merekam layar, audio, kamera, atau aktivitas pribadi perangkat sebagai fitur default.
- Tetapkan kebijakan retensi untuk event browser, log, jawaban, dan laporan.
- Berikan penjelasan kepada siswa tentang indikator browser yang dicatat dan tujuan pencatatannya.

## 10. Kebutuhan data dan entitas inti

Entitas inti yang menjadi baseline skema awal:

- `users`, `students`, `teachers`
- `majors`, `classes`, `subjects`
- `exams`, `exam_classes`, `exam_question_pool`
- `questions`, `question_options`
- `exam_tokens`, `exam_sessions`
- `exam_session_questions`, `exam_session_options`, `answers`
- `cheat_events`, `attendance`, `activity_logs`
- `school_settings`

DDL implementasi awal berada pada `database/schema.sql`. Perluasan tipe soal, versi soal, import batch, dan workflow penilaian esai dapat menambah tabel atau kolom melalui migration terkontrol.

## 11. Integrasi dan dependensi

| Integrasi | Tujuan | Catatan |
|---|---|---|
| PhpSpreadsheet | Import `.xlsx`/`.csv` | Validasi file dan preview sebelum menyimpan |
| Dompdf | Ekspor laporan PDF | Laporan besar dapat diproses melalui job/queue pada fase lanjutan |
| Tailwind CSS | UI konsisten dan responsif | Pada production gunakan build asset, bukan Play CDN |
| MySQL/MariaDB | Persistensi utama | InnoDB, utf8mb4, foreign key, backup |
| Composer | Dependency management dan autoload PSR-4 | Lock file wajib disimpan di version control |

## 12. Asumsi, batasan, dan risiko

### Asumsi

- Sekolah menyediakan data siswa, guru, kelas, mapel, dan tahun ajaran dalam format yang dapat dipetakan.
- Sekolah menyediakan jaringan lokal/internet dan perangkat yang memadai saat pelaksanaan.
- Admin bertanggung jawab atas akun, token, dan konfigurasi ujian.
- Guru bertanggung jawab atas kualitas soal, kunci, bobot, dan penilaian esai.

### Batasan

- Browser biasa tidak dapat mencegah siswa menggunakan perangkat kedua atau menjamin fullscreen tetap aktif.
- Deteksi pindah tab/minimize dapat menghasilkan false positive dan tidak selalu tersedia pada semua kondisi browser/perangkat.
- Kualitas pengalaman ujian dipengaruhi jaringan, kapasitas server, dan kondisi perangkat.
- Fitur tipe soal di luar pilihan ganda satu jawaban dan esai memerlukan desain penilaian serta skema data lanjutan.

### Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Jaringan terputus | Jawaban terlambat tersimpan | Autosave, retry idempotent, status koneksi, resume |
| Lonjakan peserta serentak | Respons melambat | Load test, indeks, connection tuning, jadwal ujian dan kapasitas server |
| Token tersebar | Akses tidak sah | Hash token, batas penggunaan, expiry, revoke, audit |
| Salah import | Data rusak/duplikat | Preview, validasi, transaksi, laporan error |
| Kunci jawaban bocor | Integritas ujian terganggu | Tidak mengirim kunci ke browser, pemisahan query siswa/admin |
| False positive event browser | Siswa dituduh tanpa dasar | Review manusia, SOP, catatan klarifikasi, tidak ada sanksi otomatis |
| Backup tidak dapat dipulihkan | Kehilangan data | Simulasi restore berkala dan verifikasi checksum |

## 13. Rencana rilis

| Tahap | Cakupan | Kriteria keluar |
|---|---|---|
| Stage 0 — Foundation | Setup Composer, MVC, config, koneksi DB, migrasi, auth, RBAC, CSRF | Login aman dan tes akses role lulus |
| Stage 1 — Master Data | CRUD jurusan, kelas, siswa, guru, mapel; import siswa | Dataset uji berhasil diimpor dan diverifikasi |
| Stage 2 — Question Bank | CRUD soal, gambar, import Excel, preview | Validasi soal dan import lulus |
| Stage 3 — Exam Management | Jadwal, kelas sasaran, pool soal, token, publikasi | Ujian valid dapat dipublikasikan |
| Stage 4 — Student Exam | Start/resume, snapshot, timer, autosave, submit | Uji reload, timeout, concurrency, dan retry lulus |
| Stage 5 — Monitoring & Reports | Monitoring, event log, absensi, scoring, PDF | Rekonsiliasi nilai dan audit lulus |
| Stage 6 — Hardening | Load test, backup/restore, pentest, SOP, UAT | Persetujuan go-live oleh sekolah |

## 14. Definition of Done

Sebuah fitur dinyatakan selesai apabila:

- alur normal dan alur gagal sudah diuji;
- autentikasi, otorisasi, validasi, dan CSRF diterapkan sesuai kebutuhan;
- pesan loading, kosong, sukses, gagal, dan konfirmasi tersedia;
- query besar memakai pagination dan indeks yang tepat;
- data sensitif tidak bocor ke browser atau log;
- dokumentasi penggunaan dan pengujian diperbarui;
- perubahan skema disertai migration dan strategi rollback;
- hasil uji diterima oleh perwakilan admin/guru sekolah.

## 15. Keputusan yang masih perlu divalidasi sekolah

1. Kapasitas peserta serentak yang akan dijadikan target resmi setelah inventarisasi server dan jaringan.
2. Format penilaian, bobot, pembulatan, remedial, dan kebijakan nilai esai.
3. Kebijakan kapan hasil dan pembahasan dapat dilihat siswa.
4. Format data import siswa dan soal final yang dipakai sekolah.
5. Retensi data sesi, event browser, dan arsip hasil ujian.
6. SOP penanganan gangguan jaringan, sesi ganda, token bocor, dan klarifikasi indikator browser.
