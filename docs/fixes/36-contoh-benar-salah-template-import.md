# Fix 36: Contoh Benar/Salah lengkap pada template import

**Tanggal:** 28 November 2026
**Ruang lingkup:** Halaman Import Bank Soal, template Excel, template Word, dan tes.
**Status:** Selesai. Tidak ada migrasi database, route baru, atau perubahan aset CSS/JS.
**Cache-buster:** tetap `20261127l` karena hanya output PHP dan berkas template yang berubah.

## Design Read

Ritme admin hijau tetap ENERGY 1 / RHYTHM 1 / MOTION 1. Tidak ada animasi, bayangan, warna, atau komponen baru. Perubahan hanya menambah contoh yang bisa langsung disalin guru.

## Pertanyaan yang dijawab

Sebelumnya template hanya memuat satu contoh Benar/Salah dengan kunci `SALAH`. Sekarang tersedia dua contoh, yaitu `SALAH` dan `BENAR`, baik di Excel maupun di Word.

### Format Excel

Satu baris untuk satu soal. Isi `tipe_soal` dengan `true_false` dan `kunci_jawaban` dengan `BENAR` atau `SALAH`. Kolom opsi boleh dikosongkan karena aplikasi membuat opsi Benar dan Salah otomatis.

| teks_soal | tipe_soal | kunci_jawaban |
| --- | --- | --- |
| Shalat Subuh terdiri dari empat rakaat. | true_false | SALAH |
| Air mendidih pada suhu 100 derajat Celsius pada tekanan 1 atm. | true_false | BENAR |

Nilai lain yang tetap diterima untuk kunci: `TRUE`, `FALSE`, `B`, `S`, `1`, `0`, `T`, dan `F`. Template memakai `BENAR` dan `SALAH` supaya guru tidak perlu menghafal alias.

### Format Word

Tulis nomor soal, lalu dua opsi `A. Benar` dan `B. Salah`. Kunci boleh ditulis langsung di dalam blok soal atau dikumpulkan di bagian `Kunci jawaban`.

Contoh kunci langsung:

```text
4. Air mendidih pada suhu 100 derajat Celsius pada tekanan 1 atm.
A. Benar
B. Salah
Kunci: BENAR
```

Contoh kunci dikumpulkan:

```text
3. Shalat Subuh terdiri dari empat rakaat.
A. Benar
B. Salah

Kunci jawaban
3. SALAH
```

Keduanya menghasilkan tipe `true_false` dengan dua opsi siap pakai.

## Perbaikan

- `app/Views/admin/questions/import.php`: butir `Benar/Salah` pada kartu `Format cepat` kini menyebut opsi `A. Benar`, `B. Salah`, kedua kunci, dan satu contoh pendek.
- `app/Services/QuestionImportService.php`:
  - menambah baris contoh `true_false` kedua dengan kunci `BENAR`;
  - mengubah baris tabel petunjuk menjadi `BENAR atau SALAH`;
  - menambah baris contoh ringkas di lembar `Petunjuk`.
- `app/Services/WordQuestionImportService.php`:
  - memisahkan petunjuk PG kompleks dan Benar/Salah supaya mudah dipindai;
  - menambah soal contoh nomor `4` dengan kunci inline `BENAR`;
  - mempertahankan contoh nomor `3` dengan kunci di bagian `Kunci jawaban` sehingga dua cara penulisan tetap terlihat.
- Parser tidak diubah. Berkas lama tetap diterima seperti sebelumnya.

## Alasan keputusan (R-31)

- Dua contoh lebih membantu daripada satu contoh karena guru melihat kedua nilai kunci tanpa harus menebak.
- Contoh `BENAR` sengaja ditulis dengan kunci inline, sedangkan contoh `SALAH` tetap memakai bagian `Kunci jawaban`, supaya dua pola penulisan itu terlihat di satu template.
- Kolom opsi Excel tetap boleh kosong supaya guru tidak mengisi pilihan yang sudah disiapkan aplikasi.
- Tidak ada cache-buster baru karena tidak ada CSS atau JavaScript yang berubah.

## Verifikasi

