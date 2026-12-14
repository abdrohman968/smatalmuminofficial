# Arsip Catatan Fix 01â€“98

Dokumen ini menggantikan catatan per-fix yang sudah dikonsolidasikan.
Ringkasan diambil dari `00-INDEX.md` sebelum penghapusan berkas asli.
Aturan yang masih mengikat ada di `ATURAN-TETAP.md`; status dan bukti deploy
terkini ada di `DEPLOY.md`. Fix 46, 47, 50, dan 51 sudah dihapus lebih awal
dan sengaja tidak dimasukkan.

## Fase 0 â€” bugfix kritikal dan fondasi

<a id="fix-1"></a>
### Fix 1 â€” fix route media question
- Ringkasan: Route `/media/question/{filename}` gagal 500 (signature mismatch) â†’ gambar soal tidak tampil di ujian siswa
- Lokasi utama: `QuestionMediaController.php`

<a id="fix-2"></a>
### Fix 2 â€” fix teacher scope monitoring
- Ringkasan: Bug `$user` undefined + bypass `TeacherScope` pada 8 endpoint monitoring (reset, integritas, kamera, addTime, terminate, attendance)
- Lokasi utama: `MonitoringController.php`

<a id="fix-3"></a>
### Fix 3 â€” fix teacher scope report recalculate
- Ringkasan: Guru bisa menghitung ulang nilai sesi ujian mapel lain
- Lokasi utama: `ReportController.php`

<a id="fix-4"></a>
### Fix 4 â€” fix exam token scope
- Ringkasan: Guru bisa melihat/menerbitkan/memutar/mencabut token ujian guru lain (termasuk plaintext token)
- Lokasi utama: `ExamController.php`

<a id="fix-5"></a>
### Fix 5 â€” fix route token shadow
- Ringkasan: Route legacy `AdminController::issueToken` membayangi route asli halaman token â†’ form terbitkan token salah sasaran
- Lokasi utama: `routes/web.php`, `AdminController.php`

<a id="fix-6"></a>
### Fix 6 â€” fix media copy image
- Ringkasan: `MediaService::copyImage()` selalu gagal â†’ duplikat soal berbagi file gambar
- Lokasi utama: `MediaService.php`

<a id="fix-7"></a>
### Fix 7 â€” fix question image snapshot guard
- Ringkasan: Edit soal menghapus file gambar yang masih dipakai sesi ujian berjalan
- Lokasi utama: `QuestionController.php`

<a id="fix-8"></a>
### Fix 8 â€” hardening crypto app key
- Ringkasan: Fallback `APP_KEY` hardcoded â†’ gagal keras di produksi
- Lokasi utama: `Crypto.php`, `.env.example`

<a id="fix-9"></a>
### Fix 9 â€” cleanup dead code
- Ringkasan: Hapus dead code (`LandingController`, `landing.php`, `exam.js`) dan `cookie*.txt` berisi session ID live
- Lokasi utama: beberapa file

<a id="fix-10"></a>
### Fix 10 â€” hero eyebrow dinamis
- Ringkasan: Eyebrow "Tahun Ajaran 2026/2027" hardcode â†’ ikut pengaturan tahun ajaran aktif
- Lokasi utama: `site/home.php`

<a id="fix-11"></a>
### Fix 11 â€” go live hardening
- Ringkasan: Kesiapan go-live: rate limit per akun, sesi ujian, skema URL HTTPS, seeder aman produksi, backup via POST+CSRF, template `.env` produksi, bersih-bersih storage
- Lokasi utama: beberapa file

<a id="fix-12"></a>
### Fix 12 â€” fase 2 password siswa
- Ringkasan: Password awal siswa acak (bukan NIS), unduhan kredensial sekali, tambah siswa manual aman, tanpa paksaan ganti password
- Lokasi utama: beberapa file

<a id="fix-13"></a>
### Fix 13 â€” fase 3 ppdb produksi
- Ringkasan: PPDB produksi: sandi awal acak, Turnstile wajib di produksi (gagal-tertutup), validasi unggah dokumen
- Lokasi utama: beberapa file

<a id="fix-14"></a>
### Fix 14 â€” fase 4 operasional
- Ringkasan: Operasional kode: backup CLI + rotasi, heartbeat scheduler, status cron di health, refactor backup
- Lokasi utama: beberapa file

<a id="fix-15"></a>
### Fix 15 â€” fase 5 konten branding
- Ringkasan: Konten & branding: samakan nama app, seed konten draf, teacher import password acak, panduan
- Lokasi utama: beberapa file

<a id="fix-16"></a>
### Fix 16 â€” tampil password admin
- Ringkasan: Kolom Password di Data Siswa/Data Guru portal admin: salinan terenkripsi, tampil/disembunyikan, hanya admin
- Lokasi utama: beberapa file

<a id="fix-17"></a>
### Fix 17 â€” fix exam status publish
- Ringkasan: Tidak ada UI untuk mengubah draft â†’ published: tombol Publikasikan/Arsipkan + validasi status
- Lokasi utama: `exams/index.php`, `ExamController.php`

<a id="fix-18"></a>
### Fix 18 â€” fix question option snapshot fk
- Ringkasan: FK snapshot opsi menghalangi edit soal yang sudah dipakai ujian; migrasi lepas FK
- Lokasi utama: migrasi `000070`, `QuestionRepository.php`

<a id="fix-19"></a>
### Fix 19 â€” fix monitoring reset selected param order
- Ringkasan: Reset terpilih guru tidak berfungsi karena urutan bind parameter terbalik
- Lokasi utama: `MonitoringController.php`

<a id="fix-20"></a>
### Fix 20 â€” fix token expiry timezone
- Ringkasan: `expires_at` token ditulis jam WIB tapi dibaca sebagai UTC; konversi ke UTC + tampilan WIB
- Lokasi utama: `TokenService.php`, `ExamController.php`, `tokens.php`

<a id="fix-21"></a>
### Fix 21 â€” fix monitoring integrity xss menu
- Ringkasan: Stored XSS pada log integritas lewat `innerHTML`, dan menu aktif detail monitoring salah
- Lokasi utama: `monitoring/show.php`

<a id="fix-22"></a>
### Fix 22 â€” audit manajemen soal lanjutan
- Ringkasan: Dokumen induk status audit Manajemen Soal: 9 temuan selesai semua, tanpa backlog
- Lokasi utama: `docs/fixes/`

<a id="fix-23"></a>
### Fix 23 â€” fix exam create scope init
- Ringkasan: `$scopedSubjectIds` dipakai sebelum didefinisikan saat create ujian; inisialisasi + tes teacher-scope
- Lokasi utama: `ExamController.php`

<a id="fix-24"></a>
### Fix 24 â€” fix exam card token link
- Ringkasan: Kartu jadwal tidak punya jalur ke halaman kelola token; ikon tautan ditambah
- Lokasi utama: `exams/index.php`

<a id="fix-25"></a>
### Fix 25 â€” fix hide majors sidebar menu
- Ringkasan: Menu "Data Jurusan" masih tampil walau FASE-3 menghapusnya; route lama tetap dipertahankan
- Lokasi utama: `layouts/admin.php`

<a id="fix-26"></a>
### Fix 26 â€” fix exam pagination duplicate
- Ringkasan: `.exam-pagination` didefinisikan dua kali dan saling menimpa; disatukan tanpa mengubah tampilan + cache-buster css
- Lokasi utama: `app.css`, `layouts/admin.php`, `layouts/student.php`

<a id="fix-27"></a>
### Fix 27 â€” audit cbt ujian lanjutan
- Ringkasan: Audit ulang penuh CBT/Ujian: 7 temuan (tanggal invalid 500, alokasi soal lintas mapel, scope form edit, rate-limit pengawasan/proctor, MIME WebP, JS nama peserta, 404 koreksi esai)
- Lokasi utama: `TokenService.php`, `ExamController.php`, `CheatEventService.php`, `ProctorShotService.php`, `MonitoringController.php`, `StudentExamController.php`, `ReportController.php`, `monitoring/show.php`

<a id="fix-28"></a>
### Fix 28 â€” audit manajemen soal integrasi fitur
- Ringkasan: Audit ulang Manajemen Soal: editor pembahasan & tombol Saran AI, duplikat/ekspor topik, validasi mapel-kelas, TTL batch import, draf form
- Lokasi utama: `_form.php`, `QuestionController.php`, `QuestionRepository.php`, `QuestionExportService.php`, `QuestionImportService.php`

<a id="fix-29"></a>
### Fix 29 â€” tata letak kartu bank soal 3 kolom
- Ringkasan: Kartu folder Bank Soal dari 4 kolom menjadi 3 kolom, jarak lebih longgar, ruang bawah ditambah, tinggi kartu mengikuti tinggi layar, header biru + badge kuning, baris Dibuat/Status, tombol Lihat/Edit; cache-buster CSS `20261127f`
- Lokasi utama: `app.css`, `layouts/admin.php`, `layouts/student.php`

<a id="fix-30"></a>
### Fix 30 â€” fix confirm modal backdrop shift
- Ringkasan: Overlay dialog konfirmasi bergeser/font jadi blur: hapus `backdrop-filter` dan animasi, dialog tidak mengubah scrollbar/lebar konten; cache-buster `20261127i`
- Lokasi utama: `app.js`, `app.css`, `layouts/admin.php`, `layouts/student.php`

<a id="fix-31"></a>
### Fix 31 â€” import soal kartu bank soal
- Ringkasan: Tombol Import Soal di kartu mapel belum membawa `subject_id`; prefill juga hilang saat batal dari pratinjau
- Lokasi utama: `folders.php`, `QuestionController.php`, `import_preview.php`, `QuestionWebRoutesTest.php`

<a id="fix-32"></a>
### Fix 32 â€” tampilan import bank soal
- Ringkasan: Tampilan Import Bank Soal: tombol pilih file dan pratinjau jelas, teks ringkas, template Word ditambahkan di samping Excel; cache-buster `20261127j`
- Lokasi utama: `import.php`, `import_preview.php`, `app.css`, `WordQuestionImportService.php`, `QuestionController.php`, `routes/web.php`, tes

<a id="fix-33"></a>
### Fix 33 â€” jarak back link import bank soal
- Ringkasan: Tautan `Kembali ke Bank Soal` terlalu dekat dengan judul; tautan dibuat flex scoped dan jaraknya naik jadi 14 px tanpa mengubah halaman lain; cache-buster `20261127k`
- Lokasi utama: `import.php`, `app.css`, `layouts/admin.php`, `layouts/student.php`, `QuestionWebRoutesTest.php`

<a id="fix-34"></a>
### Fix 34 â€” hapus pembahasan dari template import
- Ringkasan: Kolom dan contoh `pembahasan` dihapus dari template Excel serta dua baris `Pembahasan:` dihapus dari template Word; parser berkas lama tetap kompatibel
- Lokasi utama: `QuestionImportService.php`, `WordQuestionImportService.php`, `QuestionImportServiceTest.php`, `WordQuestionImportServiceTest.php`

<a id="fix-35"></a>
### Fix 35 â€” format import urutan jenis soal dan posisi tombol kembali
- Ringkasan: Format impor jadi tabel mudah dipindai, tabel bank soal diurutkan PG, Benar/Salah, lalu Esai, dan tautan kembali dipindah ke kanan atas sejajar judul; cache-buster `20261127l`
- Lokasi utama: `import.php`, `app.css`, `QuestionTypes.php`, `QuestionRepository.php`, dua service template, tes

<a id="fix-36"></a>
### Fix 36 â€” contoh benar salah template import
- Ringkasan: Contoh Benar/Salah dilengkapi menjadi dua kunci, `SALAH` dan `BENAR`, di template Excel dan Word; kartu `Format cepat` ikut memberi contoh pendek
- Lokasi utama: `import.php`, `QuestionImportService.php`, `WordQuestionImportService.php`, tes

<a id="fix-37"></a>
### Fix 37 â€” auto format rumus dan arab saat import
- Ringkasan: Rumus MTK/IPA dan teks Arab terbaca otomatis saat import tanpa petunjuk baru: teks polos jadi HTML aman, Arab dapat arah tulis, kunci jawaban rumus tetap cocok; cache-buster `20261127m`
- Lokasi utama: `MathText.php`, `HtmlSanitizer.php`, `QuestionImportService.php`, `DocxReader.php`, `GradingService.php`, `app.css`, tes

<a id="fix-38"></a>
### Fix 38 â€” audit lihat edit soal
- Ringkasan: Audit Lihat/Edit Soal: rumus terbaca di daftar, pembahasan tampil di pratinjau, draf edit tidak menimpa identitas atau bocor, mapel/kelas nonaktif tetap terpilih, area sentuh 44 px; cache-buster `20261127n`
- Lokasi utama: `HtmlSanitizer.php`, `GradingService.php`, `QuestionController.php`, `_preview_modal.php`, `index.php`, `edit.php`, `app.css`, tes

<a id="fix-39"></a>
### Fix 39 â€” sembunyikan folder umum kosong
- Ringkasan: Folder `Umum (Tanpa Kelas)` tidak muncul saat kosong, tetap muncul saat masih menyimpan soal tanpa kelas; cache-buster `20261127n` saat itu
- Lokasi utama: `QuestionController.php`, `QuestionWebRoutesTest.php`

<a id="fix-40"></a>
### Fix 40 â€” diarsipkan, digabung ke fix berikutnya
- Ringkasan: Header tabel sub folder Bank Soal naik dari 10 px menjadi 12 px; cakupan scoped ini sudah digabung ke Fix 41
- Lokasi utama: `app.css`, layout admin, layout siswa

<a id="fix-41"></a>
### Fix 41 â€” font tabel semua menu
- Ringkasan: Ukuran font tabel dinaikkan di semua menu: isi 13,5 px dan header 12 px, termasuk ponsel dan tabel integritas; cache-buster `20261127p`
- Lokasi utama: `app.css`, layout admin, layout siswa

<a id="fix-42"></a>
### Fix 42 â€” modal jadwal ujian padat rapih
- Ringkasan: Modal Jadwal Ujian dipadatkan jadi grid tiga kolom, reset `$locked`/`$fieldPrefix` agar form create tidak disable, area sentuh 44 px di ponsel; cache-buster `20261127q`
- Lokasi utama: `index.php`, `_form_fields.php`, `app.css`, layout admin, layout siswa, `ExamWebRoutesTest`

<a id="fix-43"></a>
### Fix 43 â€” audit jadwal ujian validasi dan pengamanan
- Ringkasan: Sisa 13 temuan audit Jadwal Ujian: validasi kelas/batas server, publish aman, token hanya tampil sekali, rate-limit tebakan, guard sesi aktif antar-TOR, rotasi transaksional, status kedaluwarsa, audit token awal
- Lokasi utama: `ExamController.php`, `ExamRepository.php`, `ExamService.php`, `TokenService.php`, `StudentExamController.php`, `TokenAttemptLimiter.php`, views exams, tes

