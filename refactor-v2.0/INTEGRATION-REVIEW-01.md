# TASK: INTEGRATION-REVIEW-01
## FINAL READ-ONLY REVIEW BEFORE RELEASE

Lakukan independent review terhadap seluruh perubahan LP-01 dan shared header.

Baca:
- AGENTS.md
- refactor-v2.0/AGENTS.md
- LP-01 implementation report
- LP-01 QA report
- PUBLIC-LAYOUT-CSRF-HOTFIX-01-REPORT.md
- SHARED-HEADER-RESPONSIVE-01-REPORT.md

Periksa:

1. Git working tree dan seluruh modified/untracked files.
2. Git stash list dan isi setiap stash yang relevan.
3. Pastikan tidak ada perubahan pre-existing yang hilang atau tertimpa.
4. Review diff source LP-01.
5. Review import CSRF pada public layout.
6. Review perbaikan responsive header.
7. Pastikan ketiga pekerjaan tidak saling menimbulkan regresi.
8. Pastikan scope SPMB, CBT, dashboard, dan backend lainnya tidak berubah akibat pekerjaan ini.

DILARANG:
- Mengubah source.
- Melakukan stash pop/drop.
- Git reset, checkout, atau restore.
- Commit, push, merge, deployment.
- Menghapus file atau perubahan yang tidak dikenal.

OUTPUT:
`refactor-v2.0/reports/INTEGRATION-REVIEW-01-REPORT.md`

Berikan keputusan:
- ACCEPT
- ACCEPT WITH MINOR ISSUES
- REJECT

Sertakan daftar perubahan, risiko integrasi, hasil pemeriksaan Git, dan rekomendasi pemisahan commit.

Setelah laporan selesai, STOP.