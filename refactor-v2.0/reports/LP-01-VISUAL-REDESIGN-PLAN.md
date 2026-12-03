# LP-01 — Visual Redesign Plan

**Task:** LP-01-VISUAL-REDESIGN — Modern Islamic Editorial homepage  
**Phase:** DESIGN PLANNING ONLY  
**Date:** 3 Desember 2026  
**Branch:** `main`  
**Baseline commit:** `21101da`  
**Scope:** Halaman publik `/` saja  
**Status:** Menunggu approval. Tidak ada source code, database, route, layout, atau aset yang diubah.

---

## Ringkasan eksekutif

Homepage saat ini sudah memiliki fondasi teknis yang baik: data berasal dari CMS, CTA SPMB dinamis, slider punya kontrol keyboard, dan CSS sudah mulai di-scope ke `.page-home`. Namun arah visualnya masih terasa seperti **kumpulan kartu dan section seragam**, bukan website sekolah/pesantren yang punya karakter editorial.

Temuan paling menentukan: **repo dan database lokal tidak memiliki satu pun foto dokumentasi sekolah**. Yang tersedia hanya logo/branding, avatar pengguna, dan lima ilustrasi SVG. Database lokal juga tidak memiliki berita, galeri, atau agenda yang sudah terbit. Karena itu rencana ini tidak boleh bergantung pada foto atau konten yang belum ada.

Rekomendasi utama:

1. Redesain hero menjadi **editorial split**: teks identitas di kiri, panel identitas faktual di kanan. Panel ini berubah menjadi slider foto **hanya jika** galeri terbit sudah memiliki cover.
2. Ganti kartu akses cepat dan kartu program dengan **daftar/indeks editorial** yang lebih tenang, tanpa nomor pseudo-teknis dan tanpa ilustrasi dekoratif.
3. Pakai **satu CTA SPMB utama** yang mengikuti status aktual; kurangi pengulangan CTA di hero, header, dan banner.
4. Tampilkan program, kehidupan sekolah, berita, dan agenda **hanya jika datanya ada**. Untuk data lokal saat ini, homepage tetap utuh dengan identitas, fakta resmi, FAQ SPMB, dan kontak.
5. Pertahankan sistem lama: `home.php`, `site.css`, shared layout, route, CMS, SPMB, CBT, auth, dan `_post-card.php` tidak diubah strukturnya. Perubahan visual dibatasi pada `home.php` dan blok `.page-home` di `site.css`.

Dokumen ini **tidak mengimplementasikan** apa pun. STOP condition berlaku sampai ada approval.

---

## A. Visual Benchmark Analysis

Referensi dibatasi dua: Al Binaa Islamic Boarding School dan Al Wafi International Islamic Boarding School. Yang diambil adalah prinsip komposisi dan penyampaian informasi, bukan layout, foto, logo, teks, atau identitas mereka.

| Pola yang diamati | Mengapa relevan | Adaptasi untuk SMA Terpadu Al-Mu'min | Yang tidak diadopsi |
|---|---|---|---|
| **Al Binaa** menempatkan foto kampus/pesantren sebagai konteks hero, dipadukan dengan hijau dan bidang netral hangat, lalu menurunkan fakta institusi dan pilar pendidikan. | Homepage sekolah perlu terasa seperti tempat nyata, bukan company profile generik. Foto dan fakta resmi membantu orientasi pengunjung. | Gunakan foto sekolah **jika sudah ada** di galeri terbit. Jika belum, ganti dengan panel identitas faktual: moto, alamat, NPSN, akreditasi, tahun berdiri, dan kepala sekolah. Pertahankan palet hijau hangat yang sudah ada. | Angka statistik, klaim prestasi, foto, dan struktur pilar Al Binaa. Jangan membuat angka atau foto pengganti. |
| **Al Binaa dan Al Wafi** menyusun cerita secara vertikal dengan ritme berbeda: identitas, program, kehidupan santri/fasilitas, berita, lalu CTA pendaftaran. Tidak semua section berbentuk kartu. | Ritme section yang bervariasi membuat halaman terasa editorial dan mudah dipindai, bukan dashboard. | Susun urutan: hero → indeks akses → identitas/fakta → program (jika ada) → kehidupan/galeri (jika ada) → berita/agenda (jika ada) → SPMB → FAQ → kontak. Variasikan split layout, daftar bergaris, foto lebar, dan pull quote. | Struktur jenjang, label program, foto, dan narasi Al Binaa/Al Wafi. Jangan membuat section yang datanya tidak tersedia. |
| **Al Wafi** mengelompokkan profil, program, fasilitas, kehidupan kampus, alumni, dan pendaftaran; CTA pendaftaran dan lokasi/kontak dibuat jelas. | Pengunjung tua/wali membutuhkan jalur informasi yang jelas: sekolah ini apa, programnya apa, bagaimana mendaftar, dan ke mana harus menghubungi. | Pertahankan pengelompokan informasi, tetapi hanya untuk data yang ada: `profile`, `programs`, `gallery`, `news`, `agenda`, `faqs`, `spmb`, dan kontak. Section alumni/prestasi/fasilitas tidak dibuat karena belum ada sumber datanya. | Halaman alumni, statistik, fasilitas, dan klaim yang tidak tersedia di CMS. Jangan menyalin copywriting atau aset. |

Catatan metodologis: Al Wafi adalah aplikasi client-rendered; HTML awal hanya shell. Analisis pola menggunakan dokumentasi referensi proyek dan teks publik yang termuat di bundle situsnya. Tidak ada aset benchmark yang disalin.

---

## B. Current Design Problems

Prioritas mengikuti skala governance. Tidak ada P0/P1; ini pekerjaan visual/UX P2–P3.

