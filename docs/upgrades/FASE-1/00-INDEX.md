# Fase 1 — Pengerasan Keamanan

Tanggal: 16 November 2026
Status: Selesai — seluruh suite pengujian lulus (165 tests, 752 assertions).

Fase 1 menutup temuan audit keamanan: bypass IP spoofing, formulir publik
tanpa rate limit/captcha, race condition nomor pendaftaran, header keamanan
lengkap, konfigurasi mati (SESSION_LIFETIME), mode pemeliharaan bocor,
penggantian password tanpa verifikasi, pengaturan tanpa jejak audit, log
tanpa rotasi, dan health endpoint membocorkan detail sistem.

## Daftar Deliverable

| # | File catatan | Ringkasan |
|---|---|---|
| 1 | [01-ip-trusted-proxy.md](01-ip-trusted-proxy.md) | `Request::ip()` tidak lagi memercayai XFF sembarangan |
| 2 | [02-rate-limit-formulir-publik.md](02-rate-limit-formulir-publik.md) | Rate limit SPMB daftar/cek status & form kontak |
| 3 | [03-turnstile-consent-uu-pdp.md](03-turnstile-consent-uu-pdp.md) | Captcha Turnstile opsional + persetujuan UU PDP wajib |
| 4 | [04-nomor-pendaftaran-transaksional.md](04-nomor-pendaftaran-transaksional.md) | Nomor SPMB atomik (FOR UPDATE + unique key) |
| 5 | [05-header-https-hsts-csp.md](05-header-https-hsts-csp.md) | HSTS, CSP, force-HTTPS, `camera=(self)` |
| 6 | [06-session-maintenance.md](06-session-maintenance.md) | `SESSION_LIFETIME` hidup kembali + pemeliharaan menutup semua rute non-admin |
| 7 | [07-password-akun-audit.md](07-password-akun-audit.md) | Ganti password wajib password lama + min 8; audit pengaturan & akun |
| 8 | [08-audit-log-viewer.md](08-audit-log-viewer.md) | Penampil log aktivitas di panel admin |
| 9 | [09-rotasi-log.md](09-rotasi-log.md) | Log harian berputar + batas ukuran + retensi |
| 10 | [10-health-endpoint-minimal.md](10-health-endpoint-minimal.md) | `/health` tidak lagi bocorkan detail sistem ke publik |
| 11 | [11-csrf-global.md](11-csrf-global.md) | CSRF kini diverifikasi global untuk semua POST di Router |

## Konfigurasi Baru (.env)

| Kunci | Default | Fungsi |
|---|---|---|
| `TRUSTED_PROXIES` | kosong | IP proxy tepercaya (Nginx/Cloudflare/LB); kosong = XFF diabaikan |
| `APP_FORCE_HTTPS` | `false` | Redirect 301 semua HTTP → HTTPS |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | kosong | Captcha SPMB (kosong = fitur mati) |
| `LOG_KEEP_DAYS` | `14` | Retensi log harian |
| `SESSION_LIFETIME` | `7200` | **Kini benar-benar dipakai** (sebelumnya terabaikan) |

## Aktivasi di Produksi

1. **HTTPS**: set `SESSION_SECURE=true` + `APP_FORCE_HTTPS=true` setelah HTTPS berjalan.
2. **Proxy**: bila di belakang Nginx/Cloudflare/LB, isi `TRUSTED_PROXIES` (IP internal), jika tidak IP yang dicatat = IP proxy, dan rate limit dihitung per proxy.
3. **Captcha** (opsional): daftar Turnstile di Cloudflare → isi kedua kunci.
