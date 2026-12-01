# SMA Terpadu Al-Mu'min — Platform Sekolah & CBT

Aplikasi web sekolah terpadu (website publik, PPDB/SPMB, admin/guru/siswa, dan
Computer-Based Test) berbasis PHP 8.2+, MySQL/MariaDB, dan Composer.

> Dokumen operasional deploy: [`DEPLOY.md`](DEPLOY.md). Aturan yang wajib
> dipertahankan saat refactor: [`docs/fixes/ATURAN-TETAP.md`](docs/fixes/ATURAN-TETAP.md).
> Guardrail v2.0: [`docs/V2-CONTRACT.md`](docs/V2-CONTRACT.md).

## Persyaratan

- PHP 8.2+ dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `xml`.
- MySQL 8.0+ atau MariaDB yang didukung.
- Composer 2.x.
- Web server lokal (Laragon/XAMPP) atau Apache/Nginx di produksi.

## Instalasi lokal

1. Salin proyek ke direktori web server, misalnya `C:\laragon\www\smatalmuminofficial`.
2. Buat database development/test sesuai kebutuhan, lalu jalankan migrasi:
   `php bin/console migrate`.
3. Salin `.env.example` menjadi `.env`, sesuaikan `APP_URL`, DB, dan secret.
4. Jalankan `composer install`.
5. Pastikan `storage/uploads`, `storage/exports`, `storage/logs`, dan
   `storage/proctor` dapat ditulis proses PHP.
6. Arahkan document root ke `public/` (bukan root proyek).
7. Jalankan `php bin/console seed` hanya bila butuh data awal development, lalu
   ganti password default sebelum dipakai.

Pengembangan cepat: `composer serve`, lalu buka `http://127.0.0.1:8000`.

## Perintah penting

```bash
composer install
php bin/console migrate
php bin/console migrate:status
php vendor/bin/phpunit
composer serve
```

## Import data

Semua import memakai template resmi dan berjalan dua tahap: **pratinjau/validasi**
lalu **konfirmasi simpan**. Baris bermasalah tidak disimpan diam-diam.

- **Siswa/Guru/Jurusan/Kelas/Mapel**: Excel (`.xlsx`/`.xls`) sesuai template di
  halaman import masing-masing.
- **Bank soal**: Excel/CSV atau Word (`.docx`) sesuai alur Bank Soal. Tipe soal
  yang didukung meliputi pilihan ganda (single/multi), benar-salah, esai,
  menjodohkan, dan urutan — ikuti template/label tipe soal aktif di aplikasi.
- **P2.2 import soal**: tanpa migrasi DB; 1 nomor soal utama = 1 soal; `needs_fix`
  dapat diedit sebelum commit; dedupe pratinjau+commit scope `grade_level + academic_year`;
  lock `GET_LOCK`/`RELEASE_LOCK` dengan 409 saat gagal. Detail: `docs/fixes/ATURAN-TETAP.md`.

Jangan mengimpor kunci jawaban melalui file yang dapat diakses siswa.

## Alur CBT (ringkas)

1. Admin/guru membuat jadwal ujian, menetapkan kelas/waktu/durasi/soal, lalu publish.
2. Token diterbitkan; sistem menyimpan hash token, bukan plaintext.
3. Siswa login, memasukkan token; server memverifikasi jadwal, kelas, token, dan sesi.
4. Urutan soal/opsi dibekukan sebagai snapshot sesi saat mulai.
5. Jawaban disimpan via endpoint server; sisa waktu dihitung server dari `ends_at`.
6. Selesai/timeout menutup sesi; nilai objektif dihitung server.

## Keamanan dan integritas

- Jangan percaya `student_id`, `score`, `ends_at`, `correct_answer`, atau `is_correct`
  dari browser.
- Jangan kirim kunci jawaban ke payload ujian siswa.
- Semua POST privat wajib CSRF + auth + role guard.
- Semua waktu aplikasi WIB (`Asia/Jakarta`).
- Simpan unggahan di luar akses langsung yang tidak aman; validasi MIME/ukuran.
- Gunakan HTTPS, cookie aman, regenerasi session setelah login, rate limit.
- Backup terjadwal, audit log, dan uji restore: [`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md).

## Dokumentasi

- [`DEPLOY.md`](DEPLOY.md) — deploy produksi, checklist, catatan rilis.
- [`docs/design.md`](docs/design.md) — design system kanonik.
- [`docs/ui-ux-modern.md`](docs/ui-ux-modern.md) — spesifikasi UX/alur.
- [`docs/anti-slop.md`](docs/anti-slop.md) — batas kualitas UI/konten/kode.
- [`docs/prd.md`](docs/prd.md) — kebutuhan produk.
- [`docs/fixes/00-INDEX.md`](docs/fixes/00-INDEX.md) — indeks fix/arsip.
- [`docs/fixes/ATURAN-TETAP.md`](docs/fixes/ATURAN-TETAP.md) — invariant wajib.
- [`docs/V2-CONTRACT.md`](docs/V2-CONTRACT.md) — guardrail refactor v2.0.

## Status verifikasi baseline

Saat dokumen ini diperbarui: `php vendor/bin/phpunit` → `OK (416 tests, 2319 assertions)`.
Jalankan ulang suite setelah perubahan kode sebelum deploy.
