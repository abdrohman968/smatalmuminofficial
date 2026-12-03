# PUBLIC-LAYOUT-CSRF-HOTFIX-01 — Report

**Task:** PUBLIC-LAYOUT-CSRF-HOTFIX-01 — URGENT LOCAL RENDER BLOCKER
**Date:** 4 Desember 2026
**Branch:** `main`
**Mode:** Local hotfix + verification. Tidak ada commit, push, merge, deploy, database, atau konfigurasi.
**Status:** **Hotfix selesai — fatal error lokal berhasil diresolves.** Menunggu review manusia. Header task (SHARED-HEADER-RESPONSIVE-01) **tidak dilanjutkan** oleh task ini.

---

## 1. Ringkasan

Website lokal SMA Terpadu Al-Mu'min mengalami PHP fatal error saat merender halaman publik:

- Error: `Class "Csrf" not found`
- Lokasi: `app/Views/layouts/public.php:102`

Halaman publik tidak dapat dirender (blank/error), sehingga seluruh QA browser dan regression untuk task header berikutnya terblokir. Setelah perbaikan, homepage lokal kembali **HTTP 200** dan body/header berhasil dirender ulang.

## 2. Root cause

- Pemanggilan `Csrf::token()` pada tag meta CSRF di `app/Views/layouts/public.php` (baris 102) tanpa import class yang sesuai.
- Kelas yang benar: `App\Core\Csrf` (`app/Core/Csrf.php` — `namespace App\Core;` + `final class Csrf`).
- Layout admin dan student sudah memakai import yang sama (`use App\Core\Csrf;`), sedangkan layout public kekurang.

## 3. Bukti namespace

| Bukti | Hasil |
|---|---|
| `php -l app/Core/Csrf.php` | **PASS** — `No syntax errors detected.` |
| Deklarasi kelas | `namespace App\Core;` + `final class Csrf` → FQCN `App\Core\Csrf` |
| Composer autoload | PSR-4 `App\` → `app/` (valid mapping ke `App\Core\Csrf`) |
| Layout admin | `use App\Core\Csrf;` (baris 12) + `Csrf::token()` |
| Layout student | `use App\Core\Csrf;` (baris 12) + `Csrf::token()` |
| Layout public | **Tidak memiliki** `use App\Core\Csrf;` → fatal |

## 4. File yang berubah

| File | Status | Perubahan |
|---|---|---|
| `app/Views/layouts/public.php` | **Diubah** | +1 baris: `use App\Core\Csrf;` |

Perubahan lokal lain yang sudah ada sebelumnya **tetap dipertahankan** dan tidak disentuh oleh hotfix ini (diff working tree tetap memuat +20 baris sebelumnya: theme-color, meta description/manifest/favicon, CSRF meta, service worker script, history-manager script).

## 5. Perbaikan

- Ditambahkan `use App\Core\Csrf;` pada block import layout publik, mengikuti pola existing layout (admin/student).
- Tidak menghapus atau mengubah meta CSRF, mekanisme token, session/authentication, controller, database, layout admin/student, atau melakukan refactor tambahan.

## 6. Hasil pengujian

| Test | Status | Bukti / catatan |
|---|---|---|
| `php -l app/Core/Csrf.php` | **PASS** | `No syntax errors detected.` |
| `php -l app/Views/layouts/public.php` | **PASS** | `No syntax errors detected.` |
| `git diff --check` | **PASS** | Tidak ada whitespace error (warning LF/CRLF normal saja). |
| Homepage lokal — akses/rendu | **PASS** | `Invoke-WebRequest http://smatalmuminofficial.test/` → **HTTP 200**; body **21.826 bytes**; header/body render kembali. |
| Meta CSRF tersedia & token | **PASS** | `<meta name="csrf-token" content="1ce5264aba6fa574659fee43605ee35b216365ebd764e5c5e0c3e2e0c670fb8e">` ter-render (format token valid). |
| Smoke halaman Profil | **PASS** | `http://smatalmuminofficial.test/profil` → **HTTP 200**. |
| Smoke halaman Informasi | **PASS** | `http://smatalmuminofficial.test/informasi` → **HTTP 200**. |
| Console error (browser) | **PASS** | Runtime state ok (title, header, body `page-home`, 1 `<h1>`, `<main>`); exception/console error collector → **[]**. |

**Catatan:** full PHPUnit tidak dijalankan dalam task ini (area kegagalan yang sudah tercatat — `WordQuestionImportServiceTest`, Monitoring — tidak terkait hotfix ini). PHP error log access/runtime tidak wajib dilakukan dalam task ini.

## 7. Kondisi working tree

- File yang diubah: `app/Views/layouts/public.php` (hanya +1 baris import).
- Perubahan lokal lain yang sudah ada sebelumnya dan tidak disentuh: `app/Views/site/home.php`, `public/assets/css/site.css`, `refactor-v2.0/reports/LP-01-IMPLEMENTATION-REPORT.md`, diff +20 baris di `app/Views/layouts/public.php`, perubahan `app/Repositories`, `app/Services`, `app/Views/admin/questions`, `app/Views/layouts/admin.php`, `app/Views/layouts/student.php`, `tests/Integration/QuestionWebRoutesTest.php`, serta file untracked terkait pekerjaan lain.

## 8. Risiko tersisa

| Risiko | Severity | Catatan |
|---|---|---|
| Token CSRF submit (POST/verify) belum di-smoke | P3 | Hotfix scope hanya memastikan render meta token; validasi submit penuh masih task pemisah. |
| Header overflow 360 px (374 vs 360) | P2 | Masih terkonfirmasi aktif pasca-hotfix (browser CDP: `scrollWidth 374`, `clientWidth 360`); task `SHARED-HEADER-RESPONSIVE-01` sementara **dihentikan** oleh task ini. |

## 9. Stop condition

- [x] Fatal error `Class "Csrf" not found` **selesai** dan halaman lokal kembali normal.
- [x] Seluruh verifikasi hotfix selesai dengan status **PASS**.
- [ ] Task `SHARED-HEADER-RESPONSIVE-01` **tidak dilanjutkan** (instrumen task ini: STOP setelah hotfix).
- [ ] Tidak ada commit, push, merge, deploy, LP-01 change, SPMB/CBT change.

**STOP untuk review manusia.**

---

*Report ini dibuat setelah pre-fix verification, implementasi minimal, dan post-fix verification sesuai `PUBLIC-LAYOUT-CSRF-HOTFIX-01.md`. Tidak ada deploy.*
