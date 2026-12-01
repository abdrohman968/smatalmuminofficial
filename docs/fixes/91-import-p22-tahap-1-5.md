# Fix 91 — P2.2 Import Soal Pintar, Parsing DOCX, Integritas Pool Multi-Rombel

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (bersama Fix 90).
Ruang lingkup: `QuestionImportService`, `WordQuestionImportService`,
`DocxReader`, `QuestionImportBatchHelper`, `QuestionImportDuplicateDetector`,
`QuestionImportFingerprint`, `QuestionController`, `ExamController`,
`import_preview.php`, route import batch, dan template.
Tidak ada migrasi database, tidak ada unique index, tidak ada perubahan data
historis/jawaban/nilai.

## Masalah

Import soal belum andal untuk pemakaian nyata di sekolah: soal gagal dibaca
hilang diam-diam dari pratinjau, soal menjodohkan/mengurutkan bisa terpecah
menjadi beberapa butir, parser DOCX kehilangan teks `mc:AlternateContent`,
baris kosong Excel menggeser urutan tanpa keterangan, soal identik untuk
rombel paralel (XI A/B/C) dianggap berbeda hanya karena `class_id` berbeda,
dan dua admin yang mengimpor batch identik bersamaan bisa menggandakan soal.

## Implementasi (Tahap 1–5)

### Tahap 1 — Pool multi-rombel
- `ExamController::bankPool()`: kondisi kelas diperluas menjadi
  `class_id IS NULL OR class_id = 0 OR class_id IN (...)` sehingga soal
  berbasis Umum masuk ke ujian rombel paralel.
- Tes integrasi `testUmumQuestionsAreIncludedForParallelRombelsWithoutDuplication`:
  45 soal Umum untuk XI A/B/C menghasilkan pool 45 butir unik (bukan 135),
  dan tiap siswa di ketiga rombel menerima snapshot 45 soal.

### Tahap 2 — Parser DOCX, Word, Excel/CSV
- `DocxReader`: membaca `mc:AlternateContent` (Choice dipakai, Fallback
  diabaikan) dan mencatat peringatan gambar lewat `imageWarnings()`.
- `WordQuestionImportService`:
  - mode pernyataan berakhir pada baris opsi/kunci sehingga soal berikutnya
    tetap dikenali;
  - tabel menjodohkan 3 kolom (No | kiri | kanan) dengan baris header `No`
    dilewati;
  - pemisah isian singkat menghormati pecahan (`1/2` tidak jadi `1 | 2`)
    dan pemisah pasangan `=` hanya pada bagian yang aman;
  - setiap nomor soal utama = satu slot; soal tanpa kunci tetap muncul
    berstatus `needs_fix` (Perlu perbaikan).
- `QuestionImportService` (Excel/CSV): baris kosong di tengah data
  dilaporkan pada `warnings` dengan nomor baris asli dan tidak menggeser
  `row_index`; baris parsial tetap tampil sebagai `needs_fix`.

### Tahap 3 — Deduplikasi lintas rombel + kunci konkurensi
- Fingerprint import memakai lingkup akademik `grade_level + academic_year`
  (atau `umum`), bukan `class_id` rombel — soal sama di XI A dan XI B
  terdeteksi duplikat; jenjang/tahun ajaran berbeda tetap dianggap berbeda.
  `QuestionFingerprint` untuk exam pool tidak diubah.
- `QuestionImportDuplicateDetector::withImportLocks()`: `GET_LOCK` MySQL per
  mata pelajaran saat `commit()`, selalu dilepas di `finally`, kegagalan
  memperoleh lock → HTTP 409 (tanpa migrasi/unique index).

### Tahap 4 — Pratinjau terpadu & edit manual batch
- `QuestionImportBatchHelper`: penyusunan hasil pratinjau berurutan sumber
  (valid / duplikat / perlu perbaikan), pemuatan batch dari `$_SESSION`
  dengan validasi kepemilikan + TTL 6 jam, dan `updateRow()` untuk edit
  manual baris yang divalidasi ulang sesuai tipe soal.
- Route baru `POST /admin/questions/import/batch/{batch}/row/{index}/edit`
  dengan CSRF; batch milik sesi pengguna lain tidak bisa diubah (403/404).
- Word dan Excel/CSV memakai struktur batch yang sama (`user_id`, `rows`
  berurutan sumber, `valid_rows`).
- `import_preview.php` menampilkan semua slot termasuk status
  **Perlu perbaikan** beserta formulir edit per baris.

### Tahap 5 — Template & stabilitas tes
- Panduan template Excel/Word diperbarui mengikuti parser terbaru.
- Perbaikan teardown tes agar suite tetap stabil.

## Verifikasi lokal

- `php vendor/bin/phpunit` → `OK (406 tests, 2267 assertions)`, exit 0.
- `php bin/console migrate:status` → `UP-TO-DATE` (11 migrasi terapan;
  tidak ada migrasi baru pada paket ini).
- Cache-buster aset: `app.css?v=20261201a` di layout admin dan siswa.

## Deploy produksi

- Waktu: 1 Desember 2026, 07:41–07:44 WIB, via FTP ke `public_html`.
- Backup 14 berkas lama ke `storage/backups/manual/` dengan akhiran
  `20261201-074119.bak` sebelum menimpa.
