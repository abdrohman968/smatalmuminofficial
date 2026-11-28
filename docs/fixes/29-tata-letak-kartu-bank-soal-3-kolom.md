# Fix 29 — Kartu Bank Soal 3 Kolom

**Tanggal:** 27 November 2026
**Ruang lingkup:** Tampilan folder Bank Soal (`/admin/questions`).
**Status:** Selesai. Perubahan tampilan saja; tidak ada logika, migrasi, atau tes baru.
**Cache-buster:** `app.css?v=20261127b` → `app.css?v=20261127f` pada layout admin dan siswa.

## Temuan

Kartu folder mata pelajaran di Bank Soal memakai `.subject-cards` dengan
`grid-template-columns: repeat(4, minmax(0, 1fr))` dan `gap: 10px`. Pada layar
admin lebar, kartu menjadi sempit dan detail (nama guru, tipe soal, tombol
Import/Buka/Unduh) terasa padat.

## Perubahan

- `public/assets/css/app.css`: `.subject-cards` kini `repeat(3, minmax(0, 1fr))`
  dengan `gap: 14px`. Aturan `@media (max-width: 1200px)` yang lama dihapus
  karena hasilnya sama dengan nilai baru (3 kolom), sehingga tidak ada
  perubahan perilaku pada breakpoint tersebut.
- Responsif tetap: 2 kolom pada ≤900px, 1 kolom pada ≤640px.
- Jarak bawah grid ditambah (`margin-bottom: 18px`) agar baris kartu tidak
  menempel pada area bawah halaman/footer.
- Tinggi kartu mengikuti sisa tinggi layar:
  `min-height: clamp(220px, calc(100vh - 230px), 900px)`. Header/filter memakan
  sekitar 220px, jadi satu baris 3 kartu mengisi layar pertama dan baris kedua
  baru muncul setelah di-scroll. Karena `.subject-card-footer` memakai
  `margin-top: auto`, area tombol unduh ikut menempel di bawah kartu.
- Upaya sebelumnya merapikan padding baris/tombol dibatalkan; tinggi kartu tidak
  sengaja dipangkas untuk memaksa lebih banyak baris masuk layar.
- Pada ≤900px (2 kolom) dan ≤640px (1 kolom), `min-height` dikembalikan ke `0`
  agar kartu tidak menjadi terlalu tinggi di layar kecil.
## Penyesuaian mengikuti `visual/style_bank_soal.png`

Referensi memakai header kartu biru, badge jumlah berwarna kuning, baris isi
yang terbagi rata, dua tombol (oranye + hijau), lalu tombol unduh biru penuh di
bawah. Isi kartu di referensi juga memuat tanggal dibuat dan status. Karena
file referensi tidak bisa dibaca langsung sebagai gambar oleh agen, pola
warna/teks diekstrak dari berkas PNG itu sebelum diterapkan.

Perubahan lanjutan:

- `.subject-card-head`: gradasi biru `#0d8bff → #0068e0`; badge
  `.subject-card-count` jadi kuning dengan teks gelap.
- `.subject-card-body`: latar abu muda, `flex: 1` dan `justify-content:
  space-evenly` supaya 6 baris informasi tersebar rata di seluruh kartu.
- Baris baru **Dibuat** (dari `first_question_at`, format `d M Y - H:i`) dan
  **Status** (Aktif + jumlah soal aktif, atau "Belum aktif").
- Tombol hijau diubah dari "Lihat Daftar Soal" menjadi **Lihat/Edit Soal**
  sesuai referensi.
- Tombol oranye "Import Soal" dan tombol unduh biru penuh dipertahankan,
  dengan tinggi area sentuh sedikit diperbesar.

Kartu ujian (`.exam-cards`) sengaja tidak diubah karena permintaan hanya
menyangkut kartu Bank Soal.

- `app/Views/layouts/admin.php` dan `app/Views/layouts/student.php`: versi CSS
  dinaikkan ke `20261127f` agar browser tidak memakai berkas lama yang
  tersimpan di cache.

## Verifikasi

- `php -l` tidak diperlukan (tidak ada file PHP logika yang diubah; layout hanya
  mengganti string versi aset).
- `php vendor/bin/phpunit` tetap `OK (200 tests, 1196 assertions)`.
- Tidak ada migrasi baru.
