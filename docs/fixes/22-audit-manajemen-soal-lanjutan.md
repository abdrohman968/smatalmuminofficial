# Audit Lanjutan Sidebar **Manajemen Soal** — Status & Rencana

**Tanggal:** 27 November 2026
**Sumber:** audit percakapan sebelumnya (Bank Soal, Jadwal Ujian, Monitoring)
**Verifikasi ulang:** grep/baca source hari ini — semua temuan di bawah masih
sesuai kondisi kode saat dokumen ini dibuat.
**Status:** 9 temuan **sudah diperbaiki semuanya**; tidak ada backlog.
Audit lanjutan 27 November 2026 menambah 7 temuan baru CBT/Ujian — juga sudah
selesai, lihat [27-audit-cbt-ujian-lanjutan.md](27-audit-cbt-ujian-lanjutan.md).

Dokumen ini adalah **daftar induk** agar perbaikan tidak mengacak urutan dan
tidak mengambil data lama. Untuk detail teknis perbaikan yang sudah selesai,
rujuk file `17`–`26`; dokumen ini hanya merangkum status + rencana.

## 1. Ringkasan Status Semua Temuan

| No | Temuan | Menu | Bukti sumber | Status |
|---|---|---|---|---|
| 1 | Tidak ada UI untuk draft → published | Jadwal Ujian | `ExamController.php:139` selalu `draft`; tidak ada form ke `/status` | **Selesai** → [17-fix-exam-status-publish.md](17-fix-exam-status-publish.md) |
| 2 | Edit soal terpakai gagal karena FK snapshot opsi | Bank Soal | `QuestionRepository.php:308-311` + FK `fk_session_options_option` | **Selesai** → [18-fix-question-option-snapshot-fk.md](18-fix-question-option-snapshot-fk.md) |
| 3 | Reset terpilih guru gagal (urutan bind terbalik) | Monitoring | `MonitoringController.php:213` | **Selesai** → [19-fix-monitoring-reset-selected-param-order.md](19-fix-monitoring-reset-selected-param-order.md) |
| 4 | `expires_at` token ditulis WIB, dibaca UTC | Jadwal Ujian | `ExamController.php:382/414`, `TokenService.php:124` | **Selesai** → [20-fix-token-expiry-timezone.md](20-fix-token-expiry-timezone.md) |
| 5 | XSS log integritas + menu aktif salah | Monitoring | `monitoring/show.php` `tr.innerHTML`, `$activeMenu = 'exams'` | **Selesai** → [21-fix-monitoring-integrity-xss-menu.md](21-fix-monitoring-integrity-xss-menu.md) |
| 6 | `$scopedSubjectIds` dipakai sebelum didefinisikan di `create()` | Jadwal Ujian | `ExamController.php:115-116` | **Selesai** → [23-fix-exam-create-scope-init.md](23-fix-exam-create-scope-init.md) |
| 7 | Halaman token tidak bisa dicapai dari daftar ujian | Jadwal Ujian | `exams/index.php` hanya menampilkan token; tautan `/tokens` hanya ada di `tokens.php` | **Selesai** → [24-fix-exam-card-token-link.md](24-fix-exam-card-token-link.md) |
| 8 | Sidebar masih menampilkan **Data Jurusan** | Master Data (sidebar) | `layouts/admin.php:208-211` vs `upgrades/FASE-3/09:39` | **Selesai** → [25-fix-hide-majors-sidebar-menu.md](25-fix-hide-majors-sidebar-menu.md) |
| 9 | Selektif `.exam-pagination` dobel dan saling menimpa | Jadwal Ujian (CSS) | `app.css:1506` dan `app.css:4913` | **Selesai** → [26-fix-exam-pagination-duplicate.md](26-fix-exam-pagination-duplicate.md) |

## 2. Urutan Perbaikan Berikutnya (berdasarkan analisis sebelumnya)

Urutan ini **melanjutkan** nomor 1–5, bukan menyusun ulang prioritas secara acak:

