# Fix 62: Unggah gambar tidak langsung tampil dan notifikasi sukses menyesatkan

**Ruang lingkup:** pratinjau sisi klien, URL gambar di halaman admin, dan
penyimpanan foto profil/foto kepala sekolah serta media konten.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (289 tests, 1563 assertions)`.

## Permintaan

User melaporkan setiap unggah gambar atau foto belum tampil otomatis, atau belum
langsung terlihat tersimpan meskipun notifikasi "berhasil" muncul. Area yang
disebut: foto profil, pustaka media, dan semua unggahan gambar.

## Penyebab

Beberapa masalah berdiri sendiri tetapi muncul bersamaan:

1. **Pratinjau terpotong.** `setupInBoxImagePreview()` menaruh thumbnail di
   dalam `input.parentNode`. Untuk foto profil dan gambar soal, induknya adalah
   `<label class="file-btn">` yang memiliki `overflow: hidden`, sehingga
   thumbnail yang dibuat tidak pernah terlihat.
2. **Tidak ada cache-buster pada URL gambar.** `/media/avatar/*` dan
   `/media/branding/*` dilayani dengan `Cache-Control: private, max-age=3600`.
   Bila path gambar diasumsikan sama (misalnya data lama yang memakai nama
   berkas polos), browser dapat menampilkan berkas lama sampai cache kedaluwarsa.
3. **Galeri media memakai `loading="lazy"` pada semua kartu**, sehingga sebagian
   gambar baru tidak langsung dimuat saat halaman selesai redirect.
4. **Notifikasi sukses muncul walau sebagian berkas gagal.**
   `MediaController::upload()` memanggil `success()` selama `$saved > 0`,
   sehingga pesan "berhasil" tetap tampil walaupun ada berkas yang ditolak.
5. **Path foto tidak konsisten.** `ProfileController` menyimpan nama berkas
   polos, sementara view mengharapkan path `/media/avatar/...`. Selain itu
   `SettingsController::updateAccount()` membaca `$profile['photo_path']` dari
   variabel yang tidak didefinisikan, sehingga berkas foto lama tidak pernah
   dihapus.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | `app.js` | Thumbnail dimasukkan ke `input.parentNode`, memakai `innerHTML` dan gaya inline | `previewHost()` menaruh pratinjau di luar `.file-btn`, memakai DOM API, dan `URL.revokeObjectURL()` untuk URL lama |
| 2 | `app.css` | Gaya pratinjau hanya ada di JS | `.input-inline-thumb` didefinisikan di CSS dan aktif bila atribut `hidden` dilepas |
| 3 | `SchoolProfile` | Hanya `mediaUrl()` | `versionedMediaUrl()` menambahkan `?v=<filemtime>` bila berkas lokal ada; `avatarUrl()` menerima path maupun nama berkas |
| 4 | View akun, pengaturan, profil sekolah, media, soal | Memakai URL tanpa penanda waktu, galeri `loading="lazy"` | Memakai URL berversi; galeri langsung memuat gambar |
| 5 | `ProfileController` | Foto kepala sekolah disimpan sebagai nama berkas | Disimpan sebagai `/media/avatar/<nama>`; view tetap menerima kedua format |
| 6 | `SettingsController::updateAccount` | Membaca variabel `$profile` yang tidak ada | Mengambil `photo_path` dari database sebelum mengganti foto |
| 7 | `MediaController::upload` | `success()` bila minimal satu berkas sukses | `success()` hanya bila semua berkas sukses; bagian gagal diberi pesan "X tersimpan, Y gagal" |
| 8 | Cache-buster | `app.css?v=20261129i`, `app.js?v=20261127p` | `app.css?v=20261129j`, `app.js?v=20261129a` |
| 9 | Tes | Tidak ada tes visibilitas unggahan | `UploadVisibilityTest.php` dengan 5 tes untuk akun, pengaturan, media, URL berversi, dan struktur pratinjau |

## Aturan

- Pratinjau harus tampil segera setelah berkas dipilih, tidak boleh berada di
  dalam elemen dengan `overflow: hidden`.
- URL gambar yang dirender ulang setelah penyimpanan wajib memiliki penanda
  waktu ketika berkas lokal ditemukan, agar hasil baru tidak tertahan cache.
- Notifikasi sukses hanya ditampilkan bila seluruh berkas pada permintaan
  tersimpan.
  Kegagalan sebagian harus menyebut jumlah yang gagal.
- Kedua format path foto lama (nama berkas polos) dan baru (`/media/avatar/...`)
  tetap didukung. Route lama tidak dihapus, tidak ada migrasi database.
- Semua waktu tetap Asia/Jakarta; penanda waktu yang ditambahkan berasal dari
  `filemtime()` berkas, bukan konversi zona waktu aplikasi.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Foto profil tampil dengan `?v=` setelah redirect | PASS |
| Logo tampil dengan `?v=` setelah redirect | PASS |
| Media tampil dengan `?v=` setelah redirect dan tanpa `loading="lazy"` | PASS |
| URL berversi hanya untuk berkas lokal yang ada | PASS |
| Pratinjau berada di luar `.file-btn` dan URL lama dilepas | PASS |
| Foto kepala sekolah memakai path `/media/avatar/...` | PASS |
| Foto lama dihapus setelah penggantian | PASS |
| Notifikasi sukses hanya bila semua berkas media tersimpan | PASS |
| Route lama tidak dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor di repo | PASS |
| `php -l` seluruh PHP yang diubah | PASS |
| `node --check public/assets/js/app.js` | PASS |
| Tes terarah unggahan | PASS, `OK (5 tests, 21 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (289 tests, 1563 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 11 migrasi terapan |

## Verifikasi

- `php -l` untuk `SchoolProfile.php`, controller, view, dan tes: lolos.
- `node --check public/assets/js/app.js`: lolos.
- `php vendor/bin/phpunit tests/Integration/UploadVisibilityTest.php` →
  `OK (5 tests, 21 assertions)`.
- `php vendor/bin/phpunit` → `OK (289 tests, 1563 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
