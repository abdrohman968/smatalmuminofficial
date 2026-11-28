# Progres Perbaikan Antislop â€” Menu Jadwal Ujian & Monitoring

Terakhir diperbarui: 2026-11-13
Sumber temuan: `anti-slop/audit-001-2026-11-12.md`, `anti-slop/audit-002-2026-11-13.md`
Status: Audit 001 **selesai**, Tahap 3 (modal edit) **selesai**, Audit 002 **selesai diperbaiki**.

## Tahap 4 â€” Perbaikan menu Monitoring (13 Nov 2026, selesai)

| # | Aturan | Status | Perubahan |
|---|--------|--------|-----------|
| 1 | R-36 | âœ… (perilaku diubah sesuai permintaan) | Reset sesi kini **ala ANBK/TKA**: `MonitoringService::resetSession` mengaktifkan kembali sesi (status kembali `in_progress`, `ends_at` = sekarang + durasi ujian, dibatasi `closes_at`), jawaban terakhir dipertahankan, siswa melanjutkan pengerjaan. Sesi `submitted` ditolak (409). `resetAll` selaras: sesi terhenti (expired/cancelled) diaktifkan ulang; sesi selesai & ujian lewat jendela waktu tidak disentuh. Copy modal + flash + label ("Ya, Reset Semua", bukan "Unlock") diselaraskan dengan perilaku nyata. |
| 2 | R-03 | âœ… | `.icon-link` 28px + `::after` inset -8px (area sentuh 44px); `.row-actions` gap 2â†’16px agar hit area tidak tumpang tindih. |
| 3 | R-25 | âœ… | `.badge-warning`/`.tag-amber` teks `#b06005` â†’ `#9a5204` (4.24:1 â†’ ~5.3:1). |
| 4 | R-02 | âœ… | Placeholder em dash `â€”` diganti `-` di 10 tempat (index + show). |
| 5 | R-26 | âœ… | "N Peringatan" jadi `<button class="badge badge-warning badge-as-action">` (bukan `<a href="javascript:void(0)">`). |
| 6 | R-27 | âœ… | Helper `setModalBusy`: tombol submit modal aksi dinonaktifkan + teks "Memproses..." saat fetch, dikembalikan saat gagal (proteksi klik ganda). |
| 7 | R-05 | âœ… | `MonitoringController::index` kini paginate 20 siswa/halaman (COUNT + LIMIT/OFFSET) + footer pagination di view. |
| 8 | C-1 | âœ… | Inline style dipindah ke kelas CSS: `.monitoring-search`, `.monitoring-stats`, `.monitoring-filter-grid` (responsif), `.modal-context`, `.integrity-*` (termasuk builder baris di JS kini pakai kelas), dot status memakai `.status-dot status-online`, inline padding empty-state dihapus. Lebar kolom th dibiarkan sebagai parameter tata letak tabel. |

Test disesuaikan: `testResetsSessionSafelyAllowingFreshAttempt` diganti `testResetsSessionReactivatesAndKeepsAnswers` (sesi tidak dihapus, jawaban terakhir dipertahankan, waktu dihitung ulang) + test baru `testResetSessionRejectsSubmittedSession`.

Verifikasi: `php -l` 5 file lolos; `php vendor/bin/phpunit` **111 tests, 543 assertions, OK**.

Catatan desain: setelah reset, siswa melanjutkan dengan durasi penuh yang dihitung ulang (dibatasi jendela waktu ujian) karena aplikasi tidak menyimpan sisa durasi per sesi. Jika ingin sisa waktu asli dipertahankan, diperlukan skema pencatatan durasi terpakai â€” tindak lanjut opsional.

## Tahap 5 â€” Sisa waktu asli dipertahankan saat reset (13 Nov 2026, selesai)

Tindak lanjut opsional dari Tahap 4, sesuai konfirmasi pengguna (semantik ANBK murni):

- `MonitoringService::resetSession` dan `MonitoringController::resetAll`: `ends_at` asli **tidak diubah** bila masih di masa depan (sisa waktu asli terus berjalan); bila sudah lewat, sesi dibuka ulang dengan durasi ujian penuh (dibatasi `closes_at`) karena sisa 0 menit membuat sesi tak terpakai.
- Copy modal reset (per-peserta dan reset-all) menjelaskan kedua kasus tersebut.
- Test: `testResetsSessionReactivatesAndKeepsAnswers` diperkuat (sisa waktu â‰ˆ 60 menit asli dipertahankan, `> 3500s`) + test baru `testResetSessionGrantsFreshDurationWhenOriginalTimeExpired`.

Verifikasi: `php -l` 5 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

## Tahap 6 â€” Peringkasan teks konfirmasi/informasi aksi (13 Nov 2026, selesai)

Permintaan: teks penjelasan pada setiap dialog/konfirmasi/flash dibuat singkat, tidak bertele-tele.

- Dialog Reset Semua Sesi: dari 3 kalimat menjadi 1 kalimat ringkas yang tetap memuat 3 fakta penting (jawaban tersimpan, sisa waktu asli / durasi penuh, sesi selesai tidak diubah).
- Modal reset per-peserta: peringatan dipangkas jadi 2 frasa ("Jawaban terakhir dipertahankan. Siswa melanjutkan dengan sisa waktu asli; bila sudah habis, durasi dihitung ulang.").
- Modal batalkan sesi: "Sesi dihentikan dan ditandai Dibatalkan."
- Flash & pesan API (Monitoring + ExamController) membuang "berhasil", kata ganda, dan penjelasan panjang: contoh "Jadwal 'X' dibuat sebagai draft. Token: ... Lanjutkan alokasi bank soal.", "Sesi dibatalkan.", "Token lama dicabut, token baru diterbitkan."
- Konfirmasi hapus jadwal: "Hapus jadwal ini? Ujian dengan riwayat peserta akan diarsipkan."
- Strip peringatan edit (halaman + modal): "N peserta aktif. Konfigurasi terkunci hingga semua sesi selesai."
- Disclaimer integritas ("Sinyal browser merupakan indikator aktivitas, bukan bukti mutlak kecurangan.") dipertahankan karena dituntut design.md Â§15.

Verifikasi: `php -l` 7 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

## Tahap 7 â€” Peringkasan teks di seluruh aplikasi (13 Nov 2026, selesai)

Perluasan Tahap 6 ke semua menu (permintaan: "termasuk seluruh aplikasi ini, tidak hanya di menu monitoring").

**Controller**
- `QuestionController`: 9 flash dipangkas ("Butir soal ditambahkan.", "Perubahan soal disimpan.", "Status soal diperbarui.", "Soal dipakai di ujian; status diubah ke nonaktif.", "Soal dihapus permanen.", "N soal diaktifkan/dinonaktifkan.", "Hapus selesai: ...", "Salinan soal dibuat.") + pesan AI "Tulis naskah soal terlebih dahulu."
- `SettingsController`: "Pengaturan disimpan.", "Profil diperbarui."
- `QuestionImportService`: "Diimpor N butir soal."
- `MonitoringController`: "Kehadiran diperbarui."
- `ReportController`: "Nilai esai disimpan.", "Nilai dihitung ulang."
- `AdminController`: "Simpan token ini; tidak ditampilkan lagi."
- Pesan API CRUD 6 controller (Kelas, Jurusan, Siswa, Mapel, Guru, Pengguna): kata "berhasil" dihapus ("Kelas ditambahkan.", "Data siswa diperbarui.", dst.).
- 6 controller CRUD: 22 pesan `?success=...` redirect dipangkas (mis. "Status mata pelajaran berhasil diubah" â†’ "Status mapel diubah").

**View**
- Konfirmasi hapus mapel (folder): "Hapus mapel KODE? Mapel yang masih dipakai soal atau ujian tidak akan terhapus."
- Konfirmasi hapus soal: "Hapus soal ini? Dipakai di N ujian; akan diarsipkan (nonaktif)."
- Konfirmasi rotasi token: "Semua token aktif dicabut; peserta memakai token baru. Lanjutkan?"
- Konfirmasi commit impor (3 menu): "Simpan N data/siswa/guru valid?"
- Logout (admin + siswa): "Keluar dari akun ini?"
- Toast form soal: "SOURCE diterapkan."
- Heading token baru: "Token Baru Diterbitkan"; hasil ujian siswa: "Jawaban Terkirim".
- Grading manual: "Nilai disimpan. Skor sesi diperbarui otomatis." dan "Skor dihitung ulang. Skor saat ini: ..."

Konfirmasi pendek lain (hapus kelas/jurusan/siswa/mapel, ubah status) sudah ringkas dan dibiarkan. Disclaimer integritas tetap dipertahankan (design.md Â§15).

