# Fix 65 — Deteksi mapel dan tipe soal lebih dalam saat import

## Masalah

Berkas `SOAL PSAS PJOK KELAS 10.docx` terbaca sebagai **SEJARAH**. Kop dokumen
tersalin dari naskah mapel lain, sementara nama berkas sudah jelas menyebut
`PJOK`. Deteksi sebelumnya mengutamakan kop dokumen dan tidak memanfaatkan nama
berkas maupun properti bawaan `.docx`. Selain itu, deteksi tipe soal hanya kuat
pada penanda eksplisit dan bentuk opsi/kunci.

## Perubahan

### Deteksi mapel

- Kelas baru `App\Support\SubjectMatcher` mencocokkan kode, nama, dan alias
  mapel secara token (misalnya `PJOK`, `Penjaskes`, `Penjas`, `Olahraga`,
  `PAI`, `Bindo`, `PPKN`, `MAT-10`).
- Prioritas deteksi Word diubah menjadi:
  1. nama berkas;
  2. properti dokumen (`docProps/core.xml`: title, subject, keywords, dll.);
  3. kop dokumen (`Mata Pelajaran:` / `Mapel:` / `Subject:`);
  4. judul sebelum soal pertama;
  5. mapel default pada formulir;
  6. satu mapel aktif.
- Bila nama berkas/properti dokumen berbeda dengan kop dokumen, mapel dari
  berkas/properti yang dipakai dan pratinjau menampilkan catatan konflik,
  misalnya kop menyebut `SEJARAH` tetapi berkas `PJOK` tetap dipakai.
- Kode mapel Excel kini opsional. Bila kolom diisi kosong atau kolom tidak ada,
  mapel ditebak dari nama berkas memakai matcher yang sama. Baris pratinjau
  menambah `subject_auto`.

### Deteksi tipe soal lebih dalam

Tanpa penanda `[PG]` dan sejenisnya, import kini juga membaca:

- kata kunci soal: `jelaskan`, `uraikan`, `analisis`, `bandingkan`,
  `buktikan`, `simpulkan`, `deskripsikan` → esai;
- `lengkapi`, `isi titik`, `jawaban singkat` → isian singkat bila ada kunci;
- `pasangkan`, `jodohkan`, `hubungkan`, `pasangan kata/istilah` → menjodohkan;
- `pilih dua`, `pilih beberapa`, `pilih semua` → pilihan ganda kompleks;
- `pilih satu`, `pilih jawaban yang paling tepat` → pilihan ganda;
- opsi `Benar`/`Salah`, `B`/`S`, `TRUE`/`FALSE` atau kunci `BENAR`/`SALAH`
  → benar/salah.

Penyempurnaan lain:

- Penanda tipe dibuang dari teks soal Word dan Excel sebelum disimpan.
- Alternatif isian singkat menerima `|`, `;`, `/`, `atau`, dan baris baru.
- Kunci `A, C` tetap menang sebagai pilihan ganda kompleks, bukan isian singkat.
- Teks bantuan halaman import tidak lagi menampilkan batas lama 5 MB/10 MB;
  kini memakai `UploadLimits::label()` (64 MB).
- Template Word dan lembar `Petunjuk` Excel menjelaskan deteksi dari nama
  berkas, properti dokumen, dan kata kunci soal.

## Kompatibilitas

- Route lama, menu **Lihat/Edit Soal**, dan format lama tetap dipertahankan.
- Kolom `Kode Mapel` dan `Tipe Soal` pada Excel lama tetap dipakai bila diisi.
- Bila kode mapel di Excel diisi tetapi tidak valid, baris tetap ditandai error;
  auto-deteksi tidak menimpa pilihan eksplisit yang salah.
- Tidak ada perubahan CSS/JS, sehingga cache-buster tidak diubah.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` seluruh berkas PHP yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'WordQuestionImportServiceTest\|QuestionImportServiceTest\|QuestionWebRoutesTest'` | PASS, `OK (42 tests, 229 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (302 tests, 1643 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 11 migrasi terapan |

Tes regresi baru mencakup:

- nama berkas `SOAL PSAS PJOK KELAS 10.docx` mengalahkan kop `SEJARAH`;
- properti `dc:title = SOAL PJOK` dipakai bila nama berkas generik;
- empat tipe tanpa penanda: kompleks, isian singkat, menjodohkan, esai;
- Excel tanpa kolom kode mapel memakai nama berkas dan tetap membuang penanda.

## Verifikasi produksi

- Deploy via FTP: 4 berkas aplikasi terunggah dan hash SHA-256 lokal = produksi.
- `/health` → `200`, `{"status":"ok","timestamp":"2026-11-30T01:45:00+07:00"}`.
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T01:45:29+07:00` → `all_pass: true`:
  - berkas bernama `SOAL PSAS PJOK KELAS 10.docx` dengan kop `SEJARAH`
    terbaca sebagai `PJOK`;
  - catatan konflik kop dokumen muncul di pratinjau;
  - 1 butir valid, 0 invalid;
  - template Word tetap 7 butir valid dengan urutan enam tipe;
  - batas unggah PHP masih `64M`, `UploadLimits` 64 MB.
- Skrip diagnostik `verify65.php` dan `list-subjects-prod.php` kembali `404`
  setelah dihapus.
- Tidak ada `.env`, dump `.sql`, arsip, log, upload, proctor, atau
  `docs/ACCOUNTS.md` yang dikirim atau di-commit.
