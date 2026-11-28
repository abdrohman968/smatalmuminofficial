# Upgrade 07 — Menu Admin Umum: Dashboard Menyeluruh & Folder Terfokus

**Tanggal:** 17 November 2026

## Latar

Aplikasi kini menjadi platform sekolah yang umum (website + SPMB + CBT), tapi
beberapa bagian menu admin masih berprioritas CBT:

- Dashboard memakai judul "Panel Administrasi CBT" dan kartu statistiknya
  semua tentang CBT/data master (Siswa, Kelas, Mapel, Soal, Jadwal) — tanpa
  angka situs (berita, pesan) maupun SPMB.
- "Guru & Pengawas" (pengawas ujian) ditempatkan di Data Master padahal
  fungsinya khusus CBT.
- Pengaturan dan Log Aktivitas jadi dua menu lepas di dasar sidebar.

## Perubahan

### Dashboard (`AdminController::dashboard` + `admin/dashboard.php`)
1. Kartu statistik diperluas 5 → 8, **urutan umum dulu**:
   Total Siswa, Pendaftar SPMB, Berita Terbit, Pesan Baru, Total Kelas,
   lalu CBT: Total Soal, Jadwal Aktif, Sesi Berlangsung.
   (Kartu "Mata Pelajaran" dihapus — data tetap ada di Data Master.)
2. Panel baru **"SPMB — Status Pendaftar"**: badge jumlah menunggu /
   terverifikasi / diterima / ditolak + daftar hari ini, tiap badge
   taut ke daftar pendaftar dengan filter status.
3. Judul diubah: "Selamat datang di Panel Administrasi — ringkasan situs,
   SPMB, dan CBT."
4. Tautan panel Aktivitas Terbaru diarahkan ke `/admin/audit` (Log
   Aktivitas), bukan Monitoring yang khusus CBT.
5. Warna ikon kartu disamakan ke palet sistem (kelanjutan Upgrade 05).

### Sidebar (`app/Views/layouts/admin.php`)
1. **"Guru & Pengawas" pindah ke folder CBT / Ujian** (setelah Monitoring,
   hanya admin) — Data Master kini murni data akademik umum: Siswa, Jurusan,
   Kelas, Mata Pelajaran, Pengguna.
2. **Pengaturan + Log Aktivitas digabung** jadi folder "Sistem" (dua
   sub-item) — tidak ada lagi menu lepas di dasar sidebar.

Struktur sidebar akhir:

- Dashboard
- PPDB / SPMB
- Konten Situs
- Data Master (Siswa, Jurusan, Kelas, Mata Pelajaran, Pengguna*)
- CBT / Ujian (Bank Soal, Jadwal, Monitoring, Guru & Pengawas*, Hasil,
  Leger, Analisis)
- Sistem (Pengaturan, Log Aktivitas)

*) hanya admin.

## Dampak

- Pembukaan admin langsung membaca kondisi menyeluruh situs: berapa pendaftar
  SPMB, berita, pesan masuk, dan kegiatan CBT.
- Setiap folder benar-benar tematik; tidak ada item CBT yang "nyasar" di
  folder umum.
- Tidak ada perubahan route/URL maupun hak akses — hanya sumber data
  dashboard dan tata letak menu.

## Cara Verifikasi

1. `/admin/dashboard` → 8 kartu (umum dulu) + panel SPMB + grafik CBT.
2. Sidebar → "Guru & Pengawas" ada di folder CBT (akun admin); akun guru
   tidak melihatnya.
3. Folder "Sistem" berisi Pengaturan dan Log Aktivitas, terbuka otomatis di
   halaman tersebut.