Verifikasi: `php -l` 28 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**. Sisa kemunculan "berhasil" di `app/` tinggal 1 (komentar dokblock GreetingService).

## Tahap 8 â€” Sinkronisasi status `cancelled` ke sisi siswa (13 Nov 2026, selesai)

Tindak lanjut verifikasi integrasi menu Monitoring: sesi yang dibatalkan pengawas sebelumnya jatuh ke cabang else di sisi siswa (badge "Siap Dimulai" / tombol "Mulai Ujian" + 409 "Anda telah menyelesaikan ujian ini." yang menyesatkan).

- `app/Views/student/exams.php`: cabang baru untuk `cancelled` â€” badge merah "Sesi Dibatalkan" + aksi terkunci dengan tooltip "Hubungi pengawas untuk melanjutkan".
- `app/Views/student/dashboard.php`: cabang baru â€” badge "Sesi Dibatalkan" + catatan "Hubungi pengawas untuk melanjutkan."
- `app/Services/ExamService::startOrResume`: pesan 409 dibedakan per status â€” `cancelled` â†’ "Sesi Anda dibatalkan pengawas. Minta pengawas mereset sesi."; lainnya â†’ "Anda telah menyelesaikan ujian ini."

Verifikasi: `php -l` 3 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

## Tahap 12 - Perbaikan menu Laporan (13 Nov 2026, selesai)

Audit 5 view laporan + ReportController, 6 temuan, semua diperbaiki:

| # | Tingkat | Perbaikan |
|---|---------|-----------|
| 1 | HIGH | `manual_grading.php`: butir esai tanpa jawaban terkirim (`answer_id = 0`) tidak lagi menampilkan form nilai yang selalu gagal ("Jawaban tidak ditemukan."); diganti keterangan "Tidak ada jawaban terkirim untuk butir ini, tidak dapat dinilai." |
| 2 | SEDANG | Picker laporan: kolom "PESERTA SELESAI" kini menghitung `submitted` + `expired` (selaras dengan tabel Hasil Ujian dan rekap). |
| 3 | SEDANG | CSV + PDF hasil ujian: kolom "Waktu Selesai" diformat `d M Y H:i`, bukan datetime mentah. |
| 4 | RENDAH | Em dash ke "-": skor kosong di rekap, placeholder distribusi opsi non-PG di analisis butir, kop PDF hasil ujian (" - Pencarian: ..."). En dash rentang "0,30 - 0,69" dipertahankan (tanda rentang, bukan pemisah). |
| 5 | RENDAH | Tombol "Kembali" di rekap nilai mengarah ke daftar Hasil Ujian (menu Laporan), bukan Jadwal Ujian. |
| 6 | CATATAN | Daftar ujian di picker laporan disaring ke `published` + `archived` (draft tak mungkin punya nilai). |

Yang sudah baik dan dibiarkan: filter auto-submit, guard role semua endpoint, sanitizer HTML pada koreksi esai, PDF rekap per kelas.

Verifikasi: `php -l` 5 file lolos; `php vendor/bin/phpunit` **117 tests, 558 assertions, OK**.

## Tahap 11 - Penguatan keamanan ujian: fullscreen, 1 perangkat, peringatan tab, kamera pengawas (13 Nov 2026, selesai)

Permintaan pengguna (implementasi langsung): paksa fullscreen, 1 siswa 1 perangkat, pindah tab/aplikasi dicatat dengan modal peringatan, kamera pengawasan gaya ANBK/TKA.

**1. Paksa fullscreen (modal peringatan):**
- Siswa yang membuka halaman ujian disambut modal terkunci `data-locked` (Escape/klik latar tidak menutupnya) dengan tombol "Masuk Fullscreen" - browser mensyaratkan gerakan klik, jadi fullscreen tidak bisa dipaksa diam-diam.
- Keluar fullscreen: event `fullscreen_exit` tercatat (sudah dihitung pengawas) + modal muncul lagi.
- Fallback "Lanjutkan Tanpa Fullscreen" hanya tampil bila browser tidak mendukung Fullscreen API.

**2. 1 siswa 1 perangkat (device binding):**
- `exam_sessions.device_hash` = SHA-256 user agent, diisi saat sesi dibuat.
- Saat resume (`startOrResume`): hash beda -> HTTP 409 "Sesi terikat perangkat lain. Minta pengawas mereset sesi untuk berpindah perangkat." Cek berjalan sebelum validasi token/soal.
- Semua jalur reset (resetSession, resetAll, resetSelected) melepas `device_hash` agar siswa boleh pindah perangkat.
- Catatan jujur: hash UA bukan identitas perangkat unik; dua browser berbeda di PC yang sama dianggap perangkat berbeda. Ini menyaring kasus umum (berbagi akun ke teman lewat HP/PC lain) tanpa fingerprint invasif.

**3. Peringatan modal saat pindah tab/aplikasi:**
- Tab kembali terlihat: modal terkunci `modalTabWarning` menampilkan jumlah peringatan vs batas `max_tab_warnings` (dari atribut `data-max-warnings`). Logikanya tetap: log + `warning_count` server-side (tidak ada perilaku baru yang menghukum).

**4. Kamera pengawasan (opsional per ujian):**
- Toggle "Kamera Pengawasan" di form ujian (`exams.proctor_camera`).
- Saat aktif: browser meminta izin kamera sekali; snapshot tiap 60 detik (canvas 320px, JPEG kualitas 0.5), dikirim `POST /api/sessions/{id}/proctor-shot` (CSRF, rate limit 1/20 detik, maks 2 MB, validasi `getimagesize` server-side).
- Izin ditolak = tidak ada snapshot dan tidak ada hukuman (kamera alat bantu pengawas, bukan syarat ujian).
- Snapshot tersimpan di `storage/proctor/{sessionId}/` di luar `public/` + tabel `proctor_shots`; direview pengawas lewat tombol kamera di baris peserta Monitoring (modal grid) - file dilayani stream `MonitoringController::cameraShot` dengan guard role admin/teacher + guard path traversal.
- Snapshot tidak dikirim saat offline (bukan antrean).

**Infrastruktur:**
- Migration `2026_11_13_000002_exam_proctor_security.sql` (ALTER exams + exam_sessions, CREATE proctor_shots) diterapkan ke DB dev + test; schema.sql dan migration awal diselaraskan.
- `sessionState` kini mengirim `max_tab_warnings` + `proctor_camera` ke view via atribut data.
- app.js: konsep `data-locked` pada backdrop modal (tidak bisa ditutup Escape/klik latar).

Verifikasi: `php -l` 13 file lolos (satu duplikat import di StudentExamController tertangkap lint dan diperbaiki); test baru: device binding (terikat + tolak perangkat lain 409, perangkat sama dilanjutkan) dan assertion melepas `device_hash` saat reset; `php vendor/bin/phpunit` **117 tests, 558 assertions, OK**.

Batasan yang perlu diketahui: tidak ada pengenalan wajah; kamera mengandalkan kejujuran framing (gaya ANBK); Escape tetap bisa keluar fullscreen di level browser (langsung memunculkan modal lagi).

## Tahap 10 â€” Penguatan anti-cheat + fitur "tahan koneksi putus" (13 Nov 2026, selesai)

**Anti-cheat yang sudah ada (inventaris):** token ujian sekali pakai dengan `FOR UPDATE` lock; waktu & status sesi otoritatif server (lazy expiry, tolak simpan/finish saat waktu habis); sinyal browser (tab disembunyikan, keluar fullscreen, kehilangan fokus) dengan rate limit 30 event/menit; `warning_count` + `flagged_for_review` saat ambang `max_tab_warnings` (tanpa auto-DQ, review manusia); kronologi `cheat_events` di modal Monitoring; IP + user agent sesi; validasi opsi jawaban milik sesi; audit log semua aksi pengawas.

**Penguatan anti-cheat:**
- Sinyal copy/paste/klik kanan kini terpasang di klien (`copy_attempt`, `paste_attempt`, `context_menu` didukung server sejak awal tetapi tidak pernah dipasang). Log saja, tidak memblokir.
- Endpoint `/api/sessions/{id}/state` kini sekaligus jadi heartbeat (`recordHeartbeat`) sehingga status "Online" pengawasan akurat.

