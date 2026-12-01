# Fix 95 — Kartu Jadwal Dipangkas & Token Jadi Modal Sederhana

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (1 Desember 2026, 14:08 WIB, bersama Fix 94).
Ruang lingkup: view `exams/index.php`, `_token_modal.php` (baru),
`ExamController`, `ReportController`, view `reports/results.php`, dan
perbaruan tes.
Tanpa migrasi database, tanpa perubahan data.

## Masalah (umpan balik pengguna)

1. **Terlalu banyak tombol pintasan** di kartu jadwal: ikon "Bank Soal
   Ujian", "Kelola Token", "Monitoring Ujian", "Rekap Nilai" membuka
   halaman-halaman di luar struktur sidebar dengan nama hampir sama
   (Bank Soal, Monitoring, Hasil Ujian) sehingga membingungkan.
2. **Halaman token terlalu rumit**: tabel multi-token, form terbitkan
   terpisah, form rotasi terpisah — diarahkan ke dashboard khusus token.

## Perubahan

### Kartu Jadwal (4 ikon → 1)

- Ikon **Bank Soal Ujian, Monitoring, Rekap dihapus** dari kartu:
  - alokasi soal tetap terjangkau lewat **judul kartu**
    (tooltip "Atur soal ujian ini");
  - monitoring per ujian: sidebar **Monitoring** → menu baris
    "Pantau Ujian" (sudah ada);
  - rekap: sidebar **Hasil Ujian** → dropdown **"Buka Rekap Ujian…"**
    (baru, lihat bawah).
- Ikon tersisa: **Token** — membuka modal (bukan pindah halaman).
- Baris Token pada badan kartu juga membuka modal yang sama.
- Footer Edit / Hapus / Publikasikan / Arsipkan tidak berubah (aksi
  langsung, bukan pintasan).

### Modal Token (baru, sederhana)

- `app/Views/admin/exams/_token_modal.php`:
  - **Token Aktif** ditampilkan besar + tombol **Salin**;
  - satu tombol **Token Baru** (rotasi, konfirmasi "token lama dicabut");
  - bila belum ada: tombol **Terbitkan Token**;
  - keterangan singkat "Siswa memasukkan token ini saat memulai ujian";
  - tanpa form kedaluwarsa/batas pemakaian, tanpa tabel multi-token.
- `issueToken`/`rotateToken` kini redirect ke **`/admin/exams`**
  (bukan `/admin/exams/{id}/tokens`); kartu langsung menampilkan token
  baru hasil decrypt.
- Route halaman token lama tetap ada (tidak dihapus), hanya tidak lagi
  ditautkan dari UI.

### Akses Rekap via Sidebar Hasil Ujian

- `ReportController::results` menyediakan `recapExams` (uji dengan sesi,
  non-latihan, terbit/arsip, maks 50).
- `results.php`: dropdown **"Buka Rekap Ujian…"** di `page-actions` →
  `/admin/exams/{id}/recap`.
- Ujian latihan (`is_practice = 1` **tidak** ikut (sesuai aturan hasil).

## Verifikasi

- `php -l` semua berkas: lolos.
- `php vendor/bin/phpunit` → `OK (413 tests, 2300 assertions)`; dua tes
  disesuaikan (`testRendersExamIndexRoute` mengunci modal token + memastikan
  href monitoring/recap/tidak ada di kartu; redirect penerbitan token ke
  `/admin/exams`).
- Browser lokal: kartu hanya 1 ikon token; modal menampilkan token + Salin +
  Token Baru; rotasi berhasil (flash + token baru di kartu, kembali ke
  daftar jadwal).

## Risiko yang Tersisa

- Halaman `/admin/exams/{id}/tokens` masih ada sebagai cadangan; bila
  dihapus nanti, beberapa tes lama perlu dipindah ke modal.
- Dropdown rekap membatasi 50 ujian terakhir yang punya peserta; lewat dari
  itu tetap bisa lewat halaman Analisis/picker lain bila dibutuhkan.

## Deploy produksi & Commit Git

- Commit: `af3409a` (bersama Fix 94 — file berbagi).
- Deploy: 1 Desember 2026, 14:08 WIB, 8/8 SHA-256 MATCH:
  - `exams/index.php` → `8AABBAEEEE216ED7B760E27687AFD8CB3804517CFAF0B615C5E96EBC22F7643B`
  - `_token_modal.php` (baru) → `546B933F3AD3CCF51FBDF0C130CB3416D95F8C5E3FE5022861C6D135A1A1DBDE`
  - `ReportController.php` → `5D5AE0CFBD3CDFD66ECAB777D4A16A015DA96A9317D38CD3950E5FA4E07DA6B0`
  - `reports/results.php` → `3F2F2A8DDCCA6DD7A4A304B1AB782FD941AE5E5E06A90E92D10574ECF1CB9DC8`
  - (4 berkas lain tercatat di catatan Fix 94)
- Backup berkas lama ke `storage/backups/manual/*20261201-*.bak`; 2 berkas
  baru tidak punya versi lama.
- `GET /health` → `200 {"status":"ok"}`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.