<a id="fix-44"></a>
### Fix 44 â€” audit monitoring akurasi dan pengamanan
- Ringkasan: Audit Monitoring: sesi terakhir per siswa, scope siswa belum mulai, filter mapel konsisten, poll ringan, batas waktu add-time/reset, presensi dan reset massal valid, checkbox massal sesuai status, indeks sesi baru
- Lokasi utama: `MonitoringController.php`, `MonitoringService.php`, `monitoring/index.php`, migrasi `000071`, schema, tes

<a id="fix-45"></a>
### Fix 45 â€” backup harian dan panduan restore
- Ringkasan: Backup harian lengkap: dump database + arsip uploads/proctor + manifest SHA-256 + rotasi + restore berkas aman, penjadwalan cron/Task Scheduler, dan panduan restore
- Lokasi utama: `BackupBundleService.php`, `bin/backup-daily`, `bin/console`, `scripts/`, `docs/BACKUP-RESTORE.md`, tes

## Audit lanjutan, CBT, konten, dan stabilitas

<a id="fix-48"></a>
### Fix 48 â€” semua waktu lokal wib
- Ringkasan: Semua waktu aplikasi memakai Asia/Jakarta tanpa konversi runtime: sesi MySQL `+07:00`, `NOW()` menggantikan `UTC_TIMESTAMP()`, helper `LocalTime`, migrasi data sekali jalan `000072`, dan zona default PHP untuk web, CLI, serta tes. Menggantikan pendekatan Fix 46/47 yang menyimpan UTC lalu mengonversi saat ditampilkan
- Lokasi utama: `Database.php`, `LocalTime.php`, `TokenService.php`, seluruh service/controller, `schema.sql`, migrasi `000010`/`000020`/`000072`, `bin/console`, `bin/backup-daily`, `phpunit.xml`, tes

<a id="fix-49"></a>
### Fix 49 â€” audit leger nilai
- Ringkasan: Audit Leger Nilai: skor disetarakan ke 100 memakai `max_score` sesi, percobaan terbaik dipilih berdasarkan persentase, `class_id` divalidasi, judul sheet XLSX aman, dan header kolom memakai kode serta judul ujian
- Lokasi utama: `ReportController.php`, `leger.php`, `CbtFeaturesWebRoutesTest.php`

<a id="fix-52"></a>
### Fix 52 â€” kembalikan leger tanpa tab
- Ringkasan: Leger Nilai dikembalikan ke tampilan Fix 49: satu matriks dengan dropdown `Pilih Kelas`, tanpa tab. Membatalkan arah Fix 50/51. Perbaikan tes token deterministik tetap dipertahankan
- Lokasi utama: `ReportController.php`, `leger.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php`, `00-INDEX.md`

<a id="fix-53"></a>
### Fix 53 â€” leger rekap mapel dan nilai rapor
- Ringkasan: Leger Nilai menjadi satu tabel ringkas per kelas: satu kolom per mapel, `Rata-rata` nilai ujian, dan `Nilai Rapor` sebagai rata-rata nilai akhir mapel. Ekspor mengikuti tabel dan fixture tes diisolasi
- Lokasi utama: `ReportController.php`, `leger.php`, `CbtFeaturesWebRoutesTest.php`

<a id="fix-54"></a>
### Fix 54 â€” hapus kelas seeder kosong
- Ringkasan: Kelas seeder `XII-MIPA-1` yang kosong dihapus permanen. Seeder tidak membuat kelas itu lagi, dan migrasi `000073` menghapus kelas lama hanya bila benar-benar tidak dipakai
- Lokasi utama: `DatabaseSeeder.php`, migrasi `000073`, `DEPLOY.md`

<a id="fix-55"></a>
### Fix 55 â€” leger gaya ringkas kpi status pdf
- Ringkasan: Leger Nilai mengikuti gaya `visual/view_leger_nilai.png` tanpa tab: kartu statistik, header mapel berkelompok, pencarian, status kelengkapan, pagination, PDF, dan pratinjau
- Lokasi utama: `ReportController.php`, `leger.php`, `routes/web.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php`, `ReportWebRoutesTest.php`

<a id="fix-56"></a>
### Fix 56 â€” perkecil filter dan stat leger
- Ringkasan: Dropdown kelas dan kartu statistik Leger diperkecil lewat modifier `filter-card--leger` dan `stats-grid--leger`, agar fokus tetap pada tabel
- Lokasi utama: `leger.php`, `app.css`, layout, `CbtFeaturesWebRoutesTest.php`

<a id="fix-57"></a>
### Fix 57 â€” seimbangkan tinggi filter leger
- Ringkasan: Tinggi search-box dan dropdown kelas Leger disamakan lewat satu variabel `--leger-control-h`, termasuk sudut, latar, dan panah dropdown
- Lokasi utama: `app.css`, layout

<a id="fix-58"></a>
### Fix 58 â€” hapus label zona hasil ujian dan pindah tombol leger
- Ringkasan: Label `(ASIA/JAKARTA)` dihapus dari kolom waktu selesai Hasil Ujian (tabel, Excel, PDF); tombol unduh Leger selalu tampil dan aktif di kanan, sejajar baris judul pada baris yang sama seperti Hasil Ujian (`flex-wrap: nowrap`), sub teks dua baris, ekspor tanpa kelas redirect dengan pesan; cache-buster `20261129h`
- Lokasi utama: `results.php`, `ReportController.php`, `leger.php`, `app.css`, layout, `ReportWebRoutesTest.php`, `CbtFeaturesWebRoutesTest.php`

<a id="fix-59"></a>
### Fix 59 â€” fix tombol simpan pengaturan
- Ringkasan: Tombol `Simpan Perubahan` tidak merespons karena form cadangan bersarang di form pengaturan; tombol cadangan dipindah ke form eksternal lewat atribut `form`, unggah logo dan favicon kembali tersimpan
- Lokasi utama: `settings.php`, `SettingsWebRoutesTest.php`, `00-INDEX.md`

<a id="fix-60"></a>
### Fix 60 â€” jurusan default umum
- Ringkasan: Data jurusan bawaan diganti dari MIPA menjadi Umum. Migrasi `000074` mengganti kode lama atau menggabungkan referensi bila kedua kode ada, seeder dan template impor mengikuti `UMUM`
- Lokasi utama: `DatabaseSeeder.php`, migrasi `000074`, `MasterDataImportService.php`, `StudentImportService.php`, `MajorRepositoryTest.php`

<a id="fix-61"></a>
### Fix 61 â€” perpindahan menu admin halus
- Ringkasan: Hentakan saat pindah menu panel admin dikurangi: fade konten 0,12 detik tanpa pergeseran, dukungan `prefers-reduced-motion`, cache-buster aset diperbarui
- Lokasi utama: `app.css`, layout admin/siswa, `AdminTransitionAnimationTest.php`

<a id="fix-62"></a>
### Fix 62 â€” unggah gambar langsung tampil
- Ringkasan: Pratinjau gambar tampil otomatis di luar tombol berkas, URL gambar memakai penanda waktu agar tidak tersimpan di cache, notifikasi sukses hanya bila seluruh berkas tersimpan, dan path foto konsisten
- Lokasi utama: `app.js`, `app.css`, `SchoolProfile.php`, controller unggah, view terkait, `UploadVisibilityTest.php`

<a id="fix-63"></a>
### Fix 63 â€” import soal gagal tetap di halaman import
- Ringkasan: Kegagalan import tidak lagi menuju halaman 422: alasan spesifik ditampilkan di halaman import, berkas Word yang masih terbaca disimpan sementara untuk dibaca ulang dengan mapel lain, dan teks tanpa pola nomor diselamatkan sebagai soal esai
- Lokasi utama: `QuestionController.php`, `WordQuestionImportService.php`, `DocxReader.php`, `QuestionImportService.php`, view import, tes import

<a id="fix-64"></a>
### Fix 64 â€” batas upload dan deteksi tipe soal
- Ringkasan: Batas unggah dinaikkan ke 64 MB via `.htaccess`/`user.ini`/`MAX_UPLOAD_MB`; ke-enam tipe soal dikenali otomatis dari penanda `[PG]`, opsi, dan kunci untuk Word maupun Excel, kolom tipe Excel jadi opsional
- Lokasi utama: `UploadLimits.php`, `QuestionTypes.php`, `WordQuestionImportService.php`, `QuestionImportService.php`, `.htaccess`, `user.ini`, view import, tes import

<a id="fix-65"></a>
### Fix 65 â€” deteksi mapel dan tipe soal lebih dalam
- Ringkasan: Mapel PJOK dari nama berkas tidak lagi kalah oleh kop dokumen SEJARAH; deteksi memakai nama berkas, properti docx, kop, dan judul, lalu memberi catatan konflik. Tipe soal ditebak lebih dalam dari kata kunci soal; kode mapel Excel jadi opsional
- Lokasi utama: `SubjectMatcher.php`, `WordQuestionImportService.php`, `QuestionImportService.php`, view import, tes import

<a id="fix-66"></a>
### Fix 66 â€” sembunyikan penjelasan import
- Ringkasan: Judul dan paragraf penjelas panjang pada halaman import dihapus; form, pilihan mapel/kelas, area unggah, dan tautan template tetap ada
- Lokasi utama: view import, `QuestionWebRoutesTest.php`

<a id="fix-67"></a>
### Fix 67 â€” sembunyikan format cepat
- Ringkasan: Panduan "Format cepat" di sidebar halaman import dihapus karena sudah tersedia di template; kartu unduhan template tetap ada
- Lokasi utama: view import, `QuestionWebRoutesTest.php`

<a id="fix-68"></a>
### Fix 68 â€” template import tahan salah format
- Ringkasan: Parser Excel mencari lembar/header data di semua sheet sehingga template yang disimpan dari lembar Petunjuk tetap terbaca; kedua template diperjelas, contoh Word memakai kunci inline
- Lokasi utama: `QuestionImportService.php`, `WordQuestionImportService.php`, tes import

<a id="fix-69"></a>
### Fix 69 â€” format word tanpa penanda tipe
- Ringkasan: Format Word alternatif tanpa penanda tipe didukung: penanda area soal memisahkan petunjuk, `Nomor 1` dikenali, enam tipe tetap terdeteksi otomatis
- Lokasi utama: `WordQuestionImportService.php`, `Template_Soal_CBT.docx`, tes import

<a id="fix-70"></a>
### Fix 70 â€” format template excel word diperbarui
- Ringkasan: Template Word bawaan memakai format tanpa penanda tipe (halaman 1 petunjuk, halaman 2 area soal, 6 contoh otomatis); petunjuk Excel menambahkan deteksi otomatis untuk kolom `tipe_soal`
- Lokasi utama: `WordQuestionImportService.php`, `QuestionImportService.php`, tes import

<a id="fix-71"></a>
### Fix 71 â€” opsi jawaban word mengikuti huruf asli
- Ringkasan: Opsi Word tidak lagi diberi huruf ulang atau kehilangan karakter awal: huruf asli dipertahankan, numbering otomatis Word terbaca utuh, huruf ganda memunculkan peringatan
- Lokasi utama: `WordQuestionImportService.php`, tes import

<a id="fix-72"></a>
### Fix 72 â€” tampilan pratinjau import
- Ringkasan: Pratinjau import disusun ulang sebagai ringkasan keputusan: metrik tiga kolom, meter validasi, panel catatan, header tabel, opsi berkunci, dan kartu konfirmasi; semua inline style dihapus, area sentuh ponsel 44 px, cache-buster CSS `20261130a`
- Lokasi utama: `import_preview.php`, `app.css`, layout, tes pratinjau

<a id="fix-73"></a>
### Fix 73 â€” diarsipkan, digabung ke fix berikutnya
- Ringkasan: Versi antara: tombol `Buat Soal Baru` dan dropdown `Pilih Kelas`; kontrol dropdown sudah dihapus di Fix 74
- Lokasi utama: `class_folders.php`, `app.css`, layout, tes Bank Soal

<a id="fix-74"></a>
### Fix 74 â€” halaman mapel bank soal disederhanakan
- Ringkasan: Halaman mapel Bank Soal disederhanakan: meta dan deskripsi mapel, ringkasan `Total soal`/`Soal aktif`/`Sub folder terisi`, `Lihat semua soal`, dan `Pilih Kelas` dihapus; `Buat Soal Baru` dan tabel subfolder tetap ada, cache-buster CSS `20261130c`
- Lokasi utama: `class_folders.php`, `app.css`, layout, tes Bank Soal

<a id="fix-75"></a>
### Fix 75 â€” pernyataan bernomor tidak jadi soal baru
- Ringkasan: Daftar pernyataan bernomor setelah kalimat `Perhatikan Pernyataan berikut!` tidak lagi dipecah menjadi soal baru; seluruh butir masuk satu batang soal beserta opsi dan kuncinya
- Lokasi utama: `WordQuestionImportService.php`, tes import Word

<a id="fix-76"></a>
### Fix 76 â€” redirect import ke kelas tujuan
- Ringkasan: Setelah import berhasil, aplikasi diarahkan ke daftar soal kelas tujuan atau ke sub folder mapel, bukan ke dashboard Bank Soal
- Lokasi utama: `QuestionController.php`, dua service import, tes route

<a id="fix-77"></a>
### Fix 77 â€” bilah aksi pilihan mengambang
- Ringkasan: Bilah aksi saat checkbox dicentang mengambang di tengah bawah layar dan tidak menggeser tabel; cache-buster CSS `20261130d`
- Lokasi utama: `questions/index.php`, `monitoring/index.php`, `app.css`, layout, tes

<a id="fix-78"></a>
### Fix 78 â€” deteksi urutan dalam satu soal
- Ringkasan: Daftar bernomor di dalam soal dikenali dari struktur nomor, pertanyaan, opsi, dan kunci tanpa bergantung pada kata pembuka tertentu; butir tidak lagi dipecah jadi esai terpisah
- Lokasi utama: `WordQuestionImportService.php`, tes import Word

<a id="fix-79"></a>
### Fix 79 â€” daftar huruf kecil dalam satu soal
- Ringkasan: Butir `a)` sampai `e)` di dalam soal tidak lagi salah dikenali sebagai opsi A-E; huruf kecil dijadikan bagian batang soal, sedangkan opsi huruf besar tetap menjadi pilihan jawaban
- Lokasi utama: `WordQuestionImportService.php`, tes import Word

