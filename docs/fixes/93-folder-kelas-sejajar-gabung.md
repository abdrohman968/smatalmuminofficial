# Fix 93 — Sub Folder Kelas Sejajar Digabung + Soal Berbagi Antar Rombel

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (1 Desember 2026, 09:31 WIB).
Ruang lingkup: `QuestionController`, `ExamController`, `QuestionRepository`,
`class_folders.php`, dan dua tes integrasi.
Tanpa migrasi database, tanpa perubahan data.

## Masalah

Untuk kelas paralel (misalnya XII A dan XII B) guru mengimpor soal ke XII A,
lalu mengimpor file yang sama ke XII B dan ditandai **duplikat** oleh dedupe
lintas rombel (P2.2 Tahap 3). Akibatnya folder XII B kosong: saat jadwal
dibuat untuk kelas B saja, `bankPool()` menemukan 0 soal dan siswa kelas B
mendapat paket kosong.

## Keputusan Desain

Kelas sejajar (jenjang + tahun ajaran sama) diperlakukan sebagai **satu
kelompok soal**:

1. **Satu sub folder gabungan** — Bank Soal menampilkan satu baris
   "XII A, XII B" (nama dan jumlah soal digabung), bukan dua folder terpisah.
   Impor cukup sekali lewat folder itu.
2. **Filter melebar** — menyaring/membuka satu kelas otomatis menampilkan
   soal seluruh kelas sejajar dalam kelompoknya.
3. **Bank pool berbagi** — `bankPool()` memperluas kelas peserta ujian ke
   seluruh kelas sejajar, sehingga jadwal untuk kelas B saja tetap menyerap
   soal yang tersimpan di kelas A. Paket tidak pernah kosong hanya karena
   impor dilakukan sekali.
4. **Dedupe tetap berlaku** — impor file identik kedua kali tetap ditandai
   duplikat karena isi folder sudah sama; ini disengaja agar konten tidak
   tergandakan (P2.2 Tahap 3 tidak diubah).

Kelas tanpa jenjang/tahun ajaran (`grade_level = 0` atau tahun kosong) tidak
digabung; tetap per kelas. Folder "Umum (Tanpa Kelas)" tidak berubah.

## Perubahan

- `app/Controllers/Admin/QuestionController.php`:
  - `mergeParallelClassRows()` menggabungkan baris per kelas menjadi baris
    per kelompok (nama digabung natural-sort, jumlah dijumlahkan,
    `class_id` representatif = id terkecil);
  - `buildClassGroups()` menyusun kandidat (kelas aktif + kelas nonaktif
    ber-soal) lalu menggabungkannya;
  - filter `class_id` diperluas ke `parallelClassIds()` (IN clause) dan
    judul halaman memakai nama gabungan.
- `app/Repositories/QuestionRepository.php`: `paginate()`/`buildWhere()`
  menerima `int|array $classId` (filter banyak kelas).
- `app/Controllers/Admin/ExamController.php`: `parallelClassIds()` +
  `bankPool()` memakai himpunan kelas sejajar saat menyusun paket ujian.
- `app/Views/admin/questions/class_folders.php`: judul dan penjelasan
  "Sub Folder Soal per Kelompok Kelas".
- Tes baru:
  - `QuestionWebRoutesTest::testParallelClassFoldersAreMergedAndFilterExpands`
    (folder gabungan + filter melebar);
  - `ExamWebRoutesTest::testSeparateExamForParallelClassIncludesSiblingQuestions`
    (jadwal kelas B saja tetap mendapat soal kelas A);
  - judul folder pada tes lama disesuaikan.

## Verifikasi

- `php -l` seluruh berkas yang diubah: lolos.
- `php vendor/bin/phpunit` → `OK (409 tests, 2281 assertions)`.
- Manual di browser lokal: halaman sub folder MAT-W menampilkan satu baris
  **"XII A, XII B"** (tergabung) dengan tombol Lihat/Tambah/Import.

## Risiko yang Tersisa

- Bila ada kelas sejajar yang sengaja memakai soal berbeda per rombel
  (misal kelas akselerasi dalam satu jenjang sama), paket ujian kelas itu
  kini ikut memuat soal rombel saudaranya. Selaras dengan keputusan P2.2
  bahwa rombel paralel berbagi satu kumpulan soal; bila dibedakan nanti,
  pisahkan lewat `grade_level`/`academic_year` yang berbeda.
- Pilihan kelas pada saat membuat jadwal tidak berubah; hanya isi paket
  yang diperluas ke kelompok sejajar.

## Deploy produksi

- Waktu: 1 Desember 2026, 09:31 WIB, via FTP ke `public_html`.
- Empat berkas diunggah; backup berkas lama ke
  `storage/backups/manual/*20261201-093159.bak`.
- Verifikasi SHA-256 lokal = produksi: **4/4 MATCH (MISMATCH 0)**.
- `GET /health` → `200 {"status":"ok"}`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.

## Commit Git

- Branch `main`, commit `27b63d1` dengan pesan
  `Fix 93: gabungkan sub folder kelas sejajar dan bagikan soal ke bank pool rombel`.

## Lanjutan 93b — Dropdown kelas di halaman Import ikut tergabung