**Fitur "tahan koneksi putus" (offline-resilient exam):**
- **Buffer localStorage** per sesi (`cbt_exam_{id}`): jawaban tertahan selamat dari reload/tab tertutup; saat halaman dibuka lagi, jawaban dipulihkan ke UI dan dikirim ulang otomatis.
- **Banner koneksi terputus** (amber): "Timer tetap berjalan; jawaban tersimpan di perangkat dan terkirim otomatis saat koneksi kembali."
- **Deteksi dua arah**: event `offline`/`online` browser + kegagalan fetch simpan; sinkronisasi 30 detik berhasil = koneksi pulih (banner hilang, flush dimulai).
- **Event integritas baru** `connection_lost` / `connection_restored` (durasi detik di details): masuk kronologi pengawas, **tidak dihitung peringatan** (putus koneksi bukan kecurangan). ENUM `cheat_events.event_type` diperluas: schema.sql, migration awal, migration baru `2026_11_13_000001_extend_cheat_events_connection.sql` (ALTER diterapkan ke DB dev + test).
- **Akhiri ujian saat offline**: konfirmasi finish otomatis mengulang saat koneksi kembali; auto-submit (waktu habis) retry tiap 5 detik sampai server dijangkau (tidak langsung lompat ke hasil).
- **Sebelum finish**, semua jawaban tertahan di-flush dulu; localStorage dibersihkan setelah finish sukses.
- **beforeunload warning** bila masih ada jawaban yang belum terkirim.
- Perbaikan kecil: em dash di placeholder menjodohkan diganti "-".

Ragu-ragu tetap butuh koneksi (endpoint toggle, tidak bisa diantre aman).

Verifikasi: `php -l` 4 file lolos; test baru `CheatEventServiceTest` (3 test: event koneksi tercatat tanpa menambah peringatan, sinyal fokus tetap dihitung, event tak dikenal ditolak); `php vendor/bin/phpunit` **115 tests, 552 assertions, OK**.

Kesimpulan verifikasi integrasi Monitoring: seluruh titik lintas-menu (routes, resume tanpa token, sisa waktu, hitungan kartu jadwal, data jawaban/integritas) konsisten; satu-satunya desinkron adalah status `cancelled` di sisi siswa, kini tertutup.

## Tahap 9 â€” Penyempurnaan UI halaman Monitoring Ujian (13 Nov 2026, selesai)

Permintaan pengguna (implementasi langsung):

- **Judul** "Monitoring Siswa" menjadi "Monitoring Ujian".
- **Filter dropdown** di kanan kotak pencarian: "Semua Mapel" dan "Semua Kelas" (`subject_id`, `class_id`), auto-submit via `data-auto-filter`; ikut dipertahankan di tautan pagination. SQL index + count mendapat dua filter tambahan.
- **Kolom NO urut diganti ceklis**: pilih per baris + pilih semua; bilah aksi massal muncul saat ada pilihan ("N dipilih" + tombol "Reset Terpilih") â†’ endpoint baru `POST /admin/monitoring/reset-selected` (`MonitoringController::resetSelected`), semantik reset ANBK yang sama dengan resetAll (sisa waktu asli / durasi penuh, hanya sesi expired/cancelled pada ujian published dengan `closes_at` belum lewat). Baris tanpa sesi atau sudah submit tidak bisa dicentang.
- **Sub teks siswa**: NISN + nama kelas berdampingan ("NISN â€¢ Kelas"); kolom KELAS dihapus.
- **Urutan & label kolom**: STATUS dulu, lalu PROGRES (answered/total soal + bar mini, data `answered_count` + subquery jumlah soal ujian); "UJIAN / TERAKHIR" menjadi "SISA WAKTU" (judul ujian + chip sisa waktu `MM:SS` saat sesi aktif; "Waktu habis" bila timer 0; "-" untuk sesi non-aktif; `remaining_seconds` dihitung via `TIMESTAMPDIFF` di SQL); "AKT. TERAKHIR" menjadi "PELANGGARAN" (jumlah `warning_count`, badge Aman bila 0). Kolom "SISWA" dinamai "NAMA SISWA" (ralat lanjutan).
- **AKSI jadi menu titik tiga** (`.menu-wrap`/`.menu-pop`, tutup saat klik di luar): Pantau Ujian (dipertahankan agar tidak ada fungsi hilang), Reset Login, Tambah Waktu, Kunci/Buka â€” label dinamis: "Kunci Sesi" (terminate, saat in_progress), "Buka Sesi" (reset, saat expired/cancelled); item dinonaktifkan bila tidak relevan. Modal Tambah Waktu / Kunci / Reset Login direplikasi di halaman ini (sebelumnya hanya di halaman live per ujian), lengkap proteksi klik ganda.

CSS baru: `.monitoring-filter-bar`, `.filter-select`, `.bulk-bar`, `.menu-wrap/.menu-pop/.menu-item` (responsif â‰¤720px).

Verifikasi: `php -l` 3 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

---

## Tahap 3 â€” Modal edit jadwal ujian (13 Nov 2026, selesai)

Permintaan: tombol **Edit** di halaman Jadwal Ujian kini membuka modal dengan UI yang sama seperti modal "Buat Jadwal Ujian Baru".

| Perubahan | Detail |
|-----------|--------|
| `ExamRepository::paginate` | Tambah subquery `class_ids` (GROUP_CONCAT) + konversi ke array int agar checkbox kelas peserta tercentang. |
| `_form_fields.php` | Dukung `$fieldPrefix` (default `exam`) sehingga ID input unik per modal; tidak ada ID ganda saat beberapa modal dirender di satu halaman. |
| `_edit_modal.php` (baru) | Modal edit per kartu ujian: header green, `exam-modal-body`, footer Batal + "Simpan Perubahan", strip peringatan + field disabled saat ada peserta aktif (paritas dengan halaman edit). |
| `index.php` | Tombol Edit jadi `<button>` yang membuka `modalEditExam{id}` (masih ada `aria-label` per judul ujian); modal edit dirender sekali setelah grid kartu. |

Bug yang ikut terbenahi:

- **Bocor `$exam` ke modal create**: setelah loop, variabel `$exam` masih berisi ujian terakhir, sehingga partial form menganggap modal "Buat Jadwal Baru" sebagai mode edit dan bisa terisi nilai ujian terakhir. Kini `$exam` di-reset ke `null` sebelum modal create dirender.

Halaman `/admin/exams/{id}/edit` (akses langsung via URL) tetap berfungsi sebagai fallback.

Verifikasi: `php -l` 4 file lolos; `php vendor/bin/phpunit` **110 tests, 538 assertions, OK** (termasuk assertion baru `modalEditExam`).

---

## Tahap 1 â€” Temuan HIGH (selesai)

| # | Aturan | Status | Perubahan |
|---|--------|--------|-----------|
| 1 | R-02 | âœ… | `index.php`: em dash `&mdash;` diganti titik dua. |
| 2 | R-03 | âœ… | `app.css`: area sentuh 44px. Ikon aksi kartu 21â†’28px + `::after` inset -8px; tombol Edit/Hapus 26â†’36px + `::after` vertikal/horizontal; link pagination 32â†’44px. Alat ikon diubah dari grid 2 kolom jadi 1 baris fleksibel dengan gap 16px agar area sentuh tidak saling tumpang tindih. |
| 3 | R-25 | âœ… | `app.css`: teks header kartu dari putih transparan (84%/72%) jadi warna solid `#e3f2ea` / `#edf6f1` (â‰¥ 4.9:1 pada kasus terburuk); gradient kartu nonaktif digelapkan `#5a6472â†’#3d4653` agar teks putih lolos AA; ikon aksi beri latar `rgb(0 0 0 / 22%)` agar kontras ikon â‰¥ 3:1. |
| 4 | R-03 | âœ… | `app.css`: override mobile (â‰¤760px) dengan spesifisitas sama (`.exam-modal-body .grid-2/.grid-3/.grid-4` â†’ 1 kolom; checkbox grid â†’ 2 kolom / 1 kolom). Modal form jadwal kini stack di ponsel. |
| 5 | R-32 | âœ… | `app.css`: tambah gaya `.sr-only:focus-visible` global â€” tombol "Terapkan filter" muncul sebagai tombol brand saat menerima fokus keyboard. |

## Tahap 2 â€” Temuan LOW + catatan (selesai)

| # | Aturan | Status | Perubahan |
|---|--------|--------|-----------|
| 6 | R-05 | âœ… | `_form_fields.php`: hapus duplikasi section "Jadwal & Durasi" sekaligus 2 div tak tertutup (form-panel/form-section luar) yang sebelumnya menelan section berikutnya. Struktur div kini seimbang. |
| 7 | R-11 | âœ… | `app.css`: radius diselaraskan ke token â€” kartu `var(--radius-lg)`, pagination `var(--radius-md)`, token chip / tombol / ikon aksi / form-panel modal `var(--radius-sm)`. |
| 8 | C-1 | âœ… | `app.css`: deklarasi ganda `.exam-modal-body` dikonsolidasi (nilai efektif tetap: padding/margin 8px, section-head 5px, h2 13px). |
| N1 | (catatan) | âœ… | Hapus `$currentToken` tak terpakai di `_form_fields.php` (beserta baris `@var`-nya). |
| N2 | (catatan) | âœ… | Hapus `$isRecapped` + `$finishedCount` tak terpakai di `index.php`. |

