# PRE-DEPLOYMENT-SCOPE-REVIEW-01 — Final Release Scope & Production Baseline Audit

**Task:** PRE-DEPLOYMENT-SCOPE-REVIEW-01
**Date:** 4 Desember 2026
**Branch:** `main`
**Mode:** READ-ONLY. Tidak ada commit, push, merge, deploy, perubahan source, perubahan stash, atau pembersihan working tree. Satu-satunya file yang dibuat adalah laporan ini.

**Status vocabulary:** PASS / FAIL / BLOCKED / NOT RUN.

---

## A. GIT BASELINE AND COMMIT GRAPH

| Check | Status | Evidence |
|---|---|---|
| Current HEAD | **PASS** | `4ca26951f1e6e72366702826963aa9440c93dad1` (`docs(refactor): record LP-01 release evidence`) |
| Current branch | **PASS** | `main` |
| `git status --short` | **PASS** | 9 modified + 5 untracked; tidak ada yang termasuk release LP-01 (lihat bagian D) |
| `git log --graph --oneline --decorate -20` | **PASS** | Histori linear, tanpa merge/branch lain |
| `git branch -vv` | **PASS** | `* main 4ca2695 [origin/main: ahead 3]` |
| `git remote -v` | **PASS** | `origin https://github.com/abdrohman968/smatalmuminofficial.git` |
| `git stash list` | **PASS** | `stash@{0}: WIP on main: 21101da docs: catat Fix 116-127 dan status suite terbaru` — utuh, tidak disentuh |

**Commit graph (linear):**

```
21101da docs: catat Fix 116-127 dan status suite terbaru
  └─ ec38e4b Fix 128: Kolom Guru Mapel + centang import soal
      └─ 6589fbd Fix 129: Guru Mapel di daftar soal + preview impor
          └─ 71dcda5 feat: PWA offline dan riwayat navigasi   ← (origin/main, origin/HEAD)
              └─ 5eaf811 feat(home): implement modern Islamic editorial redesign
                  └─ e1efa38 fix(public): prevent mobile header overflow
                      └─ 4ca2695 docs(refactor): record LP-01 release evidence   ← (HEAD, local only)
```

---

## B. PRODUCTION VS LOCAL COMMIT COMPARISON

| Check | Status | Evidence |
|---|---|---|
| Remote default branch SHA | **PASS** | `git ls-remote origin HEAD refs/heads/main` (read-only, tanpa push) → `71dcda5c94edea0670824298af9a3c4a13ec2472` untuk `HEAD` dan `refs/heads/main` |
| `21101da` sudah di remote | **PASS** | `git merge-base --is-ancestor 21101da origin/main` → true |
| `ec38e4b` sudah di remote | **PASS** | ancestor `origin/main` → true |
| `6589fbd` sudah di remote | **PASS** | ancestor `origin/main` → true |
| `71dcda5` sudah di remote | **PASS** | ancestor `origin/main` → true; juga commit terakhir `origin/main` (2026-12-04) |
| Tiga commit LP-01 (`5eaf811`, `e1efa38`, `4ca2695`) | **PASS** | hanya lokal, `ahead 3`; tidak ada push di task ini |
| Local HEAD dianggap = versi online | **PASS** | asumsi TIDAK dipakai; perbandingan dilakukan terhadap `origin/main`, bukan asumsi hosting |
| **SHA deployment produksi aktual** | **BLOCKED** | Tidak ada URL domain produksi di `DEPLOY.md` / `.env.example` / `.env.production.example` (semua placeholder `https://domain-sekolah.sch.id`). Tidak ada mekanisme verifikasi read-only ke hosting. **Minta konfirmasi pemilik proyek: SHA/versi mana yang sedang berjalan di produksi.** |

**Kesimpulan "tiga commit sebelum LP-01":** `ec38e4b` (Fix 128), `6589fbd` (Fix 129), dan `71dcda5` (PWA offline) **sudah berada di `origin/main`** (repositori GitHub), jadi tersedia untuk deploy. Apakah ketiganya sudah **aktif di produksi** tidak dapat diverifikasi dari Git → **BLOCKED**.

