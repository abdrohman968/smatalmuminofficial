# Operasional — Backup, Konten, dan Keamanan

Dokumen tunggal untuk prosedur operasional non-deploy: backup/restore, pengisian konten situs,
dan checklist keamanan sebelum go-live. Prosedur deploy tetap di `DEPLOY.md` di root repository.

Digabung pada 10 Desember 2026 dari `docs/BACKUP-RESTORE.md`, `docs/CONTENT-ADMIN-GUIDE.md`,
dan `docs/SECURITY-CHECKLIST.md`.

## Isi

1. Backup harian dan panduan restore
2. Panduan pengisian konten website
3. Security & go-live checklist

> Daftar akun tetap dikelola terpisah di `docs/ACCOUNTS.md` karena disinkronkan otomatis
> oleh `php bin/console accounts:sync`.

---

## Bagian 1 — Backup harian dan panduan restore

## Backup Harian dan Panduan Restore

Panduan ini menjaga data aplikasi tetap bisa dipulihkan. Tujuannya sederhana:
setiap hari ada satu bundle berisi database, gambar soal, avatar, branding, dan
snapshot proctor yang bisa diverifikasi dan dikembalikan.

### 1. Yang disimpan dan yang tidak

Bundle harian dibuat di `storage/backups/` dengan empat berkas:

| Berkas | Isi |
|---|---|
| `backup-YYYYMMDD-HHMMSS.sql` | Seluruh tabel dan baris database aplikasi |
| `files-YYYYMMDD-HHMMSS.zip` | Isi `storage/uploads/` dan `storage/proctor/`, dengan path relatif terhadap root aplikasi |
| `manifest-YYYYMMDD-HHMMSS.json` | Waktu pembuatan, ukuran, dan SHA-256 kedua berkas di atas |
| `LATEST` | Stamp bundle terakhir yang dibuat |

Yang **tidak** ikut masuk backup otomatis:

- `.env` berisi kredensial database dan kunci enkripsi. Simpan salinannya
  terpisah di pengelola sandi sekolah.
- Kode aplikasi. Kode sudah ada di GitHub, bedakan dengan data.
- Log aplikasi.

⚠️ Repo GitHub `smatalmuminofficial` bersifat **public**. Jangan pernah
memasukkan `.sql`, `.zip` berisi data, `.env`, atau isi `storage/uploads/` ke
repo itu. Pengecualian hanya berkas skema dan migrasi di `database/` yang memang
kode, bukan data. Aturan `.gitignore` sudah mencegah hal ini, tetapi tetap
periksa `git status` sebelum `git add -A`.

### 2. Membuat backup sekarang

Dari root aplikasi:

```bash
php bin/backup-daily create
php bin/backup-daily verify latest
php bin/backup-daily list
```

Contoh keluaran sukses:

```text
[OK] Backup 20261129-060000: backup-20261129-060000.sql (147051 bytes),
files-20261129-060000.zip (20480 bytes, 12 berkas), disimpan 7 bundle.
```

Perintah lama `php bin/console backup` masih berfungsi, tetapi hanya membuat
dump `.sql`. Untuk backup harian yang lengkap, pakai `bin/backup-daily`.

Variabel di `.env`:

- `BACKUP_KEEP=7`: jumlah bundle terakhir yang disimpan. Bundle lama dihapus
  otomatis setelah pembuatan.
- `BACKUP_INCLUDE_PROCTOR=true`: ikutkan snapshot kamera. Matikan hanya bila
  ukuran storage menjadi masalah dan snapshot punya retensi terpisah.

Untuk kebutuhan ujian dengan data sensitif, naikkan `BACKUP_KEEP` menjadi `30`
selama masa uji coba.

### 3. Penjadwalan harian

#### Linux atau cPanel dengan cron

```cron
*/5 * * * * cd /path/ke/aplikasi && php bin/console schedule >> storage/logs/cron.log 2>&1
0 2 * * * cd /path/ke/aplikasi && sh scripts/backup-daily.sh
```

`scripts/backup-daily.sh` sudah mengalihkan keluaran ke
`storage/logs/backup.log`. Bila zaman masih menggunakan PHP CLI yang berbeda,
ganti `php` dengan path penuh, misalnya `/usr/bin/php82`.

