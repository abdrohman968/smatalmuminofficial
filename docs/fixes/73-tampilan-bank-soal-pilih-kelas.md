# Fix 73 - Tampilan Bank Soal kembali memakai Buat Soal Baru dan Pilih Kelas

## Masalah

Pada halaman mapel Bank Soal (`/admin/questions?subject_id=...`), tombol
pembuatan soal bertuliskan `Tambah Soal` dan pemilihan kelas hanya tersedia
lewat tabel sub folder. Guru yang menginginkan alur lama tidak melihat tombol
`Buat Soal Baru` maupun dropdown `Pilih Kelas` di halaman tersebut.

Permintaan dikonfirmasi sebagai halaman mapel saja. Halaman utama Bank Soal
tidak diubah, dan tabel sub folder beserta menu `Lihat/Edit Soal` tetap
dipertahankan.

## Perubahan

- `class_folders.php` mengganti label tombol utama menjadi `Buat Soal Baru`
  dengan tujuan `/admin/questions/create?subject_id=...` yang sama seperti
  sebelumnya.
- Ditambahkan form GET `.class-picker` dengan `data-auto-filter` tepat di bawah
  ringkasan mapel:
  - input tersembunyi `subject_id` menjaga mapel tetap terpilih;
  - label dan `aria-label` memakai teks `Pilih Kelas`;
  - opsi pertama `Semua Kelas`, diikuti sub folder kelas aktif yang sudah
    dihitung halaman ini;
  - perubahan nilai langsung membuka `/admin/questions?subject_id=...&class_id=...`
    lewat perilaku filter otomatis yang sudah ada di `app.js`.
- `app.css` mendapat aturan scoped `.class-picker`, tanpa aturan global baru.
  Di layar 390 px select memakai tinggi 44 px dan lebar fleksibel.
- Cache-buster CSS naik menjadi `app.css?v=20261130b` di layout admin dan
  siswa. `app.js?v=20261129a` tidak berubah.
- Route, parser, commit import, tabel sub folder, dan menu `Lihat/Edit Soal`
  tidak diubah.

## Alasan keputusan visual

- Dropdown diletakkan di dekat ringkasan mapel dan tabel sub folder, karena di
  situ pengguna memang memilih kelas. Tidak dibuat kartu filter baru.
- Warna, radius, dan bayangan memakai variabel existing. Tidak ada identitas
  visual baru.
- Tombol `Buat Soal Baru` memakai gaya `btn-primary` yang sudah dipakai halaman
  utama Bank Soal, supaya alur terasa sama.
- Tabel sub folder tetap ada sebagai akses langsung ke `Lihat Soal`, `Tambah
  Soal`, dan `Import` per kelas.