---

## C. DOCUMENTATION / SCREENSHOT SECURITY REVIEW (commit `4ca2695`)

**Komposisi terverifikasi:** 9 task documents + 6 reports + 27 screenshots/metrics = 42 files, 3561 insertions / 122 deletions → **PASS**.

| Check | Status | Evidence |
|---|---|---|
| Informasi pribadi (NIS/NIP/nama siswa-guru/tanggal lahir/no. HP) | **PASS** | Grep pola identitas: 0 match di seluruh `refactor-v2.0/` |
| Email address | **PASS** | Grep pola email: 0 match |
| Password / API key / secret / credential / bearer / private key | **PASS** | Match hanya pada kalimat instruksi task/AGENTS.md, bukan nilai rahasia |
| Token / session material | **PASS (minor)** | Satu exception: `reports/PUBLIC-LAYOUT-CSRF-HOTFIX-01-REPORT.md:58` memuat nilai token CSRF hasil render **environment lokal** (`<meta name="csrf-token" content="1ce5264a…">`). Risiko rendah (token sesi dev, bukan produksi, tidak berlaku lagi). **Rekomendasi:** redaksi nilai token pada pembaruan dokumen berikutnya. |
| Data siswa/guru terpublikasi | **PASS** | Tidak ditemukan pada teks maupun screenshot |
| Informasi internal | **PASS (minor)** | 3 file metrics JSON memuat path lokal absolut (`C:\laragon\www\smatalmuminofficial\...`). Tidak ada username profil Windows. Risiko rendah; boleh dipertahankan atau disanitasi pada rilis berikutnya. |
| Screenshot tidak perlu masuk repository | **PASS (catatan)** | 27 file, total ~7,15 MB (LP-01 16 file/5,41 MB + SH01 11 file/1,74 MB). Semua adalah bukti QA homepage/header; 2 screenshot diperiksa visual (`lp01-redesign-1440-top.png`, `lp01-fixture-390-full.png`) → hanya konten homepage publik, tanpa data pribadi. Rekomendasi opsional: kompres/arsipkan bila ukuran repo menjadi masalah. |

**Temuan pre-existing di luar scope LP-01 (untuk eskalasi pemilik):**
`docs/ACCOUNTS.md` **sudah tracked di `origin/main`** dan repositori GitHub tersebut berstatus **Public**. Hitungan tanpa mencetak isi: file 36 baris, **7 baris cocok dengan pola kredensial** (password/username/login/sandi), 0 baris email. Tidak termasuk perubahan LP-01 dan tidak disentuh task ini, tetapi layak ditinjau sebagai risiko keamanan pra-rilis (**kandidat P1**).

---

## D. WORKING TREE AND STASH SAFETY

**Perubahan belum dikomit (semua dikecualikan dari release LP-01):**

Modified:
`.gitignore`, `app/Controllers/StudentExamController.php`, `app/Services/CheatEventService.php`, `app/Services/ExamService.php`, `app/Services/GradingService.php`, `app/Views/student/exam.php`, `app/Views/student/partials/token_modal.php`, `app/Views/student/result.php`, `database/schema.sql`

Untracked:
`database/migrations/2026_12_04_000081_add_cbt_integrity_columns.php`, `refactor-v2.0/LP-01-LOCAL-COMMIT-01.md`, `refactor-v2.0/LP-01-LOCAL-COMMIT-02.md`, `refactor-v2.0/PRE-DEPLOYMENT-SCOPE-REVIEW-01.md`, `refactor-v2.0/reports/LP-01-LOCAL-COMMIT-REPORT.md`