| # | Prioritas | Temuan | Bukti | Dampak |
|---|---|---|---|---|
| 1 | P2 | Hero tidak memiliki foto autentik. Ketika galeri kosong, hero menampilkan tiga ilustrasi SVG sebagai slide utama. | `app/Controllers/Site/HomeController.php:118-146`; `app/Views/site/home.php:82-115`; database lokal: 0 galeri terbit; render lokal memuat 10 referensi `hero-*.svg`. | Hero terasa seperti template dan tidak menunjukkan sekolah nyata. Bertentangan dengan arah “hero berbasis fotografi”. |
| 2 | P2 | Section program menampilkan satu kartu dengan label teknis “Kode program: UMUM”. | `app/Views/site/home.php:272-293`; `majors` lokal hanya `UMUM/Umum`; render lokal `hub-grid` = 1. | Section besar terasa kosong dan pseudo-teknis; tidak membantu calon murid. |
| 3 | P2 | CTA SPMB muncul berulang: header, hero actions, strip status di bawah hero, dan banner SPMB. | `app/Views/layouts/public.php:204`; `app/Views/site/home.php:70-73,142-161,381-404`. | Hierarki tindakan melemah; pengunjung melihat ajakan yang sama empat kali. |
| 4 | P2 | Akses cepat berupa empat kartu gelap seragam dengan gambar SVG, nomor `01–04`, dan panah dekoratif. | `app/Views/site/home.php:177-214`; `public/assets/css/site.css:1144-1243`. | Mengulang pola card grid, memakai angka pseudo-teknis, dan menambah beban visual tanpa memperkuat identitas. |
| 5 | P2 | Hampir semua section memakai ritme `.section`/`.section-soft` dan grid tiga kolom yang sama. | `public/assets/css/site.css:758-804,1361-1369,2798-2802`; urutan section di `home.php`. | Halaman monoton, terasa seperti kumpulan komponen dashboard, bukan editorial. |
| 6 | P2 | Hero masih memakai gradient, `backdrop-filter: blur`, dan shadow; override LP-01 sebelumnya hanya menambah radius/aspect ratio. | `public/assets/css/site.css:990-999,1033-1046,1059-1071,3372-3461`. | Belum menjadi redesain; masih ada efek kaca/glow yang dilarang arah desain. |
| 7 | P2 | “Sekilas sekolah” memakai paragraf fallback generik ketika `home_welcome` kosong dan halaman sambutan belum terbit. | `app/Views/site/home.php:223-227`; database lokal: `home_welcome` kosong, halaman `/profil/sambutan-kepala-sekolah` berstatus draft. | Tidak menceritakan sekolah secara konkret; peluang memakai fakta resmi dan moto terbuang. |
| 8 | P3 | Header cukup padat: enam item navigasi, pencarian, portal, CTA SPMB, dan tombol menu. | `app/Views/layouts/public.php:46-53,199-207`; `site.css:3080-3092,3175-3177`. | Pada layar menengah terasa ramai; perlu perbaikan spacing/prioritas visual, bukan perubahan markup. |
| 9 | P3 | Judul pengumuman dipaksa satu baris dengan ellipsis. | `public/assets/css/site.css:1522-1529`. | Judul panjang tidak terbaca utuh, terutama di mobile. |
| 10 | P3 | Alt galeri bisa kosong; gambar `_post-card.php` tidak punya `width`/`height`. | `app/Views/site/home.php:425`; `app/Views/site/_post-card.php:24-28`. | Aksesibilitas dan CLS belum optimal. `_post-card.php` tidak boleh diubah pada LP-01; perbaikan alt bisa dilakukan di view homepage. |

**Catatan:** pemeriksaan visual subjektif dari screenshot **NOT RUN** karena model sesi ini tidak mendukung input gambar. Screenshot QA lama tetap tersedia di `refactor-v2.0/reports/screenshots/LP-01/`, tetapi temuan di atas berbasis DOM, CSS, data CMS, dan render HTTP lokal (status 200, 487 baris HTML).

---

## C. Proposed Homepage Architecture

### Prinsip

1. **Sekolah dulu, layanan kemudian.** Identitas, fakta, dan cerita sekolah menjadi fokus; CBT adalah salah satu layanan, bukan brand utama.
2. **Satu tindakan utama.** CTA SPMB mengikuti status aktual; CTA sekunder hanya “Kenali Sekolah”.
3. **Editorial, bukan dashboard.** Gunakan komposisi asimetris, garis tipis, whitespace, foto lebar, dan tipografi tegas; hindari kartu berulang.
4. **Jujur pada data.** Section tanpa data valid disembunyikan atau memakai empty state ringkas. Tidak ada foto AI/stock, statistik, fasilitas, atau testimoni rekaan.
5. **Mobile-first.** Hierarki, crop, CTA, dan jarak section dirancang untuk 360–390 px terlebih dahulu.

