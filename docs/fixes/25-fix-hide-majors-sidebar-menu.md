# Fix 25 — Sembunyikan Menu "Data Jurusan" dari Sidebar

**Tanggal:** 27 November 2026
**Urutan:** Lanjutan audit Manajemen Soal No. 8 (lihat
[22-audit-manajemen-soal-lanjutan.md](22-audit-manajemen-soal-lanjutan.md))
**Prioritas:** Sedang (konsistensi docs/UI)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (190 tests, 1164 assertions)`.

## Masalah (data lama)

`app/Views/layouts/admin.php` masih merender sub-menu:

```html
<a href="/admin/majors" class="nav-subitem ...">Data Jurusan</a>
```

padahal keputusan arah FASE-3 (catatan pengembangan awal yang sudah
diterapkan) memutuskan menu itu **dihapus dari sidebar** karena alur SPMB
tanpa jurusan. Keputusan yang sama juga menegaskan route `/admin/majors`
sengaja dibiarkan agar masih bisa diakses lewat URL.

## Perubahan

- `app/Views/layouts/admin.php` — blok `<a href="/admin/majors" ...>` beserta
  ikon dan teks **Data Jurusan** dihapus dari grup **Master Data**.
- `tests/Integration/MasterDataWebRoutesTest.php` — tes baru:
  - render `/admin/students` → tidak ada `href="/admin/majors" class="nav-subitem"`
    dan tidak ada teks `Data Jurusan` di sidebar;
  - render `/admin/majors` → tetap menampilkan **Master Jurusan**, membuktikan
    route tidak ikut dihapus.

## Keputusan Implementasi

- **Route tidak dihapus**: `routes/web.php:203-213` (`/admin/majors` beserta
  import/template) tetap utuh sesuai keputusan arah FASE-3 yang sudah diterapkan.
- Tidak ada pengubahan `$activeMenu`; nilai `'majors'` kini tidak dipakai
  sidebar mana pun, tetapi dibiarkan di kode sebagai kemungkinan nilai lama
  (tidak memicu error).
- Tidak ada CSS/cache-buster baru: hanya menghapus satu elemen navigasi.

## Dampak & Catatan Data

- Tidak ada perubahan database atau data jurusan.
- Admin yang masih memerlukan halaman jurusan membuka langsung
  `/admin/majors`; tautan tidak tersedia di sidebar.
- Sidebar **Master Data** kini berisi: Data Siswa, Data Guru, Data Kelas,
  Mata Pelajaran.

## Verifikasi

`php vendor/bin/phpunit tests/Integration/MasterDataWebRoutesTest.php` → 5 tes
lulus, termasuk tes regresi sidebar vs route.
