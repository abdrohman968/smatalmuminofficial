# Upgrade 01 — Wizard Formulir SPMB Multi-Langkah

**Tanggal:** 16 November 2026

## Latar

Formulir pendaftaran SPMB panjang (data murid, orang tua, unggah berkas,
persetujuan) tampil sekaligus dalam satu halaman — rawan melelahkan calon
pendaftar yang mengisi dari HP.

## Perubahan

### JS baru: `public/assets/js/spmb-wizard.js`
- Mengubah `fieldset.ppdb-step` yang sudah berurutan menjadi langkah wizard:
  1. Data calon murid → 2. Orang tua/wali → 3. Unggah berkas → 4. Persetujuan.
- Bar progres dengan penanda langkah aktif/selesai.
- Tombol **Lanjut** memvalidasi isian langkah saat ini (`checkValidity()`)
  seboleh pindah; **Kembali** untuk mundur. Tombol kirim hanya tampil di
  langkah terakhir.
- Bila server mengembalikan error (`aria-invalid`), wizard otomatis membuka
  langkah yang memuat isian bermasalah.
- **Progressive enhancement**: tanpa JavaScript seluruh langkah tetap tampil
  dalam satu halaman (perilaku lama) — validasi server tidak berubah, POST
  tetap ke `/ppdb/register`.

### CSS: `public/assets/css/site.css`
Kelas baru `.wizard-progress*` dan `.wizard-nav`.

### View: `app/Views/ppdb/register.php`
Tag `<script src="/assets/js/spmb-wizard.js?v=20261116" defer>`.

## Keputusan Desain

- **Tidak ada langkah pilihan jurusan/program** — keputusan sekolah; kolom
  `major_id` di database tetap ada tapi tidak dipakai.
- Nomor versi `?v=20261116` untuk cache-busting.

## Cara Verifikasi

1. Buka `/ppdb/register` dengan JS aktif → form tampil per langkah + bar progres.
2. Klik Lanjut tanpa mengisi → pesan validasi browser muncul di langkah itu.
3. Matikan JavaScript → seluruh form tampil utuh seperti sebelumnya.
