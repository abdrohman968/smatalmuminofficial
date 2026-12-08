# Panduan Deploy ke Hosting

Langkah ringkas untuk meng-onlinekan aplikasi. Perkiraan waktu: 30-60 menit.

## Urutan eksekusi perbaikan

Urutan resmi (ditetapkan user; dicatat di commit `709d77a`, 8 Desember 2026): **Lokal -> Commit, Push -> Deploy ke Production**.

1. **Lokal dulu.** Selesaikan perubahan, jalankan `php -l` pada berkas PHP yang
   berubah, `php vendor/bin/phpunit`, dan `git diff --check`.
2. **Commit dan push.** Commit ke Git lalu push ke `origin`. Catat hash commit
   di `docs/fixes/*.md` bersama hasil verifikasi.
3. **Deploy ke produksi.** Unggah berkas yang berubah ke `public_html` lewat FTP,
   lalu verifikasi di domain produksi: `/health`, aset dengan cache-buster
   terbaru, dan halaman yang terdampak.
4. **Backup sebelum menimpa.** Simpan berkas lama di
   `storage/backups/manual/` dengan akhiran timestamp agar rollback bisa
   dilakukan tanpa menunggu commit.

Perubahan yang menyentuh logika atau service tetap diuji lebih dulu sebelum
upload bila waktunya memungkinkan, supaya produksi tidak rusak. Bila akses
produksi tidak tersedia, jalur lokal dipakai lebih dulu dan deploy menyusul.

Untuk perubahan UI atau fitur, terapkan filter antislop sebelum upload:
setiap keputusan visual punya alasan, kontras teks minimal 4.5:1, layout
punya state mobile yang benar-benar di-reflow, kontrol bisa dipakai dengan
keyboard, dan tampilan punya state kosong, loading, dan error.

## 1. Syarat Server

- PHP 8.1+ dengan ekstensi: pdo_mysql, mbstring, gd, zip, dom (xml), openssl, fileinfo
- MySQL 8+/MariaDB 10.4+
- Direktori `storage/` writable (rekursif)
- Akses cron (disarankan) untuk `php bin/console schedule`

## 2. Unggah Kode

- Document root sebaiknya menunjuk folder `public/`.
- Bila tidak memungkinkan, biarkan root proyek sebagai docroot; `.htaccess` di root
  menangani rewrite (aset + front controller) dan memblokir `config/`, `database/`,
  `storage/`, `vendor/`, `tests/`, `app/`, `routes/`.
- PENTING: file `.htaccess` diawali titik (hidden) - sering tidak tampil di file
  manager/FTP. Pastikan ikut ter-upload, atau aplikasi akan 404 di semua sub-path.
- Jalankan `vendor/` ikut ter-upload (Composer tidak harus tersedia di hosting).
- **Bersihkan sebelum unggah:** hapus isi `storage/logs/` dan `storage/backups/`,
  dan jangan pernah mengunggah `.env` pengembangan. Dump `.sql` lama berisi hash
  password dan data uji.

## 3. Konfigurasi `.env`

1. Salin `.env.production.example` menjadi `.env`.
2. Isi kredensial database hosting (bukan root).
3. Isi `APP_URL` dengan domain asli (https).
4. Buat `APP_KEY` acak (64 karakter hex):
   `php -r "echo bin2hex(random_bytes(32));"`
   Jangan memakai ulang APP_KEY pengembangan bila sudah pernah ada ujian/token.
5. Set `SESSION_SECURE=true` dan `APP_FORCE_HTTPS=true` setelah SSL aktif.
6. Pastikan `APP_ENV=production` dan `APP_DEBUG=false`.
7. Isi `TRUSTED_PROXIES` hanya bila di balik proxy/CDN.

## 4. Database

1. Buat database kosong di hosting, misalnya `smatalmuminofficial`.
2. **Wajib** jalankan migrasi lewat CLI:
   `php bin/console migrate`
