# Fix 80 - Arah soal menentukan tipe

## Masalah

Tiga soal PJOK memakai kata `Pernyataan` di batang soal, tetapi arahnya jelas
ke pilihan ganda: ada opsi A sampai E dan kunci `B`.

```text
Pernyataan yang paling tepat mengenai kejadian tersebut adalah....
A. selalu menghasilkan tendangan sudut
B. dapat merupakan pelanggaran handball, tergantung situasi dan ketentuan yang berlaku
...
Kunci: B
```

Import membacanya sebagai `true_false` dengan dua opsi BENAR/SALAH dan kunci
`BENAR`. Dua penyebabnya:

- `detectQuestionCues()` memakai kata `pernyataan` sebagai pemicu Benar/Salah,
  padahal `Kunci: B` juga dikenali sebagai kunci Benar.
- `QuestionImportService::detectQuestionType()` memakai pola kata yang sama
  untuk Excel, sehingga kolom `Tipe Soal` yang kosong ikut tertebak salah.

Akibatnya opsi asli dan kunci huruf hilang dari pratinjau.

## Perubahan

Di `WordQuestionImportService.php`:

- `looksLikeTrueFalsePrompt()` kini hanya cocok dengan arah Benar/Salah yang
  nyata: `benar/salah`, `benar atau salah`, `nyatakan`, `pernyataan berikut
  benar/salah`, `pernyataan:`, atau `apakah pernyataan`.
- `looksLikeSingleChoicePrompt()` mengenali arah `pernyataan yang paling
  tepat`, `pernyataan tersebut kurang tepat karena`, `yang paling tepat
  adalah`, `alasan yang tepat`, dan `manakah jawaban yang tepat`.
- `looksLikeMultipleChoicePrompt()` mengenali arah `pilih dua`, `beberapa
  jawaban yang benar`, dan sejenisnya.
- `detectQuestionCues()` membandingkan arah kalimat, bentuk opsi, dan kunci.
  Kunci huruf dengan opsi minimal dua mengalahkan pemicu Benar/Salah, sehingga
  `Kunci: B` tetap menjadi opsi B, bukan `BENAR`.
- Jalur tanpa opsi memakai `looksLikeTrueFalsePrompt()` agar kata
  `pernyataan` saja tidak lagi cukup untuk mengubah soal menjadi Benar/Salah.

Di `QuestionImportService.php`:

- `detectQuestionType()` memakai tiga pemeriksa arah yang sama.
- Kunci huruf dengan minimal dua opsi dikunci sebagai pilihan ganda sebelum
  aturan Benar/Salah diterapkan.
- Urutan penilaian tetap: menjodohkan, Benar/Salah, pilihan ganda kompleks,
  pilihan ganda, isian singkat, esai.

Tidak ada perubahan UI, route, database, CSS, JS, atau cache-buster.

## Alasan keputusan

- Kata `Pernyataan` adalah kata umum. Yang menentukan tipe adalah arah kalimat
  dan bentuk jawaban, bukan satu kata lepas.
- Huruf `B` punya dua makna: kunci opsi B dan singkatan Benar. Bila ada opsi
  A-E, maknanya harus opsi B.
- Pemeriksa arah dipakai di dua service agar Word dan Excel konsisten.
- Aturan lama untuk opsi bertulis `Benar` dan `Salah` tetap dipertahankan.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` pada dua service dan dua tes | PASS |
| Tes targeted 6 kasus | PASS, `OK (6 tests, 58 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (324 tests, 1873 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Reproduksi tiga soal pengguna | 3 baris `single_choice`, lima opsi, kunci B |

## Verifikasi produksi

- Deploy via FTP dua berkas: `app/Services/WordQuestionImportService.php` dan
  `app/Services/QuestionImportService.php`.
- Hash SHA-256 lokal = produksi:
  - Word: `E5C353010CD7EB856871D7827E55E1AF94A19B9BB11D3C7700A16D41C5F6E7AA`
  - Excel: `751B792FA1EE2894EC9EB258069B424C796076CE4F2F22F7347FE60160C2935E`
- Chrome headless produksi pada `2026-11-30T09:46:41 WIB` → `ALL_PASS=true`,
  13 pemeriksaan:
  - login admin berhasil dan formulir `/admin/questions/import` memuat CSRF
    serta input berkas;
  - `SOAL PJOK ARAH.docx` menghasilkan `3 dari 3 baris lolos pemeriksaan`,
    ketiganya bertipe `Pilgan`, opsi A-E, kunci B, tanpa Baris Error;
  - `SOAL PJOK ARAH.xlsx` menghasilkan `4 dari 4 baris lolos pemeriksaan`
    dengan urutan tipe `Pilgan, Pilgan, Kompleks, Benar/Salah`;
  - smoke berhenti di pratinjau, tidak menekan tombol simpan;
  - tanpa error console yang relevan dan tanpa respons 4xx/5xx;
  - `/health` `200`, `status ok`, PHP `8.3`.
- Peringatan `ViewTransition opt-in disabled` dari navigasi otomatis CDP sudah
  dikenal sejak Fix 74 dan tidak dihitung sebagai error aplikasi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tidak ada perubahan tata letak atau area sentuh | PASS, perubahan hanya di parser |
| R-17, tidak ada angka hiasan | PASS, angka berasal dari hitungan baris nyata |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS |
| R-24, tidak ada tautan baru | PASS |
| R-25, kontras tidak berubah | PASS |
| R-26, semua kontrol punya perilaku nyata | PASS, alur unggah dan pratinjau lama tetap berfungsi |
| R-27, empty state tidak berubah | PASS |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus tidak berubah | PASS |
| R-33, tidak ada patch skrip eksternal | PASS, perubahan langsung di kedua service |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan alur diuji | PASS, 13 pemeriksaan Chrome headless pada produksi |
| R-36, tidak ada klaim performa atau keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, tidak ada keputusan visual baru |
| R-38, konten memakai data nyata | PASS, contoh diambil dari tiga soal pengguna dan pratinjau produksi |
| R-39, tidak ada markup kontrol baru | PASS |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna tidak berubah | PASS |
| R-04, tidak ada ikon baru | PASS |
| R-05/R-14/R-20/R-29/R-31, komposisi dan identitas sesuai isi | PASS |
| R-06/R-08/R-09/R-10/R-11/R-13/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS, tiga pemeriksa arah ditambahkan karena satu kata punya dua makna |
| R-15/R-16, bahasa spesifik | PASS, pesan dan label lama dipertahankan |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, kedua hash cocok |

**Delivery Gate: PASS.**
