# Fix 97 — Judul Tab Browser Mengikuti Menu Aktif

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (1 Desember 2026, 16:20 WIB).
Ruang lingkup: `layouts/admin.php`, `layouts/student.php`,
`exams/index.php`, dan satu tes integrasi.
Tanpa migrasi database, tanpa perubahan data.

## Masalah (permintaan pengguna)

Judul tab statis (`Panel Admin - SMATA-EDU V.2`) tidak berubah saat
berpindah menu. Diinginkan format **`{Nama Menu} | {Nama Aplikasi}`** —
hanya bagian awal yang berganti mengikuti menu tempat pengguna berada,
mis. `Jadwal Ujian | SMATA-EDU V.2`.

## Konteks

- Halaman auth/error **sudah** memakai format `{Halaman} | {Sekolah}` —
  konsistensi dengan pola itu.
- Layout admin/student sudah punya hook `$title` + `$activeMenu` (penanda
  sidebar), tetapi `$title` tidak pernah diisi view sehingga selalu jatuh
  ke default statis, dan pemisah lama `-`.

## Perubahan

- `layouts/admin.php`: peta `$pageTitleMap` (33 kunci `activeMenu` → label
  menu sidebar: `exams` → Jadwal Ujian, `questions` → Bank Soal, `results`
  → Hasil Ujian, dst., termasuk sub-menu Konten & PPDB). Judul =
  `$title` (bila view mengisi spesifik) atau peta, lalu ` | $appName`.
- `layouts/student.php`: peta serupa (`home` → Beranda, `exams` → Daftar
  Ujian, `history` → Riwayat Ujian, `account` → Akun Saya).
- `exams/index.php`: variabel loop kartu `$title` → `$examTitle` —
  semula menimpa `$title` sehingga judul tab jadi judul ujian terakhir di
  daftar (`Test Lifecycle Exam | ...`). View siswa yang mengisi `$title`
  secara sah (result/exam) tidak terpengaruh.
- Tes baru `testBrowserTitleFollowsActiveMenu`: halaman exams/results/
  questions menghasilkan `<title>Jadwal Ujian | `, `Hasil Ujian | `,
  `Bank Soal | `.

## Verifikasi

- `php -l` semua berkas: lolos.
- `php vendor/bin/phpunit` → `OK (415 tests, 2312 assertions)`.
- Browser lokal (fetch lintas halaman):
  - `/admin/dashboard` → `Dashboard | SMATA-EDU V.2`
  - `/admin/exams` → `Jadwal Ujian | SMATA-EDU V.2`
  - `/admin/questions` → `Bank Soal | SMATA-EDU V.2`
  - `/admin/reports/results` → `Hasil Ujian | SMATA-EDU V.2`
  - `/admin/monitoring` → `Monitoring | SMATA-EDU V.2`
  - `/admin/students` → `Data Siswa | SMATA-EDU V.2`

## Risiko yang Tersisa

- Menu tanpa padanan peta (kunci baru di masa depan) jatuh ke
  `Panel Admin` / `Portal Siswa` — tambahkan kuncinya ke peta.
- Halaman publik (`public.php`) dan PPDB publik memakai `$pageTitle`
  masing-masing dan tidak diubah (di luar lingkup aplikasi internal).

## Deploy produksi & Commit Git

- Commit: `f044b7f`.
- Deploy: 1 Desember 2026, 16:20 WIB, **3/3 SHA-256 MATCH**:
  - `layouts/admin.php` → `1BCA62D8223B8BC2B716706D2156B5BA601C23BDAB5F6155B538C6086BBC1B17`
  - `layouts/student.php` → `A4BBC097C1311CFC9052675CC31867D178C51BF0B8ABBBFDF91D1EBC08D7DD5F`
  - `exams/index.php` → `A4C85BE204FDB2D3B3F6BE25CEB53A5DF3969890C1F353F1C058400AB21C34A7`
- Backup berkas lama ke `storage/backups/manual/*20261201-*.bak`.
- `GET /health` → 200; halaman login produksi tetap
  `Masuk portal administrator | SMA Terpadu Al-Mu'min`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.