1. **No. 6 — SELESAI: Rapikan inisialisasi `$scopedSubjectIds` di `ExamController::create()`**
   - Detail implementasi: [23-fix-exam-create-scope-init.md](23-fix-exam-create-scope-init.md).
   - **Temuan:** variabel dibaca di `:115` (`if ($scopedSubjectIds === null)`)
     sebelum diisi di `:116`. Di method lain (`index` `:42`, `showCreate` `:72`,
     `showQuestions` `:223`) variabel sudah diinisialisasi lebih dulu.
   - **Dampak:** `Warning: Undefined variable $scopedSubjectIds` di PHP 8.
     Secara fungsional scope guru masih diterapkan karena `if` bernilai true
     lalu variabel diisi — **bukan bypass otorisasi**, tapi logika rapuh dan
     belum ada tes create untuk teacher.
   - **Rencana:** inisialisasi sekali sebelum validasi:
     `$scopedSubjectIds = TeacherScope::subjectIds(...)`; hapus `if` counter.
     Tambah tes integrasi: guru boleh create di mapel yang diampu, ditolak 403
     untuk mapel lain.
   - **Kriteria selesai:** tidak ada warning; kedua tes lulus; docs `23` dibuat.
   - **File:** `app/Controllers/Admin/ExamController.php`,
     `tests/Integration/ExamWebRoutesTest.php`. **Tidak perlu migrasi.**
   - **Realisasi:** inisialisasi dipindahkan sebelum validasi; 2 tes teacher-scope
     ditambah; warning PHP hilang. Selesai di docs `23`.

2. **No. 7 — SELESAI: Tambah akses "Kelola Token" dari kartu ujian**
   - Detail implementasi: [24-fix-exam-card-token-link.md](24-fix-exam-card-token-link.md).
   - **Temuan:** card di `exams/index.php` menampilkan token plaintext, tetapi
     tidak ada tautan ke `/admin/exams/{id}/tokens`. Satu-satunya tautan ke
     halaman itu ada di dalam halaman token sendiri.
   - **Dampak:** admin harus hafal URL untuk mengatur kuota/masa berlaku/rotate.
     Ini melengkapi alur yang baru dibuka di perbaikan No. 1.
   - **Rencana:** tambah tautan kecil di footer kartu (atau klik token)
     menuju `/admin/exams/{id}/tokens`, tanpa menggeser tombol Publikasikan/
     Arsipkan. Tambah assert render pada `ExamWebRoutesTest`.
   - **Kriteria selesai:** tautan muncul untuk draft/published; tes render lulus;
     docs `24` dibuat. **Tidak perlu migrasi.**
   - **Realisasi:** ikon kunci ditambahkan di `.exam-card-tools` (bukan footer,
     agar tombol Publish/Arsipkan tidak bergeser); memakai gaya CSS yang sudah
     ada. Selesai di docs `24`.

3. **No. 8 — SELESAI: Samakan sidebar dengan keputusan FASE-3**
   - Detail implementasi: [25-fix-hide-majors-sidebar-menu.md](25-fix-hide-majors-sidebar-menu.md).
   - **Temuan:** `layouts/admin.php:208-211` masih merender **Data Jurusan**,
     padahal `docs/upgrades/FASE-3/09-restrukturisasi-cbt-subsidebar.md:39`
     menyatakan menu itu dihapus dari sidebar (route sengaja dipertahankan).
   - **Rencana:** hapus blok `<a href="/admin/majors" ...>` dari sidebar;
     biarkan route `/admin/majors` tetap aktif. Tambah tes render admin bahwa
     tidak ada tautan navigasi `/admin/majors`.
   - **Kriteria selesai:** sidebar sesuai docs; tes lulus; docs `25` dibuat.
     **Tidak perlu migrasi.**
   - **Realisasi:** blok menu dihapus; route `/admin/majors` sengaja tetap ada
     dan diuji masih render. Selesai di docs `25`.