### Wireframe konseptual — desktop

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ HEADER (shared, scoped CSS)                                                  │
│ Brand sekolah        Beranda Profil Informasi SPMB CBT Kontak   Portal  CTA  │
├──────────────────────────────────────────────────────────────────────────────┤
│ HERO                                                                         │
│ ┌───────────────────────────────────────┬──────────────────────────────────┐ │
│ │ Eyebrow: SPMB 2027 / status           │ FOTO SEKOLAH (jika ada)          │ │
│ │ H1 identitas sekolah                  │ atau PANEL IDENTITAS:            │ │
│ │ Lead 1–2 baris                        │ moto / alamat / NPSN /           │ │
│ │ [Daftar SPMB 2027] [Kenali Sekolah]   │ akreditasi / tahun berdiri       │ │
│ │ Status SPMB ringkas                   │                                  │ │
│ └───────────────────────────────────────┴──────────────────────────────────┘ │
├──────────────────────────────────────────────────────────────────────────────┤
│ INDEKS AKSES: SPMB · CBT · Berita · Kontak (garis tipis, tanpa kartu)        │
├──────────────────────────────────────────────────────────────────────────────┤
│ IDENTITAS: pull quote moto | paragraf faktual + daftar fakta resmi           │
├──────────────────────────────────────────────────────────────────────────────┤
│ PROGRAM (hanya jika data program bermakna tersedia)                          │
├──────────────────────────────────────────────────────────────────────────────┤
│ KEHIDUPAN SEKOLAH (hanya jika galeri terbit memiliki foto)                   │
├──────────────────────────────────────────────────────────────────────────────┤
│ KABAR & AGENDA (hanya jika berita/agenda/pengumuman terbit)                  │
├──────────────────────────────────────────────────────────────────────────────┤
│ SPMB: status + tahun + periode + alur + CTA                                  │
├──────────────────────────────────────────────────────────────────────────────┤
│ FAQ SPMB (details/summary, dua kolom)                                        │
├──────────────────────────────────────────────────────────────────────────────┤
│ KONTAK: alamat, peta, telepon/email/WhatsApp, CTA                            │
├──────────────────────────────────────────────────────────────────────────────┤
│ FOOTER (shared, scoped CSS)                                                  │
└──────────────────────────────────────────────────────────────────────────────┘
```

### Wireframe konseptual — mobile 360–390 px

```text
┌──────────────────────────────┐
│ Brand            [menu]      │
├──────────────────────────────┤
│ Eyebrow status SPMB          │
│ H1 identitas sekolah         │
│ Lead ringkas                 │
│ [ Daftar SPMB ] (full width) │
│ [ Kenali Sekolah ]           │
│ Status SPMB ringkas          │
│ ┌──────────────────────────┐ │
│ │ Panel identitas / foto   │ │
│ │ (di bawah teks)          │ │
│ └──────────────────────────┘ │
├──────────────────────────────┤
│ SPMB · CBT                   │
│ Berita · Kontak              │
├──────────────────────────────┤
│ Pull quote moto              │
│ Paragraf faktual             │
│ Fakta 2 x 2                  │
├──────────────────────────────┤
│ Program (jika ada)           │
│ Kehidupan (jika ada foto)    │
│ Kabar & agenda (jika ada)    │
├──────────────────────────────┤
│ SPMB: status, periode, alur  │
│ CTA full width               │
├──────────────────────────────┤
│ FAQ accordion                │
├──────────────────────────────┤
│ Kontak stacked               │
├──────────────────────────────┤
│ Footer                       │
└──────────────────────────────┘
```

### Urutan section dan kondisi render

| Urutan | Section | Sumber data | Kondisi render | Tujuan |
|---:|---|---|---|---|
| 1 | Header | `profile`, `navPages`, `spmb`, `user` (shared) | Selalu | Navigasi sederhana; portal tetap ditemukan. |
| 2 | Hero | `heroTitle`, `heroLead`, `profile`, `spmb`, `gallery`, `heroSlides` | Selalu | Identitas sekolah dan CTA utama dalam viewport pertama. |
| 3 | Pengumuman terbaru | `announcements[0]` | Hanya jika ada | Informasi mendesak tanpa membuat section besar. |
| 4 | Indeks akses | route statis `/spmb`, `/cbt`, `/berita`, `/kontak` | Selalu | Jalur cepat tanpa kartu dekoratif. |
| 5 | Identitas & fakta | `profile`, `welcome`, `welcomePage`, `facts` | Selalu | Menjelaskan sekolah dengan moto dan fakta resmi. |
| 6 | Program | `programs` | Hanya jika data program memadai | Menampilkan program/kurikulum yang benar-benar terdaftar. |
| 7 | Kehidupan sekolah | `gallery` | Hanya jika ada album dengan cover | Menunjukkan dokumentasi autentik. |
| 8 | Kabar & agenda | `news`, `agenda`, `announcements` | Hanya jika ada data terbit | Informasi terbaru dan kegiatan. |
| 9 | CTA SPMB | `spmb` | Selalu | Satu ajakan utama yang mengikuti status aktual. |
| 10 | FAQ | `faqs` | Hanya jika ada FAQ aktif | Menjawab pertanyaan SPMB yang sering muncul. |
| 11 | Kontak | `profile`, `SchoolProfile::*` | Selalu | Kontak resmi dan lokasi. |
| 12 | Footer | shared layout | Selalu | Informasi institusi dan navigasi. |

**Keputusan penting:** untuk dataset lokal saat ini (0 berita/galeri/agenda, 1 program `UMUM`), section 6–8 tidak akan tampil sebagai section penuh. Homepage tetap diisi oleh hero, indeks akses, identitas/fakta, CTA SPMB, FAQ (3 pertanyaan aktif), dan kontak. Ini disengaja agar tidak ada konten atau foto palsu.

---

## D. Section-by-Section Redesign

### 1. Header

- Markup shared **tidak diubah**. Hanya styling `.page-home .site-header` yang di-scope.
- Pertahankan brand, navigasi, pencarian, portal, CTA SPMB, dan tombol menu.
- Rapikan kepadatan dengan spacing, ukuran label, dan garis bawah tipis; jangan menyembunyikan portal.
- Di mobile, brand + tombol menu tetap menjadi fokus; CTA SPMB di header boleh tetap tersembunyi mengikuti aturan CSS yang ada.
- Jika ingin mengubah urutan/hapus item, itu perubahan markup shared → **STOP**, ajukan task terpisah.

### 2. Hero

- Ganti komposisi dua kolom “teks + slider ilustrasi” menjadi **editorial split**:
  - Kiri: eyebrow status SPMB/tahun ajaran, H1, lead, dua CTA, status ringkas.
  - Kanan: foto sekolah jika galeri terbit punya cover; jika tidak, **panel identitas** dengan moto, alamat, dan fakta resmi.
- Hapus strip `hero-spmb` terpisah; status SPMB dipindahkan menjadi satu baris di bawah CTA. Banner SPMB tetap ada satu kali di bagian bawah.
- Jika ada 2–4 foto galeri: pertahankan slider yang sudah berfungsi (dots, panah, keyboard, pause saat hover/focus, `prefers-reduced-motion`). Jika hanya 1 foto: tampilkan statis tanpa kontrol. Jika 0 foto: jangan tampilkan slider ilustrasi.
- Fallback gambar rusak tetap boleh memakai ilustrasi bermerek yang sudah ada, tetapi bukan sebagai visual utama ketika tidak ada foto.
- H1 memakai `$heroTitle` dari setting; jangan hardcode nama/tahun. Hindari pemaksaan `white-space: nowrap` pada potongan judul; gunakan `text-wrap: balance` dan uji judul panjang.
- CTA utama memakai `$spmb['primary_label']`/`$spmb['primary_href']`; CTA sekunder `/profil`.

### 3. Pengumuman terbaru

- Hanya render jika `$latestAnnouncement !== null`.
- Bentuk: satu baris editorial dengan label kecil, judul, dan panah; bukan kartu besar.
- Jangan memaksa satu baris dengan ellipsis; izinkan judul membungkus maksimal dua baris di mobile.
- Link ke `/pengumuman/{slug}`.

### 4. Indeks akses

- Pertahankan empat tujuan: SPMB, CBT, Berita, Kontak.
- Hapus gambar SVG latar, nomor `01–04`, dan kartu gelap.
- Bentuk: empat kolom dengan garis atas, judul, satu baris deskripsi, dan panah teks. Di mobile menjadi dua kolom atau daftar bergaris.
- Ini bukan fitur baru; hanya penyajian ulang dari tautan yang sudah ada.

### 5. Identitas & fakta

- Layout dua kolom asimetris: pull quote moto di kiri, paragraf + daftar fakta di kanan.
- Sumber paragraf: `$welcomeText` bila tersedia; jika kosong, susun satu paragraf faktual dari data `profile` (tahun berdiri, kota, akreditasi) tanpa klaim tambahan.
- Fakta yang ditampilkan: NPSN, akreditasi, tahun berdiri, kepala sekolah — hanya jika nilainya tidak kosong.
- Ganti `.facts-strip` berbentuk kotak-kotak menjadi **ledger** bergaris: label kecil di atas, nilai besar, garis pemisah tipis.
- Link “Baca profil sekolah” ke `$welcomePage['path']` bila ada; jika tidak, `/profil`.

### 6. Program pendidikan

- Render section penuh hanya jika `$programs` memiliki data yang cukup (disarankan ≥2 program, atau satu program dengan informasi yang benar-benar deskriptif).
- Untuk dataset saat ini (`UMUM`), jangan tampilkan grid kartu. Cukup satu baris di area identitas: “Program yang tersedia: Umum” dengan tautan ke `/spmb#program`, atau sembunyikan section program.
- Jika data bertambah: layout editorial dua kolom, daftar program dengan garis pemisah, tanpa kartu seragam dan tanpa label “Kode program” sebagai ornamen.
- Jangan mengarang jurusan, kurikulum, atau konsentrasi.

