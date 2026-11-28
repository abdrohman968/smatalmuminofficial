# Fix 40: Ukuran Font Header Tabel Sub Folder

**Tanggal:** 28 November 2026
**Ruang lingkup:** header tabel sub folder Bank Soal per kelas.
**Status:** Selesai. Tidak ada migrasi database dan tidak ada route lama yang dihapus.
**Cache-buster:** `20261127o` pada saat perbaikan ini, lalu `20261127p` pada Fix 41.

## Design Read

ENERGY 1 / RHYTHM 1 / MOTION 1. Perubahan hanya mengembalikan ukuran header ke skala dasar design system, tanpa menambah warna, ikon, atau elemen baru.

## Permintaan

Naikkan ukuran font header tabel.

## Perubahan

- `public/assets/css/app.css`: header `.class-folder-table` memakai `font-size: 12px` lewat selector `table.data-table.class-folder-table thead th`. Sebelumnya aturan adaptif global membuat header ini berukuran 10 px.
- `app/Views/layouts/admin.php` dan `app/Views/layouts/student.php`: cache-buster CSS dan JS naik ke `20261127o`.

Perubahan ini dibatasi pada tabel sub folder Bank Soal. Tabel admin lain yang lebih padat tidak ikut berubah.

Catatan: Fix 41 memperluas aturan ini ke semua menu dan menghapus selector scoped tersebut. Ringkasan di atas tetap menjadi catatan riwayat.

## Alasan keputusan (R-31)

- 12 px adalah ukuran header pada aturan dasar tabel, jadi ini pemulihan skala, bukan gaya baru.
- Cakupan dibatasi pada `.class-folder-table` supaya tabel dengan banyak kolom tidak bertambah lebar dan tetap tidak perlu scroll horizontal tambahan.
- Karena blok tipografi adaptif ditulis belakangan, selector memakai `table.data-table.class-folder-table` agar menang di cascade tanpa `!important`.

## Verifikasi

- `php -l` lolos untuk kedua layout admin dan siswa.
- `php vendor/bin/phpunit` → **OK (219 tests, 1297 assertions)**.
- Probe Chrome 1440x900: `getComputedStyle()` pada `thead th` menghasilkan `12px`, `font-weight: 600`, `overflow = 0`, dan tautan aset `/assets/css/app.css?v=20261127o`.
- Probe narrow 512 px, batas minimum Chrome headless: `font-size: 12px`, `overflow = -15` dari scrollbar, tanpa overflow horizontal, dan cache-buster sama.
- Klik tautan folder `class_id=3` masih membuka daftar soal kelas dengan judul mapel dan kelas tampil.
- Pemeriksaan sumber: tidak ada `20261127n` yang tersisa di kedua layout.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: teks baru di CSS, catatan, dan dokumen ini bebas tanda pisah em.
- R-03 PASS: probe 1440 px memberi `overflow = 0`; probe narrow memberi `overflow = -15`, berarti tidak ada overflow horizontal. CSS responsif lain tidak diubah.
- R-17 PASS: angka 12 px, 10 px, 600, dan hasil tes berasal dari pengukuran Chrome dan PHPUnit.
- R-18 PASS: tidak ada testimoni atau identitas rekaan.
- R-23 PASS: tidak ada aset, logo, avatar, atau navigasi baru.
- R-24 PASS: tidak ada tautan navigasi baru.
- R-25 PASS: warna teks dan latar header tidak diubah, jadi kontras tetap seperti sebelumnya.
- R-26 PASS: tombol dan tautan tidak berubah. Klik folder `class_id=3` masih membuka halaman nyata.
- R-27 PASS: empty state dan error page sudah ada. Tidak ada status memuat baru.
- R-28 PASS: tidak ada FAQ baru.
- R-32 PASS: tidak ada fokus, urutan tab, atau elemen interaktif yang diubah.
- R-33 PASS: perubahan ditulis langsung di sumber CSS dan layout, tanpa skrip patch.
- R-34 PASS: tidak ada theme toggle baru.
- R-35 PASS: aplikasi dijalankan, halaman dibuka, header diukur, dan tautan folder diklik. File probe dihapus serta server dimatikan setelahnya.
- R-36 PASS: tidak ada klaim keamanan atau kinerja buatan.
- R-37 PASS: arah diambil dari design system Bank Soal dan dial dinyatakan di awal catatan.
- R-38 PASS: tidak ada konten rekaan yang dibuat sebagai nyata.
- R-39 PASS: tidak ada kontrol, label, atau atribut baru. Header memakai elemen `th` bawaan dengan `scope="col"`.
- R-40 PASS: tidak ada media baru, skrip pihak ketiga, atau angka kinerja yang tidak diukur.

### Block 2, Purpose-Gate

- R-01 PASS: tidak ada gradien atau glow baru.
- R-04 PASS: tidak ada ikon generik baru.
- R-06 PASS: ukuran font dipilih karena skala dasar tabel, bukan tren tipografi.
- R-07 PASS: tidak ada pola latar baru.
- R-08 PASS: tidak ada panah dekoratif baru.
- R-09 PASS: tidak ada badge baru.
- R-10 PASS: tidak ada glassmorphism baru.
- R-12 PASS: tidak ada bayangan besar baru.
- R-13 PASS: tidak ada glow baru.
- R-14 PASS: tidak ada kartu seragam baru.
- R-19 PASS: tidak ada animasi baru.
- R-22 PASS: tidak ada ilustrasi generik baru.

### Block 3, Liveliness

- Dials PASS: ENERGY 1 / RHYTHM 1 / MOTION 1 dinyatakan dan dipatuhi.
- Fokus PASS: header tetap menjadi penanda kolom, bukan elemen dekoratif.
- Ruang PASS: ukuran 12 px tidak menambah baris atau memaksa scroll pada tabel ini.
- Aksen PASS: palet tidak bertambah.
- Motif PASS: header tetap memakai latar dan ketebalan design system yang sama.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 PASS: alasan pemulihan skala 12 px dan cakupan selector ditulis di atas.
- C-2 PASS: header tidak interaktif, sehingga tidak ada aksi yang berubah.
- C-3 PASS: tidak ada seksi baru.
- C-4 PASS: desktop, narrow, dan halaman daftar soal kelas diuji.
- C-5 PASS: angka berasal dari pengukuran dan tes, bukan klaim.
- R-05 PASS: struktur halaman tidak berubah.
- R-11 PASS: radius tidak diubah.
- R-15 PASS: CTA tidak diubah.
- R-16 PASS: tidak ada buzzword baru.
- R-20 PASS: identitas visual Bank Soal tetap dikenali.
- R-21 PASS: tidak ada perubahan tema.
- R-29 PASS: palet tidak bertambah.
- R-30 PASS: tidak ada tiruan produk lain.
- R-31 PASS: alasan setiap keputusan ditulis di atas.

**Delivery Gate: PASS.**
