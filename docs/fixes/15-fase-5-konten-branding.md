# Fase 5 — Konten, Branding, dan Konsistensi

Tanggal: 23 November 2026
Status: Selesai. `php vendor/bin/phpunit` → `OK (177 tests, 1098 assertions)`.

## Perubahan

| # | Item | Detail |
|---|---|---|
| 1 | Samakan nama aplikasi | `app_name` seeder dan `.env` (`APP_NAME`) diset ke `SMATA-EDU V.2` (sesuai DB). |
| 2 | Konten awal website | `php bin/console content:seed` dijalankan: halaman draf (sejarah, visi-misi, sambutan, struktur, fasilitas), FAQ umum, pengumuman sambutan draf, kebijakan privasi. Semua berstatus draf untuk ditinjau admin. |
| 3 | Teacher import konsisten | Password kosong sekarang dibuat acak (bukan NIP), dengan halaman **Password Awal Guru** + unduh Excel + tutup sesi (pola sama seperti siswa). |
| 4 | Panduan | README dan template import guru diperbarui: password opsional, jika kosong dibuat acak. |
| 5 | Logo/favicon | Tidak diubah otomatis; diunggah admin lewat Pengaturan Sistem (fitur sudah ada). |

## Catatan
- Akun demo (`guru`, `siswa`) dan password admin/guru **tidak** dihapus/diubah otomatis demi keamanan; lakukan manual via panel/CLI sebelum rilis (`php bin/console user:create`).
- Konten publik (teks SPMB, kontak, visi/misi final) tetap diisi admin lewat panel konten.

## Verifikasi
- `php -l` seluruh file: bersih.
- `php vendor/bin/phpunit --no-coverage`: `OK (177 tests, 1098 assertions)`.
- `storage/logs` dan `storage/backups` dibersihkan.