- Satu-satunya kontrol baru memakai area sentuh 44 px di ponsel. Tombol header
  yang sudah ada sengaja dibiarkan mengikuti tampilan sebelumnya.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` view dan dua file tes yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest\|AdminTransitionAnimationTest'` | PASS, `OK (27 tests, 132 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (313 tests, 1776 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Halaman mapel 1440x1000 | PASS, tombol `Buat Soal Baru`, dropdown `Pilih Kelas`, 5 opsi kelas |
| Klik nyata pilihan `XI` di dropdown lokal | PASS, URL berpindah ke `class_id=4` |
| Ponsel 390x844 | PASS, `scrollWidth 390`, tanpa overflow |
| Tinggi dropdown di ponsel | PASS, 44 px |
| Konsol Chrome lokal dengan aset branding tersedia | PASS, 0 error setelah abaikan 404 fixture branding |
| Menu lama | PASS, `Lihat/Edit Soal` tetap tampil di halaman utama |

## Verifikasi produksi

- Deploy via FTP hanya 4 berkas aplikasi:
  `class_folders.php`, `public/assets/css/app.css`, `layouts/admin.php`, dan
  `layouts/student.php`. Berkas CSS berada di `public/assets/css/app.css` pada
  root FTP, bukan `assets/css/app.css`.
- Hash SHA-256 lokal = produksi:
  - `class_folders.php` → `3A7B4FF62434D1E685861FEC84B5379E746A1E4F9974AEFE07C288B3E1D26756`
  - `app.css` → `E0FCF3300F7A8FE3D5F55A276991391961212031686560DB00D60A93216D5855`
  - `layouts/admin.php` → `6E39AB962C238A8E5ACFF853E6348FCB474AB3435954565AEDC64FDBFFDF98FC`
  - `layouts/student.php` → `E719F8CE90F83C0FB58B16BAD0F81B445F82809729B8D28E32DEE953CE35D2D6`
- Smoke test produksi pada `2026-11-30T06:24:59+07:00` → `ALL_PASS=true`:
  - login admin, halaman mapel `subject_id=13`, tombol `Buat Soal Baru`,
    dropdown `Pilih Kelas`, opsi `Semua Kelas`, tabel sub folder, menu
    `Lihat/Edit Soal`;
  - CSS produksi `app.css?v=20261130b` memuat aturan `.class-picker`;
  - `/health` `200` dengan `"status":"ok"` dan `"php_version":"8.3"`;
  - `verify71.php` kembali `404`.
- Probe Chrome produksi memakai profil baru:
  - halaman mapel memuat `app.css?v=20261130b`;
  - tombol `Buat Soal Baru` tampil bersama `Import Soal` dan `Ekspor Semua`;
  - dropdown berlabel `Pilih Kelas` dengan 5 opsi;
  - memilih `XII B` mengarah ke `/admin/questions?subject_id=13&class_id=4`;
  - ponsel 390x844 tanpa overflow, dropdown tinggi 44 px;
  - konsol Chrome 0 error.
- Tidak ada `.env`, dump SQL, arsip berisi data, log, upload, proctor, atau
  skrip diagnostik yang dikirim ke produksi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tanpa overflow 390 px, kontrol baru 44 px | PASS, `scrollWidth 390`, dropdown 44 px |
| R-17, tidak ada angka hiasan | PASS, opsi kelas diambil dari data halaman |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru tanpa izin | PASS, ikon dan komponen existing |
| R-24, tautan menuju halaman nyata | PASS, create, import, export, dan filter 200 |
| R-25, kontras minimal AA | PASS, label `var(--ink-600)` di atas putih |
| R-26, semua kontrol punya perilaku nyata | PASS, dropdown mengubah URL dan tombol membuka form |
| R-27, empty state tersedia | PASS, `Belum Ada Sub Folder` dipertahankan |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus terlihat | PASS, `.filter-select:focus` memakai ring existing |
| R-33, tidak ada patch oleh skrip eksternal | PASS, perubahan ditulis langsung di source |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan kontrol diklik | PASS, daftar klik ada di verifikasi lokal dan produksi |
| R-36, tidak ada klaim performa/keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, hijau sekolah existing tanpa identitas baru |
| R-38, konten memakai data nyata | PASS, jumlah dan nama kelas dari `classGroups` |
| R-39, semantik, nama aksesibel, hover/focus | PASS, `label for`, `aria-label`, form GET |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan punya alasan hierarki | PASS, alasan ditulis di bagian keputusan visual |
| R-04, ikon relevan | PASS, tombol memakai ikon plus existing |
| R-05/R-14/R-20/R-29/R-31, komposisi sesuai isi | PASS, satu dropdown, satu tabel, satu header |
| R-11/R-15/R-16, radius dan CTA spesifik | PASS, `Buat Soal Baru` mengikuti gaya halaman utama |
| R-19, motion tidak berlebihan | PASS, tanpa animasi baru |
| R-21/R-30, tidak ada dark mode atau tiruan produk lain | PASS |
| R-33, cache-buster naik di layout admin dan siswa | PASS, `20261130b` |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, 4 hash cocok |

**Delivery Gate: PASS.**
