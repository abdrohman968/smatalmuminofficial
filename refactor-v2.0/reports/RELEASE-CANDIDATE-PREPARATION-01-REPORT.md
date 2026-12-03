# RELEASE-CANDIDATE-PREPARATION-01 — Final Read-Only Check Before LP-01 Release

**Task:** RELEASE-CANDIDATE-PREPARATION-01 — Final Read-Only Check Before Release LP-01
**Date:** 4 Desember 2026
**Branch:** `main`
**Mode:** READ-ONLY. Tidak ada source, stash, commit, push, merge, deploy, atau perubahan lain yang dilakukan oleh task ini.

---

## 1. Validasi Release Scope

### 1.1 File yang masuk kandidat release (per task)

| # | File | Status akhir |
|---|---|---|
| 1 | `app/Views/site/home.php` | **Diubah** — redesign LP-01 (lint: PASS). |
| 2 | `public/assets/css/site.css` | **Diubah** — blok `.page-home` LP-01 + perbaikan header (+4 baris). |
| 3 | `app/Views/layouts/public.php` | **Diubah** — hotfix `use App\Core\Csrf;` (+1 baris; plus delta lokal +20 baris pre-existing). |

### 1.2 Perubahan terkait lainnya (tidak masuk kandidat release, pre-existing lokal)

- `app/Repositories/QuestionRepository.php`, `app/Services/QuestionImportBatchHelper.php`, `app/Views/admin/questions/*`, `app/Views/layouts/admin.php`, `app/Views/layouts/student.php`, `tests/Integration/QuestionWebRoutesTest.php`, `docs/ACCOUNTS.md`.
- File untracked: PWA (`public/sw.js`, `public/manifest.json`, `public/assets/js/history-manager.js`), `fix_colspan.php`, task docs, screenshot artifacts.

---

## 2. Git Safety

| Pemeriksaan | Hasil |
|---|---|
| `git status --short` | Berjalan; daftar modified/untracked konsisten. |
| `git diff --name-status` | Berjalan (modified: source LP-01/hotfix/header, report LP-01, question repo/service/test, dll). |
| `git diff --stat` | Berjalan. |
| `git stash list` | Satu stash: `stash@{0}` (WIP @ `21101da`). |
| `git stash show --stat` (stash@{0}) | Berjalan; berisi perubahan LP-01 lama + `StudentExamController` + `docs/ACCOUNTS.md`. |
| Operasi berbahaya (reset/checkout/restore/pop/drop/clean/commit/push/merge) | **Tidak dilakukan** oleh task ini. |

Tidak ada perubahan pre-existing yang hilang atau ditimpa; hotfix dan perbaikan header tidak menghapus delta lokal lain.

---

## 3. Test Baseline

- Isolated run: `php vendor/bin/phpunit --filter WordQuestionImportServiceTest` → **FAIL** (4 failures; 25 tests, 222 assertions):
  1. `testPreviewDetectsQuestionsOptionsFormattingAndKeys`
  2. `testPreviewAddsRtlForArabicWithoutExplicitBidi`
  3. `testCommitStoresWordBatch`
  4. `testPreviewStoredReusesSavedCopy`

- Kegagalan ini **konsisten** dengan hasil full suite sebelumnya dan berada di luar file yang diubah workstream LP-01 (tidak ada perubahan `app/Services`/`tests` oleh LP-01). Dapat disimpulkan sebagai **baseline pre-existing**, bukan akibat regresi LP-01.

---

## 4. Release Gate — Hasil

| # | Pemeriksaan | Status |
|---|---|---|
| 1 | PHP lint (`home.php`, `public.php`, `Csrf.php`) | **PASS** |
| 2 | `git diff --check` | **PASS** |
| 3 | Homepage HTTP 200 (pasca-hotfix) | **PASS** |
| 4 | CSRF meta tersedia & token valid | **PASS** |
| 5 | Header responsive (1440/1024/768/390/360) | **PASS** (overflow 360 px resolved) |
| 6 | 15 public routes regression | **PASS** |
| 7 | Tidak ada overflow | **PASS** (pasca-fix) |
| 8 | Tidak ada regresi LP-01 | **PASS** |
| 9 | Risiko hero photo branch belum diuji | **NOT RUN** (follow-up LP-FU-03) |

**Catatan gate:** gate ini mencakup kondisi pasca-hotfix + pasca-perbaikan-header. Semua item PASS kecuali item 9 yang **NOT RUN**.

---

## 5. Output — Ringkasan

- **Daftar file release:** `app/Views/site/home.php`, `public/assets/css/site.css`, `app/Views/layouts/public.php` (dengan hotfix import), serta laporan/tugas terkait.
- **Daftar file yang harus diecualikan dari release scope utama:** perubahan lokal lain (admin/question/repo/service/test/docs, PWA, task docs, screenshots) — bukan bagian dari LP-01 release candidate.
- **Ringkasan hasil testing:** PHP lint PASS; git diff --check PASS; homepage HTTP 200; CSRF meta PASS; header responsive PASS; regresi public PASS; overflow resolved. Full PHPUnit tetap gagal (4 failures baseline, luar scope).
- **Git working tree dan stash safety:** aman; tidak ada operasi berbahaya; stash tidak disentuh.
- **Technical debt:** full PHPUnit belum hijau; visual subjective review LP-01 belum dilakukan; hero photo branch belum diuji browser; shared header task selesai tapi perlu screenshot final task-level.
- **Deployment prerequisites:** deploy memerlukan cache-busting aset (`site.css?v=20261119a` di layout — verifikasi cache busting deploy terpisah), dan smoke pasca-deploy.

## 6. Keputusan

- **RELEASE-CANDIDATE-PREPARATION-01: COMPLETE** — kondisi release candidate tervalidasi dari segi render, responsive, regresi publik, dan git safety.

## 7. Stop condition

- **STOP untuk persetujuan pemilik proyek.** Tidak ada commit, push, merge, deploy, atau perubahan source yang dilakukan oleh task ini.

---

*Report ini dibuat oleh `RELEASE-CANDIDATE-PREPARATION-01.md` dalam mode READ-ONLY.*
