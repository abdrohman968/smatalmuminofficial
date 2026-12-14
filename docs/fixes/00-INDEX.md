# Catatan Perbaikan Fase 0 — Bugfix Kritikal

Tanggal: 16-30 November 2026
Status: Selesai, seluruh suite pengujian lulus (447 tests, 2456 assertions).

Indeks ini adalah satu-satunya daftar fix. Catatan per-fix sudah dikonsolidasikan
ke [ARSIP-FIX.md](ARSIP-FIX.md); invariant yang masih mengikat ada di
[ATURAN-TETAP.md](ATURAN-TETAP.md). Dokumen instruksi `P2.2.md` sudah diarsipkan
dan aturannya dipertahankan di Fix 90, Fix 91, dan `DEPLOY.md`.

Fase 0 berisi perbaikan bug fungsional nyata dan celah otorisasi yang ditemukan
pada audit penuh platform (website sekolah + PPDB/SPMB + CBT). Detail tiap
perbaikan kini tersimpan ringkas di `ARSIP-FIX.md`, bukan lagi satu file per fix.

## Daftar Perbaikan

| # | Arsip | Ringkasan | Lokasi utama |
|---|---|---|---|
| 1 | [1](ARSIP-FIX.md#fix-1) | Route `/media/question/{filename}` gagal 500 (signature mismatch) → gambar soal tidak tampil di ujian siswa | `QuestionMediaController.php` |
| 2 | [2](ARSIP-FIX.md#fix-2) | Bug `$user` undefined + bypass `TeacherScope` pada 8 endpoint monitoring (reset, integritas, kamera, addTime, terminate, attendance) | `MonitoringController.php` |
| 3 | [3](ARSIP-FIX.md#fix-3) | Guru bisa menghitung ulang nilai sesi ujian mapel lain | `ReportController.php` |
| 4 | [4](ARSIP-FIX.md#fix-4) | Guru bisa melihat/menerbitkan/memutar/mencabut token ujian guru lain (termasuk plaintext token) | `ExamController.php` |
| 5 | [5](ARSIP-FIX.md#fix-5) | Route legacy `AdminController::issueToken` membayangi route asli halaman token → form terbitkan token salah sasaran | `routes/web.php`, `AdminController.php` |
| 6 | [6](ARSIP-FIX.md#fix-6) | `MediaService::copyImage()` selalu gagal → duplikat soal berbagi file gambar | `MediaService.php` |
| 7 | [7](ARSIP-FIX.md#fix-7) | Edit soal menghapus file gambar yang masih dipakai sesi ujian berjalan | `QuestionController.php` |
| 8 | [8](ARSIP-FIX.md#fix-8) | Fallback `APP_KEY` hardcoded → gagal keras di produksi | `Crypto.php`, `.env.example` |
| 9 | [9](ARSIP-FIX.md#fix-9) | Hapus dead code (`LandingController`, `landing.php`, `exam.js`) dan `cookie*.txt` berisi session ID live | beberapa file |
| 10 | [10](ARSIP-FIX.md#fix-10) | Eyebrow "Tahun Ajaran 2026/2027" hardcode → ikut pengaturan tahun ajaran aktif | `site/home.php` |
| 11 | [11](ARSIP-FIX.md#fix-11) | Kesiapan go-live: rate limit per akun, sesi ujian, skema URL HTTPS, seeder aman produksi, backup via POST+CSRF, template `.env` produksi, bersih-bersih storage | beberapa file |
| 12 | [12](ARSIP-FIX.md#fix-12) | Password awal siswa acak (bukan NIS), unduhan kredensial sekali, tambah siswa manual aman, tanpa paksaan ganti password | beberapa file |
| 13 | [13](ARSIP-FIX.md#fix-13) | PPDB produksi: sandi awal acak, Turnstile wajib di produksi (gagal-tertutup), validasi unggah dokumen | beberapa file |
| 14 | [14](ARSIP-FIX.md#fix-14) | Operasional kode: backup CLI + rotasi, heartbeat scheduler, status cron di health, refactor backup | beberapa file |
| 15 | [15](ARSIP-FIX.md#fix-15) | Konten & branding: samakan nama app, seed konten draf, teacher import password acak, panduan | beberapa file |
| 16 | [16](ARSIP-FIX.md#fix-16) | Kolom Password di Data Siswa/Data Guru portal admin: salinan terenkripsi, tampil/disembunyikan, hanya admin | beberapa file |
| 17 | [17](ARSIP-FIX.md#fix-17) | Tidak ada UI untuk mengubah draft → published: tombol Publikasikan/Arsipkan + validasi status | `exams/index.php`, `ExamController.php` |
| 18 | [18](ARSIP-FIX.md#fix-18) | FK snapshot opsi menghalangi edit soal yang sudah dipakai ujian; migrasi lepas FK | migrasi `000070`, `QuestionRepository.php` |
| 19 | [19](ARSIP-FIX.md#fix-19) | Reset terpilih guru tidak berfungsi karena urutan bind parameter terbalik | `MonitoringController.php` |
| 20 | [20](ARSIP-FIX.md#fix-20) | `expires_at` token ditulis jam WIB tapi dibaca sebagai UTC; konversi ke UTC + tampilan WIB | `TokenService.php`, `ExamController.php`, `tokens.php` |
| 21 | [21](ARSIP-FIX.md#fix-21) | Stored XSS pada log integritas lewat `innerHTML`, dan menu aktif detail monitoring salah | `monitoring/show.php` |
| 22 | [22](ARSIP-FIX.md#fix-22) | Dokumen induk status audit Manajemen Soal: 9 temuan selesai semua, tanpa backlog | `docs/fixes/` |
| 23 | [23](ARSIP-FIX.md#fix-23) | `$scopedSubjectIds` dipakai sebelum didefinisikan saat create ujian; inisialisasi + tes teacher-scope | `ExamController.php` |
| 24 | [24](ARSIP-FIX.md#fix-24) | Kartu jadwal tidak punya jalur ke halaman kelola token; ikon tautan ditambah | `exams/index.php` |
| 25 | [25](ARSIP-FIX.md#fix-25) | Menu "Data Jurusan" masih tampil walau FASE-3 menghapusnya; route lama tetap dipertahankan | `layouts/admin.php` |
| 26 | [26](ARSIP-FIX.md#fix-26) | `.exam-pagination` didefinisikan dua kali dan saling menimpa; disatukan tanpa mengubah tampilan + cache-buster css | `app.css`, `layouts/admin.php`, `layouts/student.php` |
| 27 | [27](ARSIP-FIX.md#fix-27) | Audit ulang penuh CBT/Ujian: 7 temuan (tanggal invalid 500, alokasi soal lintas mapel, scope form edit, rate-limit pengawasan/proctor, MIME WebP, JS nama peserta, 404 koreksi esai) | `TokenService.php`, `ExamController.php`, `CheatEventService.php`, `ProctorShotService.php`, `MonitoringController.php`, `StudentExamController.php`, `ReportController.php`, `monitoring/show.php` |
| 28 | [28](ARSIP-FIX.md#fix-28) | Audit ulang Manajemen Soal: editor pembahasan & tombol Saran AI, duplikat/ekspor topik, validasi mapel-kelas, TTL batch import, draf form | `_form.php`, `QuestionController.php`, `QuestionRepository.php`, `QuestionExportService.php`, `QuestionImportService.php` |
| 29 | [29](ARSIP-FIX.md#fix-29) | Kartu folder Bank Soal dari 4 kolom menjadi 3 kolom, jarak lebih longgar, ruang bawah ditambah, tinggi kartu mengikuti tinggi layar, header biru + badge kuning, baris Dibuat/Status, tombol Lihat/Edit; cache-buster CSS `20261127f` | `app.css`, `layouts/admin.php`, `layouts/student.php` |
| 30 | [30](ARSIP-FIX.md#fix-30) | Overlay dialog konfirmasi bergeser/font jadi blur: hapus `backdrop-filter` dan animasi, dialog tidak mengubah scrollbar/lebar konten; cache-buster `20261127i` | `app.js`, `app.css`, `layouts/admin.php`, `layouts/student.php` |
| 31 | [31](ARSIP-FIX.md#fix-31) | Tombol Import Soal di kartu mapel belum membawa `subject_id`; prefill juga hilang saat batal dari pratinjau | `folders.php`, `QuestionController.php`, `import_preview.php`, `QuestionWebRoutesTest.php` |
| 32 | [32](ARSIP-FIX.md#fix-32) | Tampilan Import Bank Soal: tombol pilih file dan pratinjau jelas, teks ringkas, template Word ditambahkan di samping Excel; cache-buster `20261127j` | `import.php`, `import_preview.php`, `app.css`, `WordQuestionImportService.php`, `QuestionController.php`, `routes/web.php`, tes |
| 33 | [33](ARSIP-FIX.md#fix-33) | Tautan `Kembali ke Bank Soal` terlalu dekat dengan judul; tautan dibuat flex scoped dan jaraknya naik jadi 14 px tanpa mengubah halaman lain; cache-buster `20261127k` | `import.php`, `app.css`, `layouts/admin.php`, `layouts/student.php`, `QuestionWebRoutesTest.php` |
| 34 | [34](ARSIP-FIX.md#fix-34) | Kolom dan contoh `pembahasan` dihapus dari template Excel serta dua baris `Pembahasan:` dihapus dari template Word; parser berkas lama tetap kompatibel | `QuestionImportService.php`, `WordQuestionImportService.php`, `QuestionImportServiceTest.php`, `WordQuestionImportServiceTest.php` |
| 35 | [35](ARSIP-FIX.md#fix-35) | Format impor jadi tabel mudah dipindai, tabel bank soal diurutkan PG, Benar/Salah, lalu Esai, dan tautan kembali dipindah ke kanan atas sejajar judul; cache-buster `20261127l` | `import.php`, `app.css`, `QuestionTypes.php`, `QuestionRepository.php`, dua service template, tes |
| 36 | [36](ARSIP-FIX.md#fix-36) | Contoh Benar/Salah dilengkapi menjadi dua kunci, `SALAH` dan `BENAR`, di template Excel dan Word; kartu `Format cepat` ikut memberi contoh pendek | `import.php`, `QuestionImportService.php`, `WordQuestionImportService.php`, tes |
| 37 | [37](ARSIP-FIX.md#fix-37) | Rumus MTK/IPA dan teks Arab terbaca otomatis saat import tanpa petunjuk baru: teks polos jadi HTML aman, Arab dapat arah tulis, kunci jawaban rumus tetap cocok; cache-buster `20261127m` | `MathText.php`, `HtmlSanitizer.php`, `QuestionImportService.php`, `DocxReader.php`, `GradingService.php`, `app.css`, tes |
| 38 | [38](ARSIP-FIX.md#fix-38) | Audit Lihat/Edit Soal: rumus terbaca di daftar, pembahasan tampil di pratinjau, draf edit tidak menimpa identitas atau bocor, mapel/kelas nonaktif tetap terpilih, area sentuh 44 px; cache-buster `20261127n` | `HtmlSanitizer.php`, `GradingService.php`, `QuestionController.php`, `_preview_modal.php`, `index.php`, `edit.php`, `app.css`, tes |
| 39 | [39](ARSIP-FIX.md#fix-39) | Folder `Umum (Tanpa Kelas)` tidak muncul saat kosong, tetap muncul saat masih menyimpan soal tanpa kelas; cache-buster `20261127n` saat itu | `QuestionController.php`, `QuestionWebRoutesTest.php` |
| 40 | [40](ARSIP-FIX.md#fix-40) | Header tabel sub folder Bank Soal naik dari 10 px menjadi 12 px; cakupan scoped ini sudah digabung ke Fix 41 | `app.css`, layout admin, layout siswa |
| 41 | [41](ARSIP-FIX.md#fix-41) | Ukuran font tabel dinaikkan di semua menu: isi 13,5 px dan header 12 px, termasuk ponsel dan tabel integritas; cache-buster `20261127p` | `app.css`, layout admin, layout siswa |
| 42 | [42](ARSIP-FIX.md#fix-42) | Modal Jadwal Ujian dipadatkan jadi grid tiga kolom, reset `$locked`/`$fieldPrefix` agar form create tidak disable, area sentuh 44 px di ponsel; cache-buster `20261127q` | `index.php`, `_form_fields.php`, `app.css`, layout admin, layout siswa, `ExamWebRoutesTest` |
| 43 | [43](ARSIP-FIX.md#fix-43) | Sisa 13 temuan audit Jadwal Ujian: validasi kelas/batas server, publish aman, token hanya tampil sekali, rate-limit tebakan, guard sesi aktif antar-TOR, rotasi transaksional, status kedaluwarsa, audit token awal | `ExamController.php`, `ExamRepository.php`, `ExamService.php`, `TokenService.php`, `StudentExamController.php`, `TokenAttemptLimiter.php`, views exams, tes |
| 44 | [44](ARSIP-FIX.md#fix-44) | Audit Monitoring: sesi terakhir per siswa, scope siswa belum mulai, filter mapel konsisten, poll ringan, batas waktu add-time/reset, presensi dan reset massal valid, checkbox massal sesuai status, indeks sesi baru | `MonitoringController.php`, `MonitoringService.php`, `monitoring/index.php`, migrasi `000071`, schema, tes |
| 45 | [45](ARSIP-FIX.md#fix-45) | Backup harian lengkap: dump database + arsip uploads/proctor + manifest SHA-256 + rotasi + restore berkas aman, penjadwalan cron/Task Scheduler, dan panduan restore | `BackupBundleService.php`, `bin/backup-daily`, `bin/console`, `scripts/`, `docs/BACKUP-RESTORE.md`, tes |
| 48 | [48](ARSIP-FIX.md#fix-48) | Semua waktu aplikasi memakai Asia/Jakarta tanpa konversi runtime: sesi MySQL `+07:00`, `NOW()` menggantikan `UTC_TIMESTAMP()`, helper `LocalTime`, migrasi data sekali jalan `000072`, dan zona default PHP untuk web, CLI, serta tes. Menggantikan pendekatan Fix 46/47 yang menyimpan UTC lalu mengonversi saat ditampilkan | `Database.php`, `LocalTime.php`, `TokenService.php`, seluruh service/controller, `schema.sql`, migrasi `000010`/`000020`/`000072`, `bin/console`, `bin/backup-daily`, `phpunit.xml`, tes |
| 49 | [49](ARSIP-FIX.md#fix-49) | Audit Leger Nilai: skor disetarakan ke 100 memakai `max_score` sesi, percobaan terbaik dipilih berdasarkan persentase, `class_id` divalidasi, judul sheet XLSX aman, dan header kolom memakai kode serta judul ujian | `ReportController.php`, `leger.php`, `CbtFeaturesWebRoutesTest.php` |
| 52 | [52](ARSIP-FIX.md#fix-52) | Leger Nilai dikembalikan ke tampilan Fix 49: satu matriks dengan dropdown `Pilih Kelas`, tanpa tab. Membatalkan arah Fix 50/51. Perbaikan tes token deterministik tetap dipertahankan | `ReportController.php`, `leger.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php`, `00-INDEX.md` |
| 53 | [53](ARSIP-FIX.md#fix-53) | Leger Nilai menjadi satu tabel ringkas per kelas: satu kolom per mapel, `Rata-rata` nilai ujian, dan `Nilai Rapor` sebagai rata-rata nilai akhir mapel. Ekspor mengikuti tabel dan fixture tes diisolasi | `ReportController.php`, `leger.php`, `CbtFeaturesWebRoutesTest.php` |
| 54 | [54](ARSIP-FIX.md#fix-54) | Kelas seeder `XII-MIPA-1` yang kosong dihapus permanen. Seeder tidak membuat kelas itu lagi, dan migrasi `000073` menghapus kelas lama hanya bila benar-benar tidak dipakai | `DatabaseSeeder.php`, migrasi `000073`, `DEPLOY.md` |
| 55 | [55](ARSIP-FIX.md#fix-55) | Leger Nilai mengikuti gaya `visual/view_leger_nilai.png` tanpa tab: kartu statistik, header mapel berkelompok, pencarian, status kelengkapan, pagination, PDF, dan pratinjau | `ReportController.php`, `leger.php`, `routes/web.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php`, `ReportWebRoutesTest.php` |
| 56 | [56](ARSIP-FIX.md#fix-56) | Dropdown kelas dan kartu statistik Leger diperkecil lewat modifier `filter-card--leger` dan `stats-grid--leger`, agar fokus tetap pada tabel | `leger.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php` |
| 57 | [57](ARSIP-FIX.md#fix-57) | Tinggi search-box dan dropdown kelas Leger disamakan lewat satu variabel `--leger-control-h`, termasuk sudut, latar, dan panah dropdown | `app.css`, layout |
| 58 | [58](ARSIP-FIX.md#fix-58) | Label `(ASIA/JAKARTA)` dihapus dari kolom waktu selesai Hasil Ujian (tabel, Excel, PDF); tombol unduh Leger selalu tampil dan aktif di kanan, sejajar baris judul pada baris yang sama seperti Hasil Ujian (`flex-wrap: nowrap`), sub teks dua baris, ekspor tanpa kelas redirect dengan pesan; cache-buster `20261129h` | `results.php`, `ReportController.php`, `leger.php`, `app.css`, layout, `ReportWebRoutesTest.php`, `CbtFeaturesWebRoutesTest.php` |
| 59 | [59](ARSIP-FIX.md#fix-59) | Tombol `Simpan Perubahan` tidak merespons karena form cadangan bersarang di form pengaturan; tombol cadangan dipindah ke form eksternal lewat atribut `form`, unggah logo dan favicon kembali tersimpan | `settings.php`, `SettingsWebRoutesTest.php`, `00-INDEX.md` |
| 60 | [60](ARSIP-FIX.md#fix-60) | Data jurusan bawaan diganti dari MIPA menjadi Umum. Migrasi `000074` mengganti kode lama atau menggabungkan referensi bila kedua kode ada, seeder dan template impor mengikuti `UMUM` | `DatabaseSeeder.php`, migrasi `000074`, `MasterDataImportService.php`, `StudentImportService.php`, `MajorRepositoryTest.php` |
| 61 | [61](ARSIP-FIX.md#fix-61) | Hentakan saat pindah menu panel admin dikurangi: fade konten 0,12 detik tanpa pergeseran, dukungan `prefers-reduced-motion`, cache-buster aset diperbarui | `app.css`, layout admin/siswa, `AdminTransitionAnimationTest.php` |
| 62 | [62](ARSIP-FIX.md#fix-62) | Pratinjau gambar tampil otomatis di luar tombol berkas, URL gambar memakai penanda waktu agar tidak tersimpan di cache, notifikasi sukses hanya bila seluruh berkas tersimpan, dan path foto konsisten | `app.js`, `app.css`, `SchoolProfile.php`, controller unggah, view terkait, `UploadVisibilityTest.php` |
| 63 | [63](ARSIP-FIX.md#fix-63) | Kegagalan import tidak lagi menuju halaman 422: alasan spesifik ditampilkan di halaman import, berkas Word yang masih terbaca disimpan sementara untuk dibaca ulang dengan mapel lain, dan teks tanpa pola nomor diselamatkan sebagai soal esai | `QuestionController.php`, `WordQuestionImportService.php`, `DocxReader.php`, `QuestionImportService.php`, view import, tes import |
| 64 | [64](ARSIP-FIX.md#fix-64) | Batas unggah dinaikkan ke 64 MB via `.htaccess`/`user.ini`/`MAX_UPLOAD_MB`; ke-enam tipe soal dikenali otomatis dari penanda `[PG]`, opsi, dan kunci untuk Word maupun Excel, kolom tipe Excel jadi opsional | `UploadLimits.php`, `QuestionTypes.php`, `WordQuestionImportService.php`, `QuestionImportService.php`, `.htaccess`, `user.ini`, view import, tes import |
| 65 | [65](ARSIP-FIX.md#fix-65) | Mapel PJOK dari nama berkas tidak lagi kalah oleh kop dokumen SEJARAH; deteksi memakai nama berkas, properti docx, kop, dan judul, lalu memberi catatan konflik. Tipe soal ditebak lebih dalam dari kata kunci soal; kode mapel Excel jadi opsional | `SubjectMatcher.php`, `WordQuestionImportService.php`, `QuestionImportService.php`, view import, tes import |
| 66 | [66](ARSIP-FIX.md#fix-66) | Judul dan paragraf penjelas panjang pada halaman import dihapus; form, pilihan mapel/kelas, area unggah, dan tautan template tetap ada | view import, `QuestionWebRoutesTest.php` |
| 67 | [67](ARSIP-FIX.md#fix-67) | Panduan "Format cepat" di sidebar halaman import dihapus karena sudah tersedia di template; kartu unduhan template tetap ada | view import, `QuestionWebRoutesTest.php` |
| 68 | [68](ARSIP-FIX.md#fix-68) | Parser Excel mencari lembar/header data di semua sheet sehingga template yang disimpan dari lembar Petunjuk tetap terbaca; kedua template diperjelas, contoh Word memakai kunci inline | `QuestionImportService.php`, `WordQuestionImportService.php`, tes import |
| 69 | [69](ARSIP-FIX.md#fix-69) | Format Word alternatif tanpa penanda tipe didukung: penanda area soal memisahkan petunjuk, `Nomor 1` dikenali, enam tipe tetap terdeteksi otomatis | `WordQuestionImportService.php`, `Template_Soal_CBT.docx`, tes import |
| 70 | [70](ARSIP-FIX.md#fix-70) | Template Word bawaan memakai format tanpa penanda tipe (halaman 1 petunjuk, halaman 2 area soal, 6 contoh otomatis); petunjuk Excel menambahkan deteksi otomatis untuk kolom `tipe_soal` | `WordQuestionImportService.php`, `QuestionImportService.php`, tes import |
| 71 | [71](ARSIP-FIX.md#fix-71) | Opsi Word tidak lagi diberi huruf ulang atau kehilangan karakter awal: huruf asli dipertahankan, numbering otomatis Word terbaca utuh, huruf ganda memunculkan peringatan | `WordQuestionImportService.php`, tes import |
| 72 | [72](ARSIP-FIX.md#fix-72) | Pratinjau import disusun ulang sebagai ringkasan keputusan: metrik tiga kolom, meter validasi, panel catatan, header tabel, opsi berkunci, dan kartu konfirmasi; semua inline style dihapus, area sentuh ponsel 44 px, cache-buster CSS `20261130a` | `import_preview.php`, `app.css`, layout, tes pratinjau |
| 73 | [73](ARSIP-FIX.md#fix-73) | Versi antara: tombol `Buat Soal Baru` dan dropdown `Pilih Kelas`; kontrol dropdown sudah dihapus di Fix 74 | `class_folders.php`, `app.css`, layout, tes Bank Soal |
| 74 | [74](ARSIP-FIX.md#fix-74) | Halaman mapel Bank Soal disederhanakan: meta dan deskripsi mapel, ringkasan `Total soal`/`Soal aktif`/`Sub folder terisi`, `Lihat semua soal`, dan `Pilih Kelas` dihapus; `Buat Soal Baru` dan tabel subfolder tetap ada, cache-buster CSS `20261130c` | `class_folders.php`, `app.css`, layout, tes Bank Soal |
| 75 | [75](ARSIP-FIX.md#fix-75) | Daftar pernyataan bernomor setelah kalimat `Perhatikan Pernyataan berikut!` tidak lagi dipecah menjadi soal baru; seluruh butir masuk satu batang soal beserta opsi dan kuncinya | `WordQuestionImportService.php`, tes import Word |
| 76 | [76](ARSIP-FIX.md#fix-76) | Setelah import berhasil, aplikasi diarahkan ke daftar soal kelas tujuan atau ke sub folder mapel, bukan ke dashboard Bank Soal | `QuestionController.php`, dua service import, tes route |
| 77 | [77](ARSIP-FIX.md#fix-77) | Bilah aksi saat checkbox dicentang mengambang di tengah bawah layar dan tidak menggeser tabel; cache-buster CSS `20261130d` | `questions/index.php`, `monitoring/index.php`, `app.css`, layout, tes |
| 78 | [78](ARSIP-FIX.md#fix-78) | Daftar bernomor di dalam soal dikenali dari struktur nomor, pertanyaan, opsi, dan kunci tanpa bergantung pada kata pembuka tertentu; butir tidak lagi dipecah jadi esai terpisah | `WordQuestionImportService.php`, tes import Word |
| 79 | [79](ARSIP-FIX.md#fix-79) | Butir `a)` sampai `e)` di dalam soal tidak lagi salah dikenali sebagai opsi A-E; huruf kecil dijadikan bagian batang soal, sedangkan opsi huruf besar tetap menjadi pilihan jawaban | `WordQuestionImportService.php`, tes import Word |
| 80 | [80](ARSIP-FIX.md#fix-80) | Kata `Pernyataan` tidak lagi memicu Benar/Salah bila soal mengarah ke pilihan jawaban; arah kalimat, bentuk opsi, dan kunci huruf dibaca bersama untuk PG, PG ganda, Benar/Salah, dan tipe lain di Word maupun Excel | `WordQuestionImportService.php`, `QuestionImportService.php`, dua tes import |
| 81 | [81](ARSIP-FIX.md#fix-81) | Create jadwal langsung membuat kartu, menyinkron soal Bank Soal per kelas, menampilkan token 6-8 karakter di kartu, dan tidak lagi mengarah ke `Alokasi Bank Soal` atau `Token Ujian` | `ExamController.php`, `TokenService.php`, dua view exams, dua tes |
| 82 | [82](ARSIP-FIX.md#fix-82) | Soal identik di XII A dan XII B digabungkan saat jadwal dibuat, sehingga kelas 12 mendapat satu set 45 butir, bukan 90 butir berlipat | `ExamController.php`, satu tes integrasi |
| 83 | [83](ARSIP-FIX.md#fix-83) | Sesi baru hanya menerima soal kelasnya dan soal bersama hasil penggabungan, jadwal aktif bisa dihapus paksa, serta Monitoring bisa reset login atau reset paksa tanpa mengeluarkan siswa dari jadwal | `ExamService.php`, `Auth.php`, `MonitoringService.php`, `ExamRepository.php`, enam tes |
| 84 | [84](ARSIP-FIX.md#fix-84) | Kartu Jadwal Ujian mengikuti Bank Soal: 3 kartu per baris, jarak 14 px, tinggi mengikuti sisa layar, dan isi kartu tersebar rata; paginasi 12 kartu per halaman tetap ada; cache-buster CSS `20261130e` | `app.css`, layout admin dan siswa, `ExamCardLayoutTest.php`, `AdminTransitionAnimationTest.php` |
| 85 | [85](ARSIP-FIX.md#fix-85) | P0.1: ujian `published` tidak boleh disimpan dengan bank soal kosong. P0.2: hapus paksa dinonaktifkan untuk ujian published atau yang punya riwayat pengerjaan; arsip tetap normal. Tanpa migrasi/data. | `ExamController.php`, `exams/index.php`, `ExamWebRoutesTest.php` |
| 86 | [86](ARSIP-FIX.md#fix-86) | P1.3: Leger/export hanya untuk admin, wali kelas, atau guru dengan ujian scoped di kelas. P1.4: soal dalam pool ujian terbit tidak bisa dinonaktifkan via toggle/bulk. P1.5: resetHard hapus file proctor setelah DB commit. | `ReportController.php`, `QuestionRepository.php`, `QuestionController.php`, `MonitoringService.php` |
| 87 | [87](ARSIP-FIX.md#fix-87) | P1.6: Published Exam Lock. Published hanya boleh perpanjang `closes_at` (termasuk saat ada sesi aktif), perubahan struktural wajib Draft→Edit→Publish, riwayat selesai mengunci struktural dan mencegah kembali ke Draft. Audit `exams.extend_close`. | `ExamController.php`, `ExamRepository.php`, `exams/edit.php`, `_form_fields.php`, `_edit_modal.php`, `Request.php` |
| 88 | [88](ARSIP-FIX.md#fix-88) | P2.3: Guard dependensi hapus master data (siswa/guru/kelas/mapel/jurusan). Lock FOR UPDATE + recheck dependensi dalam transaksi, PPDB accept atomik, FK RESTRICT ditangani rollback+422 jelas. | `*Controller.php`, `*Repository.php`, admin master views, PPDB accept, P2.3 tests |
| 89 | [89](ARSIP-FIX.md#fix-89) | P2.1: Guard sesi ganda `exam_sessions`. Lock siswa FOR UPDATE + recheck exam_id+student_id, lock exam hanya saat create sesi baru, snapshot atomik rollback, max_attempts/cancelled dipertahankan. | `ExamService.php`, `ExamSessionConcurrencyTest.php` |
| 90 | [90](ARSIP-FIX.md#fix-90) | P2.2: Deteksi duplikat import soal di preview dan commit untuk Excel/CSV dan Word. Bandingkan mapel/kelas/tipe/teks/opsi/kunci/gambar, lewati duplikat, catat jumlah diimpor dan dilewati. Tanpa migrasi. Terdeploy 1 Des 2026. | `QuestionImportFingerprint.php`, `QuestionImportDuplicateDetector.php`, dua service import, preview, tes |
| 91 | [91](ARSIP-FIX.md#fix-91) | P2.2 Tahap 1–5: pool multi-rombel `bankPool()` (soal Umum tanpa duplikasi), parser DOCX/Word/Excel (AlternateContent, tabel 3 kolom, baris kosong, needs_fix), dedupe lintas rombel `grade_level+academic_year` + `GET_LOCK`, pratinjau terpadu + edit baris batch via route baru, template & stabilitas tes. Terdeploy 1 Des 2026. | `ExamController`, `DocxReader`, dua service import, `QuestionImportBatchHelper`, `import_preview.php`, `routes/web.php`, tes |
| 92 | [92](ARSIP-FIX.md#fix-92) | Modal "Buat Jadwal Baru" jadi terkunci (semua field disabled, hanya Waktu Tutup aktif) setelah ada ujian terbit: `$hardLocked`/`$publishedLocked` dari modal edit bocor ke modal create (regresi Fix 87). Reset keduanya sebelum render create + tes regresi. Terdeploy 1 Des 2026. | `exams/index.php`, `ExamWebRoutesTest.php` |
| 93 | [93](ARSIP-FIX.md#fix-93) | Sub folder kelas sejajar (XII A+B) digabung jadi satu folder, filter kelas melebar ke seluruh rombel sejajar, dan `bankPool()` ikut menyerap soal rombel saudara sehingga jadwal per kelas tidak pernah kosong walau impor hanya sekali. Dedupe P2.2 tetap berlaku. Lanjutan 93b: dropdown import gabung. Lanjutan 93c: semua pilihan kelas menu soal berlabel nama jenjang ("XII"); data kelas tetap di Data Kelas. Terdeploy 1 Des 2026. | `QuestionController`, `ExamController`, `QuestionRepository`, `class_folders.php`, `import.php`, `_form.php`, `folders.php`, tes |
| 94 | [94](ARSIP-FIX.md#fix-94) | Audit Bank Soal→Jadwal→Monitoring: ganti mapel jadwal kini resync bank soal + flash jumlahnya (dulu pool terhapus senyap); halaman Alokasi Bank Soal dapat kolom Kelas berlabel jenjang romawi/Umum. Support `GradeLabel` dipakai bersama. Monitoring/laporan per rombel dinyatakan benar. Terdeploy 1 Des 2026. | `ExamController`, `QuestionController`, `exams/questions.php`, `GradeLabel.php`, tes |
| 95 | [95](ARSIP-FIX.md#fix-95) | Kartu jadwal: 4 ikon pintasan dipangkas jadi 1 (token→modal); alokasi via judul kartu, monitoring via sidebar, rekap via dropdown "Buka Rekap Ujian" di Hasil Ujian. Modal token sederhana (token + Salin + Token Baru/Terbitkan), redirect ke daftar jadwal. Terdeploy 1 Des 2026. | `exams/index.php`, `_token_modal.php`, `ExamController`, `ReportController`, `results.php`, tes |
| 96 | [96](ARSIP-FIX.md#fix-96) | Penyempurnaan UI jadwal: baris token kartu = klik-salin langsung; modal token padat + info masa berlaku/pemakaian; label mapel tanpa kode dobel (`SubjectLabel`); Waktu Tutup otomatis Buka+Durasi; layout Pengaturan satu baris, Batas berdampingan, Kelas rapat. Cache-buster `20261201b`. Terdeploy 1 Des 2026. | `_form_fields.php`, `_token_modal.php`, `exams/index.php`, `ExamController`, `SubjectLabel.php`, `app.css`, layouts, tes |
| 97 | [97](ARSIP-FIX.md#fix-97) | Judul tab browser dinamis `{Menu} \| {Nama Aplikasi}` mengikuti `$activeMenu` (peta 33 kunci di layout admin + 4 di student); perbaiki clobber `$title` di loop kartu jadwal. Halaman auth/error sudah memakai pola serupa. Terdeploy 1 Des 2026. | `layouts/admin.php`, `layouts/student.php`, `exams/index.php`, tes |
| 98 | [98](ARSIP-FIX.md#fix-98) | Putaran 2 UI jadwal: modal create/edit `is-lg` 760px + panel flat modern; header kartu teks besar & ikon kunci rata tengah; jarak tombol status seimbang; kartu baris Soal menampilkan rincian per tipe (Pilgan 3 · Benar/Salah 1 · Esai 1). Cache-buster `20261201c`. Terdeploy 1 Des 2026. | `ExamController`, `exams/index.php`, `_edit_modal.php`, `app.css`, layouts, tes |
| 99 | [99](ARSIP-FIX.md#fix-99) | CBT XII B tidak bisa memakai soal XII A: `poolForStudent()` masih menyaring soal per `class_id` rombel sehingga pool hasil `bankPool()` (Fix 93) dibuang saat sesi dibuat. Lingkup kelas siswa kini mencakup seluruh rombel sejajar (jenjang + tahun ajaran), jadi soal yang tersimpan di XII A terbaca otomatis oleh XII B dan sebaliknya. Isolasi kelas non-sejajar tetap. Terdeploy 2 Des 2026. | `ExamService.php`, `StudentExamEngineTest.php` |
| 100 | [100](ARSIP-FIX.md#fix-100) | Peserta telat masuk hanya dapat sisa jendela karena durasi dipotong `closes_at`; kini Waktu Tutup hanya batas memulai dan durasi selalu penuh. Sesi `expired` bisa dibuka kembali lewat Tambah Waktu (jawaban tetap, nilai dihitung ulang), dan reset/reset login/reset semua tetap bekerja setelah jendela tutup tanpa cap `closes_at`. | `ExamService.php`, `MonitoringService.php`, `MonitoringController.php`, `monitoring/index.php`, `monitoring/show.php`, tes |
| 101 | [101](ARSIP-FIX.md#fix-101) | Toleransi keterlambatan per jadwal: siswa boleh mulai setelah Waktu Tutup sampai batas toleransi (default 15 menit, dapat diatur 0-60) dan tetap mendapat durasi penuh. Toleransi ikut menentukan status "Berakhir" di daftar ujian siswa. Ujian terbit boleh menambah toleransi, tidak boleh menguranginya. Wajib migrasi kolom `exams.late_tolerance_minutes`. Terdeploy 2 Des 2026. | `ExamService.php`, `ExamController.php`, `ExamRepository.php`, `StudentExamController.php`, form/daftar ujian, migrasi, tes |
| 102 | [102](ARSIP-FIX.md#fix-102) | Form Buat/Edit Jadwal: empat field jadwal (Waktu Buka, Waktu Tutup, Durasi, Toleransi) dirapatkan menjadi satu baris 4 kolom tanpa baris setengah kosong; hint toleransi dipindah ke bawah panel penuh. Kolom Batas Integritas + Kelas Peserta disederhanakan (grid 2 kolom 50/50, kelas flex-wrap) agar tidak ada item yang turun ke baris baru. Berlaku di modal 760px maupun halaman create/edit, turun ke 2 kolom di 760px dan 1 kolom di 600px. Cache-buster `20261202a`. | `_form_fields.php`, `app.css`, layouts, tes |
| 103 | [103](ARSIP-FIX.md#fix-103) | Monitoring: "Batalkan Sesi" kini benar-benar mengunci (device_hash dilepas, siswa tidak bisa membuat sesi baru sampai pengawas memilih Buka Sesi), halaman ujian menampilkan modal dikunci lalu dialihkan, dan halaman hasil menampilkan status Dibatalkan beserta alasannya. Aksi sesi dipusatkan di halaman utama Monitoring; modal Kronologi Integritas dan Kamera Pengawas ditambahkan di sana, sedangkan Live Monitoring tidak lagi menduplikasi tombol aksi. Sinkronisasi status 30→15 detik + cek saat kembali ke tab, dan bug `openModal` sebelum `app.js` termuat diperbaiki. Tanpa migrasi. | `MonitoringService.php`, `ExamService.php`, views siswa, `monitoring/index.php`, `monitoring/show.php`, tes |
| 104 | [104](ARSIP-FIX.md#fix-104) | Menu "Pantau Ujian" per siswa di titik tiga halaman Monitoring dihapus karena membuka halaman Live Monitoring per ujian yang menduplikasi halaman utama dan tidak spesifik ke siswa terpilih. Route, `MonitoringController::show()`, dan view `monitoring/show.php` dihapus; semua pemantauan lewat `/admin/monitoring`. Modal kamera/kronologi tetap. Tanpa migrasi. | `monitoring/index.php`, `MonitoringController.php`, `routes/web.php`, hapus `monitoring/show.php`, tes |
| 105 | [105](ARSIP-FIX.md#fix-105) | Tombol "Auto Refresh (30s)" diganti indikator pasif "Auto-Sync (10s)": Monitoring memuat ulang otomatis tiap 10 detik, ditunda saat tab tidak aktif, modal/menu terbuka, atau fokus di input; posisi scroll dipulihkan. Tanpa migrasi. | `monitoring/index.php`, `MonitoringWebRoutesTest.php` |
| 106 | [106](ARSIP-FIX.md#fix-106) | Menu "Analisis Soal" dihapus total (sidebar, route, controller, dua view, tombol di Rekap Nilai); service analisis tetap untuk pengujian domain. Hasil Ujian kini menampilkan badge persentase, skor `x / y poin`, `Benar x/y` (soal objektif), waktu selesai dua baris (tanggal lalu jam WIB), dan tombol "Koreksi Esai"/"Rekap" menggantikan ikon mata. Tanpa migrasi. | `layouts/admin.php`, `routes/web.php`, `ReportController.php`, `reports/results.php`, `reports/recap.php`, hapus `reports/index.php` + `item_analysis.php`, tes |
| 107 | [107](ARSIP-FIX.md#fix-107) | Dropdown "Buka Rekap Ujian" dihapus dari Hasil Ujian (pencarian + filter kelas/mapel tetap). Koreksi Esai Massal diberi preset nilai cepat per jawaban (0–100% poin) dengan pratinjau, panel isi massal per soal, tombol simpan semua, dan penghitung belum dinilai dinamis; isi massal tidak menimpa isian guru. Tanpa migrasi. | `reports/essay_grading.php`, `ReportController.php`, `reports/results.php`, `ReportWebRoutesTest.php` |
| 108 | [108](ARSIP-FIX.md#fix-108) | Leger Nilai: subteks judul jadi satu paragraf ringkas; label mapel ekspor Excel/PDF dideduplikasi (`PJOK - PJOK` → `PJOK`); Pratinjau cetak A4 landscape hanya menampilkan judul + kelas, header mapel, dan tabel nilai. Tanpa migrasi. | `ReportController.php`, `reports/leger.php`, `CbtFeaturesWebRoutesTest.php` |
| 109 | [109](ARSIP-FIX.md#fix-109) | Halaman Rekap Nilai (`/admin/exams/{id}/recap`) dihapus total (route, `showRecap()`, view). Semua arahkan kembali ke Hasil Ujian. Hasil Ujian memakai tabel `results-table` lebih padat dengan kolom Aksi ikon (Koreksi Esai). Koreksi Esai Massal/Manual diberi ikon aksi Excel/PDF/per siswa + tombol Kembali ke Hasil Ujian. Homepage: fallback gambar hero/galeri, `decoding=async`, `width/height` (CLS). Cache-buster `app.css` `20261202a` → `20261202b`; hapus `visual/*.png` usang. Tanpa migrasi. | `ReportController.php`, `reports/results.php`, `reports/essay_grading.php`, `reports/manual_grading.php`, hapus `reports/recap.php`, `layouts/admin.php`, `layouts/student.php`, `site/home.php`, `app.css`, `site.css`, `routes/web.php`, tes |
| 110 | [110](ARSIP-FIX.md#fix-110) | Tombol "Koreksi Esai Massal" di halaman Koreksi Jawaban Esai tidak lagi pindah halaman; klik membuka modal berisi koreksi massal semua siswa per-ujian (dimuat via `?partial=1`). View `essay_grading` mendukung mode partial tanpa layout/page-head; JS bersama `public/assets/js/essay-grading.js` (delegasi event, scoped ke root). Tanpa migrasi. | `ReportController.php`, `reports/essay_grading.php`, `reports/manual_grading.php`, `public/assets/js/essay-grading.js`, `ReportWebRoutesTest.php` |
| 111 | [111](ARSIP-FIX.md#fix-111) | Preview impor Bank Soal: tombol "Perbaiki" baris tidak lagi kehilangan hasil. Halaman preview dimuat via POST sehingga `location.reload()` mengirim ulang form impor (batch baru / balik ke unggah). Kini baris + metrik diperbarui di tempat dari respons JSON, modal ditutup. Tanpa migrasi. | `questions/import_preview.php` |
| 112 | [112](ARSIP-FIX.md#fix-112) | Preview impor: nomor tampilan berurutan mulai #1 (terpisah dari nomor baris sumber); ringkasan validasi dibuat padat dengan hitungan konsisten; komposisi tipe PG/PGK/BS/JD/IS/ES ditampilkan setelah filter Duplikat dan dihitung ulang setelah edit. | `questions/import_preview.php`, `QuestionWebRoutesTest.php` |

## Tes Baru (tambahan 27-30 November 2026, termasuk audit lanjutan `27`, audit Manajemen Soal `28`, dan audit Monitoring `44`)

- `tests/Integration/ExamWebRoutesTest.php` — render tombol status dan tautan
  kelola token, POST publish, publish tanpa soal ditolak, `expires_at` token
  tersimpan sebagai waktu lokal, serta create ujian oleh guru sesuai/pada luar
  mapel yang diampu.
- `tests/Unit/QuestionRepositoryTest.php` — edit soal yang dipakai sesi tetap
  berhasil dan snapshot opsi lama tidak berubah.
- `tests/Integration/MonitoringWebRoutesTest.php` — reset terpilih oleh guru
  sesuai scope, menu aktif detail monitoring, dan render event integritas aman.
- `tests/Unit/TokenServiceTest.php` — masa berlaku WIB disimpan apa adanya dan
  tanggal cacat tetap ditolak.
- `tests/Integration/MasterDataWebRoutesTest.php` — sidebar tidak menampilkan
  menu Data Jurusan, tetapi route `/admin/majors` tetap render.
- `tests/Unit/MediaServiceTest.php` — 2 kasus baru: `copyImage()` berhasil untuk JPG dan `copyImage()` null untuk file tidak ada.
- `tests/Unit/QuestionMediaControllerSignatureTest.php` — mencegah regresi signature `show(Request, string)`.
- `tests/Unit/CryptoKeyHardeningTest.php` — fail-fast `APP_KEY` di produksi; fallback masih diizinkan di mode debug/local.
- `tests/Unit/TokenServiceTest.php` — tambahan penolakan tanggal relatif/mustahil (422).
- `tests/Unit/CheatEventServiceTest.php` — rate limit 30 event/menit per sesi (429 sebelum event ke-31 disimpan).
- `tests/Unit/ProctorShotServiceTest.php` — MIME snapshot JPEG/PNG/WebP.
- `tests/Integration/ExamWebRoutesTest.php` — tambahan: tanggal jadwal invalid 422, alokasi soal lintas mapel ditolak, form edit mengikuti scope guru.
- `tests/Integration/MonitoringWebRoutesTest.php` — nama peserta dengan apostrof/newline dienkripsi sebagai literal JS.
- `tests/Integration/ReportWebRoutesTest.php` — `answerId` invalid pada koreksi esai → 404.
- `tests/Integration/QuestionWebRoutesTest.php` — duplikat soal mempertahankan
  `class_id`/`topic`, serta `subject_id`/`class_id` tidak dikenal ditolak 422
  dengan pesan di form.
- `tests/Unit/QuestionImportServiceTest.php` — ekspor memuat kolom `topik`
  dan nilainya bertahan setelah file diekspor lalu diimpor ulang.
- `tests/Unit/HtmlSanitizerTest.php` — teks polos berubah jadi rumus aman,
  `data-plain` tersimpan, dan paragraf Arab mendapat `dir="auto"`.
- `tests/Unit/GradingNewTypesTest.php` — normalisasi jawaban memakai padanan
  teks rumus, bukan hasil `strip_tags()`.
- `tests/Unit/QuestionImportServiceTest.php` — commit Excel menyimpan hasil
  konversi rumus dan Arab.
- `tests/Unit/WordQuestionImportServiceTest.php` — Arab tanpa `<w:bidi/>`
  tetap mendapat `dir="rtl"`.
- `tests/Unit/HtmlSanitizerTest.php` — tambahan assertion `data-plain`
  dibaca kembali sebagai teks asli oleh `toPlainText()`.
- `tests/Integration/QuestionWebRoutesTest.php` — pratinjau 200 dengan
  pembahasan dan rumus, 404 untuk soal tidak ada, 403 untuk guru lain,
  POST edit ke route canonical, draf edit tidak menimpa identitas atau bocor,
  serta opsi mapel/kelas nonaktif tetap terpilih.
- `tests/Integration/QuestionWebRoutesTest.php` — folder umum kosong tidak
  dirender, dan folder umum yang masih menyimpan soal tetap punya tautan
  `class_id=0`.
- `tests/Integration/ExamWebRoutesTest.php` — modal create tidak mewarisi
  `$locked` atau `$fieldPrefix` dari modal edit terakhir, ID field tetap
  `exam_title`, dan struktur grid padat tetap dirender.
- `tests/Integration/ExamWebRoutesTest.php`: validasi ID kelas dan batas server,
  pool soal dibersihkan saat mapel berganti, publish menolak tanpa token/lalu
  waktu, transisi draft dicek saat sesi aktif, token mentah tidak muncul ulang,
  token kedaluwarsa diturunkan, kuota `0` ditolak, update tidak memutar token
  diam-diam, form edit mempertahankan mapel/kelas nonaktif, dan revoke menolak
  ujian tidak ada.
- `tests/Integration/CbtFeaturesWebRoutesTest.php`: tebakan token siswa
  dibatasi setelah 8 kegagalan pada route `/api/exams/{id}/start`.
- `tests/Unit/TokenAttemptLimiterTest.php`: 8 kegagalan memblokir percobaan
  kesembilan, sukses menghapus counter, mode testing tidak menulis counter.
- `tests/Unit/TokenServiceTest.php`: kuota `0`/berlebih ditolak, revoke token
  tidak dikenal mengembalikan `false`, refresh kedaluwarsa tanpa pemakaian,
  `hasUsableToken()` memeriksa expiry dan kuota, serta daftar token tidak
  mengandung plaintext.
- `tests/Unit/MonitoringServiceTest.php`: ringkasan dan peserta memakai sesi
  terakhir, `addTime` dibatasi `closes_at` dan menolak jendela tutup, reset
  menolak jendela tutup, presensi menolak non-peserta serta memotong catatan,
  dan log integritas dibatasi 200 event.
- `tests/Integration/MonitoringWebRoutesTest.php`: poll hanya mengembalikan
  metrik, reset terpilih menolak id cacat/lebih dari 200, add-time/presensi
  menolak kondisi tidak sah, scope guru tetap menampilkan siswa yang belum
  memulai ujian, filter mapel memakai sesi mapel terpilih, dan checkbox reset
  massal hanya muncul untuk sesi `expired`/`cancelled`.
- `tests/Unit/BackupBundleServiceTest.php`: bundle harian bisa diverifikasi,
  dump yang diubah atau arsip hilang ditolak, rotasi menyisakan bundle terakhir,
  proctor bisa disisihkan, dan ekstraksi menolak path zip tidak aman.
- `tests/Unit/LocalTimeTest.php`: nilai database ditampilkan apa adanya tanpa
  konversi, format tanggal cetak eksplisit, nilai kosong menjadi `-`, dan `now()`
  mengikuti jam Asia/Jakarta.
- `tests/Integration/ReportWebRoutesTest.php`: rekap dan daftar Hasil Ujian
  menampilkan waktu selesai persis seperti nilai lokal yang tersimpan. Tes
  tambahan memeriksa label `Semua Mapel`, kolom NO, penomoran halaman 2, dan
  empty state yang memakai ikon serta judul.
- `tests/Integration/CbtFeaturesWebRoutesTest.php`: Leger Nilai menyetarakan
  skor terhadap `max_score` sesi, memilih percobaan terbaik berdasarkan
  persentase, menolak kelas tidak ditemukan, dan mengekspor nama kelas panjang
  tanpa gagal.
- `tests/Integration/ExamWebRoutesTest.php`: pemeriksaan token aktif memakai
  pencarian judul supaya tidak bergantung pada halaman daftar ujian.
- `tests/Integration/CbtFeaturesWebRoutesTest.php`: fixture Leger memakai kelas
  dan siswa baru agar agregat per mapel tidak bercampur sesi uji lain. Tes baru
  memeriksa kolom mapel, `Rata-rata`, dan `Nilai Rapor`.
- `tests/Integration/CbtFeaturesWebRoutesTest.php`: gaya ringkas memeriksa kartu
  statistik, status kelengkapan, pencarian, tombol pratinjau, route PDF, dan
  pagination 25 siswa.
- `tests/Integration/CbtFeaturesWebRoutesTest.php`: tombol Ekspor Excel, Cetak
  PDF, dan Pratinjau Leger tetap tampil dan aktif di baris judul tanpa kelas,
  sub teks memakai pemisah dua baris, dan ekspor tanpa kelas redirect ke halaman
  Leger dengan pesan pilih kelas.
- `tests/Integration/ReportWebRoutesTest.php`: waktu selesai yang diuji memakai
  tanggal `31 Dec 2026` supaya baris tetap di halaman pertama saat sesi uji lain
  menumpuk pada siswa seeder.
- `tests/Integration/ReportWebRoutesTest.php`: fixture `Report Route Exam Test`
  dibersihkan di `tearDown()` supaya run berikutnya tidak menumpuk pada tabel
  hasil.
- `tests/Integration/SettingsWebRoutesTest.php`: unggah logo dan favicon
  menghasilkan dua berkas `/media/branding/` yang berbeda, tombol `Simpan
  Perubahan` benar-benar memiliki form induk, tombol unduh `.SQL` memakai form
  eksternal, dan tidak ada form bersarang di halaman pengaturan.
- `tests/Unit/MajorRepositoryTest.php`: migrasi `000074` mengganti MIPA menjadi
  UMUM secara idempoten dan memindahkan referensi kelas, mapel, serta pendaftar
  PPDB bila kedua kode sempat ada bersamaan.
- `tests/Unit/AdminTransitionAnimationTest.php`: fade konten singkat tanpa
  `translateY`, aturan `prefers-reduced-motion`, dan cache-buster aset terbaru.
- `tests/Integration/UploadVisibilityTest.php`: foto profil, logo, dan media
  muncul pada halaman setelah redirect dengan penanda waktu berkas, galeri tidak
  memakai `loading="lazy"`, serta pratinjau diletakkan di luar `.file-btn`.
- `tests/Integration/QuestionWebRoutesTest.php` dan
  `tests/Unit/WordQuestionImportServiceTest.php`: kegagalan unggah kembali ke
  halaman import dengan alasan spesifik (tanpa halaman 422), berkas Word dapat
  dibaca ulang dengan mapel lain, teks tanpa nomor diselamatkan sebagai esai,
  dan hasil fallback dapat di-commit untuk diedit manual.
- `tests/Unit/WordQuestionImportServiceTest.php` dan
  `tests/Unit/QuestionImportServiceTest.php`: batas unggah mengikuti
  `MAX_UPLOAD_MB`, penanda tipe tanpa nomor dikenali, serta kolom tipe Excel
  yang kosong ditebak dari penanda/opsi/kunci menjadi enam tipe soal.
- `tests/Unit/WordQuestionImportServiceTest.php` dan
  `tests/Unit/QuestionImportServiceTest.php`: nama berkas PJOK mengalahkan kop
  SEJARAH, properti docx dipakai bila nama berkas generik, tipe tanpa penanda
  ditebak dari kata kunci, dan kolom kode mapel Excel boleh kosong.
- `tests/Integration/QuestionWebRoutesTest.php`: halaman import tetap merender
  form dan tidak lagi menampilkan judul/paragraf penjelas yang dihapus.
- `tests/Integration/QuestionWebRoutesTest.php`: halaman import tidak lagi
  menampilkan panduan "Format cepat", tetapi kartu unduhan template tetap ada.
- `tests/Unit/QuestionImportServiceTest.php` dan
  `tests/Unit/WordQuestionImportServiceTest.php`: template Excel terbaca walau
  lembar aktifnya Petunjuk, header di bawah judul dikenali, dan numbering Word
  terbaca sebagai nomor soal.
- `tests/Unit/WordQuestionImportServiceTest.php`: penanda area soal mengabaikan
  judul petunjuk bernomor, `Nomor 1` baris sendiri dikenali, enam tipe terdeteksi
  tanpa penanda tipe, template unduhan tetap 6 butir valid tanpa penanda.
- `tests/Unit/WordQuestionImportServiceTest.php`: huruf opsi asli tetap dipakai
  walau opsi diskip atau diurutkan ulang, huruf ganda diperingatkan, dan opsi
  dengan numbering otomatis Word tidak kehilangan teks awalnya.
- `tests/Integration/QuestionWebRoutesTest.php`: struktur ringkasan pratinjau,
  meter validasi, panel peringatan dengan teks mapel, dan CSS komponen scoped.
- `tests/Unit/AdminTransitionAnimationTest.php`: cache-buster CSS `20261130d`
  wajib dipakai layout admin dan siswa.
- `tests/Integration/QuestionWebRoutesTest.php`: halaman mapel Bank Soal memuat
  tombol `Buat Soal Baru` dan tabel subfolder, serta tidak memuat meta mapel,
  ringkasan, `Lihat semua soal`, `Pilih Kelas`, atau `Semua Kelas`; halaman
  utama tetap memuat `Lihat/Edit Soal`.
- `tests/Integration/QuestionWebRoutesTest.php`: gaya `.subject-summary` dan
  `.class-picker` sudah dihapus dari CSS.
- `tests/Unit/WordQuestionImportServiceTest.php`: daftar pernyataan bernomor
  tetap satu soal, lengkap dengan kelima opsi dan kunci C; mode pernyataan
  berakhir pada opsi sehingga nomor soal berikutnya tetap dikenali.
- `tests/Integration/QuestionWebRoutesTest.php`: commit import Word dan Excel
  diarahkan ke `class_id` bila ada, dan ke halaman sub folder mapel bila tidak
  ada kelas.
- `tests/Unit/AdminTransitionAnimationTest.php`: bilah pilihan memakai posisi
  `fixed` di tengah bawah layar dan melebar rapi pada layar 640 px.
- `tests/Integration/QuestionWebRoutesTest.php`: daftar soal merender bilah
  dengan kelas `bulk-bar--floating`.
- `tests/Unit/WordQuestionImportServiceTest.php`: dua contoh soal berurutan
  dengan pembuka `Perhatikan beberapa tindakan berikut!` dan `Perhatikan
  pasangan berikut ini` terbaca sebagai dua soal pilihan ganda lengkap dengan
  lima opsi dan kuncinya.
- `tests/Unit/WordQuestionImportServiceTest.php`: daftar bernomor dengan
  pembuka netral `Berikut uraiannya:` juga tetap satu soal bila ada opsi dan
  kunci setelahnya.
- `tests/Unit/WordQuestionImportServiceTest.php`: daftar pasangan berhuruf
  kecil `a)` sampai `e)` terbaca sebagai isi batang soal, bukan opsi; pilihan
  A sampai E dan kunci C tetap terbaca.
- `tests/Unit/WordQuestionImportServiceTest.php`: tiga soal dengan kata
  `Pernyataan ... paling tepat` dan `Pernyataan tersebut kurang tepat karena`
  tetap terbaca sebagai pilihan ganda dengan lima opsi dan kunci B.
- `tests/Unit/QuestionImportServiceTest.php`: pola arah yang sama pada Excel
  tanpa kolom tipe menghasilkan PG, PG ganda, dan Benar/Salah sesuai arah
  kalimat serta kuncinya.
- `tests/Integration/ExamWebRoutesTest.php`: create jadwal diarahkan ke daftar
  kartu, pool Bank Soal terisi, token 6-8 karakter tampil di flash dan kartu,
  hash token cocok, dan halaman questions tidak menampilkan token.
- `tests/Unit/TokenServiceTest.php`: token huruf kecil dinormalisasi, token 4
  karakter ditolak saat diterbitkan maupun saat dipakai siswa.
- `tests/Integration/ExamWebRoutesTest.php`: dua kelas grade 12 dengan soal
  identik menghasilkan satu butir di pool, bukan dua butir berlipat.
- `tests/Unit/StudentExamEngineTest.php`: siswa kelas lain menerima butir
  bersama hasil Fix 82 tetapi tidak menerima butir khusus kelas lain.
- `tests/Integration/ExamWebRoutesTest.php`: hapus paksa jadwal aktif
  menghilangkan sesi dan jawaban, dan guru tidak bisa memakainya.
- `tests/Integration/MonitoringWebRoutesTest.php`: reset login mempertahankan
  jawaban dan memaksa logout, reset paksa mengosongkan jawaban serta nilai,
  penanda reset hanya berubah saat reset paksa, dan aksi massal menghormati
  pilihan sesi.

## Hasil Verifikasi

`php vendor/bin/phpunit` → `OK (333 tests, 1932 assertions)`, exit code 0
(snapshot saat fase ini; status terbaru ada di header).
`php bin/console migrate:status` → `UP-TO-DATE` dengan 11 migrasi terapan.

Migrasi baru yang wajib dipakai sebelum rilis:
`2026_11_27_000070_drop_session_option_source_fk.php` (lihat catatan 18),
`2026_11_29_000071_add_monitoring_session_indexes.php` (lihat catatan 44),
`2026_11_29_000072_store_local_timezone.php` (lihat catatan 48), dan
`2026_11_29_000073_remove_empty_seeded_class.php` (lihat catatan 54), dan
`2026_11_29_000074_rename_default_major_to_umum.php` (lihat catatan 60). Ambil
backup yang bisa dipulihkan sebelum menjalankan migrasi pada database produksi.

| 113 | [113](ARSIP-FIX.md#fix-113) | Preview impor: ringkasan validasi dipadatkan (judul + persentase satu baris, meter tipis, empat statistik bergaris pemisah, dua kolom di mobile); peringatan soal bermasalah jadi satu baris kompak dengan ikon kecil, salinan singkat, dan atribut `hidden` dinamis. | `questions/import_preview.php`, `QuestionWebRoutesTest.php` |
| 114 | [114](ARSIP-FIX.md#fix-114) | Preview impor: hapus seluruh panel Ringkasan Validasi dan statistik Total/Siap/Duplikat/Bermasalah; peringatan ringkas untuk soal yang perlu diperbaiki tetap tersedia. | `questions/import_preview.php`, `QuestionWebRoutesTest.php` |
| 115 | [115](ARSIP-FIX.md#fix-115) | Sapu label mapel ganda: kode yang hanya mengulang nama tidak ditampilkan dua kali; breadcrumb, judul, metadata, kartu mapel, alokasi soal, ekspor, dan laporan memakai `SubjectLabel::unique`/`differs`. Database lokal tanpa duplikat. Terdeploy 3 Des 2026. | `SubjectLabel.php`, `questions/index.php`, `folders.php`, `exams/questions.php`, `QuestionController.php`, `ReportController.php`, `SubjectLabelTest.php` |
| 116 | [116](ARSIP-FIX.md#fix-116) | Ujian wajib fullscreen di browser yang mendukung (pelanggaran dicatat); pengacakan soal dikelompokkan per tipe dengan urutan tetap PG → kompleks → benar/salah → menjodohkan → esai; portal siswa bergaya e-wallet. | `ExamService.php`, `layouts/student.php`, `student/exam.php` |
| 117 | [117](ARSIP-FIX.md#fix-117) | Dashboard siswa memakai kartu ringkasan gaya e-wallet dan tombol aksi cepat. | `student/dashboard.php` |
| 118 | [118](ARSIP-FIX.md#fix-118) | Kontras portal siswa diperbaiki; profil pindah ke navigasi bawah; modal token jadi partial; aksi ujian/riwayat dirapikan. | `layouts/student.php`, `student/exams.php`, `student/history.php`, `partials/token_modal.php` |
| 119 | [119](ARSIP-FIX.md#fix-119) | Dashboard siswa: statistik, grafik, pengumuman, kartu ujian; profil read-only dengan unggah foto; persetujuan tata tertib sebelum ujian. | `StudentExamController.php`, `student/dashboard.php`, `student/exams.php`, `student/profile.php`, `routes/web.php` |
| 120 | [120](ARSIP-FIX.md#fix-120) | Badge hitung mundur ujian mengambang di dashboard + pintasan cepat. | `student/dashboard.php` |
| 121 | [121](ARSIP-FIX.md#fix-121) | Blokir copy/paste/klik kanan/pintasan saat ujian dengan peringatan dan pencatatan; zoom teks A-/A+; zoom gambar soal; progres tombol Selesai. | `student/exam.php` |
| 122 | [122](ARSIP-FIX.md#fix-122) | Banner hitung mundur dipindah ke antara statistik dan grafik dashboard. | `student/dashboard.php` |
| 123 | [123](ARSIP-FIX.md#fix-123) | Hapus daftar ujian duplikat di dashboard siswa. | `student/dashboard.php` |
| 124 | [124](ARSIP-FIX.md#fix-124) | iOS/Safari tanpa Fullscreen API tidak terkunci; ujian langsung dimulai, kamera pengawas tetap aktif. | `student/exam.php` |
| 125 | [125](ARSIP-FIX.md#fix-125) | Pratinjau impor: tombol hapus baris terpilih dan hapus semua beserta endpoint pendukung. | `QuestionController.php`, `QuestionImportBatchHelper.php`, `import_preview.php`, `routes/web.php` |
| 126 | [126](ARSIP-FIX.md#fix-126) | Duplikat mengabaikan soal non-aktif; opsi timpa soal lama di pratinjau; sanitizer mengizinkan tag tabel agar tabel soal tampil. | `QuestionController.php`, `HtmlSanitizer.php`, `QuestionImport*Service.php`, `import_preview.php` |
| 127 | [127](ARSIP-FIX.md#fix-127) | Kuota soal acak dibagi proporsional per tipe: minimal 1 per tipe, sisa sesuai kapasitas, total tepat dan tidak melebihi stok; urutan tipe tetap. | `ExamService.php`, `StudentExamEngineTest.php` |
| 128 | [128](ARSIP-FIX.md#fix-128) | Perbaikan teknis situs publik: favicon, cache aset statis, header, sitemap, dan tautan Prestasi. | public/favicon.ico, .htaccess, public/index.php, app/Controllers/Site/SitemapController.php, app/Views/layouts/public.php, tes |
| 129 | [129](ARSIP-FIX.md#fix-129) | Tautan Kebijakan Privasi disembunyikan sementara karena halaman belum terbit (footer publik). | app/Controllers/Site/SiteController.php, app/Views/layouts/public.php, tes |
| 130 | [130](ARSIP-FIX.md#fix-130) | Request HEAD kini diperlakukan sebagai GET (pemantau uptime tidak salah 404). | app/Core/Router.php, tes |
| 131 | [131](ARSIP-FIX.md#fix-131) | Stabilkan tes uji concurrency dan monitoring lewat PHP_BINARY, cleanup fixture, siswa uji tetap. | tests/Integration/ExamSessionConcurrencyTest.php, tests/Integration/MonitoringWebRoutesTest.php, tes |
| 132 | [132](ARSIP-FIX.md#fix-132) | Transisi navigasi menu kini slide via View Transitions lintas dokumen (konten baru dari kanan, lama keluar ke kiri, 240 ms) + latar awal aman; fallback fade, reduced motion, restore posisi gulir sidebar. | `app/Views/layouts/public.php`, `app/Views/layouts/admin.php`, `app/Views/layouts/student.php`, `app/Views/auth/_shell.php`, `public/assets/css/site.css`, `public/assets/css/app.css`, `public/assets/css/auth.css`, `public/assets/js/app.js`, `public/sw.js`, `AdminTransitionAnimationTest.php` |
| 133 | [133](ARSIP-FIX.md#fix-133) | Peningkatan modul Tasmi' 11 fase: kehadiran peserta, laporan + CSV, pembatasan per wali, notifikasi siswa, pengaman hapus hari, siswa belum mendaftar, rubrik 4 aspek, badge sidebar, filter peserta, dan pengaman edit hasil terverifikasi (audit lama→baru, admin-only). | `TasmiController.php`, `TasmiRepository.php`, `TasmiRubric.php`, `Notify.php`, `NotificationRepository.php`, `NotificationController.php`, `jadwal-show.php`, `laporan.php`, `student/tasmi.php`, `student/notifikasi.php`, `layouts/admin.php`, `layouts/student.php`, `app.css`, `routes/web.php`, migrasi `000092`–`000094`, `TasmiWebRoutesTest.php` |
| 134 | [134](ARSIP-FIX.md#fix-134) | Pulihkan unduh template import siswa: `StudentController::downloadTemplate` yang hilang sejak `c5857ed` dikembalikan, plus `RouteHandlerResolutionTest` memastikan seluruh 274 handler rute benar-benar ada. Deploy sempat memotong file produksi menjadi 0 byte lewat FTPS; dipulihkan via cPanel dan terverifikasi SHA-256 MATCH. | `StudentController.php`, `RouteHandlerResolutionTest.php` |
| 135 | [135](ARSIP-FIX.md#fix-135) | Tasmi' multi-penilai: satu jadwal memuat beberapa guru penilai berkuota, siswa memilih penilai + melihat sisa kuota, kuota ditegakkan atomik. | `TasmiRepository.php`, `TasmiController.php` (admin/siswa), `jadwal.php`, `jadwal-show.php`, `student/tasmi.php`, migrasi `000095`, `TasmiWebRoutesTest.php` |
| 136 | [136](ARSIP-FIX.md#fix-136) | Navigasi tanpa kedip: progress bar tipis menggantikan overlay, transisi 160 ms, Speculation Rules prefetch/prerender, cache HTML `no-cache, private`, guard tombol kembali. | `app.js`, `app.css`, `site.css`, `layouts/*`, `public/index.php`, `sw.js`, controller unduhan, `AdminTransitionAnimationTest.php` |
| 137 | [137](ARSIP-FIX.md#fix-137) | Login siswa memakai NIS atau NISN dan PIN/password; username tidak lagi menjadi kredensial masuk. | `AuthController.php`, `auth/student-login.php`, `auth/_shell.php`, `AuthWebRoutesTest.php` |
| 138 | [138](ARSIP-FIX.md#fix-138) | Revisi login siswa jadi satu kolom: NIS, NISN, PIN, atau password. Sandi yang dipakai lebih dari satu akun ditolak. | `AuthController.php`, `SettingsController.php`, `auth/student-login.php`, `auth/_shell.php`, `AuthWebRoutesTest.php`, `SettingsWebRoutesTest.php` |
| 139 | [139](ARSIP-FIX.md#fix-139) | Login siswa berhenti mengulang daftar kredensial: lead kartu, lead samping, dan placeholder diganti kalimat biasa; label isian tetap satu-satunya daftar opsi. | `auth/student-login.php`, `auth/_shell.php` |
