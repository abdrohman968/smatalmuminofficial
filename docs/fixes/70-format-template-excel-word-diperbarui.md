# Fix 70 — Format template Excel dan Word diperbarui

## Perubahan

### Word

Template unduhan Word kini memakai format yang sama dengan format alternatif
yang disetujui pada Fix 69:

- halaman pertama berisi identitas dan petunjuk, tanpa penanda `[PG]`, `[Esai]`,
  dan sejenisnya;
- penjelasan deteksi otomatis ke-enam tipe soal, cara penulisan `Nomor 1`, opsi
  `A.`–`H.`, kunci `Kunci: ...` / `Jawaban: ...`;
- jeda halaman, lalu kop mapel/kelas dan penanda `AREA PENULISAN SOAL`;
- enam contoh memakai `Nomor 1` sampai `Nomor 6`, satu per tipe soal, tanpa
  penanda tipe, kunci ditulis inline.

Pratinjau template apa adanya menghasilkan 6 butir valid, 0 invalid, dengan
urutan `single_choice`, `multiple_choice`, `true_false`, `matching`,
`short_answer`, `essay`.

### Excel

Lembar `Petunjuk` diperbarui:

- kolom `tipe_soal` dinyatakan boleh dikosongkan karena tipe ditebak dari opsi,
  kunci, dan kata kunci soal seperti pada Word;
- ditegaskan bahwa contoh di lembar data memakai tipe eksplisit dan boleh
  dihapus bila ingin memakai deteksi otomatis.

Susunan kolom, dropdown tipe, baris contoh kuning, lembar `Daftar Mapel`, dan
petunjuk penamaan berkas tetap dipertahankan.

Route, menu **Lihat/Edit Soal**, CSS/JS, dan batas 64 MB tidak berubah.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` empat berkas yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'QuestionImportServiceTest\|WordQuestionImportServiceTest\|QuestionWebRoutesTest'` | PASS, `OK (47 tests, 302 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (307 tests, 1716 assertions)` |

## Verifikasi produksi

- Deploy via FTP: kedua berkas service terunggah dan hash SHA-256 lokal =
  produksi.
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T04:36:35+07:00` → `all_pass: true`:
  - Excel template 8 butir valid, 0 invalid, petunjuk deteksi otomatis ada;
  - Word template 6 butir valid, 0 invalid, nomor 1–6, urutan enam tipe benar,
    ada jeda halaman dan penanda `AREA PENULISAN SOAL`, tanpa `[PG]`/`[Esai]`;
  - batas unggah PHP masih `64M`, `UploadLimits` 64 MB.
- `verify70.php` kembali `404` setelah dihapus.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T04:36:47+07:00"}`.
- Tidak ada `.env`, dump SQL, arsip, log, upload, proctor, atau skrip diagnostik
  yang dikirim.
