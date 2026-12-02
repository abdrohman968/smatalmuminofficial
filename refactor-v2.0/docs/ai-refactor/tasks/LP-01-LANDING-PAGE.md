# LP-01 — Refactor Landing Page Website Publik

- **Status:** Ready for implementation after user starts the task
- **Priority:** P2 (visual/UX; naik ke P0/P1 hanya untuk masalah produksi, keamanan, fungsi, atau aksesibilitas yang terbukti)
- **Role:** satu IMPLEMENTER; agent lain REVIEWER read-only
- **Skill wajib:** `.agents/skills/landing-page-refactor/SKILL.md`

## 1. Tujuan

Menyempurnakan halaman beranda `/` agar identitas SMA Terpadu Al-Mu'min, informasi utama, program yang benar-benar tersedia, informasi terbaru, dan jalur SPMB mudah dipahami. Gunakan konsep visual yang disetujui sebagai arah, bukan spesifikasi pixel-perfect.

Aplikasi sedang digunakan secara lokal dan sudah online. Kerjakan lokal pada branch kerja. Jangan deploy, push, merge, atau mengubah data produksi.

## 2. Scope yang boleh dikerjakan

Fokus hanya pada halaman `/` dan komponen visual yang tampil di halaman tersebut:
- Hero: judul, deskripsi, foto/slider, dan CTA.
- Pengumuman terbaru dan akses cepat.
- Sekilas sekolah dan fakta resmi yang datanya tersedia.
- Preview program/kompetensi aktif, berita, agenda, galeri, dan FAQ yang memang tersedia.
- CTA/banner SPMB yang statusnya berasal dari konfigurasi aplikasi.
- Responsivitas, aksesibilitas, performa gambar, serta metadata homepage jika diperlukan.
- Styling homepage untuk header/navigasi dan footer hanya jika aman serta sepenuhnya dibatasi `.page-home`; jangan mengubah markup atau behavior globalnya.

Section tanpa data CMS/profil yang valid harus disembunyikan atau menggunakan empty state yang sudah sesuai. Jangan membuat konten pengganti.

## 3. Peta kode aktual (path dari repository root `smatalmuminofficial/`)

- Route `/`: `routes/web.php` → `HomeController::index()`.
- Controller: `app/Controllers/Site/HomeController.php`.
- View: `app/Views/site/home.php`.
- Shared data: `app/Controllers/Site/SiteController.php`.
- Shared layout: `app/Views/layouts/public.php`.
- Public CSS: `public/assets/css/site.css`.
- Public JS: `public/assets/js/site.js`.

Periksa `git status --short`, branch, diff aktif, caller/route, dan data flow sebelum mengedit. Jangan menimpa pekerjaan pengguna.

## 4. Kontrak yang wajib dipertahankan

Jangan mengubah nama, tipe, arti, atau sumber data berikut tanpa alasan teknis yang terbukti dan laporan dampak:
- HomeController: `heroTitle`, `heroLead`, `welcome`, `welcomePage`, `news`, `announcements`, `agenda`, `gallery`, `faqs`, `programs`, `profile`, `heroSlides`.
- SiteController shared data: `profile`, `spmb`, `settings`, `navPages`, `profilePages`, `informationPages`, `currentPath`, `user`, `maintenance`, SEO metadata, JSON-LD, dan data bersama layout lainnya.
- Rute/slug yang dipakai homepage: `/profil`, `/spmb`, `/cbt`, `/berita`, `/agenda`, `/galeri`, `/faq`, `/kontak`, `/portal`, serta detail route yang sudah terdaftar.
- CTA SPMB tetap berasal dari `SchoolProfile::spmb()`/shared data dan konfigurasi periode. Jangan hardcode tahun, tanggal, status, kuota, atau label.
- Hero slides mengutamakan cover galeri yang sudah diterbitkan; fallback ilustrasi bermerek yang sudah ada harus tetap berfungsi.
- Dukungan pengguna login, portal, role, session, current path, menu aktif, maintenance note, SEO, dan JSON-LD harus tetap utuh.

## 5. Batas keras — jangan disentuh

- Jangan refactor halaman Profil, Informasi, Berita, Agenda, Galeri, FAQ, Kontak, SPMB, CBT, Portal, Login, Dashboard, atau CMS.
- Jangan mengubah business logic SPMB/CBT, autentikasi, session, role, CSRF, upload, service/repository, database/schema/migration/seeder.
- Jangan mengubah route, URL, redirect, kontrak controller, atau struktur data CMS.
- **Jangan mengubah markup `app/Views/layouts/public.php`.** Layout ini digunakan semua halaman publik. Bila markup bersama perlu diubah, STOP dan usulkan task terpisah dengan daftar dampak.
- `site.css`/`site.js` digunakan lintas halaman. CSS baru harus dibatasi di bawah `.page-home`; jangan mengubah token global, `:root`, `body`, atau selector lintas halaman.
- Jangan menambah framework, library, Composer/npm dependency, font eksternal, atau layanan pihak ketiga.
- Jangan membuat fitur baru yang tidak diperlukan.
- Jangan membuat statistik, testimoni, profil, fasilitas, prestasi, foto, kutipan, jadwal, atau klaim sekolah fiktif.
- Jangan menyalin layout, teks, logo, foto, atau aset benchmark.
- Jangan deploy, push, merge, atau mengubah data produksi.

## 6. Arahan visual

Ikuti `refactor-v2.0/docs/design.md` untuk arah visual homepage dan `docs/design.md` di root repository untuk token/komponen bersama.

Arah: **modern Islamic editorial** — clean, tegas, autentik, berkarakter pesantren, bukan portal administrasi atau template sekolah generik.

