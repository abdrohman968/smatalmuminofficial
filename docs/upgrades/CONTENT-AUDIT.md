# Audit & Progres Perbaikan — Menu Konten Situs

Tanggal audit: 19 November 2026

Ruang lingkup: seluruh submenu **Konten Situs** di panel admin
(Ringkasan, Halaman, Berita & Konten, Kategori, Media, Pesan Kontak,
Profil Sekolah, Tanya Jawab) beserta integrasinya ke situs publik.

Dokumen ini mencatat temuan, perbaikan yang sudah diterapkan, dan sisa
pekerjaan yang disarankan.

---

## 1. Ringkasan temuan

| # | Temuan | Dampak | Status |
|---|--------|--------|--------|
| 1 | Unggah gambar dari form Halaman dan Konten tidak tercatat di tabel `media` | Gambar tidak muncul di pustaka Media dan pemilih gambar rich editor; data tidak sinkron | **Selesai** |
| 2 | Hapus media tidak memeriksa apakah masih dipakai halaman/konten | Gambar konten bisa hilang tanpa peringatan | **Selesai** |
| 3 | Nama sekolah tersimpan ganda (`school_settings` dan `school_profile`) tetapi hanya satu yang diperbarui dari Pengaturan | Judul situs publik dan sidebar admin bisa berbeda | **Selesai** |
| 4 | Halaman CMS dengan path kustom tidak punya rute publik (hanya `/profil/*`, `/informasi/*`, `/kebijakan-privasi`) | Halaman tampil di sitemap tetapi 404 saat dibuka | **Selesai** |
| 5 | Tidak ada validasi path sistem, keberadaan induk, dan siklus induk halaman | Path bentrok dengan rute sistem; hierarki dapat rusak | **Selesai** |
| 6 | Konten berstatus terbit langsung tampil walau `published_at` masih di masa depan | Penjadwalan terbit tidak berfungsi | **Selesai** |
| 7 | Ringkasan Konten Situs tidak menampilkan jumlah FAQ/kategori dan tanggal masih mentah | Informasi kurang actionable | **Selesai** |
| 8 | Daftar Halaman menampilkan timestamp mentah dan tidak punya tautan pratinjau | Admin sulit memeriksa hasil terbit | **Selesai** |
| 9 | Daftar Berita/Konten tidak punya filter kategori, penanda unggulan, dan tautan pratinjau | Navigasi konten besar kurang efisien | **Selesai** |
| 10 | Daftar FAQ tidak punya filter jenis/status dan pagination membuang filter | Sulit mengelola FAQ lintas scope | **Selesai** |
| 11 | Pesan Kontak: hitungan hanya "baru/total", tanggal mentah, satu sel filter kosong | Ringkasan status tidak lengkap | **Selesai** |
| 12 | FAQ tidak ikut hasil pencarian situs | Informasi bantuan sulit ditemukan pengunjung | **Selesai** |
| 13 | Sitemap belum memuat `/prestasi`, `/galeri`, `/kebijakan-privasi`; path halaman bisa duplikat | SEO tidak lengkap/duplikat | **Selesai** |
| 14 | Identitas sekolah terpecah antara Pengaturan Sistem dan Profil Sekolah tanpa penjelasan | Admin bingung harus mengubah di mana | **Selesai** |
| 15 | Kategori tidak punya validasi panjang maksimum di server | Error database saat input melebihi kolom | **Selesai** |
| 16 | Menu Konten Situs berada jauh dari Dashboard | Alur kerja konten tidak menonjol | **Selesai** |
| 17 | Halaman kustom bertingkat satu bertanda "tampil di navigasi" tidak muncul di menu utama | Halaman hanya bisa diakses lewat URL/pencarian | **Selesai** |

---

## 2. Perbaikan yang sudah diterapkan

### 2.1 Integrasi media (Halaman, Konten, Media)

- `PagesController` dan `PostsController` kini mendaftarkan gambar unggahan
  ke tabel `media` melalui `MediaRepository::create()`, sehingga gambar
  langsung muncul di pustaka Media dan pemilih gambar rich editor.
- Saat gambar diganti atau dihapus, baris media lama ikut dibersihkan.
- `MediaRepository` mendapat `findByPath()`, `deleteByPath()`,
  `usageCount()`, dan `usageMap()`.
- Hapus media diblokir bila masih dipakai (`pages.hero_path/og_path/body`
  atau `posts.cover_path/og_path/body`).
- Kartu media menampilkan badge **Dipakai N konten** / **Belum dipakai**,
  tombol **Salin URL**, dan tombol hapus dinonaktifkan saat masih dipakai.
- Validasi panjang teks alternatif, keterangan, dan kredit ditambahkan.

### 2.2 Sinkronisasi identitas sekolah