### 7. Kehidupan sekolah / Campus life

- Hanya render jika `$gallery` berisi album dengan `cover_path` yang valid.
- Komposisi: satu foto besar (16:10 atau 4:3) + dua foto pendukung, caption judul album + tanggal, tautan ke `/galeri`.
- Alt text: `cover_alt`; jika kosong, gunakan judul album (perbaikan di view homepage, bukan `_post-card.php`).
- Jika tidak ada foto: section tidak ditampilkan. Jangan memakai placeholder besar atau foto benchmark.

### 8. Kabar & agenda

- Jika `$news` ada: tampilkan satu berita utama (featured) + dua berita pendukung. Manfaatkan markup `_post-card.php` yang sudah ada; jadikan kartu pertama featured lewat CSS `.page-home .post-grid .post-card:first-child`, tanpa mengubah partial.
- Jika `$agenda` ada: tampilkan daftar agenda di kolom samping atau di bawah berita; pertahankan format tanggal yang sudah ada.
- Jika `$announcements` ada: tampilkan strip pengumuman terbaru di atas section.
- Jika semuanya kosong: tampilkan satu empty state ringkas (satu kalimat + dua tautan) atau sembunyikan section; jangan mempertahankan kotak empty state besar yang sekarang.
- Jangan mengubah `_post-card.php`.

### 9. CTA SPMB

- Satu section besar dengan latar hijau struktural, bukan gradient dekoratif.
- Isi: label `SPMB`, H2 dengan tahun dari `$year` (jika ada), status dari `$spmb['badge']`, periode dari `$spmb['period']`, dua CTA dari data SPMB.
- Alur 5 langkah yang sudah ada di `home.php` dipertahankan sebagai daftar bernomor bergaris; jangan menambah tanggal/kuota yang tidak ada.
- Jika SPMB tutup, tetap tampil sebagai informasi (bukan CTA pendaftaran aktif); label/href mengikuti `SchoolProfile::spmb()`.
- Tidak ada hardcode tahun, tanggal, atau status.

### 10. FAQ

- Hanya render jika `$faqs !== []`; saat ini 3 FAQ SPMB aktif.
- Layout dua kolom: heading + penjelasan di kiri, daftar `<details>` di kanan.
- Pertahankan `<details>` agar tetap berfungsi tanpa JavaScript.
- Ganti tampilan kartu dengan garis pemisah; tambahkan indikator buka/tutup yang jelas dan focus-visible.

### 11. Kontak

- Ringkas menjadi satu band dua kolom: ajakan/kontak di kiri, alamat + peta + telepon/email/WhatsApp di kanan.
- Jangan menduplikasi seluruh daftar kontak footer; homepage cukup menampilkan kontak utama dan tautan ke `/kontak`.
- Gunakan `SchoolProfile::addressLine()`, `phone()`, `whatsappUrl()`, `profile['email']`, dan `profile['maps_url']`.
- Jika data kontak kosong, tampilkan pesan netral dan tautan formulir; jangan mengarang nomor.

