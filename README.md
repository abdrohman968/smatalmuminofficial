# CBT School Starter Kit

Starter kit aplikasi Computer-Based Test sekolah menggunakan PHP 8.2+, MySQL/MariaDB, Composer, MVC, Tailwind CSS, PhpSpreadsheet, dan Dompdf.

> Starter ini merupakan fondasi pengembangan. Lakukan audit keamanan, uji beban, backup, dan pengujian penerimaan sebelum digunakan untuk ujian resmi.

## 1. Persyaratan

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `xml`.
- MySQL 8.0+ atau MariaDB versi yang masih didukung.
- Composer 2.x.
- Laragon atau XAMPP.

## 2. Instalasi lokal

1. Salin folder proyek ke direktori web server, misalnya `C:\laragon\www\smatalmuminofficial`.
2. Buat database `smatalmuminofficial` (development) dan `smatalmuminofficial_test` (pengujian), lalu jalankan `php bin/console migrate` untuk menerapkan baseline `database/migrations/2026_11_14_000010_baseline_platform.sql`.
3. Salin `.env.example` menjadi `.env`, kemudian sesuaikan koneksi database dan `APP_URL`.
4. Jalankan `composer install` dari direktori proyek.
5. Pastikan `storage/uploads`, `storage/exports`, dan `storage/logs` dapat ditulis oleh proses PHP.
6. Arahkan document root virtual host ke folder `public/`. Jangan jadikan root proyek sebagai document root.
7. Jalankan `php bin/console seed` untuk membuat akun dan data awal, lalu ganti password default sebelum dipakai.

Untuk pengembangan cepat, dari root proyek jalankan `composer serve`, lalu buka `http://127.0.0.1:8000`.

## 3. Format import Excel

Semua import memakai file Excel (`.xlsx` / `.xls`) dengan baris pertama sebagai header kolom. Unduh template resmi dari halaman import agar nama kolom dan contoh data selalu sesuai. Setiap import berjalan dua tahap: **preview/validasi** dulu, baru **simpan ke database**; baris bermasalah tidak ikut diimpor.

**Data siswa** - Data Master -> Siswa -> Import

| NIS | NISN | Nama Lengkap | Kelas | Jenis Kelamin | Username | Password | Email |
|---|---|---|---|---|---|---|---|

- `NIS` dan `Nama Lengkap` wajib; NIS harus unik.
- `Kelas` diisi nama kelas aktif. Jika memilih **Kelas Tujuan** saat upload, kolom ini boleh dikosongkan.
- `Jenis Kelamin`: `L` atau `P` (kosong = `L`). `Username` kosong memakai NIS. `Password` kosong dibuat acak oleh sistem dan ditampilkan sekali setelah import; jika diisi, minimal 6 karakter.

**Data guru & pengawas** - Data Master -> Guru & Pengawas -> Import

| NIP | Nama Lengkap | Email | Username | Password | Status |
|---|---|---|---|---|---|

- `NIP` dan `Nama Lengkap` wajib; NIP harus unik.
- `Username` kosong memakai NIP. `Password` opsional; jika kosong sistem membuat password acak dan menampilkannya sekali setelah import; jika diisi, minimal 6 karakter.
- `Status`: `Aktif` atau `Nonaktif` (kosong = Aktif).

**Data jurusan** - Data Master -> Jurusan -> Import

| Kode | Nama Jurusan | Status |
|---|---|---|

- `Nama Jurusan` wajib dan tidak boleh sama dengan jurusan yang sudah ada.
- `Kode` opsional; jika kosong dibuat otomatis dari nama jurusan.
- `Status`: `Aktif` atau `Nonaktif` (kosong = Aktif).

**Data kelas** - Data Master -> Kelas -> Import

| Nama Kelas | Jurusan | Tahun Ajaran | Status |
|---|---|---|---|

- `Nama Kelas` dan `Jurusan` wajib; nama jurusan/kode harus sudah terdaftar di menu Jurusan.
- `Tahun Ajaran` opsional; kosong memakai tahun ajaran aktif di Pengaturan.
- Kombinasi nama kelas + tahun ajaran harus unik. Tingkat kelas dibaca dari awalan nama (`X`, `XI`, `XII`, atau angka).
- `Status`: `Aktif` atau `Nonaktif` (kosong = Aktif).

**Data mata pelajaran** - Data Master -> Mata Pelajaran -> Import

| Kode | Nama Mata Pelajaran | Jurusan | Kelas | Status |
|---|---|---|---|---|

- `Nama Mata Pelajaran` wajib; `Kode` opsional dan dibuat otomatis jika kosong.
- `Jurusan` dan `Kelas` opsional; jika diisi harus sudah terdaftar. Kelas dipilih dari tahun ajaran aktif bila namanya dipakai di beberapa tahun.
- `Status`: `Aktif` atau `Nonaktif` (kosong = Aktif).

**Bank soal** - Bank Soal -> Import Soal