#### Windows Task Scheduler

1. Buat Basic Task, nama `Backup Harian SMATA`.
2. Trigger: Daily, jam 02:00.
3. Action: Start a program.
4. Program: path lengkap ke `php.exe`.
5. Arguments: `bin\backup-daily create`.
6. Start in: folder root aplikasi.

Alternatif, jalankan `scripts\backup-daily.bat` sebagai program tanpa arguments.
Berkas itu sudah menetapkan folder kerja dan menulis log ke
`storage/logs/backup.log`.

#### Salinan di tempat terpisah

Backup di server yang sama belum cukup kalau server rusak atau file terhapus.
Siapkan satu tujuan di luar server, misalnya Google Drive, object storage, atau
folder backup hosting lain.

Dengan `rclone` yang sudah dikonfigurasi di server:

```bash
BACKUP_OFFSITE_REMOTE=gdrive:smata-backups sh scripts/backup-offsite.sh
```

Tambahkan setelah backup harian, misalnya cron jam 02:20:

```cron
20 2 * * * cd /path/ke/aplikasi && BACKUP_OFFSITE_REMOTE=gdrive:smata-backups sh scripts/backup-offsite.sh >> storage/logs/backup-offsite.log 2>&1
```

Tanpa `rclone`, unduh manual `backup-*.sql`, `files-*.zip`, dan
`manifest-*.json` dari `storage/backups/` lewat file manager hosting, lalu
simpan di Drive sekolah. Jangan simpan di repo GitHub.

### 4. Verifikasi rutin

Lakukan seminggu sekali, dan wajib sebelum restores:

```bash
php bin/backup-daily verify latest
```

Perintah ini mengecek:

- manifest bisa dibaca;
- berkas `.sql` dan `.zip` masih ada;
- SHA-256 keduanya sama dengan manifest;
- `.sql` benar-benar dump aplikasi ini;
- `.zip` bisa dibuka.

Bila ada yang tidak cocok, jangan pakai bundle itu. Cek bundle sebelumnya lewat
`php bin/backup-daily list`, lalu verifikasi stamp tersebut.

Uji restore sebenarnya minimal sekali sebelum hari ujian: pulihkan bundle ke
database uji kosong, bukan ke produksi, lalu cek jumlah baris dan login admin.

### 5. Restore database produksi

Lakukan ketika tidak ada ujian berjalan. Bila ada menu Mode Maintenance di
Pengaturan, aktifkan dulu.

#### Langkah 1: amankan kondisi saat ini

```bash
cd /path/ke/aplikasi
php bin/backup-daily verify latest
php bin/console backup
```

`php bin/console backup` membuat dump kondisi sebelum restore, jadi masih ada
jalur kembali kalau restore perlu dibatalkan.

#### Langkah 2: impor dump

Dump tidak memuat `CREATE DATABASE`. Pastikan database tujuan sudah ada dan
kredensial di `.env` menunjuk ke database itu.

```bash
mysql -h 127.0.0.1 -P 3306 -u user_database -p \
  --default-character-set=utf8mb4 nama_database \
  < storage/backups/backup-YYYYMMDD-HHMMSS.sql
```

Ganti nama berkas dengan stamp yang sudah diverifikasi. Perintah akan meminta
password secara interaktif, jadi jangan menuliskan password di dokumen atau
riwayat perintah.

Alternatif bila CLI `mysql` tidak tersedia: buka phpMyAdmin, pilih database
tujuan, Import, lalu pilih berkas `.sql` yang sama. Pastikan collation
`utf8mb4_unicode_ci` dan jangan centang opsi yang mengganti nama tabel.

#### Langkah 3: pulihkan gambar dan snapshot

```bash
php bin/backup-daily restore-files YYYYMMDD-HHMMSS --yes
```

Perintah ini memverifikasi hash dulu, lalu mengekstrak `storage/uploads/` dan
`storage/proctor/` ke root aplikasi. Flag `--yes` sengaja diwajibkan karena
berkas lama akan ditimpa.

