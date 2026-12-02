# Project Map — LP-01

## Root dan batas folder

`smatalmuminofficial/` adalah root aplikasi. Folder `refactor-v2.0/` hanya menyimpan dokumentasi, task, prompt, dan governance. Source code aplikasi tidak berada di dalamnya.

## Jalur request homepage yang diverifikasi dari ZIP proyek

```text
GET /
  routes/web.php
    → HomeController::index()
      → SiteController::render() / sharedData()
        → app/Views/layouts/public.php
          → app/Views/site/home.php
```

## File yang relevan

| Path dari repository root | Peran | Izin LP-01 |
|---|---|---|
| `routes/web.php` | Mendaftarkan route `/` | Read-only |
| `app/Controllers/Site/HomeController.php` | Menyiapkan data homepage dan heroSlides | Hindari edit; hanya bila terbukti perlu |
| `app/Controllers/Site/SiteController.php` | Shared data, SEO, menu, sesi, dan layout | Read-only |
| `app/Views/site/home.php` | Markup beranda | Boleh diubah |
| `app/Views/layouts/public.php` | Header/footer/nav/layout untuk seluruh halaman publik | **Tidak boleh diubah** |
| `public/assets/css/site.css` | CSS publik lintas halaman | Boleh dengan selector `.page-home` saja |
| `public/assets/js/site.js` | Interaksi publik lintas halaman | Hindari edit; perubahan harus homepage-only dan terbukti perlu |
| `docs/design.md` | Design tokens dan komponen bersama | Read-only pada LP-01 |
| `refactor-v2.0/docs/design.md` | Arah visual khusus homepage | Acuan LP-01 |

## Kontrak data yang dikirim HomeController

Nama dan makna variabel berikut wajib dipertahankan:

`heroTitle`, `heroLead`, `welcome`, `welcomePage`, `news`, `announcements`, `agenda`, `gallery`, `faqs`, `programs`, `profile`, `heroSlides`.

`SiteController::sharedData()` juga mengirim data bersama, termasuk `profile`, `spmb`, `settings`, `navPages`, `profilePages`, `informationPages`, `currentPath`, `user`, `maintenance`, metadata SEO, dan JSON-LD. Jangan mengubah sumber atau arti data ini pada LP-01.

Catatan implementasi yang sudah ada:
- Route `/` terdaftar pada `routes/web.php` ke `HomeController::index()`.
- `HomeController` mengirim `bodyClass` bernilai `page-home`.
- `heroSlides` mengutamakan cover galeri yang sudah terbit; jika tidak ada, controller memakai fallback ilustrasi SVG yang sudah tersedia.
- `spmb` berasal dari shared data `SchoolProfile::spmb()`; label dan tautan CTA harus tetap dinamis.
- Layout publik menghitung navigasi, CTA header, metadata, dan JSON-LD bersama. Jangan ubah markup layout tersebut.

## Rute/tautan homepage yang perlu dijaga

`/`, `/profil`, `/spmb`, `/cbt`, `/berita`, `/agenda`, `/galeri`, `/faq`, `/kontak`, `/portal`, serta detail route yang sudah terdaftar.

Jangan mengubah URL, slug, redirect, atau route saat memperbaiki tampilan.

## CSS dan JavaScript

- `site.css` adalah stylesheet lintas halaman. CSS baru untuk LP-01 wajib berada di bawah `.page-home`.
- Jangan mengubah `:root`, `body`, selector global, atau kelas bersama tanpa task terpisah.
- `site.js` memasang interaksi untuk header/drawer/search dan slider sorotan. Jangan mengubah perilaku global untuk kebutuhan homepage.
- Jika JS perlu disentuh, gunakan selector `data-*` khusus homepage dan pastikan halaman non-home tidak terpengaruh.

## Baseline verifikasi

- `php -l <file-php-yang-berubah>` untuk sintaks PHP.
- `php vendor/bin/phpunit` untuk suite; `phpunit.xml` mengatur `APP_ENV=testing` dan database `smatalmuminofficial_test`. Sebelum menjalankan, pastikan koneksi mengarah ke database test, bukan database operasional.
- `git diff --check` untuk whitespace/diff.
- Smoke test lokal route `/`, tautan utama, gambar, dan tampilan desktop/mobile.
