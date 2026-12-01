# Catatan Perbaikan Fase 0 — Bugfix Kritikal

Tanggal: 16-30 November 2026
Status: Selesai, seluruh suite pengujian lulus (416 tests, 2319 assertions).
Catatan: dokumen instruksi `P2.2.md` sudah diarsipkan; aturan finalnya ada di
Fix 90, Fix 91, dan `DEPLOY.md`.

Fase 0 berisi perbaikan bug fungsional nyata dan celah otorisasi yang ditemukan
pada audit penuh platform (website sekolah + PPDB/SPMB + CBT). Setiap perbaikan
memiliki satu file catatan tersendiri di folder ini.

## Daftar Perbaikan

| # | File catatan | Ringkasan | Lokasi utama |
|---|---|---|---|
| 1 | [01-fix-route-media-question.md](01-fix-route-media-question.md) | Route `/media/question/{filename}` gagal 500 (signature mismatch) → gambar soal tidak tampil di ujian siswa | `QuestionMediaController.php` |
| 2 | [02-fix-teacher-scope-monitoring.md](02-fix-teacher-scope-monitoring.md) | Bug `$user` undefined + bypass `TeacherScope` pada 8 endpoint monitoring (reset, integritas, kamera, addTime, terminate, attendance) | `MonitoringController.php` |
| 3 | [03-fix-teacher-scope-report-recalculate.md](03-fix-teacher-scope-report-recalculate.md) | Guru bisa menghitung ulang nilai sesi ujian mapel lain | `ReportController.php` |
| 4 | [04-fix-exam-token-scope.md](04-fix-exam-token-scope.md) | Guru bisa melihat/menerbitkan/memutar/mencabut token ujian guru lain (termasuk plaintext token) | `ExamController.php` |
| 5 | [05-fix-route-token-shadow.md](05-fix-route-token-shadow.md) | Route legacy `AdminController::issueToken` membayangi route asli halaman token → form terbitkan token salah sasaran | `routes/web.php`, `AdminController.php` |
| 6 | [06-fix-media-copy-image.md](06-fix-media-copy-image.md) | `MediaService::copyImage()` selalu gagal → duplikat soal berbagi file gambar | `MediaService.php` |
| 7 | [07-fix-question-image-snapshot-guard.md](07-fix-question-image-snapshot-guard.md) | Edit soal menghapus file gambar yang masih dipakai sesi ujian berjalan | `QuestionController.php` |
| 8 | [08-hardening-crypto-app-key.md](08-hardening-crypto-app-key.md) | Fallback `APP_KEY` hardcoded → gagal keras di produksi | `Crypto.php`, `.env.example` |
| 9 | [09-cleanup-dead-code.md](09-cleanup-dead-code.md) | Hapus dead code (`LandingController`, `landing.php`, `exam.js`) dan `cookie*.txt` berisi session ID live | beberapa file |
| 10 | [10-hero-eyebrow-dinamis.md](10-hero-eyebrow-dinamis.md) | Eyebrow "Tahun Ajaran 2026/2027" hardcode → ikut pengaturan tahun ajaran aktif | `site/home.php` |
| 11 | [11-go-live-hardening.md](11-go-live-hardening.md) | Kesiapan go-live: rate limit per akun, sesi ujian, skema URL HTTPS, seeder aman produksi, backup via POST+CSRF, template `.env` produksi, bersih-bersih storage | beberapa file |
| 12 | [12-fase-2-password-siswa.md](12-fase-2-password-siswa.md) | Password awal siswa acak (bukan NIS), unduhan kredensial sekali, tambah siswa manual aman, tanpa paksaan ganti password | beberapa file |
| 13 | [13-fase-3-ppdb-produksi.md](13-fase-3-ppdb-produksi.md) | PPDB produksi: sandi awal acak, Turnstile wajib di produksi (gagal-tertutup), validasi unggah dokumen | beberapa file |
| 14 | [14-fase-4-operasional.md](14-fase-4-operasional.md) | Operasional kode: backup CLI + rotasi, heartbeat scheduler, status cron di health, refactor backup | beberapa file |
| 15 | [15-fase-5-konten-branding.md](15-fase-5-konten-branding.md) | Konten & branding: samakan nama app, seed konten draf, teacher import password acak, panduan | beberapa file |
| 16 | [16-tampil-password-admin.md](16-tampil-password-admin.md) | Kolom Password di Data Siswa/Data Guru portal admin: salinan terenkripsi, tampil/disembunyikan, hanya admin | beberapa file |
| 17 | [17-fix-exam-status-publish.md](17-fix-exam-status-publish.md) | Tidak ada UI untuk mengubah draft → published: tombol Publikasikan/Arsipkan + validasi status | `exams/index.php`, `ExamController.php` |
| 18 | [18-fix-question-option-snapshot-fk.md](18-fix-question-option-snapshot-fk.md) | FK snapshot opsi menghalangi edit soal yang sudah dipakai ujian; migrasi lepas FK | migrasi `000070`, `QuestionRepository.php` |
| 19 | [19-fix-monitoring-reset-selected-param-order.md](19-fix-monitoring-reset-selected-param-order.md) | Reset terpilih guru tidak berfungsi karena urutan bind parameter terbalik | `MonitoringController.php` |
| 20 | [20-fix-token-expiry-timezone.md](20-fix-token-expiry-timezone.md) | `expires_at` token ditulis jam WIB tapi dibaca sebagai UTC; konversi ke UTC + tampilan WIB | `TokenService.php`, `ExamController.php`, `tokens.php` |
| 21 | [21-fix-monitoring-integrity-xss-menu.md](21-fix-monitoring-integrity-xss-menu.md) | Stored XSS pada log integritas lewat `innerHTML`, dan menu aktif detail monitoring salah | `monitoring/show.php` |
| 22 | [22-audit-manajemen-soal-lanjutan.md](22-audit-manajemen-soal-lanjutan.md) | Dokumen induk status audit Manajemen Soal: 9 temuan selesai semua, tanpa backlog | `docs/fixes/` |
| 23 | [23-fix-exam-create-scope-init.md](23-fix-exam-create-scope-init.md) | `$scopedSubjectIds` dipakai sebelum didefinisikan saat create ujian; inisialisasi + tes teacher-scope | `ExamController.php` |
| 24 | [24-fix-exam-card-token-link.md](24-fix-exam-card-token-link.md) | Kartu jadwal tidak punya jalur ke halaman kelola token; ikon tautan ditambah | `exams/index.php` |
| 25 | [25-fix-hide-majors-sidebar-menu.md](25-fix-hide-majors-sidebar-menu.md) | Menu "Data Jurusan" masih tampil walau FASE-3 menghapusnya; route lama tetap dipertahankan | `layouts/admin.php` |
| 26 | [26-fix-exam-pagination-duplicate.md](26-fix-exam-pagination-duplicate.md) | `.exam-pagination` didefinisikan dua kali dan saling menimpa; disatukan tanpa mengubah tampilan + cache-buster css | `app.css`, `layouts/admin.php`, `layouts/student.php` |
| 27 | [27-audit-cbt-ujian-lanjutan.md](27-audit-cbt-ujian-lanjutan.md) | Audit ulang penuh CBT/Ujian: 7 temuan (tanggal invalid 500, alokasi soal lintas mapel, scope form edit, rate-limit pengawasan/proctor, MIME WebP, JS nama peserta, 404 koreksi esai) | `TokenService.php`, `ExamController.php`, `CheatEventService.php`, `ProctorShotService.php`, `MonitoringController.php`, `StudentExamController.php`, `ReportController.php`, `monitoring/show.php` |
| 28 | [28-audit-manajemen-soal-integrasi-fitur.md](28-audit-manajemen-soal-integrasi-fitur.md) | Audit ulang Manajemen Soal: editor pembahasan & tombol Saran AI, duplikat/ekspor topik, validasi mapel-kelas, TTL batch import, draf form | `_form.php`, `QuestionController.php`, `QuestionRepository.php`, `QuestionExportService.php`, `QuestionImportService.php` |
| 29 | [29-tata-letak-kartu-bank-soal-3-kolom.md](29-tata-letak-kartu-bank-soal-3-kolom.md) | Kartu folder Bank Soal dari 4 kolom menjadi 3 kolom, jarak lebih longgar, ruang bawah ditambah, tinggi kartu mengikuti tinggi layar, header biru + badge kuning, baris Dibuat/Status, tombol Lihat/Edit; cache-buster CSS `20261127f` | `app.css`, `layouts/admin.php`, `layouts/student.php` |
| 30 | [30-fix-confirm-modal-backdrop-shift.md](30-fix-confirm-modal-backdrop-shift.md) | Overlay dialog konfirmasi bergeser/font jadi blur: hapus `backdrop-filter` dan animasi, dialog tidak mengubah scrollbar/lebar konten; cache-buster `20261127i` | `app.js`, `app.css`, `layouts/admin.php`, `layouts/student.php` |
| 31 | [31-import-soal-kartu-bank-soal.md](31-import-soal-kartu-bank-soal.md) | Tombol Import Soal di kartu mapel belum membawa `subject_id`; prefill juga hilang saat batal dari pratinjau | `folders.php`, `QuestionController.php`, `import_preview.php`, `QuestionWebRoutesTest.php` |
| 32 | [32-tampilan-import-bank-soal.md](32-tampilan-import-bank-soal.md) | Tampilan Import Bank Soal: tombol pilih file dan pratinjau jelas, teks ringkas, template Word ditambahkan di samping Excel; cache-buster `20261127j` | `import.php`, `import_preview.php`, `app.css`, `WordQuestionImportService.php`, `QuestionController.php`, `routes/web.php`, tes |
| 33 | [33-jarak-back-link-import-bank-soal.md](33-jarak-back-link-import-bank-soal.md) | Tautan `Kembali ke Bank Soal` terlalu dekat dengan judul; tautan dibuat flex scoped dan jaraknya naik jadi 14 px tanpa mengubah halaman lain; cache-buster `20261127k` | `import.php`, `app.css`, `layouts/admin.php`, `layouts/student.php`, `QuestionWebRoutesTest.php` |
| 34 | [34-hapus-pembahasan-dari-template-import.md](34-hapus-pembahasan-dari-template-import.md) | Kolom dan contoh `pembahasan` dihapus dari template Excel serta dua baris `Pembahasan:` dihapus dari template Word; parser berkas lama tetap kompatibel | `QuestionImportService.php`, `WordQuestionImportService.php`, `QuestionImportServiceTest.php`, `WordQuestionImportServiceTest.php` |
| 35 | [35-format-import-urutan-jenis-soal-dan-posisi-tombol-kembali.md](35-format-import-urutan-jenis-soal-dan-posisi-tombol-kembali.md) | Format impor jadi tabel mudah dipindai, tabel bank soal diurutkan PG, Benar/Salah, lalu Esai, dan tautan kembali dipindah ke kanan atas sejajar judul; cache-buster `20261127l` | `import.php`, `app.css`, `QuestionTypes.php`, `QuestionRepository.php`, dua service template, tes |
| 36 | [36-contoh-benar-salah-template-import.md](36-contoh-benar-salah-template-import.md) | Contoh Benar/Salah dilengkapi menjadi dua kunci, `SALAH` dan `BENAR`, di template Excel dan Word; kartu `Format cepat` ikut memberi contoh pendek | `import.php`, `QuestionImportService.php`, `WordQuestionImportService.php`, tes |
| 37 | [37-auto-format-rumus-dan-arab-saat-import.md](37-auto-format-rumus-dan-arab-saat-import.md) | Rumus MTK/IPA dan teks Arab terbaca otomatis saat import tanpa petunjuk baru: teks polos jadi HTML aman, Arab dapat arah tulis, kunci jawaban rumus tetap cocok; cache-buster `20261127m` | `MathText.php`, `HtmlSanitizer.php`, `QuestionImportService.php`, `DocxReader.php`, `GradingService.php`, `app.css`, tes |
| 38 | [38-audit-lihat-edit-soal.md](38-audit-lihat-edit-soal.md) | Audit Lihat/Edit Soal: rumus terbaca di daftar, pembahasan tampil di pratinjau, draf edit tidak menimpa identitas atau bocor, mapel/kelas nonaktif tetap terpilih, area sentuh 44 px; cache-buster `20261127n` | `HtmlSanitizer.php`, `GradingService.php`, `QuestionController.php`, `_preview_modal.php`, `index.php`, `edit.php`, `app.css`, tes |
| 39 | [39-sembunyikan-folder-umum-kosong.md](39-sembunyikan-folder-umum-kosong.md) | Folder `Umum (Tanpa Kelas)` tidak muncul saat kosong, tetap muncul saat masih menyimpan soal tanpa kelas; cache-buster `20261127n` saat itu | `QuestionController.php`, `QuestionWebRoutesTest.php` |
| 40 | diarsipkan → [41-font-tabel-semua-menu.md](41-font-tabel-semua-menu.md) | Header tabel sub folder Bank Soal naik dari 10 px menjadi 12 px; cakupan scoped ini sudah digabung ke Fix 41 | `app.css`, layout admin, layout siswa |
| 41 | [41-font-tabel-semua-menu.md](41-font-tabel-semua-menu.md) | Ukuran font tabel dinaikkan di semua menu: isi 13,5 px dan header 12 px, termasuk ponsel dan tabel integritas; cache-buster `20261127p` | `app.css`, layout admin, layout siswa |
| 42 | [42-modal-jadwal-ujian-padat-rapih.md](42-modal-jadwal-ujian-padat-rapih.md) | Modal Jadwal Ujian dipadatkan jadi grid tiga kolom, reset `$locked`/`$fieldPrefix` agar form create tidak disable, area sentuh 44 px di ponsel; cache-buster `20261127q` | `index.php`, `_form_fields.php`, `app.css`, layout admin, layout siswa, `ExamWebRoutesTest` |
| 43 | [43-audit-jadwal-ujian-validasi-dan-pengamanan.md](43-audit-jadwal-ujian-validasi-dan-pengamanan.md) | Sisa 13 temuan audit Jadwal Ujian: validasi kelas/batas server, publish aman, token hanya tampil sekali, rate-limit tebakan, guard sesi aktif antar-TOR, rotasi transaksional, status kedaluwarsa, audit token awal | `ExamController.php`, `ExamRepository.php`, `ExamService.php`, `TokenService.php`, `StudentExamController.php`, `TokenAttemptLimiter.php`, views exams, tes |
| 44 | [44-audit-monitoring-akurasi-dan-pengamanan.md](44-audit-monitoring-akurasi-dan-pengamanan.md) | Audit Monitoring: sesi terakhir per siswa, scope siswa belum mulai, filter mapel konsisten, poll ringan, batas waktu add-time/reset, presensi dan reset massal valid, checkbox massal sesuai status, indeks sesi baru | `MonitoringController.php`, `MonitoringService.php`, `monitoring/index.php`, migrasi `000071`, schema, tes |
| 45 | [45-backup-harian-dan-panduan-restore.md](45-backup-harian-dan-panduan-restore.md) | Backup harian lengkap: dump database + arsip uploads/proctor + manifest SHA-256 + rotasi + restore berkas aman, penjadwalan cron/Task Scheduler, dan panduan restore | `BackupBundleService.php`, `bin/backup-daily`, `bin/console`, `scripts/`, `docs/BACKUP-RESTORE.md`, tes |
| 48 | [48-semua-waktu-lokal-wib.md](48-semua-waktu-lokal-wib.md) | Semua waktu aplikasi memakai Asia/Jakarta tanpa konversi runtime: sesi MySQL `+07:00`, `NOW()` menggantikan `UTC_TIMESTAMP()`, helper `LocalTime`, migrasi data sekali jalan `000072`, dan zona default PHP untuk web, CLI, serta tes. Menggantikan pendekatan Fix 46/47 yang menyimpan UTC lalu mengonversi saat ditampilkan | `Database.php`, `LocalTime.php`, `TokenService.php`, seluruh service/controller, `schema.sql`, migrasi `000010`/`000020`/`000072`, `bin/console`, `bin/backup-daily`, `phpunit.xml`, tes |
| 49 | [49-audit-leger-nilai.md](49-audit-leger-nilai.md) | Audit Leger Nilai: skor disetarakan ke 100 memakai `max_score` sesi, percobaan terbaik dipilih berdasarkan persentase, `class_id` divalidasi, judul sheet XLSX aman, dan header kolom memakai kode serta judul ujian | `ReportController.php`, `leger.php`, `CbtFeaturesWebRoutesTest.php` |
| 52 | [52-kembalikan-leger-tanpa-tab.md](52-kembalikan-leger-tanpa-tab.md) | Leger Nilai dikembalikan ke tampilan Fix 49: satu matriks dengan dropdown `Pilih Kelas`, tanpa tab. Membatalkan arah Fix 50/51. Perbaikan tes token deterministik tetap dipertahankan | `ReportController.php`, `leger.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php`, `00-INDEX.md` |
| 53 | [53-leger-rekap-mapel-dan-nilai-rapor.md](53-leger-rekap-mapel-dan-nilai-rapor.md) | Leger Nilai menjadi satu tabel ringkas per kelas: satu kolom per mapel, `Rata-rata` nilai ujian, dan `Nilai Rapor` sebagai rata-rata nilai akhir mapel. Ekspor mengikuti tabel dan fixture tes diisolasi | `ReportController.php`, `leger.php`, `CbtFeaturesWebRoutesTest.php` |
| 54 | [54-hapus-kelas-seeder-kosong.md](54-hapus-kelas-seeder-kosong.md) | Kelas seeder `XII-MIPA-1` yang kosong dihapus permanen. Seeder tidak membuat kelas itu lagi, dan migrasi `000073` menghapus kelas lama hanya bila benar-benar tidak dipakai | `DatabaseSeeder.php`, migrasi `000073`, `DEPLOY.md` |
| 55 | [55-leger-gaya-ringkas-kpi-status-pdf.md](55-leger-gaya-ringkas-kpi-status-pdf.md) | Leger Nilai mengikuti gaya `visual/view_leger_nilai.png` tanpa tab: kartu statistik, header mapel berkelompok, pencarian, status kelengkapan, pagination, PDF, dan pratinjau | `ReportController.php`, `leger.php`, `routes/web.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php`, `ReportWebRoutesTest.php` |
| 56 | [56-perkecil-filter-dan-stat-leger.md](56-perkecil-filter-dan-stat-leger.md) | Dropdown kelas dan kartu statistik Leger diperkecil lewat modifier `filter-card--leger` dan `stats-grid--leger`, agar fokus tetap pada tabel | `leger.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php` |
| 57 | [57-seimbangkan-tinggi-filter-leger.md](57-seimbangkan-tinggi-filter-leger.md) | Tinggi search-box dan dropdown kelas Leger disamakan lewat satu variabel `--leger-control-h`, termasuk sudut, latar, dan panah dropdown | `app.css`, layout |
| 58 | [58-hapus-label-zona-hasil-ujian-dan-pindah-tombol-leger.md](58-hapus-label-zona-hasil-ujian-dan-pindah-tombol-leger.md) | Label `(ASIA/JAKARTA)` dihapus dari kolom waktu selesai Hasil Ujian (tabel, Excel, PDF); tombol unduh Leger selalu tampil dan aktif di kanan, sejajar baris judul pada baris yang sama seperti Hasil Ujian (`flex-wrap: nowrap`), sub teks dua baris, ekspor tanpa kelas redirect dengan pesan; cache-buster `20261129h` | `results.php`, `ReportController.php`, `leger.php`, `app.css`, layout, `ReportWebRoutesTest.php`, `CbtFeaturesWebRoutesTest.php` |
| 59 | [59-fix-tombol-simpan-pengaturan.md](59-fix-tombol-simpan-pengaturan.md) | Tombol `Simpan Perubahan` tidak merespons karena form cadangan bersarang di form pengaturan; tombol cadangan dipindah ke form eksternal lewat atribut `form`, unggah logo dan favicon kembali tersimpan | `settings.php`, `SettingsWebRoutesTest.php`, `00-INDEX.md` |
| 60 | [60-jurusan-default-umum.md](60-jurusan-default-umum.md) | Data jurusan bawaan diganti dari MIPA menjadi Umum. Migrasi `000074` mengganti kode lama atau menggabungkan referensi bila kedua kode ada, seeder dan template impor mengikuti `UMUM` | `DatabaseSeeder.php`, migrasi `000074`, `MasterDataImportService.php`, `StudentImportService.php`, `MajorRepositoryTest.php` |
| 61 | [61-perpindahan-menu-admin-halus.md](61-perpindahan-menu-admin-halus.md) | Hentakan saat pindah menu panel admin dikurangi: fade konten 0,12 detik tanpa pergeseran, dukungan `prefers-reduced-motion`, cache-buster aset diperbarui | `app.css`, layout admin/siswa, `AdminTransitionAnimationTest.php` |
| 62 | [62-unggah-gambar-langsung-tampil.md](62-unggah-gambar-langsung-tampil.md) | Pratinjau gambar tampil otomatis di luar tombol berkas, URL gambar memakai penanda waktu agar tidak tersimpan di cache, notifikasi sukses hanya bila seluruh berkas tersimpan, dan path foto konsisten | `app.js`, `app.css`, `SchoolProfile.php`, controller unggah, view terkait, `UploadVisibilityTest.php` |
| 63 | [63-import-soal-gagal-tetap-di-halaman-import.md](63-import-soal-gagal-tetap-di-halaman-import.md) | Kegagalan import tidak lagi menuju halaman 422: alasan spesifik ditampilkan di halaman import, berkas Word yang masih terbaca disimpan sementara untuk dibaca ulang dengan mapel lain, dan teks tanpa pola nomor diselamatkan sebagai soal esai | `QuestionController.php`, `WordQuestionImportService.php`, `DocxReader.php`, `QuestionImportService.php`, view import, tes import |
| 64 | [64-batas-upload-dan-deteksi-tipe-soal.md](64-batas-upload-dan-deteksi-tipe-soal.md) | Batas unggah dinaikkan ke 64 MB via `.htaccess`/`user.ini`/`MAX_UPLOAD_MB`; ke-enam tipe soal dikenali otomatis dari penanda `[PG]`, opsi, dan kunci untuk Word maupun Excel, kolom tipe Excel jadi opsional | `UploadLimits.php`, `QuestionTypes.php`, `WordQuestionImportService.php`, `QuestionImportService.php`, `.htaccess`, `user.ini`, view import, tes import |
| 65 | [65-deteksi-mapel-dan-tipe-soal-lebih-dalam.md](65-deteksi-mapel-dan-tipe-soal-lebih-dalam.md) | Mapel PJOK dari nama berkas tidak lagi kalah oleh kop dokumen SEJARAH; deteksi memakai nama berkas, properti docx, kop, dan judul, lalu memberi catatan konflik. Tipe soal ditebak lebih dalam dari kata kunci soal; kode mapel Excel jadi opsional | `SubjectMatcher.php`, `WordQuestionImportService.php`, `QuestionImportService.php`, view import, tes import |
| 66 | [66-sembunyikan-penjelasan-import.md](66-sembunyikan-penjelasan-import.md) | Judul dan paragraf penjelas panjang pada halaman import dihapus; form, pilihan mapel/kelas, area unggah, dan tautan template tetap ada | view import, `QuestionWebRoutesTest.php` |
| 67 | [67-sembunyikan-format-cepat.md](67-sembunyikan-format-cepat.md) | Panduan "Format cepat" di sidebar halaman import dihapus karena sudah tersedia di template; kartu unduhan template tetap ada | view import, `QuestionWebRoutesTest.php` |
| 68 | [68-template-import-tahan-salah-format.md](68-template-import-tahan-salah-format.md) | Parser Excel mencari lembar/header data di semua sheet sehingga template yang disimpan dari lembar Petunjuk tetap terbaca; kedua template diperjelas, contoh Word memakai kunci inline | `QuestionImportService.php`, `WordQuestionImportService.php`, tes import |
| 69 | [69-format-word-tanpa-penanda-tipe.md](69-format-word-tanpa-penanda-tipe.md) | Format Word alternatif tanpa penanda tipe didukung: penanda area soal memisahkan petunjuk, `Nomor 1` dikenali, enam tipe tetap terdeteksi otomatis | `WordQuestionImportService.php`, `Template_Soal_CBT.docx`, tes import |
| 70 | [70-format-template-excel-word-diperbarui.md](70-format-template-excel-word-diperbarui.md) | Template Word bawaan memakai format tanpa penanda tipe (halaman 1 petunjuk, halaman 2 area soal, 6 contoh otomatis); petunjuk Excel menambahkan deteksi otomatis untuk kolom `tipe_soal` | `WordQuestionImportService.php`, `QuestionImportService.php`, tes import |
| 71 | [71-opsi-jawaban-word-mengikuti-huruf-asli.md](71-opsi-jawaban-word-mengikuti-huruf-asli.md) | Opsi Word tidak lagi diberi huruf ulang atau kehilangan karakter awal: huruf asli dipertahankan, numbering otomatis Word terbaca utuh, huruf ganda memunculkan peringatan | `WordQuestionImportService.php`, tes import |
| 72 | [72-tampilan-pratinjau-import.md](72-tampilan-pratinjau-import.md) | Pratinjau import disusun ulang sebagai ringkasan keputusan: metrik tiga kolom, meter validasi, panel catatan, header tabel, opsi berkunci, dan kartu konfirmasi; semua inline style dihapus, area sentuh ponsel 44 px, cache-buster CSS `20261130a` | `import_preview.php`, `app.css`, layout, tes pratinjau |
| 73 | diarsipkan → [74-halaman-mapel-bank-soal-disederhanakan.md](74-halaman-mapel-bank-soal-disederhanakan.md) | Versi antara: tombol `Buat Soal Baru` dan dropdown `Pilih Kelas`; kontrol dropdown sudah dihapus di Fix 74 | `class_folders.php`, `app.css`, layout, tes Bank Soal |
| 74 | [74-halaman-mapel-bank-soal-disederhanakan.md](74-halaman-mapel-bank-soal-disederhanakan.md) | Halaman mapel Bank Soal disederhanakan: meta dan deskripsi mapel, ringkasan `Total soal`/`Soal aktif`/`Sub folder terisi`, `Lihat semua soal`, dan `Pilih Kelas` dihapus; `Buat Soal Baru` dan tabel subfolder tetap ada, cache-buster CSS `20261130c` | `class_folders.php`, `app.css`, layout, tes Bank Soal |
| 75 | [75-pernyataan-bernomor-tidak-jadi-soal-baru.md](75-pernyataan-bernomor-tidak-jadi-soal-baru.md) | Daftar pernyataan bernomor setelah kalimat `Perhatikan Pernyataan berikut!` tidak lagi dipecah menjadi soal baru; seluruh butir masuk satu batang soal beserta opsi dan kuncinya | `WordQuestionImportService.php`, tes import Word |
| 76 | [76-redirect-import-ke-kelas-tujuan.md](76-redirect-import-ke-kelas-tujuan.md) | Setelah import berhasil, aplikasi diarahkan ke daftar soal kelas tujuan atau ke sub folder mapel, bukan ke dashboard Bank Soal | `QuestionController.php`, dua service import, tes route |
| 77 | [77-bilah-aksi-pilihan-mengambang.md](77-bilah-aksi-pilihan-mengambang.md) | Bilah aksi saat checkbox dicentang mengambang di tengah bawah layar dan tidak menggeser tabel; cache-buster CSS `20261130d` | `questions/index.php`, `monitoring/index.php`, `app.css`, layout, tes |
| 78 | [78-deteksi-urutan-dalam-satu-soal.md](78-deteksi-urutan-dalam-satu-soal.md) | Daftar bernomor di dalam soal dikenali dari struktur nomor, pertanyaan, opsi, dan kunci tanpa bergantung pada kata pembuka tertentu; butir tidak lagi dipecah jadi esai terpisah | `WordQuestionImportService.php`, tes import Word |
| 79 | [79-daftar-huruf-kecil-dalam-satu-soal.md](79-daftar-huruf-kecil-dalam-satu-soal.md) | Butir `a)` sampai `e)` di dalam soal tidak lagi salah dikenali sebagai opsi A-E; huruf kecil dijadikan bagian batang soal, sedangkan opsi huruf besar tetap menjadi pilihan jawaban | `WordQuestionImportService.php`, tes import Word |
| 80 | [80-arah-soal-menentukan-tipe.md](80-arah-soal-menentukan-tipe.md) | Kata `Pernyataan` tidak lagi memicu Benar/Salah bila soal mengarah ke pilihan jawaban; arah kalimat, bentuk opsi, dan kunci huruf dibaca bersama untuk PG, PG ganda, Benar/Salah, dan tipe lain di Word maupun Excel | `WordQuestionImportService.php`, `QuestionImportService.php`, dua tes import |
| 81 | [81-jadwal-buat-kartu-token-sinkron.md](81-jadwal-buat-kartu-token-sinkron.md) | Create jadwal langsung membuat kartu, menyinkron soal Bank Soal per kelas, menampilkan token 6-8 karakter di kartu, dan tidak lagi mengarah ke `Alokasi Bank Soal` atau `Token Ujian` | `ExamController.php`, `TokenService.php`, dua view exams, dua tes |
| 82 | [82-kelas-12-soal-digabungkan.md](82-kelas-12-soal-digabungkan.md) | Soal identik di XII A dan XII B digabungkan saat jadwal dibuat, sehingga kelas 12 mendapat satu set 45 butir, bukan 90 butir berlipat | `ExamController.php`, satu tes integrasi |
| 83 | [83-isolasi-soal-reset-hapus-paksa.md](83-isolasi-soal-reset-hapus-paksa.md) | Sesi baru hanya menerima soal kelasnya dan soal bersama hasil penggabungan, jadwal aktif bisa dihapus paksa, serta Monitoring bisa reset login atau reset paksa tanpa mengeluarkan siswa dari jadwal | `ExamService.php`, `Auth.php`, `MonitoringService.php`, `ExamRepository.php`, enam tes |
| 84 | [84-kartu-jadwal-ujian-samakan-bank-soal.md](84-kartu-jadwal-ujian-samakan-bank-soal.md) | Kartu Jadwal Ujian mengikuti Bank Soal: 3 kartu per baris, jarak 14 px, tinggi mengikuti sisa layar, dan isi kartu tersebar rata; paginasi 12 kartu per halaman tetap ada; cache-buster CSS `20261130e` | `app.css`, layout admin dan siswa, `ExamCardLayoutTest.php`, `AdminTransitionAnimationTest.php` |
| 85 | [85-penjagaan-published-exam-pool-dan-force-delete.md](85-penjagaan-published-exam-pool-dan-force-delete.md) | P0.1: ujian `published` tidak boleh disimpan dengan bank soal kosong. P0.2: hapus paksa dinonaktifkan untuk ujian published atau yang punya riwayat pengerjaan; arsip tetap normal. Tanpa migrasi/data. | `ExamController.php`, `exams/index.php`, `ExamWebRoutesTest.php` |
| 86 | [86-guard-leger-scope-soal-terbit-dan-proctor-reset.md](86-guard-leger-scope-soal-terbit-dan-proctor-reset.md) | P1.3: Leger/export hanya untuk admin, wali kelas, atau guru dengan ujian scoped di kelas. P1.4: soal dalam pool ujian terbit tidak bisa dinonaktifkan via toggle/bulk. P1.5: resetHard hapus file proctor setelah DB commit. | `ReportController.php`, `QuestionRepository.php`, `QuestionController.php`, `MonitoringService.php` |
| 87 | [87-published-exam-lock.md](87-published-exam-lock.md) | P1.6: Published Exam Lock. Published hanya boleh perpanjang `closes_at` (termasuk saat ada sesi aktif), perubahan struktural wajib Draft→Edit→Publish, riwayat selesai mengunci struktural dan mencegah kembali ke Draft. Audit `exams.extend_close`. | `ExamController.php`, `ExamRepository.php`, `exams/edit.php`, `_form_fields.php`, `_edit_modal.php`, `Request.php` |
| 88 | [88-guard-dependensi-hapus-master-data.md](88-guard-dependensi-hapus-master-data.md) | P2.3: Guard dependensi hapus master data (siswa/guru/kelas/mapel/jurusan). Lock FOR UPDATE + recheck dependensi dalam transaksi, PPDB accept atomik, FK RESTRICT ditangani rollback+422 jelas. | `*Controller.php`, `*Repository.php`, admin master views, PPDB accept, P2.3 tests |
| 89 | [89-guard-sesi-ganda-exam-session.md](89-guard-sesi-ganda-exam-session.md) | P2.1: Guard sesi ganda `exam_sessions`. Lock siswa FOR UPDATE + recheck exam_id+student_id, lock exam hanya saat create sesi baru, snapshot atomik rollback, max_attempts/cancelled dipertahankan. | `ExamService.php`, `ExamSessionConcurrencyTest.php` |
| 90 | [90-import-soal-dedupe.md](90-import-soal-dedupe.md) | P2.2: Deteksi duplikat import soal di preview dan commit untuk Excel/CSV dan Word. Bandingkan mapel/kelas/tipe/teks/opsi/kunci/gambar, lewati duplikat, catat jumlah diimpor dan dilewati. Tanpa migrasi. Terdeploy 1 Des 2026. | `QuestionImportFingerprint.php`, `QuestionImportDuplicateDetector.php`, dua service import, preview, tes |
| 91 | [91-import-p22-tahap-1-5.md](91-import-p22-tahap-1-5.md) | P2.2 Tahap 1–5: pool multi-rombel `bankPool()` (soal Umum tanpa duplikasi), parser DOCX/Word/Excel (AlternateContent, tabel 3 kolom, baris kosong, needs_fix), dedupe lintas rombel `grade_level+academic_year` + `GET_LOCK`, pratinjau terpadu + edit baris batch via route baru, template & stabilitas tes. Terdeploy 1 Des 2026. | `ExamController`, `DocxReader`, dua service import, `QuestionImportBatchHelper`, `import_preview.php`, `routes/web.php`, tes |
| 92 | [92-modal-create-jadwal-terkunci.md](92-modal-create-jadwal-terkunci.md) | Modal "Buat Jadwal Baru" jadi terkunci (semua field disabled, hanya Waktu Tutup aktif) setelah ada ujian terbit: `$hardLocked`/`$publishedLocked` dari modal edit bocor ke modal create (regresi Fix 87). Reset keduanya sebelum render create + tes regresi. Terdeploy 1 Des 2026. | `exams/index.php`, `ExamWebRoutesTest.php` |
| 93 | [93-folder-kelas-sejajar-gabung.md](93-folder-kelas-sejajar-gabung.md) | Sub folder kelas sejajar (XII A+B) digabung jadi satu folder, filter kelas melebar ke seluruh rombel sejajar, dan `bankPool()` ikut menyerap soal rombel saudara sehingga jadwal per kelas tidak pernah kosong walau impor hanya sekali. Dedupe P2.2 tetap berlaku. Lanjutan 93b: dropdown import gabung. Lanjutan 93c: semua pilihan kelas menu soal berlabel nama jenjang ("XII"); data kelas tetap di Data Kelas. Terdeploy 1 Des 2026. | `QuestionController`, `ExamController`, `QuestionRepository`, `class_folders.php`, `import.php`, `_form.php`, `folders.php`, tes |
| 94 | [94-resync-ganti-mapel-dan-label-alokasi.md](94-resync-ganti-mapel-dan-label-alokasi.md) | Audit Bank Soal→Jadwal→Monitoring: ganti mapel jadwal kini resync bank soal + flash jumlahnya (dulu pool terhapus senyap); halaman Alokasi Bank Soal dapat kolom Kelas berlabel jenjang romawi/Umum. Support `GradeLabel` dipakai bersama. Monitoring/laporan per rombel dinyatakan benar. Terdeploy 1 Des 2026. | `ExamController`, `QuestionController`, `exams/questions.php`, `GradeLabel.php`, tes |
| 95 | [95-kartu-jadwal-token-modal.md](95-kartu-jadwal-token-modal.md) | Kartu jadwal: 4 ikon pintasan dipangkas jadi 1 (token→modal); alokasi via judul kartu, monitoring via sidebar, rekap via dropdown "Buka Rekap Ujian" di Hasil Ujian. Modal token sederhana (token + Salin + Token Baru/Terbitkan), redirect ke daftar jadwal. Terdeploy 1 Des 2026. | `exams/index.php`, `_token_modal.php`, `ExamController`, `ReportController`, `results.php`, tes |
| 96 | [96-ui-kartu-modal-jadwal.md](96-ui-kartu-modal-jadwal.md) | Penyempurnaan UI jadwal: baris token kartu = klik-salin langsung; modal token padat + info masa berlaku/pemakaian; label mapel tanpa kode dobel (`SubjectLabel`); Waktu Tutup otomatis Buka+Durasi; layout Pengaturan satu baris, Batas berdampingan, Kelas rapat. Cache-buster `20261201b`. Terdeploy 1 Des 2026. | `_form_fields.php`, `_token_modal.php`, `exams/index.php`, `ExamController`, `SubjectLabel.php`, `app.css`, layouts, tes |
| 97 | [97-judul-tab-menu-aktif.md](97-judul-tab-menu-aktif.md) | Judul tab browser dinamis `{Menu} \| {Nama Aplikasi}` mengikuti `$activeMenu` (peta 33 kunci di layout admin + 4 di student); perbaiki clobber `$title` di loop kartu jadwal. Halaman auth/error sudah memakai pola serupa. Terdeploy 1 Des 2026. | `layouts/admin.php`, `layouts/student.php`, `exams/index.php`, tes |
| 98 | [98-modal-kartu-jadwal-rapi.md](98-modal-kartu-jadwal-rapi.md) | Putaran 2 UI jadwal: modal create/edit `is-lg` 760px + panel flat modern; header kartu teks besar & ikon kunci rata tengah; jarak tombol status seimbang; kartu baris Soal menampilkan rincian per tipe (Pilgan 3 · Benar/Salah 1 · Esai 1). Cache-buster `20261201c`. Terdeploy 1 Des 2026. | `ExamController`, `exams/index.php`, `_edit_modal.php`, `app.css`, layouts, tes |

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