### 12. Footer

- Markup shared tidak diubah.
- Hanya styling `.page-home .site-footer` (warna, spacing, tipografi) yang di-scope.
- Pastikan kontras dan tautan tetap sama; tidak ada perubahan route.

---

## E. Proposed Typography & Color Direction

### Tipografi

Font yang sudah dimuat tetap dipakai; **tidak ada font eksternal baru**.

| Peran | Font | Ukuran | Weight | Catatan |
|---|---|---|---|---|
| Display / H1 hero | Sora | `clamp(2.8rem, 6.4vw, 6rem)` desktop; `clamp(2.3rem, 10vw, 3.2rem)` mobile | 600–700 | Line-height 0.98–1.04; letter-spacing -0.03em; `text-wrap: balance`. |
| H2 section | Sora | `clamp(2rem, 4vw, 3.4rem)` | 600 | Maksimal 2 baris di desktop; jangan terlalu banyak judul besar. |
| H3 / item | Sora | 1.15–1.4rem | 600 | Untuk judul program/berita. |
| Body | Plus Jakarta Sans | 16–17px; 1rem mobile | 400 | Line-height 1.7; lebar paragraf 62–68ch. |
| Label/eyebrow | Plus Jakarta Sans | 11–12px | 700 | Uppercase; letter-spacing 0.14em; warna muted/accent. |
| Meta/tanggal | Plus Jakarta Sans | 12–13px | 500 | Jangan pakai warna terlalu pucat. |
| Tombol | Plus Jakarta Sans | 14–15px | 600 | Min-height 44px; gunakan `.btn` yang ada. |

Prinsip: hierarki datang dari skala, berat, dan ruang, bukan dari bayangan, gradient, atau ikon dekoratif. Pull quote moto memakai Sora 600 dengan tanda kutip tipografis dan garis aksen, bukan italic palsu.

### Warna

Gunakan token yang sudah ada di `site.css`; jangan mengubah `:root` atau token global.

| Peran | Token | Nilai | Penggunaan |
|---|---|---|---|
| Struktur gelap | `--forest-950` | `#043A2A` | Hero fallback, panel identitas, CTA SPMB. |
| Brand utama | `--forest-900` | `#07543C` | Section gelap, tombol primer. |
| Brand hover | `--forest-800` | `#0A6749` | Hover/link. |
| Kertas | `--paper` | `#F7F5EF` | Latar utama. |
| Kertas sekunder | `--paper-2` | `#F0EDE3` | Bidang penekanan, bukan seluruh halaman. |
| Teks | `--ink` | `#263746` | Body/heading di atas kertas. |
| Muted | `--muted` | `#5B6B79` | Metadata, deskripsi sekunder. |
| Garis | `--line` / `--line-strong` | `#DED9CB` / `#C8C2B1` | Pemisah editorial. |
| Aksen | `--accent` / `--accent-soft` | `#D8B45E` / `#F5E9C9` | Garis, eyebrow, highlight terbatas. |
| Aksen teks | `--accent-ink` | `#82600F` | Teks di atas `--accent-soft`. |

Aturan:

- Hijau gelap untuk bidang struktural, bukan untuk seluruh section.
- Aksen marigold hanya untuk penanda kecil, garis, atau hover; jangan untuk body text.
- Tidak ada gradient besar; gradient hanya overlay foto untuk keterbacaan caption.
- Tidak ada `backdrop-filter`, glow, glassmorphism, atau shadow tebal.
- Pastikan kontras teks di atas `--paper`, `--forest-900`, dan `--accent-soft`.
- Warna brand dari `theme_color` tetap dihormati; komponen harus bekerja dengan palet dinamis, bukan hardcode hijau tertentu.

---

## F. Photo Asset Inventory

### Yang tersedia di repo

| Aset | Lokasi | Jenis | Keputusan |
|---|---|---|---|
| Lima ilustrasi hero | `public/assets/img/hero/hero-spmb.svg`, `hero-cbt.svg`, `hero-informasi.svg`, `hero-profil.svg`, `hero-kontak.svg` | Ilustrasi vektor bermerek | Boleh sebagai fallback/error state; **bukan** visual utama hero. |
| Favicon | `public/assets/favicon.svg` | Ikon | Tetap. |
| Logo/branding | `storage/uploads/branding/b_df263fb159ed4aca629a56c30a6cea2e.png` (≈500 KB), `b_9ea3c9d0a3b8fa4eacd90e8b25fae551.png` (≈60 KB), `p_9da0cd264a2274d9d6c407ab2fb4e87c.png` (≈2,6 MB) | Logo/branding | Dipakai lewat setting; jangan hardcode. |
| Avatar | `storage/uploads/avatars/a_a9b57b662d2a060b7fb1ceecbb856f28.png` (≈1,5 MB) | Avatar pengguna | Tidak dipakai sebagai dokumentasi sekolah. |
| Screenshot QA | `refactor-v2.0/reports/screenshots/LP-01/*.png` | Artefak QA | Bukan aset konten; jangan dipakai di homepage. |

### Foto dokumentasi yang tersedia

**Tidak ada.** Pencarian seluruh repo (tanpa vendor/node_modules) tidak menemukan JPG/JPEG/WebP/GIF/AVIF dokumentasi sekolah. Database lokal juga tidak memiliki album galeri terbit.

### Kebutuhan foto agar arah “hero fotografi” terpenuhi

