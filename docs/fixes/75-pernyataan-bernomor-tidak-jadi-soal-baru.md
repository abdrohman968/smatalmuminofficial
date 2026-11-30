# Fix 75 - Pernyataan bernomor tidak dipecah jadi soal baru

## Masalah

Saat mengimport Word, naskah seperti ini terbaca sebagai beberapa soal:

```text
Perhatikan Pernyataan berikut!
1) Basket memiliki organisasi internasional FIBA; 2) Bola voli memiliki organisasi internasional FIVB; 3) Organisasi bola basket Indonesia adalah PERBASI; 4) Organisasi bola voli Indonesia adalah PBVSI; 5) William G. Morgan adalah pencipta bola basket.
Pernyataan yang benar adalah...
A. 1, 2, dan 3
B. 1, 2, dan 4
C. 1, 2, 3, dan 4
D. 2, 3, 4, dan 5
E. 1, 3, 4, dan 5
Kunci: C
```

`matchQuestionStart()` mengenali `1)`, `2)`, dan seterusnya sebagai awal soal. Akibatnya butir pernyataan dipecah menjadi soal baru, sementara batang soal aslinya kehilangan isi.

## Perubahan

- `WordQuestionImportService::groupQuestions()` kini mengenali kalimat pembuka daftar pernyataan.
- Kalimat seperti `Perhatikan Pernyataan berikut!`, `Cermatilah data di bawah ini`, dan `Simak pernyataan berikut` mengaktifkan mode pernyataan.
- Selama mode pernyataan aktif, baris bernomor `1)`, `2)`, dan seterusnya disimpan ke batang soal yang sedang berjalan, bukan menjadi soal baru.
- Mode pernyataan berakhir ketika parser menemukan opsi `A.` sampai `H.`, penanda tipe, kunci, atau pembahasan. Dengan begitu nomor soal setelah opsi tetap dikenali normal.
- Pengenal pembuka juga membuang awalan nomor seperti `1.` atau `Nomor 2`, sehingga kalimat pembuka tetap dikenali bila ikut bernomor.
- Tidak ada perubahan tampilan, CSS, layout, route, atau cache-buster aset.

## Alasan keputusan

- Kalimat pembuka adalah konteks lokal, bukan penanda tipe. Parser hanya mengubah cara mengelompokkan blok, bukan cara menyimpan atau menilai soal.
- Mengakhiri mode pada opsi menjaga nomor soal berikutnya tetap terbaca. Ini mencegah perbaikan pada satu soal merusak soal setelahnya.
- Deteksi memakai pola kata yang memang dipakai guru pada naskah pernyataan, bukan daftar hitam kata per kata, sehingga variasi `pernyataan`, `data`, `grafik`, `tabel`, `bacaan`, dan `gambar` ikut terbaca.
- Tidak ada aturan baru untuk opsi dan kunci. Keduanya sudah memakai parser existing.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` parser dan tes | PASS |
| `php vendor/bin/phpunit --filter WordQuestionImportServiceTest` | PASS, `OK (20 tests, 164 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (315 tests, 1798 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Naskah persis dari laporan | PASS, satu soal dengan kelima opsi dan kunci C |
| Soal sebelum dan sesudah pernyataan | PASS, tetap dua soal terpisah |
| Variasi tanpa kalimat `Pernyataan yang benar adalah` | PASS, mode berakhir pada opsi pertama |

## Verifikasi produksi

- Deploy via FTP hanya satu berkas aplikasi, `app/Services/WordQuestionImportService.php`.
- Hash SHA-256 lokal = produksi:
  `4085BDD8578E7A7B7AD0D139F8F4FAE9D6CFD7E7739BBCEF97DC84859890DC33`.
- Smoke produksi pada `2026-11-30T07:23:04+07:00` → `ALL_PASS=true`:
  - login admin, buka formulir import, unggah `.docx` berisi naskah dari laporan;
  - pratinjau `Total Baris Terbaca 3`, `Baris Valid 3`, `Baris Bermasalah 0`;
  - tiga baris soal bernomor urut `1,2,3`;
  - baris kedua memuat pembuka, kelima butir pernyataan, pertanyaan, opsi `A` sampai `E`, dan `Kunci: C`;
  - `5 opsi terisi` tampil pada baris kedua;
  - soal pertama dan ketiga tetap terpisah;
  - `Lihat/Edit Soal` tetap tersedia di halaman utama Bank Soal;
  - `/health` `200` dengan `"status":"ok"` dan `"php_version":"8.3"`;
  - `verify71.php` tetap `404`.
- Tidak ada `.env`, dump SQL, arsip berisi data, log, upload, proctor, atau skrip diagnostik yang dikirim ke produksi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tanpa overflow 390 px | PASS, tidak ada perubahan markup atau CSS |
| R-17, tidak ada angka hiasan | PASS, angka pada pratinjau berasal dari hasil import nyata |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS, tidak ada aset dibuat |
| R-24, tautan menuju halaman nyata | PASS, route import existing tidak berubah |
| R-25, kontras minimal AA | PASS, tidak ada teks atau warna baru |
| R-26, semua kontrol punya perilaku nyata | PASS, formulir import existing tetap berfungsi |
| R-27, empty state tersedia | PASS, pratinjau existing memuat kondisi tanpa baris valid |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus terlihat | PASS, tidak ada kontrol baru |
| R-33, tidak ada patch oleh skrip eksternal | PASS, perubahan langsung di source |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan alur diuji | PASS, login, unggah `.docx`, pratinjau, dan halaman Bank Soal dikunjungi di produksi |
| R-36, tidak ada klaim performa/keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, tidak ada keputusan visual baru |
| R-38, konten memakai data nyata | PASS, naskah uji berasal dari laporan pengguna |
| R-39, semantik, nama aksesibel, hover/focus | PASS, tidak ada markup baru |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan punya alasan hierarki | PASS, tidak ada gaya baru |
| R-04, ikon relevan | PASS, tidak ada ikon baru |
| R-05/R-14/R-20/R-29/R-31, komposisi sesuai isi | PASS, tampilan tidak berubah |
| R-06/R-08/R-09/R-10/R-11/R-13/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS |
| R-15/R-16, CTA dan bahasa spesifik | PASS, tombol import existing tidak diubah |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, hash cocok |

**Delivery Gate: PASS.**
