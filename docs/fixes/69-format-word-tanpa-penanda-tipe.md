# Fix 69 — Format Word alternatif tanpa penanda tipe soal

## Masalah

Guru menyarankan format Word pada `docs/Template_Soal_CBT.docx`: seluruh petunjuk
ada di halaman pertama, soal ditulis di halaman kedua, dan tidak ada penanda
tipe seperti `[PG]` atau `[Esai]`.

Pratinjau terhadap berkas itu menolak/mengacaukan isi:

- judul petunjuk `1. Identitas dokumen`, `2. Aturan penulisan umum`, dan
  `3. Cara sistem mengenali bentuk soal` ikut terbaca sebagai tiga butir esai;
- penulisan `Nomor 1` pada baris sendiri tidak dikenali sebagai awal soal,
  sehingga soal 1–3 melebur menjadi dua butir dan memunculkan peringatan PHP
  `Undefined variable $questionType`;
- berkas template yang belum diisi tetap menghasilkan tiga butir palsu.

## Perubahan

`app/Services/WordQuestionImportService.php`:

- `questionAreaBlocks()` membatasi pembacaan soal setelah penanda area seperti
  `AREA PENULISAN SOAL`, `BAGIAN SOAL`, `DAFTAR SOAL`, `KUMPULAN SOAL`, atau
  `TEMPAT SOAL`. Petunjuk halaman pertama tetap dipakai untuk mengenali mapel,
  tetapi tidak dijadikan soal. Dokumen tanpa penanda tetap dibaca seluruhnya.
- `matchQuestionStart()` kini menerima `Nomor 1`, `No. 1`, atau `Soal 1` yang
  ditulis pada baris sendiri; teks soal diambil dari paragraf berikutnya.
- `looksLikeSectionHeading()` mengenali judul petunjuk huruf biasa seperti
  `Identitas dokumen`, `Aturan penulisan umum`, dan `Cara sistem mengenali
  bentuk soal`, sehingga tidak dianggap soal bernomor.
- `$questionType` diberi nilai awal dan diisi saat kunci opsi tidak ditemukan,
  menghilangkan peringatan PHP pada berkas dengan pola campuran.

Template Word bawaan aplikasi **tidak diubah** sesuai keputusan: format ini
disimpan sebagai format alternatif. Berkas `docs/Template_Soal_CBT.docx`
disertakan sebagai contoh/format alternatif. Template Excel, route, menu
**Lihat/Edit Soal**, CSS/JS, dan batas 64 MB tidak berubah.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` service Word dan tes | PASS |
| `php vendor/bin/phpunit --filter 'QuestionImportServiceTest\|WordQuestionImportServiceTest\|QuestionWebRoutesTest'` | PASS, `OK (47 tests, 289 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (307 tests, 1703 assertions)` |

Tes regresi baru:

- penanda `AREA PENULISAN SOAL` mengesampingkan judul petunjuk bernomor;
- `Nomor 1` pada baris sendiri terbaca sebagai soal;
- enam tipe terdeteksi tanpa penanda tipe: `single_choice`, `multiple_choice`,
  `true_false`, `matching`, `short_answer`, `essay`.

Pratinjau manual memakai berkas `docs/Template_Soal_CBT.docx`:

- berkas belum diisi → pesan jelas `Tidak ada teks yang dapat dibaca dari
  dokumen Word`, bukan tiga soal palsu;
- tiga contoh pada usulan (PG, esai, Benar/Salah) → 3 butir valid, 0 invalid;
- enam contoh tanpa penanda → 6 butir valid, 0 invalid, isian singkat `Kelvin`
  dan esai tanpa kunci terbedakan dengan benar;
- mapel `PAI` dikenali dari nama berkas.

## Verifikasi produksi

- Deploy via FTP: `app/Services/WordQuestionImportService.php` terunggah dan hash
  SHA-256 lokal = produksi.
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T03:20:59+07:00` → `all_pass: true`:
  - mapel `PJOK` dikenali dari nama berkas;
  - 6 butir valid, 0 invalid;
  - urutan tipe `single_choice`, `multiple_choice`, `true_false`, `matching`,
    `short_answer`, `essay`;
  - kunci `A`, `A, C`, `SALAH`, `Kelvin`, dan esai tanpa kunci;
  - judul petunjuk bernomor tidak ikut terimport;
  - batas unggah PHP masih `64M`, `UploadLimits` 64 MB.
- `verify69.php` kembali `404` setelah dihapus.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T03:21:10+07:00"}`.
- Tidak ada `.env`, dump SQL, arsip, log, upload, proctor, atau skrip diagnostik
  yang dikirim.
