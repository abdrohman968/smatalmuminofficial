# Fase 2 — Password Awal Siswa

Tanggal: 23 November 2026
Status: Selesai. `php vendor/bin/phpunit` → `OK (177 tests, 1093 assertions)`.

## Keputusan

Siswa **tidak** dipaksa mengganti password saat login pertama. Password awal
sepenuhnya dikendalikan admin: diisi sendiri di file import, atau dibuat acak
oleh sistem lalu ditampilkan sekali untuk dibagikan. Penggantian password
berikutnya dilakukan admin lewat tombol **Reset Password**.

## Masalah yang Ditutup

| Masalah | Perbaikan |
|---|---|
| Import siswa memakai **NIS sebagai password default** sehingga password mudah ditebak (NIS sering tercantum di daftar kelas). | Password kosong sekarang dibuat acak (10 karakter, tanpa karakter mirip `0/O/1/I/l`, wajib ada huruf besar/kecil/angka). Password yang diisi admin dipakai apa adanya dan minimal 6 karakter. |
| Admin tidak punya cara membagikan password awal setelah import. | Setelah commit, admin diarahkan ke halaman **Password Awal Siswa**: tabel kredensial + unduh Excel. Data hanya ada di sesi admin, kedaluwarsa 1 jam, dan bisa ditutup manual. |
| Password awal tersimpan tanpa batas di sesi/DB. | Plaintext hanya di sesi; database tetap menyimpan hash. Tidak pernah masuk audit log. |
| Tambah siswa manual juga memakai NISN sebagai password. | Form tambah siswa punya kolom password opsional; jika kosong, sistem membuat password acak dan menampilkannya sebagai banner sekali di halaman Data Siswa. |
| Username yang sudah dipakai akun lain membuat import gagal 500. | Baris tersebut dilewati dan dihitung sebagai `skipped`, bukan menimpa akun lain. |
| Petunjuk template masih menyebut "password kosong = NIS". | Template dan halaman import menjelaskan pembuatan password otomatis serta hasil unduhan. |

## Alur Baru

1. Admin mengunduh template, mengisi data. Kolom **Password** boleh kosong.
2. Preview menandai tiap baris: **Otomatis** atau **Dari file**.
3. Setelah commit, admin melihat halaman **Password Awal Siswa**.
4. Admin mengunduh Excel (`password-awal-siswa-YYYYmmdd-His.xlsx`), membagikan
   ke siswa, lalu menekan **Tutup & Hapus dari Sesi**.
5. Jika password hilang, admin memakai **Reset Password** pada Data Siswa.

## File yang Diubah

- `app/Core/Password.php` (baru) — generator password sementara.
- `app/Services/StudentImportService.php` — password acak, validasi, kredensial
  sesi, unduhan Excel, perbaikan konflik username.
- `app/Controllers/Admin/StudentController.php` — tambah siswa, alur credentials,
  unduh, dan tutup sesi.
- `routes/web.php` — 3 rute credentials.
- `app/Views/admin/students/index.php` — banner password baru, kolom password.
- `app/Views/admin/students/import.php` — petunjuk dan status password.
- `app/Views/admin/students/credentials.php` (baru) — tabel + unduh + tutup.
- `tests/Unit/PasswordTest.php` (baru), `tests/Unit/StudentImportServiceTest.php`,
  `tests/Integration/StudentWebRoutesTest.php` (baru).

## Catatan Keamanan

- Unduhan kredensial memakai **POST + CSRF**, sama seperti backup database.
- Daftar password kedaluwarsa otomatis setelah 60 menit.
- File Excel tidak ditulis ke disk; dikirim langsung ke respons HTTP.
- Audit log hanya mencatat jumlah import, bukan password.

## Verifikasi

- `php -l` seluruh file yang diubah: bersih.
- `php vendor/bin/phpunit --no-coverage`: `OK (177 tests, 1093 assertions)`.