| Check | Status | Evidence |
|---|---|---|
| Perubahan CBT/exam tidak ikut release LP-01 | **PASS** | `git show --name-only 5eaf811 e1efa38 4ca2695` tidak memuat file CBT/exam/services/migrations (grep pola → 0 match) |
| `StudentExamController.php` tidak ikut | **PASS** | tidak ada di ketiga commit; tetap modified di working tree |
| `layouts/student.php` tidak ikut | **PASS** | tidak dimodifikasi dan tidak ada di ketiga commit |
| `database/schema.sql` tidak ikut | **PASS** | modified di working tree, tidak dikomit |
| `docs/ACCOUNTS.md` tidak ikut | **PASS** | tidak dimodifikasi, tidak ada di ketiga commit (statusnya di repo publik = temuan pre-existing, bagian C) |
| Git stash utuh | **PASS** | `stash@{0}` sama persis seperti sebelum audit |
| Operasi terlarang | **PASS** | reset/clean/restore/checkout/stash pop/drop/rebase tidak dijalankan |

**Scope tiga commit LP-01:** hanya `app/Views/site/home.php`, `public/assets/css/site.css`, dan 42 file dokumentasi → **PASS**.

---

## E. TEST STATUS

| Check | Status | Evidence |
|---|---|---|
| `php -l app/Views/site/home.php` | **PASS** | No syntax errors detected |
| `php -l app/Views/layouts/public.php` | **PASS** | No syntax errors detected |
| `git diff --check 71dcda5..HEAD` | **FAIL (minor)** | Exit 2: trailing whitespace pada `reports/LP-01-VISUAL-REDESIGN-PLAN.md` baris 3–8 — spasi hard-break Markdown yang disengaja. Dokumentasi saja, non-blocking, tidak boleh diubah pada task read-only ini. |
| Full PHPUnit (task ini) | **NOT RUN** | Tidak dijalankan pada audit read-only ini |
| Full PHPUnit (baseline terverifikasi sebelumnya) | **FAIL (baseline)** | Run terakhir tercatat: `447 tests, 2440 assertions, 4 failures` di `WordQuestionImportServiceTest`; isolated re-run `--filter WordQuestionImportServiceTest` → FAIL (4 failures, 25 tests, 222 assertions). Terkonfirmasi pre-existing, di luar scope LP-01 (tidak ada perubahan LP-01 pada `app/Services`, `tests`, atau database). |
| Hero photo branch (`$hasPhotoHero`/`$heroSlides`) | **NOT RUN** | Cabang render hero berbasis foto belum diuji (catatan release sebelumnya) |
| Regresi browser 15 halaman publik @1440/390 | **PASS** | Tercatat pada laporan regresi LP-01 dan SHARED-HEADER-RESPONSIVE-01 (task sebelumnya) |
| Overflow 360 px header | **PASS** | scrollWidth 360 = clientWidth 360, overflow false (laporan SHARED-HEADER-RESPONSIVE-01) |

---

## F. DEPLOYMENT RISKS