## Perbaikan tambahan di luar daftar (ditemukan saat verifikasi)

Ketika menjalankan `ExamWebRoutesTest`, ada 3 assertion **stale yang sudah gagal sebelum perubahan antislop** (string tidak pernah ada di view):

- Ekspektasi `Penetapan Kelas Peserta Ujian` (2x) â†’ diselaraskan ke heading aktual `Kelas Peserta`.
- Ekspektasi `Jadwal & Manajemen Ujian` polos â†’ kini memakai `html_entity_decode($output)` karena di HTML teks tampil sebagai entitas `&amp;`.

## Verifikasi

- `php -l` pada 4 file view exam: **lolos semua**.
- `php vendor/bin/phpunit` (suite penuh): **110 tests, 537 assertions, OK**.

## Yang belum dikerjakan / tindak lanjut opsional

- [ ] Cek visual manual di browser (desktop + lebar 360px, 768px) untuk memastikan tampilan kartu & modal sesuai selera â€” verifikasi otomatis tidak menggantikan mata.
- [ ] Kelas `.is-recap-done` / `.is-recap-pending` di `app.css` tidak terpakai di view Jadwal Ujian; kemungkinan dipakai modul lain. Jika benar tidak terpakai di mana pun, bisa dibersihkan terpisah.

## Tahap 13 - Polish menu Laporan (7 item) + konversi ekspor ke .xlsx

Eksekusi 7 item polish hasil audit Tahap 12, ditambah permintaan user agar ekspor Excel terpisah per kolom dan header berwarna.

### Konversi ekspor ke .xlsx (permintaan user)

| # | Perubahan |
|---|-----------|
| 1 | Ekspor Excel (Hasil Ujian + Rincian Jawaban) diganti dari CSV koma ke **.xlsx asli** via `phpoffice/phpspreadsheet` (sudah ada di vendor). Alasan: locale Excel Indonesia tidak memecah CSV koma menjadi kolom, dan CSV tidak bisa berwarna. |
| 2 | Helper `ReportController::sendXlsx()`: header berwarna hijau brand `#2D5C44` teks putih tebal rata tengah (tinggi baris 28), baris KUNCI tebal + latar abu muda, border tipis, lebar kolom otomatis (cap 45), freeze pane. |
| 3 | NIS dipaksa tipe teks (`DataType::TYPE_STRING`) agar nol depan tidak hilang; kolom nilai/skor tetap angka murni (pemisah titik) agar bisa dijumlahkan/diurutkan. |
| 4 | Matriks jawaban (gaya Quizizz): baris 1 = teks soal sebagai judul kolom, baris 2 = KUNCI, per siswa = huruf opsi + tanda benar/salah; freeze `E3` (4 kolom kiri + 2 baris atas). Hasil Ujian freeze `A2`. |

### 7 item polish

| # | Item | Status | Perubahan |
|---|------|--------|-----------|
| 1 | Route mati `/admin/reports/exam/{examId}.pdf` + `AdminController::reportPdf` | Selesai | Route dan method dihapus; constructor `AdminController` dilonggarkan dari `ReportService` (DI refleksi otomatis menyesuaikan). Bonus: method mati `ReportController::indexResults` (picker Hasil Ujian tanpa route, tergantikan halaman langsung `/admin/reports/results`) ikut dihapus. |
| 2 | Pagination Hasil Ujian | Selesai | `results()` kini 25 baris/halaman via `resultPage()` (COUNT + last_page); ekspor Excel/PDF tetap tanpa batas (`$limit = null`). View `results.php` dapat blok pagination (menyimpan filter search/class/major) + nomor halaman. |
| 3 | Pagination picker laporan | Selesai | `renderExamPicker()` 20 ujian/halaman dengan COUNT; view `index.php` dapat blok pagination + nomor urut lanjut antar halaman. |
| 4 | Warna badge nilai | Selesai | Ambang: merah < 60, kuning < 75, hijau sisanya; tanpa nilai tetap netral `-`. |
| 5 | Label filter rekap | Selesai | "Semua Kelas Peserta" menjadi "Semua Kelas" (konsisten dengan menu lain). |
| 6 | Gambar soal di Excel Rincian Jawaban | Dibiarkan | Keputusan terdokumentasi: gambar tidak diekspor (hanya teks soal); kompleksitas gambar di .xlsx tidak sepadan. |
| 7 | Test otomatis ekspor | Selesai | 4 test baru di `ReportWebRoutesTest`: `testExportsResultsExcel` (sheet Hasil Ujian, header, fill `2D5C44`, freeze `A2`, NIS tipe teks), `testExportsAnswersMatrixExcel` (sheet Rincian Jawaban, KUNCI baris 2, jawaban esai baris 3, freeze `E3`), `testPickerExcludesDrafts`, `testResultsPagination` (seed 31 sesi, halaman 2 + empty state). Byte xlsx ditangkap via `ob_start()` (terbukti menangkap `php://output`), ditulis ke file temp, dibaca ulang via `IOFactory::load`. |

### Verifikasi

- `php -l` pada controller + 3 view + test: **lolos semua**.
- `php vendor/bin/phpunit` (suite penuh): **121 tests, 575 assertions, OK**.

## Tahap 14 - Audit & polish menu Pengaturan

Audit SettingsController (pengaturan sistem + akun), Settings core, view settings.php + account.php, dan jejak pemakaiannya (layouts, login, landing).

### Temuan & perbaikan

| # | Temuan | Status | Perubahan |
|---|--------|--------|-----------|
| 1 | Favicon fitur mati: `favicon_path` bisa diupload tapi tidak ada `<link rel="icon">` di halaman mana pun | Selesai | `<link rel="icon">` ditambahkan ke 5 halaman ber-head sendiri (layouts admin + siswa, admin-login, student-login, landing); fallback `public/assets/favicon.svg` baru bila kosong |
| 2 | Warna tema tidak diterapkan di halaman login & landing (hardcode hijau/slate) | Selesai | `Settings::palette()` disuntikkan ke student-login, admin-login, dan landing (logo, tombol, fokus input, hover, badge, latar body); tema kini konsisten dari halaman pertama |
| 3 | Em dash `—` di teks UI | Selesai | 43 kemunculan di 20 file diganti `-` (judul `<title>`, placeholder tabel, teks petunjuk import); komentar kode ikut rapi |
| 4 | File lama tidak dihapus saat ganti logo/foto/favicon | Selesai | Helper `deleteStoredImage()`: file lama dihapus saat upload pengganti berhasil (branding + avatar), dengan guard nama aman |
| 5 | Tahun ajaran tidak bisa dikosongkan | Selesai | Selalu disimpan; kosong berarti pakai default otomatis |
| 6 | Username tanpa validasi format | Selesai | Wajib `a-z0-9._-` 3-80 karakter (Pengaturan Akun) |
| 7 | Test tidak ada | Selesai | `SettingsWebRoutesTest` 7 test: simpan settings (+redirect), tahun ajaran kosong tersimpan, tolak warna hex salah, tolak WA salah, tolak/izinkan username, `Settings::palette()` menghasilkan hex valid & varian terang |
| - | View mati `auth/login.php` (GET /login merender student-login) | Selesai | Dihapus |
| - | Layout settings kurang padat (spasi dobel, kolom timpang) | Selesai | CSS: `.split-2` kartu margin dinonaktifkan (tak ada dobel spasi); kolom kiri 2 kartu + kolom kanan 2 kartu (Status Sistem pindah ke kanan); bar aksi Batal/Simpan jadi full-width di bawah |

### Verifikasi

- `php -l` pada 8 file: **lolos semua**.
- Smoke test render 3 halaman publik: tema `#3B6EA5` & favicon tampil di semua; favicon custom ikut; nilai DB dipulihkan.
- `php vendor/bin/phpunit` (suite penuh): **128 tests, 603 assertions, OK**.

### Tambahan Tahap 14 (revisi lanjutan)

