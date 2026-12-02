# LP-01 — QA & Visual Verification Report

**Task:** LP-01 QA retry + LP-01-FIX-01 (CSS scope correction)  
**Date:** 2026-12-02  
**Branch:** `main`  
**Mode:** QA with one authorized CSS change (`.hero-dot` scoping). No DB, config, layout, JS, route, or feature changes. No deploy/push/merge.

## 0. Metode & environment

| Item | Hasil |
|---|---|
| Virtual host | `http://smatalmuminofficial.test/` → **HTTP 200** |
| Judul homepage | `SMA TERPADU AL-MU'MIN \| Website Resmi Sekolah` |
| HTTPS | Self-signed certificate tidak dipercaya; QA memakai HTTP lokal. Tidak ada perubahan konfigurasi. |
| Browser | Google Chrome **158.0.8127.37** (`--headless=new`) dikendalikan via Chrome DevTools Protocol |
| Screenshot | Tersimpan di `refactor-v2.0/reports/screenshots/LP-01/` |
| CSS fix | `.hero-dots`, `.hero-dot`, `::before`, `:hover::before`, `.is-active::before` di-scope ke `.page-home`; target 44x44 dipertahankan |
| Batasan review | Model sesi ini **tidak mendukung input gambar**. Screenshot dibuat dan disimpan, tetapi penilaian visual subjektif (estetika, komposisi, “terlihat bagus”) **NOT RUN**. Penilaian layout dilakukan lewat DOM metrics, computed style, dan overflow yang terukur. |

Tidak ada data produksi yang diubah. Pengujian empty/populated state hanya membaca kondisi CMS yang ada.

## 1. Visual QA

### 1.1 Metrik layout per viewport

| Viewport | Overflow horizontal | Header | H1 | Lead | Hero stage | Dot | Arrow | Status layout |
|---|---:|---:|---|---|---|---:|---:|---|
| 360×800 | **14px (FAIL)** | 71px | 39.6px / 39.6 | 15.3px / 26.775 | 322×402.5 (4:5) | 44×44 | 44×44 | **FAIL** — header melewati viewport |
| 390×844 | 0 | 71px | 42.9px / 42.9 | 15.3px / 26.775 | 352×440 (4:5) | 44×44 | 44×44 | PASS |
| 768×1024 | 0 | 83px | 38.4px / 38.4 | 15.3px / 26.775 | 718×448.8 (16:10) | 44×44 | 36×36 | PASS |
| 1024×768 | 0 | 83px | 51.2px / 51.2 | 15.3px / 26.775 | 758×473.8 (16:10) | 44×44 | 36×36 | PASS |
| 1440×900 | 0 | 83px | 69px / 69 | 18px / 31.5 | 528.2×396.1 (4:3) | 44×44 | 36×36 | PASS |

`body.class="page-home"` terkonfirmasi di semua viewport. Warna token yang terbaca: body `#F7F5EF`, ink `#263746`, accent `#D8B45E`.

### 1.2 Ritme section

Section tidak saling menimpa; batas section bersambung tepat.

| Viewport | Hero | Section 1 | Section 2 | Section 3 | Section 4 | Section 5 | Section 6 | Section 7 |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| 1440 | 690.3 | 300 | 379.9 | 474 | 383.2 | 506 | 486.3 | 587.8 |
| 360 | 1161.3 | 783.3 | 645 | 416.4 | 411 | 763.7 | 563.5 | 876.1 |

News/agenda/galeri saat QA berstatus kosong (0 kartu), sehingga tinggi section tersebut mencerminkan empty-state, bukan populated-state.

### 1.3 Hasil visual

| Item | Status | Bukti / catatan |
|---|---|---|
| Hero dan komposisi foto | **PASS (metrics)** + **NOT RUN (subjektif)** | 3 slide termuat; stage 4:3 desktop, 16:10 tablet, 4:5 mobile; screenshot tersedia. |
| Proporsi typography | **PASS (metrics)** | H1 39.6 → 42.9 → 51.2 → 69px; lead naik ke 18px di desktop; line-height 1.0 untuk H1 dan 1.75 untuk lead. |
| Header dan navigasi | **FAIL di 360px** | `.header-actions` right = 374.22px pada viewport visual 360px; tombol menu 42px terpotong ±14px. Lihat QA-LP01-005. |
| Spacing antar-section | **PASS (metrics)** | Section bersambung tanpa gap/overlap; lihat tabel 1.2. |
| Konsistensi warna | **PASS (metrics)** | Body/paper, ink, accent konsisten dengan token; tidak ada warna acak baru di luar token. |
| Slider dan dot navigation | **PASS** | 3 slide/3 dot; dot 44px; indikator aktif 20px; posisi kontrol tidak menutupi caption. |
| Berita dan galeri | **PASS (empty-state)** / **NOT RUN (populated)** | Empty-state “Belum ada berita atau agenda yang diterbitkan” tampil; 0 kartu berita/galeri. |
| CTA dan strip SPMB | **PASS (metrics)** | CTA hero, strip SPMB, status SPMB, dan label dinamis tetap dirender. |
| Footer | **PASS (metrics)** | Footer berada di akhir halaman; tidak ada overflow yang berasal dari footer. |
| Overflow horizontal | **FAIL hanya di 360px** | `scrollWidth=374`, `clientWidth=360`; halaman lain 0. |

