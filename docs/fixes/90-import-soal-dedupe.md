# Fix 90 — Deteksi Duplikat Import Soal (P2.2)

Tanggal: 1 Desember 2026
Status: Deploy produksi selesai (1 Desember 2026, bersama Fix 91 — lihat
[91-import-p22-tahap-1-5.md](91-import-p22-tahap-1-5.md)).
Lingkup: `QuestionImportService` (Excel/CSV), `WordQuestionImportService`
(.docx), preview/commit, audit log, dan tampilan pratinjau.

## Masalah

Import bank soal menerima seluruh baris yang lolos validasi struktur. Saat
berkas yang sama diunggah dua kali, atau dua guru mengimpor soal yang sama,
bank soal berisi butir ganda. Soal yang sudah ada juga dapat masuk lagi sebagai
soal baru. Tidak ada laporan berapa baris yang dilewati.

## Keputusan Produk

- Duplikat dideteksi sejak **Preview** dan ditandai pada baris.
- Saat **Commit**, seluruh kandidat diperiksa ulang terhadap database terbaru
  dan terhadap baris lain dalam batch yang sama. Duplikat dilewati.
- Soal yang sudah ada **tidak pernah** diubah, dinonaktifkan, atau
  diaktifkan ulang. Import hanya menambah soal baru.
- Baris duplikat tidak disimpan gambarnya.
- Hasil import menampilkan jumlah diimpor dan jumlah duplikat yang dilewati,
  dan audit log mencatat keduanya.

## Definisi Duplikat

Dua baris dianggap duplikat bila seluruh identitas berikut sama:

1. `subject_id` sama.
2. `class_id` sama, termasuk perlakuan konsisten untuk `NULL`.
3. `question_type` sama.
4. Teks soal sama setelah normalisasi aman.
5. Kumpulan opsi sama, tidak bergantung urutan: teks opsi, teks pasangan
   (menjodohkan), dan status `is_correct` per opsi.
6. Kunci jawaban sama (tercermin pada `is_correct`; untuk isian singkat pada
   daftar jawaban yang diterima).
7. Gambar sama bila keduanya dapat dibaca. Gambar dibandingkan dengan
   SHA-256 isi berkas. Bila salah satu gambar tidak dapat dibaca, baris
   **tidak** diklaim duplikat dan diberi peringatan manual.

Perbedaan `default_points`, `explanation`, atau `topic` tidak membuat soal
identik menjadi soal baru. Perbedaan mapel, kelas, tipe, opsi, atau kunci
membuat soal tetap dianggap berbeda.

## Normalisasi Teks

Normalisasi sengaja konservatif agar tidak menimbulkan duplikat palsu:

- Teks polos (Excel/CSV) dan HTML (Word/bank soal) diubah ke bentuk polos yang
  sama memakai `HtmlSanitizer`.
- Unicode dinormalisasi ke NFC.
- Spasi berlebih dan baris baru disatukan menjadi satu spasi.
- Huruf Arab, harakat, tanda baca, dan struktur teks rumus dipertahankan.
- Tidak ada penghapusan diakritik, pemaksaan huruf kecil, atau penghapusan
  tanda baca.

## Implementasi

### Utilitas baru

- `app/Services/QuestionImportFingerprint.php`
  - `base()`: fingerprint isi soal tanpa gambar.
  - `text()`: teks kanonik dari teks polos maupun HTML.
  - `classId()`: normalisasi `class_id` (`0` menjadi `NULL`).
  - `importImageToken()`, `existingImageToken()`, `imageTokenFromFile()`:
    token gambar `none`, `sha256:<hash>`, atau `unknown`.

Fingerprint ini terpisah dari `QuestionFingerprint::of()` yang dipakai
pemilihan soal ujian, sehingga perilaku ujian tidak berubah.

- `app/Services/QuestionImportDuplicateDetector.php`
  - Membangun indeks soal bank untuk kombinasi mapel/tipe/kelas yang dipakai
    batch, termasuk soal non-aktif.
  - Membandingkan setiap baris dengan bank soal, lalu dengan baris sebelumnya
    dalam batch.
  - Mengembalikan `valid_rows`, `duplicate_rows` (dengan alasan), dan
    `warnings` untuk gambar yang tidak dapat dibandingkan.

### Integrasi

