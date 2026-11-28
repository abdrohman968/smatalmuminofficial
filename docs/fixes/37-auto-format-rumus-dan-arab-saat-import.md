# Fix 37: Rumus MTK, IPA, dan teks Arab terbaca otomatis saat import

**Tanggal:** 28 November 2026
**Ruang lingkup:** `MathText`, `HtmlSanitizer`, import Excel, pembaca Word, penilaian esai otomatis, CSS, dan tes.
**Status:** Selesai. Tidak ada migrasi database dan tidak ada route baru.
**Cache-buster:** CSS dan JS `20261127m` pada layout admin dan siswa.

## Design Read

ENERGY 1 / RHYTHM 1 / MOTION 1. Tidak ada teks petunjuk baru di halaman import atau template. Perubahan bekerja di lapisan penyimpanan dan rendering sehingga guru tidak perlu mengisi format khusus.

## Permintaan

Sebelumnya rumus dan teks Arab hanya terbaca baik jika guru sudah mengetik simbol Unicode atau mengatur arah tulis di Word. Informasi tidak ingin dicantumkan sebagai petunjuk. Sistem yang harus membaca otomatis.

## Perbaikan

### Konversi rumus teks

File baru `app/Services/MathText.php` mengubah notasi yang diketik sebagai teks biasa menjadi HTML aman dengan kelas rumus yang sudah ada:

- `1/2` dan `\frac{1}{2}` menjadi pecahan.
- `x^2`, `10^-3`, dan `^{...}` menjadi pangkat.
- `x_2` dan `_{...}` menjadi indeks.
- `√x`, `√(x + 1)`, dan `\sqrt[n]{x}` menjadi akar.
- `\sum_{i=1}^{n}`, `\int_a^b`, dan `\prod` menjadi operator dengan batas.
- `H2O`, `CO2`, dan `H2SO4` menjadi rumus kimia dengan indeks.
- `\pi`, `\alpha`, `\Delta`, `\infty`, `\leq`, `\geq`, `\neq`, `\approx`, `\to`, dan simbol sejenis menjadi Unicode.

Konversi memakai allowlist yang sama dengan sanitizer. Tag berbahaya tetap dibuang atau diescape, bukan dijalankan.

Setiap elemen rumus juga menyimpan `data-plain`, misalnya `1/2` untuk pecahan dan `x^2` untuk pangkat. Atribut ini dibatasi 200 karakter dan hanya dipertahankan bila tidak mengandung kontrol karakter.

### Padanan teks untuk penilaian

`GradingService::normalizeText()` membaca `data-plain` sebelum membuang tag. Kunci isian singkat dan pasangan menjodohkan yang berubah menjadi HTML tetap cocok dengan jawaban siswa yang diketik sebagai teks, misalnya `1/2`, `x^2`, atau `H2O`. Tanpa langkah ini, `strip_tags()` mengubah pecahan menjadi `12` dan pangkat menjadi `x2`.

### Arah tulis Arab

- `HtmlSanitizer::fromPlainText()` mendeteksi karakter Arab dan menambah `dir="auto"` pada paragraf. Browser menentukan arah campuran Arab, angka, dan Latin secara otomatis.
- `DocxReader` juga mendeteksi Arab pada paragraf Word yang tidak punya `<w:bidi/>`, lalu memberi `dir="rtl"`.
- CSS menambah selector `[dir="auto"]` di samping `[dir="rtl"]` untuk font Arab yang sudah ada.
- `dir="auto"` termasuk atribut yang diizinkan `HtmlSanitizer`, jadi aman saat disimpan ulang.

### Jalur import

- `QuestionImportService::commit()` sekarang memanggil `HtmlSanitizer::toHtml()` untuk teks dari spreadsheet. Teks polos mendapat konversi otomatis, sedangkan HTML yang sudah ada tetap dibersihkan.
- Word tetap memakai `OmmlToHtml` untuk Equation bawaan Word. Tidak ada perubahan pada parser kunci atau tipe soal.

Tidak ada perubahan pada `import.php`, template Excel, atau template Word. Sesuai permintaan, tidak ada petunjuk baru yang ditampilkan.

## Alasan keputusan (R-31)

- Konversi di lapisan sanitizer membuat manual form dan import Excel mendapat perlakuan yang sama.
- `dir="auto"` lebih aman daripada memaksa `rtl` untuk teks Arab yang bercampur angka atau Latin.
- Word tetap memakai `dir="rtl"` bila paragraf memang ber-RTL karena itu informasi eksplisit dari dokumen.
- Kelas `m-*` sudah ada, sehingga tidak perlu JavaScript atau pustaka matematika baru.
- Tidak ada perubahan format berkas, jadi guru tetap menggunakan template yang sudah ada.

