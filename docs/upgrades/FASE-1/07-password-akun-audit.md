# P1-07 — Penggantian Password Wajib Verifikasi + Audit Pengaturan & Akun

**Tanggal:** 16 November 2026

## Temuan (SettingsController)

1. `updateAccount`: siapa pun dengan sesi aktif bisa mengganti password
   **tanpa memasukkan password lama** — sesi yang lupa dikunci di warnet /
   laptop teman cukup untuk membajak akun. Minimum password juga hanya 6
   karakter.
2. `update` (Pengaturan Sistem) tidak meninggalkan jejak audit: perubahan
   nama sekolah, warna tema, mode pemeliharaan, dll. tidak tercatat.

## Perbaikan

### updateAccount (form Pengaturan Akun)

- **Password saat ini wajib** hanya bila mengganti password: field
  `current_password` diverifikasi `password_verify` terhadap hash tersimpan;
  salah/kosong → 422 "Password saat ini tidak sesuai. Perubahan password
  dibatalkan." (username/nama/foto tanpa ganti password tidak perlu konfirmasi).
- **Minimum password 8 karakter** (sebelumnya 6).
- View `account.php` menambah field "Password Saat Ini" + teks bantuan baru.

### Jejak audit

- `SettingsController::update` → `AuditService::log('settings_update',
  'school_settings', null, ['changed' => [kunci yang berubah],
  'maintenance_mode' => ...])` — hanya kunci yang benar-benar berubah.
- `SettingsController::updateAccount` → `account_update` (username, foto
  diubah?, password diubah?) + `account_password_change` terpisah ketika
  password diganti.

## Verifikasi

1. `/account` ganti password tanpa mengisi "Password Saat Ini" → 422.
2. Isi password lama salah → 422; benar + password baru 8+ → sukses.
3. `Log Aktivitas` (`/admin/audit`) memuat entri `settings_update` setelah
   menyimpan Pengaturan, dan `account_password_change` setelah ganti password.
