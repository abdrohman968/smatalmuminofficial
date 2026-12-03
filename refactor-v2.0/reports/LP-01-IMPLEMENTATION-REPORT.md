# LP-01 — Implementation Report (Visual Redesign)

**Task:** LP-01-VISUAL-REDESIGN — homepage publik `/`
**Arah visual:** Modern Islamic Editorial
**Tanggal implementasi/QA:** 3 Desember 2026
**Branch:** `main`
**Baseline commit:** `21101da`
**Mode:** Implementasi dan pengujian lokal. Tidak ada commit, push, merge, deploy, atau perubahan database/konfigurasi.
**Status:** Implementasi selesai secara lokal; menunggu review manusia. Full PHPUnit belum hijau karena kegagalan di area yang tidak diubah LP-01.

---

## 1. Ringkasan implementasi

Homepage `/` dirombak dari komposisi kartu yang seragam menjadi halaman editorial dengan hierarki yang lebih tegas:

- Hero menjadi editorial split: teks identitas di kiri, panel identitas faktual di kanan.
- Slider ilustrasi lama tidak lagi menjadi visual utama. Slider hanya dirender jika galeri terbit memiliki cover dan `$heroSlides` tersedia.
- Section program, galeri, berita, dan agenda hanya dirender jika data CMS valid.
- Program `UMUM` difilter dan tidak ditampilkan sebagai program pendidikan.
- Section kontak dirampingkan; footer tetap menjadi sumber kontak lengkap.
- Header dan footer hanya di-styling melalui selector `.page-home`; markup shared tidak diubah.
- Seluruh aturan CSS baru berada di bawah `.page-home` dan tidak mengubah token global.

Semua 10 keputusan desain final pada `LP-01-VISUAL-REDESIGN — IMPLEMENTATION PHASE.md` diterapkan. Tidak ada foto AI/stock, statistik, fasilitas, prestasi, atau klaim sekolah baru.

---

## 2. File yang berubah

| File | Status | Perubahan |
|---|---|---|
| `app/Views/site/home.php` | **Diubah** | Markup hero split, strip pengumuman, indeks akses, identitas/fakta, section conditional, SPMB band, FAQ dua kolom, kontak ringkas. |
| `public/assets/css/site.css` | **Diubah** | Blok styling `.page-home` untuk layout, tipografi, warna, responsif, focus, dan reduced-motion. |
| `refactor-v2.0/reports/LP-01-IMPLEMENTATION-REPORT.md` | **Diperbarui** | Laporan ini. |

Diff source LP-01:

```text
app/Views/site/home.php     389 insertions, 388 deletions
public/assets/css/site.css  810 insertions,  46 deletions
```

**Tidak diubah oleh LP-01:**

- `app/Views/layouts/public.php`
- `app/Views/site/_post-card.php`
- `public/assets/js/site.js`
- `app/Controllers/Site/HomeController.php`
- `routes/web.php`, database, konfigurasi, authentication/session, SPMB, CBT, dan dashboard

**Perubahan lain yang sudah ada di working tree dan tidak disentuh/di-revert:**

- `app/Controllers/StudentExamController.php`
- `app/Views/layouts/student.php`
- `docs/ACCOUNTS.md`

`docs/ACCOUNTS.md` tidak dibuka, dikutip, atau disertakan dalam laporan ini.

---

## 3. Perubahan visual dari desain lama

