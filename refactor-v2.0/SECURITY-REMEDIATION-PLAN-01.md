# TASK: SECURITY-REMEDIATION-PLAN-01
## INCIDENT CONTAINMENT & TECHNICAL REMEDIATION

Temuan SECURITY-EXPOSURE-REVIEW-01 telah mengonfirmasi keterpaparan kredensial dan data pribadi dalam repository publik.

Prioritas sekarang berubah dari LP-01 release menjadi security remediation.

## 1. BACA DOKUMEN

- AGENTS.md
- refactor-v2.0/AGENTS.md
- refactor-v2.0/reports/SECURITY-EXPOSURE-REVIEW-01.md
- refactor-v2.0/reports/PRE-DEPLOYMENT-SCOPE-REVIEW-01.md

## 2. TASK: READ-ONLY PLANNING

Periksa:
- docs/ACCOUNTS.md
- app/Services/AccountDocService.php
- database/seeders/DatabaseSeeder.php
- .gitignore
- Semua referensi account documentation.
- Seluruh sumber seeding akun demo.

Jangan menampilkan credential atau data pribadi.

## 3. SUSUN REMEDIATION PLAN

A. Credential Remediation
- Mekanisme penghilangan default password.
- Pencegahan default account pada production.
- Rekomendasi force password reset.
- Session invalidation.
- Pengujian tanpa menampilkan credential.

B. Account Documentation Remediation
- Hentikan sinkronisasi username, nama lengkap, role, status, dan NISN ke tracked documentation.
- Hapus dokumentasi akun individual dari repository.
- Siapkan alternatif dokumentasi non-sensitive.
- Cegah regenerasi file yang sama.

C. Seeder Hardening
- Pastikan demo seeder tidak berjalan di production.
- Hilangkan hardcoded credentials.
- Pastikan kebutuhan automated testing tetap terpenuhi.
- Jangan merusak akun yang sudah ada.

D. Git History Cleanup Plan
- Identifikasi semua path dan commit yang mengandung informasi sensitif.
- Buat strategi dedicated mirror clone.
- Pertahankan backup privat.
- Rencanakan git-filter-repo.
- Rencanakan koordinasi clone dan force push.
- Rencanakan GitHub Support escalation untuk cached views jika diperlukan.

E. Repository Visibility
- Periksa dampak private repository terhadap hosting dan CI/CD.
- Jangan mengubah visibility secara otomatis.

F. Incident Documentation
- Siapkan format laporan internal tanpa credential dan PII.
- Cantumkan timeline dan tindakan containment.

## 4. STRICT SECURITY RULES

DILARANG:
- Menampilkan nilai password/token.
- Mengakses atau mengubah database produksi.
- Mengubah password produksi secara otomatis.
- Mengubah repository visibility.
- Mengubah source code.
- Menghapus file.
- Melakukan git-filter-repo.
- Force push.
- Commit/push/merge/deploy.
- Membersihkan stash atau working tree.

Jangan mengirim data sensitif ke external scanner.

## 5. OUTPUT

Buat:
`refactor-v2.0/reports/SECURITY-REMEDIATION-PLAN-01.md`

Sertakan urutan pengerjaan, file terdampak, acceptance criteria, risiko, backup, dan rollback plan.

## 6. STOP CONDITION

READ-ONLY PLANNING ONLY.

Jangan melakukan remediasi aktual.

Setelah dokumen selesai, STOP untuk persetujuan pemilik proyek.