| # | Risk | Status | Detail |
|---|---|---|---|
| 1 | **Cache-buster asset basi** | **FAIL (must fix before/during deploy)** | `site.css` dirujuk dengan versi statis `?v=20261119a` (`app/Views/layouts/public.php:125`, juga `?v=20261119a` di `auth/_shell.php`, `?v=20261116k` di `ppdb/_shell.php` dan `errors/http.php`), sedangkan isi `site.css` dirombak besar-besaran oleh `5eaf811` tanpa perubahan parameter versi. Klien/proksi yang sudah meng-cache `site.css?v=20261119a` akan menampilkan homepage lama setelah deploy. **Rekomendasi:** bump cache-buster sebagai langkah rilis (perubahan source → perlu task/persetujuan terpisah). |
| 2 | **Deploy dari working tree kotor** | **FAIL (mitigate)** | Working tree berisi 9 file modified CBT/exam + 1 migrasi belum dikomit. Bila mekanisme deploy menyalin working directory (bukan checkout SHA bersih), perubahan CBT ikut terkirim ke produksi. **Rekomendasi:** deploy dari commit SHA via clean checkout/CI, jangan dari working directory. |
| 3 | Tiga commit LP-01 belum push | **BLOCKED** | `ahead 3`; push memerlukan persetujuan pemilik dan di luar task ini. |
| 4 | SHA produksi tidak terverifikasi | **BLOCKED** | Lihat bagian B — perlu konfirmasi pemilik. |
| 5 | `docs/ACCOUNTS.md` pada repo publik | **BLOCKED (pre-existing)** | Bagian C — 7 baris pola kredensial pada file ter-track di repositori Public. Di luar scope LP-01; rekomendasi review terpisah. |
| 6 | 4 kegagalan PHPUnit baseline | **FAIL (known, non-blocking untuk LP-01)** | Baseline pre-existing, terisolasi dari area LP-01; tetap wajib ditangani sebagai isu terpisah (LP-FU-02). |
| 7 | Hero photo branch belum diuji | **NOT RUN** | Cabang kondisional foto hero belum diverifikasi; risiko tampilan bila aset foto diaktifkan. |
| 8 | Backup/rollback | **PASS (siap bila diikuti)** | Lihat bagian G. |

---

## G. ROLLBACK RECOMMENDATION

1. **Catat SHA pre-release:** `71dcda5c94edea0670824298af9a3c4a13ec2472` (HEAD `origin/main` saat ini) sebagai target rollback.
2. **Backup dulu:** cadangkan database dan `storage/uploads` mengikuti `docs/BACKUP-RESTORE.md` sebelum deploy.
3. **Deploy bersih:** checkout SHA target di mesin build/deploy (clean checkout/CI), jangan menyalin working directory lokal.
4. **Verifikasi pasca-deploy:** `GET /health` → 200; cache-buster `site.css` sudah ter-bump; homepage memuat CSS baru (cek `.page-home .home-hero` ada dan gaya terpakai); smoke test `/`, `/profil`, `/informasi`.
5. **Rollback:** redeploy `71dcda5` + kembalikan angka cache-buster semula. LP-01 **tidak mengubah database, route, atau config** (tidak ada migrasi di tiga commit; perubahan `database/schema.sql` tidak ikut dikomit) → **rollback murni kode, aman tanpa migrasi balik** → **PASS**.

---

## H. FINAL RELEASE RECOMMENDATION

| Area | Status |
|---|---|
| A. Git baseline & graph | **PASS** |
| B. Production SHA verification | **BLOCKED** (perlu konfirmasi pemilik) |
| C. Keamanan commit dokumentasi | **PASS** dengan 2 rekomendasi minor (redaksi token CSRF lokal; sanitasi path lokal di metrics) |
| D. Isolasi working tree & stash | **PASS** |
| E. Test status | **PASS** (lint), **FAIL** (4 baseline PHPUnit), **NOT RUN** (hero photo, full suite task ini) |
| F. Risiko deploy | **FAIL** pada cache-buster & risiko dirty-tree; sisanya termitigasi |
| G. Rollback | **PASS** |

**Rekomendasi akhir: CONDITIONAL GO — dengan syarat:**

1. **BLOCKED dulu:** pemilik mengonfirmasi SHA/versi yang berjalan di produksi (bagian B).
2. Deploy **hanya dari SHA** (`4ca2695` setelah push yang disetujui pemilik) via **clean checkout/CI**, bukan dari working directory lokal (menangani risiko 2).
3. **Bump cache-buster `site.css`** sebagai bagian rilis agar klien tidak memakai CSS lama (risiko 1).
4. Backup database + storage sebelum deploy; rollback ke `71dcda5` siap dipakai.
5. Eskalasi terpisah untuk `docs/ACCOUNTS.md` di repo publik (kredensial) dan 4 kegagalan PHPUnit baseline.

**Tidak dilakukan pada task ini:** commit, push, merge, deploy, perubahan source, perubahan stash, pembersihan working tree.

**STOP — menunggu persetujuan pemilik proyek.**
