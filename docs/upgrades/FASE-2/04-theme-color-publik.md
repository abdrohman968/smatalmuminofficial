# Upgrade 04 — theme_color Diterapkan di Situs Publik

**Tanggal:** 16 November 2026

## Latar

Audit: `theme_color` mengubah warna panel admin & portal siswa, tetapi layout
situs publik tidak pernah membacanya — admin mengubah warna tema dan website
publik tidak berubah (CSS statis `--forest-*` di `site.css`).

## Perubahan

- `app/Core/Settings.php` — `palette()` kini juga menghasilkan shade `950`
  (mix primary ke hitam 0.35) untuk skala publik.
- `app/Views/layouts/public.php` — setelah `<link site.css>` disisipkan blok
  `<style id="brand-override">` yang meng-override `--forest-950/900/800/700/
  100/50` dengan turunan warna tema.

### Aturan penerapan
- Override hanya bila `theme_color` di Pengaturan **terisi valid** (hex 6 digit)
  **dan** berbeda dari default publik `#07543C` — tampilan bawaan situs tidak
  berubah sampai admin memilih warna sendiri.
- Nilai tidak valid / kosong → tidak ada injeksi (fallback CSS bawaan).

## Dampak

- Satu sumber warna brand untuk publik + admin + siswa: mengubah
  `theme_color` di Pengaturan kini mengubah website publik juga.
- Aksen marigold (`--accent`) sengaja tidak diubah — bagian dari sistem
  desain "Kampus Hijau Editorial".

## Cara Verifikasi

1. Admin → Pengaturan → ubah `theme_color` ke warna lain (mis. `#1D4ED8`)
   → beranda/berita/kontak kini berwarna biru pada elemen brand.
2. Kembalikan ke `#07543C` (default) → situs publik kembali persis seperti
   semula (tidak ada style override ter-render).