| Area | Sebelum | Sesudah |
|---|---|---|
| Hero | Teks + slider tiga ilustrasi SVG sebagai visual utama. | Editorial split; panel identitas hijau gelap berisi moto dan alamat. Slider hanya muncul jika ada foto galeri terbit. |
| CTA | CTA SPMB berulang di header, hero, strip status, dan banner. | Satu CTA utama di hero dan satu SPMB band di bawah; CTA sekunder hanya “Kenali sekolah”. |
| Akses cepat | Empat kartu gelap seragam dengan ilustrasi dan nomor pseudo-teknis. | Indeks akses empat kolom dengan garis tipis, label kecil, judul, deskripsi singkat, dan panah teks. |
| Identitas | Kartu “Sekilas sekolah” dan kotak fakta. | Pull quote moto di kiri, paragraf faktual dan ledger fakta bergaris di kanan. |
| Program | Kartu program termasuk label teknis `UMUM`. | Daftar editorial; `UMUM` difilter; section hilang jika tidak ada program bermakna. |
| Galeri | Grid kartu album. | Satu foto utama 16:10 dan dua foto pendukung; section hilang jika tidak ada cover. |
| Berita/agenda | Section kartu terpisah dan empty state besar. | Berita utama + dua pendukung; agenda menjadi daftar; section hilang jika datanya kosong. |
| SPMB | Banner dengan gradient dekoratif. | Satu band hijau struktural dengan status, tahun, alur lima langkah, dan dua CTA dari data SPMB. |
| FAQ | Daftar kartu satu kolom. | Dua kolom: pengantar di kiri, `<details>` di kanan. |
| Kontak | Blok kontak panjang mendekati isi footer. | Band ringkas berisi alamat, peta, telepon, email, WhatsApp, dan tautan `/kontak`. |
| Header/footer | Styling existing. | Hanya spacing/warna/typography melalui `.page-home`; markup tetap. |

Tidak ada gradient besar, glassmorphism, `backdrop-filter`, atau shadow tebal pada komposisi baru. Aksen marigold dipakai terbatas pada penanda kecil.

---

## 4. Layout per section

| Urutan | Section | Layout | Kondisi render |
|---:|---|---|---|
| 1 | Hero | Dua kolom di desktop; copy dan panel/foto bertumpuk di mobile. H1 memakai `$heroTitle` penuh tanpa pemaksaan satu baris. | Selalu. Panel identitas hanya jika tidak ada foto hero dan moto/alamat tersedia. |
| 2 | Pengumuman terbaru | Strip satu baris dengan label, judul, dan panah. Judul boleh membungkus. | Hanya jika `$announcements[0]` ada. |
| 3 | Indeks akses | Empat kolom desktop, daftar bergaris di mobile. Tujuan: SPMB, CBT, Berita, Kontak. | Selalu. |
| 4 | Identitas & fakta | Dua kolom asimetris; pull quote moto di kiri, paragraf dan ledger fakta di kanan. | Selalu; fakta dan paragraf mengikuti ketersediaan data. |
| 5 | Program | Judul dan pengantar di kiri, daftar program bergaris di kanan. | Hanya jika `$programList` tidak kosong setelah filter `UMUM`. |
| 6 | Dokumentasi sekolah | Satu foto featured + dua foto pendukung; caption judul dan tanggal. | Hanya jika ada album dengan `cover_path` dan `title`. |
| 7 | Berita & agenda | Berita utama (kartu pertama) + dua kartu pendukung; agenda sebagai daftar. | Section hanya jika `$newsItems` atau `$agendaItems` ada. |
| 8 | SPMB band | Dua kolom: status/alur dan CTA; daftar lima langkah. | Selalu, mengikuti data `SchoolProfile::spmb()`. |
| 9 | FAQ | Dua kolom: pengantar dan daftar `<details>`. | Hanya jika `$faqs` tidak kosong. |
| 10 | Kontak | Dua kolom: ajakan di kiri, baris kontak dan tautan `/kontak` di kanan. | Selalu; baris kontak conditional. |
| 11 | Header/footer | Markup shared; hanya CSS `.page-home`. | Selalu. |

Di 360–768 px, hero, identitas, program, berita, SPMB, FAQ, dan kontak menjadi satu kolom. Fakta identitas menjadi 2×2, CTA menjadi full-width, dan grid memakai `minmax(0, 1fr)` untuk mencegah overflow.

---

