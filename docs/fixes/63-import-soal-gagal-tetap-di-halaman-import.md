# Fix 63: Import soal gagal masih menuju halaman error 422

**Ruang lingkup:** alur import soal Excel dan Word di halaman Import Bank Soal,
khususnya saat unggahan/validasi gagal atau pola naskah tidak dikenali.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (295 tests, 1594 assertions)`.

## Permintaan

User melaporkan ketika berkas Word tidak sesuai, aplikasi menampilkan halaman:

> 422 Kesalahan 422 — Permintaan tidak dapat diproses — File Word gagal diunggah.

Yang diminta: tetap berada di halaman import, beri tahu alasan spesifik mengapa
berkas tidak bisa diunggah, dan sedapat mungkin paksakan berkas terbaca supaya
admin/guru bisa mengedit manual.

## Penyebab

1. `WordQuestionImportService::validateUpload()` melempar `HttpException(422,
   'File Word gagal diunggah.')` untuk semua kode `UPLOAD_ERR_*`, sehingga
   penyebabnya hilang (misalnya batas `upload_max_filesize`, unggahan terputus,
   atau berkas belum dipilih).
2. `QuestionController::importPreview()` tidak menangkap `HttpException`, jadi
   exception naik ke `public/index.php` dan dirender sebagai `errors/http` 422.
3. `WordQuestionImportService::preview()` langsung menolak dokumen yang tidak
   memakai pola penomoran `1.`, walaupun isi teksnya masih bisa dibaca.
4. Saat mapel tidak terdeteksi, berkas hilang dari alur dan user harus
   mengunggah ulang hanya untuk mencoba mapel lain.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | `QuestionController::importPreview()` | `HttpException` dibiarkan naik ke front controller | Ditangkap untuk 413/419/422, disimpan ke session, lalu redirect PRG ke `/admin/questions/import` dengan prefill mapel/kelas |
| 2 | `QuestionController::showImport()` | Hanya menerima query prefill | Membaca dan menghapus `question_import_error` sekali pakai, meneruskannya ke view, membersihkan berkas retry kedaluwarsa |
| 3 | `app/Views/admin/questions/import.php` | Tidak ada area pesan gagal | Kartu `role="alert"` berisi pesan, nama berkas, daftar saran perbaikan, dan form **Baca ulang berkas ini** bila salinan sementara tersedia |
| 4 | `WordQuestionImportService::validateUpload()` | Pesan umum untuk semua error unggah | Pemetaan `UPLOAD_ERR_*` ke penjelasan spesifik, termasuk nilai `upload_max_filesize`/`post_max_size` dari `ini_get()`, validasi berkas ada, dan format `.doc` diberi petunjuk Simpan Sebagai `.docx` |
| 5 | `QuestionImportService::validateUpload()` | "File Excel gagal diunggah." | Pemetaan error unggah yang sama untuk Excel/CSV |
| 6 | `DocxReader::read()` | "File Word (.docx) tidak dapat dibuka." | Ditambah petunjuk agar tidak sekadar mengganti ekstensi `.doc` menjadi `.docx` |
| 7 | `WordQuestionImportService::previewValidated()` | Pola nomor tak dikenali ⇒ 422 | `rawTextRows()` menyelamatkan blok teks sebagai soal `essay` dengan peringatan jelas; `fallback` ditandai pada hasil |
| 8 | `WordQuestionImportService::resolveSubject()` | Mapel harus tertulis atau dipilih | Bila hanya satu mapel aktif, mapel itu dipakai otomatis dengan notice; bila lebih dari satu, tetap diminta memilih lewat form baca ulang |
| 9 | `QuestionController` retry | Tidak ada | Salinan `.docx` disimpan di direktori sementara sistem (token acak, `hash_equals`, kedaluwarsa 6 jam, dihapus setelah pratinjau berhasil) |
| 10 | `app/Views/admin/questions/import_preview.php` | Tidak ada penjelasan fallback | Notice "Teks mentah berhasil dibaca" muncul bila `result.fallback = true`, mengarahkan ke menu Lihat/Edit Soal |
| 11 | Tes | Tidak ada regresi alur gagal | 6 tes baru: error unggah, inline 422, retry dengan mapel, fallback pratinjau, commit fallback, `previewStored()` |

## Aturan

- Kegagalan import tidak pernah merender halaman 422 generik; yang tampil adalah
  halaman import dengan alasan dan saran.
- Halaman edit soal lama dan rute lama tidak dihapus; workaround manual tetap
  tersedia lewat **Lihat/Edit Soal**.
- Fallback teks mentah hanya dipakai bila parser nomor soal tidak menemukan
  butir, dan selalu diberi peringatan agar tidak dianggap hasil impor sempurna.
- Berkas retry disimpan di luar repo (direktori sementara sistem), tidak masuk
  backup harian, dan tidak boleh dipakai lintas sesi.
- Semua waktu tetap Asia/Jakarta; `created_at` retry memakai `time()` server,
  bukan konversi UTC.
- Tidak ada perubahan CSS/JS, sehingga cache-buster tidak perlu dinaikkan.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Error 422/413/419 import kembali ke `/admin/questions/import` | PASS |
| Pesan spesifik tampil di halaman import, bukan "Permintaan tidak dapat diproses" | PASS |
| Nama berkas dan saran perbaikan tampil di kartu error | PASS |
| Berkas `.docx` yang gagal karena mapel tetap disimpan untuk dibaca ulang | PASS |
| Baca ulang dengan mapel yang dipilih menghasilkan pratinjau | PASS |
| Teks tanpa pola nomor dibaca sebagai esai dan diberi notice | PASS |
| Hasil fallback dapat di-commit lalu diedit manual | PASS |
| Pesan error hanya tampil sekali (PRG dihapus saat halaman dibuka) | PASS |
| Rute lama dan menu Lihat/Edit Soal tetap tersedia | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor di repo | PASS |
| `php -l` seluruh PHP yang diubah | PASS |
| Tes terarah import Word dan rute soal | PASS, `OK (28 tests, 133 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (295 tests, 1594 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 11 migrasi terapan |
| Hash SHA-256 6 berkas lokal = produksi | PASS |
| Smoke test produksi (error spesifik + inline card + fallback) | PASS, `all_pass: true` |
| `/health` produksi WIB | PASS, `200`, `2026-11-30T00:57:48+07:00` |
| Skrip diagnostik sementara dihapus (404) | PASS |

## Verifikasi

- `php -l` untuk controller, service, view, dan tes: lolos.
- `php vendor/bin/phpunit tests/Unit/WordQuestionImportServiceTest.php
  tests/Integration/QuestionWebRoutesTest.php` → `OK (28 tests, 133 assertions)`.
- `php vendor/bin/phpunit` → `OK (295 tests, 1594 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
- Verifikasi produksi mengikuti bagian **Verifikasi produksi** di bawah setelah
  unggah FTP selesai.

## Verifikasi produksi

- Deploy via FTP ke `public_html`: 6 berkas aplikasi terunggah, hash SHA-256
  lokal dan produksi sama persis.
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T00:57:33+07:00` → `all_pass: true`:
  - error unggah `UPLOAD_ERR_INI_SIZE` menghasilkan status 422 dengan pesan
    spesifik `upload_max_filesize`;
  - source controller memuat `catch (HttpException)` + redirect ke
    `importUrl()` + `question_import_error`;
  - render halaman import memuat kartu "Import belum dapat diproses" dan alasan
    spesifik, serta tidak memuat "Kesalahan 422"/"Permintaan tidak dapat
    diproses";
  - `.docx` tanpa nomor soal terbaca sebagai `essay` lewat `previewStored()`.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T00:57:48+07:00"}`.
- Enam URL diagnostik sementara (`_verify63.php`, `verify63.php`,
  `verify63min.php`, `verify63full.php`, `ping63.php`, `public/_verify63.php`)
  kembali `404` setelah dihapus.
- Tidak ada perubahan CSS/JS, migrasi, `.env`, dump, log, upload, atau proctor.