- `php -l` lolos untuk `import.php`, kedua service, dan seluruh tes yang diubah.
- `php vendor/bin/phpunit --filter 'QuestionImportServiceTest|WordQuestionImportServiceTest|QuestionWebRoutesTest'` → **OK (18 tests, 112 assertions)**.
- `php vendor/bin/phpunit` → **OK (206 tests, 1247 assertions)**.
- Tes template Excel memastikan ada dua baris `true_false` dengan kunci berurutan `SALAH`, `BENAR`, dan lembar `Petunjuk` memuat `BENAR atau SALAH` serta baris contoh.
- Tes template Word memastikan dokumen memuat petunjuk `Benar/Salah:` dan `Kunci: BENAR`, lalu preview menghasilkan 4 soal valid dengan dua soal `true_false` ber-kunci `SALAH` dan `BENAR`.

### Click-through Chrome

Aplikasi dijalankan dengan `php -S 127.0.0.1:8099 -t public public/router.php`, lalu dibuka di Chrome headless 1440x900 dan 390x844.

| Tindakan | Hasil |
| --- | --- |
| Login admin dan buka halaman import | Berhasil |
| Baca kartu `Format cepat` | Contoh `Subuh empat rakaat` dengan kunci `SALAH` tampil |
| Buka kedua template | 200, magic `PK`, tipe xlsx dan docx benar |
| Ukur posisi tautan kembali | Desktop tetap sejajar dengan `h1`, 390 px tetap tanpa overflow |
| Cek cache-buster | Tetap `/assets/css/app.css?v=20261127l` |

Console hanya mencatat 404 branding lama dari layout global, bukan dari halaman import. Server uji sudah dimatikan.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: seluruh teks baru bebas tanda pisah em.
- R-03 PASS: 390 x 844 tanpa overflow horizontal dan tombol tetap 44 px.
- R-17, R-18, R-23, R-24, R-25, R-26, R-27, R-28, R-36, R-38, R-40 PASS: tidak ada statistik, testimoni, aset baru, tautan kosong, warna baru, perubahan alur, FAQ, klaim buatan, konten rekaan, atau skrip pihak ketiga. Kedua template masih menghasilkan berkas nyata.
- R-32 PASS: teks baru tetap berada di dalam `li`, `a href`, dan sel tabel yang sudah ada. Tidak ada kontrol buatan.
- R-33 PASS: perubahan langsung ditulis di sumber, tanpa skrip patch.
- R-34 PASS: tidak ada theme toggle baru.
- R-35 PASS: click-through Chrome tercatat di tabel di atas, termasuk desktop, 390 px, validasi, dan kedua template.
- R-37 PASS: arah diambil dari design system yang sudah ada dan dial dinyatakan di awal catatan.
- R-39 PASS: ikon dekoratif tetap `aria-hidden`, input file punya label dan `aria-describedby`, tombol memakai state bawaan, dan Motion 1 dipatuhi.

### Block 2, Purpose-Gate

- R-01, R-07, R-10, R-12, R-13 PASS: tidak ada gradien, pola latar, glassmorphism, bayangan, atau glow baru.
- R-04, R-08 PASS: ikon unggah dan dokumen masih sesuai isi. Tidak ada ikon dekoratif baru.
- R-06 PASS: tipografi memakai font design system yang sudah ada.
- R-09, R-14, R-19, R-22 PASS: tidak ada badge, kartu seragam, animasi, atau ilustrasi generik baru.

### Block 3, Liveliness

- Dials PASS: ENERGY 1 / RHYTHM 1 / MOTION 1 dinyatakan dan tidak dilanggar.
- Fokus PASS: fokus tetap pada kemudahan mengisi soal, bukan pada dekorasi.
- Ruang PASS: tabel petunjuk dan contoh memberi ritme scan tanpa menambah kebisingan visual.
- Aksen PASS: hijau brand hanya dipakai pada elemen yang sudah ada.
- Motif PASS: kartu `settings-card` dan radius tetap mengikuti sistem.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 sampai C-5 PASS: setiap keputusan beralasan, semua kontrol bekerja, tidak ada seksi pengisi, keadaan kosong dan error tetap ada di pratinjau, dan tidak ada angka rekaan selain hasil tes dan pengukuran Chrome.
- R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31 PASS: tiga langkah tetap menggambarkan alur nyata, radius mengikuti sistem, CTA spesifik, tidak ada buzzword, identitas hijau dipertahankan, palet tidak bertambah, tidak ada tiruan produk, dan alasan perubahan ditulis.
