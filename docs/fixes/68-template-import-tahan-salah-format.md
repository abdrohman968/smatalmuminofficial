# Fix 68 — Template import lebih jelas dan tahan salah format

## Masalah

Guru sudah mengunduh dan mengisi template, tetapi pratinjau tetap menolak dengan
pesan `Kolom wajib tidak ditemukan ... Teks Soal`, atau soal terbaca dengan tipe
/kunci yang salah.

Penyebab yang terkonfirmasi: template Excel memiliki tiga lembar. Bila guru
membuka lembar `Petunjuk` atau `Daftar Mapel` lalu menyimpan, lembar aktif berubah.
Parser lama hanya membaca `getActiveSheet()`, sehingga membaca lembar petunjuk
dan tidak menemukan header `teks_soal`.

Pada template Word, kunci contoh nomor 3 diletakkan di bagian `Kunci jawaban`
di akhir dokumen. Bila bagian itu tersisa setelah contoh diganti, kunci lama
bisa menimpa kunci baru. Petunjuk nama berkas juga belum ditekankan.

## Perubahan

### Excel

- `QuestionImportService::preview()` kini mencari header `teks_soal` (atau
  aliasnya) di **semua lembar** dan 15 baris pertama, bukan hanya lembar aktif.
- Lembar dengan jumlah kolom dikenali paling banyak yang dipakai; nomor baris
  pada pesan error mengikuti posisi header asli.
- Hasil pratinjau menambah `sheet_name` dan `header_row` untuk memudahkan
  pemeriksaan.
- Ditambah `QuestionImportService::previewStored()` agar berkas yang sudah
  tersimpan dapat dibaca ulang tanpa pemeriksaan `is_uploaded_file()`.
- Template:
  - baris contoh diberi warna kuning dan petunjuk eksplisit untuk menghapus atau
    menimpa contoh;
  - petunjuk menyatakan lembar `Petunjuk` dan `Daftar Mapel` bukan tempat
    mengisi soal;
  - contoh penamaan berkas `SOAL PSAS PJOK KELAS 10.xlsx` ditambahkan;
  - kolom `tipe_soal` diberi dropdown enam tipe yang valid.

### Word

- Template:
  - petunjuk penamaan berkas `SOAL PSAS PJOK KELAS 10.docx` ditambahkan;
  - petunjuk nomor di awal baris dan dukungan numbering otomatis Word
    ditambahkan;
  - semua contoh memakai kunci inline (`Kunci: ...`), termasuk nomor 3;
  - bagian `Kunci jawaban` di akhir dihapus agar kunci lama tidak tersisa.

Parser Word tidak diubah; dukungan numbering otomatis sudah ada dan kini
mendapat tes regresi khusus.

## Kompatibilitas

- File Excel lama dengan header di baris 1 tetap terbaca sama.
- Header boleh berada di bawah judul/baris kosong sampai baris ke-15.
- Alias kolom tidak diubah; kolom `Kode Mapel` dan `Tipe Soal` tetap opsional.
- Kode mapel eksplisit tetap menang atas tebakan nama berkas.
- Route lama, menu **Lihat/Edit Soal**, CSS/JS, dan batas 64 MB tidak berubah.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` empat berkas yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'QuestionImportServiceTest\|WordQuestionImportServiceTest\|QuestionWebRoutesTest'` | PASS, `OK (45 tests, 272 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (305 tests, 1686 assertions)` |

Tes regresi baru:

- template Excel yang disimpan dengan lembar `Petunjuk` aktif tetap terbaca;
- header di bawah judul tetap dikenali dengan nomor baris yang benar;
- daftar mapel di template kosong → mapel diambil dari nama berkas;
- daftar numbering Word terbaca sebagai dua soal dengan nomor 1 dan 2;
- template Word tetap 7 butir valid dengan kunci nomor 3 dari baris inline.

## Verifikasi produksi

- Deploy via FTP: 2 berkas service terunggah dan hash SHA-256 lokal = produksi.
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T02:13:06+07:00` → `all_pass: true`:
  - Excel dengan lembar aktif `Petunjuk` terbaca sebagai `Template Bank Soal`,
    header baris 1, 8 butir valid, 0 invalid, seluruhnya `PJOK` dari nama berkas;
  - Word template tetap 7 butir valid, urutan enam tipe benar, kunci nomor 3
    `SALAH` berasal dari baris inline;
  - batas unggah PHP masih `64M`, `UploadLimits` 64 MB.
- `verify68.php` kembali `404` setelah dihapus.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T02:13:21+07:00"}`.
- Tidak ada `.env`, dump SQL, arsip, log, upload, proctor, atau skrip diagnostik
  yang dikirim.
