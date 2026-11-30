# Fix 79 - Daftar huruf kecil dalam satu soal Word

## Masalah

Contoh soal berikutnya memakai butir `a)` sampai `e)` untuk daftar pasangan, lalu opsi pilihan ganda `A. a` sampai `E. e` dan kunci `C`:

```text
Perhatikan pasangan organisasi berikut !
a) FIBA - bola voli indonesia
b) FIFA - Bola voli dunia
c) FIVB - Bola voli dunia
d) PBVSI - Bola basket indonesia
e) PERBASI - Sepak bola Indonesia
Pasangan yang tepat adalah...
A. a
B. b
C. c
D. d
E. e
Kunci: C
```

`matchOptionStart()` menerima huruf kecil sebagai opsi, sehingga butir `a)` sampai `e)` ikut terambil sebagai opsi A-E. Opsi huruf besar yang sebenarnya kemudian menimpa atau ikut menggabung, batang soal kehilangan daftar pasangan, dan pertanyaan bisa terserap sebagai lanjutan opsi.

## Perubahan

- `matchSubListItemNumber()` kini mengenali butir huruf kecil `a)` sampai `h)` dan `(a)` sampai `(h)` sebagai urutan 1 sampai 8, di samping butir angka yang sudah ada.
- `detectStatementLists()` memakai urutan huruf itu untuk menandai daftar di dalam soal. Kalimat pembuka seperti `Perhatikan pasangan organisasi berikut !` juga dikenali walaupun ada kata `organisasi` antara `pasangan` dan `berikut`.
- Saat butir daftar diserap ke batang soal, blok diberi penanda internal `_statement_item`.
- `buildRow()` tidak menjalankan `matchOptionStart()` pada blok yang bertanda `_statement_item`. Dengan demikian butir huruf kecil masuk ke batang soal, sementara opsi A-E tetap berasal dari baris `A. a`, `B. b`, dan seterusnya.
- Penanda internal hanya dipakai saat perakitan baris dan tidak ditulis ke database atau tampilan.

## Alasan keputusan

- Huruf kecil di awal baris bisa berupa butir daftar, jadi tidak bisa langsung dianggap opsi.
- Huruf besar di awal baris tetap dipertahankan sebagai opsi karena format Word lama memakainya.
- Penanda internal lebih aman daripada mengubah `matchOptionStart()` secara global, karena fungsi itu dipakai banyak jalur parser.
- Deteksi tetap berbasis urutan dan keberadaan area jawaban, bukan kata pembuka tertentu.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` pada service dan tes | PASS |
| `php vendor/bin/phpunit --filter 'testLowercaseLetterPairListStaysInsideOneQuestion|testOrderedStatementsFollowOptionsAndKeyWithoutKeywordIntro|testNumberedListWithoutKnownIntroIsStillOneQuestion|testNumberedStatementsStayInsideOneQuestion'` | PASS, `OK (4 tests, 52 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (322 tests, 1852 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Reproduksi lokal dengan contoh pengguna | 1 grup, 12 item, batang soal berisi kelima pasangan dan pertanyaan |

## Verifikasi produksi

- Deploy via FTP satu berkas: `app/Services/WordQuestionImportService.php`.
- Hash SHA-256 lokal = produksi: `F684D4AD451514BD1EB13387E90896CFAE255D4422691AAFCE4EA305264DF371`.
- Chrome headless produksi pada `2026-11-30T09:04:37 WIB` → `ALL_PASS=true`, 15 pemeriksaan:
  - login admin berhasil dan formulir `/admin/questions/import` memuat CSRF serta input berkas;
  - berkas `SOAL PJOK PASANGAN HURUF.docx` diunggah dan pratinjau menampilkan `1 dari 1 baris lolos pemeriksaan`;
  - tabel Baris Valid berisi satu baris bertipe `Pilgan`;
  - kelima butir `a)` sampai `e)` dan kalimat `Pasangan yang tepat adalah` tampil di batang soal;
  - opsi hanya lima entri dengan kunci A, B, C, D, E, sehingga butir huruf kecil tidak ikut menjadi opsi;
  - kunci C tampil di pratinjau;
  - tidak ada peringatan `Tidak ada kunci jawaban` dan tidak ada Baris Error;
  - smoke berhenti di pratinjau, tidak menekan tombol simpan, sehingga tidak ada soal produksi yang ditambahkan atau diubah;
  - tanpa error console yang relevan dan tanpa respons 4xx/5xx;
  - `/health` `200`, `status ok`, PHP `8.3`.
- Peringatan `ViewTransition opt-in disabled` dari navigasi otomatis CDP sudah dikenal sejak Fix 74 dan tidak dihitung sebagai error aplikasi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tidak ada perubahan tata letak atau area sentuh | PASS, perubahan hanya di parser |
| R-17, tidak ada angka hiasan | PASS, angka berasal dari hitungan baris dan urutan butir nyata |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS |
| R-24, tidak ada tautan baru | PASS |
| R-25, kontras tidak berubah | PASS |
| R-26, semua kontrol punya perilaku nyata | PASS, tombol pratinjau dan simpan lama tetap berfungsi |
| R-27, empty state tidak berubah | PASS |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus tidak berubah | PASS |
| R-33, tidak ada patch skrip eksternal | PASS, perubahan langsung di service |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan alur diuji | PASS, 15 pemeriksaan Chrome headless pada produksi sampai pratinjau |
| R-36, tidak ada klaim performa atau keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, tidak ada keputusan visual baru |
| R-38, konten memakai data nyata | PASS, contoh diambil dari soal pengguna dan pratinjau produksi |
| R-39, tidak ada markup kontrol baru | PASS |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna tidak berubah | PASS |
| R-04, tidak ada ikon baru | PASS |
| R-05/R-14/R-20/R-29/R-31, komposisi dan identitas sesuai isi | PASS |
| R-06/R-08/R-09/R-10/R-11/R-13/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS, penanda internal ditambahkan karena huruf kecil punya dua makna |
| R-15/R-16, bahasa spesifik | PASS, pesan dan label lama dipertahankan |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, hash cocok |

**Delivery Gate: PASS.**
