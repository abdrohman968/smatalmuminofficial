# Upgrade Fase 2 — Integrasi yang Belum Diterapkan

Tanggal: 16 November 2026
Status: Selesai — seluruh suite pengujian lulus (160 tests, 742 assertions), smoke test scheduler OK.

Fase 2 menutup integrasi yang di audit belum diterapkan. Semua perubahan
bersifat tambahan (tidak mengubah alur lama) dan fitur eksternal (email/WA)
berkarakter **best-effort**: gagal kirim tidak pernah mengganggu alur utama,
cukup dicatat di `storage/logs/app.log`.

## Daftar Deliverable

| # | File catatan | Ringkasan |
|---|---|---|
| 1 | [01-notifikasi-email-wa.md](01-notifikasi-email-wa.md) | NotificationService (email + WA gateway) untuk kontak baru & pendaftar SPMB baru |
| 2 | [02-kartu-pendaftaran-pdf.md](02-kartu-pendaftaran-pdf.md) | Kartu pendaftaran SPMB PDF untuk pendaftar (verifikasi tanggal lahir) |
| 3 | [03-scheduler.md](03-scheduler.md) | `php bin/console schedule`: auto-finish sesi expired, purge proctor shot & rate-limit |
| 4 | [04-theme-color-publik.md](04-theme-color-publik.md) | `theme_color` kini diterapkan pada layout situs publik |
| 5 | [05-media-picker-editor.md](05-media-picker-editor.md) | Sisip gambar dari pustaka media langsung di editor berita/halaman |
| 6 | [06-profil-foto-koordinat.md](06-profil-foto-koordinat.md) | Form profil: foto kepala sekolah + koordinat GPS |

## Konfigurasi Baru (.env)

| Kunci | Default | Fungsi |
|---|---|---|
| `MAIL_ENABLED` | `false` | Aktifkan email (fungsi `mail()` server) |
| `MAIL_FROM`, `MAIL_FROM_NAME` | kosong | Identitas pengirim email |
| `NOTIF_ADMIN_EMAIL` | kosong | Tujuan pemberitahuan admin; kosong = email profil sekolah |
| `WA_ENABLED` | `false` | Aktifkan notifikasi WhatsApp |
| `WA_API_URL`, `WA_API_TOKEN` | kosong | Gateway kompatibel Fonnte/Wablas |
| `PROCTOR_RETENTION_DAYS` | `30` | Retensi snapshot kamera proctor |

## Aktivasi

1. **Email**: set `MAIL_ENABLED=true` + `MAIL_FROM` (hosting harus menyediakan sendmail).
2. **WhatsApp**: daftar ke gateway (Fonnte/Wablas), isi `WA_ENABLED=true`, `WA_API_URL`, `WA_API_TOKEN`.
3. **AI generator soal** (dari Fase 2 rencana, tinggal konfigurasi): isi `AI_API_KEY` (+ opsional `AI_BASE_URL`/`AI_MODEL`).
4. **Cron scheduler** (hosting/Linux): `*/5 * * * * cd /path/proyek && php bin/console schedule >> storage/logs/schedule.log 2>&1`

## Catatan Pemeliharaan

- Notifikasi dikirim sinkron (tanpa antrean). Volume rendah (formulir publik)
  aman; jika nanti pendaftaran serentak besar, pindahkan ke tabel `jobs` (Fase 3).
- Purge proctor memakai `LIMIT 500` per jalanan agar hemat — jalankan cron
  beberapa kali untukembersihkan backlog besar.
