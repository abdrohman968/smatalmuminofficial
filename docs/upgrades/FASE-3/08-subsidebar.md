# Upgrade 08 — Sub-Folder Sidebar (Sidebar → Subsidebar)

**Tanggal:** 17 November 2026

## Latar

Sidebar hanya punya satu tingkat folder. Folder CBT / Ujian memuat 12 halaman
(7 CBT + 5 master data setelah penggabungan), terlalu panjang untuk satu
daftar datar. Diperlukan folder di dalam folder.

## Perubahan

### Dukungan sub-folder (kapabilitas baru)
1. **`public/assets/css/app.css`** — kelas baru: `.nav-subgroup` (wadah
   sub-folder), `.nav-sub-toggle` (tombol buka/tutup dengan chevron),
   `.nav-subsub` (daftar di dalam sub-folder, tampil bila `.open`), plus
   gaya `.current` agar sub-folder berisi halaman aktif tersorot.
2. **`public/assets/js/app.js`** — toggle grup kini menangani
   `.nav-group` **dan** `.nav-subgroup` memakai `:scope >` sehingga tiap
   tombol hanya mengontrol grup induk langsungnya (aman bersarang).
3. Versi cache asset dinaikkan (`app.css?v=20261117a`, `app.js?v=20261117`).

### Penerapan pada sidebar admin
Folder **CBT / Ujian** kini berisi sub-folder:

```
CBT / Ujian
├─ Persiapan Ujian : Bank Soal, Jadwal Ujian, Guru & Pengawas (admin)
├─ Monitoring
├─ Hasil & Laporan : Hasil Ujian, Leger Nilai, Analisis Soal
└─ Master Data     : Siswa, Jurusan, Kelas, Mata Pelajaran, Pengguna (admin)
```

- **Folder "Data Master" dihapus** — item-itemnya masuk sub-folder
  "Master Data" di dalam CBT / Ujian (sesuai permintaan).
- Variabel `$dataMasterActive` dihapus; `$cbtActive` kini gabungan tiga
  kunci sub-folder (`$cbtPrepareActive`, `$cbtResultActive`,
  `$cbtMasterActive`) + `monitoring`.
- Sub-folder dengan halaman aktif otomatis terbuka (`current open`).

Struktur sidebar akhir:

- Dashboard
- PPDB / SPMB
- Konten Situs
- CBT / Ujian (3 sub-folder + Monitoring)
- Sistem (Pengaturan, Log Aktivitas)

## Dampak

- Sidebar jauh lebih ringkas: 5 folder, tidak ada daftar datar panjang.
- Tidak ada perubahan route/URL/hak akses — hanya navigasi.

## Cara Verifikasi

1. Buka `/admin` → folder CBT / Ujian memuat 3 sub-folder + Monitoring.
2. Klik sub-folder "Persiapan Ujian" → daftar Bank Soal/Jadwal/Pengawas
   muncul; klik lagi → tertutup.
3. Buka `/admin/students` → sub-folder "Master Data" terbuka otomatis dan
   "Siswa" menyorot aktif.
4. Login sebagai guru → item "Guru & Pengawas" dan "Pengguna" tidak tampil.