- Tombol "Batal" dihapus di Pengaturan Sistem dan Pengaturan Akun; bar aksi kini hanya "Simpan Perubahan" (rata kanan).
- Blok "Pratinjau Komponen" (Tombol Utama/Sekunder palsu + badge) dihapus - hanya tampilan statis, redundan karena pemilihan warna sudah diterapkan langsung ke halaman via JS; CSS `.theme-preview` ikut dibersihkan.
- Layout dipadatkan ulang: kolom Pengaturan jadi 50/50 (kiri: Identitas & Branding; kanan: Kontak, Tema, Status Sistem), ritme field 13px, halaman Akun 50/50 + padat; cache CSS v=20261129.
- Insiden saat update versi CSS: perintah Set-Content multi-file menimpa kedua layout dengan konten gabungan; sepenuhnya dipulihkan (dipotong di batas asli, tanpa BOM, php -l lolos, suite tetap 128 tests, 603 assertions OK).

## Tahap 15 - Batch Fitur CBT (2026-11-14)

Minta pengguna: "semuanya terapkan kecuali nomor 1, 2 dan 9". Diterapkan 9 fitur; ditunda: (1) ranking,
(2) statistik penuh (max/min/median/distribusi), (9) audit log viewer.

### Migrasi Skema

- File: `database/migrations/2026_11_14_000001_cbt_exam_features.sql`, diterapkan manual (idempoten, script
  sekali pakai) ke DB dev `cbt_ujiantadz_v2` dan DB test `cbt_ujiantadz_v2_test`, dicatat di `schema_migrations`:
  - `exams.max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 1`
  - `exams.is_practice TINYINT(1) NOT NULL DEFAULT 0`
  - `questions.topic VARCHAR(120) NULL`
  - Tabel baru `teacher_subjects` (FK teachers/subjects ON DELETE CASCADE, UNIQUE(teacher_id, subject_id))
  - `ALTER TABLE exam_sessions DROP INDEX uq_exam_student` - unik (exam_id, student_id) memblok sesi
    remedial ke-2; diganti INDEX biasa. `database/schema.sql` ikut diperbarui.
- Catatan: `MigrationRunner` tidak punya pemanggil di aplikasi; migrasi tetap diterapkan manual (pola sebelumnya).

### Fitur Diterapkan

| - | Fitur | Selesai | Ringkasan implementasi |
| - | ----- | ------- | ---------------------- |
| - | Batas percobaan (remedial) | Selesai | Form ujian: "Maks. Percobaan" (1-10). `ExamService::startOrResume`: sesi selesai (submitted/expired) = 1 percobaan; cancelled tidak dihitung (pengawas membatalkan, siswa boleh mulai lagi); habis -> 409 "Kesempatan ujian telah habis (N percobaan). Minta guru untuk remedial." Sisi siswa: chip "N/M percobaan" + tombol kerjakan lagi/mulai ulang saat sisa percobaan. |
| - | Mode latihan | Selesai | Checkbox "Mode Latihan" di form ujian. Nilai tercatat di sesi tetapi dikecualikan dari laporan (resultFilters + picker menambah `e.is_practice = 0`). Siswa: badge LATIHAN di daftar ujian & riwayat; hasil latihan tetap tampil meski `show_result = 0`. |
| - | Pemetaan mapel guru | Selesai | Tabel `teacher_subjects`; checkbox "Mapel yang Diampu" di modal Tambah/Edit Guru (sinkronisasi delete+insert, hanya id mapel aktif). Helper `App\Services\TeacherScope`: `subjectIds` (null=admin), `examWhere` (fragment SQL), `assertExamAccess` (403 "Anda tidak mengampu mapel ujian ini."). Dikawal di: daftar ujian (guru hanya lihat mapel diampunya), create/update ujian (403 bila mapel bukan ampuan), Monitoring (show/poll/resetSelected/resetAll), laporan (picker Hasil/Analisis, hasil + ekspor, rekap, analisis butir, PDF, Excel rincian jawaban, koreksi esai per sesi, submitManualGrade). Guru tanpa mapel: daftar kosong. |
| - | Koreksi esai massal | Selesai | Route `GET /admin/exams/{id}/essay-grading` + view `admin/reports/essay_grading.php`: semua jawaban esai satu ujian (filter kelas + status dinilai), simpan via endpoint `POST /api/answers/{id}/grade` yang sudah ada, nav keyboard J/K lompat antar jawaban belum dinilai. Tombol "Koreksi Esai Massal" di Rekap Nilai. |
| - | Leger Nilai | Selesai | Route `GET /admin/reports/leger` + `GET /admin/reports/leger/excel`. Picker kelas; matriks siswa x ujian (MAX skor sesi selesai), kolom Jumlah & Rata-rata (tanpa ranking, item 1 ditunda). Ekspor XLSX via `sendXlsx`. Menu Laporan baru "Leger Nilai" di kedua layout. |
| - | Backup database | Selesai | Route `POST /admin/settings/backup` (admin + CSRF, form di kartu Status Sistem Pengaturan): dump .sql murni PHP (SHOW TABLES -> DROP/CREATE TABLE + INSERT batch 200 baris, escape aman), streaming `php://output`. Backup terjadwal tidak dibuat (cron di luar lingkup). |
| - | Ujian mendatang (dashboard siswa) | Selesai | Section "Ujian Mendatang" di dashboard siswa: daftar ujian yang belum dibuka dengan hitungan mundur (hari/jam/menit) dari data `examList` yang ada. |
| - | PDF per siswa | Selesai | Route `GET /admin/exams/{id}/students-pdf`: multi-halaman (page-break), satu halaman hasil per siswa (status, jawaban terisi, benar, nilai akhir, kop + tanda tangan). Tombol "PDF Per Siswa" di Rekap Nilai. |
| - | Topik soal | Selesai | Kolom `questions.topic`; input Topik + datalist di form soal; filter dropdown + badge topik di daftar soal; import Excel: kolom `topik` (alias topic/bab/materi), contoh & petunjuk template diperbarui. |

### Verifikasi

- `php -l` pada semua file yang disentuh (24 file): **lolos semua**.
- Test baru `tests/Integration/CbtFeaturesWebRoutesTest.php` (9 test, 29 assertion): blok batas percobaan
  (pesan 409), restart setelah sesi cancelled, latihan tersembunyi dari hasil & picker, latihan tampil di
  riwayat siswa, scope guru (daftar terfilter, rekap mapel lain 403), guru tanpa mapel kosong, leger render
  + XLSX, backup dump .sql, topik tersimpan saat create soal.
- `php vendor/bin/phpunit` (suite penuh): **137 tests, 632 assertions, OK**.
## Tahap 16 - Kesiapan Online + Wali Kelas (2026-11-14)

Rencana: aplikasi dionlinekan pekan depan untuk uji coba ujian nyata. Fokus: artefak deployment,
lengkapnya rantai nilai admin -> guru -> wali kelas.

### Deployment

| - | Item | Selesai | Ringkasan |
| - | ---- | ------- | --------- |
| - | .htaccess | Selesai | `public/.htaccess` (front controller + blokir .env/composer/phpunit; placeholder redirect HTTPS siap aktif). Root `.htaccess` lapis kedua bila docroot = root proyek: RedirectMatch 404 untuk config/database/storage/vendor/tests/anti-slop. |
| - | .env.example | Selesai | Template variabel lengkap (APP_KEY, SESSION_SECURE, DB, AI) dengan petunjuk produksi. |
| - | DEPLOY.md | Selesai | Panduan 1 halaman: syarat server, upload, .env (cara membuat APP_KEY), import schema, HTTPS, checklist hari-H, rutinitas sepekan uji coba. |

### Fitur Wali Kelas

- Migration `database/migrations/2026_11_14_000002_add_homeroom_teacher.sql`:
  `classes.homeroom_teacher_id` (FK teachers ON DELETE SET NULL) - diterapkan ke DB dev + test,
  dicatat di `schema_migrations` (format kolom version/executed_at). `schema.sql` diperbarui.
- Form Tambah/Edit Kelas: dropdown "Wali Kelas" (guru aktif); daftar kelas menampilkan kolom wali;
  validasi id guru (422 "Wali kelas tidak valid.").
- `TeacherScope::homeroomClassIds()` + `isHomeroomOf()`: wali kelas melihat **Leger Nilai kelasnya
  lintas mapel** (bypass filter mapel) untuk keperluan nilai akhir; guru mapel tetap terbatas mapelnya.
- Catatan: `schema_migrations` ternyata memakai kolom `version`/`executed_at` (bukan migration/applied_at);
  migrasi Tahap 15 dicatat dengan format yang benar.

### Verifikasi

- `php -l` 7 file: **lolos semua**.
- Test baru: wali kelas ditunjuk via UI admin lalu melihat leger kelasnya termasuk ujian mapel lain
  (`testHomeroomTeacherSeesLegerAcrossSubjects`).
- `php vendor/bin/phpunit`: **138 tests, 637 assertions, OK**.
### Insiden Tahap 16 - .htaccess Timpa (Pulih)

