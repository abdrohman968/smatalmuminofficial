# Fix 61: Perpindahan menu panel admin terasa hentakan

**Ruang lingkup:** animasi konten panel admin pada `public/assets/css/app.css` dan
cache-buster aset di layout admin serta siswa.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (289 tests, 1563 assertions)`.

## Permintaan

User melaporkan hentakan loading yang cukup terasa ketika berpindah menu di panel
admin, misalnya dari CBT ke Manajemen Soal atau Pengaturan. Animasi harus dibuat
lebih halus dan tidak mengganggu fokus.

## Penyebab

Setiap kali halaman admin dirender, `.content` menjalankan animasi:

```css
animation: smoothContentFade 0.15s cubic-bezier(0.16, 1, 0.3, 1);

@keyframes smoothContentFade {
    from { opacity: 0.85; transform: translateY(2px); }
    to { opacity: 1; transform: translateY(0); }
}
```

Kombinasi `opacity: 0.85` dan `translateY(2px)` membuat seluruh konten
sedikit bergeser dan tampak "melompat" saat navigasi. Kurva `cubic-bezier` yang
tajam memperkuat efek tersebut pada layar dengan refresh rate rendah.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | `.content` | `0.15s cubic-bezier(0.16, 1, 0.3, 1)` | `0.12s ease-out` |
| 2 | `@keyframes smoothContentFade` | `opacity` 0.85 → 1 plus `translateY(2px)` | `opacity` 0.96 → 1 tanpa pergeseran |
| 3 | Aksesibilitas | Tidak ada pengecualian | `@media (prefers-reduced-motion: reduce)` mematikan animasi |
| 4 | Cache-buster | `app.css?v=20261129i`, `app.js?v=20261127p` | `app.css?v=20261129j`, `app.js?v=20261129a` |
| 5 | Tes | Belum ada jaminan gaya transisi | `AdminTransitionAnimationTest.php` memeriksa durasi, absence of `translateY`, reduced motion, dan versi aset |

`@view-transition { navigation: auto; }` hanya dimuat oleh layout publik lewat
`site.css`, sehingga tidak diubah karena laporan khusus untuk panel admin.

## Aturan

- Transisi halaman admin hanya berupa perubahan opasitas singkat; tidak boleh
  menggeser layout, mengubah tinggi konten, atau memicu scroll bar.
- Preferensi sistem `prefers-reduced-motion` harus dihormati.
- Perubahan CSS/JS wajib disertai cache-buster baru di layout admin dan siswa,
  serta panduan `DEPLOY.md`.
- Route lama tidak dihapus, tidak ada migrasi atau perubahan skema.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Animasi `.content` tidak memakai `translateY` | PASS |
| Durasi fade 0,12 detik dan `ease-out` | PASS |
| `prefers-reduced-motion` mematikan animasi | PASS |
| Layout admin dan siswa memakai `app.css?v=20261129j` | PASS |
| Layout admin dan siswa memakai `app.js?v=20261129a` | PASS |
| `DEPLOY.md` mengikuti cache-buster terbaru | PASS |
| Tidak ada perubahan pada `@view-transition` situs publik | PASS |
| Tidak ada perubahan zona waktu atau konversi runtime | PASS |
| `php -l` tes baru | PASS |
| Tes terarah animasi | PASS, `OK (3 tests, 10 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (289 tests, 1563 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 11 migrasi terapan |

## Verifikasi

- `php -l tests/Unit/AdminTransitionAnimationTest.php`: lolos.
- `php vendor/bin/phpunit tests/Unit/AdminTransitionAnimationTest.php` →
  `OK (3 tests, 10 assertions)`.
- `php vendor/bin/phpunit` → `OK (289 tests, 1563 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
