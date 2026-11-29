# Fix 64 — Batas unggah 64 MB dan deteksi otomatis 6 tipe soal

## Masalah

Import soal gagal dengan pesan `upload_max_filesize 2M` untuk berkas
`SOAL PSAS PJOK KELAS 10.docx`. Guru juga harus mengisi kolom/jenis soal secara
manual agar keenam tipe soal dikenali.

## Perubahan

### Batas unggah

- `MAX_UPLOAD_MB` default naik dari `5` menjadi `64` di `config/app.php`,
  `.env.example`, dan `.env.production.example`.
- Kelas baru `App\Support\UploadLimits` menjadi satu sumber batas aplikasi
  (maksimal 512 MB, minimal 1 MB) untuk Word dan Excel.
- `WordQuestionImportService` memakai `UploadLimits::maxBytes()` menggantikan
  batas tetap 10 MB; `QuestionImportService` memakai batas yang sama
  menggantikan 5 MB.
- `.htaccess` menambahkan `php_value` untuk `upload_max_filesize=64M`,
  `post_max_size=70M`, `memory_limit=256M`, `max_execution_time=300`, dan
  `max_input_time=300`.
- `user.ini` ditambahkan untuk PHP CGI/FPM (cPanel) dengan nilai yang sama.
- `user.ini` ikut diblokir dari akses web lewat `FilesMatch`.
- Halaman import menampilkan batas berkas dari `UploadLimits::label()`.

### Deteksi tipe soal

- `QuestionTypes::normalize()` kini menerima alias padat seperti `pgkompleks`,
  `benarsalah`, `isiansingkat`, `jodohkan`, dan `essayuraian`.
- `QuestionTypes::fromMarker()` mengenali penanda `[PG]`, `[PG Kompleks]`,
  `[Benar/Salah]`, `[Menjodohkan]`, `[Isian Singkat]`, `[Esai]`, `Tipe: ...`,
  `Jenis: ...`, dan `// ...`. `stripMarker()` membersihkan penanda dari teks
  soal sebelum disimpan.
- Word:
  - nomor soal menerima `1.`, `1)`, `(1)`, `1:`, `No. 1`, `Nomor 1`,
    `Soal 1`, dan `Soal ke-1`;
  - opsi menerima `A.`, `A)`, `(A)`, `[A]`, `A:`, `A =`, dan `A -`;
  - kunci menerima `Kunci/Jawaban/Answer/Key` dengan pemisah `:`, `=`, `>`,
    atau `-`;
  - teks tanpa nomor dipotong per penanda tipe, lalu tetap memakai aturan
    opsi/kunci yang sama; tanpa keduanya menjadi esai;
  - penanda eksplisit mengambil alih klasifikasi otomatis, termasuk
    menjodohkan dari pasangan `kiri = kanan`, isian singkat dari `Jawaban:`,
    dan benar/salah dari kunci `BENAR`/`SALAH`.
- Excel:
  - kolom `Tipe Soal` sekarang opsional;
  - alias kolom ditambah (`jenis`, `jenis_soal`, `jawaban_benar`, `key`, dll.);
  - pasangan menjodohkan menerima `=` selain `=>`/`->`/`::`;
  - tipe ditebak dari penanda, opsi, kunci, lalu jatuh ke esai bila tidak ada
    petunjuk lain;
  - baris pratinjau menambah `type_auto` untuk menandai hasil tebakan.
- Template Word kini memuat contoh langsung untuk ketujuh butir yang mencakup
  seluruh enam tipe soal. Lembar `Petunjuk` Excel menjelaskan kolom tipe
  opsional dan penanda yang dikenali.

## Kompatibilitas

- Tidak ada route lama yang dihapus.
- Kolom `Tipe Soal` pada Excel lama tetap dipakai bila diisi dan valid.
- Pola Word lama (`1.`, `A.`, `Kunci: A`, tabel menjodohkan, RTL, OMML) tetap
  didukung dan diuji regresi.
- Tidak ada perubahan CSS/JS, sehingga cache-buster tidak diubah.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` semua berkas PHP yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'WordQuestionImportServiceTest\|QuestionImportServiceTest'` | PASS, `OK (18 tests, 131 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (298 tests, 1621 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 11 migrasi terapan |

## Verifikasi produksi

- Deploy via FTP: 8 berkas aplikasi/konfigurasi terunggah dan hash SHA-256
  lokal = produksi.
- `.env` produksi diperbarui menjadi `MAX_UPLOAD_MB=64` (tidak ikut commit).
- `user.ini` dan `.htaccess` aktif; tidak ada error 500.
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T01:20:58+07:00` → `all_pass: true`:
  - `MAX_UPLOAD_MB=64`, `config.max_upload_mb=64`, `UploadLimits=64 MB`;
  - PHP aktif `upload_max_filesize=64M`, `post_max_size=70M`,
    `memory_limit=256M`, `max_execution_time=300`;
  - template Word menghasilkan 7 butir valid, 0 invalid;
  - urutan tipe: `single_choice`, `essay`, `true_false`, `true_false`,
    `multiple_choice`, `short_answer`, `matching`.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T01:21:15+07:00"}`.
- Skrip diagnostik `check-limits.php` dan `verify64.php` kembali `404`.
- Tidak ada dump `.sql`, arsip, log, upload, proctor, atau `docs/ACCOUNTS.md`
  yang dikirim atau di-commit.