| kode_mapel | tipe_soal | teks_soal | opsi_a | opsi_b | opsi_c | opsi_d | opsi_e | kunci_jawaban | bobot | tingkat_kesukaran | pembahasan |
|---|---|---|---|---|---|---|---|---|---|---|---|

- `tipe_soal`: `single_choice` atau `essay`. Pilihan ganda minimal 2 opsi dan `kunci_jawaban` berupa huruf opsi benar (A-E).
- `bobot` memakai titik desimal (contoh `2.5`). Untuk esai, bobot menjadi nilai maksimal.
- `kode_mapel` harus cocok dengan kode mata pelajaran aktif.
- Jangan mengimpor kunci jawaban melalui file yang dapat diakses siswa.
- Simpan berkas gambar soal di `storage/uploads/questions/` dengan nama file acak; kolom `questions.image_path` menyimpan nama/path relatif. Route media memeriksa sesi aktif siswa sebelum melayani gambar.

## 4. Alur ujian

1. Admin membuat ujian, menetapkan kelas, waktu buka/tutup, durasi, dan kumpulan soal.
2. Admin menerbitkan token. Database hanya menyimpan SHA-256 token, bukan token aslinya.
3. Siswa login, memasukkan token, lalu server memverifikasi jadwal, kelas, status token, dan sesi sebelumnya.
4. Server membekukan urutan soal serta urutan opsi ke tabel sesi. Refresh tidak mengubah urutan.
5. Jawaban dikirim ke endpoint server dan disimpan secara berkala.
6. Server menghitung sisa waktu dari `ends_at`; jam browser hanya untuk tampilan.
7. Saat waktu habis atau siswa menekan selesai, server menutup sesi dan menghitung nilai objektif.

## 5. Endpoint awal

| Method | Path | Keterangan |
|---|---|---|
| GET | `/` | Halaman login contoh |
| GET | `/student/dashboard` | Dashboard siswa |
| GET | `/student/exam/{id}` | Halaman ujian aktif |
| POST | `/api/exams/{id}/start` | Mulai/resume ujian dengan token |
| GET | `/api/sessions/{id}/state` | Waktu dan status sesi dari server |
| POST | `/api/sessions/{id}/answer` | Simpan jawaban |
| POST | `/api/sessions/{id}/event` | Catat indikator browser |
| POST | `/api/sessions/{id}/finish` | Akhiri ujian |
| POST | `/admin/questions/import/preview` | Validasi & preview import Excel |
| POST | `/admin/majors/import/preview` | Validasi & preview import jurusan |
| POST | `/admin/classes/import/preview` | Validasi & preview import kelas |
| POST | `/admin/subjects/import/preview` | Validasi & preview import mata pelajaran |
| GET | `/admin/reports/exam/{id}.pdf` | Ekspor PDF |

Semua endpoint POST harus memakai CSRF token. Tambahkan middleware role dan autentikasi pada semua route privat sebelum dipakai.

## 6. Catatan keamanan penting

- Jangan mempercayai `student_id`, `score`, `ends_at`, `correct_answer`, atau `is_correct` dari browser.
- Jangan pernah mengirim kunci jawaban ke payload ujian siswa.
- Simpan file unggahan di luar `public/`; validasi MIME dan ukuran file.
- Gunakan HTTPS, cookie `Secure`, `HttpOnly`, `SameSite=Lax/Strict`, regenerasi session ID setelah login, dan rate limit login/token.
- Terapkan backup terjadwal, audit log, serta uji pemulihan database. Panduan lengkap ada di [`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md).
- Isi soal, tipe soal, penjelasan, opsi, dan kunci jawaban disalin menjadi snapshot pada saat sesi dimulai agar perubahan bank soal tidak mengubah ujian yang sedang berlangsung.
- Browser tidak dapat menjamin anti-kecurangan mutlak. `visibilitychange` dan `fullscreenchange` hanya indikator yang bisa memiliki false positive atau tidak terpanggil pada kondisi tertentu. Sediakan prosedur pengawas dan mekanisme klarifikasi.
- Terapkan kebijakan privasi dan retensi log. Catat hanya kejadian yang relevan, bukan rekaman layar/audio atau aktivitas pribadi lain.

## 7. Pengembangan produksi

Sebelum produksi, lengkapi antara lain CRUD admin/guru/siswa/kelas/mapel, otorisasi granular, manajemen file gambar, pembahasan hasil, analisis butir soal, absensi, antrian pekerjaan report, pagination, import dry-run, observability, dan pengujian beban untuk jumlah peserta serentak.

## 8. Dokumen produk dan desain

- `docs/PRD.md`: kebutuhan produk, peran, aturan bisnis, acceptance criteria, dan roadmap.
- `docs/design.md`: design system, warna, tipografi, layout, dan komponen visual.
- `docs/anti-slop.md`: standar mutu agar UI, konten, dan kode tidak menjadi mockup/dummy yang tidak berfungsi.
- `docs/ui-ux-modern.md`: alur dan spesifikasi UX untuk admin, guru, siswa, monitoring, dan ujian.

Baca seluruh dokumen tersebut sebelum memperluas fitur atau mengubah alur utama aplikasi.
