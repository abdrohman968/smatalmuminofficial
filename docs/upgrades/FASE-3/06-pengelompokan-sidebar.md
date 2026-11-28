# Upgrade 06 — Pengelompokan Sidebar: Folder "CBT / Ujian"

**Tanggal:** 17 November 2026

## Latar

Sidebar admin memisahkan halaman CBT ke dua folder berbeda: "Manajemen Ujian"
(Bank Soal, Jadwal Ujian, Monitoring) dan "Laporan" (Hasil Ujian, Leger Nilai,
Analisis Soal). Tidak konsisten dengan pola folder tematik yang dipakai
PPDB / SPMB dan Konten Situs.

## Perubahan

**`app/Views/layouts/admin.php`:**

1. Dua grup sidebar digabung jadi satu folder **"CBT / Ujian"** dengan 6
   sub-item berurutan: Bank Soal, Jadwal Ujian, Monitoring, Hasil Ujian,
   Leger Nilai, Analisis Soal.
2. Variabel penanda grup aktif digabung: `$examActive` + `$reportActive` →
   satu `$cbtActive` yang mencakup semua kunci menu
   (`questions`, `exams`, `monitoring`, `results`, `leger`, `analysis`) —
   folder terbuka otomatis di halaman mana pun dari keenamnya.

Struktur sidebar kini:

- Dashboard
- PPDB / SPMB (7 sub-item)
- Konten Situs (7 sub-item)
- Data Master (5–7 sub-item)
- **CBT / Ujian (6 sub-item)** ← baru
- Pengaturan
- Log Aktivitas

## Dampak

- Sidebar lebih ringkas (satu grup lebih sedikit) dan semua halaman CBT ada
  dalam satu folder, konsisten dengan pola SPMB/Konten.
- Tidak ada perubahan route/URL — hanya tata letak navigasi.

## Cara Verifikasi

1. Buka `/admin` → pastikan folder "CBT / Ujian" tampil.
2. Buka `/admin/reports/results` → folder CBT terbuka dan "Hasil Ujian"
   menyorot aktif (sebelumnya di folder "Laporan").
3. Ulangi untuk Leger Nilai, Analisis Soal, Bank Soal, Jadwal, Monitoring.
