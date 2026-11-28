# Upgrade 05 — Penyeimbangan Palet Warna (Badge & Chip)

**Tanggal:** 16 November 2026

## Latar

Setelah fitur verifikasi per-dokumen (Upgrade 02), beberapa badge dan chip
dokumen memakai kode warna ad-hoc yang hue-nya sedikit berbeda dari palet
desain sistem di `public/assets/css/app.css` — membuat tampilan terasa
timpang (hijau/merah/amber/biru ganda di halaman yang sama).

## Perubahan

Semua warna diseragamkan ke keluarga palet sistem (`app.css`):

| Makna | Sebelum (campuran) | Sesudah (sistem) |
|---|---|---|
| Hijau (sukses) | `#e3f7ec / #0c8a55 / #c8f0da` | `#e3f7ee / #047857 / #a7e3c8` |
| Merah (bahaya) | `#fee4e2 / #b42318 / #fecaca` | `#fdecee / #be123c / #f9c4cc` |
| Amber (menunggu) | `#fef3c7 / #b45309 / #fde68a` | `#fef4e2 / #9a5204 / #f5deb8` |
| Biru (info) | `#e0f2fe / #0369a1 / #bae6fd` | `#e8efff / #2f5fe0 / #c3d2fb` |

### Detail file

1. **`public/assets/css/app.css`** — varian chip baru `.ppdb-doc-chip.valid`
   dan `.ppdb-doc-chip.invalid` (mengganti style inline).
2. **`app/Views/admin/ppdb/verifikasi.php`** — chip dokumen kini pakai kelas
   `ppdb-doc-chip valid/invalid`, style inline hex dihapus.
3. **`app/Views/admin/ppdb/show.php`** — badge per-dokumen pakai kelas sistem
   `badge badge-success` / `badge badge-danger`; badge status
   (Menunggu/Terverifikasi/Diterima/Ditolak) disamakan ke palet sistem.
4. **`app/Views/admin/ppdb/{pendaftar,seleksi,dashboard,periode,halaman}.php`**
   — peta badge status & teks status disamakan ke palet yang sama.
5. **`app/Views/admin/classes/index.php`**, **`admin/subjects/index.php`** —
   badge jurusan disamakan.
6. **`app/Views/student/exam.php`**, **`admin/exams/tokens.php`** — aksen teks
   amber (`#b45309` → `#9a5204`).

## Prinsip

- Satu keluarga warna per makna di seluruh aplikasi admin — tidak ada lagi
  dua jenis hijau/merah berbeda di halaman yang sama.
- Badge/chip baru sebaiknya memakai kelas sistem (`badge badge-*`,
  `.ppdb-doc-chip`), bukan hex inline.

## Cara Verifikasi

Buka halaman-halaman berikut dan pastikan warna konsisten antar halaman:
Data Pendaftar, Verifikasi Berkas, Detail Pendaftar, Seleksi, Dashboard PPDB,
Data Kelas, Mata Pelajaran, Token Ujian.
