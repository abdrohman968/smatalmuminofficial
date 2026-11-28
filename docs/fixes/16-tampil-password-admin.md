# Fase 6 — Tampilkan Password di Portal Admin

Tanggal: 27 November 2026
Status: Selesai. `php vendor/bin/phpunit --no-coverage` → `OK (179 tests, 1117 assertions)`.

## Keputusan

Kolom **Password** di menu Data Siswa dan Data Guru (portal admin) kini menampilkan
password akun. Admin dapat memberitahukan password yang sudah ada kepada siswa/guru
yang lupa, tanpa harus mereset akun. Awalnya sel yang berisi password hanya
menampilkan ikon mata di tengah kolom. Saat ikon diklik, ikon itu berganti menjadi
teks password di posisi yang sama; diklik lagi kembali jadi ikon. Tanpa label teks,
agar kolom tetap sempit. Peran `teacher` tidak melihat kolom ini.

## Batasan Teknis

`password_hash` adalah hash satu arah, sehingga password akun lama tidak bisa
dikembalikan. Salinan password disimpan terpisah di kolom `users.password_recovery`
dalam bentuk terenkripsi (AES-256-GCM memakai `APP_KEY`), mengikuti pola
`exam_tokens.token_encrypted`. Kolom ini hanya diisi untuk:

- akun baru hasil import siswa/guru (password dari file atau password acak);
- akun baru yang dibuat manual;
- akun yang passwordnya di-reset admin;
- akun yang diperbarui lewat import strategi `update` dengan kolom Password diisi.

Akun lama yang belum punya salinan menampilkan `—`. Admin tetap bisa memakai
**Reset Password**; password hasil reset langsung tampil di tabel.

## Cara Pakai

1. Jalankan `php bin/console migrate` (migrasi `2026_11_26_000050`).
2. Upload ulang Data Siswa/Data Guru. Isi kolom Password di Excel agar password
   diketahui admin, atau kosongkan agar sistem membuat password acak.
3. Buka Data Siswa / Data Guru → kolom Password → **Tampilkan** → sampaikan ke
   siswa/guru yang bersangkutan.

## Catatan Keamanan

- Hash untuk login tidak berubah; `password_verify()` tetap memakai `password_hash`.
- plaintext tidak pernah masuk audit log (`Logger` menyaring `password_recovery`
  dan `password_plain`), tidak disimpan di sesi lebih lama dari alur import, dan
  tidak dikirim ke portal siswa/guru.
- Backup database berisi ciphertext, bukan password plaintext.
- `APP_KEY` wajib diisi di produksi; `Crypto` sudah gagal keras bila tidak ada.

## File yang Diubah

- `database/migrations/2026_11_26_000050_add_password_recovery_to_users.sql` (baru).
- `app/Core/Logger.php`.
- `app/Repositories/StudentRepository.php`, `app/Repositories/TeacherRepository.php`.
- `app/Services/StudentImportService.php`, `app/Services/TeacherImportService.php`.
- `app/Controllers/Admin/StudentController.php`, `app/Controllers/Admin/TeacherController.php`.
- `app/Views/admin/students/index.php`, `app/Views/admin/teachers/index.php`.
- `tests/Unit/StudentRepositoryTest.php`, `tests/Unit/TeacherRepositoryTest.php`,
  `tests/Integration/StudentWebRoutesTest.php`,
  `tests/Integration/TeacherWebRoutesTest.php` (baru).
