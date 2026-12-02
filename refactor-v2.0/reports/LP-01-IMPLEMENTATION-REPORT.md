# LP-01 — Implementation Report (Landing Page Refactor)

**Task:** LP-01 — Refactor landing page `/` (homepage only) + LP-01-FIX-01 CSS scope correction  
**Date:** 2026-12-02 (implementation 2026-12-01, QA/fix update 2026-12-02)  
**Branch:** `main`  
**Mode:** Local implementation; no deploy/push/merge/DB/config change

## 1. Ringkasan implementasi

Implementasi LP-01 dibatasi pada homepage publik `/` dengan pendekatan **Modern Islamic Editorial**: hierarki visual lebih tegas, ritme section lebih tenang, dan perbaikan aksesibilitas/performa yang aman untuk scope homepage.

Perubahan utama:
- Hero: fallback media defensif, atribut dimensi, `decoding="async"`, `fetchpriority="high"` untuk slide pertama.
- Slider controls: target sentuh dot 44x44 dengan indikator visual tetap kecil melalui pseudo-element.
- Quick access: atribut dimensi gambar dekoratif untuk mengurangi CLS.
- Galeri homepage: fallback defensif ketika gambar CMS gagal dimuat.
- CSS homepage: override visual ditempatkan di bawah `.page-home`; selector slider pagination juga sudah di-scope ke `.page-home` pada LP-01-FIX-01.

**Tidak diubah:** `app/Views/layouts/public.php`, `app/Views/site/_post-card.php`, `public/assets/js/site.js`, logika/kon-trak data `HomeController`, routes, DB, auth/session, SPMB, CBT, portal, halaman publik lain, konfigurasi server, deployment.

## 2. Daftar file yang diubah

| File | Jenis | Alasan |
|---|---|---|
| `app/Views/site/home.php` | View homepage | Fallback hero image (`onerror`), `width/height/decoding/fetchpriority` pada hero dan quick media, fallback cover galeri. |
| `public/assets/css/site.css` | Shared public CSS (homepage-scoped) | `.hero-dot` 44x44; blok override `.page-home`; **LP-01-FIX-01**: seluruh selector `.hero-dots`/`.hero-dot` di-scope ke `.page-home`. |
| `refactor-v2.0/reports/LP-01-IMPLEMENTATION-REPORT.md` | Report | Laporan ini. |
| `refactor-v2.0/reports/LP-01-QA-REPORT.md` | Report | Hasil QA browser aktual. |
| `refactor-v2.0/reports/screenshots/LP-01/*.png` | QA artifact | Screenshot homepage 5 viewport + smoke Profil. |

**File tidak diubah:** `app/Views/layouts/public.php`, `app/Views/site/_post-card.php`, `public/assets/js/site.js`, `app/Controllers/Site/HomeController.php`, routes/DB/config/auth.

**Pre-existing working tree (tidak disentuh/direvert):** ` D visual/jadwal_baru.png`, ` D visual/style_bank_soal.png`, ` D visual/view_leger_nilai.png`, untracked `.agents/`, `AGENTS.md`, `refactor-v2.0/`.

## 3. Perubahan visual dan fungsional

| Area | Perubahan | Dampak |
|---|---|---|
| Hero media fallback (P1/F001) | `<img>` hero memiliki `src` fallback default dan `onerror` ke `/assets/img/hero/hero-informasi.svg`, plus `width/height/decoding`; slide pertama `fetchpriority="high"`. | Broken image above-the-fold dikurangi; tidak ada loop `onerror` karena handler dinull-kan lebih dulu. |
| Slider touch target (P3/F009) | `.hero-dot` 44x44; indikator visual 7px/20px dipindah ke `::before`. Arrow slider 44x44 pada mobile (<=760), 36x36 pada desktop. | Target sentuh slider mobile memenuhi 44px. |
| Hero editorial (P1) | Override `.page-home .hero*`: spacing, max-width judul, aspect ratio stage (4/3 desktop, 16/10 <=1080, 4/5 <=760), gradient strip SPMB, radius/border media. | Hierarki visual lebih editorial tanpa mengubah data/CTA. |
| Quick access CLS (P3/F005) | Quick media diberi `width/height/decoding="async"`. | Mengurangi risiko layout shift. |
| Galeri fallback (P2) | Cover galeri memiliki `onerror` yang menyembunyikan img dan menampilkan placeholder. | Tidak ada broken image pada kartu galeri **jika** galeri terisi. Saat QA, galeri CMS kosong sehingga jalur ini belum dapat diuji runtime. |
| Homepage scope (F004) | Semua override baru di bawah `.page-home` di akhir `site.css`. | Mengurangi risiko regresi halaman publik lain. |

## 4. LP-01-FIX-01 — CSS scope correction (QA-LP01-001)

**Sebelum:** `.hero-dots`, `.hero-dot`, `.hero-dot::before`, `.hero-dot:hover::before`, `.hero-dot.is-active::before` adalah selector global di `public/assets/css/site.css`.