Masalah susulan: dropdown **Kelas** pada halaman Import (form utama dan
form baca-ulang/retry) masih menampilkan kelas terpisah, padahal import
sudah dijalankan dari folder gabungan.

Perubahan:

- `QuestionController::groupedClassOptions()` — opsi dropdown dikelompokkan
  per jenjang + tahun ajaran; satu opsi berlabel gabungan (mis.
  `XII A, XII B`) dengan nilai = id representatif (terkecil) dan seluruh
  id anggota untuk pencocokan prefill.
- `showImport()` mengirim `classOptions` (data `classes` lama dihapus karena
  tidak terpakai).
- `import.php` — kedua dropdown memakai opsi gabungan; help text
  "kelas sejajar digabung jadi satu pilihan".
- Tes baru `QuestionWebRoutesTest::testImportPageGroupsParallelClassOptions`
  (kelas uji jenjang/tahun unik, membersihkan diri sendiri).

Verifikasi: `php vendor/bin/phpunit` → `OK (410 tests, 2283 assertions)`;
browser lokal menampilkan opsi `XII A, XII B` tunggal di dropdown import.

### Deploy produksi 93b

- Waktu: 1 Desember 2026, 10:00 WIB, via FTP ke `public_html`.
- Dua berkas diunggah (`QuestionController.php`, `import.php`); backup lama
  ke `storage/backups/manual/*20261201-1000*.bak`.
- Verifikasi SHA-256 lokal = produksi: **2/2 MATCH**:
  - `QuestionController.php` → `7E6BF7A7730838B71D0945725054B64D7EC3640628B5ADEF6FEAB360D98B1879`
  - `import.php` → `CFB3F92009086F30CA5062CABFFC1D67EBEFE15C2BAE09C047B607C5228C8132`
- `GET /health` → `200 {"status":"ok"}`.
- Commit Git: `63c21b4`
  `Fix 93b: gabungkan opsi kelas sejajar di dropdown import`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.

## Lanjutan 93c — Semua pilihan kelas di menu soal berlabel nama jenjang

Permintaan: "semuanya terapkan menjadi satu (kelas 'XII' saja) namun
integrasi soal sesuai di menu Data Kelas" — semua pilihan kelas pada menu
soal menampilkan SATU opsi per jenjang (mis. `XII`, bukan
`XII A, XII B`), sementara data kelas dan penyimpanan soal tetap mengikuti
menu Data Kelas (XII A dan XII B tetap ada sebagai record).

Perubahan:

- `QuestionController::gradeLabel()` — konversi jenjang ke angka romawi
  (12 → XII, 99 → XCIX).
- Label gabungan kini memakai nama jenjang bila kelompok berisi >1 kelas;
  kelas tunggal tetap memakai nama kelasnya (mis. `XII-MIPA-1`).
- Berlaku di: sub folder Bank Soal, pill daftar soal, judul halaman,
  dropdown Import, dropdown form Buat/Edit Soal, dan filter kelas halaman
  akar Bank Soal.
- `groupedClassOptions(..., $preferredId)` — nilai opsi memakai kelas
  tujuan (prefill) bila termasuk kelompok, sehingga edit soal tidak
  memindahkan `class_id` secara diam-diam.
- `subjectSummaries()` menerima filter `class_id` array (IN) agar filter
  kelompok menemukan mapel yang terikat kelas saudara mana pun.
- Form Buat/Edit Soal (`_form.php`) dan filter `folders.php` berpindah ke
  opsi gabungan.

Verifikasi: `php vendor/bin/phpunit` → `OK (411 tests, 2289 assertions)`;
browser lokal: keempat titik (filter akar, sub folder, dropdown import,
form buat soal) menampilkan `X`, `XI`, `XII` tunggal.

Catatan: checkbox kelas pada form **Jadwal Ujian** tidak diubah — pemilihan
peserta ujian tetap per rombel (Data Kelas), sesuai permintaan "integrasi
soal sesuai di menu Data Kelas".

### Deploy produksi 93c

- Waktu: 1 Desember 2026, 12:10 WIB, via FTP ke `public_html`.
- Lima berkas diunggah (`QuestionController.php`, `QuestionRepository.php`,
  `_form.php`, `folders.php`, `import.php`); backup lama ke
  `storage/backups/manual/*20261201-1210*.bak`.
- Verifikasi SHA-256 lokal = produksi: **5/5 MATCH (MISMATCH 0)**:
  - `QuestionController.php` → `7D075E3A001A4907E5D31DA2D503353EE348ADC7BBFB8538D5FC333821510490`
  - `QuestionRepository.php` → `20C5CC3ECD0648D99415A9F167948663D07014BDDA02E566E7004C6F1F6F082E`
  - `_form.php` → `B95C7E9FC1329F1BDC63D0FFBDB36F5413602FB20428B8B3DC9D3CC370130DCD`
  - `folders.php` → `4F2F5777D9A5FED0208952BB291ECA79516D1217078A41623E658A2A190F8243`
  - `import.php` → `8B772D0BD088FEE5EA6BF41A9B3BC8350632FD74EAF34C21475C1FBE707A82FD`
- `GET /health` → `200 {"status":"ok"}`.
- Commit Git: `5cc10cf`
  `Fix 93c: label jenjang pada semua pilihan kelas menu soal`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.