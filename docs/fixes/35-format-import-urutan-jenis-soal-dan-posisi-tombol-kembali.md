# Fix 35: Format import mudah diisi, urutan jenis soal, dan posisi tombol kembali

**Tanggal:** 28 November 2026
**Ruang lingkup:** Halaman Import Bank Soal, template Excel dan Word, urutan tabel bank soal, CSS, dan tes.
**Status:** Selesai. Tidak ada migrasi database dan tidak ada route baru.
**Cache-buster:** CSS dan JS `20261127l` pada layout admin dan siswa.

## Design Read

Halaman tetap memakai ritme admin hijau: ENERGY 1 / RHYTHM 1 / MOTION 1. Judul tetap menjadi fokus kiri, tautan kembali dipindah ke kanan atas sejajar dengan judul besar. Format pengisian disajikan sebagai tabel yang bisa dipindai cepat, bukan paragraf panjang.

## Temuan

- Panduan Excel berupa daftar bernomor panjang sehingga guru harus membaca semua baris untuk menemukan format tiap tipe soal.
- Panduan Word belum menyebut secara singkat cara menulis kunci PG kompleks, Benar/Salah, dan esai.
- Tabel Bank Soal mengurutkan `id DESC`, sehingga hasil import tampil terbalik dan tidak dikelompokkan menurut jenis soal.
- Tautan `Kembali ke Bank Soal` berada di atas judul dan memakan satu baris penuh sebelum judul muncul.

## Perbaikan

### Format yang mudah diisi guru

- `app/Views/admin/questions/import.php`: kartu samping kini bernama `Format cepat` dan memuat lima baris ringkas untuk Excel, Word, PG, Benar/Salah, dan esai.
- Lembar `Petunjuk` pada template Excel diubah menjadi tiga kolom: `TIPE SOAL`, `YANG DIISI`, dan `CONTOH KUNCI`. Baris hasil import tetap berada di lembar `Template Bank Soal`, daftar kode mapel aktif tetap di lembar `Daftar Mapel`.
- Template Word mendapat tiga baris petunjuk singkat sebelum contoh: format dasar, kunci PG kompleks dan Benar/Salah, serta cara menulis esai.

### Urutan jenis soal

- `app/Support/QuestionTypes.php` mendapat `SORT_ORDER`:
  1. Pilihan Ganda dan Pilihan Ganda Kompleks,
  2. Benar/Salah,
  3. Menjodohkan,
  4. Isian Singkat,
  5. Esai/Uraian.
- `app/Repositories/QuestionRepository.php` memakai urutan tersebut pada `paginate()` dan `exportRows()`. Dalam satu jenis, soal diurutkan `id ASC` supaya urutan berkas tetap terasa.
- Contoh dari permintaan: jika yang diimpor PG, Benar/Salah, dan Esai, tabel menampilkan PG dulu, lalu Benar/Salah, lalu Esai, meskipun di berkas aslinya Esai ditulis lebih dulu.
- Parser import tidak diubah. Berkas lama tetap dibaca seperti sebelumnya.

### Posisi tombol kembali

- Struktur `page-head` dipecah: `.page-title` berisi judul dan deskripsi, `.page-actions` berisi tautan kembali di sisi kanan.
- CSS scoped menjaga tautan sejajar dengan garis tengah `h1` di desktop dan tetap menempel ke kanan saat turun ke baris kedua di layar 390 px.

## Alasan keputusan (R-31)

- Tabel dengan kolom `YANG DIISI` dan `CONTOH KUNCI` lebih cepat dipindai daripada daftar bernomor, jadi guru tidak perlu membaca seluruh petunjuk.
- Urutan jenis memakai satu konstanta agar daftar bank soal dan ekspor tidak bisa berbeda arah.
- `id ASC` dipakai di dalam kelompok jenis supaya urutan relatif di berkas tetap terlihat.
- Tautan kembali dipindah, bukan dihapus, karena tetap berguna sebagai jalan pintas.
- Tidak ada animasi atau bayangan baru karena ini adalah alat admin dengan MOTION 1.

## Verifikasi

- `php -l` lolos untuk `QuestionTypes.php`, `QuestionRepository.php`, `import.php`, kedua service, dan seluruh tes yang diubah.
- `php vendor/bin/phpunit --filter 'QuestionRepositoryTest|QuestionWebRoutesTest|QuestionImportServiceTest|WordQuestionImportServiceTest'` → **OK (25 tests, 152 assertions)**.
- `php vendor/bin/phpunit` → **OK (206 tests, 1237 assertions)**.
- Tes baru membuat soal dengan urutan Esai, PG, Benar/Salah, lalu memastikan `paginate()` dan `exportRows()` sama-sama mengembalikan PG, Benar/Salah, Esai.
- Tes halaman import memastikan tautan kembali berada setelah `h1` dan berada di dalam `.page-actions`.
- Tes template memastikan lembar `Petunjuk` memuat tabel format dan dokumen Word memuat petunjuk `Format cepat`.

### Click-through Chrome

Aplikasi dijalankan dengan `php -S 127.0.0.1:8099 -t public public/router.php`, lalu dibuka di Chrome headless 1440x900 dan 390x844.

| Tindakan | Hasil |
| --- | --- |
| Login admin dan buka halaman import | Berhasil |
| Ukur posisi tautan di desktop | Tengah tautan `115`, tengah `h1` `114`, tepi kanan `1392` |
| Ukur posisi tautan di 390 px | Tepi kanan tautan `378`, sama dengan tepi kanan konten, tanpa overflow |
| Cek cache-buster | `/assets/css/app.css?v=20261127l` |
| Klik tombol pilih file | Klik sampai ke input file |
| Kirim formulir kosong | `checkValidity()` false, submit tertahan |
| Buka kedua template | 200, magic `PK`, tipe berkas xlsx dan docx benar |

Console hanya mencatat 404 branding lama dan peringatan ViewTransition dari layout global, bukan dari halaman import.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: seluruh teks baru bebas tanda pisah em.
- R-03 PASS: 390 x 844 tanpa overflow horizontal, tombol tetap 44 px.
- R-17, R-18, R-23, R-24, R-25, R-26, R-27, R-28, R-36, R-38, R-40 PASS: tidak ada statistik, testimoni, aset baru, tautan kosong, warna baru, perubahan alur, FAQ, klaim buatan, konten rekaan, atau skrip pihak ketiga. Kedua template masih menghasilkan berkas nyata.
- R-32 PASS: kontrol tetap memakai `label`, `select`, `input`, `button`, dan `a href` bawaan. Cincin fokus area unggah tidak diubah.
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
- Fokus PASS: judul tetap fokus kiri, tautan kembali menjadi aksi sekunder kanan.
- Ruang PASS: tabel format memberi ritme scan, bukan ruang kosong.
- Aksen PASS: hijau brand hanya dipakai pada ikon dan tombol utama yang sudah ada.
- Motif PASS: kartu `settings-card` dan radius tetap mengikuti sistem.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 sampai C-5 PASS: setiap keputusan beralasan, semua kontrol bekerja, tidak ada seksi pengisi, keadaan kosong dan error tetap ada di pratinjau, dan tidak ada angka rekaan selain hasil pengukuran Chrome dan tes.
- R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31 PASS: tiga langkah tetap menggambarkan alur nyata, radius mengikuti sistem, CTA spesifik, tidak ada buzzword, identitas hijau dipertahankan, palet tidak bertambah, tidak ada tiruan produk, dan alasan perubahan ditulis.