- Gejala: semua sub-path `http://localhost/ujiantadz.v2/...` 404 mulai ~08:45.
- Akar masalah: file `.htaccess` root SEBELUMNYA sudah ada (front controller + rewrite
  `assets/` -> `public/assets/`); glob tidak menampilkan dotfile sehingga dianggap tidak
  ada lalu ditimpa versi security-only - rewrite hilang, routing subdirektori mati.
- Pulih: `.htaccess` root dibuat ulang gabungan: blokir direktori internal (mod_rewrite F,
  bukan mod_alias - RedirectMatch ternyata tidak tembak di konteks per-direktori),
  rewrite aset, dan front controller.
- Verifikasi HTTP (localhost subdirektori + vhost `ujiantadz.v2.test`): login 200,
  admin 401 (gerbang auth), CSS/JS/favicon/PNG branding 200, vendor/.env/config/app 403/404.
- Pelajaran: sebelum menulis file di root proyek, cek keberadaan dotfile dengan
  `Get-ChildItem -Force`; catat di DEPLOY.md agar `.htaccess` ikut ter-upload ke hosting.
## Tahap 17 - Modul PPDB / SPMB (2026-11-14)

Lingkup disetujui user: semua (halaman publik, form online, verifikasi admin, pengumuman,
integrasi ke siswa, export Excel), 1 jalur umum, tanpa biaya pendaftaran.

### Skema

- Tabel `ppdb_registrants` (migration `2026_11_14_000003_create_ppdb.sql`, diterapkan ke
  DB dev + test, tercatat di `schema_migrations`, `schema.sql` diperbarui): nomor pendaftaran
  unik (PPDB{tahun}-0001), data calon siswa + orang tua, pilihan jurusan (FK majors),
  status enum pending/verified/accepted/rejected, catatan admin, `accepted_student_id`,
  4 kolom dokumen (doc_kk/doc_akta/doc_ijazah/doc_foto - nama file di storage/uploads/ppdb).
- Pengaturan periode via `school_settings` (tanpa tabel baru): `ppdb_active`, `ppdb_title`,
  `ppdb_info`, `ppdb_start`, `ppdb_end`, `ppdb_quota_m{id}` per jurusan.

### Publik (tanpa login)

- `/ppdb` info: status buka/tutup, periode, kartu jurusan dengan kuota vs terisi, statistik,
  ketentuan dari pengaturan. Tautan ditambahkan di nav landing.
- `/ppdb/register` form: data siswa, ortu/wali, pilihan jurusan, unggah 4 berkas
  (JPG/PNG/WEBP/PDF, max 2 MB, `PpdbDocService`). Validasi: nama/tgl lahir/ortu/HP wajib,
  NISN unik (409 "NISN sudah terdaftar."), tanggal lahir tidak boleh masa depan.
  Nomor pendaftaran otomatis; halaman sukses meminta menyimpan nomor.
- `/ppdb/check`: cek hasil dengan nomor pendaftaran + tanggal lahir (tanpa login),
  tampil badge status + jurusan + catatan sekolah.
- Periode tutup: register diblokir 423 "Pendaftaran sedang ditutup."

### Admin

- `/admin/ppdb`: ringkasan status, form periode + kuota per jurusan, daftar pendaftar
  (filter status/jurusan/pencarian, pagination), export Excel XLSX.
- `/admin/ppdb/{id}` detail: data lengkap + tampil berkas (rute `/admin/ppdb/docs/{filename}`,
  admin saja), verifikasi (terverifikasi/ditolak/menunggu + catatan), tombol Terima.
- Terima: cek kuota (409 "Kuota jurusan X penuh (N)."), cek username unik, buat
  akun siswa (username = NISN atau nomor pendaftaran, sandi awal = tanggal lahir ddmmyyyy,
  ditampilkan sekali via flash) + baris `students` (student_number = nomor pendaftaran),
  status jadi accepted. Kelas diatur lanjut via Data Master - Siswa.
- Menu sidebar baru "PPDB / SPMB" (role admin).

### Verifikasi

- `php -l` 14 file: **lolos semua**.
- Test baru `tests/Integration/PpdbWebRoutesTest.php` - 8 test: daftar + unggah PNG,
  ditutup 423, NISN ganda 409, cek status (cocok & salah), verifikasi + terima membuat
  akun siswa (sandi ddmmyyyy terverifikasi password_verify), kuota jurusan 409,
  admin index + update pengaturan, export XLSX (magic PK).
- `php vendor/bin/phpunit`: **146 tests, 681 assertions, OK**.
- Smoke HTTP: /ppdb, /ppdb/register, /ppdb/check 200 pada vhost + subdirektori;
  /admin/ppdb 401 (gerbang auth). Catatan pola: file download harus guard
  `Response::$exitOnSend` seperti ReportController - `exit` langsung mematikan PHPUnit.
## Tahap 18 - Restrukturisasi Sub-menu PPDB (9 Halaman) (2026-11-14)

Struktur sesuai spesifikasi user: sidebar PPDB/SPMB jadi dropdown 9 sub-halaman.

| Sub-menu | Rute | Isi |
| -------- | ---- | --- |
| Dashboard | /admin/ppdb/dashboard | Statistik 5 kartu, grafik batang pendaftar 14 hari (CSS, tanpa JS), progres kuota per jurusan, rekap status per jurusan |
| Data Pendaftar | /admin/ppdb | Daftar + identitas (L/P, tgl lahir, NISN), pencarian, filter, detail |
| Verifikasi Berkas | /admin/ppdb/verifikasi | Daftar menunggu + chip dokumen (link berkas), daftar dokumen kosong (wajib ditandai), tombol verifikasi cepat, tolak via detail |
| Seleksi - Kelulusan | /admin/ppdb/seleksi | Progres kuota, tombol Terima (buat akun), batalkan ditolak, tolak via detail |
| Periode | /admin/ppdb/periode | Status, tahun penerimaan (menghasilkan PPDB{tahun}-xxxx), tanggal buka/tutup, ringkasan |
| Kuota Jurusan | /admin/ppdb/kuota | Kuota penerimaan per jurusan (0 = tanpa batas) |
| Halaman Publik | /admin/ppdb/halaman | Judul + ketentuan/alur, tautan bagikan, status saat ini |
| Laporan | /admin/ppdb/laporan | Rekap + tingkat verifikasi/penerimaan + tren 30 hari; export XLSX + PDF (Dompdf, A4 landscape) |
| Pengaturan | /admin/ppdb/pengaturan | Persyaratan dokumen wajib (diwajibkan di formulir publik), nomor WhatsApp admin |

Detail teknis:

- POST pengaturan dipecah: updatePeriode / updateKuota / updateHalaman / updatePengaturan
  (menggantikan updateSettings lama yang serba-ada).
- redirect_to pada aksi status/accept/delete dibatasi prefix /admin/ppdb (backTarget()).
- Formulir publik kini menolak unggahan kurang bila ada dokumen wajib (422) dan menandai
  label *wajib dinamis.
- Repo baru: countsPerDay(14), countsPerMajor(), countIncompleteDocs().
- activeMenu per halaman: ppdb_dashboard, ppdb_pendaftar, dst.

### Verifikasi

- `php -l` 16 file: **lolos semua**.
- Suite penuh: **149 tests, 700 assertions, OK**. Test PPDB kini 11 (semua halaman render,
  update 4 form, wajib dokumen, export XLSX + PDF magic header).
- Smoke HTTP: 9 rute admin 401 (gerbang auth, routing valid), /ppdb 200.
## Tahap 19 - Perbaikan Tata Letak PPDB (2026-11-14)

Permintaan user: tata letak kurang seimbang/proporsional, perbaiki dengan referensi
pola umum dari website/aplikasi populer.

Temuan audit lalu diperbaiki:

1. **CSS PPDB baru di `app.css`** (seksi "PPDB / SPMB", responsif) menggantikan grid
   inline tanpa breakpoint:
   - `.ppdb-split` (1.4fr/1fr) & `.ppdb-split-wide` - runtuh 1 kolom di bawah 1000px.
   - `.ppdb-chart` - grafik batang CSS murni (dashboard + laporan).
   - `.ppdb-quota*` - progres kuota (track/fill/grid, merah saat penuh).
   - `.ppdb-doc-chip` - chip dokumen verifikasi jadi kotak ikon 30px + tooltip,
     bukan lagi teks label terpotong 6 huruf.
   - `.ppdb-period` - strip status periode; `.ppdb-upload`, `.ppdb-step-head` untuk publik.
2. **Dashboard & Laporan** memakai sistem `.stats-grid`/`.stat-card`/`tone-*` yang sudah
   ada (auto-fit, responsif) - semula grid `repeat(5,1fr)` tanpa media query.
