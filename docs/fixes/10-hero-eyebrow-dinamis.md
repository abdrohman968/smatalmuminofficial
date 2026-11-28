# Fix 10 — Eyebrow Tahun Ajaran Dinamis di Beranda

**Tanggal:** 16 November 2026
**Prioritas:** Sedang (konten statis yang harusnya dinamis)

## Masalah

`app/Views/site/home.php:56` menampilkan teks statis
`<span class="eyebrow">Tahun Ajaran 2026/2027</span>` — harus diubah manual
lewat edit kode setiap tahun ajaran berganti, sementara sumber data dinamis
sudah tersedia:

- `ppdb_year` (Pengaturan → SPMB), fallback
- `academic_year_active` (Pengaturan umum)

keduanya sudah dirangkai `SchoolProfile::spmb()['year']`
(`app/Core/SchoolProfile.php:204-207`) dan dikirim ke view sebagai `$spmb`.

## Perubahan

- `app/Views/site/home.php`
  - Tambah `$heroEyebrow`: `'Tahun Ajaran ' . $year` bila `$spmb['year']`
    terisi; fallback `'Website Resmi Sekolah'` bila kosong (hindari teks
    "Tahun Ajaran " yatim).
  - `<span class="eyebrow">` kini mencetak `<?= $e($heroEyebrow) ?>` (tetap
    di-escape).

## Dampak

- Beranda otomatis mengikuti tahun ajaran yang diatur di panel admin
  (Pengaturan), tanpa intervensi kode lagi.
- Konsisten dengan label tombol SPMB yang sudah dinamis
  (`spmb['primary_label']` memakai tahun yang sama).

## Cara Verifikasi

1. Admin → Pengaturan → ubah `ppdb_year`/tahun ajaran aktif → beranda eyebrow
   ikut berubah.
2. Kosongkan nilai → eyebrow memakai fallback "Website Resmi Sekolah".