**Sesudah:** seluruh selector tersebut menjadi:
- `.page-home .hero-dots`
- `.page-home .hero-dot`
- `.page-home .hero-dot::before`
- `.page-home .hero-dot:hover::before`
- `.page-home .hero-dot.is-active::before`

**Dipertahankan:** target sentuh 44x44, indikator visual 7px (aktif 20px), warna/transisi, markup slider, dan JavaScript slider. Tidak ada perubahan pada `site.js` atau layout bersama.

**Verifikasi:** homepage `body.class="page-home"`; computed `.hero-dot` = 44x44; `::before` aktif = 20px; seluruh 13 halaman publik lain memiliki 0 `.hero-dot`, sehingga scoping tidak memengaruhi halaman tersebut.

## 5. Bug yang diperbaiki

| ID Audit | Severity | Status | Catatan |
|---|---:|---|---|
| LP-01-F001 | P2 | **Fixed (defensif)** | Fallback `src` + `onerror` hero; fallback cover galeri. Kontrak data controller tidak berubah. |
| LP-01-F004 | P3 | **Fixed** | Override visual di-scope `.page-home`. |
| LP-01-F005 | P3 | **Fixed** | `width/height/decoding` pada quick media. |
| LP-01-F009 | P2 | **Fixed** | Dot slider 44x44 via pseudo-element. |
| QA-LP01-001 | P2 | **Fixed / Closed** | `.hero-dot` dan selector terkait sudah di-scope `.page-home` (LP-01-FIX-01). |
| QA-LP01-002 | P2 | **Closed / environment** | Virtual host `smatalmuminofficial.test` aktif (HTTP 200); QA browser dijalankan. |

## 6. Hasil pengujian

| Test | Status | Evidence / Alasan |
|---|---|---|
| `php -l app/Views/site/home.php` | **PASS** | "No syntax errors detected". |
| `php -l app/Controllers/Site/HomeController.php` | **PASS** | "No syntax errors detected" (file tidak diubah). |
| `git diff --check` | **PASS** | Tidak ada whitespace error; hanya warning LF/CRLF normal Windows. |
| `git diff --name-only` (source) | **PASS** | Hanya `app/Views/site/home.php` dan `public/assets/css/site.css`; pre-existing deleted `visual/*` tidak disentuh. |
| Virtual host lokal | **PASS** | `http://smatalmuminofficial.test/` → HTTP 200, title `SMA TERPADU AL-MU'MIN | Website Resmi Sekolah`. HTTPS self-signed tidak dipakai. |
| Browser QA homepage 360/390/768/1024/1440 | **PARTIAL — 4 PASS, 1 FAIL** | Chrome 158 headless + CDP. 390/768/1024/1440 tanpa overflow; **360 overflow horizontal 14px**. Detail di `LP-01-QA-REPORT.md`. |
| Hero image loaded | **PASS (browser)** | 3/3 hero image `complete=true`, `naturalWidth=210`; slide pertama `fetchpriority=high`, lainnya `lazy`. |
| Hero fallback | **PASS (browser fault injection)** | 404 dipaksa → `src=/assets/img/hero/hero-informasi.svg`, `is-fallback=true`, `onerror=null`; tidak ada loop. |
| Galeri fallback | **NOT RUN** | CMS galeri kosong (0 album/0 `.gallery-card`), markup fallback tidak dirender. |
| Slider navigation (next/prev/dot) | **PASS (browser)** | Next 0→1, dot terakhir→2, `aria-current` tepat 1, `aria-hidden` tepat 2. |
| Keyboard ArrowLeft/ArrowRight | **PASS (browser, synthetic key event)** | ArrowRight 1→2, ArrowLeft 2→1; slider `tabindex="0"`. |
| `prefers-reduced-motion` | **PASS (browser emulation)** | `matches=true`; index tetap 0 setelah 7,2 detik (interval autoplay 6,5 detik). |
| Touch target slider | **PASS (mobile)** | Dot 44x44 di semua viewport; arrow 44x44 di 360/390, 36x36 di >=768 (pointer desktop). |
| Console/network error homepage | **PASS (dengan catatan)** | Satu-satunya error adalah 404 injeksi QA yang disengaja; tidak ada exception/HTTP >=400 lain. |
| Link homepage | **PASS** | Link internal 200; `/spmb/daftar` dan `/spmb/status` 302 ke `/ppdb/register` dan `/ppdb/check` (redirect lama yang memang ada di route). |
| Regression 13 halaman publik @1440 & 390 | **PASS** | Semua 200, title benar, tanpa overflow, 0 `.hero-dot` di halaman non-home. |
| Empty-state homepage | **PASS (DOM/browser)** | Berita/agenda/pengumuman/galeri kosong dan empty-state tampil; hero (3 slide) dan FAQ (3 item) terisi. |
| Populated-state CMS (berita/galeri) | **NOT RUN** | Tidak ada data terbit; mengubah DB/CMS di luar izin task. |
| Review visual subjektif (estetika/komposisi) | **NOT RUN** | Screenshot berhasil dibuat, tetapi model sesi ini tidak mendukung input gambar. Screenshot disediakan untuk review manusia. |
| Full PHPUnit | **NOT RUN** | Task ini hanya mengubah CSS; baseline sebelumnya `OK (431 tests, 2353 assertions)` dan tidak ada PHP logic berubah. |