- `SettingsController::update()` kini ikut menulis `school_profile.name`
  (insert/upsert `id = 1`) dan memanggil `SchoolProfile::reset()`.
- Halaman Pengaturan Sistem diberi catatan dan tautan ke
  **Konten Situs → Profil Sekolah** agar pembagian tugas jelas:
  logo/favicon di Pengaturan, alamat/kontak/visi-misi di Profil Sekolah.

### 2.3 Rute halaman kustom

- Ditambahkan `PageController::fallback()` untuk path 1–3 segmen.
- Rute catch-all didaftarkan **paling akhir** di `routes/web.php` agar tidak
  menutupi rute khusus.
- Halaman tidak ditemukan tetap melempar `HttpException(404)` sehingga
  mekanisme redirect lama (mis. `/ppdb` → `/spmb`) tetap berjalan.
- Deteksi menu aktif (`profil`/`informasi`) dihitung dari prefix path.
- Halaman kustom top-level yang `show_in_nav = 1` kini ikut muncul di
  navigasi utama situs publik (maksimal 3 item tambahan).

### 2.4 Validasi halaman

- Path sistem tidak dapat dipakai halaman CMS (`/admin`, `/api`, `/media`,
  `/berita`, `/spmb`, `/cbt`, `/faq`, `/kontak`, dan sejenisnya).
- Path maksimal 3 tingkat agar konsisten dengan rute yang tersedia.
- Induk halaman harus ada.
- Halaman tidak dapat menjadi induk dirinya sendiri atau turunannya
  (dicek lewat `PageRepository::isDescendantOf()`).
- Path `kebijakan-privasi` yang sudah ada tetap boleh disimpan tanpa diubah.

### 2.5 Penjadwalan terbit

- Query publik halaman dan konten kini menambahkan
  `published_at IS NULL OR published_at <= NOW()`:
  `findByPath`, `nav`, `navByPrefix`, `publishedChildren`, `search`,
  `paginatePublic`, `latest`, `featured`, `upcomingAgenda`,
  `findBySlug`, serta query sitemap.
- Konten bertanggal terbit masa depan tidak lagi tampil lebih awal.

### 2.6 Ringkasan Konten Situs

- Statistik baru: FAQ aktif/total dan jumlah kategori.
- Kartu statistik kini menjadi tautan langsung ke submenu terkait.
- Tanggal aktivitas diformat (`d M Y, H:i`), bukan timestamp mentah.

### 2.7 Daftar Halaman

- Tanggal "Diperbarui" diformat.
- Tombol **Lihat** muncul untuk halaman berstatus terbit.

### 2.8 Berita & Konten

- Filter kategori ditambahkan (controller + `PostRepository::paginateAdmin()`
  + view).
- Badge **Unggulan** untuk konten `is_featured = 1`.
- Tombol **Lihat** untuk konten terbit.
- Pagination mempertahankan filter jenis, pencarian, status, dan kategori.

### 2.9 Kategori

- Validasi server: nama maks. 120 karakter, slug maks. 120 karakter,
  deskripsi maks. 255 karakter.
- Penghapusan kategori yang masih dipakai konten sudah dicegah.

### 2.10 Tanya Jawab

- Filter jenis (Umum/SPMB/CBT) dan status aktif/nonaktif.
- Jumlah per jenis ditampilkan pada opsi filter, plus total/aktif pada
  deskripsi halaman.
- Pagination mempertahankan filter.
- `FaqRepository::search()` ditambahkan dan FAQ ikut hasil `/cari`.

### 2.11 Pesan Kontak

- Hitungan status lengkap: baru, dibaca, arsip, total.
- Sel filter kosong diganti ringkasan badge status.
- Tanggal daftar dan detail diformat; detail menampilkan "Dibaca pada".

### 2.12 Sitemap & SEO

- Entri statis baru: `/prestasi`, `/galeri`, `/kebijakan-privasi`.
- Path halaman yang sudah ada di daftar statis tidak diduplikasi.
- Halaman/konten terjadwal tidak masuk sitemap sebelum waktunya.

### 2.13 Navigasi admin

- Grup menu **Konten Situs** dipindahkan tepat setelah **Dashboard**.

### 2.14 Kerapian antarmuka daftar konten

- Tombol kolom **Aksi** pada Halaman, Konten, FAQ, Kategori, Pesan, dan Media
  diubah menjadi tombol ikon dengan tooltip (`data-tip`) agar tidak ada teks
  tombol yang memakan ruang.
- Tabel daftar memakai varian `table-compact`: padding lebih rapat dan teks
  sel sejajar atas sehingga badge/angka tidak turun di baris yang tinggi.
- Header **AKSI** disejajarkan kanan mengikuti posisi tombol.
- Ringkasan Konten Situs memakai grid 3 kolom (2 kolom tablet, 1 kolom ponsel)
  agar enam kartu tidak menyisakan satu kartu menggantung.