## 5. Data CMS yang digunakan

| Sumber | Pemakaian | Kondisi lokal saat QA |
|---|---|---|
| `profile` | Nama, short name, moto, alamat, kota/provinsi, tahun berdiri, akreditasi, NPSN, kepala sekolah, telepon, email, WhatsApp, maps. | Terisi. |
| `settings` / controller fallback | `home_hero_title`, `home_hero_lead`, `home_welcome`, tahun ajaran. | Hero title/lead memakai fallback controller; `home_welcome` kosong. |
| `spmb` | Status aktif, tahun, periode, badge, label/href CTA primer dan sekunder. | Aktif; tahun `2027`. |
| `announcements` | Pengumuman terbaru di strip. | 0 terbit; 1 draft tidak dirender. |
| `welcome` / `welcomePage` | Paragraf identitas dan tautan sambutan. | Kosong; paragraf disusun dari fakta resmi. |
| `programs` | Daftar program setelah filter `UMUM`. | 1 data `UMUM`; tidak tampil. |
| `gallery` | Cover hero dan section dokumentasi. | 0 album terbit. |
| `heroSlides` | Slide hero foto. | Fallback SVG dari controller tidak dipakai karena tidak ada cover galeri. |
| `news` | Maksimal 3 berita; kartu pertama menjadi featured. | 0 berita terbit. |
| `agenda` | Maksimal 4 agenda. | 0 agenda terbit. |
| `faqs` | FAQ SPMB aktif. | 3 FAQ aktif. |

Tidak ada query, field CMS, route, atau kontrak controller baru. Semua escaping tetap memakai `$e()`.

---

## 6. Section yang disembunyikan

| Section | Alasan pada data lokal | Perilaku |
|---|---|---|
| Hero foto/slider | 0 album galeri dengan cover. | Panel identitas faktual ditampilkan; tidak ada slider ilustrasi. |
| Pengumuman terbaru | Tidak ada pengumuman terbit. | Strip tidak dirender. |
| Program pendidikan | Satu-satunya data adalah `UMUM/Umum`. | Difilter; section tidak dirender. |
| Dokumentasi sekolah | Tidak ada album dengan cover valid. | Section tidak dirender. |
| Berita & agenda | 0 berita dan 0 agenda terbit. | Section `home-updates` tidak dirender. |

Render HTTP homepage lokal mengonfirmasi `home-programs = 0`, `home-campus = 0`, dan `home-updates = 0`. Tidak ada kartu kosong atau empty state besar.

---

## 7. Hasil pengujian