**Kesimpulan visual:** kualitas visual tidak dapat dinilai secara subjektif oleh model ini. Secara terukur, 390/768/1024/1440 lolos; 360 gagal karena header bersama, bukan karena section homepage yang diubah LP-01. Screenshot aktual tersedia untuk review manusia.

## 2. Functional QA

| Test | Status | Evidence |
|---|---|---|
| Hero image berhasil dimuat | **PASS** | 3/3 `complete=true`; `naturalWidth=210`; slide 1 `fetchpriority=high`, slide 2–3 `loading=lazy`. |
| Hero fallback saat gambar gagal | **PASS** | 404 dipaksa pada gambar hero → `src=/assets/img/hero/hero-informasi.svg`, `.is-fallback=true`, `onerror=null`, `naturalWidth=210`. |
| Infinite onerror loop | **PASS** | Handler menetapkan `this.onerror=null` sebelum mengganti `src`; setelah fallback tidak ada error berulang. |
| Galeri fallback | **NOT RUN** | CMS galeri kosong (0 `.gallery-card`), sehingga markup fallback galeri tidak dirender. Tidak ada data uji yang diubah. |
| Navigasi slider (tombol next) | **PASS** | Indeks 0 → 1. |
| Navigasi keyboard ArrowRight | **PASS** | Indeks 1 → 2 setelah `keydown` pada slider (`tabindex=0`). |
| Navigasi keyboard ArrowLeft | **PASS** | Indeks 2 → 1. |
| Klik dot | **PASS** | Klik dot terakhir → indeks 2; tepat 1 `aria-current="true"`; tepat 2 slide `aria-hidden="true"`. |
| `prefers-reduced-motion` | **PASS** | Emulasi `reduce`: `matches=true`; indeks tetap 0 setelah 7,2 detik (autoplay interval 6,5 detik). |
| Touch target slider | **PASS (mobile)** | Dot 44×44 di semua viewport; arrow 44×44 di 360/390. Desktop 768+ arrow 36×36 (pointer device) — catatan P3. |
| Console error homepage | **PASS** | Hanya error 404 dari injeksi QA yang disengaja; tidak ada exception lain. |
| Network error homepage | **PASS** | Hanya 404 injeksi QA; tidak ada HTTP >=400 lain pada aset/homepage. |
| Link homepage | **PASS** | Semua link internal 200; `/spmb/daftar` → 302 `/ppdb/register`, `/spmb/status` → 302 `/ppdb/check` (redirect legacy yang memang ada). |
| Empty-state CMS | **PASS** | Homepage merender empty-state berita/agenda; hero dan FAQ tetap terisi. |
| Populated-state CMS | **NOT RUN** | Tidak ada berita/agenda/pengumuman/galeri terbit; mengubah data di luar izin. |

## 3. Regression QA

Smoke read-only pada 13 rute publik, masing-masing di 1440 dan 390:

`/profil`, `/informasi`, `/berita`, `/pengumuman`, `/agenda`, `/prestasi`, `/galeri`, `/faq`, `/kontak`, `/spmb`, `/cbt`, `/kebijakan-privasi`, `/cari`.

| Pemeriksaan | Status | Evidence |
|---|---|---|
| HTTP/title halaman | **PASS** | 13/13 rute mengembalikan halaman yang benar di kedua viewport. |
| Overflow horizontal | **PASS** | `overflow=false` di 1440 dan 390 untuk semua rute. |
| `.hero-dot` di halaman non-home | **PASS** | 0 elemen; scoping `.page-home` tidak bocor. |
| Shared layout/partial | **PASS** | Diff tidak menyentuh `layouts/public.php` atau `_post-card.php`. |
| JavaScript slider | **PASS** | `site.js` tidak diubah. |
| Visual regression Profil | **PASS (metrics)** + **NOT RUN (subjektif)** | Screenshot `regression-profil-1440-top.png`; tidak ada overflow, title benar. |

**Catatan:** karena `.hero-dot` sebelumnya global dan sekarang `.page-home`, halaman lain yang tidak memiliki hero slider tidak terpengaruh. `rg` menunjukkan kelas tersebut hanya dipakai di `home.php`.

## 4. Screenshot aktual

Direktori: `refactor-v2.0/reports/screenshots/LP-01/`

| File | Dimensi | Keterangan |
|---|---|---|
| `home-360-top.png` | 360×800 | Viewport 360; memperlihatkan clipping header |
| `home-360-full.png` | 374×6768 | Full page; lebar 374 karena overflow header |
| `home-390-top.png` | 390×844 | Viewport 390 |
| `home-390-full.png` | 390×6554 | Full page |
| `home-768-top.png` | 768×1024 | Tablet |
| `home-768-full.png` | 768×4539 | Full page |
| `home-1024-top.png` | 1024×768 | Laptop |
| `home-1024-full.png` | 1024×4867 | Full page |
| `home-1440-top.png` | 1440×900 | Desktop |
| `home-1440-full.png` | 1440×4304 | Full page |
| `regression-profil-1440-top.png` | 1440×900 | Smoke regression Profil |

