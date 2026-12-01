# Fix 74 - Halaman mapel Bank Soal disederhanakan

> Catatan arsip: catatan Fix 73 (versi antara yang menambahkan `Pilih Kelas`)
> sudah digabung ke sini dan dihapus. Fix 74 adalah status final halaman mapel
> Bank Soal.

## Masalah

Hasil Fix 73 menambahkan ringkasan dan dropdown `Pilih Kelas` di halaman
mapel Bank Soal. Pengguna meminta teks dan kontrol berikut dihapus dari halaman
itu:

- `BAHASA-ARAB - Pilih sub folder kelas untuk melihat daftar soalnya.`
- `Total soal`, `0`, `Soal aktif`, `0`, `Sub folder terisi`, `0/4`
- `Lihat semua soal`
- `Pilih Kelas` dan `Semua Kelas`

## Perubahan

- `class_folders.php` hanya menyimpan normalisasi `$classGroups` dan
  `$subjectId`. Penghitungan ringkasan dan susunan `$subjectMeta` dihapus.
- Paragraf deskripsi di bawah `h1` dihapus, sehingga judul mapel berdiri
  sendiri.
- Blok `.subject-summary` beserta `Lihat semua soal` dihapus.
- Form `.class-picker` beserta `Pilih Kelas` dan `Semua Kelas` dihapus.
- `app.css` tidak lagi memuat aturan `.subject-summary*` dan `.class-picker*`,
  termasuk aturan ponselnya. Tidak ada ganti rugi visual baru.
- Cache-buster CSS naik menjadi `app.css?v=20261130c` di layout admin dan
  siswa. `app.js?v=20261129a` tidak berubah.
- Tombol `Buat Soal Baru`, tabel sub folder, aksi per kelas, dan menu
  `Lihat/Edit Soal` tetap dipertahankan.

Fix 73 tetap menjadi catatan historis. Perubahan ini membatalkan bagian
dropdown dan ringkasan dari catatan tersebut sesuai permintaan terbaru.

## Alasan keputusan visual

- Halaman mapel kembali menjadi satu keputusan: buat soal, import, ekspor,
  atau buka sub folder kelas. Tidak ada ringkasan yang mengulang angka yang
  sudah ada di tabel.
- Nama mapel cukup tampil di `h1`, tanpa metadata ringkas yang mudah usang.
- Tabel sub folder tetap menjadi satu-satunya daftar kelas, jadi tidak ada
  dua kontrol pemilih kelas di halaman yang sama.
- Tidak ada warna, ikon, atau komponen baru. Aturan lama yang sudah tidak
  dipakai ikut dibersihkan agar CSS tidak membawa kode mati.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` view dan dua file tes yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest\|AdminTransitionAnimationTest'` | PASS, `OK (27 tests, 138 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (313 tests, 1782 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Halaman mapel lokal | PASS, `Buat Soal Baru` dan tabel subfolder hadir |
| Teks dan kontrol yang diminta dihapus | PASS, 9 item tidak ditemukan |
| Aturan CSS lama | PASS, `.subject-summary` dan `.class-picker` tidak ada |
| Ponsel 390x844 | PASS, tanpa overflow |

## Verifikasi produksi

- Deploy via FTP hanya 4 berkas aplikasi:
  `class_folders.php`, `public/assets/css/app.css`, `layouts/admin.php`, dan
  `layouts/student.php`.
- Hash SHA-256 lokal = produksi:
  - `class_folders.php` → `BA4997688E27A79A548A89272AF3C54409AB5022569C510609A1743E4EAE1261`
  - `app.css` → `CA54BFD42703D6DF7A9703E81E60B5447A4F91DE876E0C0B6DB2D3F19303B250`
  - `layouts/admin.php` → `5945F40B74A2667A3DF414E80C7ABFC71C6B3110BB317738187ECE70425DF89F`
  - `layouts/student.php` → `359D16819A94A130AA381B02CC44A6436FE2268D512E814917A2BD9F1F2FF1B6`
- Smoke test produksi pada `2026-11-30T06:52:47+07:00` → `ALL_PASS=true`:
  - login admin dan halaman mapel `subject_id=13`;
  - tombol `Buat Soal Baru` dan tabel `Sub Folder Soal per Kelas` hadir;
  - 9 teks atau penanda yang diminta dihapus tidak ditemukan;
  - CSS produksi `app.css?v=20261130c` tidak memuat `.subject-summary` atau
    `.class-picker`;
  - menu `Lihat/Edit Soal` tetap ada di halaman utama Bank Soal;
  - `/health` `200` dengan `"status":"ok"` dan `"php_version":"8.3"`;
  - `verify71.php` kembali `404`.
- Probe Chrome produksi dengan profil baru:
  - contoh halaman memakai mapel Bahasa Arab, dengan `h1` memuat nama mapel;
  - tombol `Import Soal`, `Ekspor Semua`, dan `Buat Soal Baru` tampil;
  - tabel sub folder hadir, `.subject-summary` dan `.class-picker` tidak ada;
  - ponsel 390x844 tanpa overflow;
  - konsol memuat satu `InvalidStateError: Transition was aborted because of
    invalid state. ViewTransition opt-in disabled` dari navigasi otomatis CDP.
    Tidak ada error aplikasi, dan halaman serta kontrol berfungsi normal.
- Tidak ada `.env`, dump SQL, arsip berisi data, log, upload, proctor, atau
  skrip diagnostik yang dikirim ke produksi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tanpa overflow 390 px | PASS, `scrollWidth 390` |
| R-17, tidak ada angka hiasan | PASS, angka ringkasan ikut dihapus |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru tanpa izin | PASS, hanya penghapusan |
| R-24, tautan menuju halaman nyata | PASS, tombol dan tabel tetap menuju route nyata |
| R-25, kontras minimal AA | PASS, tidak ada teks baru |
| R-26, semua kontrol punya perilaku nyata | PASS, tiga tombol dan tautan kelas aktif |
| R-27, empty state tersedia | PASS, `Belum Ada Sub Folder` dipertahankan |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus terlihat | PASS, kontrol existing tidak diubah |
| R-33, tidak ada patch oleh skrip eksternal | PASS, perubahan ditulis langsung di source |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan kontrol diklik | PASS, alur klik Bank Soal sampai halaman mapel di probe |
| R-36, tidak ada klaim performa/keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, identitas existing tanpa penambahan |
| R-38, konten memakai data nyata | PASS, nama kelas berasal dari data halaman |
| R-39, semantik, nama aksesibel, hover/focus | PASS, `h1` dan tautan existing dipertahankan |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan punya alasan hierarki | PASS, tidak ada gaya baru |
| R-04, ikon relevan | PASS, ikon existing pada tiga tombol |
| R-05/R-14/R-20/R-29/R-31, komposisi sesuai isi | PASS, satu judul dan satu tabel |
| R-11/R-15/R-16, radius dan CTA spesifik | PASS, CTA `Buat Soal Baru` tidak berubah |
| R-19, motion tidak berlebihan | PASS, tanpa animasi baru |
| R-21/R-30, tidak ada dark mode atau tiruan produk lain | PASS |
| R-33, cache-buster naik di layout admin dan siswa | PASS, `20261130c` |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, 4 hash cocok |

**Delivery Gate: PASS.**
