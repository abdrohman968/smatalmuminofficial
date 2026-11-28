# Upgrade 05 — Picker Pustaka Media di Editor Berita/Halaman

**Tanggal:** 16 November 2026

## Latar

Audit: pustaka media tidak terhubung ke editor konten — gambar pada isi berita/
halaman harus disisipkan manual via URL eksternal; gambar yang diunggah ke
`/admin/konten/media` tidak bisa dipilih dari form.

## Perubahan

### Endpoint JSON: `GET /admin/konten/media/api`
- `MediaController::api()` — daftar 30 gambar terbaru (atau hasil pencarian
  nama berkas), berupa `{id, url, filename, alt}`; URL melalui
  `SchoolProfile::mediaUrl()`. Route terdaftar dalam grup CMS (role: admin).

### Editor: `public/assets/js/rich-editor.js`
- Toolbar editor konten mendapat tombol baru 🖼 "Sisipkan gambar dari pustaka
  media" (di editor naskah soal compact tombol ini tidak muncul — hanya
  toolbar full).
- Modal picker: grid thumbnail + pencarian nama berkas + status; klik
  thumbnail menyisipkan `<img src="..." alt="...">` di posisi kursor
  (`execCommand insertHTML`, fallback `insertImage`).
- Base URL aware (`window.__APP_BASE`) agar tetap benar saat aplikasi
  dilayani dari subdirektori.
- Modal mendukung Escape/tutup/klik-luar.

## Dampak

- Gambar pada isi konten kini bersumber dari pustaka media (terkontrol,
  ter-meta, tidak lagi menaut ke hosting eksternal).
- HTML sisipan tetap melewati `ContentSanitizer` saat disimpan (img dengan
  path internal adalah tag yang diizinkan).

## Cara Verifikasi

1. Admin → Konten → Berita → baru/edit → toolbar → tombol 🖼 → modal menampilkan
   gambar pustaka → klik → `<img>` muncul di isi.
2. Simpan → halaman publik menampilkan gambar.
3. Bila pustaka kosong → status "Belum ada gambar. Unggah lewat menu Media".