<a id="fix-80"></a>
### Fix 80 â€” arah soal menentukan tipe
- Ringkasan: Kata `Pernyataan` tidak lagi memicu Benar/Salah bila soal mengarah ke pilihan jawaban; arah kalimat, bentuk opsi, dan kunci huruf dibaca bersama untuk PG, PG ganda, Benar/Salah, dan tipe lain di Word maupun Excel
- Lokasi utama: `WordQuestionImportService.php`, `QuestionImportService.php`, dua tes import

<a id="fix-81"></a>
### Fix 81 â€” jadwal buat kartu token sinkron
- Ringkasan: Create jadwal langsung membuat kartu, menyinkron soal Bank Soal per kelas, menampilkan token 6-8 karakter di kartu, dan tidak lagi mengarah ke `Alokasi Bank Soal` atau `Token Ujian`
- Lokasi utama: `ExamController.php`, `TokenService.php`, dua view exams, dua tes

<a id="fix-82"></a>
### Fix 82 â€” kelas 12 soal digabungkan
- Ringkasan: Soal identik di XII A dan XII B digabungkan saat jadwal dibuat, sehingga kelas 12 mendapat satu set 45 butir, bukan 90 butir berlipat
- Lokasi utama: `ExamController.php`, satu tes integrasi

<a id="fix-83"></a>
### Fix 83 â€” isolasi soal reset hapus paksa
- Ringkasan: Sesi baru hanya menerima soal kelasnya dan soal bersama hasil penggabungan, jadwal aktif bisa dihapus paksa, serta Monitoring bisa reset login atau reset paksa tanpa mengeluarkan siswa dari jadwal
- Lokasi utama: `ExamService.php`, `Auth.php`, `MonitoringService.php`, `ExamRepository.php`, enam tes

<a id="fix-84"></a>
### Fix 84 â€” kartu jadwal ujian samakan bank soal
- Ringkasan: Kartu Jadwal Ujian mengikuti Bank Soal: 3 kartu per baris, jarak 14 px, tinggi mengikuti sisa layar, dan isi kartu tersebar rata; paginasi 12 kartu per halaman tetap ada; cache-buster CSS `20261130e`
- Lokasi utama: `app.css`, layout admin dan siswa, `ExamCardLayoutTest.php`, `AdminTransitionAnimationTest.php`

## Pengamanan produksi, P2.2, dan UI jadwal

<a id="fix-85"></a>
### Fix 85 â€” penjagaan published exam pool dan force delete
- Ringkasan: P0.1: ujian `published` tidak boleh disimpan dengan bank soal kosong. P0.2: hapus paksa dinonaktifkan untuk ujian published atau yang punya riwayat pengerjaan; arsip tetap normal. Tanpa migrasi/data.
- Lokasi utama: `ExamController.php`, `exams/index.php`, `ExamWebRoutesTest.php`

<a id="fix-86"></a>
### Fix 86 â€” guard leger scope soal terbit dan proctor reset
- Ringkasan: P1.3: Leger/export hanya untuk admin, wali kelas, atau guru dengan ujian scoped di kelas. P1.4: soal dalam pool ujian terbit tidak bisa dinonaktifkan via toggle/bulk. P1.5: resetHard hapus file proctor setelah DB commit.
- Lokasi utama: `ReportController.php`, `QuestionRepository.php`, `QuestionController.php`, `MonitoringService.php`

<a id="fix-87"></a>
### Fix 87 â€” published exam lock
- Ringkasan: P1.6: Published Exam Lock. Published hanya boleh perpanjang `closes_at` (termasuk saat ada sesi aktif), perubahan struktural wajib Draftâ†’Editâ†’Publish, riwayat selesai mengunci struktural dan mencegah kembali ke Draft. Audit `exams.extend_close`.
- Lokasi utama: `ExamController.php`, `ExamRepository.php`, `exams/edit.php`, `_form_fields.php`, `_edit_modal.php`, `Request.php`

<a id="fix-88"></a>
### Fix 88 â€” guard dependensi hapus master data
- Ringkasan: P2.3: Guard dependensi hapus master data (siswa/guru/kelas/mapel/jurusan). Lock FOR UPDATE + recheck dependensi dalam transaksi, PPDB accept atomik, FK RESTRICT ditangani rollback+422 jelas.
- Lokasi utama: `*Controller.php`, `*Repository.php`, admin master views, PPDB accept, P2.3 tests

<a id="fix-89"></a>
### Fix 89 â€” guard sesi ganda exam session
- Ringkasan: P2.1: Guard sesi ganda `exam_sessions`. Lock siswa FOR UPDATE + recheck exam_id+student_id, lock exam hanya saat create sesi baru, snapshot atomik rollback, max_attempts/cancelled dipertahankan.
- Lokasi utama: `ExamService.php`, `ExamSessionConcurrencyTest.php`

<a id="fix-90"></a>
### Fix 90 â€” import soal dedupe
- Ringkasan: P2.2: Deteksi duplikat import soal di preview dan commit untuk Excel/CSV dan Word. Bandingkan mapel/kelas/tipe/teks/opsi/kunci/gambar, lewati duplikat, catat jumlah diimpor dan dilewati. Tanpa migrasi. Terdeploy 1 Des 2026.
- Lokasi utama: `QuestionImportFingerprint.php`, `QuestionImportDuplicateDetector.php`, dua service import, preview, tes

<a id="fix-91"></a>
### Fix 91 â€” import p22 tahap 1 5
- Ringkasan: P2.2 Tahap 1â€“5: pool multi-rombel `bankPool()` (soal Umum tanpa duplikasi), parser DOCX/Word/Excel (AlternateContent, tabel 3 kolom, baris kosong, needs_fix), dedupe lintas rombel `grade_level+academic_year` + `GET_LOCK`, pratinjau terpadu + edit baris batch via route baru, template & stabilitas tes. Terdeploy 1 Des 2026.
- Lokasi utama: `ExamController`, `DocxReader`, dua service import, `QuestionImportBatchHelper`, `import_preview.php`, `routes/web.php`, tes

<a id="fix-92"></a>
### Fix 92 â€” modal create jadwal terkunci
- Ringkasan: Modal "Buat Jadwal Baru" jadi terkunci (semua field disabled, hanya Waktu Tutup aktif) setelah ada ujian terbit: `$hardLocked`/`$publishedLocked` dari modal edit bocor ke modal create (regresi Fix 87). Reset keduanya sebelum render create + tes regresi. Terdeploy 1 Des 2026.
- Lokasi utama: `exams/index.php`, `ExamWebRoutesTest.php`

<a id="fix-93"></a>
### Fix 93 â€” folder kelas sejajar gabung
- Ringkasan: Sub folder kelas sejajar (XII A+B) digabung jadi satu folder, filter kelas melebar ke seluruh rombel sejajar, dan `bankPool()` ikut menyerap soal rombel saudara sehingga jadwal per kelas tidak pernah kosong walau impor hanya sekali. Dedupe P2.2 tetap berlaku. Lanjutan 93b: dropdown import gabung. Lanjutan 93c: semua pilihan kelas menu soal berlabel nama jenjang ("XII"); data kelas tetap di Data Kelas. Terdeploy 1 Des 2026.
- Lokasi utama: `QuestionController`, `ExamController`, `QuestionRepository`, `class_folders.php`, `import.php`, `_form.php`, `folders.php`, tes

<a id="fix-94"></a>
### Fix 94 â€” resync ganti mapel dan label alokasi
- Ringkasan: Audit Bank Soalâ†’Jadwalâ†’Monitoring: ganti mapel jadwal kini resync bank soal + flash jumlahnya (dulu pool terhapus senyap); halaman Alokasi Bank Soal dapat kolom Kelas berlabel jenjang romawi/Umum. Support `GradeLabel` dipakai bersama. Monitoring/laporan per rombel dinyatakan benar. Terdeploy 1 Des 2026.
- Lokasi utama: `ExamController`, `QuestionController`, `exams/questions.php`, `GradeLabel.php`, tes

<a id="fix-95"></a>
### Fix 95 â€” kartu jadwal token modal
- Ringkasan: Kartu jadwal: 4 ikon pintasan dipangkas jadi 1 (tokenâ†’modal); alokasi via judul kartu, monitoring via sidebar, rekap via dropdown "Buka Rekap Ujian" di Hasil Ujian. Modal token sederhana (token + Salin + Token Baru/Terbitkan), redirect ke daftar jadwal. Terdeploy 1 Des 2026.
- Lokasi utama: `exams/index.php`, `_token_modal.php`, `ExamController`, `ReportController`, `results.php`, tes

<a id="fix-96"></a>
### Fix 96 â€” ui kartu modal jadwal
- Ringkasan: Penyempurnaan UI jadwal: baris token kartu = klik-salin langsung; modal token padat + info masa berlaku/pemakaian; label mapel tanpa kode dobel (`SubjectLabel`); Waktu Tutup otomatis Buka+Durasi; layout Pengaturan satu baris, Batas berdampingan, Kelas rapat. Cache-buster `20261201b`. Terdeploy 1 Des 2026.
- Lokasi utama: `_form_fields.php`, `_token_modal.php`, `exams/index.php`, `ExamController`, `SubjectLabel.php`, `app.css`, layouts, tes

<a id="fix-97"></a>
### Fix 97 â€” judul tab menu aktif
- Ringkasan: Judul tab browser dinamis `{Menu} | {Nama Aplikasi}` mengikuti `$activeMenu` (peta 33 kunci di layout admin + 4 di student); perbaiki clobber `$title` di loop kartu jadwal. Halaman auth/error sudah memakai pola serupa. Terdeploy 1 Des 2026.
- Lokasi utama: `layouts/admin.php`, `layouts/student.php`, `exams/index.php`, tes

<a id="fix-98"></a>
### Fix 98 â€” modal kartu jadwal rapi
- Ringkasan: Putaran 2 UI jadwal: modal create/edit `is-lg` 760px + panel flat modern; header kartu teks besar & ikon kunci rata tengah; jarak tombol status seimbang; kartu baris Soal menampilkan rincian per tipe (Pilgan 3 Â· Benar/Salah 1 Â· Esai 1). Cache-buster `20261201c`. Terdeploy 1 Des 2026.
- Lokasi utama: `ExamController`, `exams/index.php`, `_edit_modal.php`, `app.css`, layouts, tes

<a id="fix-99"></a>
### Fix 99 â€” soal rombel sejajar terbaca saat siswa mulai ujian
- Ringkasan: CBT XII B tidak bisa memakai soal XII A. Pool jadwal memang sudah menyerap soal rombel saudara (`bankPool`, Fix 93), tetapi `poolForStudent()` masih menyaring pool per `class_id` rombel sehingga soal XII A dibuang saat sesi XII B dibuat dan muncul "Bank soal untuk kelas Anda masih kosong". Lingkup kelas siswa kini mencakup seluruh rombel sejajar (jenjang + tahun ajaran sama); soal yang tersimpan di XII A terbaca otomatis oleh XII B dan sebaliknya. Isolasi kelas non-sejajar tetap dijaga. Tanpa migrasi database.
- Lokasi utama: `ExamService.php`, `StudentExamEngineTest.php`
- Deploy: 2 Des 2026 (commit `b095968`). Berkas terunggah SHA-256 `B92AD42158291DA33BDED696E2F231DDDBB97F2F02F90CC065AA89292AD95FEF`. Backup production lama di `storage/backups/manual/app_Services_ExamService.php.20261202-082326.bak` (SHA-256 `B977FB6A...`). Verifikasi: `/health` 200, `/` 200, `/login` 200; belum ada uji mulai ujian nyata di production.

<a id="fix-100"></a>
### Fix 100 â€” waktu peserta telat & pemulihan sesi habis waktu
- Ringkasan: Dua masalah pada CBT produksi. (1) Durasi sesi dipotong `closes_at` (`min(mulai+durasi, waktu tutup)`), sehingga peserta gelombang akhir hanya mendapat sisa waktu jendela dan tidak keburu. Waktu Tutup kini hanya batas terakhir untuk memulai; setelah mulai siswa selalu mendapat durasi penuh. (2) `addTime` dan reset menolak sesi setelah waktu habis atau jendela tutup, sehingga siswa yang terlanjur terlempar tidak bisa diselamatkan. Tambah Waktu kini membuka kembali sesi `expired` (jawaban terakhir tetap, nilai lama dibersihkan lalu dihitung ulang saat selesai), tidak lagi dipotong `closes_at`. Reset sesi, reset login, dan Reset Semua Sesi juga bekerja setelah jendela tutup; reset login tetap mempertahankan nilai. UI monitoring mengaktifkan Tambah Waktu untuk sesi expired. Tanpa migrasi database.
- Lokasi utama: `ExamService.php`, `MonitoringService.php`, `MonitoringController.php`, `monitoring/index.php`, `monitoring/show.php`, tes unit/integrasi
- Deploy: 2 Des 2026 (commit `42a1416`, stamp `20261202-084540`). 5 berkas terunggah dan hash-nya cocok: `ExamService.php` `3698A542...`, `MonitoringService.php` `9112E8E7...`, `MonitoringController.php` `27F17C93...`, `monitoring/index.php` `6DC61E9B...`, `monitoring/show.php` `4ABE0F23...`. Backup production di `storage/backups/manual/*.fix100.20261202-084540.bak`. Verifikasi: `/health` 200, `/` 200, `/login` 200; belum ada uji tambah waktu nyata di production.

