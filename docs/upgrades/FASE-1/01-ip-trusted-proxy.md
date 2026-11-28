# P1-01 — IP Klien: X-Forwarded-For Hanya dari Proxy Tepercaya

**Tanggal:** 16 November 2026

## Temuan

`Request::ip()` (app/Core/Request.php) mengembalikan `HTTP_X_FORWARDED_FOR`
apa adanya bila ada. Klien dapat mengirim header ini sendiri sehingga:

- rate limit login/rate-limit berbasis IP mudah di-bypass (tiap request ganti IP),
- jejak audit `ip_address` dan log kontak/SPMB memuat IP palsu.

## Perbaikan

Aturan baru di `Request::ip()`:

1. Bila `TRUSTED_PROXIES` (.env, dipisah koma) **kosong** → selalu `REMOTE_ADDR`.
2. Bila `REMOTE_ADDR` **tidak** terdaftar sebagai proxy tepercaya → `REMOTE_ADDR`.
3. Bila datang dari proxy tepercaya → ambil **hop paling kanan di XFF yang bukan
   proxy tepercaya** (klien asli), dengan validasi `filter_var(IP)`. Jika semua
   hop adalah proxy → fallback `REMOTE_ADDR`.

## Konfigurasi

```env
# Contoh: Nginx lokal + Cloudflare
TRUSTED_PROXIES=127.0.0.1,173.245.48.0/20-isi-IP-langsung
```

Catatan: implementasi membandingkan IP persis (bukan CIDR); isi IP internal
proxy (mis. `127.0.0.1` atau IP LB hosting). Kosongkan bila aplikasi dilayani
langsung (Laragon/vhost tanpa proxy).

## Verifikasi

Test baru `tests/Unit/RequestTrustedProxyTest.php` (4 kasus):
- tanpa TRUSTED_PROXIES → XFF diabaikan,
- dari proxy tepercaya → hop klien asli diambil,
- XFF palsu tanpa proxy → diabaikan (kasus serangan asli),
- semua hop adalah proxy → fallback REMOTE_ADDR.