- Catatan: sebagian berkas Fix 91 sudah pernah terunggah oleh proses
  paralel; deploy ini menyamakan seluruh 14 berkas ke commit `05f3eb1`.
  Satu percobaan unggah pertama gagal dan sempat mengosongkan
  `ExamController.php` di produksi; unggah ulang segera memulihkannya dan
  seluruh berkas terverifikasi MATCH setelahnya (file 0 byte bekas percobaan
  gagal sudah dihapus dari backup).
- Verifikasi: SHA-256 lokal = produksi untuk 14/14 berkas (MISMATCH 0);
  `GET /health` → `200 {"status":"ok"}`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.

| Berkas | SHA-256 |
|---|---|
| `app/Controllers/Admin/ExamController.php` | `F874D7CA865D41A228A7015DF9476EEF03DA885DF5B9A06C71C051BE001920A0` |
| `app/Controllers/Admin/QuestionController.php` | `54D26FDBF8D53FC507B1CFC1B466815130166323955DDAE186DE35C0A295E893` |
| `app/Services/DocxReader.php` | `DBAC4B528A523FEC03692E198D59B31D17073FB7350E248018C17E478FC94315` |
| `app/Services/MediaService.php` | `11E51A9E3B90F8BE525D3F0C9B342CE9C330125742E9B7BABB785E67B3587528` |
| `app/Services/QuestionImportBatchHelper.php` | `5B20065A6680C9020953AE7E290818713DEFD8C8F20B032946614218CAAA1497` |
| `app/Services/QuestionImportDuplicateDetector.php` | `D7C9AFE546D409D14D633308F95DFFAC341E4801DB410E1C8F758EF628B12869` |
| `app/Services/QuestionImportFingerprint.php` | `5202421B0BA40B6F7B8668171EEB22FC7354EB5FEAF7783C93E42B54F6853786` |
| `app/Services/QuestionImportService.php` | `52FC2B431EFB02FCEE1773A0F25B4E2748B9B7FD8C63B85C43A06BF751B853F6` |
| `app/Services/WordQuestionImportService.php` | `0ABC203584C6F4E4A419494C774B1E5DBE26307686EB8B661F0C246D6C3AC896` |
| `app/Views/admin/questions/import_preview.php` | `2B1D4F64625AE666F08AFA0FCB4F7DBEEA8EBD60D1B38BE7FA9EFFE0CEB85649` |
| `app/Views/layouts/admin.php` | `B0218568CA28C9FF15C205D74AD7BF47052DD3EB902B3EEBB5F6E87AC5011652` |
| `app/Views/layouts/student.php` | `05739D57D1B93EBB5C3B67177FA5A77D074BF93A253A9BFF5E0D8B20B6549626` |
| `public/assets/css/app.css` | `15B52BD03728D6F9C49D6B080CB0603F468B3466975ACBEB02495D92744F57DD` |
| `routes/web.php` | `6CA66906FD61EB7D8419D9E2DDCF2F343DD97D24580039754FB6BE291203E808` |

## Commit Git

- Branch `main`:
  - `f327c01` Fix 91: P2.2 smart question import, DOCX parsing, multi-rombel
    pool integrity, dedupe scope and concurrency lock
  - `36ac911` Fix 91b: align import preview labels with tests and add import
    row edit route tests
  - `05f3eb1` Fix 91c: P2.2 Tahap 5 template guidance updates and test
    teardown stability
- Paket ini bersama Fix 90 (`c534747`) dan pembersihan dokumen (`01d05ab`).

## Aturan tetap (dari dokumen P2.2 yang diarsipkan)

Dokumen instruksi `P2.2.md` sudah diarsipkan karena seluruh tahapnya
terimplementasi dan terdeploy di Fix 90/91. Aturan berikut tetap berlaku:

- Tidak ada migrasi database, `ALTER TABLE`, atau unique index untuk paket P2.2.
- Satu nomor soal utama pada dokumen harus tetap menjadi satu soal utama;
  opsi, pasangan menjodohkan, dan item pengurutan tidak dihitung sebagai soal baru.
- Word (.docx) adalah jalur utama; Excel/CSV tetap menjadi alternatif.
- Baris yang tidak terbaca atau parsial tetap muncul di pratinjau dengan status
  **Perlu perbaikan** dan dapat diedit manual, bukan dibuang diam-diam.
- Deteksi duplikat berjalan saat pratinjau dan saat commit; duplikat dilewati
  dan jumlahnya dilaporkan, tanpa menimpa soal existing.
- Lingkup duplikat adalah `grade_level + academic_year` (atau `umum`), bukan
  `class_id` rombel; `QuestionFingerprint` untuk pool ujian tidak diubah.
- `GET_LOCK`/`RELEASE_LOCK` dilepas di `finally`; kegagalan lock menghasilkan 409.
- Rombel paralel yang memakai bank soal sama tetap menerima 45 butir unik,
  bukan 135; pool dan sesi lama tidak ditulis ulang.
- Jangan mengubah soal existing, jawaban, nilai, snapshot, atau riwayat siswa,
  dan jangan mengganggu CBT, monitoring, penilaian, maupun laporan.

## Risiko yang Tersisa

- Gambar yang tidak dapat dibaca hanya menghasilkan peringatan manual; baris
  tetap dapat diimpor (disengaja, tanpa klaim duplikat palsu).
- `GET_LOCK` MySQL bergantung pada nama lock per instance; dua server DB
  terpisah tidak saling mengunci (pemakaian saat ini satu basis data).
- Edit manual batch divalidasi ulang di server, namun gambar baris Word
  tetap memakai berkas sementara batch; batch kedaluwarsa 6 jam.