3. Impor `database/schema.sql` (phpMyAdmin) **hanya** sebagai alternatif awal.
   File itu berisi baseline (24 tabel) saja, sedangkan aplikasi membutuhkan
   **32 tabel** (tabel konten website dan kolom verifikasi dokumen berasal dari
   migrasi `000020` dan `000030`). Setelah impor manual, tetap jalankan
   `php bin/console migrate` sampai status `UP-TO-DATE`.
4. Verifikasi: `php bin/console migrate:status` harus `UP-TO-DATE` (exit 0).
5. Seed awal: jalankan `php bin/console seed`. Di produksi, isi
   `SEED_ADMIN_PASSWORD` lebih dulu, atau buat admin dengan
   `php bin/console user:create admin admin <password>`.
   Seeder tidak mengubah password akun yang sudah ada dan tidak menimpa
   pengaturan/branding yang sudah dikonfigurasi.
6. Akun demo hanya dibuat di local/testing, atau bila `SEED_DEMO_ACCOUNTS=true`
   (jangan di produksi).

## 5. HTTPS

- Aktifkan SSL (Let's Encrypt) di panel hosting.
- `APP_FORCE_HTTPS=true` akan mengalihkan semua trafik ke HTTPS.
- Bila memakai Cloudflare/Nginx sebagai HTTPS terminator, isi `TRUSTED_PROXIES`
  agar IP klien, skema URL, dan rate limit benar.

## 6. Sesi dan Batas Login

- `SESSION_LIFETIME` (detik) harus >= durasi ujian terpanjang. Nilai ini juga
  dipakai untuk menaikkan `session.gc_maxlifetime`, sehingga siswa tidak
  ter-logout karena setelan hosting default 24 menit.
- Batas login bawaan: 5 salah password per akun dan 50 per IP dalam 5 menit.
  Batas per IP dibuat longgar agar satu jaringan sekolah (NAT) tidak terkunci.
  Sesuaikan lewat `LOGIN_MAX_ATTEMPTS_*` bila perlu.
- Bila siswa terkunci, hapus file di `storage/logs/rate_limits/` atau tunggu
  5 menit.

## 7. Cron (disarankan)

Jalankan tiap 5 menit:

```
*/5 * * * * cd /path/ke/aplikasi && php bin/console schedule >> storage/logs/cron.log 2>&1
0 2 * * * cd /path/ke/aplikasi && sh scripts/backup-daily.sh
```

Perintah `schedule` menutup sesi ujian yang kedaluwarsa, membersihkan snapshot proctor,
counter rate-limit, dan audit log lama. `scripts/backup-daily.sh` menjalankan
`php bin/backup-daily create`: dump database, arsip `storage/uploads/` dan
`storage/proctor/`, manifest SHA-256, lalu rotasi `BACKUP_KEEP` bundle terakhir.

Panduan penjadwalan Windows, salinan offsite, verifikasi, dan restore ada di
[`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md). Repo GitHub bersifat public,
jadi jangan pernah mengunggah bundled `.sql` atau `.zip` ke sana.

> **Status terkini (9 Desember 2026, setelah Fix 128):** `php vendor/bin/phpunit`
> → `463 tests, 2517 assertions, 4 failures`; keempat kegagalan sudah ada sebelum
> Fix 128 dan identik saat perubahan di-stash (`ExamSessionConcurrencyTest` + 3 tes
> `MonitoringWebRoutesTest`, bergantung state DB uji). Jalankan PHPUnit dengan PHP
> yang memuat `pdo_mysql` — bila driver itu hilang, hampir semua tes gagal dengan
> `Koneksi database gagal`. `php bin/console migrate:status` = `UP-TO-DATE`
> (lokal 15 migrasi; produksi `pending_after: []` setelah 2 migrasi FULLTEXT/index
> dijalankan 9 Des). Penguatan docroot produksi (commit `3de6e4d`, 9 Des): berkas
> sampah `.fix102tmp__form_fields.php` dihapus, `/scripts/` dan unduhan
> `.md`/`.gitignore` ditolak 403 — smoke HTTPS 18/18 PASS. Cache-buster aktif `app.css?v=20261205c` dan
> `app.js?v=20261205c` di layout admin dan siswa. Angka dan cache-buster pada
> catatan rilis di bawah adalah snapshot pada saat rilis tersebut.

### Catatan rilis CBT/Ujian (27 November 2026)

Paket perubahan CBT/Ujian tercatat di
[`docs/fixes/00-INDEX.md`](docs/fixes/00-INDEX.md), terutama catatan `17`-`41`.
Catatan `28` merangkum audit ulang Manajemen Soal (pembahasan/Saran AI,
duplikat & ekspor topik, validasi mapel-kelas, TTL import), catatan `29`
merangkum penyesuaian kartu Bank Soal jadi 3 kolom. Sebelum unggah, pastikan:

- migrasi wajib `2026_11_27_000070_drop_session_option_source_fk.php`,
  `2026_11_29_000071_add_monitoring_session_indexes.php`,
  `2026_11_29_000072_store_local_timezone.php`, dan
  `2026_11_29_000073_remove_empty_seeded_class.php`, dan
  `2026_11_29_000074_rename_default_major_to_umum.php` ikut, lalu
  `php bin/console migrate:status` kembali `UP-TO-DATE`;
- `php vendor/bin/phpunit` lulus (`OK (336 tests, 1941 assertions)`);
- cache-buster aset `app.css?v=20261130e` dan `app.js?v=20261129a` sudah
  terpasang di layout admin dan siswa mengikuti perubahan pada catatan
  `29`-`35`, `37`, `38`, `40`, `41`, `56`-`58`, `72`-`74`, `77`, `84`; catatan
  `36`, `39`, `75`, `76`, `78`, `79`, dan `80` tidak mengubah aset;
- jejak Fix `84` tercatat lengkap di
  [`docs/fixes/ARSIP-FIX.md#fix-84`](docs/fixes/ARSIP-FIX.md#fix-84):
  verifikasi lokal, deploy produksi, dan commit `1a254b3`;
- tautan `Kembali ke Bank Soal` berada di kanan atas dan sejajar dengan `h1`,
  tetap menempel ke kanan tanpa overflow pada layar 390 px (catatan `33` dan `35`);
- route `GET /admin/questions/import/template/word` ikut terdeploy dan tombol
  Word .docx pada halaman Import Bank Soal menghasilkan berkas nyata;
- template Excel dan Word tidak lagi memuat isian `pembahasan`; parser berkas
  lama yang masih memiliki kolom itu tetap diterima (catatan `34`);
- lembar `Petunjuk` Excel memuat tabel `TIPE SOAL`, `YANG DIISI`, dan
  `CONTOH KUNCI`, serta template Word memuat petunjuk `Format cepat` (catatan `35`);
- template Excel dan Word memuat dua contoh Benar/Salah dengan kunci `SALAH`
  dan `BENAR`, dan kartu `Format cepat` menampilkan contoh pendeknya (catatan `36`);
- tabel Bank Soal dan ekspor mengurutkan PG, Benar/Salah, Menjodohkan, Isian
  Singkat, lalu Esai; dalam satu jenis diurutkan `id ASC` (catatan `35`);
- rumus MTK/IPA dan teks Arab dari teks polos terbaca otomatis setelah import,
  kunci isian singkat berupa rumus tetap dinilai benar, dan tidak ada petunjuk
  baru yang ditambahkan ke halaman import atau template (catatan `37`);
- tombol Pratinjau pada daftar dan halaman edit menampilkan rumus serta
  pembahasan, form edit mempost ke `POST /admin/questions/{id}`, draf validasi
  tidak berpindah ke soal lain, dan mapel atau kelas nonaktif yang masih dipakai
  soal tetap tampil terpilih (catatan `38`);
- kontrol Bank Soal di layar 390 px berukuran minimal 44 px tanpa overflow
  horizontal (catatan `38`);
- folder `Umum (Tanpa Kelas)` tidak tampil bila kosong, tetapi tetap tampil
  bila masih menyimpan soal tanpa kelas (catatan `39`);
- `storage/proctor/` writable dan direktori tersebut tidak ikut terhapus saat
  membersihkan `storage/`.

### Catatan rilis 1 Desember 2026 (Fix 90 + 91, P2.2)

Ringkasan ada di [`docs/fixes/ARSIP-FIX.md#fix-91`](docs/fixes/ARSIP-FIX.md#fix-91);
aturan yang masih mengikat ada di [`docs/fixes/ATURAN-TETAP.md`](docs/fixes/ATURAN-TETAP.md).
Sebelum unggah berikutnya, pastikan:

- tidak ada migrasi baru pada paket ini (`migrate:status` tetap `UP-TO-DATE`);
- `php vendor/bin/phpunit` lulus (`OK (406 tests, 2267 assertions)`);
- cache-buster pada saat rilis ini `app.css?v=20261201a` (lihat status terkini
  di atas untuk versi aktif) di layout admin dan siswa;
- route baru `POST /admin/questions/import/batch/{batch}/row/{index}/edit`
  ikut terdeploy bersama `QuestionImportBatchHelper.php`,
  `QuestionImportDuplicateDetector.php`, dan `QuestionImportFingerprint.php`
  (tiga service baru ini wajib ikut; tanpa salah satunya import akan 500);
- halaman Pratinjau Import menampilkan metrik dan status **Perlu perbaikan**;
- `/health` mengembalikan 200 setelah deploy;
- Fix 92 (`b33aad9`): modal **Buat Jadwal Baru** tidak lagi mewarisi kunci
  ujian terbit — setelah ada ujian terbit di halaman, semua field modal
  create tetap aktif (hanya modal edit ujian terbit yang terkunci);
- Fix 93 (`27b63d1`): sub folder kelas sejajar (XII A+B) digabung jadi satu
  folder dan `bankPool()` menyerap soal rombel saudara — impor cukup sekali,
  jadwal per kelas tidak pernah kosong;
- Fix 94+95 (`af3409a`): ganti mapel jadwal otomatis resync bank soal;
  alokasi dapat kolom kelas; kartu jadwal hanya 1 ikon (token→modal
  sederhana: Salin + Token Baru); rekap per ujian lewat dropdown di
  Hasil Ujian.

### Catatan rilis 1 Desember 2026 (Fix 98, lanjutan)

Detail lengkap ada di
[`docs/fixes/ARSIP-FIX.md#fix-98`](docs/fixes/ARSIP-FIX.md#fix-98).
Modal create/edit jadwal memakai `is-lg` 760px dengan panel flat, header kartu
lebih besar dan rata tengah, serta baris **Soal** menampilkan rincian per tipe.
Commit `a33158a`; deploy 1 Desember 2026 18:34 WIB dengan 6/6 SHA-256 MATCH
dan `GET /health` 200. Cache-buster `app.css?v=20261201c`.

## 8. Cek Fungsi (checklist hari-H)

- [ ] `/health` mengembalikan 200 `{"status":"ok"}`
- [ ] `php bin/console migrate:status` = UP-TO-DATE
- [ ] Login admin, guru, dan siswa berjalan di domain produksi
- [ ] Ganti password admin/guru; pastikan akun demo tidak aktif
- [ ] Impor siswa/kelas/mapel; unduh password awal dari halaman kredensial dan bagikan satu kali
- [ ] Upload logo/branding tampil
- [ ] Buat ujian + token; siswa mulai, kerjakan, submit
- [ ] Bank Soal: tambah soal dengan topik & pembahasan, buka Pratinjau dan Edit Soal, lalu pastikan rumus, pembahasan, mapel, dan kelas terbaca; duplikat soal, ekspor lalu impor ulang
- [ ] Bank Soal: folder `Umum (Tanpa Kelas)` kosong tidak tampil, dan bila ada soal tanpa kelas folder itu masih bisa dibuka
- [ ] Bank Soal: halaman mapel hanya memuat `Buat Soal Baru` dan tabel subfolder; ringkasan, meta mapel, `Lihat semua soal`, dan `Pilih Kelas` tidak tampil, `Lihat/Edit Soal` tetap tersedia
- [ ] Semua menu: header tabel terbaca 12 px dan isi tabel 13,5 px, termasuk pada layar ponsel
- [ ] Aset memakai `app.css?v=20261201c` dan `app.js?v=20261129a` di layout admin dan siswa
- [ ] Jadwal Ujian menampilkan 3 kartu per baris dengan tinggi seperti kartu Bank Soal, dan paginasi 12 kartu per halaman tetap berfungsi (catatan `84`)
- [ ] Saat checkbox soal dicentang, bilah aksi mengambang di tengah bawah layar tanpa menggeser tabel; pilihan dibatalkan membuat bilah hilang (catatan `77`)
- [ ] Impor soal berhasil diarahkan ke daftar soal kelas tujuan, atau ke sub folder mapel bila tidak memilih kelas, bukan ke dashboard Bank Soal
- [ ] Impor Word dengan daftar pernyataan bernomor setelah `Perhatikan Pernyataan berikut!` terbaca sebagai satu soal, bukan beberapa soal baru
- [ ] Impor Word dengan daftar bernomor, pertanyaan, opsi, dan kunci terbaca sebagai satu soal walaupun pembukanya bukan kata `Pernyataan` (catatan `78`)
- [ ] Impor Word dengan butir `a)` sampai `e)` terbaca sebagai isi soal, bukan opsi; opsi A-E dan kunci tetap terbaca (catatan `79`)
- [ ] Soal berarah `Pernyataan yang paling tepat` atau `Pernyataan tersebut kurang tepat karena` dengan opsi A-E dan kunci B terbaca sebagai PG, bukan Benar/Salah, di Word dan Excel (catatan `80`)
- [ ] Create jadwal diarahkan ke daftar kartu, token 6-8 karakter tampil di flash dan kartu, soal Bank Soal per kelas tersinkron, dan label tombol berbunyi `Simpan Jadwal & Token` (catatan `81`)
- [ ] Jadwal kelas 12 yang mencentang XII A dan XII B hanya memuat satu set 45 butir, bukan 90 butir berlipat, sedangkan jadwal lama yang sudah dipakai siswa tidak diubah (catatan `82`)
- [ ] Sesi baru hanya memuat soal kelas siswa dan soal bersama hasil penggabungan, jadwal aktif memiliki tombol `Hapus Paksa` dengan konfirmasi, dan Monitoring menyediakan `Reset Login` serta `Reset Paksa` yang tetap mengembalikan siswa ke jadwal yang sama (catatan `83`)
- [ ] Impor soal berisi `1/2`, `x^2`, `H2O`, dan teks Arab; pratinjau serta tampilan ujian siswa terbaca otomatis
- [ ] Pastikan tidak ada guru yang menghapus soal yang sudah terpasang di ujian menjelang ujian
- [ ] Nilai muncul di Hasil Ujian, Rekap, dan Leger Nilai
- [ ] Koreksi esai massal dan PDF Per Siswa menghasilkan berkas
- [ ] `php bin/backup-daily create` dan `php bin/backup-daily verify latest` berhasil, lalu salinan bundle disimpan di luar server (bukan GitHub)
- [ ] Cron `schedule` dan backup harian berjalan (cek `storage/logs/cron.log` dan `storage/logs/backup.log`)
- [ ] Matikan akun uji dan hapus `.env` dari salinan/arsip

## 9. Sepekan Uji Coba

- Bundle backup harian berjalan dan salinan offsite tersimpan; verifikasi dengan `php bin/backup-daily verify latest`.
- Pantau `storage/logs/app-YYYY-MM-DD.log` untuk error.
- Batasi ujian ke jendela waktu yang jelas; mode Maintenance aktifkan bila
  perlu memperbaiki di luar jam ujian.
