# Upgrade 10 — Kartu Statistik Dashboard Dipangkas (8 → 5)

**Tanggal:** 17 November 2026

## Latar

Setelah dashboard jadi menyeluruh (Upgrade 07), jumlah kartu statistik
membengkak jadi 8 — terlalu ramai. Sebagian angka mudah diakses dari menunya
masing-masing dan tidak perlu di dashboard.

## Perubahan

**`AdminController::dashboard` + `app/Views/admin/dashboard.php`:**

Kartu dipangkas dari 8 → **5 yang penting** (umum dulu, CBT setelahnya):

1. Total Siswa
2. Pendaftar SPMB
3. Pesan Baru
4. Jadwal Aktif
5. Sesi Berlangsung

Kartu yang dihapus (angkanya tetap ada di menunya masing-masing):
Berita Terbit, Total Kelas, Total Soal.

Query statistik ikut dirampingkan: hanya 5 COUNT yang dijalankan (siswa,
pendaftar SPMB, pesan baru, jadwal terpublikasi, sesi berlangsung) —
query kelas/berita/soal dihapus dari dashboard.

Panel "SPMB — Status Pendaftar", grafik aktivitas ujian, dan daftar
aktivitas terbaru tidak berubah.

## Tindak Lanjut (17 November 2026)

Panel **"SPMB — Status Pendaftar"** (rekap badge menunggu/terverifikasi/
diterima/ditolak + daftar hari ini) **dihapus** atas permintaan — dashboard
lebih ringkas. Query rekap `ppdbCounts` di `AdminController::dashboard` ikut
dihapus; kartu "Pendaftar SPMB" tetap ada dan detail rekap cukup dilihat di
SPMB → Dashboard PPDB.

## Cara Verifikasi

`/admin/dashboard` → baris kartu berisi 5 kartu di atas; tidak ada kartu
Berita/Kelas/Soal dan tidak ada panel "SPMB — Status Pendaftar".
