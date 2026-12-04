# TASK: PRE-DEPLOYMENT-SCOPE-REVIEW-01
## FINAL RELEASE SCOPE & PRODUCTION BASELINE AUDIT

LP-01 telah selesai diimplementasikan dan dikomit secara lokal.

Tiga commit:
- 5eaf811 — homepage redesign
- e1efa38 — shared header responsive
- 4ca2695 — documentation and QA evidence

CSRF fix sudah terdapat pada commit sebelumnya, 71dcda5.

Lakukan audit READ-ONLY sebelum release.

## 1. VERIFY CURRENT GIT STATE

Periksa:
- Current HEAD
- Current branch
- git status --short
- git log --graph --oneline --decorate -20
- git branch -vv
- git remote -v
- git stash list

Jangan mengubah working tree atau stash.

## 2. PRODUCTION BASELINE

Identifikasi branch dan commit yang saat ini menjadi baseline deployment produksi.

Periksa remote tracking information dan, jika memungkinkan, gunakan pemeriksaan read-only remote tanpa push.

Telusuri hubungan antara:
- 21101da
- ec38e4b
- 6589fbd
- 71dcda5
- 5eaf811
- e1efa38
- 4ca2695

Tentukan apakah tiga commit PWA sebelumnya sudah termasuk versi produksi.

Jangan menganggap HEAD lokal sama dengan versi online.

Jika deployment SHA tidak dapat diverifikasi, tandai BLOCKED dan minta konfirmasi pemilik proyek.

## 3. AUDIT DOCUMENTATION COMMIT

Periksa commit 4ca2695 yang berisi 42 file.

Periksa:
- 9 task documents
- 6 reports
- 27 screenshots/metrics

Identifikasi:
- Informasi pribadi.
- Data siswa atau guru yang tidak semestinya dipublikasikan.
- Token, credential, secret.
- Informasi internal.
- File screenshot yang tidak perlu masuk repository.

Jangan menghapus atau mengubah file. Berikan rekomendasi jika ada yang harus dikeluarkan dari release.

## 4. WORKING TREE SAFETY

Identifikasi seluruh perubahan yang belum dikomit.

Pastikan:
- Perubahan CBT/exam tidak ikut release LP-01.
- StudentExamController tidak ikut.
- layouts/student.php tidak ikut.
- database/schema.sql tidak ikut.
- docs/ACCOUNTS.md tidak ikut.
- Git stash tetap utuh.

Jangan menjalankan reset, clean, restore, checkout, stash pop/drop, atau rebase.

## 5. RELEASE RISK

Evaluasi:
- Empat kegagalan PHPUnit yang sudah dikonfirmasi sebagai baseline.
- Hero photo branch yang belum diuji.
- Risiko cache asset.
- Risiko deployment dengan working tree yang masih memiliki perubahan lokal.
- Backup dan rollback strategy.

Sarankan apakah release harus dilakukan dari commit SHA melalui CI/build bersih atau mekanisme lain yang aman.

## 6. OUTPUT

Buat:

refactor-v2.0/reports/PRE-DEPLOYMENT-SCOPE-REVIEW-01.md

Isi:
A. Git baseline and commit graph.
B. Production vs local commit comparison.
C. Documentation/screenshot security review.
D. Working tree and stash safety.
E. Test status.
F. Deployment risks.
G. Rollback recommendation.
H. Final release recommendation.

Gunakan status:
PASS / FAIL / BLOCKED / NOT RUN.

## 7. STOP CONDITION

READ-ONLY ONLY.

Tidak boleh:
- Commit tambahan.
- Push.
- Merge.
- Deploy.
- Mengubah source.
- Menghapus atau mengubah stash.
- Membersihkan working tree.

Setelah laporan selesai, STOP dan tunggu persetujuan pemilik proyek.