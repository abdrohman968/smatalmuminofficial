# TASK: SHARED-HEADER-RESPONSIVE-01
## RESPONSIVE HEADER CORRECTION

Anda melanjutkan pengembangan website SMA Terpadu Al-Mu'min.

LP-01 Visual Redesign telah selesai secara lokal dan mendapatkan persetujuan visual sebagai baseline desain.

Saat ini terdapat satu masalah responsive yang belum terselesaikan.

## 1. BACA ATURAN

Baca:
- AGENTS.md
- refactor-v2.0/AGENTS.md
- docs/design.md
- refactor-v2.0/docs/design.md
- refactor-v2.0/docs/ai-refactor/00-START-HERE.md
- refactor-v2.0/reports/LP-01-QA-REPORT.md
- refactor-v2.0/reports/LP-01-IMPLEMENTATION-REPORT.md

Gunakan skill yang relevan jika tersedia.

## 2. MASALAH YANG HARUS DIPERBAIKI

Temuan sebelumnya:

- Viewport: 360px.
- Document scrollWidth: sekitar 374px.
- Overflow: sekitar 14px.
- Elemen yang terindikasi: `.header-actions` dan `.menu-toggle`.
- Masalah terjadi pada shared header, bukan section homepage.

Temuan ini sudah muncul dalam pengujian LP-01.

## 3. SCOPE

Periksa:
- `.header-inner`
- `.header-actions`
- `.menu-toggle`
- Logo sekolah.
- Navigasi desktop/mobile.
- Responsive breakpoint terkait.

Identifikasi penyebab sebenarnya sebelum mengubah kode.

Jangan langsung menggunakan `overflow-x: hidden` untuk menyembunyikan masalah.

## 4. ATURAN IMPLEMENTASI

1. Pertahankan desain header yang sudah ada.
2. Perbaiki hanya masalah layout responsive.
3. Jangan melakukan redesign header.
4. Jangan mengubah identitas visual.
5. Jangan mengubah struktur navigasi kecuali benar-benar diperlukan.
6. Pertahankan seluruh fungsi menu.
7. Pastikan logo dan tombol menu tidak terpotong.
8. Jangan memengaruhi hero dan section homepage.
9. Jangan mengubah SPMB, CBT, dashboard, atau database.
10. Jangan menyentuh perubahan lokal lain yang belum dikomit atau tersimpan di Git stash.

Perubahan source harus seminimal mungkin.

## 5. TESTING WAJIB

Uji minimal pada:

- 360px
- 390px
- 768px
- 1024px
- 1440px

Lakukan regression test terhadap homepage dan 13 halaman publik yang sebelumnya diuji.

Periksa:
- Horizontal overflow.
- Posisi logo.
- Tombol menu.
- Navigasi.
- Interaksi drawer.
- Console error.
- Tampilan header pada halaman Profil dan Informasi.

Bandingkan screenshot sebelum dan sesudah.

## 6. OUTPUT

Buat:

`refactor-v2.0/reports/SHARED-HEADER-RESPONSIVE-01-REPORT.md`

Sertakan:
- Penyebab masalah.
- File yang berubah.
- Perubahan yang dilakukan.
- Screenshot before/after.
- Hasil responsive testing.
- Regression testing.
- Status PASS/FAIL/NOT RUN.

## 7. BATASAN AKHIR

Jangan melakukan deployment, push, atau merge.

Jangan melanjutkan ke pekerjaan lain.

Setelah task selesai, STOP dan tunggu review.