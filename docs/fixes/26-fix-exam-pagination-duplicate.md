# Fix 26 — Satukan Definisi `.exam-pagination` yang Dobel

**Tanggal:** 27 November 2026
**Urutan:** Lanjutan audit Manajemen Soal No. 9 (lihat
[22-audit-manajemen-soal-lanjutan.md](22-audit-manajemen-soal-lanjutan.md))
**Prioritas:** Rendah (kebersihan CSS, risiko regresi visual)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (190 tests, 1164 assertions)`.

## Masalah (data lama)

`public/assets/css/app.css` memiliki dua aturan `.exam-pagination` di luar
media query:

- `app.css:1506` — gaya kartu: `border`, `border-radius`, `margin-top: 12px`,
  `gap: 10px`, `padding: 10px 14px`, `font-size: 12px`.
- `app.css:4913` — gaya pagination global bersama `.table-footer`,
  `.pagination-bar`, `.pagination`: `gap: 12px`, `padding: 10px 18px`,
  `border-top`, `font-size: 12.5px`.

Aturan kedua menimpa sebagian deklarasi pertama, sehingga nilai akhir yang
benar-benar dipakai browser adalah **gabungan** keduanya. Peraturan yang
tersebar di dua tempat menyulitkan perawatan dan berisiko berubah tidak
sengaja saat salah satu blok disunting.

## Nilai Efektif Sebelum Perubahan

| Properti | Sumber akhir |
|---|---|
| `display`, `align-items`, `justify-content`, `flex-wrap` | sama di kedua blok |
| `gap: 12px` | blok global |
| `padding: 10px 18px` | blok global |
| `font-size: 12.5px` | blok global |
| `color: var(--ink-500)`, `background: #fff` | sama di kedua blok |
| `margin-top: 12px` | blok kartu (tidak dioverride) |
| `border: 1px solid var(--border)` + `border-radius: var(--radius-md)` | blok kartu (`border-top` global hanya menimpa sisi atas dengan nilai identik) |

## Perubahan

- `public/assets/css/app.css`
  - Blok lama di `:1506` **dihapus**.
  - `.exam-pagination` **dikeluarkan** dari grup `.table-footer` /
    `.pagination-bar` / `.pagination` sehingga grup itu hanya mengatur
    selector lain.
  - Satu aturan `.exam-pagination` baru ditulis di bekas lokasi blok global,
    berisi gabungan nilai efektif di tabel atas. Tidak ada lagi definisi
    `.exam-pagination` ganda di luar media query.
  - Kemunculan tersisa: satu definisi utama, dua selector turunan
    (`.exam-pagination > span`, `> span strong`), dan satu override di dalam
    `@media (max-width: 640px)` — semua sesuai kondisi awal.
  - Jumlah brace CSS tetap seimbang: 1558 `{` / 1558 `}`.

- `app/Views/layouts/admin.php` dan `app/Views/layouts/student.php`
  - Cache-buster dinaikkan: `app.css?v=20261127a` → `app.css?v=20261127b`.
  - Kedua layout perlu diubah agar admin dan siswa tidak memakai CSS lama.

## Keputusan Implementasi

- **Tampilan tidak berubah.** Setiap properti efektif sebelum perubahan
  dipertahankan persis, termasuk border penuh dan radius kartu pada halaman
  Jadwal Ujian. Tidak ada perubahan pada `.table-footer`, `.pagination-bar`,
  atau `.pagination`.
- **Tidak memakai override tambahan.** Menambahkan blok
  `.exam-pagination { margin-top; border; border-radius; }` setelah grup
  teknisnya benar, tetapi masih meninggalkan selector itu di dua aturan.
  Dengan satu definisi penuh, kriteria docs "hanya satu definisi di luar media
  query" terpenuhi tanpa perlu mengandalkan urutan override.
- **Tidak ada perubahan PHP/DB.** Tidak ada migrasi baru.

## Dampak & Catatan Data

- Empat halaman pemakai `.exam-pagination` tetap memakai gaya yang sama:
  `admin/exams/index.php`, `admin/monitoring/index.php`,
  `admin/reports/index.php`, `admin/reports/results.php`.
- Struktur HTML pagination tidak disentuh; perubahan murni CSS + query string
  asset.

## Verifikasi

- `php -l` untuk `app/Views/layouts/admin.php`,
  `app/Views/layouts/student.php`, dan
  `tests/Integration/MasterDataWebRoutesTest.php` → lolos.
- Pengecekan braces `app.css` → seimbang.
- `php vendor/bin/phpunit` → `OK (190 tests, 1164 assertions)`, exit code 0.
- Tidak ada test yang bergantung pada nilai cache-buster lama (dicek via
  grep pada `tests/`).
