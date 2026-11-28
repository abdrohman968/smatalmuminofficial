# Fix 33: Jarak tautan kembali pada Import Bank Soal

**Tanggal:** 28 November 2026
**Ruang lingkup:** Halaman Import Bank Soal, CSS scoped, tes regresi, dan cache-buster.
**Status:** Selesai. Tidak ada perubahan controller, route, service, atau database.
**Cache-buster:** CSS dan JS `20261127k` pada layout admin dan siswa.

## Design Read

Tautan kembali tetap berada di atas judul. Ritme admin dipertahankan: ENERGY 1 / RHYTHM 1 / MOTION 1. Jarak dinaikkan dari 7 px ke 14 px supaya teks tidak menempel pada `Import Bank Soal`.

## Temuan

Tautan `Kembali ke Bank Soal` memakai aturan `.back-link` global dengan `margin-bottom: 7px`. Pada halaman Import Bank Soal, jarak itu terlalu sempit sehingga tautan terasa menyatu dengan judul.

## Perbaikan

- `app/Views/admin/questions/import.php`: tautan kembali mendapat kelas `import-back-link`.
- `public/assets/css/app.css`: aturan `.import-back-link` ditaruh di blok "Halaman import". Tautan dibuat `display: flex` dan `width: fit-content` supaya `margin-bottom: 14px` benar-benar mendorong judul. Aturan `.back-link` global tidak diubah, jadi halaman lain tidak bergeser.
- `app/Views/layouts/admin.php` dan `app/Views/layouts/student.php`: cache-buster naik ke `?v=20261127k`.
- `tests/Integration/QuestionWebRoutesTest.php`: tes halaman import memastikan kelas baru hadir.

## Alasan keputusan (R-31)

- Menambah jarak dipilih daripada memindahkan tautan. Posisi kiri atas sudah mengikuti pola halaman admin lain.
- 14 px adalah dua kali jarak lama, cukup untuk memisahkan tanpa mendorong judul terlalu jauh.
- Aturan dibuat scoped karena hanya halaman ini yang dilaporkan, bukan seluruh aplikasi.

## Verifikasi

- `php -l` lolos untuk `import.php` dan `QuestionWebRoutesTest.php`.
- `php vendor/bin/phpunit --filter QuestionWebRoutesTest` lolos.
- `php vendor/bin/phpunit` → **OK (205 tests, 1220 assertions)**.
- Chrome headless 1440x900 dan 390x844: jarak bawah tautan ke judul 14 px, `scrollWidth` sama dengan `innerWidth`, CSS terlayani sebagai `/assets/css/app.css?v=20261127k`.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02, R-03, R-17, R-18, R-23, R-24, R-25, R-26, R-27, R-28, R-32, R-33, R-34, R-35, R-36, R-37, R-38, R-39, R-40: PASS. Tidak ada teks baru dengan tanda pisah em, overflow, statistik, testimoni, aset baru, tautan kosong, warna baru, perubahan alur, FAQ, theme toggle, klaim buatan, atau skrip pihak ketiga. Kontrol lama tetap memakai `a href` dan fokus bawaan. Click-through Chrome dicatat di bagian verifikasi.

### Block 2, Purpose-Gate

- R-01, R-04, R-06, R-07, R-08, R-09, R-10, R-12, R-13, R-14, R-19, R-22: PASS. Tidak ada gradien, ikon baru, perubahan tipografi, pola, glassmorphism, bayangan, glow, badge, kartu, animasi, atau ilustrasi baru.

### Block 3, Liveliness

- Dials PASS: ENERGY 1 / RHYTHM 1 / MOTION 1 dinyatakan dan tidak diubah.
- Fokus, ruang, aksen, motif, dan Design Read PASS. Jarak memberi ritme, bukan ruang kosong tanpa alasan.

### Block 4, Craftsmanship dan Quality Locks

- C-1 sampai C-5 PASS: keputusan beralasan, tautan tetap bekerja, tidak ada seksi pengisi, keadaan halaman tidak berubah, dan tidak ada angka rekaan selain hasil pengukuran nyata.
- R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31 PASS: tiga langkah tidak diubah, radius mengikuti sistem, CTA tidak generik, tidak ada buzzword, identitas warna dipertahankan, tidak ada palet baru, tidak ada tiruan produk, dan alasan perubahan ditulis.
