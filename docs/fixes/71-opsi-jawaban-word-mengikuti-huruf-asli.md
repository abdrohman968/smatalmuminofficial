# Fix 71 - Opsi jawaban Word mengikuti huruf asli

## Masalah

Soal sudah terdeteksi, tetapi pilihan jawaban terbaca salah. Ada dua penyebab:

- `matchOptionStart()` hanya mencocokkan gabungan label numbering dengan teks,
  lalu selalu membuang prefiks huruf dari HTML paragraf. Bila opsi memakai
  numbering otomatis Word dengan format `A.`, huruf itu berada di label, bukan
  di HTML. Akibatnya teks `Opsi pertama` terbaca `i pertama`.
- Kunci opsi dibuat dengan `chr(65 + $index)` berdasarkan urutan deteksi. Opsi
  yang ditulis `A, C, D` diubah menjadi `A, B, C`, sehingga kunci `C` menunjuk
  ke teks yang salah.

## Perubahan

- `matchOptionStart()` mencoba HTML paragraf lebih dulu, lalu gabungan
  label+teks. Prefiks hanya dibuang bila huruf benar-benar ada di HTML paragraf;
  huruf dari numbering otomatis tidak menghilangkan teks opsi.
- Huruf asli dari naskah dipertahankan sebagai `option_key`. Opsi diurutkan
  menurut huruf `A`-`H`, huruf ganda hanya dipakai yang pertama dan memunculkan
  peringatan.
- Tebakan kunci dari opsi yang ditebalkan memakai huruf asli opsi tersebut.
- Excel tidak berubah karena kolom `opsi_a` sampai `opsi_h` sudah memetakan
  huruf secara langsung.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` service Word dan tes Word | PASS |
| `php vendor/bin/phpunit --filter 'WordQuestionImportServiceTest\\|QuestionWebRoutesTest'` | PASS, `OK (38 tests, 227 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (309 tests, 1733 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |

Tes baru mencakup opsi yang ditulis `A, C, D`, urutan `A, C, B, D`, huruf
ganda, dan opsi yang memakai numbering otomatis Word `upperLetter`.

## Verifikasi produksi

- Deploy via FTP: `app/Services/WordQuestionImportService.php` terunggah dan hash
  SHA-256 lokal = produksi.
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T05:07:16+07:00` → `all_pass: true`:
  - template Word 6 butir valid, kunci opsi `A`-`D`, enam jawaban sesuai contoh;
  - huruf opsi asli dipertahankan untuk pola `A, C, D` dan `A, C, B, D`, teks
    dan kunci menunjuk ke opsi yang benar, peringatan huruf ganda muncul;
  - opsi dengan numbering otomatis `upperLetter` terbaca utuh sebagai
    `A=Opsi pertama`, `B=Opsi kedua`, `C=Opsi ketiga`;
  - batas unggah PHP masih `64M`, `UploadLimits` 64 MB.
- `verify71.php` kembali `404` setelah dihapus.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T05:07:27+07:00"}`.
- Tidak ada `.env`, dump SQL, arsip, log, upload, proctor, atau skrip diagnostik
  yang dikirim.