4. **No. 9 — SELESAI: Bersihkan duplikat selektor `.exam-pagination`**
   - Detail implementasi: [26-fix-exam-pagination-duplicate.md](26-fix-exam-pagination-duplicate.md).
   - **Temuan:** blok `app.css:1506` (kartu: `border`, `radius`, `margin-top`)
     dan blok `app.css:4913` (global pagination: `border-top`, `gap:12px`,
     `font-size:12.5px`) keduanya menarget `.exam-pagination`. Blok belakangan
     menimpa sebagian deklarasi blok pertama.
   - **Rencana:** satukan menjadi satu aturan `.exam-pagination` yang jelas,
     pindahkan properti kartu ke blok kartu bila memang berbeda konteks;
     naikkan cache-buster `app.css?v=...` setelah perubahan.
   - **Kriteria selesai:** hanya satu definisi `.exam-pagination` di luar media
     query; tampilan pagination ujian tidak berubah; docs `26` dibuat.
     **Tidak perlu migrasi.**
   - **Realisasi:** blok lama dihapus; selector dikeluarkan dari grup pagination
     global; satu aturan `.exam-pagination` berisi gabungan nilai efektif.
     Cache-buster dua layout dinaikkan ke `?v=20261127b`. Selesai di docs `26`.

Catatan: `resetAll()` sudah diperiksa ulang dan **aman** (`execute($scopeParams)`
sesuai urutan placeholder), sehingga tidak masuk antrean.

## 3. Catatan Update

### Sudah diperbaiki & terdokumentasi
- Perbaikan 1–5 selesai; catatan teknis ada di `docs/fixes/17`–`21`.
- Perbaikan 6 selesai; catatan teknis ada di `docs/fixes/23`.
- Perbaikan 7 selesai; catatan teknis ada di `docs/fixes/24`.
- Perbaikan 8 selesai; catatan teknis ada di `docs/fixes/25`.
- Perbaikan 9 selesai; catatan teknis ada di `docs/fixes/26`.
- Migrasi `2026_11_27_000070_drop_session_option_source_fk.php` sudah
  dijalankan di database lokal dan uji; `migrate:status` → `UP-TO-DATE`.
- `php vendor/bin/phpunit` → `OK (198 tests, 1187 assertions)` (setelah
  audit lanjutan `27`).

### Belum diperbaiki (hanya jika ada temuan baru)
- **Tidak ada.** Kesembilan temuan pada dokumen ini dan tujuh temuan audit
  lanjutan di bagian `4` sudah selesai.
- Tidak ada migrasi baru yang direncanakan.
- Jika muncul temuan baru, tetap wajib: (a) mengerjakan sesuai nomor urut,
  (b) membuat satu file `docs/fixes/` berikutnya, (c) memperbarui tabel status
  di dokumen ini, (d) memperbarui `00-INDEX.md`, (e) menjalankan suite penuh.

## 4. Audit Ulang Penuh CBT / Ujian (27 November 2026)

Setelah 9 temuan di atas selesai, audit dilanjutkan ke seluruh folder
**CBT / Ujian** (Master Data, Manajemen Soal, Hasil & Laporan). Tujuh temuan
baru ditemukan dan sudah diperbaiki berurutan:

| No | Temuan baru | Status |
|---|---|---|
| 27.1 | Tanggal jadwal invalid memicu 500 | **Selesai** → [27-audit-cbt-ujian-lanjutan.md](27-audit-cbt-ujian-lanjutan.md) |
| 27.2 | Alokasi soal bisa memasukkan soal mapel lain/nonaktif | **Selesai** → dokumen `27` |
| 27.3 | Form edit ujian tidak mengikuti scope mapel guru | **Selesai** → dokumen `27` |
| 27.4 | Rate-limit event pengawasan tidak aktif | **Selesai** → dokumen `27` |
| 27.5 | Snapshot kamera WebP salah MIME + rate-limit tak guarded | **Selesai** → dokumen `27` |
| 27.6 | Nama peserta disisipkan ke literal JS dengan `addslashes` | **Selesai** → dokumen `27` |
| 27.7 | `answerId` invalid melewati pengecekan scope | **Selesai** → dokumen `27` |

Detail teknis, bukti kode lama, perubahan, dan tes ada di dokumen `27`.
Tidak ada migrasi baru; tidak ada perubahan CSS/JS eksternal sehingga
cache-buster tetap `app.css?v=20261127b`.

## 5. Cara Pakai Dokumen Ini

Sebelum mengerjakan perbaikan berikutnya, baca bagian **2**, ambil nomor
terkecil yang berstatus **Belum**, kerjakan, lalu ubah statusnya di bagian **1**
menjadi `Selesai → [file docs]`. Jangan memulai nomor yang lebih besar sebelum
nomor sebelumnya selesai, kecuali ada instruksi baru dari user.