<a id="fix-101"></a>
### Fix 101 â€” toleransi keterlambatan per jadwal
- Ringkasan: Waktu Tutup sebelumnya menjadi satu-satunya batas mulai, sehingga siswa yang datang beberapa menit setelahnya tidak bisa masuk sama sekali. Ditambahkan toleransi keterlambatan per jadwal: siswa boleh mulai sampai `closes_at + late_tolerance_minutes`, lalu tetap mendapat durasi penuh. Default 15 menit dan dapat diatur 0â€“60 menit lewat form jadwal (bukan angka hardcode). Toleransi juga dipakai untuk status "Berakhir"/tombol mulai di daftar ujian siswa dan syarat publikasi. Ujian terbit hanya boleh menambah toleransi, tidak boleh mengurangi. Audit `exams.extend_late_tolerance` dicatat. Migrasi menambah `exams.late_tolerance_minutes` dan mengisi jadwal lama dengan 15 menit; nilai 0 mengembalikan perilaku tanpa toleransi.
- Lokasi utama: `ExamService.php`, `ExamController.php`, `ExamRepository.php`, `StudentExamController.php`, `admin/exams/_form_fields.php`, `_edit_modal.php`, `admin/exams/index.php`, `student/exams.php`, `student/dashboard.php`, `database/schema.sql`, migrasi `2026_12_02_000080_add_late_tolerance_to_exams.php`, tes unit/integrasi
- Konsistensi: `MonitoringController::resetSelected()` juga tidak lagi memakai cap/filter `closes_at`, sama seperti `resetAll()` Fix 100, sehingga sesi terpilih tetap bisa dipulihkan setelah jendela tutup.
- Deploy: 2 Des 2026 (commit `46e24c8`, stamp `20261202-095801`). Migrasi production dijalankan lebih dulu lewat runner sementara bertoken; hasil `{"ok":true,"executed":["2026_12_02_000080_add_late_tolerance_to_exams.php"],"column_exists":1,"pending_after":[]}` dan runner langsung dihapus. 10/10 berkas kode terunggah dengan SHA-256 MATCH: `ExamController.php` `E91D4315...`, `MonitoringController.php` `4AFC4E9B...`, `StudentExamController.php` `FB62EF82...`, `ExamRepository.php` `B4A850EE...`, `ExamService.php` `1F2D08DA...`, `_edit_modal.php` `DCE0E7E8...`, `_form_fields.php` `4C8A1BB0...`, `admin/exams/index.php` `6BE9D9B5...`, `student/dashboard.php` `4390090F...`, `student/exams.php` `13FEDE4D...`. Backup production di `storage/backups/manual/*.fix101.20261202-095801.bak`. Verifikasi: `/health` 200, `/` 200, `/login` 200, `/admin/exams` 401 dan `/student/exams` 401 tanpa login; log production mencatat migrasi sukses dan tidak ada error setelah deploy. Uji mulai siswa telat di production = NOT RUN (butuh login).

<a id="fix-102"></a>
### Fix 102 - layout form jadwal rapat tanpa area kosong
- Ringkasan: Baris jadwal pada form Buat/Edit Jadwal sebelumnya memakai grid 3 kolom lalu baris kedua 2 kolom yang hanya terisi satu field, sehingga separuh kanan kosong dan hint panjang menambah tinggi. Empat field (Waktu Buka, Waktu Tutup, Durasi, Toleransi) kini berada dalam satu grid `exam-schedule-grid` 4 kolom dengan hint ringkas selebar panel di bawahnya. Aturan yang sama dipakai di modal `is-lg` 760px dan halaman create/edit; turun ke 2 kolom pada 760px dan 1 kolom pada 600px agar tidak sesak di ponsel.
- Lokasi utama: `admin/exams/_form_fields.php`, `public/assets/css/app.css`, `layouts/admin.php`, `layouts/student.php`, `tests/Unit/AdminTransitionAnimationTest.php`, `tests/Integration/ExamWebRoutesTest.php`
- Verifikasi: `php -l` PASS; targeted `56 tests, 225 assertions` PASS; full suite `439 tests, 2393 assertions` PASS. Audit browser lokal (Playwright + Chrome) pada 1440px dan 390px: modal create dan halaman create tidak overflow horizontal, tidak ada field keluar panel, grid 4 kolom di desktop dan 1 kolom di ponsel.
- Deploy: 2 Des 2026 (commit `9c27dbd`, `ff639cf`, `5642afd`). Semua file Fix 102 terpasang di production dan di-hash-kan OK (`_form_fields.php`, `layouts/admin.php`, `layouts/student.php`, `app.css`); smoke `/health`, `/`, `/login` = 200.

<a id="fix-102b"></a>
### Fix 102 - pemadatan kolom Batas Integritas &amp; Kelas Peserta
- Ringkasan: Kolom `Batas Integritas` (2 field angka) dan `Kelas Peserta` (daftar checkbox kelas) disederhanakan sehingga tidak memberi tinggi berlebih. Kelas kini memakai container `exam-class-grid` (flex-wrap) sehingga opsi kelas tidak perlu grid kolom tetap dan tidak turun ke baris baru bila muat lewat. Baris `Batas Integritas` + `Kelas Peserta` menjadi grid 2 kolom 50/50 di modal (sebelumnya 2 kolom / 1 kolom), sehingga panel kelas cukup lebar.
- Verifikasi: audit browser lokal (Playwright + Chrome) pada 1440px: Batas Integritas 348x107, Kelas Peserta 348x66 dengan semua kelas pada satu baris; tidak ada overflow. Pada 390px kelas menumpuk vertikal (perilaku normal).
- Deploy: 2 Des 2026 (commit `9c27dbd`, `ff639cf`, `5642afd`). File Fix 102 selesai terpasang di production (terakhir `public/assets/css/app.css`); hash-verify OK; smoke OK.


<a id="fix-103"></a>
### Fix 103 - Monitoring: Batalkan Sesi benar-benar mengunci & aksi dipusatkan
- Ringkasan: Tombol "Batalkan Sesi" sebelumnya hanya mengubah status menjadi `cancelled`; siswa tetap bisa memulai ulang sesi baru dan halaman ujian tidak memberi tahu apa pun sampai sinkronisasi berikutnya. Kini pembatalan melepas ikatan perangkat, siswa tidak bisa membuat sesi baru selama sesi terakhirnya `cancelled` (harus dibuka pengawas lewat Buka Sesi), halaman ujian menampilkan modal "Sesi Ujian Dikunci Pengawas" lalu dialihkan, dan halaman hasil menampilkan status Dibatalkan beserta alasan pengawas. Halaman utama Monitoring menjadi pusat aksi: tombol Reset Login, Reset Paksa, Tambah Waktu, Buka/Batalkan Sesi, plus modal Kronologi Integritas dan Kamera Pengawas (badge peringatan juga bisa diklik). Halaman Live Monitoring tidak lagi menduplikasi tombol aksi; hanya menyisakan tampilan live dan modal kronologi integritas. Label "Kunci Sesi" diseragamkan menjadi "Batalkan Sesi". Sinkronisasi status siswa dipercepat dari 30 ke 15 detik dan dicek ulang saat siswa kembali ke tab, sehingga pembatalan terasa segera. Sekaligus diperbaiki bug lama: pemanggilan `openModal()` di halaman ujian berjalan sebelum `app.js` termuat sehingga skrip berhenti dan modal fullscreen/kamera pengawas tidak pernah aktif; kini dijalankan setelah `load`. Tanpa migrasi database.
- Lokasi utama: `MonitoringService.php`, `ExamService.php`, `student/exams.php`, `student/result.php`, `student/exam.php`, `admin/monitoring/index.php`, `admin/monitoring/show.php`, tes unit/integrasi
- Verifikasi: `php -l` PASS untuk seluruh berkas yang diubah; targeted `51 tests, 253 assertions` PASS; full suite `441 tests, 2415 assertions` PASS. QA browser lokal (Playwright/Chrome) PASS: menu aksi + modal kamera/kronologi di halaman utama, Batalkan Sesi lewat UI mengubah status menjadi DIBATALKAN dan `device_hash` menjadi NULL, siswa melihat modal kunci lalu dialihkan ke halaman hasil "Sesi Dibatalkan Pengawas" dengan alasan, daftar ujian siswa menampilkan ikon terkunci tanpa tombol mulai ulang, API start mengembalikan 409, kunjungan langsung ke URL ujian dialihkan ke hasil, dan Buka Sesi mengembalikan siswa ke sesi yang sama tanpa modal kunci. Uji klik nyata di production = NOT RUN.
- Deploy: 2 Des 2026 (commit `bd682d2`). 7 berkas aplikasi terpasang di `/public_html` (ExamService, MonitoringService, monitoring index/show, student exam/exams/result); upload→download→SHA-256 cocok untuk semua berkas (tanpa rollback). Smoke `GET /health` 200, `/` 200, `/login` 200, `/admin/monitoring` 401 (wajib login). Tanpa migrasi database; `app.css` tidak berubah sehingga cache-buster tetap `20261202a`.


<a id="fix-104"></a>
### Fix 104 - Monitoring: menu "Pantau Ujian" per siswa dihapus
- Ringkasan: Menu titik tiga per siswa di halaman Monitoring masih memuat "Pantau Ujian" yang membuka halaman Live Monitoring per ujian. Halaman itu isinya menduplikasi halaman utama Monitoring dan menampilkan semua siswa, bukan siswa yang dipilih, sehingga membingungkan. Menu tersebut dihapus; halaman `/admin/exams/{id}/monitoring`, route, method `MonitoringController::show()`, dan view `admin/monitoring/show.php` ikut dihapus. Seluruh pemantauan (termasuk filter ujian/kelas/status dan pencarian) dilakukan dari `/admin/monitoring`, dengan modal Kamera Pengawas dan Kronologi Integritas yang sudah ada. Endpoint `GET /api/monitoring/exams/{id}/poll` dipertahankan. Tanpa migrasi database.
- Lokasi utama: `admin/monitoring/index.php`, `MonitoringController.php`, `routes/web.php`, penghapusan `admin/monitoring/show.php`, `tests/Integration/MonitoringWebRoutesTest.php`
- Verifikasi: `php -l` PASS untuk berkas yang diubah; targeted `82 tests, 328 assertions` PASS; full suite `439 tests, 2404 assertions` PASS. QA browser lokal PASS: menu baris hanya berisi Kamera Pengawas, Kronologi Integritas, Reset Login, Reset Paksa, Tambah Waktu, Batalkan Sesi; kedua modal tetap terbuka normal; URL lama `/admin/exams/{id}/monitoring` mengembalikan 404. Uji di production = NOT RUN.
- Deploy: 2 Des 2026 (commit `79d7ca9`). 3 berkas terpasang dan SHA-256 cocok (`MonitoringController.php`, `monitoring/index.php`, `routes/web.php`); `app/Views/admin/monitoring/show.php` dihapus dari production. Satu unduhan verifikasi `index.php` sempat gagal karena respons FTP 227 transien; unduhan ulang memastikan hash identik, lalu berkas backup dihapus. Smoke: `/health` 200, `/` 200, `/login` 200, `/admin/monitoring` 401, `/admin/exams/1/monitoring` 404. Tanpa migrasi database dan tanpa perubahan CSS.


<a id="fix-105"></a>
### Fix 105 - Monitoring: tombol Auto Refresh 30 detik diganti Auto-Sync 10 detik
- Ringkasan: Tombol "Auto Refresh (30s)" yang harus diklik dulu dan menghitung mundur per detik diganti menjadi indikator pasif "Auto-Sync (10s)" dengan titik berdenyut. Halaman Monitoring kini memuat ulang data otomatis setiap 10 detik tanpa interaksi. Muat ulang ditunda saat tab tidak aktif, saat modal atau menu aksi titik tiga terbuka, dan saat fokus berada di input/select, agar pengawas tidak kehilangan konteks. Posisi scroll disimpan di `sessionStorage` dan dipulihkan setelah muat ulang.
- Lokasi utama: `app/Views/admin/monitoring/index.php`, `tests/Integration/MonitoringWebRoutesTest.php`
- Verifikasi: `php -l` PASS; targeted `15 tests, 71 assertions` PASS; full suite `439 tests, 2406 assertions` PASS. QA browser lokal PASS: label "Auto-Sync (10s)" bukan tombol, halaman termuat ulang dalam 12,5 detik, dan muat ulang tertunda saat modal Batalkan Sesi terbuka. Tanpa migrasi database dan tanpa perubahan CSS.
- Deploy: 2 Des 2026 (commit `6e662c5`). `app/Views/admin/monitoring/index.php` terpasang dan SHA-256 cocok. Smoke `GET /admin/monitoring` 401 tanpa login; uji auto-sync nyata di production = NOT RUN.


<a id="fix-106"></a>
### Fix 106 - Hasil & Laporan: Analisis Soal dihapus, kolom Hasil Ujian diperjelas
- Ringkasan: Menu "Analisis Soal" dihapus sepenuhnya karena belum dipakai: item sidebar, route `/admin/reports/analysis` dan `/admin/exams/{id}/analysis`, method `ReportController::indexAnalysis()`/`showItemAnalysis()`/`renderExamPicker()`, view `admin/reports/index.php` dan `item_analysis.php`, serta tombol "Analisis Butir Soal" di Rekap Nilai. Service `GradingService::getExamItemAnalysis()` dipertahankan karena masih dipakai pengujian domain. Di halaman Hasil Ujian, kolom NILAI kini menampilkan badge persentase berwarna, skor mentah `x / y poin`, dan `Benar x/y` (hanya soal objektif, esai dikecualikan); kolom WAKTU SELESAI dipecah menjadi tanggal lalu jam + WIB; ikon mata diganti tombol teks "Koreksi Esai", atau "Rekap" bila ujian tidak memiliki soal esai. Tanpa migrasi database dan tanpa perubahan CSS.
- Lokasi utama: `app/Views/layouts/admin.php`, `routes/web.php`, `app/Controllers/Admin/ReportController.php`, `app/Views/admin/reports/results.php`, `app/Views/admin/reports/recap.php`, penghapusan `admin/reports/index.php` + `item_analysis.php`, `tests/Integration/ReportWebRoutesTest.php`, `tests/Integration/CbtFeaturesWebRoutesTest.php`
- Verifikasi: `php -l` PASS; targeted Report + CbtFeatures `30 tests, 157 assertions` PASS; full suite `438 tests, 2407 assertions` PASS. QA browser lokal PASS: sidebar hanya "Hasil Ujian" dan "Leger Nilai"; baris menampilkan `80,0%`, `24,0 / 30,0 poin`, `Benar 20/30`, waktu dua baris `02 Dec 2026` + `15:45 WIB`; tombol "Rekap" muncul untuk ujian tanpa esai dan "Koreksi Esai" untuk ujian dengan esai; `/admin/reports/analysis` 404; Rekap Nilai tidak lagi memuat tautan analisis. Uji di production = NOT RUN.
- Deploy: 2 Des 2026 (commit `fa2996f`). `ReportController.php`, `layouts/admin.php`, `routes/web.php`, `reports/results.php`, `reports/recap.php` terpasang dan SHA-256 cocok; `reports/index.php` dan `item_analysis.php` dihapus dari production. Smoke: `/admin/reports/results` 401 tanpa login, `/admin/reports/analysis` 404, `/admin/exams/1/analysis` 404. Uji login nyata di production = NOT RUN.