- Identitas sekolah adalah fokus; CBT salah satu layanan, bukan brand utama homepage.
- Dominan hijau brand, putih/off-white, dan netral hangat secukupnya.
- Gunakan foto sekolah/santri/pembelajaran/asrama/masjid/kegiatan yang benar-benar tersedia dan disetujui.
- Hero: satu pesan utama, satu foto kontekstual, deskripsi ringkas, maksimal dua CTA dengan satu CTA utama.
- Hindari slider otomatis bila tidak memberi manfaat nyata; jangan menghapus slider sebelum perilaku dan sumber data diperiksa.
- Variasikan ritme section. Jangan menjadikan semua section sebagai grid kartu tiga kolom.
- Gunakan whitespace, tipografi yang tegas, alignment rapi, divider seperlunya, dan radius sederhana.
- Desain mobile secara khusus; jangan hanya mengecilkan desktop.

Dilarang: gradient besar, glow, glassmorphism, blob/floating shapes, shadow tebal, card grid berulang, ikon dekoratif pada setiap item, badge/angka/microcopy pseudo-teknis tanpa fungsi, ilustrasi vektor generik, foto AI/stock seolah dokumentasi sekolah, parallax/scroll gimmick, hover berlebihan, dan font/library tambahan tanpa kebutuhan.

## 7. Referensi benchmark (maksimal dua)

Gunakan hanya dua referensi boarding school di `refactor-v2.0/docs/ai-refactor/06-REFERENCES.md`:
1. Al Binaa Islamic Boarding School — `https://albinaa.sch.id/`
2. Al Wafi International Islamic Boarding School — `https://www.al-wafi.sch.id/`

Pelajari pola informasi, suasana, dan komposisi; jangan menyalin visual atau konten. Buat tabel ringkas maksimal tiga pola. Jangan meneliti benchmark tambahan pada task ini.

## 8. Workflow implementasi

1. **Preflight:** cek branch, `git status --short`, diff, route `/`, view, layout, CSS/JS bersama, test environment, dan baseline homepage.
2. **Audit cepat:** maksimal 10 masalah paling berdampak, masing-masing dengan bukti file/selector/route/screenshot/langkah reproduksi.
3. **Rencana:** maksimal 5 langkah dan daftar file yang akan disentuh. Target ideal ≤5 file source.
4. **Implementasi:** ubah homepage saja. Utamakan `home.php` dan `.page-home` di `site.css`; controller/JS hanya bila kebutuhan terbukti.
5. **Verifikasi:** lint PHP yang berubah, full PHPUnit bila database test tersedia, tautan/asset, console/network, serta desktop/mobile bila browser tersedia.
6. **Review diff:** `git diff --check`, `git diff --name-only`; pastikan halaman non-home tidak berubah.
7. **Laporan:** ikuti `refactor-v2.0/docs/ai-refactor/04-WORKFLOW-AND-OUTPUT.md`.

Jika ketergantungan mengharuskan perubahan layout publik, route, database, business logic, atau modul lain, jangan memperluas scope. STOP dan laporkan task terpisah.

## 9. Acceptance criteria

### Konten dan alur
- [ ] Identitas/nama sekolah jelas pada viewport pertama.
- [ ] Pengunjung memahami sekolah dari fakta dan konten resmi yang tersedia.
- [ ] CTA SPMB mengikuti status aktual; tidak hardcode tahun/tanggal/status.
- [ ] Portal tetap mudah ditemukan dan berfungsi untuk guest serta user login.
- [ ] Berita, agenda, program, galeri, FAQ, dan kontak tampil hanya dari data valid.
- [ ] CTA/kartu homepage menuju route yang benar; tidak ada dead link.
- [ ] Tidak ada data, gambar, testimoni, atau klaim rekaan.

### UI/UX dan aksesibilitas
- [ ] Tidak ada horizontal overflow pada lebar 360 px dan 390 px.
- [ ] Tampilan diperiksa pada 360/390/768/1024/1366 px jika alat tersedia.
- [ ] Hierarki heading valid; gambar informatif memiliki alt sesuai konteks.
- [ ] Kontrol dapat digunakan dengan keyboard; focus state terlihat.
- [ ] Slider memiliki fallback tanpa JavaScript dan menghormati `prefers-reduced-motion`.
- [ ] Target sentuh mobile memadai.

### Teknis dan regresi
- [ ] PHP yang berubah lolos `php -l`.
- [ ] Tidak ada error PHP/JS baru, 404 asset, atau error console akibat perubahan.
- [ ] Tidak ada perubahan route, schema/database, SPMB, CBT, autentikasi, atau shared layout.
- [ ] Tidak ada regresi visual/behavior pada halaman non-home.
- [ ] `git diff --check` lolos dan file berubah tetap dalam scope.
- [ ] Tidak ada deploy/push/merge.

## 10. Output wajib

1. Ringkasan baseline dan temuan (maksimal 10; P0–P4).
2. Ringkasan keputusan desain dan maksimal dua referensi.
3. Daftar file berubah beserta alasan.
4. Screenshot sebelum/sesudah desktop dan mobile jika tersedia.
5. Acceptance criteria PASS/FAIL/NOT RUN dengan bukti.
6. Perintah test yang benar-benar dijalankan dan hasilnya.
7. Risiko tersisa dan rollback.
8. Konfirmasi eksplisit apakah halaman lain, shared layout, SPMB, CBT, database, dan deployment disentuh.

**STOP CONDITION:** Perubahan yang membutuhkan shared layout, route, database, autentikasi, SPMB, CBT, portal, atau CMS tidak boleh dilakukan di LP-01.