| Test | Status | Bukti / catatan |
|---|---|---|
| `php -l app/Views/site/home.php` | **PASS** | `No syntax errors detected.` |
| `php -l` pada controller/layout/partial yang tidak diubah | **PASS** | `HomeController.php`, `layouts/public.php`, `_post-card.php` tanpa syntax error. |
| Audit scope CSS | **PASS** | Blok LP-01: 134 rule, **0 selector unscoped**, kurung `140/140`, tanpa `!important`, tanpa `:root`. |
| `git diff --check` | **PASS** | Tidak ada whitespace error; hanya warning normal LF/CRLF Windows. |
| HTTP homepage lokal | **PASS** | `http://smatalmuminofficial.test/` → 200, 20.582 byte, satu `<h1>`, tanpa `Fatal error`/`Warning`/`Notice`. |
| Render CMS kosong | **PASS** | Panel identitas tampil; program/galeri/berita/agenda tersembunyi; FAQ dan SPMB tampil. |
| Fixture berisi data (DOM browser) | **PASS** | Chrome headless + CDP: slider 2 slide, 3 berita, 3 album, 2 program setelah `UMUM` difilter, 2 agenda, 5 baris kontak, 0 broken image. |
| Slider next/prev | **PASS** | Klik next: slide 0 → 1 dan dot 0 → 1. |
| Keyboard slider | **PASS** | Synthetic `ArrowLeft`: slide 1 → 0 dan dot 1 → 0; `tabindex="0"` pada slider. |
| Single-photo hero | **PASS (code path)** | Kontrol hanya dirender jika `$slideCount > 1`; `site.js` berhenti lebih awal jika slide `< 2`, sehingga tidak ada inisialisasi slider. |
| Overflow homepage 1440/1024/768/390 | **PASS** | `mainOverflowing = []`; `scrollWidth = clientWidth`. |
| Overflow homepage 360 | **FAIL — shared header** | Viewport 360, dokumen 374. Elemen: `.header-actions [282,374]` dan `.menu-toggle [332,374]`; `mainOverflowing = []`. Berasal dari header shared, bukan section homepage. |
| Broken image | **PASS** | 0 gambar rusak pada render kosong, fixture, dan regresi. |
| Link homepage | **PASS** | Link internal 200. `/spmb/daftar` dan `/spmb/status` redirect 302 ke `/ppdb/register` dan `/ppdb/check` sesuai route lama. |
| Regresi 15 rute publik @1440 & @390 | **PASS** | Semua 200; tanpa overflow di `main`; 0 elemen homepage pada halaman non-home; 0 broken image. |
| Full PHPUnit | **FAIL — tidak terkait LP-01** | Run 1: 1 kegagalan tes Monitoring yang lolos saat diisolasi. Run 2: `447 tests, 2440 assertions, 4 failures` di `WordQuestionImportServiceTest`. Kelas yang sama juga gagal saat diisolasi; tidak ada perubahan LP-01 pada `app/Services`, `tests`, atau database. |
| Review visual subjektif | **NOT RUN** | Model sesi ini tidak dapat membaca input gambar. Screenshot disediakan untuk review manusia. |
| Lighthouse/axe | **NOT RUN** | Di luar pengujian yang dijalankan pada task ini. |
| Triage target sentuh <44 px | **NOT RUN** | Audit menghitung 30–36 target kecil per viewport; belum ditriase per elemen dan tidak diklaim PASS. |

**Kesimpulan pengujian:** integrasi homepage, conditional CMS, scope CSS, dan regresi halaman publik lolos. Dua hal belum memenuhi acceptance: overflow 14 px di 360 px dari header shared (task terpisah) dan full PHPUnit yang belum hijau karena tes impor Word/Monitoring yang tidak terkait.

---

## 8. Screenshot

Direktori: `refactor-v2.0/reports/screenshots/LP-01/`

Render homepage dengan CMS lokal (section conditional kosong):

- `lp01-redesign-1440-full.png`, `lp01-redesign-1440-top.png`
- `lp01-redesign-1024-full.png`, `lp01-redesign-1024-top.png`
- `lp01-redesign-768-full.png`, `lp01-redesign-768-top.png`
- `lp01-redesign-390-full.png`, `lp01-redesign-390-top.png`
- `lp01-redesign-360-full.png`, `lp01-redesign-360-top.png`
- `lp01-redesign-regression-profil-1440-top.png`
- `lp01-redesign-metrics.json`

Render fixture berisi data (hanya di memori browser; **bukan konten/DB situs**):

- `lp01-fixture-1440-full.png`
- `lp01-fixture-390-full.png`
- `lp01-fixture-360-full.png`
- `lp01-fixture-browser-metrics.json`

Fixture memakai aset ilustrasi yang sudah ada di repo untuk menguji tata letak dan slider. Fixture tidak pernah disimpan ke database atau ditampilkan sebagai dokumentasi sekolah.

Screenshot 360 full-page tercatat 374 px karena overflow header shared. Screenshot top-viewport tetap menunjukkan layout pada viewport 360 px.

---

## 9. Risiko integrasi yang tersisa