<a id="fix-107"></a>
### Fix 107 - Hasil & Laporan: dropdown rekap dihapus, nilai esai bisa diisi cepat
- Ringkasan: Dropdown "Buka Rekap Ujian…" di halaman Hasil Ujian dihapus karena membingungkan (terlihat seperti filter, padahal pintasan pindah halaman). Pencarian, filter kelas, dan filter mapel tetap menjadi satu-satunya penyaring; controller tidak lagi memuat query daftar ujian untuk dropdown tersebut. Halaman Koreksi Esai Massal dimaksimalkan tanpa tautan ke halaman lain: setiap jawaban punya tombol nilai cepat `0`, `1 · 25%`, `2 · 50%`, `3 · 75%`, `4 · 100%` dari poin maksimal dengan pratinjau `x / y poin (z%)`; panel "Nilai cepat per soal" memilih soal + level, menampilkan pratinjau poin, mengisi semua jawaban yang masih kosong (tidak menimpa isian guru), lalu menyimpan semuanya sekaligus. Jumlah "belum dinilai" di judul ikut diperbarui setelah penyimpanan. Penyimpanan per jawaban dirapikan memakai helper `postGrade()`/`markCardGraded()`. Tanpa migrasi database dan tanpa perubahan CSS.
- Lokasi utama: `app/Views/admin/reports/essay_grading.php`, `app/Controllers/Admin/ReportController.php`, `app/Views/admin/reports/results.php`, `tests/Integration/ReportWebRoutesTest.php`
- Verifikasi: `php -l` PASS; targeted `12 tests, 52 assertions` PASS; full suite `439 tests, 2414 assertions` PASS. QA browser lokal PASS: 4 kartu esai; preset `4 · 100%` mengisi `20` dan pratinjau `20 / 20 poin (100%)`; preset `2 · 50%` mengisi `10`; pratinjau massal `= 10 dari 20 poin`; "Isi yang kosong" mengisi kartu kosong tanpa menimpa isian `20`; "Simpan semua terisi" menyimpan 3 jawaban, badge berubah `20/20` dan `10/20 poin`, penghitung belum dinilai turun dari `4` ke `1`; skor sesi terhitung `30/40` dan `10/40`; halaman Hasil Ujian tidak lagi memuat "Buka Rekap Ujian" dan tetap punya pencarian + filter kelas + mapel. Uji di production = NOT RUN.
- Deploy: 2 Des 2026 (commit `0a6be4c`). `reports/essay_grading.php`, `ReportController.php`, dan `reports/results.php` terpasang dan SHA-256 cocok. Smoke `/admin/exams/1/essay-grading` 401 tanpa login; uji simpan nilai esai nyata di production = NOT RUN.


<a id="fix-108"></a>
### Fix 108 - Leger Nilai: subteks ringkas, label mapel ekspor tidak ganda, pratinjau fokus tabel
- Ringkasan: Subteks judul Leger Nilai dijadikan satu paragraf ringkas; pemaksaan baris baru (`<br class="leger-subtitle-break">`) dihapus. Label mapel pada ekspor Excel dan PDF dideduplikasi: bila kode sama dengan nama (tanpa membedakan huruf besar/kecil) atau kode kosong, hanya nama yang dipakai, sehingga header seperti `PJOK - PJOK` berubah menjadi `PJOK`; kode dan nama yang memang berbeda tetap ditampilkan sebagai `PAI - Pendidikan Agama Islam`. Tombol Pratinjau (`window.print()`) mendapat stylesheet cetak khusus: orientasi A4 landscape, hanya menampilkan judul leger + kelas, header mapel, dan tabel nilai; kartu statistik, filter, subjudul, pagination, serta hiasan badge disembunyikan/dirapikan. Tanpa migrasi database dan tanpa perubahan `app.css`.
- Lokasi utama: `app/Controllers/Admin/ReportController.php` (`legerSummary()`), `app/Views/admin/reports/leger.php`, `tests/Integration/CbtFeaturesWebRoutesTest.php`
- Verifikasi: `php -l` PASS; targeted `20 tests, 116 assertions` PASS; full suite `440 tests, 2418 assertions` PASS. QA browser lokal PASS: subteks tampil satu paragraf tanpa `<br>`; header tabel `PAI` dan `PJOK`; mode cetak menyembunyikan page-head, kartu statistik, filter, dan subjudul tabel, menyisakan `Rekap Leger Nilai Kelas …` + tabel; ekspor Excel berheader `No, NIS, Nama Siswa, PAI - Pendidikan Agama Islam, PJOK, Rata-rata, Nilai Rapor, Keterangan` (tanpa `PJOK - PJOK`); PDF berhasil dibuat (status 200). Uji di production = NOT RUN.
- Deploy: 2 Des 2026 (commit `3632a45`). `reports/leger.php` dan `ReportController.php` terpasang dan SHA-256 cocok. Smoke `/admin/reports/leger` 401 tanpa login; uji cetak dan ekspor nyata di production = NOT RUN.


<a id="fix-109"></a>
### Fix 109 - Hapus Halaman Rekap Nilai & rapikan Hasil Ujian
- Ringkasan: Halaman Rekap Nilai (`GET /admin/exams/{id}/recap`) dihapus total karena digantikan Hasil Ujian: route dihapus, `ReportController::showRecap()` dihapus, dan view `admin/reports/recap.php` dihapus. Semua tautan "Kembali ke Rekap" diarahkan ke `/admin/reports/results`. Halaman Hasil Ujian memakai tabel `results-table` yang lebih padat (font 12px, padding 8/10) agar tidak banyak geser horizontal; kolom Aksi memakai ikon (Koreksi Esai) atau `-` bila tak ada esai. Halaman Koreksi Esai Massal dan Koreksi Manual diberi ikon aksi (Excel rincian, PDF, PDF per siswa) dan tombol "Kembali" ke Hasil Ujian; `manual_grading` menambah tombol "Koreksi Esai Massal". Query sesi manual menambah `st.class_id` untuk membangun tautan. Homepage: gambar hero/galeri diberi fallback `onerror`, `decoding=async`, dan `width`/`height` eksplisit untuk mengurangi CLS. Cache-buster `app.css` dinaikkan `20261202a` → `20261202b` di layout admin & siswa; tiga `visual/*.png` usang dihapus. Tanpa migrasi database.
- Lokasi utama: `app/Controllers/Admin/ReportController.php`, `app/Views/admin/reports/results.php`, `app/Views/admin/reports/essay_grading.php`, `app/Views/admin/reports/manual_grading.php`, hapus `app/Views/admin/reports/recap.php`, `app/Views/layouts/admin.php`, `app/Views/layouts/student.php`, `app/Views/site/home.php`, `public/assets/css/app.css`, `public/assets/css/site.css`, `routes/web.php`, `tests/Integration/ReportWebRoutesTest.php`, `tests/Integration/CbtFeaturesWebRoutesTest.php`, `tests/Unit/AdminTransitionAnimationTest.php`
- Verifikasi: `php -l` PASS (11 file); full suite `439 tests, 2425 assertions` PASS; `migrate:status` UP-TO-DATE. QA browser lokal = NOT RUN.
- Deploy: 2 Des 2026 (commit `fcef545`). `ReportController.php`, `reports/essay_grading.php`, `reports/manual_grading.php`, `reports/results.php`, `layouts/admin.php`, `layouts/student.php`, `site/home.php`, `app.css`, `site.css`, `routes/web.php` terpasang (FTP 226) dan `reports/recap.php` dihapus dari production. Smoke: `/health` 200, `/admin/exams/1/recap` 404, `app.css?v=20261202b` memuat aturan `results-table`, homepage memuat `decoding=async` + fallback hero. Backup remote pra-deploy tersimpan di `storage/backups/manual/`. Uji login & simpan nilai nyata di production = NOT RUN.
 

<a id="fix-110"></a>
### Fix 110 - Koreksi Esai Massal jadi modal di halaman yang sama
- Ringkasan: Tombol "Koreksi Esai Massal" pada halaman Koreksi Jawaban Esai (per sesi) tidak lagi berupa tautan yang pindah ke halaman `essay-grading`. Klik tombol membuka modal di halaman yang sama dan memuat koreksi massal seluruh siswa per-ujian lewat `GET /admin/exams/{id}/essay-grading?partial=1` (mode partial merender hanya blok `[data-essay-grading]` tanpa layout/page-head/script). Perilaku interaktif (nilai cepat, isi massal per soal, simpan semua, lompat J/K) dipindah ke berkas bersama `public/assets/js/essay-grading.js` yang memakai delegasi event dan di-scope ke elemen root, sehingga tidak bentrok dengan `const csrfToken`/fungsi halaman induk dan aman dipakai ulang di modal. View `essay_grading` kini mendukung `$partial`; `ReportController::showEssayGrading()` meneruskan flag `partial` dan mereset filter kelas/status saat partial. Tanpa migrasi database.
- Lokasi utama: `app/Controllers/Admin/ReportController.php`, `app/Views/admin/reports/essay_grading.php`, `app/Views/admin/reports/manual_grading.php`, `public/assets/js/essay-grading.js` (baru), `tests/Integration/ReportWebRoutesTest.php`
- Verifikasi: `php -l` PASS (4 file); `node -c essay-grading.js` PASS; targeted `ReportWebRoutesTest 12 tests, 67 assertions` PASS; full suite `440 tests, 2435 assertions` PASS. QA browser lokal (klik tombol -> modal -> isi massal -> simpan) = NOT RUN.
- Deploy: 2 Des 2026 (commit `4973032`). `ReportController.php`, `reports/essay_grading.php`, `reports/manual_grading.php`, dan `public/assets/js/essay-grading.js` terpasang (FTP 226). Smoke: `/health` 200, `essay-grading.js?v=20261202c` 200 memuat `window.EssayGrading`, `/admin/exams/1/essay-grading?partial=1` 401 tanpa login. Backup remote pra-deploy tersimpan di `storage/backups/manual/`. Uji klik modal & simpan nilai nyata di production = NOT RUN.
 

<a id="fix-111"></a>
### Fix 111 - Perbaiki soal saat import tidak hilang (update di tempat)
- Ringkasan: Di Preview & Validasi Import Soal, tombol "Perbaiki"/"Edit" membuka modal edit baris lalu `submitRowEdit` mempost ke `/admin/questions/import/row` (JSON). Sebelumnya setelah sukses halaman memanggil `location.reload()`, padahal halaman preview dimuat via POST, sehingga reload mengirim ulang form impor dan membuat batch baru (atau kembali ke form unggah) -> hasil perbaikan hilang dan fitur tampak tidak berfungsi. Kini respons JSON (`row` + `result`) dipakai untuk memperbarui baris di tabel (status, tipe, naskah/opsi, aksi) dan seluruh metrik/hitungan di tempat, lalu modal ditutup dan toast tampil. Tanpa migrasi database.
- Lokasi utama: `app/Views/admin/questions/import_preview.php`
- Verifikasi: `php -l` PASS; sintaks JS blok skrip PASS (`node -c`); targeted `QuestionWebRoutesTest 32 tests, 150 assertions` PASS. QA browser lokal (klik Perbaiki -> ubah -> simpan -> baris/metrik terupdate tanpa reload) = NOT RUN.
- Deploy: 3 Des 2026 (commit `6db920f`). `questions/import_preview.php` terpasang (FTP 226). Smoke: `/health` 200, berkas remote memuat `updateRowInTable` dan tidak lagi memuat `window.location.reload`. Backup remote pra-deploy tersimpan di `storage/backups/manual/`. QA klik Perbaiki nyata di production = NOT RUN.


<a id="fix-112"></a>
### Fix 112 - Ringkasan import lebih padat dan nomor soal berurutan
- Ringkasan: Nomor tampilan soal kini urut `#1` sampai `#N`, terpisah dari `row_index` sumber yang tetap dipakai sebagai identitas edit. Ringkasan validasi diringkas ke hitungan siap/total, perlu perbaikan, duplikat, persentase, dan empat statistik kecil; semua memakai hitungan yang sama. Subjudul daftar dipadatkan. Rincian jenis soal ditampilkan di sebelah kanan tombol Duplikat sebagai `PG (n)`, `PGK (n)`, `BS (n)`, `JD (n)`, `IS (n)`, `ES (n)`; tipe dihitung ulang setelah baris diedit.
- Lokasi utama: `app/Views/admin/questions/import_preview.php`, `tests/Integration/QuestionWebRoutesTest.php`
- Verifikasi lokal: `php -l` PASS; inline JS `node -c` PASS; `git diff --check` PASS (peringatan line ending Windows); targeted `QuestionWebRoutesTest 32 tests, 151 assertions` PASS; full suite `440 tests, 2436 assertions` PASS. QA browser = NOT RUN.
- Deploy: 3 Des 2026 (commit `fad694b`). `questions/import_preview.php` terpasang (FTP 226). Smoke `/health` 200; berkas remote memuat `.import-sum`, nomor tampilan `displayIndex`, dan kode tipe `PG`. Backup remote pra-deploy tersimpan lokal. QA tampilan import nyata = NOT RUN.


<a id="fix-113"></a>
### Fix 113 - Ringkasan dan peringatan import dipadatkan
- Ringkasan: Panel Ringkasan Validasi & Kesiapan Import kini ringkas: judul dan persentase pada satu baris, meter 4px, empat statistik (Total, Siap, Duplikat, Bermasalah) berbagi garis pemisah dan menjadi dua kolom di layar sempit. Peringatan soal bermasalah berubah dari kartu besar menjadi satu baris kompak: ikon 22px, teks 12px, salinan singkat "Soal tetap ada di pratinjau. Gunakan tombol Perbaiki pada baris terkait." Banner selalu ada di DOM dengan `hidden` saat tidak ada masalah, dan judulnya ikut diperbarui setelah baris diedit. Tanpa migrasi.
- Lokasi utama: `app/Views/admin/questions/import_preview.php`, `tests/Integration/QuestionWebRoutesTest.php`
- Verifikasi lokal: `php -l` PASS; inline JS `node -c` PASS; targeted `QuestionWebRoutesTest 32 tests, 155 assertions` PASS; full suite `440 tests, 2440 assertions` PASS. QA browser = NOT RUN.
- Deploy: 3 Des 2026 (commit `e76b017`). `questions/import_preview.php` terpasang (FTP 226). Smoke `/health` 200; berkas remote memuat `import-note--compact` dan salinan ringkas. Backup remote pra-deploy tersimpan lokal. QA tampilan import nyata = NOT RUN.


<a id="fix-114"></a>
### Fix 114 - Hapus ringkasan statistik di Preview Import
- Ringkasan: Atas keputusan akhir, panel "Ringkasan Validasi & Kesiapan Import", persentase lolos validasi, progress bar, serta statistik Total/Siap/Duplikat/Bermasalah dihapus seluruhnya dari halaman import. Peringatan ringkas untuk soal yang perlu perbaikan tetap tersedia. Jumlah tab/filter dan alur simpan tetap berfungsi. Tanpa migrasi.
- Lokasi utama: `app/Views/admin/questions/import_preview.php`, `tests/Integration/QuestionWebRoutesTest.php`
- Verifikasi lokal: `php -l` PASS; targeted `QuestionWebRoutesTest 32 tests, 153 assertions` PASS; full suite `440 tests, 2438 assertions` PASS. Run awal full suite mengalami bentrok data uji (`Duplicate entry NISDIFF13520`), rerun bersih. QA browser = NOT RUN.
- Deploy: 3 Des 2026 (commit `1732784`). `questions/import_preview.php` terpasang (FTP 226). Smoke `/health` 200; pemeriksaan remote memastikan panel hilang dan peringatan tetap ada. Backup remote pra-deploy tersimpan lokal. QA visual nyata = NOT RUN.