| Prioritas | Kebutuhan | Spesifikasi minimum | Sumber/izin |
|---:|---|---|---|
| 1 | Hero landscape: gedung sekolah, masjid, atau suasana belajar | 2000–2400 px lebar; rasio 3:2 atau 16:9; fokus aman untuk crop mobile | Dokumentasi resmi sekolah; izin publikasi. |
| 2 | Kehidupan sekolah: kegiatan belajar, tahfidz/keislaman, olahraga/organisasi | 4–8 foto; 1600 px lebar; 4:3 atau 3:2 | Galeri CMS; izin untuk wajah siswa atau crop tanpa wajah. |
| 3 | Fasilitas: kelas, lab, perpustakaan, asrama/masjid | 2–4 foto; 1600 px | Dokumentasi resmi. |
| 4 | Potret kepala sekolah | 800–1200 px; 4:5 | Foto resmi sekolah; hanya jika akan ditampilkan. |

Aturan:

- Jangan memakai foto benchmark, stok, atau AI yang seolah-olah dokumentasi sekolah.
- Upload lewat galeri/CMS agar `cover_path`, `cover_alt`, dan tanggal terisi.
- Kompres ke WebP/JPEG; sediakan `width`/`height`; hero pertama `fetchpriority="high"` dan `decoding="async"`; foto bawah fold `loading="lazy"`.
- Alt text harus menjelaskan konteks, bukan mengulang judul.
- Jika foto belum ada: gunakan panel identitas tipografis yang jujur dan sembunyikan section galeri.

---

## G. Existing CMS Data Mapping

| Variabel / sumber | Isi yang dipakai | Kondisi lokal saat ini | Section |
|---|---|---|---|
| `profile` (`SchoolProfile::all`) | Nama, short name, NPSN, akreditasi, tahun berdiri, kepala sekolah, moto, alamat, kota/provinsi, telepon, email, WhatsApp, maps, social | Terisi sebagian: NPSN `20227912`, akreditasi `B`, berdiri `2005`, moto `Hayatuna Kulluha Ibadah`, alamat Bandung; foto kepala sekolah kosong | Hero, identitas, fakta, kontak, footer |
| `settings` | `school_name`, `theme_color`, `logo_path`, `favicon_path`, `home_hero_title`, `home_hero_lead`, `home_welcome`, `academic_year_active`, `ppdb_*`, `maintenance_mode` | `home_hero_title`/`lead`/`welcome` kosong; tema `#099079`; tahun ajaran `2026/2027`; SPMB aktif 2026-11-14 s.d. 2027-07-26, tahun `2027` | Hero, identitas, CTA |
| `spmb` (`SchoolProfile::spmb`) | `active`, `enabled`, `start`, `end`, `year`, `period`, `badge`, `primary_*`, `secondary_*` | Aktif; primary `Daftar SPMB 2027` → `/spmb/daftar`; secondary `Cek Status Pendaftaran` → `/spmb/status` | Hero, CTA SPMB |
| `heroTitle` | Judul hero dari setting atau nama sekolah | Kosong → fallback nama sekolah | Hero |
| `heroLead` | Deskripsi hero dari setting atau fallback | Kosong → fallback deskripsi layanan | Hero |
| `welcome` | `home_welcome` atau body halaman sambutan | Kosong; halaman sambutan draft | Identitas |
| `welcomePage` | Halaman `/profil/sambutan-kepala-sekolah` yang published | `null` | Link identitas |
| `news` | 6 berita terbit terbaru | 0 | Kabar |
| `announcements` | 3 pengumuman terbit terbaru | 0 (1 draft) | Strip pengumuman |
| `agenda` | 4 agenda terbit mendatang | 0 | Agenda |
| `gallery` | 4 album galeri terbit terbaru | 0 | Hero foto, kehidupan sekolah |
| `heroSlides` | 4 cover galeri atau 3 fallback SVG | Fallback 3 SVG | Hero |
| `faqs` | 5 FAQ aktif scope `spmb` | 3 aktif | FAQ |
| `programs` (`MajorRepository::allActive`) | Program/jurusan aktif | 1: `UMUM` / `Umum` | Program |
| `navPages`, `profilePages`, `informationPages` | Menu shared layout | Hanya halaman published | Header/footer (tidak diubah) |
| `user`, `maintenance`, SEO, JSON-LD | Shared layout | Tidak berubah | Header/footer/meta |

**Aturan mapping:** semua variabel dan kontrak dipertahankan. Tidak ada penambahan query atau field CMS. Jika sebuah section butuh data baru, itu di luar LP-01 dan harus menjadi task terpisah.

---

## H. Proposed Component Structure

Semua class baru berada di bawah `.page-home` agar tidak memengaruhi halaman publik lain.

```text
.page-home
├── .site-header (shared markup; scoped CSS)
├── main
│   ├── section.home-hero
│   │   ├── .home-hero__copy
│   │   │   ├── .eyebrow
│   │   │   ├── h1.home-hero__title
│   │   │   ├── p.home-hero__lead
│   │   │   ├── .hero-actions (reuse)
│   │   │   └── .home-hero__status
│   │   └── .home-hero__media | .home-hero__identity
│   ├── .home-index
│   │   └── a.home-index__item × 4
│   ├── section.home-identity
│   │   ├── blockquote.home-quote
│   │   └── .home-identity__body + dl.home-facts
│   ├── section.home-program (conditional)
│   │   └── .home-program__list > .home-program__item
│   ├── section.home-campus (conditional)
│   │   └── .home-campus__grid > a.home-campus__item
│   ├── section.home-news (conditional)
│   │   ├── .home-news__feature (reuse .post-card)
│   │   └── .home-news__list + .home-agenda
│   ├── section.home-admission
│   │   ├── .home-admission__copy
│   │   └── .home-admission__steps
│   ├── section.home-faq
│   │   └── .faq-list > details.faq-item (reuse)
│   └── section.home-contact
│       ├── .home-contact__intro
│       └── .home-contact__details
└── .site-footer (shared markup; scoped CSS)
```

Komponen bersama yang dipakai ulang: `.container`, `.btn` (`btn-primary`, `btn-outline`, `btn-link`), `.eyebrow`, `.section-head`, `.post-card`, `.faq-item`, `.empty-state`, `.hero-actions`. Tidak membuat design system baru.

