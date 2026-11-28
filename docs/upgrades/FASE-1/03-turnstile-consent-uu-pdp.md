# P1-03 — Captcha Turnstile (Opsional) + Persetujuan UU PDP

**Tanggal:** 16 November 2026

## Temuan

Formulir pendaftaran SPMB online tidak punya captcha dan tidak mencantumkan
persetujuan pemrosesan data pribadi — kewajiban legalitas menurut UU No. 27
Tahun 2022 (UU PDP) untuk pengolahan data anak/orang tua.

## Perbaikan

### Persetujuan UU PDP (wajib, selalu aktif)

- Checkbox baru "Persetujuan & verifikasi" (fieldset 4) di `ppdb/register.php`:
  persetujuan pengolahan data calon murid dan orang tua/wali untuk keperluan
  seleksi, merujuk UU PDP. Wajib (`required`, divalidasi ulang di server).
  Tidak mencentang → formulir tidak terkirim, pesan kesalahan tampil.

### Captcha Cloudflare Turnstile (opsional)

- Service baru `app/Services/TurnstileService.php`:
  - `enabled()` — aktif hanya bila `TURNSTILE_SITE_KEY` + `TURNSTILE_SECRET_KEY`
    keduanya terisi;
  - `verify(token, ip)` — POST `https://challenges.cloudflare.com/turnstile/
    v0/siteverify` (cURL, fallback stream), token sekali pakai, hasil dicatat
    di log (`turnstile.verify_failed` beserta kode error Cloudflare).
- `PpdbController::register` memvalidasi token `cf-turnstile-response` hanya
  bila enabled — tanpa konfigurasi, formulir tetap bekerja tanpa captcha.
- Widget `.cf-turnstile` dirender di form (tema light, bahasa Indonesia) +
  script challenges.cloudflare.com (diizinkan di CSP, lihat P1-05).

### Konfigurasi (.env.example)

```env
TURNSTILE_SITE_KEY=0x...
TURNSTILE_SECRET_KEY=0x...
```

## Verifikasi

1. Tanpa kunci → form tanpa widget; kirim sukses tanpa token (suite lulus).
2. Dengan kunci → widget muncul; tanpa token → error "Verifikasi manusia
   (captcha) gagal"; token valid dari widget → sukses.
3. Tanpa mencentang persetujuan → error "Persetujuan pemrosesan data pribadi
   wajib dicentang."
