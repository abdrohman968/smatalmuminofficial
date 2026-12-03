# TASK: PUBLIC-LAYOUT-CSRF-HOTFIX-01

## URGENT LOCAL RENDER BLOCKER

Website lokal SMA Terpadu Al-Mu'min mengalami PHP fatal error ketika merender halaman publik.

Error:
Class "Csrf" not found

Lokasi:
app/Views/layouts/public.php:102

Temuan:
Terdapat pemanggilan `Csrf::token()` pada public layout tanpa import class yang sesuai.

Referensi:
- layouts/admin.php
- layouts/student.php

Keduanya dilaporkan sudah menggunakan import `App\Core\Csrf`.

## 1. WAJIB BACA

- AGENTS.md
- refactor-v2.0/AGENTS.md
- refactor-v2.0/docs/ai-refactor/00-START-HERE.md

## 2. PRE-FIX VERIFICATION

Sebelum mengubah kode:

1. Periksa `app/Core/Csrf.php`.
2. Pastikan namespace dan nama class sebenarnya.
3. Periksa import pada admin.php dan student.php.
4. Jalankan `git status --short`.
5. Jalankan `git diff -- app/Views/layouts/public.php`.
6. Identifikasi seluruh perubahan lokal yang sudah ada.
7. Pastikan tidak ada perubahan yang akan tertimpa.

Jangan menjalankan git reset, stash pop, stash drop, checkout, atau restore.

## 3. IMPLEMENTASI

Apabila namespace terverifikasi:

Tambahkan import yang sesuai, mengikuti pola existing layout.

Target utama:
`app/Views/layouts/public.php`

BATASAN:
- Jangan menghapus atau mengubah meta CSRF yang sudah ada.
- Jangan mengubah mekanisme token.
- Jangan mengubah session/authentication.
- Jangan mengubah layout admin/student.
- Jangan mengubah controller.
- Jangan mengubah database.
- Jangan melakukan refactor tambahan.
- Jangan mengubah perubahan lokal milik pekerjaan lain.

Jika penyebab ternyata berbeda dari laporan, STOP dan laporkan bukti sebelum melakukan perubahan alternatif.

## 4. VERIFICATION

Jalankan:

1. `php -l app/Views/layouts/public.php`
2. `git diff --check`
3. Akses homepage lokal.
4. Periksa HTTP 200.
5. Periksa apakah header dan body berhasil dirender.
6. Pastikan meta CSRF tersedia dengan nilai token yang valid.
7. Smoke test halaman Profil dan Informasi.
8. Periksa console dan PHP error log jika tersedia.

Pastikan seluruh perubahan pre-existing tetap terjaga.

## 5. OUTPUT

Buat laporan:

`refactor-v2.0/reports/PUBLIC-LAYOUT-CSRF-HOTFIX-01-REPORT.md`

Sertakan:
- Root cause.
- Bukti namespace.
- File yang berubah.
- Perbaikan.
- Hasil testing PASS/FAIL/NOT RUN.
- Kondisi working tree.
- Risiko tersisa.

## 6. STOP CONDITION

Jangan melanjutkan SHARED-HEADER-RESPONSIVE-01.

Jangan mengubah LP-01.
Jangan mengubah SPMB/CBT.
Jangan melakukan commit, push, merge, atau deploy.

Setelah fatal error terselesaikan dan halaman lokal kembali normal, STOP untuk review.