#### Langkah 4: cek setelah restore

```bash
php bin/console migrate:status
php bin/backup-daily verify YYYYMMDD-HHMMSS
```

Lalu lakukan smoke test singkat:

- [ ] `/health` mengembalikan `{"status":"ok"}`
- [ ] Login admin, guru, dan siswa berhasil
- [ ] Jumlah siswa, guru, kelas, dan mapel sesuai sebelum insiden
- [ ] Soal dan gambar soal tampil di Bank Soal dan saat ujian
- [ ] Token ujian masih berlaku sesuai jadwal
- [ ] Hasil ujian dan leger menampilkan nilai
- [ ] Logo dan branding tampil
- [ ] Cron `schedule` dan backup harian tetap berjalan

### 6. Kalau data hilang karena AI agent atau perubahan salah

1. Jangan jalankan perintah hapus, migrasi, atau seed lagi.
2. Amankan dulu kondisi sekarang dengan `php bin/console backup`.
3. Tentukan bundle terakhir yang dibuat **sebelum** insiden:
   `php bin/backup-daily list`.
4. Verifikasi bundle itu, lalu ikuti Langkah 2 sampai 4 di atas.
5. Bandingkan jumlah baris di tabel utama dengan laporan atau bundle sebelumnya.
6. Catat jam insiden dan jam bundle terakhir di `docs/fixes/` supaya kehilangan
   data di luar jendela itu diketahui.

Data yang dibuat setelah bundle terakhir tidak bisa dikembalikan dari backup.
Itulah sebabnya backup harian ditaruh sebelum jam ujian, dan salinan offsite
dijalankan tidak lama setelahnya.

### 7. Pemecahan masalah singkat

| Gejala | Penyebab dan tindakan |
|---|---|
| `[GAGAL] Proses backup lain masih berjalan` | Ada cron atau perintah backup yang menempel. Tunggu selesai, atau hapus `storage/backups/.backup.lock` hanya bila tidak ada proses aktif. |
| `[GAGAL] Integritas database tidak cocok` | Berkas `.sql` berubah setelah dibuat. Jangan pakai, cek bundle sebelumnya. |
| Import MySQL gagal karena foreign key | Pastikan memakai dump dari aplikasi ini. Dump sudah membungkus dengan `FOREIGN_KEY_CHECKS = 0`. |
| Teks Arab atau rumus rusak setelah restore | Import memakai charset selain utf8mb4. Ulangi dengan `--default-character-set=utf8mb4`. |
| Gambar soal tidak tampil | Bundle dipulihkan ke folder salah. Path di zip harus `storage/uploads/...` relatif terhadap root aplikasi. |
| Zip terlalu besar | Set `BACKUP_INCLUDE_PROCTOR=false` dan simpan `storage/proctor/` memakai retensi terpisah. |

---

## Bagian 2 — Panduan pengisian konten website

## Panduan Pengisian Konten — Website Sekolah

Dokumen ini adalah **panduan operasional** bagi admin/operator sekolah untuk mengisi
konten website publik (`https://smatalmuminofficial.my.id`) melalui **panel admin**
yang ada di aplikasi ini (`/admin`, menu **Konten Situs**).

Seluruh halaman publik — berita, pengumuman, agenda, prestasi, galeri, halaman
informasi, FAQ, kebijakan privasi — diturunkan dari modul CMS ini. Tidak ada konten
yang perlu di-*hardcode* per halaman: semua field dimasukkan lewat form admin dan
simpan ke tabel `posts`, `pages`, `faqs`, `school_profile`, `media`, dan `contact_messages`.

### 1. Menu Konten Situs (`/admin/konten`)

