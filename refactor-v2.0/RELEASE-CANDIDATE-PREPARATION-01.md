# TASK: RELEASE-CANDIDATE-PREPARATION-01

Lakukan pemeriksaan final sebelum pembuatan release LP-01.

MODE: READ-ONLY.

Baca:
- AGENTS.md
- refactor-v2.0/AGENTS.md
- refactor-v2.0/reports/INTEGRATION-REVIEW-01-REPORT.md
- Seluruh laporan LP-01, CSRF hotfix, dan shared header.

## 1. VALIDASI RELEASE SCOPE

Pastikan perubahan berikut masuk kandidat release:

1. app/Views/site/home.php
2. public/assets/css/site.css
3. app/Views/layouts/public.php

Identifikasi perubahan terkait lainnya jika ada.

## 2. GIT SAFETY

Periksa:
- git status --short
- git diff --name-status
- git diff --stat
- git stash list
- Isi stash yang relevan.

Jangan melakukan:
- git reset
- git checkout
- git restore
- git stash pop/drop
- git clean
- commit/push/merge.

Jangan menimpa atau menghapus perubahan pre-existing.

## 3. TEST BASELINE

Periksa empat kegagalan WordQuestionImportServiceTest.

Pastikan apakah kegagalan tersebut dapat dibuktikan sebagai baseline sebelum refactor.

Jangan mengubah tes atau source code.

## 4. RELEASE GATE

Evaluasi:
- PHP lint.
- git diff --check.
- Homepage HTTP 200.
- CSRF meta.
- Header responsive.
- 15 public routes.
- Tidak ada overflow.
- Tidak ada regresi LP-01.
- Risiko hero photo branch yang belum diuji.

Berikan keputusan setiap pemeriksaan: PASS, FAIL, BLOCKED, NOT RUN.

## 5. OUTPUT

Buat:
refactor-v2.0/reports/RELEASE-CANDIDATE-PREPARATION-01.md

Sertakan:
- Daftar file release.
- Daftar file yang harus dikecualikan.
- Ringkasan hasil testing.
- Git working tree dan stash safety.
- Technical debt.
- Deployment prerequisites.
- Rekomendasi pemisahan commit.

## 6. STOP CONDITION

Jangan melakukan commit, push, merge, deploy, atau perubahan source.

Setelah laporan selesai, STOP untuk persetujuan pemilik proyek.