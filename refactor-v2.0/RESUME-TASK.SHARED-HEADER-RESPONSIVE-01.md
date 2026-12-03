# RESUME TASK: SHARED-HEADER-RESPONSIVE-01

CSRF render blocker telah diselesaikan melalui PUBLIC-LAYOUT-CSRF-HOTFIX-01.

Homepage, Profil, dan Informasi sudah kembali dapat dirender secara lokal.

Sekarang lanjutkan implementasi task SHARED-HEADER-RESPONSIVE-01 yang sebelumnya tertunda.

## 1. BACA ULANG

- AGENTS.md
- refactor-v2.0/AGENTS.md
- refactor-v2.0/SHARED-HEADER-RESPONSIVE-01.md
- refactor-v2.0/reports/PUBLIC-LAYOUT-CSRF-HOTFIX-01-REPORT.md
- .agents/skills/landing-page-refactor/SKILL.md
- Skill frontend-design yang relevan.

Ikuti seluruh batasan task sebelumnya.

## 2. PERTAHANKAN HOTFIX CSRF

Perubahan berikut sudah diselesaikan dan wajib dipertahankan:

`app/Views/layouts/public.php`

Import:
`use App\Core\Csrf;`

Jangan menghapus, mengubah, atau menimpa perbaikan tersebut.

Pastikan tidak ada perubahan pre-existing milik pekerjaan lain yang tertimpa.

## 3. MASALAH YANG DIKERJAKAN

Viewport 360px:
- Document scrollWidth: 374px.
- ClientWidth: 360px.
- Overflow: 14px.
- Elemen penyebab: `.header-actions` dan `.menu-toggle`.

Analisis sebelumnya menunjukkan kombinasi lebar brand, gap, dan header actions melebihi ruang kontainer.

## 4. IMPLEMENTASI

Lakukan perbaikan minimal pada shared header.

Prioritas:
- Logo/brand tetap proporsional dan terbaca.
- Header actions tetap terlihat.
- Menu toggle tidak terpotong.
- Search dan navigasi tetap berfungsi.
- Tidak ada horizontal overflow.
- Tampilan desktop tidak berubah secara tidak sengaja.

Jangan:
- Menyembunyikan overflow menggunakan overflow-x:hidden sebagai solusi.
- Menghilangkan tombol menu.
- Memperkecil logo secara berlebihan.
- Mengubah seluruh desain header.
- Mengubah navigasi atau route tanpa kebutuhan terbukti.
- Mengubah halaman SPMB, CBT, dan dashboard.
- Mengubah database atau autentikasi.

Identifikasi file paling minimal yang harus diubah. Jangan memperluas scope tanpa alasan teknis.

## 5. TESTING

Wajib uji viewport:
360, 390, 768, 1024, dan 1440px.

Lakukan regression terhadap 13 halaman publik yang sudah diuji sebelumnya.

Periksa:
- Document scrollWidth <= clientWidth.
- Logo tidak terpotong.
- Header actions tidak keluar kontainer.
- Menu toggle dapat dibuka dan ditutup.
- Search berfungsi.
- Tidak ada console error.
- Halaman Profil dan Informasi tetap normal.
- Meta CSRF tetap tersedia.

Ambil screenshot before/after.

## 6. OUTPUT

Buat:
`refactor-v2.0/reports/SHARED-HEADER-RESPONSIVE-01-REPORT.md`

Sertakan:
- Root cause.
- File yang diubah.
- Solusi teknis.
- Screenshot before/after.
- Hasil pengujian seluruh viewport.
- Regression testing.
- Git working tree condition.
- Status PASS/FAIL/NOT RUN.

## 7. STOP CONDITION

Jangan melakukan deployment, push, merge, atau commit.

Jangan melanjutkan pekerjaan hero photography atau menu lain.

Setelah implementasi dan QA selesai, STOP untuk review.