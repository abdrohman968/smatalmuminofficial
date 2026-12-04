# TASK: LP-01-LOCAL-COMMIT-01
## CONTROLLED LOCAL COMMIT

Release Candidate LP-01 telah mendapatkan persetujuan pemilik proyek untuk melakukan COMMIT LOKAL.

Persetujuan ini TIDAK mencakup push, merge, atau deployment.

## 1. BACA DOKUMEN

- AGENTS.md
- refactor-v2.0/AGENTS.md
- refactor-v2.0/reports/INTEGRATION-REVIEW-01-REPORT.md
- refactor-v2.0/reports/RELEASE-CANDIDATE-PREPARATION-01-REPORT.md
- Seluruh implementation dan QA reports terkait.

## 2. GIT SAFETY — WAJIB

Sebelum staging:

1. Jalankan git status --short.
2. Periksa git diff --name-status.
3. Periksa git diff --stat.
4. Periksa git diff untuk seluruh file target.
5. Periksa git diff --cached.
6. Periksa git stash list dan pastikan stash tetap utuh.
7. Identifikasi semua perubahan pre-existing yang tidak termasuk release ini.

DILARANG:
- git reset --hard
- git clean
- git checkout
- git restore
- git stash pop
- git stash drop
- Menghapus atau menimpa perubahan lokal yang tidak terkait.

Jika ditemukan perubahan yang tidak dapat diklasifikasikan, STOP dan laporkan sebelum staging.

## 3. COMMIT PLAN

Buat commit terpisah:

COMMIT 1:
fix(public): resolve CSRF class import

COMMIT 2:
feat(home): implement modern Islamic editorial redesign

COMMIT 3:
fix(public): prevent mobile header overflow

Gunakan partial staging jika satu file memiliki perubahan dari beberapa task.

Target utama:
- app/Views/layouts/public.php
- app/Views/site/home.php
- public/assets/css/site.css

Jangan memasukkan perubahan lain tanpa persetujuan.

Untuk laporan dan dokumentasi, periksa terlebih dahulu apakah memang perlu dimasukkan sebagai commit terpisah. Jangan memasukkan seluruh refactor-v2.0 secara membabi buta.

## 4. VALIDASI SETIAP COMMIT

Setelah setiap commit:

- Periksa git show --stat --oneline HEAD.
- Periksa git show --format=fuller --stat HEAD.
- Pastikan isi commit hanya sesuai task.
- Pastikan perubahan lokal yang belum dikomit tetap utuh.
- Pastikan stash tidak berubah.

Jangan memperbaiki empat kegagalan WordQuestionImportServiceTest dalam pekerjaan ini.

## 5. OUTPUT

Buat:
refactor-v2.0/reports/LP-01-LOCAL-COMMIT-REPORT.md

Sertakan:
- Commit hash setiap pekerjaan.
- Commit message.
- Daftar file dan hunks.
- Perubahan yang sengaja tidak ikut commit.
- Kondisi stash.
- Kondisi working tree.
- Hasil verifikasi setiap commit.

## 6. STOP CONDITION

Lakukan commit lokal saja.

DILARANG:
- Push.
- Merge.
- Deploy.
- Mengubah konfigurasi hosting.
- Membuka task refactor baru.

Setelah ketiga commit selesai dan diverifikasi, STOP untuk persetujuan berikutnya.