### 2.15 Foto hero untuk setiap menu header

- Menu **Beranda, Profil, Informasi, SPMB, CBT, dan Kontak** kini memakai model
  tampilan pertama berupa foto full-width dengan lapisan hijau dan teks putih,
  mengikuti referensi `visual/Screenshot 2026-11-16 003026.png`.
- Foto dapat diunggah per menu dari **Konten Situs → Profil Sekolah → Foto hero
  menu navigasi**. Setiap kartu menampilkan pratinjau, kolom teks alternatif,
  dan opsi hapus. Unggahan disimpan di `storage/uploads/branding` dan dilayani
  lewat `/media/branding/{file}`.
- Nilai disimpan pada `school_settings` dengan kunci `menu_hero_profil`,
  `menu_hero_informasi`, `menu_hero_spmb`, `menu_hero_cbt`, `menu_hero_kontak`
  beserta pasangan `_alt`, sehingga tidak memerlukan migrasi baru.
- Bila foto belum diunggah, ilustrasi bawaan dipakai agar hero tidak kosong.
  Ilustrasi baru `public/assets/img/hero/hero-profil.svg` melengkapi empat
  ilustrasi menu lain yang sudah ada.
- Halaman kustom tetap memakai `pages.hero_path` masing-masing dan kini juga
  tampil sebagai latar full-width, bukan lagi kartu gambar di bawah teks.
  Halaman anak tanpa foto sendiri otomatis memakai foto menu induknya
  (Profil/Informasi).
- Beranda sudah memiliki slider foto dari galeri; foto menu Beranda mengikuti
  sampul album galeri yang diterbitkan.

---

## 3. Verifikasi

- `php -l` dijalankan pada seluruh file PHP yang diubah: **tidak ada error**.
- Unit test Router dan Request Validation: **10 test, 20 assertion, OK**.

Perintah pemeriksaan:

```powershell
php -l app\Controllers\Admin\Content\PagesController.php
vendor\bin\phpunit --testdox tests\Unit\RouterTest.php tests\Unit\RequestValidationTest.php
```

---

## 4. Sisa pekerjaan / rekomendasi

| Prioritas | Rekomendasi | Alasan |
|-----------|-------------|--------|
| Sedang | Tombol aksi massal (terbitkan/arsipkan/hapus) pada Halaman, Konten, dan FAQ | Mengelola puluhan data satu per satu lambat |
| Sedang | Indikator "Terbit terjadwal" di daftar admin | Status `published` + tanggal masa depan saat ini terlihat sama dengan terbit biasa |
| Sedang | Pembersih media yatim (orphan) terjadwal | Media lama yang tidak terpakai masih menumpuk |
| Sedang | Gunakan pemilih media yang sama untuk gambar utama/sampul halaman & konten | Saat ini unggah langsung; belum bisa memilih dari pustaka |
| Rendah | Riwayat revisi konten | Belum ada rollback perubahan |
| Rendah | Peringatan saat menghapus halaman yang punya anak | Anak otomatis menjadi root (`ON DELETE SET NULL`) tanpa konfirmasi khusus |
| Rendah | Pratinjau draf via token | Draf hanya bisa dilihat admin lewat editor |
| Rendah | Audit kontras/ARIA pada kartu media dan filter baru | Pastikan tetap ramah pembaca layar |

---

## 5. File utama yang diubah

**Controller**

- `app/Controllers/Admin/Content/DashboardController.php`
- `app/Controllers/Admin/Content/PagesController.php`
- `app/Controllers/Admin/Content/PostsController.php`
- `app/Controllers/Admin/Content/CategoriesController.php`
- `app/Controllers/Admin/Content/MediaController.php`
- `app/Controllers/Admin/Content/MessagesController.php`
- `app/Controllers/Admin/Content/FaqController.php`
- `app/Controllers/SettingsController.php`
- `app/Controllers/Site/PageController.php`
- `app/Controllers/Site/SearchController.php`
- `app/Controllers/Site/SitemapController.php`

**Repository**

- `app/Repositories/MediaRepository.php`
- `app/Repositories/PageRepository.php`
- `app/Repositories/PostRepository.php`
- `app/Repositories/FaqRepository.php`
- `app/Repositories/ContactRepository.php`

**View**

- `app/Views/admin/content/dashboard.php`
- `app/Views/admin/content/pages/index.php`
- `app/Views/admin/content/posts/index.php`
- `app/Views/admin/content/faqs/index.php`
- `app/Views/admin/content/media/index.php`
- `app/Views/admin/content/messages/index.php`
- `app/Views/admin/content/messages/show.php`
- `app/Views/admin/settings.php`
- `app/Views/layouts/public.php`
- `app/Views/site/search.php`

**Rute**

- `routes/web.php`
- `app/Views/layouts/admin.php` (posisi menu Konten Situs)
