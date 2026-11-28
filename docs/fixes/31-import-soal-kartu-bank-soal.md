# Fix 31 — Tombol Import Soal di kartu Bank Soal belum membawa mapel

**Tanggal:** 27 November 2026
**Ruang lingkup:** Tombol "Import Soal" pada kartu folder Bank Soal
(`app/Views/admin/questions/folders.php`).
**Status:** Selesai. Perubahan view + tes regresi; tidak ada migrasi, CSS, atau JS.

## Temuan

Tombol Import Soal di setiap kartu menuju `/admin/questions/import` tanpa
parameter apa pun. Padahal halaman import mendukung `?subject_id=` dan
`?class_id=`, dan tautan serupa di halaman sub-folder kelas sudah memakai
`subject_id`.

Dampaknya: pengguna yang mengklik Import dari kartu mapel tertentu harus
memilih ulang mapel secara manual. Untuk file Word tanpa baris "Mata
Pelajaran", atau Excel dengan kolom Kode Mapel kosong, pratinjau gagal dengan
pesan "Kode mapel wajib diisi" meskipun kartu mapelnya sudah jelas.

Temuan lanjutan: tautan "Batalkan & Unggah Ulang" dan "Batal" di halaman
pratinjau juga kembali ke halaman import tanpa `subject_id`, jadi konteks mapel
hilang setelah pratinjau dibuka.

## Perbaikan

- `app/Views/admin/questions/folders.php`: tautan tombol Import Soal menjadi
  `/admin/questions/import?subject_id=<?= $folderId ?>`.
- `app/Controllers/Admin/QuestionController.php` dan
  `app/Views/admin/questions/import_preview.php`: `subject_id`/`class_id`
  dari formulir diteruskan ke halaman pratinjau, lalu dipakai kembali pada
  tautan "Batalkan & Unggah Ulang" dan "Batal".
- `tests/Integration/QuestionWebRoutesTest.php`: tiga tes regresi:
  - kartu Bank Soal merender tautan Import dengan `subject_id` mapel tersebut;
  - halaman import menandai opsi mapel itu sebagai `selected` saat dibuka
    lewat query `subject_id`;
  - batal dari halaman pratinjau tetap membawa `subject_id`.

Alur tetap sama: unggah file, pratinjau, lalu simpan. `class_id` sengaja tidak
dibawa karena satu kartu mapel mengumpulkan beberapa sub-folder kelas.

## Verifikasi

- `php -l` pada `folders.php`, `QuestionController.php`,
  `import_preview.php`, dan `QuestionWebRoutesTest.php` lolos.
- `php vendor/bin/phpunit --filter QuestionWebRoutesTest` →
  **OK (8 tests, 19 assertions)**.
- `php vendor/bin/phpunit` → **OK (203 tests, 1202 assertions)**.
- Tidak ada perubahan aset, jadi cache-buster tidak perlu dinaikkan.