3. **Data Pendaftar** 9 -> 8 kolom: L/P + tgl lahir digabung (gender+NISN pindah ke
   bawah nama), menyisakan lahir/jurusan/ortu/status/aksi.
4. **Matematika bar kuota salah diperbaiki**: `accepted*10` (momen!) diganti - bar hanya
   tampil saat kuota > 0 (dashboard, seleksi); tanpa kuota tampil label "tanpa batas".
5. **Formulir publik register** (self-contained, bukan app.css): seksi bernomor 1-4
   (Data Calon Siswa / Orang Tua / Jurusan / Unggah Berkas), kartu unggahan bergaya
   dropzone dengan ikon per dokumen dan status wajib/opsional.
6. Halaman info publik: kartu statistik jadi grid auto-fit.
7. Cache-bust CSS: `?v=20261114` (admin layout).

### Verifikasi

- `php -l` 13 file: **lolos semua**.
- Suite penuh: **149 tests, 700 assertions, OK** (tidak ada regresi).
- Smoke HTTP: 9 rute admin 401 (auth gate), /ppdb 200, /ppdb/register 200,
  /ppdb/check 200, app.css?v=20261114 200 dan berisi seksi .ppdb-*.

## Tahap 20 - Penyelarasan Komponen Kanonik PPDB (2026-11-14)

Umpan balik user: (1) teks terlalu dekat tepi kotak atau terlalu menjorok, (2) tabel
tanpa bingkai kotak, (3) menu belum seimbang.

**Akar masalah:** `.card` di app.css ber-`padding: 0` sehingga konten menempel ke tepi;
tabel hanya bergaya bila memakai `.table-card > .table-responsive > table.data-table`;
form PPDB memakai `.form-group` + `<label>` polos, bukan `.field`/`.field-label`.

**Perbaikan:** seluruh 10 view admin PPDB disamakan dengan pola menu Ujian/Pengaturan.

1. **CSS**: `.ppdb-panel` (padding 18px 20px, setara `.settings-card`); `.ppdb-split`
   jadi `minmax(0,1.4fr) minmax(0,1fr)`, gap 16px; `.ppdb-split-wide` 2 kolom setara.
2. **Dashboard**: `.stats-grid` + struktur `.stat-card > .stat-icon/.stat-body/.stat-label/
   .stat-value/.stat-desc`; tabel per jurusan dibungkus `.table-card > .table-responsive >
   table.data-table` dengan header panel.
3. **Pendaftar / Verifikasi / Seleksi**: `.filter-card` + `.filter-grid` +
   `.search-box`/`.filter-select` + `data-auto-filter` (submit `sr-only`), tabel
   `.table-card`, pagination `.table-footer` + `.pagination-links` via `?page=`.
4. **Periode / Halaman / Pengaturan**: `.split-2` + `.settings-card`, form memakai
   `.field` + `.field-label` + `.field-help`, tabel ringkasan ber-border.
5. **Kuota**: `.settings-card` + baris progres kuota; **Laporan**: stat kanonik +
   `.table-card` rekap jurusan + `.ppdb-panel` tren 30 hari.
6. **Detail pendaftar (show.php)**: `.ppdb-split` + `.ppdb-panel`, tabel key-value
   ber-border; `$activeMenu` dikoreksi ke `ppdb_pendaftar` (sebelumnya `ppdb`).
7. Cache-bust CSS admin: `?v=20261115`.

### Verifikasi

- `php -l` 10 view PPDB + layout admin: **lolos semua**.
- Suite penuh: **149 tests, 700 assertions, OK** (11 test PPDB termasuk).
- Dump HTML 9 halaman (test sementara, sudah dihapus): tiap halaman memakai
  `ppdb-panel`/`table-card`/`data-table`/`filter-card`/`settings-card` sesuai peran.
- Catatan: PowerShell 5.1 `Set-Content -Encoding UTF8` menambah BOM pada 4 file;
  BOM sudah dibuang dan file diverifikasi bersih.

## 2026-11-14 — Rename database & konsolidasi baseline

**Konteks:** aplikasi akan berkembang menjadi website sekolah resmi, bukan hanya
PPDB/SPMB dan CBT/ujian.

**Perubahan:**

1. Database development `cbt_ujiantadz_v2` -> `smatalmuminofficial`; database
   pengujian `cbt_ujiantadz_v2_test` -> `smatalmuminofficial_test`. Seluruh data
   disalin utuh (24 tabel, tanpa selisih baris). Database lama tetap disimpan
   sebagai cadangan.
2. Backup sebelum perubahan: `storage/backups/cbt_ujiantadz_v2_20261114.sql` dan
   `storage/backups/cbt_ujiantadz_v2_test_20261114.sql`.
3. 13 file migrasi lama diarsipkan ke `database/migrations/archive/` dan
   digabung menjadi satu baseline: `database/migrations/2026_11_14_000010_baseline_platform.sql`.
   `database/schema.sql` ikut diperbarui dari skema live.
4. `schema_migrations` di kedua database kini hanya berisi baseline, sehingga
   `migrate:status` bersih. Baseline idempoten (`CREATE TABLE IF NOT EXISTS` +
   `FOREIGN_KEY_CHECKS=0`).
5. Referensi DB diperbarui di `.env`, `.env.example`, `config/database.php`,
   `phpunit.xml`, dan 31 file test.

**Verifikasi:** baseline diuji pada database scratch lalu dibandingkan dengan
skema live (24/24 tabel identik). `php bin/console migrate:status` = UP-TO-DATE.
Suite penuh: **149 tests, 700 assertions, OK**. Halaman publik dan `/health`
mengembalikan 200 dan terhubung ke database baru.

## 2026-11-14 — Rapikan kartu statistik & tata letak Dashboard PPDB/SPMB

**Masalah:** kartu statistik memakai `.stats-grid` legacy (blok, tinggi 149px,
Menumpuk penuh di mobile), nama jurusan tampil `0` di tabel rekap, dan grafik
14 hari menyisakan ruang kosong besar.

**Perubahan:**

1. Dashboard PPDB memakai `.stat-grid`: 5 kartu status dalam **satu baris**
   (flex `nowrap`, kartu `flex: 1 1 0`), ikon dan angka ringkas.
2. Laporan PPDB disamakan: 4 kartu ringkasan dengan perilaku satu baris yang
   sama, tabel rekap dibuat selebar konten (tidak lagi terpotong di kolom
   sempit), dan tren 30 hari dipindah ke panel selebar halaman di bawah tabel.
3. Dashboard umum kini 5 kartu (kartu "Total Jurusan" dihapus) dalam satu baris;
   `$stats['majors']` yang tak lagi terpakai juga dibuang dari `AdminController`.
   Aturan flex dipindah dari varian ke basis `.stat-grid`, jadi semua halaman
   dengan kartu statistik konsisten satu baris.
4. Di layar sempit (<=720px) padding/ikon kartu diperkecil dan baris kartu
   menggeser horizontal (`overflow-x: auto`) alih-alih turun ke baris baru,
   tanpa membuat halaman ikut melebar.
5. `PpdbRepository::countsPerMajor()` tidak lagi mengubah `name`/`code` menjadi
   integer. Sebelumnya `array_map('intval', $r)` membuat nama jurusan menjadi `0`;
   kini hanya kolom hitungan yang di-cast.
6. Grafik: batang dibungkus `.ppdb-chart-track`, garis dasar ditambahkan, dan
   empty state "Belum ada pendaftar dalam 14/30 hari terakhir" saat total 0.
7. Panel kuota memakai `.ppdb-panel--column` + footer, sejajar tinggi dengan
   panel grafik dan tombol "Atur Kuota" menempel di bawah. Ringkasan
   "X diterima dari Y kursi" ditambahkan.
8. Header tabel memakai `.ppdb-panel-head` (bukan `.table-footer`).
9. Test regresi baru: `tests/Unit/PpdbRepositoryTest.php` memastikan nama jurusan
   tetap string dan hitungan tetap integer.
10. Cache-bust CSS admin: `?v=20261123`.

**Verifikasi:** `php -l` lolos; suite penuh **150 tests, 706 assertions, OK**.
Pengukuran browser (1440/1280/390px) pada Dashboard umum, Dashboard PPDB, dan
Laporan PPDB: `rowCount: 1` di semua lebar, `pageOverflowX: 0`, dan baris kartu
bergeser horizontal di 390px. Screenshot diperiksa dengan data contoh
(sementara, sudah dihapus).

## 2026-11-14 — Grafik & aktivitas terbaru di Dashboard umum

**Perubahan:**

