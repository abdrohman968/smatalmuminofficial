# P1-05 — Header Keamanan: HSTS, CSP, Force-HTTPS, Camera Policy

**Tanggal:** 16 November 2026

## Temuan (public/index.php)

- Tidak ada HSTS, tidak ada CSP.
- `Permissions-Policy: camera=()` **memblokir kamera di semua halaman** —
  padahal proctoring CBT membutuhkan `getUserMedia` di halaman ujian.
- Tidak ada cara memaksa HTTPS di level aplikasi.

## Perbaikan (public/index.php)

### HTTPS & HSTS
- `APP_FORCE_HTTPS=true` → request GET yang masih HTTP di-redirect 301 ke
  `https://{host}{uri}` (health endpoint dikecualikan).
- `Strict-Transport-Security: max-age=31536000; includeSubDomains` hanya saat
  melayani HTTPS (`$isSecure`).

### Content-Security-Policy (dasar)

```
default-src 'self';
script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com;
style-src  'self' 'unsafe-inline' https://fonts.googleapis.com;
font-src   'self' data: https://fonts.gstatic.com;
img-src    'self' data: blob: https:;
connect-src 'self';
frame-src  https://challenges.cloudflare.com;
object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'
```

- `'unsafe-inline'` untuk script/style masih diperlukan: layout & halaman
  ujian memakai inline JS/style besar (JSON-LD, konfigurasi ujian).
- Eksternal yang diizinkan hanya Google Fonts + Cloudflare Turnstile.
- `img-src https:` dipertahankan agar konten lama bergambar eksternal tetap
  tampil (kebijakan konten ke depan: gunakan pustaka media — P2-05).

### Permissions-Policy

`camera=()` → `camera=(self)`: proctoring CBT (getUserMedia same-origin)
kembali berfungsi; microphone/geolocation tetap diblokir.

## Verifikasi

- `curl -I https://domain` → header `Strict-Transport-Security`,
  `Content-Security-Policy`, `Permissions-Policy: camera=(self) ...` ada.
- Halaman ujian siswa: kamera snapshot proctor tetap terkirim.
- Devtools console tanpa pelanggaran CSP baru pada halaman publik/admin/ujian
  (jika ada aset eksternal baru di masa depan, tambahkan ke CSP secara
  eksplisit).