Prinsip CSS:

- Blok baru ditulis setelah blok LP-01 lama, seluruhnya berprefiks `.page-home`.
- Tidak mengubah `:root`, `body`, `a`, `h1–h5`, `.site-header`, `.site-footer`, atau selector global lain.
- Tidak memakai `!important` kecuali untuk override state yang benar-benar perlu.
- Gunakan `gap`, `clamp()`, `minmax(0, 1fr)`, `min-width: 0`, dan `overflow-wrap` untuk mencegah overflow.
- Hapus ketergantungan homepage pada `.quick-item`, `.hub-card`, dan `.gallery-card`; class tersebut tetap ada untuk halaman lain.

---

## I. Files That Will Be Modified

### Tahap perencanaan ini

| File | Status |
|---|---|
| `refactor-v2.0/reports/LP-01-VISUAL-REDESIGN-PLAN.md` | **Dibuat** (satu-satunya output). |
| Source code, CSS, JS, layout, route, database | **Tidak disentuh.** |

### Tahap implementasi setelah approval

| File | Perubahan yang diusulkan | Alasan |
|---|---|---|
| `app/Views/site/home.php` | Restrukturisasi markup homepage; conditional section; hero foto/identity; quick index; identity/facts; program/gallery/news; SPMB/FAQ/kontak. | Hanya view homepage; semua variabel controller dipertahankan. |
| `public/assets/css/site.css` | Tambah/ganti blok `.page-home` untuk tata letak, tipografi, warna, responsive, focus, reduced motion. | Styling homepage terisolasi; tidak mengubah token/global. |
| `app/Controllers/Site/HomeController.php` | **Tidak direncanakan berubah.** Jika implementasi benar-benar membutuhkan flag turunan (mis. `hasPhotoHero`), perubahan diminimalkan dan dilaporkan. | View dapat memeriksa `$gallery`/`heroSlides`; hindari perubahan kontrak. |
| `public/assets/js/site.js` | **Tidak direncanakan berubah.** Slider yang ada dipertahankan; fallback tanpa foto tidak merender slider. | Menghindari perubahan perilaku lintas halaman. |
| `app/Views/layouts/public.php` | **Dilarang berubah.** | Layout shared; task terpisah jika markup perlu diubah. |
| `app/Views/site/_post-card.php` | **Dilarang berubah.** | Partial shared; featured card dicapai lewat CSS. |
| `routes/web.php`, database, SPMB, CBT, auth, session | **Dilarang berubah.** | Di luar scope LP-01. |
| Aset foto | Tidak dibuat oleh agent; diunggah sekolah lewat CMS jika tersedia. | Tidak boleh memakai foto AI/stock/benchmark. |

Target diff implementasi: **2 file source** (`home.php`, `site.css`), jauh di bawah batas lima file.

---

## J. Integration & Regression Risks

| Risiko | Dampak | Mitigasi | Status |
|---|---|---|---|
| Tidak ada foto sekolah | Hero fotografi tidak bisa diwujudkan; desain bisa terasa teks-heavy. | Gunakan panel identitas faktual; sediakan gate foto; jangan memakai foto palsu. | Terbuka sampai foto tersedia. |
| CMS lokal hampir kosong | Section program/galeri/berita hilang; halaman bisa terasa pendek. | Conditional section + empty state ringkas; uji dengan data kosong dan data fixture. | Dapat dikendalikan. |
| CSS bocor ke halaman lain | Regresi visual di `/profil`, `/spmb`, `/cbt`, `/berita`, footer. | Semua aturan baru di bawah `.page-home`; uji halaman non-home; `git diff --name-only`. | Dapat dikendalikan. |
| Header/footer shared | Perubahan tampilan bisa memengaruhi semua halaman. | Hanya CSS scoped `.page-home`; markup tidak diubah; uji desktop/mobile. | Dapat dikendalikan. |
| Judul/nama sekolah panjang | Overflow atau pemotongan aneh di 360 px. | `text-wrap: balance`, `overflow-wrap`, uji judul panjang; hapus `nowrap` yang memaksa. | Dapat dikendalikan. |
| Warna tema dinamis | Hardcode hijau bisa bertabrakan dengan `theme_color` dari setting. | Gunakan variabel `--forest-*`, `--paper`, `--accent`; uji tema default dan tema aktif `#099079`. | Dapat dikendalikan. |
| Slider | Autoplay/controls bisa mengganggu atau tidak konsisten. | Hanya render jika ada ≥2 foto; hormati `prefers-reduced-motion`; pause saat hover/focus; uji keyboard. | Dapat dikendalikan. |
| Gambar tanpa dimensi | CLS dan layout shift. | Tambahkan `width`/`height` di view homepage; `loading="lazy"` untuk bawah fold; `fetchpriority="high"` untuk hero. | Dapat dikendalikan. |
| Konten dinamis berubah saat implementasi | Section bisa tiba-tiba muncul/hilang. | Uji dengan data kosong, 1 item, dan banyak item; jangan mengandalkan data lokal saja. | Dapat dikendalikan. |
| SEO/JSON-LD | Perubahan markup bisa memengaruhi metadata. | Tidak mengubah `metaTitle`, `metaDescription`, canonical, JSON-LD; verifikasi output head. | Dapat dikendalikan. |
| Portal/auth | Layout shared berubah tanpa sengaja. | Tidak menyentuh layout/auth; uji guest dan user login. | Dapat dikendalikan. |
| Konten tidak akurat | Klaim/fakta baru tanpa sumber. | Hanya tampilkan field CMS; tidak ada statistik/testimoni/fasilitas baru. | Dapat dikendalikan. |
| Rollback | Perubahan visual sulit dikembalikan. | Implementasi pada branch/commit kecil; rollback = revert dua file; tidak ada migrasi DB. | Dapat dikendalikan. |