| Risiko | Severity | Mitigasi / catatan |
|---|---:|---|
| Tidak ada foto dokumentasi autentik | P2 | Hero memakai panel identitas. Saat album dengan cover diunggah lewat CMS, gate `$hasPhotoHero` otomatis mengaktifkan hero foto tanpa rewrite. |
| CMS lokal kosong | P2 | Program/galeri/berita/agenda tidak tampil di situs lokal. Perlu QA dengan data CMS nyata sebelum acceptance final. |
| Overflow 14 px di 360 px | P2 | Berasal dari `.header-actions`/`.menu-toggle` di shared header; bukan section homepage. Perbaikan header adalah task shared terpisah. |
| Full PHPUnit belum hijau | P2 | Kegagalan di `WordQuestionImportServiceTest` dan satu tes Monitoring; tidak ada file terkait yang diubah LP-01. Perlu diselesaikan sebagai isu terpisah. |
| Cache-buster asset shared | P3 | `site.css?v=20261119a` berada di layout read-only. Setelah deploy, pastikan cache di-busting melalui mekanisme terpisah. |
| Review visual manusia belum dilakukan | P2 | Screenshot 5 viewport tersedia; perlu persetujuan manusia sebelum final. |
| Fixture bukan data CMS nyata | P3 | Fixture hanya memvalidasi layout dan JavaScript; bukan bukti kualitas konten atau foto sekolah. |
| Target sentuh <44 px belum ditriase | P3 | Audit menghitung 30–36 elemen; perlu audit aksesibilitas terpisah untuk memastikan asalnya. |
| Inline `onerror` fallback | P3 | Fungsional, tetapi CSP yang lebih ketat di masa depan dapat memblokirnya. |
| Single-photo runtime belum diuji browser | P3 | Jalur static sudah dijaga oleh markup kontrol dan guard `slides.length < 2` di `site.js`; uji fixture satu foto disarankan saat data tersedia. |

Tidak ada perubahan pada route, session, CSRF, auth, SPMB logic, CBT, atau database. Tidak ada risiko migrasi.

---

## 10. Catatan integrasi

- **CMS:** `$profile`, `$spmb`, `$heroTitle`, `$heroLead`, `$welcome`, `$welcomePage`, `$news`, `$announcements`, `$agenda`, `$gallery`, `$heroSlides`, `$faqs`, dan `$programs` tetap memakai kontrak yang sama.
- **Slider:** `data-hero-slider`, `data-slide`, `data-hero-dot`, `data-hero-prev`, dan `data-hero-next` dipertahankan; `site.js` tidak diubah.
- **Berita:** `_post-card.php` dipakai ulang tanpa perubahan; kartu pertama dibuat featured melalui CSS homepage.
- **Header/footer:** markup shared tidak berubah; hanya selector `.page-home .site-header` dan `.page-home .site-footer`.
- **Aksesibilitas:** satu H1, heading berurutan, alt galeri memakai `cover_alt` atau judul album, tombol slider memiliki `aria-label`, `aria-current`, dan `aria-hidden` dikelola JavaScript existing.
- **Keamanan:** seluruh output dinamis tetap melalui `$e()`; tidak ada output raw baru.
- **Database/auth/config/deploy:** tidak ada perubahan.

---

## 11. Rollback

Rollback LP-01 hanya memerlukan pengembalian dua file source ke baseline:

- `app/Views/site/home.php`
- `public/assets/css/site.css`

Tidak ada migrasi, route, konfigurasi, atau data yang perlu dibatalkan. Screenshot dan laporan adalah artefak QA.

---

## 12. Follow-up di luar LP-01

1. **LP-FU-01 (P2):** perbaiki overflow header 360 px di shared layout; uji 320/360/375.
2. **LP-FU-02 (P2):** selesaikan kegagalan/flakiness `WordQuestionImportServiceTest` dan tes Monitoring.
3. **LP-FU-03 (P3):** unggah foto dokumentasi autentik lewat CMS, lalu uji hero slider dan section galeri dengan data nyata.
4. **LP-FU-04 (P3):** review visual manusia dan Lighthouse/axe setelah header 360 diperbaiki.
5. **LP-FU-05 (P3):** audit target sentuh <44 px dan cache-busting asset shared.

