# Fix 92 — Modal "Buat Jadwal Baru" Terkunci Setelah Ada Ujian Terbit

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (1 Desember 2026, 08:36 WIB).
Ruang lingkup: `app/Views/admin/exams/index.php`, `tests/Integration/ExamWebRoutesTest.php`.
Tanpa migrasi database, tanpa perubahan data.

## Masalah

Setelah halaman Jadwal Ujian memuat minimal satu kartu ujian berstatus
**terbit** (atau memiliki riwayat sesi), tombol **Buat Jadwal Baru** tetap
membuka modal tetapi seluruh field di dalamnya `disabled` (terkunci):
judul, mata pelajaran, waktu buka, durasi, pengaturan, dan kelas peserta
tidak bisa diisi. Hanya **Waktu Tutup** yang tetap aktif. Gejala ini
membuat fitur tambah jadwal terasa "hanya bisa dipakai sekali".

Bukti tangkapan layar: `visual/jadwal_baru.png`.

## Penyebab

Regresi sejak Fix 87 (Published Exam Lock):

1. `index.php` me-`require` `_edit_modal.php` untuk setiap kartu ujian.
   Partial itu menyetel `$hardLocked` dan `$publishedLocked` pada scope
   view yang sama.
2. Blok reset sebelum modal create hanya mereset `$exam`, `$locked`, dan
   `$fieldPrefix` — `$hardLocked`/`$publishedLocked` tidak ikut direset.
3. `_form_fields.php` menghitung
   `$structuralDisabled = ($hardLocked || $publishedLocked) ? 'disabled' : ''`
   sehingga field modal create mewarisi status kunci dari kartu ujian
   terakhir di halaman.

Sebelum Fix 87 kunci hanya lewat `$locked` (sudah direset sejak Fix 42),
sehingga bug tidak muncul. Tes lama `testCreateModalIgnoresLockedStateFromLastExam`
lolos karena fixture ujian tidak dijamin tampil di halaman hasil (tanpa
filter pencarian), sehingga pewarisan tidak pernah terjadi pada tes itu.

## Perubahan

- `app/Views/admin/exams/index.php` — blok reset sebelum modal create
  kini juga menyetel `$hardLocked = false` dan `$publishedLocked = false`.
- `tests/Integration/ExamWebRoutesTest.php`:
  - tes lama diperkuat memakai filter pencarian agar kartu ujian pasti
    dirender (tidak lagi kosong/vacuous);
  - tes baru `testCreateModalIgnoresPublishedLockFromLastExam`: ujian
    diterbitkan, halaman index dimuat dengan pencarian, modal create
    divalidasi tidak mengandung `disabled`.

## Verifikasi

- `php -l` untuk kedua berkas: lolos.
- `php vendor/bin/phpunit tests/Integration/ExamWebRoutesTest.php` →
  `OK (43 tests, 157 assertions)`.
- `php vendor/bin/phpunit` → `OK (407 tests, 2274 assertions)`.
- Manual di browser lokal: dengan ujian terbit pada halaman, modal create
  menampilkan seluruh field aktif (tidak ada `disabled`).

## Catatan

- Fix 87 tidak diubah: kunci pada **modal edit** ujian terbit tetap
  berlaku; yang diperbaiki hanya kebocoran state ke modal create.
- Regresi ini bukan akibat deploy Fix 90/91 (1 Desember 07:41 WIB); bug
  sudah ada sejak Fix 87 terdeploy.

## Deploy produksi

- Waktu: 1 Desember 2026, 08:36 WIB, via FTP ke `public_html`.
- Satu berkas `app/Views/admin/exams/index.php` diunggah; backup berkas
  lama ke `storage/backups/manual/app_Views_admin_exams_index.php.20261201-083630.bak`.
- Verifikasi SHA-256 lokal = produksi:
  `7C739AB62F22DAC3E51C76997044762239B60567268E81246C49E583717C5B2E`.
- `GET /health` → `200 {"status":"ok"}`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.

## Commit Git

- Branch `main`, commit `b33aad9` dengan pesan
  `Fix 92: modal create jadwal tidak mewarisi kunci ujian terbit`.