| Menu | URL | Fungsinya |
|---|---|---|
| Dasbor Konten | `/admin/konten` | Ringkasan: jumlah halaman (published/draft), posting (published/draft), pesan kontak (new/total), media, kategori, FAQ (active/total), posting terbaru, pesan terbaru. |
| Halaman Situs | `/admin/konten/halaman` | CRUD halaman statis (path, judul, subjudul, isi, hero, status, tampil di nav, urut, meta). |
| Postingan | `/admin/konten/posts` | CRUD konten berita/pengumuman/agenda/prestasi/galeri (satu tabel, field khusus per tipe). |
| Kategori | `/admin/konten/kategori` | CRUD kategori postingan. |
| Media | `/admin/konten/media` | Upload/ganti/hapus berkas (cover, hero, avatar, branding). |
| Pesan | `/admin/konten/pesan` | Inbox pesan kontak: lihat, ubah status (new/read/archived), hapus. |
| Profil Sekolah | `/admin/konten/profil` | Update profil publik: data sekolah, visi, misi, sosial. |
| FAQ | `/admin/konten/faq` | CRUD FAQ dengan scope (`general`, `spmb`, `cbt`). |

Akses menu ini memakai middleware `auth` + `role:admin`, sehingga hanya admin yang
dapat mengisi konten.

### 2. Alur pengisian (urutan disarankan)

1. **Profil Sekolah** — `/admin/konten/profil`
   Field utama: nama, nama pendek, NPSN, akreditasi, moto, alamat, desa, kecamatan,
   kota, provinsi, kode pos, telepon, WhatsApp, email, website, URL peta, latitude/longitude,
   tahun berdiri, nama kepala sekolah + foto, visi, misi, data sosial.
   Lengkapkan sebelum konten publik lain, karena profil dipakai pada halaman beranda,
   footer, dan data JSON-LD.

2. **Halaman Situs** — `/admin/konten/halaman`
   Untuk halaman statis berjenjang (mis. `/profil/{slug}`, `/informasi/{slug}`,
   `/kebijakan-privasi`).
   Catatan perilaku:
   - `status = draft` → **tidak tampil** di publik.
   - `status = published` → tampil; `published_at` otomatis terisi bila kosong.
   - `status = archived` → tersimpan tetapi tidak tampil.
   - `show_in_nav = 1` → tampil di menu navigasi publik.
   - Path maksimal 3 tingkat dan berada di luar area yang dikelola sistem
     (contoh boleh: `/informasi/layanan-sekolah`, tetapi tidak boleh `/admin/...`, `/faq`,
     `/berita`, dst.).
   - `/kebijakan-privasi`: footer sementara **tidak menampilkan tautan** bila halaman
     belum berstatus `published` (perbaikan A1); begitu halaman dipublish, tautannya
     muncul otomatis.

3. **Postingan** — `/admin/konten/posts` (buat per tipe: `?type=news`,
   `?type=announcement`, `?type=agenda`, `?type=achievement`, `?type=gallery`)
   Field umum: `type`, `category_id` (opsional), `slug` (wajib minimal 3, unik per
   `type+slug`, dipakai untuk URL publik), `title` (min 3 / max 200), `excerpt`
   (max 400; otomatis dari isi bila kosong), `body` (isi konten, tersanitasi),
   `cover_path` + `cover_alt` (alt wajib diisi bila cover dipakai), `status`,
   `published_at`, `is_featured`, `meta_title`, `meta_description`.
   Field khusus tipe:
   - **Agenda**: `event_start` (wajib), `event_end` (tidak boleh sebelum `event_start`),
     `location` (max 255).
   - **Prestasi/Galeri/Berita/Pengumuman**: field sesuai kebutuhan tampil daftar/beranda.

4. **Media** — `/admin/konten/media`
   Upload cover/hero (folder `konten`/`halaman`), avatar, branding. Setelah upload,
   gunakan pemilih gambar dari form posting/halaman; isi `alt` (wajib untuk pembaca
   layar bila cover/hero dipakai).

5. **FAQ** — `/admin/konten/faq`
   Scope: `general`, `spmb`, `cbt`; field: `question`, `answer`, `sort_order`, `is_active`.

6. **Pesan** — `/admin/konten/pesan`
   Inbox pesan kontak publik (`/kontak`); ubah status `new → read → archived`.

### 3. Mapping konten → halaman publik

