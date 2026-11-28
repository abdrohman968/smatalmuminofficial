# Fix 39: Sembunyikan Folder Umum Kosong

**Tanggal:** 28 November 2026
**Ruang lingkup:** sub folder Bank Soal per kelas pada halaman mapel.
**Status:** Selesai. Tidak ada migrasi database dan tidak ada route lama yang dihapus.
**Cache-buster:** tetap `20261127n` saat perbaikan ini, lalu naik ke `20261127o` pada Fix 40 karena ada perubahan CSS.

## Design Read

ENERGY 1 / RHYTHM 1 / MOTION 1. Halaman memakai design system Bank Soal yang sudah ada, tanpa elemen visual baru.

## Permintaan

Hapus folder `Umum (Tanpa Kelas)` dari daftar sub folder Bank Soal.

## Perilaku yang dipilih

Baris `Umum (Tanpa Kelas)` tidak dibuat lagi sebagai baris bawaan kosong. Baris itu tetap muncul bila mapel benar-benar memiliki soal dengan `class_id` kosong, supaya soal lama tidak hilang dari jangkauan. Menghapus baris yang berisi soal memerlukan keputusan tambahan, misalnya memindahkan soal ke kelas tertentu atau migrasi, jadi tidak dilakukan di sini.

## Perubahan

- `app/Controllers/Admin/QuestionController.php`: `buildClassGroups()` tidak lagi menyuntik grup `class_id = 0` kosong. Grup `0` dari `QuestionRepository::classSummaries()` tetap dipakai bila ada.
- `tests/Integration/QuestionWebRoutesTest.php`: dua tes baru, untuk mapel tanpa soal umum dan mapel dengan soal umum.

Tidak ada route, template import, template ekspor, atau migrasi yang diubah.

## Alasan keputusan (R-31)

- Baris kosong disembunyikan karena tidak membuka daftar soal dan hanya menambah kebisingan di daftar folder.
- Baris berisi soal dipertahankan karena menyembunyikannya membuat soal tidak bisa dibuka, diedit, atau diekspor lewat UI.
- Perubahan ditempatkan di controller, bukan di view, supaya ringkasan jumlah folder dan empty state tetap menghitung grup yang sama.

## Verifikasi

- `php -l` lolos untuk `QuestionController.php` dan `QuestionWebRoutesTest.php`.
- `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest'` → **OK (18 tests, 61 assertions)**.
- `php vendor/bin/phpunit` → **OK (219 tests, 1297 assertions)**.
- `php bin/console migrate:status` → `STATUS: UP-TO-DATE`, `Migrasi terapan: 7`.
- Dua tes integrasi baru memastikan label `Umum (Tanpa Kelas)` dan tautan `class_id=0` tidak ada saat kosong, serta keduanya tetap ada saat ada soal tanpa kelas.

### Click-through probe

Aplikasi dijalankan dengan `php -S 127.0.0.1:8099 -t public public/router.php`. Probe memakai sesi admin yang disuntikkan hanya untuk pengujian, lalu file probe dihapus dan server dimatikan.

| Tindakan | Hasil |
| --- | --- |
| Buka folder mapel dengan sub folder kelas pada 1440x900 | 4 folder kelas, 0 baris `Umum (Tanpa Kelas)`, `overflow = 0` |
| Buka halaman yang sama pada lebar headless minimum 512 px | 4 folder kelas, 0 baris umum, tautan folder dan tombol aksi 44 px, tanpa overflow horizontal |
| Klik tautan folder `class_id=3` | Halaman daftar soal kelas terbuka, judul mapel dan kelas tampil |
| Uji integrasi soal tanpa kelas | Baris `Umum (Tanpa Kelas)` dan tautan `class_id=0` tetap tampil |

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: teks baru di kode, tes, dan catatan ini bebas tanda pisah em.
- R-03 PASS: probe narrow memberi 44 px pada tautan folder dan tombol aksi, tanpa overflow horizontal. Tata letak CSS tidak diubah.
- R-17 PASS: angka 4 folder, 0 baris umum, 44 px, dan hasil tes berasal dari probe dan PHPUnit, bukan data rekaan.
- R-18 PASS: tidak ada testimoni atau identitas rekaan.
- R-23 PASS: tidak ada aset, logo, avatar, atau navigasi baru.
- R-24 PASS: tautan folder dan tombol aksi sudah mengarah ke halaman nyata, tidak ada item navigasi baru.
- R-25 PASS: tidak ada warna atau teks baru yang mengubah kontras.
- R-26 PASS: baris folder, tombol Lihat Soal, Tambah, Edit, Import, dan Ekspor memakai `href` nyata. Tautan `class_id=3` berhasil diklik pada probe.
- R-27 PASS: halaman server-rendered memiliki empty state bila tidak ada grup; halaman gagal memakai error page yang sudah ada. Tidak ada status memuat baru.
- R-28 PASS: tidak ada FAQ baru.
- R-32 PASS: tautan tetap memakai elemen `a` bawaan dengan fokus dan urutan tab yang sudah ada.
- R-33 PASS: perubahan ditulis langsung di controller dan tes, tanpa skrip patch.
- R-34 PASS: tidak ada theme toggle baru.
- R-35 PASS: aplikasi dijalankan dan click-through dicatat pada tabel di atas. File probe dihapus dan server dimatikan setelahnya.
- R-36 PASS: tidak ada klaim keamanan atau kinerja buatan.
- R-37 PASS: arah diambil dari design system Bank Soal dan dial dinyatakan di awal catatan.
- R-38 PASS: tidak ada konten rekaan yang dibuat sebagai nyata.
- R-39 PASS: tidak ada kontrol, label, atau atribut baru yang mengubah aksesibilitas; target sentuh di probe narrow tetap 44 px.
- R-40 PASS: tidak ada media baru, skrip pihak ketiga, atau angka kinerja yang tidak diukur.

### Block 2, Purpose-Gate

- R-01 PASS: tidak ada gradien atau glow baru.
- R-04 PASS: tidak ada ikon generik baru.
- R-06 PASS: tipografi memakai kelas design system yang ada.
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
- Fokus PASS: fokus tetap pada daftar folder kelas dan jumlah soalnya.
- Ruang PASS: baris kosong dibuang, jadi ruang tidak dipakai untuk entri tanpa tujuan.
- Aksen PASS: palet tidak bertambah.
- Motif PASS: kartu, badge, dan radius tetap mengikuti sistem Bank Soal.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 PASS: setiap perubahan punya alasan yang ditulis di bagian keputusan.
- C-2 PASS: tautan folder yang diuji memiliki tujuan dan membuka daftar soal.
- C-3 PASS: tidak ada seksi baru, hanya baris bawaan yang dihapus.
- C-4 PASS: keadaan kosong, terisi, dan halaman kelas diuji.
- C-5 PASS: angka dalam catatan berasal dari pengukuran dan tes.
- R-05 PASS: struktur halaman tidak mengikuti template generik baru.
- R-11 PASS: radius tombol dan kartu tidak diubah.
- R-15 PASS: CTA memakai label spesifik yang sudah ada, bukan `Learn More` atau sejenisnya.
- R-16 PASS: tidak ada buzzword baru.
- R-20 PASS: identitas visual Bank Soal tetap dikenali.
- R-21 PASS: tidak ada perubahan tema.
- R-29 PASS: palet tidak bertambah.
- R-30 PASS: tidak ada tiruan produk lain.
- R-31 PASS: alasan setiap keputusan ditulis di atas.

**Delivery Gate: PASS.**
