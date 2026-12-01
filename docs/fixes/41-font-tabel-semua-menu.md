# Fix 41: Ukuran Font Tabel di Semua Menu

**Tanggal:** 28 November 2026
**Ruang lingkup:** seluruh tabel yang memakai `.data-table`, `.table-container`, `.table-responsive`, dan tabel kronologi integritas pada menu monitoring.
**Status:** Selesai. Tidak ada migrasi database dan tidak ada route lama yang dihapus.
**Cache-buster:** `20261127p` pada layout admin dan siswa, menggantikan `20261127o`.

> Catatan arsip: catatan Fix 40 (cakupan header sub folder saja) sudah digabung
> ke sini dan dihapus. Fix 41 adalah aturan final untuk seluruh tabel.

## Design Read

ENERGY 1 / RHYTHM 1 / MOTION 1. Ukuran header dan isi tabel disamakan di semua menu memakai skala design system yang sudah ada, tanpa menambah elemen visual baru.

## Permintaan

Berlakukan pada semua menu. Ukuran font di tabel dinaikkan.

## Perubahan

- `public/assets/css/app.css`, blok tipografi adaptif:
  - isi tabel `13px` menjadi `13.5px`;
  - header `thead th` `10px` menjadi `12px`.
- `public/assets/css/app.css`, media query `max-width: 720px`:
  - isi tabel `13px` menjadi `13.5px`;
  - header `thead th` `11.5px` menjadi `12px`.
- `public/assets/css/app.css`, `.integrity-table`:
  - isi `12.5px` menjadi `13.5px`;
  - header `11px` menjadi `12px`.
- Aturan scoped `.class-folder-table` dari Fix 40 dihapus karena aturan global sudah mencakup tabel tersebut.
- `app/Views/layouts/admin.php` dan `app/Views/layouts/student.php`: cache-buster naik ke `20261127p`.

Fix 40 sekarang menjadi riwayat cakupan scoped. Fix 41 menggantikan cakupan itu dengan aturan global.

## Alasan keputusan (R-31)

- Satu aturan global membuat tampilan tabel konsisten di Bank Soal, Data Siswa, Data Guru, Data Kelas, Mapel, dan menu lain yang memakai komponen tabel yang sama.
- Media query ponsel ikut dinaikkan supaya pengguna layar kecil tidak mendapat ukuran lebih kecil dari desktop.
- `.integrity-table` ikut disesuaikan karena tabel ini memakai aturan tersendiri dan tidak terkena selector global.
- Aturan scoped dihapus agar tidak ada dua sumber kebenaran untuk ukuran header yang sama.

## Verifikasi

- `php -l` lolos untuk kedua layout admin dan siswa.
- `php vendor/bin/phpunit` → **OK (219 tests, 1297 assertions)**.
- Probe Chrome 1440x900 dan narrow 512 px memakai sesi admin, lalu mengukur `getComputedStyle()` pada beberapa menu:

| Menu | Jumlah tabel | Header | Isi tabel | Overflow |
| --- | --- | --- | --- | --- |
| Bank Soal per kelas | 1 | 12 px | 13,5 px, teks sekunder 12,5 px | 0 pada desktop, -15 pada narrow |
| Data Siswa | 1 | 12 px | 13,5 px, kode inline 12 px | -15 |
| Data Kelas | 1 | 12 px | 13,5 px | 0 |
| Data Guru | 1 | 12 px | 13,5 px | -15 |
| Data Mapel | 1 | 12 px | 13,5 px | -15 |

Nilai negatif pada kolom overflow berarti lebar dokumen sedikit lebih kecil dari lebar jendela karena scrollbar vertikal, bukan overflow horizontal.

- Aset yang dimuat: `/assets/css/app.css?v=20261127p`.
- Pemeriksaan sumber: tidak ada `20261127o` yang tersisa di kedua layout.
- File probe dihapus dan server uji dimatikan setelah pengukuran.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: teks baru di CSS, catatan, dan dokumen ini bebas tanda pisah em.
- R-03 PASS: probe desktop dan narrow tidak menunjukkan overflow horizontal. Tabel tidak keluar dari kontainer.
- R-17 PASS: angka 13,5 px, 12 px, dan hasil pengukuran berasal dari `getComputedStyle()` serta PHPUnit.
- R-18 PASS: tidak ada testimoni atau identitas rekaan.
- R-23 PASS: tidak ada aset, logo, avatar, atau navigasi baru.
- R-24 PASS: tidak ada tautan navigasi baru.
- R-25 PASS: warna teks, latar header, dan ketebalan huruf tidak diubah.
- R-26 PASS: tidak ada tombol atau tautan baru. Kontrol yang diubah tidak ada.
- R-27 PASS: empty state dan error page sudah ada. Tidak ada status memuat baru.
- R-28 PASS: tidak ada FAQ baru.
- R-32 PASS: tidak ada fokus, urutan tab, atau elemen interaktif yang diubah.
- R-33 PASS: perubahan ditulis langsung di CSS dan layout, tanpa skrip patch.
- R-34 PASS: tidak ada theme toggle baru.
- R-35 PASS: aplikasi dijalankan, lima menu dibuka, dan ukuran font diukur satu per satu.
- R-36 PASS: tidak ada klaim keamanan atau kinerja buatan.
- R-37 PASS: arah diambil dari design system Bank Soal dan dial dinyatakan di awal catatan.
- R-38 PASS: tidak ada konten rekaan yang dibuat sebagai nyata.
- R-39 PASS: tidak ada kontrol, label, atau media baru. Header tetap memakai `th scope="col"` yang sudah ada.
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
- Fokus PASS: header dan isi tabel lebih mudah dibaca tanpa menambah dekorasi.
- Ruang PASS: kenaikan 0,5 px sampai 2 px tidak menambah baris atau memaksa scroll horizontal.
- Aksen PASS: palet tidak bertambah.
- Motif PASS: kontras hierarki header dan isi tetap terjaga.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 PASS: alasan setiap perubahan ditulis di bagian keputusan.
- C-2 PASS: tidak ada elemen interaktif baru yang memerlukan aksi.
- C-3 PASS: tidak ada seksi baru.
- C-4 PASS: desktop, narrow, dan lima menu diuji.
- C-5 PASS: angka berasal dari pengukuran browser dan tes.
- R-05 PASS: struktur halaman tidak mengikuti template generik baru.
- R-11 PASS: radius tidak diubah.
- R-15 PASS: CTA tidak diubah.
- R-16 PASS: tidak ada buzzword baru.
- R-20 PASS: identitas visual tetap dikenali.
- R-21 PASS: tidak ada perubahan tema.
- R-29 PASS: palet tidak bertambah.
- R-30 PASS: tidak ada tiruan produk lain.
- R-31 PASS: alasan cakupan global dan penghapusan aturan scoped ditulis di atas.

**Delivery Gate: PASS.**