## 5. Temuan berdasarkan severity

| ID | Severity | Status | Lokasi | Bukti | Dampak | Rekomendasi |
|---|---:|---|---|---|---|---|
| QA-LP01-001 | P2 | **Closed / Fixed** | `public/assets/css/site.css` | Selector `.hero-dots`/`.hero-dot`/pseudo/state sekarang `.page-home ...`; computed dot tetap 44×44. | Risiko kebocoran shared CSS dihilangkan. | — |
| QA-LP01-002 | P2 | **Closed** | Environment | `smatalmuminofficial.test` HTTP 200; QA browser berjalan. | QA tidak lagi blocked. | — |
| QA-LP01-005 | P2 | **Open (pre-existing)** | `layouts/public.php` + `site.css` `.header-inner`/`.header-actions` | 360px: `scrollWidth=374`, `clientWidth=360`, `.header-actions` right `374.22`, menu toggle 42px terpotong ±14px; brand 252.2 + gap 12 + actions 92 > container 324. Terjadi juga di 320–374. | Horizontal scroll dan tombol menu terpotong di ponsel kecil. | Task terpisah: izinkan brand menyusut/truncate, kurangi gap, atau sembunyikan pencarian di <=374. Jangan diperbaiki di LP-01 karena menyentuh layout bersama. |
| QA-LP01-003 | P3 | **Open** | `home.php` galeri `onerror` inline | Handler memakai inline JS + optional chaining. | Fungsional saat ini; CSP ketat di masa depan dapat memblokir. | Pertimbangkan delegasi JS/data-fallback saat hardening CSP. |
| QA-LP01-004 | P2 | **Open (carry-over)** | `layouts/public.php`, `site.js` | Focus trap/inert drawer & search, dropdown ARIA belum lengkap. | Gap aksesibilitas shared UI. | LP-FU-01/02, di luar LP-01. |
| QA-LP01-006 | P3 | **Open (test gap)** | Galeri homepage | CMS galeri 0 album; fallback tidak dirender. | Jalur fallback galeri belum terbukti runtime. | Uji dengan data uji terisolasi setelah ada album. |
| QA-LP01-007 | P3 | **Open (test gap)** | Berita/agenda/pengumuman homepage | 0 item terbit. | Populated-state belum teruji. | Uji dengan seed/data uji terpisah; jangan ubah produksi. |
| QA-LP01-008 | P3 | **Observation** | `.hero-arrow` | 44×44 di mobile, 36×36 di >=768. | Desktop memakai pointer; mobile sudah memenuhi 44px. | Tidak blocker; pertimbangkan 44px bila target sentuh tablet diinginkan. |
| QA-LP01-009 | P3 | **Observation** | Proses QA | Model tidak dapat membuka file PNG. | Review estetika belum dilakukan. | Review manusia memakai screenshot yang tersedia. |

**Tidak ada temuan P0/P1.**

## 6. Rekomendasi perbaikan

1. **Wajib sebelum final acceptance/deploy:** perbaiki overflow header 360px di task terpisah (shared layout). Target: `scrollWidth == clientWidth` di 320/360/375.
2. **Wajib sebelum final acceptance:** review manusia terhadap 11 screenshot (terutama 360-top, 390-top, 768-top, 1024-top, 1440-top dan full-page) untuk menilai komposisi, kontras, dan konsistensi visual.
3. Uji galeri fallback dan populated-state berita/agenda dengan data uji terisolasi (bukan produksi).
4. Lanjutkan follow-up aksesibilitas shared: focus trap drawer/search dan semantik dropdown.
5. Setelah header 360 diperbaiki, jalankan ulang QA 5 viewport + Lighthouse/axe dan update laporan.

## 7. Keputusan QA

**ACCEPT WITH MINOR ISSUES — untuk LP-01-FIX-01 dan perubahan homepage yang ada.**

Dengan kondisi:
- **360px responsive acceptance = FAIL** karena overflow 14px dari header bersama. Ini **pre-existing**, bukan disebabkan LP-01, tetapi tetap menghalangi kriteria responsif 360px.
- **Final LP-01 acceptance dan deploy ditangguhkan** sampai (a) header 360 diperbaiki dalam task terpisah, dan (b) review visual manusia terhadap screenshot selesai.
- Review visual subjektif oleh model ini **NOT RUN**; tidak ada klaim visual yang dibuat dari source code saja.

Setelah dua kondisi di atas terpenuhi dan QA diulang, status dapat dinaikkan menjadi **ACCEPT**.

---

*Tidak ada source/config/DB yang diubah selain CSS scope correction yang diminta. Tidak ada deploy.*