<a id="fix-115"></a>
### Fix 115 - Label mapel ganda dibersihkan di Bank Soal dan tampilan terkait
- Ringkasan: Nama mapel tidak lagi tampil berulang saat kode hanya versi kapital/variasi tanda baca dari nama yang sama (mis. `BAHASA-SUNDA` + `Bahasa Sunda`). Breadcrumb "Kelompok Kelas (Bahasa Sunda)" kembali netral, judul halaman memuat nama + kelas satu kali, dan metadata hanya menampilkan kode/mayor yang benar-benar berbeda dari nama/jenjang (helper `SubjectLabel::unique`). Kartu mapel menampilkan kode bila kode informatif, atau nama sekali bila kode hanya mengulang nama; baris "Mapel" tidak lagi menduplikasi nama dan berubah menjadi "Kelompok" untuk badge kurikulum. Pola yang sama dipakai pada pratinjau/ekspor bank soal, halaman alokasi soal ujian, dan label mapel laporan. Pemeriksaan database lokal: 0 kelompok nama mapel/kelas ganda. Tanpa migrasi.
- Lokasi utama: `app/Support/SubjectLabel.php`, `app/Views/admin/questions/index.php`, `app/Views/admin/questions/folders.php`, `app/Views/admin/exams/questions.php`, `app/Controllers/Admin/QuestionController.php`, `app/Controllers/Admin/ReportController.php`, `tests/Unit/SubjectLabelTest.php`
- Verifikasi: `php -l` PASS (7 file); `git diff --check` PASS; targeted `100 tests, 429 assertions` PASS; full suite `444 tests, 2448 assertions` PASS. QA login/browser produksi = NOT RUN (halaman admin 401 tanpa sesi).
- Deploy: 3 Des 2026 (commit `9483522`). Enam berkas PHP terpasang (FTP 226) dan SHA-256 lokal/remote cocok; backup remote pra-deploy di `storage/backups/manual/deploy_fix115_20261203_030242/`. Smoke: `/health` 200, `/admin/questions` 401, `/admin/exams/1/questions` 401 (rute terlindungi, bukan 500).


<a id="fix-116"></a>
### Fix 116 - Fullscreen CBT dan pengacakan soal per tipe
- Ringkasan: Layar ujian mewajibkan fullscreen pada browser yang mendukung, dengan pencatatan pelanggaran saat keluar layar penuh. Bank soal yang diacak kini diacak per kelompok tipe dengan urutan tetap: pilihan ganda, kompleks, benar/salah, menjodohkan, lalu esai. Portal siswa ikut dirapikan ke gaya e-wallet (navigasi bawah + kartu).
- Lokasi utama: `app/Services/ExamService.php`, `app/Views/layouts/student.php`, `app/Views/student/exam.php`

<a id="fix-117"></a>
### Fix 117 - Kartu dashboard siswa gaya e-wallet
- Ringkasan: Dashboard siswa memakai kartu ringkasan bergaya e-wallet dengan tombol aksi cepat.
- Lokasi utama: `app/Views/student/dashboard.php`

<a id="fix-118"></a>
### Fix 118 - Kontras portal siswa dan navigasi profil
- Ringkasan: Kontras teks/kartu portal siswa diperbaiki; menu profil dipindah ke navigasi bawah, modal token dipisah ke partial, dan aksi halaman ujian/riwayat dirapikan.
- Lokasi utama: `app/Views/layouts/student.php`, `app/Views/student/exams.php`, `app/Views/student/history.php`, `app/Views/student/partials/token_modal.php`

<a id="fix-119"></a>
### Fix 119 - Dashboard siswa: statistik, grafik, pengumuman, profil
- Ringkasan: Dashboard menampilkan statistik dan grafik nilai, kartu ujian, serta pengumuman. Profil siswa bersifat read-only dengan unggah foto, dan modal token menampilkan persetujuan tata tertib sebelum memulai ujian.
- Lokasi utama: `app/Controllers/StudentExamController.php`, `app/Views/layouts/student.php`, `app/Views/student/dashboard.php`, `app/Views/student/exams.php`, `app/Views/student/profile.php`, `routes/web.php`

<a id="fix-120"></a>
### Fix 120 - Badge hitung mundur ujian mengambang
- Ringkasan: Badge hitung mundur ujian tampil mengambang di dashboard siswa lengkap dengan pintasan cepat.
- Lokasi utama: `app/Views/student/dashboard.php`

<a id="fix-121"></a>
### Fix 121 - Penguatan klien ujian dan kenyamanan membaca soal
- Ringkasan: Copy, paste, klik kanan, dan pintasan diblokir selama ujian dengan peringatan serta pencatatan pelanggaran. Tombol A-/A+ mengatur ukuran teks, gambar soal dapat diperbesar, dan tombol Selesai menampilkan progres jawaban (esai opsional).
- Lokasi utama: `app/Views/student/exam.php`

<a id="fix-122"></a>
### Fix 122 - Posisi banner hitung mundur
- Ringkasan: Banner hitung mundur ujian dipindah ke antara blok statistik dan grafik pada dashboard siswa.
- Lokasi utama: `app/Views/student/dashboard.php`

<a id="fix-123"></a>
### Fix 123 - Hapus daftar ujian duplikat di dashboard
- Ringkasan: Daftar ujian yang mengulang isi halaman Jadwal Ujian dihapus dari dashboard siswa agar tidak redundan.
- Lokasi utama: `app/Views/student/dashboard.php`

<a id="fix-124"></a>
### Fix 124 - iOS tanpa Fullscreen API tidak terkunci
- Ringkasan: Browser yang tidak mendukung Fullscreen API (Safari iPhone/iOS) tidak lagi terkunci di layar ujian; ujian bisa dimulai langsung dan pengawasan kamera tetap berjalan. Browser yang mendukung tetap wajib fullscreen.
- Lokasi utama: `app/Views/student/exam.php`

<a id="fix-125"></a>
### Fix 125 - Hapus soal terpilih/semua di pratinjau impor
- Ringkasan: Pratinjau impor bank soal mendapat tombol hapus baris terpilih dan hapus semua, dengan endpoint pendukung.
- Lokasi utama: `app/Controllers/Admin/QuestionController.php`, `app/Services/QuestionImportBatchHelper.php`, `app/Views/admin/questions/import_preview.php`, `routes/web.php`

<a id="fix-126"></a>
### Fix 126 - Duplikat hanya soal aktif, opsi timpa, dan tabel di sanitizer
- Ringkasan: Pemeriksaan duplikat mengabaikan soal non-aktif. Soal duplikat dapat ditimpa langsung dari pratinjau impor, dan sanitizer HTML mengizinkan tag tabel (`table`, `thead`, `tbody`, `tr`, `th`, `td`) agar tabel soal tampil utuh.
- Lokasi utama: `app/Controllers/Admin/QuestionController.php`, `app/Services/HtmlSanitizer.php`, `app/Services/QuestionImportBatchHelper.php`, `app/Services/QuestionImportDuplicateDetector.php`, `app/Services/QuestionImportService.php`, `app/Services/WordQuestionImportService.php`, `app/Views/admin/questions/import_preview.php`, `tests/Unit/QuestionImportDuplicateTest.php`

<a id="fix-127"></a>
### Fix 127 - Kuota soal acak dibagi proporsional per tipe
- Ringkasan: Saat ujian mengacak soal dan `question_limit` diisi, kuota dibagi ke tiap tipe: minimal 1 soal per tipe (bila kuota mencukupi), sisa dibagi proporsional terhadap kapasitas, total tepat sebesar kuota, dan tidak ada tipe yang melebihi stok soalnya. Urutan tipe tetap dan kasus kuota lebih kecil dari jumlah tipe kini aman (tidak ada irisan 0/negatif).
- Lokasi utama: `app/Services/ExamService.php`, `tests/Unit/StudentExamEngineTest.php`
- Verifikasi: `php -l` PASS; targeted `30 tests, 119 assertions` PASS; full suite `447 tests, 2456 assertions` PASS.
- Deploy: Belum dideploy per 3 Des 2026.

<a id="fix-128"></a>
### Fix 128 - Perbaikan teknis situs publik: favicon, cache aset, header, sitemap, dan tautan Prestasi
- Ringkasan: `/favicon.ico` membalas 404 (berkas tidak ada, rute aplikasi menangkapnya) → ditambahkan `public/favicon.ico` multi-ukuran (16–192 px, dibuat dari `public/assets/images/icon-192.png`) plus rewrite di `.htaccess` root agar docroot produksi (root repo) menemukannya. Aset `.js`/`.css` kini memakai `Cache-Control: public, max-age=604800` di `public/.htaccess` (docroot lokal) dan `.htaccess` root (produksi); rujukan JS/CSS sudah memakai pemarkah `?v=` sehingga perubahan kode tetap langsung terlihat. Header `X-Powered-By` disembunyikan lewat `header_remove()` di `public/index.php`. `SitemapController` tidak lagi memuat `/kebijakan-privasi` bila halaman itu belum terbit (sebelumnya URL 404 ada di sitemap); begitu terbit, URL-nya ikut masuk kembali dengan prioritas 0.4. `/prestasi` (rute dan sitemap sudah ada, tetapi yatim) kini tertaut di menu utama dan footer. Logo footer mendapat `loading="lazy" decoding="async"`; `history-manager.js` mendapat pemarkah `?v=20261209a`.
- Lokasi utama: `public/favicon.ico`, `.htaccess`, `public/.htaccess`, `public/index.php`, `app/Controllers/Site/SitemapController.php`, `app/Views/layouts/public.php`, `tests/Unit/AdminTransitionAnimationTest.php`
- Verifikasi: `php -l` PASS (4 file PHP). Full suite `463 tests, 2517 assertions, 4 failures` — keempatnya sudah ada sebelum perubahan ini dan identik saat perubahan di-stash (`ExamSessionConcurrencyTest` + 3 tes `MonitoringWebRoutesTest`, bergantung state DB uji); tes `AdminTransitionAnimationTest::testLayoutsUseCurrentCssCacheBuster` yang tadinya gagal kini PASS setelah ekspektasi cache-buster diselaraskan ke `20261205c`. Smoke lokal: `/favicon.ico` 200 dengan magic `00 00 01 00`, `app.js`/`site.css` membalas `Cache-Control: public, max-age=604800` + `ETag`, homepage tanpa `x-powered-by`, `/sitemap.xml` 200 tanpa `/kebijakan-privasi`, `/prestasi` 200 dan tertaut di menu serta footer.
- Deploy: 9 Des 2026 (commit `07907ec`). Backup 7/7 berkas produksi ke `storage/backups/manual/deploy-20261209-015856/` (`public/favicon.ico` berkas baru), unggah 8/8 OK, verifikasi unduh-ulang **8/8 MATCH byte-identik**. Smoke produksi: `/health` 200; `/favicon.ico` 200 `image/x-icon` magic `00 00 01 00`; `app.js`/`site.css`/`history-manager.js` membalas `Cache-Control: public, max-age=604800`; homepage tanpa `X-Powered-By`, 1 `<h1>`, `/prestasi` tertaut 3 kali; `/sitemap.xml` 12 URL tanpa `/kebijakan-privasi`; `/.env` dan `/app/...` 403, `/admin/questions/import` 401, URL asing 404; `/sw.js` `/manifest.json` `/offline.html` 200. LiteSpeed tidak mengirim `ETag`, sehingga `max-age` yang menangani cache.

<a id="fix-129"></a>
### Fix 129 - Tautan Kebijakan Privasi disembunyikan sementara (halaman belum terbit)

- Ringkasan: Footer publik menampilkan tautan `/kebijakan-privasi` yang membalas 404 di tiap halaman publik selama halaman tersebut belum terbit. Sitemap sudah sengaja tidak memuatnya (Fix 128); footer tetap melakukannya.
- Lokasi utama: `app/Controllers/Site/SiteController.php`, `app/Views/layouts/public.php`
- Verifikasi: `php -l` PASS (2 file PHP). Full suite `463 tests, 2538 assertions` PASS. Tidak ada tautan `/kebijakan-privasi` yang lolos render footer bila halaman belum published.
- Deploy: 9 Des 2026 (commit `21a79c4`). Tidak ada perubahan migrasi/data.

<a id="fix-130"></a>
### Fix 130 - Request `HEAD` kini diperlakukan sebagai `GET`

- Ringkasan: Semua rute aplikasi membalas **404** pada metode `HEAD` padahal `GET` → **200** (`/health`, `/profil`, `/faq`, dst.; aset statik HEAD 200 karena ditangani server). Pemantau uptime/CDN yang mengirim `HEAD` akan salah melaporkan kegagalan.
- Lokasi utama: `app/Core/Router.php`
- Verifikasi: `php -l` PASS (1 file PHP). Smoke lokal via router dispatch: `HEAD /health` → **200**, `GET /health` → **200**. Full suite `463 tests, 2538 assertions` PASS.
- Deploy: 9 Des 2026 (commit `21a79c4`). Tidak ada perubahan migrasi/data.

<a id="fix-131"></a>
### Fix 131 - Stabilkan tes uji concurrency dan monitoring (state DB uji)

- Ringkasan: `ExamSessionConcurrencyTest::testTwoConnectionsGetSameSessionIdWithoutDuplicateSnapshot` gagal dengan `Process B tidak siap` — proses B memakai `php` dari PATH yang tanpa `pdo_mysql`, sehingga flag `p21_ready_*` tidak pernah ditulis. Tiga tes `MonitoringWebRoutesTest` gagal assert baris `class="row-check" value="<sessionId>"` — `setUp` memakai siswa ambient dari DB uji yang tercemar oleh fixture yang tidak dibersihkan di `ExamSessionConcurrencyTest`. Fix: `proc_open` memakai `PHP_BINARY`; `tearDown` membersihkan fixture (answers/sessions/tokens/pool/classes/exams/questions/students/users); `MonitoringWebRoutesTest::setUp` membuat siswa tetap dengan nama unik.
- Lokasi utama: `tests/Integration/ExamSessionConcurrencyTest.php`, `tests/Integration/MonitoringWebRoutesTest.php`
- Verifikasi: targeted `ExamSessionConcurrencyTest` → **14/14 PASS**; `MonitoringWebRoutesTest` → **15/15 PASS**; full suite → **`463 tests, 2538 assertions` PASS (0 failures)** — turunan dari baseline `463 tests, 2517 assertions, 4 failures`.
- Deploy: 9 Des 2026 (commit `21a79c4`). Tidak ada perubahan migrasi/data.