**Catatan penting:** QA tidak menemukan error baru akibat LP-01. Satu-satunya kegagalan responsif adalah overflow 14px pada 360px yang berasal dari header bersama (`.header-inner`/`.header-actions`) — area yang tidak diubah LP-01 dan sudah ada sebelum perubahan ini.

## 7. Screenshot

Tersedia di `refactor-v2.0/reports/screenshots/LP-01/`:
- `home-360-top.png`, `home-360-full.png`
- `home-390-top.png`, `home-390-full.png`
- `home-768-top.png`, `home-768-full.png`
- `home-1024-top.png`, `home-1024-full.png`
- `home-1440-top.png`, `home-1440-full.png`
- `regression-profil-1440-top.png`

Full-page 360 tercatat 374px lebar karena overflow header; top-viewport 360px menunjukkan tampilan visual 360px.

## 8. Risiko yang masih tersisa

| Risiko | Severity | Mitigasi / Catatan |
|---|---:|---|
| Overflow horizontal 14px di 360px; tombol menu terpotong sebagian | P2 | Berasal dari header bersama (`.header-inner`/`.header-actions`, brand 252px + actions 92px + gap 12px > container 324px). Bukan disebabkan LP-01. Perlu task terpisah karena menyentuh layout bersama. |
| Review visual subjektif belum dilakukan | P2 | Screenshot tersedia; perlu review manusia di 5 viewport sebelum final acceptance. |
| Galeri fallback belum teruji runtime | P3 | CMS galeri kosong. Uji ulang setelah ada album terbit. |
| Populated-state berita/agenda belum teruji | P3 | Sama; butuh data uji terpisah. |
| Focus trap/inert drawer & search, dropdown ARIA | P2/P3 | Carry-over LP-01-F002/F003; butuh `layouts/public.php`/`site.js` shared dan task terpisah. |
| Inline `onerror` pada fallback | P3 | Fungsional, tetapi CSP yang lebih ketat di masa depan dapat memblokirnya. |
| Cache-buster `site.css`/`site.js` hardcoded | P3 | Layout shared tidak diubah; perlu keputusan terpisah saat deploy. |
| Arrow slider desktop 36x36 | P3 | Mobile sudah 44x44; desktop memakai pointer. Bukan blocker. |

## 9. Catatan integrasi

- **CMS/data flow tetap:** `$heroSlides`, `$spmb`, `$news`, `$announcements`, `$agenda`, `$gallery`, `$faqs`, `$programs`, `$profile`, `$facts` tidak berubah kontraknya.
- **SPMB:** label/href dari `SchoolProfile::spmb()` dan data view tetap dinamis.
- **Routes/slugs:** tidak ada perubahan.
- **Shared components:** `_post-card.php` dan `layouts/public.php` tidak disentuh.
- **Aksesibilitas:** skip link, aria slider, keyboard handler, dan reduced-motion tetap berfungsi; dot target 44px.
- **Keamanan:** escaping `$e()` dipertahankan; tidak ada output raw baru.
- **DB/auth/session/config/deploy:** tidak ada perubahan.

## 10. Rollback

Jika diperlukan, rollback LP-01 cukup mengembalikan dua file source ke HEAD:
- `app/Views/site/home.php`
- `public/assets/css/site.css`

Tidak ada migrasi/DB/konfigurasi yang perlu dibalik. Screenshot dan report bersifat artefak QA.

## Follow-up (di luar LP-01, jangan dikerjakan pada task ini)

1. **LP-FU-01 (P2):** perbaiki overflow header 360px (shared layout) dan tambahkan regression check 320/360/375.
2. **LP-FU-02 (P2):** focus trap + inert/aria-hidden background untuk drawer/search (`layouts/public.php`, `site.js`).
3. **LP-FU-03 (P3):** semantik dropdown desktop (`aria-haspopup`, `aria-controls`, id menu).
4. **LP-FU-04 (P3):** uji galeri fallback + populated-state berita/agenda dengan data uji terisolasi.
5. **LP-FU-05 (P3):** evaluasi cache-busting/versioning asset shared.
6. **LP-FU-06 (P3):** review visual manusia + Lighthouse/axe setelah header 360 diperbaiki.

## Stop condition

Implementasi dan QA LP-01 berhenti di titik ini. Tidak ada refactor menu lain, tidak ada perubahan SPMB/CBT, tidak ada deploy/push/merge.
