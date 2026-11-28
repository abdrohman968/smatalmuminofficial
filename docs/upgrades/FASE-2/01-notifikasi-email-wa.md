# Upgrade 01 — Notifikasi Email & WhatsApp

**Tanggal:** 16 November 2026

## Latar

Audit menemukan tidak ada pengiriman notifikasi sama sekali: pesan kontak dan
pendaftaran SPMB hanya tersimpan ke database; admin harus mengecek panel;
pendaftar hanya melihat nomor pendaftaran sekali (diminta screenshot sendiri).

## Perubahan

### Service baru: `app/Services/NotificationService.php`
- `sendEmail(string $to, string $subject, string $html): bool` — fungsi `mail()`
  bawaan server dengan header MIME UTF-8 + subject base64-encoded.
- `sendWhatsApp(string $phone, string $message): bool` — POST JSON
  `{target, message}` ke `WA_API_URL` dengan `Authorization: Bearer` (kompatibel
  Fonnte/Wablas); cURL dengan fallback `file_get_contents`.
- `notifyAdmin(string $subject, string $html, string $waMessage)` — email ke
  `NOTIF_ADMIN_EMAIL` (fallback: email profil sekolah) + WA ke
  `admin_whatsapp` (Pengaturan, fallback: WhatsApp profil sekolah).
- `normalizePhone()` — normalisasi nomor ke format 628….
- Semua pengiriman dibungkus try/catch di pemanggil + dicatat Logger
  (`notification.email.sent/failed/wa.*`), tidak pernah mengganggu alur utama.

### Integrasi
1. **Formulir kontak** (`ContactController::submit`) — setelah pesan tersimpan,
   admin menerima notifikasi (email + WA) berisi nama, kontak, subjek, isi pesan.
2. **Pendaftaran SPMB** (`PpdbController::register`) —
   - pendaftar (email orang tua bila diisi) menerima konfirmasi berisi nomor
     pendaftaran;
   - admin menerima pemberitahuan pendaftar baru (nomor, nama, NISN, orang tua).

### Konfigurasi (.env.example)
`MAIL_ENABLED`, `MAIL_FROM`, `MAIL_FROM_NAME`, `NOTIF_ADMIN_EMAIL`,
`WA_ENABLED`, `WA_API_URL`, `WA_API_TOKEN`.

## Dampak

- Admin tidak lagi melewatkan pesan/pendaftar baru.
- Pendaftar menerima bukti pendaftaran via email (bila email diisi).
- Tanpa konfigurasi, perilaku aplikasi tidak berubah (semua notifikasi dilewati).

## Cara Verifikasi

1. Tanpa config → notifikasi dilewati, `storage/logs/app.log` berisi
   `notification.email.disabled` — alur utama tetap sukses.
2. Dengan `MAIL_ENABLED=true` + `MAIL_FROM` valid → kirim pesan via `/kontak`
   → email masuk ke `NOTIF_ADMIN_EMAIL`/email profil sekolah.
3. Dengan gateway WA aktif → `sendWhatsApp` mengirim ke `admin_whatsapp`.
