# Upgrade 09 — Restrukturisasi Sub-Sidebar CBT / Ujian

**Tanggal:** 17 November 2026

## Latar

Permintaan perubahan struktur folder CBT / Ujian:
sub-bagian diberi nama dan isi baru, **tanpa dropdown** (langsung terbuka
saat folder diklik), serta penggabungan/penghapusan menu ganda
(Pengguna, Guru & Pengawas, Jurusan).

## Perubahan

### 1. Sub-bagian baru, selalu terbuka
Sub-dropdown (`.nav-subgroup` + tombol toggle) diganti **label seksi statis**
(`.nav-subhead` — teks kecil kapital). Klik "CBT / Ujian" langsung menampilkan
semuanya:

```
CBT / Ujian
─ Master Data      : Data Siswa, Data Guru, Data Kelas, Mata Pelajaran
─ Manajemen Soal   : Bank Soal, Jadwal Ujian, Monitoring
─ Hasil & Laporan  : Hasil Ujian, Leger Nilai, Analisis Soal
```

- CSS `app.css`: blok `.nav-subgroup/.nav-sub-toggle/.nav-subsub` dihapus,
  diganti `.nav-subhead`.
- JS `app.js`: kembali ke toggle tingkat folder saja (grup bersarang tidak
  dipakai lagi).
- Versi cache: `app.css?v=20261117b`, `app.js?v=20261117b`.

### 2. Penamaan & penggabungan menu
| Sebelum | Sesudah |
|---|---|
| Siswa | **Data Siswa** |
| Guru & Pengawas | **Data Guru** (menu + judul halaman + import) |
| Kelas | **Data Kelas** (judul halaman "Daftar Kelas & Rombel") |
| Pengguna | **Dihapus dari sidebar** — menu ini hanya mengelola akun admin; akun guru ada di Data Guru, akun siswa di Data Siswa (pesan error & teks bantu di halaman Pengguna ikut diperbarui) |
| Jurusan | **Dihapus dari sidebar** (sesuai keputusan: alur SPMB tanpa jurusan) |

Route lama tidak dihapus: `/admin/users` dan `/admin/majors` tetap dapat
diakses lewat URL bila diperlukan.

### 3. Tahun Ajaran
Tahun ajaran aktif **sudah dikelola di menu Sistem → Pengaturan** (field
"Tahun Ajaran Aktif", dipakai beranda, kelas, dan SPMB), jadi tidak dibuat
menu terpisah — pilihan ini sesuai alternatif yang disarankan.

### 4. Variabel layout
`$cbtPrepareActive/$cbtResultActive/$cbtMasterActive` digabung kembali jadi
satu `$cbtActive` berisi 10 kunci menu; `$dataMasterActive` sudah tidak ada.
Menu `/admin/users` dan `/admin/majors` tidak lagi menyorot folder apa pun.

## Dampak

- Satu klik pada "CBT / Ujian" menampilkan seluruh 10 tautan berlabel seksi —
  tanpa klik kedua.
- Tidak ada menu ganda; penamaan konsisten ("Data X").

## Cara Verifikasi

1. Buka `/admin` → klik "CBT / Ujian" → ketiga seksi (Master Data,
   Manajemen Soal, Hasil & Laporan) langsung tampil semua.
2. Menu Pengguna, Jurusan tidak ada; Data Guru muncul dengan nama baru.
3. Buka `/admin/teachers` → judul halaman "Data Guru".
4. Login guru → Data Guru tetap terlihat (bukan item khusus admin lagi).