- `QuestionImportService` (Excel/CSV)
  - `previewValidated()` mengklasifikasikan baris valid menjadi valid/duplikat
    dan mengembalikan `duplicate_count`, `duplicate_rows`, serta `warnings`.
  - Sesi batch tetap menyimpan seluruh baris valid secara struktural; commit
    melakukan pemeriksaan ulang.
  - `commit()` menjalankan detektor di dalam transaksi yang sama dengan
    INSERT, melewati duplikat, dan mencatat `imported_count` serta
    `skipped_duplicate_count`.
- `WordQuestionImportService` (.docx)
  - Perlakuan sama pada preview dan commit.
  - Gambar hanya disalin untuk baris yang benar-benar diimpor.
- `MediaService`
  - Getter `storageDir()` agar detektor Word memakai direktori gambar yang
    sama dengan service media.
- `app/Views/admin/questions/import_preview.php`
  - Metrik baru "Duplikat", tabel baris duplikat beserta alasannya, dan teks
    konfirmasi yang menyebut jumlah duplikat yang akan dilewati.
- `public/assets/css/app.css`
  - Grid metrik menyesuaikan jumlah kartu dan varian warna duplikat.
  - Cache-buster aset dinaikkan di layout admin dan siswa.

## Perilaku Preview dan Commit

Preview:

- Baris valid: siap diimpor.
- Baris duplikat: ditandai `Duplikat` dengan alasan, misalnya
  "Duplikat soal #123 di bank soal (non-aktif)" atau
  "Duplikat dengan baris #2 pada berkas ini."
- Baris tidak valid: tetap seperti sebelumnya.
- Gambar tidak terbaca: peringatan manual, bukan klaim duplikat.

Commit:

- Memeriksa ulang terhadap database terbaru, sehingga preview lama tidak dapat
  dipakai untuk menulis duplikat baru.
- Memeriksa ulang duplikat antarbaris dalam batch.
- Menyimpan semua baris valid yang bukan duplikat; melewati seluruh duplikat.
- Transaksi yang gagal tidak meninggalkan import parsial.
- Audit `questions.import` mencatat `imported_count` dan
  `skipped_duplicate_count`.

## Pengujian

File baru `tests/Unit/QuestionImportDuplicateTest.php` mencakup:

- Berkas Excel yang sama diimpor dua kali.
- Duplikat antarbaris dalam satu berkas.
- Duplikat dengan soal bank yang non-aktif.
- Perbedaan kelas, mapel, tipe, opsi, dan kunci tidak dianggap duplikat.
- Urutan opsi berbeda tetap duplikat.
- Preview lama, lalu admin lain menambah duplikat: baris duplikat dilewati,
  baris valid lain tetap diimpor.
- Konten Word sama dengan konten Excel yang sudah diimpor.
- CSV duplikat di bank dan duplikat antarbaris.
- Gambar identik, gambar berbeda, dan gambar tidak terbaca.
- Teks Arab berharakat dan teks rumus dibandingkan aman.
- Perbedaan `default_points` tidak membuat soal identik menjadi baru.

Tes lama `QuestionImportServiceTest` disesuaikan hanya pada teks contoh agar
tidak bertabrakan dengan soal "Tuliskan rumus Pythagoras!" yang sudah ada di
database tes; alur dan asersinya tidak berubah.

## Verifikasi

- `php -l` untuk seluruh berkas yang diubah: lolos.
- `php vendor/bin/phpunit tests/Unit/QuestionImportServiceTest.php
  tests/Unit/WordQuestionImportServiceTest.php
  tests/Unit/QuestionImportDuplicateTest.php
  tests/Integration/QuestionWebRoutesTest.php`
  → `OK (73 tests, 508 assertions)`.

## Risiko yang Tersisa

- Gambar yang tidak dapat dibaca hanya menghasilkan peringatan manual; baris
  tetap dapat diimpor. Ini disengaja agar tidak ada klaim duplikat palsu.
- Dua soal dengan teks/opsi/kunci sama tetapi maksud berbeda tetap dianggap
  duplikat. Ini sesuai keputusan produk bahwa identitas soal ditentukan oleh
  isi tersebut, bukan pembahasan/topik/poin.
- Detektor memuat soal bank untuk kombinasi mapel/tipe/kelas yang dipakai
  batch. Pada bank soal yang sangat besar, biaya query tumbuh sesuai jumlah
  kombinasi, bukan seluruh bank.
- Tidak ada migrasi database, `ALTER TABLE`, atau unique index baru.
- Terdeploy ke produksi 1 Desember 2026 bersama Fix 91; 14/14 berkas
  terverifikasi SHA-256 MATCH dan `/health` 200 (lihat catatan 91).
