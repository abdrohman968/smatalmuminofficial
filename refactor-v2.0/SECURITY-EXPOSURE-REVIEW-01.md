# TASK: SECURITY-EXPOSURE-REVIEW-01
## PUBLIC REPOSITORY CREDENTIAL EXPOSURE TRIAGE

Lakukan pemeriksaan keamanan terhadap dokumentasi yang berada di repository publik SMA Terpadu Al-Mu'min.

Temuan awal:
- docs/ACCOUNTS.md sudah terdapat pada origin/main.
- Repository bersifat publik.
- Audit menemukan 7 baris yang cocok dengan pola kredensial.
- Laporan CSRF hotfix juga mencatat satu token lokal.
- Commit dokumentasi LP-01 belum dipush.

## 1. MODE KERJA

READ-ONLY SECURITY TRIAGE.

Baca:
- AGENTS.md
- refactor-v2.0/AGENTS.md
- refactor-v2.0/reports/PRE-DEPLOYMENT-SCOPE-REVIEW-01.md
- docs/ACCOUNTS.md
- refactor-v2.0/reports/PUBLIC-LAYOUT-CSRF-HOTFIX-01-REPORT.md
- git history yang relevan.

## 2. PEMERIKSAAN

Periksa:
1. Jenis data sensitif dalam docs/ACCOUNTS.md.
2. Apakah data merupakan credential nyata, contoh, atau placeholder.
3. Apakah credential berpotensi masih aktif.
4. Riwayat commit yang pernah memuat data tersebut.
5. Apakah ada salinan pada branch atau remote lainnya.
6. CSRF token pada laporan hotfix.
7. Screenshot dan metrics pada commit 4ca2695.

## 3. STRICT SECRET HANDLING

DILARANG:
- Menampilkan nilai password, API key, token, atau credential.
- Menyalin credential ke laporan.
- Memasukkan secret ke terminal log.
- Mengirim secret ke external scanner.
- Mencoba login menggunakan credential yang ditemukan.
- Mengubah atau menghapus file.
- Merotasi credential secara otomatis.

Dalam laporan cukup cantumkan:
- Nama file.
- Nomor baris.
- Jenis data.
- Status klasifikasi.
- Status kemungkinan masih aktif.
- Rekomendasi tindakan.

Seluruh nilai sensitif harus disensor.

## 4. GIT HISTORY

Gunakan pemeriksaan read-only.

Jangan melakukan:
- git reset
- git clean
- git restore
- git checkout
- git stash pop/drop
- rebase
- history rewrite
- commit/push/deploy.

Jangan mengubah working tree atau stash.

## 5. OUTPUT

Buat:

refactor-v2.0/reports/SECURITY-EXPOSURE-REVIEW-01.md

Isi:
A. Executive summary.
B. Sensitive data inventory (masked).
C. Public Git exposure history.
D. Risk classification P0-P3.
E. Credential rotation recommendations.
F. Repository cleanup recommendations.
G. Screenshot/documentation publishing recommendations.
H. Release impact.

## 6. STOP CONDITION

READ-ONLY ONLY.

Setelah laporan selesai, STOP dan tunggu instruksi pemilik proyek.