---

## 13. Desain Akhir — Design Direction Finalization

**Tanggal:** 3 Desember 2026
**Sumber:** `refactor-v2.0/DESIGN DIRECTION UPDATE — LP-01.md`
**Keputusan task turunan:** `refactor-v2.0/LP-01-DESIGN_DIRECTION_FINALIZATION.md`
**Status:** **Disetujui sebagai arah desain final; tidak diperlukan perubahan source code tambahan.**

### Keputusan desain

Desain **Modern Islamic Editorial** untuk LP-01 telah disetujui sebagai acuan desain final setelah evaluasi terhadap `DESIGN DIRECTION UPDATE — LP-01.md`.

- **70%** Al Binaa Islamic Boarding School: identitas visual, suasana/atmosfer, fotografi, tipografi, dan arah warna.
- **30%** Al Wafi International Islamic Boarding School: UI modern, tata letak modular, penyampaian program, fasilitas kampus, CTA, dan user experience.

Karakter target: modern dan kekinian, clean dan profesional, warm institutional, photo-driven, editorial typography, dynamic but not excessive. Pola website modern yang familiar juga dapat diterima.

Hasil evaluasi terhadap implementasi LP-01 saat ini:

| Aspek | Hasil |
|---|---|
| Forest green, warm ivory, white, dan muted gold | **Sesuai** |
| Editorial typography | **Sesuai** |
| Variasi layout antar-section | **Sesuai** |
| Modern, clean, profesional | **Sesuai** secara struktural |
| Photo-driven hero + green overlay + headline kuat | **Terhambat data** — belum ada foto dokumentasi autentik; hero memakai panel identitas fakta. |
| Program, fasilitas, kampus life, berita, dan SPMB | **Sebagian** — conditional rendering sudah benar; fasilitas memerlukan data CMS resmi. |
| Hindari gradient/glassmorphism berlebihan | **Sesuai** |
| Konsistensi header/tombol/modal | **Sesuai terbatas** — styling hanya melalui `.page-home`; modal shared tidak diubah sesuai batas LP-01. |

Keputusan pengembangan lebih lanjut: **pertahankan implementasi saat ini**. Tidak ada rewrite atau perubahan CSS tambahan dari update arah desain ini.

### Future enhancements

1. **Hero Photography Enhancement:** siapkan penguatan green overlay; sesuaikan ukuran headline dan caption dengan fotografi; aktifkan saat foto dokumentasi resmi tersedia.
2. **Program Modular Enhancement:** gunakan layout modular yang lebih dinamis; jangan tampilkan program default tanpa informasi bermakna; implementasikan setelah data program valid tersedia.
3. **Campus Life & Facilities:** menunggu dokumentasi foto dan sumber informasi resmi; tidak boleh membuat konten rekaan.
4. **Shared Header:** overflow 360 px tetap task terpisah; jangan mengubah shared header dalam pekerjaan LP-01.

### Kebutuhan aset

- Foto dokumentasi autentik resmi diperlukan untuk mengaktifkan visual photo-driven hero; sebelum ketersediaan, hero tetap memakai panel identitas fakta yang sudah diimplementasikan.

### Keputusan task ini

`LP-01-DESIGN_DIRECTION_FINALIZATION.md` menetapkan untuk **mempertahankan implementasi LP-01 saat ini**, **memperbarui dokumentasi** dengan bagian ini, dan **berhenti** setelah dokumentasi diperbarui.

---

## 14. Stop condition

Implementasi dan QA lokal LP-01 berhenti di titik ini. Tidak ada commit, push, merge, deploy, atau pekerjaan pada menu/halaman lain. Menunggu review manusia dan keputuhan terpisah untuk item follow-up.