<a id="fix-132"></a>
### Fix 132 - Transisi navigasi menu lembut via slide (View Transitions) + latar awal aman

- Ringkasan: Perpindahan menu antar halaman publik maupun dashboard terasa cepat, berkedip, atau terlihat memuat setiap kali berpindah halaman. Navigasi internal kini memakai cross-document View Transitions bertipe slide: konten baru masuk dari kanan (`translateX(48px) → 0` + fade in), konten lama keluar ke kiri (`translateX(0) → -48px` + fade out), durasi 240 ms, `cubic-bezier(0.22,0.61,0.36,1)`, fill `both`. Kerangka aplikasi (sidebar/topbar/bottom-nav) cross-fade singkat supaya menu utama tidak ikut menyilang. Fallback fade 200 ms untuk peramban tanpa dukungan View Transitions (`@supports not (view-transition-name: none)`). `prefers-reduced-motion: reduce` menonaktifkan seluruh animasi peralihan. Latar awal `html { background }` ditulis inline di `<head>` tiap shell (public/admin/siswa/auth) supaya tidak ada kedip putih sebelum CSS utama diunduh. Posisi gulir sidebar dipulihkan lewat `sessionStorage`. Cache buster `app.css`/`app.js` `v=20261210a`; SW cache `sma-almumin-v5-20261210a`.
- Lokasi utama: `app/Views/layouts/public.php`, `app/Views/layouts/admin.php`, `app/Views/layouts/student.php`, `app/Views/auth/_shell.php`, `public/assets/css/site.css`, `public/assets/css/app.css`, `public/assets/css/auth.css`, `public/assets/js/app.js`, `public/sw.js`, `tests/Unit/AdminTransitionAnimationTest.php`
- Verifikasi: `php -l` PASS; `node --check` PASS; `git diff --check` PASS; relevan `AdminTransitionAnimationTest`, `PublicNavigationTest`, `TasmiWebRoutesTest`, `QuranTest` → **22 tests, 225 assertions OK**; full suite → **481 tests, 2720 assertions, 1 failure** (`ExamSessionConcurrencyTest`, environment/subprocess `pdo_mysql`, bukan regresi). Headless Chrome + CDP → slide transisi **berjalan** (public: `siteContentIn`/`siteContentOut`; dashboard: `contentSlideIn`/`contentSlideOut`), `pageswap YES` + `pagereveal YES`. QA browser manusiawi = NOT RUN.
- Deploy: Belum dideploy per 10 Des 2026 (commit `86df3ec`); modul Tasmi (`2026_12_09_000090_create_tasmi_tables.php`) ikut ter-commit pada commit yang sama dan wajib migrasi di produksi sebelum verifikasi `/health`.

<a id="fix-133"></a>
### Fix 133 - Peningkatan modul Tasmi' 11 fase (kehadiran, laporan, notifikasi, rubrik, badge, filter, pengaman regrade)

- Ringkasan: Sebelas peningkatan modul Tasmi' dikerjakan berurutan dan masing-masing tuntas sampai produksi: (1) tabel "Hasil" lama di detail jadwal ujian disembunyikan; (2) laporan/rekap per siswa + cetak + ekspor CSV; (3) status kehadiran peserta (hadir/tidak hadir/batal) beserta dampak kuota & rekap; (4) pembatasan per wali/murrobi — guru hanya mengelola dan menilai kelas yang diampu; (5) notifikasi in-app siswa untuk setoran diverifikasi/ditolak dan hasil ujian keluar; (6) pengaman hapus hari pelaksanaan (`422` bila masih ada pendaftar, `force=1` menghapus + notifikasi pembatalan); (7) daftar siswa sekelas yang belum mendaftar + pencarian; (8) rubrik penilaian 4 aspek dengan bobot tetap (Kelancaran 30 / Tajwid 30 / Makhraj 25 / Adab 15 — rubrik lengkap menghitung nilai otomatis, kosong semua memakai nilai manual, terisi sebagian `422`); (9) badge jumlah setoran menunggu verifikasi di sidebar admin yang mengikuti lingkup guru dan tetap terbaca pembaca layar; (10) filter & pencarian peserta ujian server-side (nama/NISN/no. induk, kehadiran, status nilai) tanpa mengubah total pada kartu statistik; (11) pengaman edit hasil terverifikasi — hanya admin boleh mengubah hasil final, audit menyimpan nilai lama dan baru (`old`/`new`/`changed`), notifikasi "nilai diperbarui" hanya dikirim bila nilai benar-benar berubah, peserta berstatus batal ditolak `422`, dan tabel menampilkan penilai serta tanggal.
- Lokasi utama: `app/Controllers/Admin/TasmiController.php`, `app/Repositories/TasmiRepository.php`, `app/Support/TasmiRubric.php`, `app/Support/Notify.php`, `app/Repositories/NotificationRepository.php`, `app/Controllers/Student/NotificationController.php`, `app/Views/admin/tasmi/jadwal-show.php`, `app/Views/admin/tasmi/laporan.php`, `app/Views/student/tasmi.php`, `app/Views/student/notifikasi.php`, `app/Views/layouts/admin.php`, `app/Views/layouts/student.php`, `public/assets/css/app.css`, `routes/web.php`, `database/migrations/2026_12_10_000092_add_tasmi_attendance.php`, `2026_12_10_000093_create_user_notifications.php`, `2026_12_10_000094_add_tasmi_rubric.php`, `tests/Integration/TasmiWebRoutesTest.php`, `tests/Unit/AdminTransitionAnimationTest.php`
- Verifikasi: `php -l` PASS tiap fase; `TasmiWebRoutesTest` tumbuh dari 3 tes (fase 5) menjadi **45/45 PASS (287 assertions)** pada fase 11; suite penuh terakhir **517 tests, 2961 assertions, 1 failure** (`ExamSessionConcurrencyTest`, environment/subprocess `pdo_mysql`, bukan regresi); verifikasi UI headless Chrome + CDP PASS untuk fase 5–11 (badge "2" + aria benar, filter peserta 3→1 baris, modal regrade menampilkan nilai lama 80 → 91 "Mumtaz", guru melihat "Hanya admin dapat mengubah"); audit UI tercatat `{"old":{"score":80},"new":{"score":91},"changed":true}` dan notifikasi "Nilai ujian tasmi' diperbarui: 80 → 91". QA browser manusiawi = NOT RUN.
- Deploy: 10 Des 2026, commit `b97161f` → `482a0be` → `ded1ce0` → `c4956db` → `4a21ac7` → `856886a` → `4c04bc9` → `21d72d0` → `ca94076` → `898b77e` → `ad48e03` (HEAD = `origin/main`). Backup per fase di `storage/backups/manual/deploy-20261210-*`; fase 6–11 terverifikasi SHA-256 MATCH (3/3, 3/3, 5/5, 4/4, 3/3, 3/3). Migrasi produksi: `000092` (15:53), `000093` (19:30:12), `000094` (14:09:24 UTC). Smoke produksi: `/` 200, `/health` 200, `/tasmi` 200, `/admin/tasmi/jadwal/1` 401, route palsu 404, aset 200; log aplikasi 0 error/warning pasca-deploy. Laporan rinci: `refactor-v2.0/reports/TASMI-02-REPORT.md` (gitignored).

<a id="fix-134"></a>
### Fix 134 - Pulihkan unduh template import siswa + penjaga resolusi handler rute

- Ringkasan: Tombol **Download Template Excel** pada halaman import siswa berakhir 500 karena `routes/web.php:293` menunjuk `App\Controllers\Admin\StudentController::downloadTemplate` yang sudah tidak ada (method itu tergantikan saat `c5857ed`). Method dikembalikan dengan pola yang sama seperti `TeacherController::downloadTemplate` (`Auth::requireRole('admin')`, `StudentImportService::generateTemplate()`, header XLSX, `Content-Disposition: attachment; filename="template-import-siswa.xlsx"`, `Content-Length`, `echo`, `exit`). Tes regresi baru memeriksa seluruh handler rute yang menunjuk controller (274 handler) dan secara khusus memastikan rute `GET /admin/students/import/template` menuju method yang ada, sehingga regresi sejenis terdeteksi sebelum rilis.
- Lokasi utama: `app/Controllers/Admin/StudentController.php`, `tests/Integration/RouteHandlerResolutionTest.php`
- Verifikasi: `php -l` PASS (2 file); `git diff --check` PASS; `RouteHandlerResolutionTest` + `StudentWebRoutesTest` → **7 tests, 30 assertions PASS**; sapuan handler rute lokal → **274 handler, semuanya resolve**; dispatch lokal `GET /admin/students/import/template` menghasilkan **8.104 byte** berkas XLSX valid (signature `PK`); suite penuh → **`519 tests, 2974 assertions` OK**.
- Deploy: commit `15c05ce` (push `f26aba5..15c05ce`). Backup file produksi lama di `storage/backups/manual/deploy-20261211-094622/` dan terbukti identik dengan `HEAD^`. **Insiden deploy (dicatat jujur):** unggah FTPS memutus koneksi data setelah file tujuan dipotong, sehingga `StudentController.php` produksi sempat menjadi **0 byte** (terdeteksi lewat `SIZE`/`MDTM`). File dipulihkan lewat cPanel Fileman API (`save_file_content`, `status:1`), lalu diverifikasi: `SIZE` = **14.059 byte** dan **SHA-256 remote = lokal** (`4d291aad39ed891403af2ff2a3f0a4e81d0265cdd21951b6594a9d38ea3e73c5`). Smoke produksi pasca-pulih: `/health` 200, `/` 200, `/admin/login` 200, `/spmb` 200, `/berita` 200, `/sitemap.xml` 200; `/admin/students` 401, `/admin/students/import` 401, `/admin/students/import/template` **401** (guard `Auth::requireLogin()`), yang membuktikan handler kini dieksekusi alih-alih 500. Unduhan XLSX produksi dengan sesi admin sungguhan = **NOT RUN** (tidak ada sesi admin di lingkungan ini). Tidak ada perubahan migrasi/data.

<a id="fix-135"></a>
### Fix 135 - Tasmi' multi-penilai: beberapa guru penilai berkuota dalam satu jadwal

- Ringkasan: Satu jadwal ujian tasmi' sebelumnya hanya memuat satu guru penilai (`examiner_teacher_id`), padahal satu gelombang ujian bisa dinilai beberapa guru. Kini satu jadwal memuat banyak guru penilai dengan kuota masing-masing: tabel baru `tasmi_schedule_evaluators` (unik per `schedule_id` + `teacher_id`), kolom `evaluator_id` pada `tasmi_registrations`, dan backfill idempotent dari examiner lama agar data lama tetap terbaca. Form "Buat Jadwal Tasmi'" punya baris guru penilai + kuota yang bisa ditambah/dihapus; halaman detail punya tabel "Guru Penilai & Kuota Peserta" (terisi/sisa + badge "Penuh") beserta form tambah/ubah/hapus penilai. Portal siswa menampilkan pilihan penilai dengan sisa kuota, opsi penuh dinonaktifkan, dan kuota ditegakkan atomik saat registrasi. Jadwal/pendaftaran lama tanpa evaluator tetap sah (fallback nama examiner), dan `/tasmi` publik serta dashboard siswa menampilkan gabungan nama penilai.
- Lokasi utama: `database/migrations/2026_12_11_000095_add_tasmi_schedule_evaluators.php`, `app/Repositories/TasmiRepository.php`, `app/Controllers/Admin/TasmiController.php`, `app/Controllers/Student/TasmiController.php`, `app/Views/admin/tasmi/jadwal.php`, `app/Views/admin/tasmi/jadwal-show.php`, `app/Views/student/tasmi.php`, `app/Views/student/dashboard.php`, `app/Views/site/tasmi.php`, `routes/web.php`, `tests/Integration/TasmiWebRoutesTest.php`
- Verifikasi: `php -l` PASS (25 file); `node --check` PASS; `git diff --check` PASS; `TasmiWebRoutesTest` + `AdminTransitionAnimationTest` -> **60 tests, 390 assertions OK**; suite penuh -> **529 tests, 3027 assertions OK**. E2E Playwright (headless Chrome) PASS: admin membuat jadwal dengan 2 penilai lewat baris dinamis (tambah/hapus berfungsi); siswa A melihat "sisa 2 kursi"/"sisa 1 kursi" lalu memilih RONI (kuota 1) dan terdaftar pada Juz 30 dengan "Guru penilai: RONI ROMANTIS"; siswa B melihat opsi RONI `disabled` + "(kuota penuh)" lalu mendaftar KURNIAWAN pada Juz 29; detail admin menampilkan RONI terisi 1/sisa 0 + badge "Penuh" dan KURNIAWAN terisi 1/sisa 1, serta kolom penilai pada tiap peserta. Data uji beserta password siswa sementara sudah dihapus/dipulihkan. QA browser manusiawi = NOT RUN.
- Deploy: Belum dideploy per 11 Des 2026 (commit `d9ced58`, sudah di-push). Migrasi `2026_12_11_000095_add_tasmi_schedule_evaluators.php` wajib dijalankan di produksi sebelum modul dipakai; tidak ada data yang diubah selain backfill aditif.

<a id="fix-136"></a>
### Fix 136 - Navigasi panel tanpa kedip: progress bar tipis, Speculation Rules, dan revalidasi tombol kembali

