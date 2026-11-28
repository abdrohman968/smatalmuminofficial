# Upgrade 06 — Form Profil: Foto Kepala Sekolah & Koordinat GPS

**Tanggal:** 16 November 2026

## Latar

Audit: kolom `principal_photo_path`, `latitude`, `longitude` ada di skema
`school_profile` dan ditulis repository, tetapi tidak bisa diubah dari UI
(field tidak ada di form admin — nilai lama ditulis balik apa adanya).

## Perubahan

### `app/Controllers/Admin/Content/ProfileController.php`
- `update()` kini memproses:
  - **Foto kepala sekolah** (`principal_photo`): validasi 2 MB + sniff MIME
    (JPG/PNG/WEBP/GIF), nama acak `p_<hex>`, disimpan di
    `storage/uploads/avatars` (di luar docroot), dilayani publik lewat route
    lama `/media/avatar/{filename}` (AvatarController: anti-traversal +
    whitelist MIME). Checkbox "hapus foto ini" menghapus file lama. Foto lama
    ikut terhapus saat diganti (tidak menumpuk).
  - **Koordinat**: `latitude` (-90..90) dan `longitude` (-180..180), wajib
    numerik bila diisi; kosong = null.
- Helper baru `storeImage()` (pola sama dengan `SettingsController::storeImage`)
  dan `deleteStoredImage()` (basename + whitelist karakter).

### `app/Views/admin/content/profile.php`
- Form kini `enctype="multipart/form-data"`.
- Field "Foto kepala sekolah" dengan preview foto saat ini + opsi hapus.
- Field "Latitude" dan "Longitude" di bagian Alamat.

## Dampak

- Data profil sekolah lengkap: sambutan bisa menyertakan foto kepala sekolah,
  koordinat siap dipakai JSON-LD lokasi (Fase 3).
- File foto tetap disimpan non-docroot dan hanya dilayani controller.

## Cara Verifikasi

1. Admin → Konten → Profil Sekolah → unggah foto → tersimpan di
   `storage/uploads/avatars/`, preview tampil di form, foto terlihat via
   `/media/avatar/{nama-file}`.
2. Centang hapus → file terhapus, field `principal_photo_path` jadi null.
3. Isi koordinat non-numerik → pesan kesalahan; nilai valid → tersimpan.