| Jenis konten (posting / halaman) | URL publik |
|---|---|
| Postingan `news` | `/berita`, `/berita/{slug}` |
| Postingan `announcement` | `/pengumuman`, `/pengumuman/{slug}` |
| Postingan `agenda` | `/agenda`, `/agenda/{slug}` |
| Postingan `achievement` | `/prestasi`, `/prestasi/{slug}` |
| Postingan `gallery` | `/galeri`, `/galeri/{slug}` |
| Halaman `profil` | `/profil`, `/profil/{slug}` |
| Halaman `informasi` | `/informasi`, `/informasi/{slug}` |
| FAQ (scope) | `/faq` (general / spmb / cbt) |
| Halaman statis lain | sesuai `path` yang dibuat (mis. `/kebijakan-privasi`) |
| Profil sekolah | halaman beranda, footer, JSON-LD |

### 4. Catatan perilaku

- Status `draft` berarti konten **belum live**; jangan langsung pakai `published`
  bila data sedang dalam tahap penyempurnaan.
- `published_at` otomatis terisi `now` saat status `published` (jika form kosong).
- Slug posting wajib unik per kombinasi `type+slug`; slug halaman harus unik dan bebas
  dari area yang dikelola sistem.
- Validasi server: judul minimal 3 karakter, slug minimal 3, ringkasan maksimal 400,
  deskripsi meta maksimal 320, agenda wajib `event_start`.
- Form menyimpan audit trail (create/update/status/delete) melalui `AuditService`.

### 5. Checklist setelah pengisian

- [ ] Profil sekolah sudah diisi dan dipublikasikan (jika ada tombol khusus; profil
      tersimpan langsung).
- [ ] Setiap posting baru berstatus `published` dan `published_at` sesuai jadwal.
- [ ] Gambar cover/hero memiliki teks alt.
- [ ] FAQ aktif untuk scope yang relevan.
- [ ] Inbox pesan diproses.
- [ ] Halaman publik yang baru dibuat benar-benar berstatus `published` (footer
      `/kebijakan-privasi` baru muncul setelah ini).

### 6. Verifikasi setelah konten diisi

- Smoke lokal: `/`, `/berita`, `/pengumuman`, `/agenda`, `/prestasi`, `/galeri`,
  `/informasi`, `/faq`, `/kebijakan-privasi` (hanya jika published), `/sitemap.xml`.
- Smoke produksi: status `200` untuk halaman yang diharapkan, `404` untuk halaman yang
  belum dipublish, dan daftar sitemap konsisten.

---

## Bagian 3 — Security & go-live checklist

## Security & Go-live Checklist

- [ ] Document root menunjuk ke `public/` saja.
- [ ] `.env`, `vendor/`, `database/`, `storage/` tidak dapat diakses HTTP.
- [ ] HTTPS aktif; `SESSION_SECURE=true`.
- [ ] Password memakai `password_hash(PASSWORD_DEFAULT)` dan `password_verify()`.
- [ ] Session ID diregenerasi setelah login; logout menghancurkan session.
- [ ] Semua POST memakai CSRF; semua query memakai prepared statement.
- [ ] Semua route privat memakai role check dan ownership check.
- [ ] Siswa hanya dapat membaca sesi miliknya sendiri.
- [ ] Kunci jawaban dan kolom `is_correct` tidak pernah dikirim ke browser selama ujian.
- [ ] Token mentah hanya ditampilkan satu kali; database menyimpan hash.
- [ ] Token dan login diberi rate limit pada reverse proxy atau middleware.
- [ ] Import Excel memvalidasi format, ukuran, struktur, kode mapel, dan isi baris.
- [ ] Gambar soal disimpan di luar public dan dilayani melalui controller terotorisasi.
- [ ] PDF tidak memuat data yang tidak diperlukan.
- [ ] Waktu, penilaian, dan finalisasi selalu diputuskan server.
- [ ] Autosave diuji saat jaringan lambat/putus dan refresh halaman.
- [ ] Indikator tab/fullscreen dijelaskan kepada peserta dan pengawas.
- [ ] Ada prosedur klarifikasi untuk false positive; log bukan vonis otomatis.
- [ ] Backup database dan simulasi restore berhasil.
- [ ] Uji beban dilakukan untuk puncak peserta serentak.
- [ ] Audit log dan retensi data mengikuti kebijakan sekolah.