## Verifikasi

- `php -l` lolos untuk `MathText.php`, `HtmlSanitizer.php`, `GradingService.php`, `QuestionImportService.php`, `DocxReader.php`, dan seluruh tes yang diubah.
- `php vendor/bin/phpunit --filter 'HtmlSanitizerTest|GradingNewTypesTest|QuestionImportServiceTest|WordQuestionImportServiceTest|QuestionWebRoutesTest'` → **OK (28 tests, 171 assertions)**.
- `php vendor/bin/phpunit` → **OK (210 tests, 1268 assertions)**.
- Tes `HtmlSanitizerTest` memastikan `1/2`, `x^2`, `H2O`, dan Arab dikonversi otomatis, `data-plain` tersimpan, dan `<script>` tetap diescape.
- Tes `GradingNewTypesTest` memastikan normalisasi jawaban memakai padanan teks rumus, bukan hasil `strip_tags()`.
- Tes `QuestionImportServiceTest` mengimpor satu baris Excel berisi pecahan, pangkat, rumus kimia, dan Arab, lalu memastikan hasil simpananya mengandung `m-frac`, `<sup>`, `<sub>`, dan `dir="auto"`.
- Tes `WordQuestionImportServiceTest` memastikan paragraf Arab tanpa `<w:bidi/>` tetap mendapat `dir="rtl"`.

### Click-through Chrome

Aplikasi dijalankan dengan `php -S 127.0.0.1:8099 -t public public/router.php`, lalu dibuka di Chrome headless 1440x900 dan 390x844.

| Tindakan | Hasil |
| --- | --- |
| Login admin dan buka halaman import | Berhasil |
| Cek cache-buster | `/assets/css/app.css?v=20261127m` |
| Buka kedua template | 200, magic `PK` |
| Ukur posisi tautan kembali | Desktop sejajar dengan `h1`, 390 px tanpa overflow |
| Cek halaman Bank Soal | Tampil tanpa error JS baru |

Console hanya mencatat 404 branding lama dari layout global, bukan dari halaman import. Server uji sudah dimatikan.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: seluruh teks baru bebas tanda pisah em.
- R-03 PASS: 390 x 844 tanpa overflow horizontal dan tombol tetap 44 px.
- R-17, R-18, R-23, R-24, R-25, R-26, R-27, R-28, R-36, R-38, R-40 PASS: tidak ada statistik, testimoni, aset baru, tautan kosong, warna baru, perubahan alur, FAQ, klaim buatan, konten rekaan, atau skrip pihak ketiga. Tidak ada pustaka matematika baru.
- R-32 PASS: tidak ada kontrol baru. Konversi hanya menghasilkan tag, kelas, dan atribut yang sudah diizinkan sanitizer, termasuk `data-plain` yang divalidasi.
- R-33 PASS: perubahan langsung ditulis di sumber, tanpa skrip patch.
- R-34 PASS: tidak ada theme toggle baru.
- R-35 PASS: click-through Chrome tercatat di tabel di atas.
- R-37 PASS: arah diambil dari design system yang sudah ada dan dial dinyatakan di awal catatan.
- R-39 PASS: atribut `dir` dibatasi nilai `rtl`, `ltr`, dan `auto`. Konten berbahaya tetap diescape atau dibuang. Motion 1 dipatuhi.

### Block 2, Purpose-Gate

- R-01, R-07, R-10, R-12, R-13 PASS: tidak ada gradien, pola latar, glassmorphism, bayangan, atau glow baru.
- R-04, R-08 PASS: tidak ada ikon dekoratif baru.
- R-06 PASS: tipografi memakai font design system yang sudah ada.
- R-09, R-14, R-19, R-22 PASS: tidak ada badge, kartu seragam, animasi, atau ilustrasi generik baru.

### Block 3, Liveliness

- Dials PASS: ENERGY 1 / RHYTHM 1 / MOTION 1 dinyatakan dan tidak dilanggar.
- Fokus PASS: fokus tetap pada keakuratan naskah soal, bukan pada dekorasi.
- Ruang PASS: tidak ada ruang atau seksi baru di halaman mana pun.
- Aksen PASS: palet tidak bertambah.
- Motif PASS: kartu dan radius tetap mengikuti sistem.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 sampai C-5 PASS: setiap keputusan beralasan, konversi bekerja, tidak ada seksi pengisi, keadaan kosong dan error tetap ada, dan angka dalam catatan berasal dari tes serta probe.
- R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31 PASS: tiga langkah impor tidak berubah, radius mengikuti sistem, CTA spesifik, tidak ada buzzword, identitas hijau dipertahankan, palet tidak bertambah, tidak ada tiruan produk, dan alasan perubahan ditulis.
