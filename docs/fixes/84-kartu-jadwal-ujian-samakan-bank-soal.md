# Fix 84 - Kartu Jadwal Ujian mengikuti ukuran dan jumlah kartu Bank Soal

**Tanggal:** 30 November 2026
**Ruang lingkup:** Tampilan daftar Jadwal Ujian (`/admin/exams`).
**Status:** Selesai. Perubahan tampilan saja; tidak ada logika, migrasi, atau route baru.
**Cache-buster:** `app.css?v=20261130d` → `app.css?v=20261130e` pada layout admin dan siswa.

## Masalah

Kartu Bank Soal memakai `.subject-cards` dengan 3 kolom, `gap: 14px`, dan
`min-height: clamp(220px, calc(100vh - 230px), 900px)`. Kartu Jadwal Ujian
masih memakai `.exam-cards` dengan 4 kolom, `gap: 10px`, dan tinggi mengikuti
isi, sehingga kartunya lebih kecil dan lebih banyak per baris.

## Perubahan

- `public/assets/css/app.css`:
  - `.exam-cards` kini `repeat(3, minmax(0, 1fr))`, `gap: 14px`, dan
    `margin-bottom: 18px`, sama seperti `.subject-cards`.
  - Aturan `@media (max-width: 1200px)` yang menimpa grid jadi 3 kolom dihapus;
    2 kolom pada ≤900px dan 1 kolom pada ≤640px tetap dipertahankan.
  - `.exam-card` memakai `min-height` dan `border-radius: 9px` seperti
    `.subject-card`, dengan pengecualian `min-height: 0` pada ≤900px.
  - `.exam-card-body` memakai `flex: 1 1 auto`, `justify-content: space-evenly`,
    padding `4px 14px`, dan latar abu muda; baris isi memakai padding `5px 0`,
    `font-size: 12px`, dan garis bawah `#e2e6eb`, mengikuti kartu Bank Soal.
  - Padding header dan footer kartu serta jarak form status/publikasi disetel
    ke 14 px agar sejajar dengan isi kartu.
- `app/Views/layouts/admin.php` dan `app/Views/layouts/student.php`: versi CSS
  dinaikkan ke `20261130e` agar browser tidak memakai berkas lama di cache.
- `tests/Unit/ExamCardLayoutTest.php` baru memastikan grid 3 kolom, jarak dan
  margin bawah, breakpoint 900/640 px, tinggi kartu yang sama dengan Bank Soal,
  serta distribusi baris di dalam kartu.
- `tests/Unit/AdminTransitionAnimationTest.php`: ekspektasi cache-buster
  diperbarui.

Jumlah kartu per halaman tidak diubah: Jadwal Ujian tetap memakai 12 kartu per
halaman, sedangkan halaman utama Bank Soal menampilkan seluruh folder mapel.
Yang disamakan adalah jumlah kartu per baris dan ukuran tiap kartu.

## Alasan keputusan

- Admin melihat kedua halaman dengan kerapatan dan tinggi kartu yang konsisten.
- Satu baris 3 kartu mengisi layar pertama; baris berikutnya muncul saat scroll,
  seperti perilaku Bank Soal.
- Paginasi Jadwal Ujian sengaja dipertahankan karena jumlah jadwal bisa jauh
  lebih banyak daripada jumlah folder mapel.

## Verifikasi

- `php -l` pada dua layout dan dua berkas tes yang diubah → PASS.
- `php vendor/bin/phpunit tests/Unit/ExamCardLayoutTest.php tests/Unit/AdminTransitionAnimationTest.php`
  → `OK (7 tests, 29 assertions)`.
- `php vendor/bin/phpunit` → `OK (336 tests, 1941 assertions)`.
- Tidak ada migrasi baru.

## Verifikasi produksi

- Deploy via FTP ke `public_html` pada `2026-11-30 15:14 WIB` dengan backup
  tiga berkas lama di `storage/backups/manual/` memakai akhiran
  `20261130-151420.bak`.
- Hash SHA-256 lokal sama dengan produksi untuk ketiga berkas:
  - `public/assets/css/app.css` →
    `6112134EB002AE0EEC55DC621BC556090EADAF0FDDFEB8DA5403D8A524DF791B`
  - `app/Views/layouts/admin.php` →
    `D3F4D164BC084BC9DE3AD0F1E47B072170729DCFD2BC1347D8C1E026DE1EC8A9`
  - `app/Views/layouts/student.php` →
    `7A8C1FAAE39371FE1B4C9914DD30C75F075DC1E5D5C39D1A40E99897830D095E`
- `https://smatalmuminofficial.my.id/health` → `200`.
- Aset `https://smatalmuminofficial.my.id/assets/css/app.css?v=20261130e`
  melayani blok `.exam-cards` dengan `repeat(3, minmax(0, 1fr))`, `gap: 14px`,
  dan breakpoint 900/640 px seperti Bank Soal.
- Kedua layout produksi memuat `app.css?v=20261130e`.
- Berkas kredensial FTP sementara di mesin lokal sudah dihapus.

## Commit Git

- Branch `main`, commit `1a254b3` dengan pesan
  **`Fix 84: kartu Jadwal Ujian mengikuti Bank Soal`**.
- 8 berkas berubah: `172 insertions(+), 23 deletions(-)`.
- `git status --short` bersih setelah commit.