- Ringkasan: Perpindahan menu masih menampilkan overlay "Memuat..." dan animasi transisi yang terasa setengah jadi. Overlay dihapus dan diganti progress bar tipis `#app-progress`: baru muncul setelah 140 ms (navigasi cepat tanpa kedip), punya watchdog 10 detik, dan tautan unduhan/ekspor/cetak tidak memicunya. Transisi View Transitions dipendekkan menjadi konten naik 8 px + fade 160 ms dengan kerangka 1 ms. Tiga layout memasang Speculation Rules ber-nonce: publik `prerender` eagerness `moderate`; admin/siswa `prefetch` `moderate` dengan pengecualian logout, template, ekspor, unduhan, cetak, `/student/exam/*`, dan `/student/notifikasi*`. Agar prefetch berhasil, header HTML menjadi `Cache-Control: no-cache, private` (sebelumnya `no-store` bawaan sesi PHP + Pragma/Expires dihapus); konsekuensinya halaman terautentikasi bisa masuk bfcache, sehingga layout admin/siswa menambahkan guard `pageshow`/`back_forward` yang selalu me-reload saat tombol kembali dipakai (setelah logout berakhir di 401, bukan data panel). Endpoint unduhan XLSX/PDF/Word diberi `Cache-Control: private, no-store`. Versi aset dinaikkan ke `20261211a` termasuk precache service worker.
- Lokasi utama: `public/assets/js/app.js`, `public/assets/css/app.css`, `public/assets/css/site.css`, `app/Views/layouts/admin.php`, `app/Views/layouts/student.php`, `app/Views/layouts/public.php`, `app/Views/auth/_shell.php`, `app/Views/errors/http.php`, `app/Views/ppdb/_shell.php`, `public/index.php`, `public/sw.js`, `app/Controllers/Admin/ClassController.php`, `MajorController.php`, `SubjectController.php`, `StudentController.php`, `TeacherController.php`, `QuestionController.php`, `tests/Unit/AdminTransitionAnimationTest.php`
- Verifikasi: `php -l` PASS (25 file); `node --check` PASS (`app.js`, `sw.js`); `git diff --check` PASS; suite penuh -> **529 tests, 3027 assertions OK**. Headless Chrome: prefetch admin berstatus `Ready` dan navigasi klik turun dari ~441 ms (baseline tanpa prefetch) menjadi ~290 ms publik / ~277 ms admin (`responseStart` 13-16 ms); Back saat masih login selesai ~116 ms dan memuat ulang dokumen (`type=reload`); setelah logout, dua kali Back berakhir di halaman 401 "Anda perlu akses yang sesuai" tanpa sidebar/data panel (PASS); tautan unduhan tidak menampilkan progress bar (PASS). Prerender publik **NOT RUN**: CDP menonaktifkan prerendering (`PrerenderingDisabledByDevTools`) dan headless tidak mengaktifkannya. QA browser manusiawi = NOT RUN.
- Deploy: Belum dideploy per 11 Des 2026 (commit `89f7167`, sudah di-push). Tidak ada perubahan migrasi/data.

<a id="fix-137"></a>
### Fix 137 - Login siswa memakai NIS/NISN dan PIN/password

- Ringkasan: Formulir masuk siswa tidak lagi meminta username. Siswa masuk dengan **NIS atau NISN** dan **PIN/password**. PIN di sini adalah password yang sama, bukan kode terpisah, jadi tidak ada kolom database baru. Query login hanya mencocokkan `students.student_number` dan `students.nisn`; bila sebuah nilai cocok dengan NIS satu siswa dan NISN siswa lain, NIS diprioritaskan. Pesan kosong dan pesan gagal memakai istilah baru. Label, placeholder, teks pengantar, dan tautan bantuan ikut diperbarui.
- Lokasi utama: `app/Controllers/AuthController.php`, `app/Views/auth/student-login.php`, `app/Views/auth/_shell.php`, `tests/Integration/AuthWebRoutesTest.php`
- Verifikasi: `php -l` PASS (4 file); `AuthWebRoutesTest` -> **5 tests, 20 assertions OK**; login HTTP lokal dengan NIS `VERIFY-2A5B8A` dan NISN `8867423798` -> dashboard siswa **PASS** (siswa uji sementara dihapus); suite penuh -> **530 tests, 3025 assertions, 1 failure** (`PpdbRepositoryTest::testPaginateAndStatusCounts`; berkas PPDB tidak diubah oleh commit ini, jadi kegagalan itu bukan regresi auth).
- Deploy: commit `0eb95b0` (push `1a87342..0eb95b0`). Backup tiga berkas produksi di `storage/backups/manual/deploy-20261214-login-nis/` dan byte-size-nya identik dengan blob `HEAD^`. Insiden deploy dicatat jujur: rename FTP ke nama target ditolak `451`, sementara berkas target `AuthController.php` sudah terhapus lebih dulu; berkas sempat hilang beberapa detik lalu dipulihkan dengan unggah langsung. Hasil akhir diverifikasi unduh-ulang: **SHA-256 remote = lokal 3/3** (`71364EE6...F084`, `4E7297...EBC8`, `C5A944...EFFE`). Smoke produksi: `/health` 200, `/login` menampilkan NIS/NISN dan PIN/password, POST kredensial salah menampilkan "NIS/NISN atau PIN/password tidak sesuai", `/admin/login` tetap 200. Login siswa nyata di produksi = **NOT RUN** (tidak ada kredensial siswa). Tidak ada perubahan migrasi/data.

<a id="fix-138"></a>
### Fix 138 - Revisi login siswa: satu kolom untuk NIS, NISN, PIN, atau password

- Ringkasan: Merevisi Fix 137. Formulir masuk siswa kini **hanya satu isian**. Nilai yang diisi boleh berupa **NIS, NISN, PIN, atau password**; PIN dan password adalah nilai sandi yang sama. Pencarian berurutan: NIS/NISN dulu (NIS diprioritaskan bila bentrok), lalu sandi dicocokkan dengan salinan enkripsi `password_recovery` milik siswa aktif. Sandi yang dipakai lebih dari satu akun ditolak agar tidak memilih akun yang salah. Isian gagal tidak diulang ke formulir karena isian itu bisa berupa sandi. Karena sandi perlu dicocokkan dari salinan enkripsi, `password_recovery` kini **tidak dihapus setelah login siswa**, dan setelah siswa mengganti sandinya sendiri, salinan enkripsi sandi baru disimpan (perubahan ini hanya untuk peran siswa; guru dan administrator tetap dikosongkan). Akun siswa yang salinannya memang sudah kosong tetap bisa masuk dengan NIS/NISN; isian sandi untuk akun itu hanya jalan lagi setelah admin mereset password. Tidak ada perubahan migrasi/data.
- Lokasi utama: `app/Controllers/AuthController.php`, `app/Controllers/SettingsController.php`, `app/Views/auth/student-login.php`, `app/Views/auth/_shell.php`, `tests/Integration/AuthWebRoutesTest.php`, `tests/Integration/SettingsWebRoutesTest.php`
- Verifikasi: `php -l` PASS (6 berkas); `AuthWebRoutesTest` + `SettingsWebRoutesTest` -> **17 tests, 73 assertions OK**; login HTTP lokal lewat satu kolom dengan NIS, NISN, dan PIN/password berhasil membuka dashboard, nilai salah ditolak dan tidak diulang ke formulir; suite penuh -> **532 tests, 3034 assertions, 1 failure** (`PpdbRepositoryTest::testPaginateAndStatusCounts`; berkas PPDB tidak berubah pada commit ini, jadi bukan regresi auth).
- Deploy: commit `29d029c` (push `e24fd17..29d029c`). Backup empat berkas produksi di `storage/backups/manual/deploy-20261214-login-satu-kolom/`. Unggah langsung, diverifikasi unduh-ulang: **SHA-256 remote = lokal 4/4** (`09A61C...EE5B0`, `1E357B...A1C7`, `14BA34...FA0E4EF`, `AB94D5...418524`). Smoke produksi: `/health` 200, `/login` menampilkan satu isian `credential` tanpa isian `password`, POST nilai salah menampilkan pesan baru dan nilai tidak diulang. Login siswa nyata di produksi = **NOT RUN** (tidak ada kredensial siswa).

<a id="fix-139"></a>
### Fix 139 - Login siswa: hapus pengulangan daftar kredensial

- Ringkasan: Halaman masuk siswa tidak lagi menyebut daftar NIS/NISN/PIN/password empat kali. Label isian tetap satu-satunya tempat daftar itu disebut. Lead kartu menjadi "Gunakan akun yang diberikan sekolah.", lead samping menjadi "Ikuti ujian CBT dan lihat hasil yang dirilis guru.", dan placeholder menjadi "Masukkan NIS, NISN, PIN, atau password Anda". Tidak ada perubahan logika masuk, rute, atau data.
- Lokasi utama: `app/Views/auth/student-login.php`, `app/Views/auth/_shell.php`
- Verifikasi: `php -l` PASS (2 berkas); `git diff --check` bersih; `AuthWebRoutesTest` -> **7 tests, 26 assertions OK**. Test lama tetap memeriksa `name="credential"` tunggal dan label "NIS, NISN, PIN, atau password", jadi kontrak formulir tidak berubah.
- Deploy: commit `b690414` (push `b8c9894..b690414`). Backup dua berkas produksi di `storage/backups/manual/deploy-20261214-163327-login-label/`; blob `_shell.php` lama terverifikasi sama dengan yang terpasang (`14BA34D1...FA0E4EF`). Unggah langsung, diverifikasi unduh-ulang: **SHA-256 remote = lokal 2/2** (`1FE62E8C...4805FAA0`, `551CE707...`). Smoke produksi: `/health` 200, `/login` 200 memuat "Gunakan akun yang diberikan sekolah", "Ikuti ujian CBT dan lihat hasil yang dirilis guru", dan placeholder baru; dua kalimat lama tidak lagi muncul; POST isian salah menampilkan "tidak sesuai"; `/admin/login` 200. Login siswa nyata di produksi = **NOT RUN** (tidak ada kredensial siswa).

## Catatan pendukung (9 Desember 2026)

- **Migrasi FULLTEXT/index — pencarian 500 di lokal dan produksi.** Saat smoke, `/cari?q=...` membalas 500: `SQLSTATE[HY000] 1191 Can't find FULLTEXT index matching the column list` di `app/Repositories/PostRepository.php:122` (tercatat di `storage/logs/app-2026-12-09.log`). Penyebab: `2026_12_04_000082_add_quality_indexes.php` dan `2026_12_04_000083_add_fulltext_search_indexes.php` (commit `c5857ed`) belum pernah dijalankan di DB mana pun. Lokal: `php bin/console migrate` → 2 migrasi `[OK]`, `migrate:status` = `UP-TO-DATE` (15 terapkan). Produksi: memakai pola tercatat Fix 101 — runner sementara bertoken diunggah lewat FTP, dipanggil sekali dengan header `X-Mt-Key` (token tidak masuk access log), lalu dihapus dan terbukti hilang (FTP list bersih, HTTPS 404). Respons runner: `{"pending_before":[...82,...83],"executed":[...82,...83],"pending_after":[],"indexes":{"media.ft_media_search":3,"posts.ft_posts_search":3,"ppdb_registrants.ft_ppdb_search":4,"exam_sessions.idx_sessions_status_ends":2,"questions.idx_questions_class":1}}`. Verifikasi: `/cari?q=sekolah|ppdb|guru` → **200** (sebelumnya 500), `/health` 200, halaman publik 200, `/.env` 403, `/admin/...` 401, log tanpa error baru setelah migrasi. Catatan jujur: runner tidak meninggalkan baris `Executing migration` di `app.log` (penulisan Logger ditekan `@`), sehingga bukti keberhasilan diambil dari respons runner dan `INFORMATION_SCHEMA`, bukan dari log. Migrasi hanya menambah indeks; tidak ada baris data yang diubah.

- **Pemeriksaan kebersihan/keamanan docroot produksi — 3 tindakan (9 Des).** Hasil pemeriksaan: berkas sampah `.fix102tmp__form_fields.php` (0 byte, 2 Des) masih ada di docroot produksi; `/scripts/` mengizinkan directory listing (3 skrip backup, terbukti tanpa kredensial); `README.md`/`DEPLOY.md`/`AGENTS.md`/`DESIGN.md`/`.gitignore` bisa diunduh (isinya identik dengan repo GitHub yang memang public, tetapi tidak perlu terbuka dari web). Tindakan: (1) berkas sampah dihapus via FTP `DELE` — daftar docroot 39 → 38 entri, file hilang, HTTPS `GET` kini **404**; (2) `scripts` ditambahkan ke aturan blokir direktori internal di `.htaccess` root (`[F,L]`, pola sama dengan `config|storage|...` yang sudah terbukti); (3) `<FilesMatch>` baru menolak berkas `.md` dan `.gitignore` dari docroot. Pilihan `Options -Indexes` tidak dipakai karena berisiko 500 bila `AllowOverride` tidak mengizinkannya. **Verifikasi lokal:** `.htaccess` root hanya bisa diuji dengan docroot = root repo (docroot lokal = `public/`), jadi dijalankan instance Apache sementara (conf turunan dari `httpd.conf` Laragon, `Listen 127.0.0.1:8099`, `AllowOverride All`) → **17/17 PASS** (`/` `/health` `/faq` `/cari` `/favicon.ico` `/assets/js/app.js` 200 + `max-age`; `/scripts/` `/scripts/backup-offsite.sh` `/README.md` `/DEPLOY.md` `/AGENTS.md` `/DESIGN.md` `/.gitignore` `/.env` `/config/` `/storage/` 403; `/halaman-tidak-ada` 404), instance uji dimatikan dan port 8099 dibebaskan. **Deploy:** commit `3de6e4d` (push `691324b..3de6e4d`), backup `.htaccess` produksi ke `storage/backups/manual/deploy-20261209-053310/`, unggah OK, unduh-ulang **MATCH byte-identik**, `/health` 200 sebelum dan sesudah. **Smoke produksi HTTPS: 18/18 PASS** — `/scripts/` dan `/scripts/backup-offsite.sh` 403 (listing mati), keempat berkas `.md` + `/.gitignore` 403, `/.env` 403, halaman utama/`/health`/`/faq`/`/cari`/`/favicon.ico`/`/sitemap.xml`/`/manifest.json`/`/sw.js` 200, URL asing 404, URL berkas sampah 404. Catatan jujur: satu permintaan pada rangkaian smoke sempat membalas `000` (kegagalan jaringan sesaat) dan ketika diulang terkonfirmasi `404`.

- **Perbaikan lanjutan A1–A3 dan full suite hijau (9 Des).** Footer publik menyembunyikan tautan `/kebijakan-privasi` selama halaman belum terbit (A1); Router kini memperlakukan `HEAD` sebagai `GET` (A2); suite uji stabil (A3). Verifikasi: full suite `463 tests, 2538 assertions` **OK (0 failures)**; smoke lokal via router dispatch `HEAD /health` → **200**; smoke produksi HTTPS `HEAD /health` → **200**, `HEAD /` → **200**, `GET /` → **200**, `GET /sitemap.xml` → **200**, `/kebijakan-privasi` → **404**. Deploy: commit `21a79c4` (push `07bbd78..21a79c4`).

## Catatan pendukung (3 Des 2026)
- `6a893ab` Waktu mulai/selesai hasil ujian memakai `LocalTime` (jam + WIB, tanggal di subteks); `LocalTime::formatDate()` ditambah beserta tesnya.
- `cd389b0` Tes duplikat soal diselaraskan dengan perilaku Fix 126 (soal non-aktif tidak dihitung duplikat).
- `85d067f` `PracticeExamSeeder` menyiapkan ujian latihan XI (PG 5, BS 3, Esai 2); hanya berjalan di non-produksi atau bila `SEED_PRACTICE_EXAM=true`.
- `420e4e3` Entropi nama akun fixture tes diperbesar agar tidak bentrok dengan data sisa run sebelumnya.