1. Di bawah kartu statistik ditambah dua panel sejajar:
   **Aktivitas Ujian** (kiri, 1.85fr) dan **Aktivitas Terbaru** (kanan, 1fr).
   Di <=1100px keduanya menumpuk satu kolom.
2. Grafik memakai tab 24 Jam / 7 Hari / 30 Hari (`data-chart`, tanpa library):
   tab diganti oleh JS kecil di `app.js`, tiga seri sudah dirender server-side
   sehingga tetap terbaca tanpa JS. Batang maksimal 64px, sumbu tanggal
   sejajar dengan batang, ada tooltip `judul`, ringkasan total, dan empty state
   di dalam area grafik saat belum ada sesi.
3. Aktivitas terbaru menampilkan 6 entri terakhir dari `activity_logs`:
   inisial + warna per peran, nama pengguna, aksi berlabel Indonesia, entitas
   (+ id), dan waktu relatif ("baru saja", "5 mnt lalu"). Fallback untuk aksi
   yang belum punya label: nama aksi dirapikan otomatis.
4. Bug diperbaiki: `AdminController::dailySeries()` dipanggil dengan
   `'-7 DAY'`/`'-30 DAY'` lalu dipakai sebagai `UTC_TIMESTAMP() - INTERVAL`,
   sehingga rentangnya justru ke depan dan seri 7/30 hari selalu 0. Sekarang
   memakai interval positif.
5. `app.js` header masih menulis "Ujiantadz v2" — diganti `smatalmuminofficial`.
6. Kartu "Informasi Sistem" dihapus; Dashboard selesai di panel grafik dan
   aktivitas terbaru.
7. Cache-bust aset admin: CSS & JS `?v=20261129`.

## 2026-11-14 — Hapus panel "Progres Kuota Penerimaan" di Seleksi

Panel ringkas kuota di halaman Seleksi & Kelulusan dihapus agar halaman langsung
masuk ke filter dan tabel. Data `perMajor`/`quota` tidak lagi dikirim ke view,
dan aturan CSS `.ppdb-quota-grid` yang jadi tak terpakai ikut dibuang
(`.ppdb-quota-track`/`-fill` tetap dipakai Dashboard PPDB dan halaman Kuota).
Cache-bust CSS admin `?v=20261129`.

**Lanjutan:** filter dropdown "Semua Jurusan" juga dihapus dari halaman yang
sama. Halaman langsung menampilkan tabel; parameter `major_id` tidak lagi
dibaca controller, tautan paginasi cukup `?page=N`, dan data `majors` /
`majorFilter` tidak dikirim lagi ke view. `PpdbRepository::paginate()` tetap
mendukung filter jurusan karena dipakai halaman Verifikasi.

**Verifikasi:** `php -l` lolos; suite penuh **150 tests, 706 assertions, OK**;
5 halaman admin (dashboard, PPDB dashboard/seleksi/kuota/laporan) balas 200;
screenshot Seleksi 1440px & 390px bersih tanpa error konsol.

**Verifikasi:** `php -l` lolos; suite penuh **150 tests, 706 assertions, OK**.
Diuji di browser 1440px dan 390px dengan data sesi contoh (5 sesi dibuat lalu
dihapus): tab 7 Hari menampilkan 7 batang, tab 30 Hari 30 batang, total dan
"sedang berlangsung" benar, `pageOverflowX: 0`, tanpa error konsol. Setelah
data contoh dihapus, empty state tampil normal.
## 2026-11-15 - Audit & perbaikan responsif ponsel (42 halaman)

**Tujuan:** tidak ada bagian terpotong, terhalangi, atau tata letak berantakan
di ponsel; kartu statistik tetap satu baris.

**Perubahan:**

1. Audit otomatis Playwright pada 390px dan 360px untuk 42 halaman
   (publik, admin, portal siswa): `docOverflow`, elemen keluar viewport,
   teks terpotong (`overflow:hidden`), target sentuh, dan jumlah tabel
   yang berubah menjadi kartu. Screenshot penuh tiap halaman disimpan.
2. Kartu statistik: `.stat-grid` dan `.stats-grid` dipadatkan vertikal
   (ikon 26-28px, label 9-10px, nilai 12-18px) sehingga 3-5 kartu tetap
   **satu baris** di 360px tanpa geser horizontal. Untuk grid 5 kartu,
   deskripsi kecil disembunyikan dan nilai teks ("Terbuka") memakai
   `container query` agar tidak pecah kata. Nilai status rilis tidak lagi
   memakai inline `font-size` (dipindah ke `.stat-value--text`).
3. Tabel daftar di <=720px otomatis menjadi kartu label-nilai
   (`data-stack`, diterapkan `app.js`): sel indeks/kosong/"-" disembunyikan,
   sel pertama bermakna menjadi judul kartu, checkbox menempel kanan atas,
   aksi rata kanan, dan menu titik tiga terbuka ke atas. Label memakai
   posisi absolut selebar 34% sehingga nilai panjang (nama + NISN, jurusan,
   daftar berkas kurang) membungkus rapi, bukan terhimpit.
4. Tabel matriks lebar (Leger Nilai) tetap digeser mendatar dengan bayangan
   tepi + petunjuk "Geser tabel ke samping...". Analisis Butir Soal tidak
   lagi dikunci sebagai matriks karena kolomnya cocok menjadi kartu.
5. Label panjang dipersingkat ("Sedang Mengerjakan" -> "Sedang Ujian") agar
   tidak pecah kata di kartu statistik 4 kolom; deskripsi kecil tetap
   membungkus dengan `overflow-wrap:anywhere`.
6. Placeholder pencarian PPDB dipersingkat agar tidak terpotong di 360px.
7. Panel dekoratif hero siswa tidak lagi dianggap overflow (teks tetap
   membungkus; hanya lingkaran latar yang keluar kotak).
8. Cache-bust aset admin & siswa: `?v=20261135`.

**Verifikasi:**

- Audit 390px: 42/42 halaman status 200, `pageOverflowX=0`,
  `overflowingCount=0`, `clippedCount=0`, tanpa error JS.
- Audit 360px: hasil sama (0 overflow, 0 teks terpotong).
- Drawer sidebar: terbuka 0-264px dengan scrim, tertutup kembali ke -264px.
- Modal "Tambah Jurusan" di 390px muat penuh (358px) tanpa overflow.
- Data contoh audit (6 pendaftar PPDB, 3 soal + opsi, 1 ujian, 1 token)
  sudah dihapus; basis data kembali ke data awal.
- `php -l` pada view yang diubah lolos; suite penuh
  **150 tests, 706 assertions, OK**.

## 2026-11-15 - Hapus fitur jurusan dari PPDB/SPMB

**Tujuan:** modul PPDB/SPMB tidak lagi memakai jurusan; data jurusan tetap
dikelola di menu Data Master (jurusan, kelas, mata pelajaran).

**Perubahan:**

1. Sidebar admin: submenu **Kuota Jurusan** dihapus; rute
   `GET/POST /admin/ppdb/kuota` dan halaman `kuota.php` dihapus.
2. `PpdbAdminController`: dependensi `MajorRepository`, `quotaSummary()`,
   `showKuota()`, `updateKuota()`, data `perMajor`/`quota`, dan
   pembatasan kuota pada `accept()` dihapus. Export Excel/PDF tidak lagi
   memuat kolom Jurusan.
3. `PpdbRepository`: filter/join `major_id` dihapus dari `paginate()`,
   `find()`, `create()`, dan `allForExport()`; metode
   `countsPerMajor()` dan `acceptedCount()` dihapus. Kolom DB
   `ppdb_registrants.major_id` dibiarkan (nullable) agar tidak destruktif.
4. `PpdbController`: dependensi `MajorRepository`, ringkasan jurusan, dan
   validasi/penyimpanan `major_id` pada pendaftaran dihapus.
5. View admin: dashboard kini satu panel grafik penuh; laporan memakai
   rekap status (jumlah + persentase); filter/kolom jurusan di pendaftar,
   verifikasi, seleksi, dan detail dihapus. View publik: kartu jurusan di
   halaman info, langkah "Pilihan Jurusan" di formulir (langkah berkas
   menjadi 3), dan baris Jurusan di cek status dihapus.
6. CSS kuota PPDB yang tidak terpakai dihapus; cache-bust aset menjadi
   `?v=20261136`.

**Verifikasi:**

- `php -l` pada 18 file yang diubah lolos.
- Suite penuh **150 tests, 703 assertions, OK**.
- Audit Playwright PPDB 390px & 360px: 12/12 halaman status 200,
  `docOverflow=0`, 0 elemen keluar viewport, 0 teks terpotong, tanpa error
  JS. Data pendaftar sementara untuk audit detail sudah dihapus
  (`ppdb_registrants=0`).