---

## K. Responsive Design Strategy

| Breakpoint | Perilaku utama |
|---|---|
| **360 px** | Satu kolom; H1 2.3–2.8rem; CTA full width; indeks akses 2 kolom/daftar; fakta 2×2; gambar 4:5 atau 4:3; tidak ada horizontal scroll. |
| **390 px** | Sama seperti 360; beri ruang napas tambahan; pastikan judul panjang membungkus. |
| **640 px** | Indeks akses boleh 2×2; fakta 2×2; program/berita satu kolom; CTA tetap stack. |
| **768 px** | Tablet; hero copy di atas, media/identity di bawah; fakta 2×2; news featured + list vertikal; footer 1–2 kolom sesuai layout existing. |
| **1024 px** | Desktop awal; hero split; indeks 4 kolom; program dua kolom; news featured + list; CTA dua kolom. |
| **1280–1440 px** | Grid 12 kolom; hero 7/5 atau 6/6; maksimal `--container` 1180 px; whitespace lebih lega. |
| **1920 px** | Konten tetap dibatasi; jangan meregangkan teks; foto boleh lebih lebar tetapi caption tetap terbaca. |

Aturan mobile-first:

- Tulis CSS dasar untuk 360 px, lalu tambah `min-width` untuk layar lebih besar.
- Gunakan `clamp()` untuk tipografi dan spacing; hindari ukuran fixed yang menyebabkan overflow.
- Target sentuh minimal 44×44 px untuk tautan/aksi utama.
- Jangan mengandalkan hover untuk informasi; semua info penting tetap terlihat.
- Uji `prefers-reduced-motion`; slider dan transisi harus berhenti.
- Uji dengan nama sekolah panjang, judul berita panjang, dan alamat panjang.
- Tidak ada horizontal overflow; gunakan `min-width: 0` pada grid/flex child dan `overflow-wrap: anywhere` untuk email/URL.

---

## L. Acceptance Criteria

### Untuk fase perencanaan ini

- [x] Dokumen A–L lengkap dan memuat wireframe konseptual.
- [x] Tidak ada source code, CSS, JS, layout, route, database, atau aset yang diubah.
- [x] Temuan punya bukti file/selector/data.
- [x] Benchmark dibatasi dua referensi dan tidak menyalin aset/konten.
- [x] Data CMS lokal diaudit tanpa membuka `.env` atau data pribadi.
- [x] Risiko dan rollback dijelaskan.

### Untuk fase implementasi (setelah approval)

**Konten dan alur**
- [ ] Nama/identitas sekolah terlihat dalam viewport pertama.
- [ ] CTA SPMB memakai `SchoolProfile::spmb()`; tidak ada tahun/tanggal/status hardcode.
- [ ] Portal tetap ditemukan untuk guest dan user login.
- [ ] Program, galeri, berita, agenda, FAQ, dan kontak hanya tampil dari data valid.
- [ ] Tidak ada tautan mati; `/profil`, `/spmb`, `/cbt`, `/berita`, `/agenda`, `/galeri`, `/faq`, `/kontak`, `/portal` tetap berfungsi.
- [ ] Tidak ada foto/statistik/testimoni/klaim rekaan.

**UI/UX dan aksesibilitas**
- [ ] Tidak ada horizontal overflow pada 360/390/768/1024/1366 px.
- [ ] Hierarki heading valid; alt text informatif; gambar dekoratif memakai alt kosong.
- [ ] Fokus keyboard terlihat; target sentuh minimal 44 px.
- [ ] Slider hanya muncul jika ada ≥2 foto; fallback tanpa JS tetap menampilkan slide pertama.
- [ ] `prefers-reduced-motion` dihormati.
- [ ] Kontras teks memadai di atas paper, forest, dan accent-soft.

**Teknis dan regresi**
- [ ] `php -l` untuk file PHP yang berubah PASS.
- [ ] Full `php vendor/bin/phpunit` PASS (baseline terakhir: 447 tests, 2456 assertions).
- [ ] `git diff --check` PASS.
- [ ] `git diff --name-only` hanya berisi `app/Views/site/home.php` dan `public/assets/css/site.css` (plus report bila di-commit).
- [ ] Tidak ada perubahan `layouts/public.php`, `_post-card.php`, routes, database, SPMB, CBT, auth, session.
- [ ] Halaman non-home tidak mengalami regresi visual/behavior.
- [ ] Tidak ada deploy/push/merge.

---

## Rollback

- **Fase perencanaan:** hapus `refactor-v2.0/reports/LP-01-VISUAL-REDESIGN-PLAN.md`; tidak ada source yang perlu dipulihkan.
- **Fase implementasi:** revert commit yang hanya menyentuh `home.php` dan `site.css`; tidak ada migrasi database, route, atau data yang perlu dibatalkan.
- Jangan menggunakan `git reset --hard`, `git checkout .`, atau menghapus perubahan pengguna yang tidak terkait.

---

## Keputusan yang diminta sebelum implementasi

1. **Hero fallback:** setuju memakai panel identitas tipografis sampai foto sekolah tersedia, atau menunggu foto hero terlebih dahulu?
2. **Section conditional:** setuju menyembunyikan section program/galeri/berita/agenda jika data belum ada (termasuk program `UMUM` saat ini), tanpa membuat konten pengganti?
3. **Header/footer:** setuju hanya styling scoped `.page-home` tanpa mengubah markup shared?
4. **Kontak:** setuju merampingkan section kontak homepage dan membiarkan footer tetap memuat kontak lengkap?
5. **Foto:** apakah sekolah akan menyediakan foto dokumentasi (hero + kegiatan) untuk diunggah lewat CMS? Jika ya, sebutkan prioritas dan izin publikasinya.

**STOP.** Dokumen ini adalah rencana. Tidak ada implementasi, perubahan CSS, atau perubahan HTML/PHP sampai approval diberikan.
