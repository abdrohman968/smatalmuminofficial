# Laporan Modul Tasmi'

Laporan implementasi modul Tasmi' versi tracked. Menggantikan laporan di folder
`refactor-v2.0/reports/` yang tidak dilacak git.

## Isi

1. TASMI-01 — modul awal (setoran, jadwal/ujian, siswa, publik), 9 Desember 2026
2. TASMI-02 — peningkatan 11 fase, 10 Desember 2026

---

## Bagian 1 — TASMI-01: modul awal

## TASMI-01 — Implementation Report

- **Task:** `TASMI-01` — Modul Tasmi' (setoran hafalan, jadwal/ujian, siswa, publik)
- **Status:** Implemented locally. Not committed, not pushed, not deployed.
- **Date:** 2026-12-09
- **Authorization:** User explicitly requested the feature beyond the paused LP-01 scope.

### 1. Ringkasan

Menambahkan modul Tasmi' end-to-end tanpa mengubah alur yang sudah ada:

- Tabel aditif `tasmi_schedules` dan `tasmi_records` melalui satu migration baru.
- Referensi statis Al-Qur'an (`App\Support\Quran`): 114 surah, jumlah ayat, 30 titik awal juz, validasi posisi, derivasi juz, dan predikat nilai.
- Repository, tiga controller (Admin/Guru, Siswa, Publik), lima view.
- Route admin/guru, siswa, dan publik `/tasmi`; `/tasmi` masuk sitemap.
- Navigasi admin (grup "Tasmi'"), navigasi bawah siswa (5 item), dan menu publik.
- CSS publik terbatas pada `.page-tasmi`; view admin memakai komponen yang sudah ada.
- Tes unit DB-free dan tes integrasi route.

Yang **tidak** berubah: LP-01 homepage, SPMB, CBT, CMS, alur auth/session/role/CSRF yang ada, skema tabel lama, dan konfigurasi deployment.

### 2. File berubah

| File | Perubahan | Alasan | Risiko |
| --- | --- | --- | --- |
| `database/migrations/2026_12_09_000090_create_tasmi_tables.php` | Baru: 2 tabel + FK + indeks | Menyimpan setoran dan jadwal | Rendah (aditif) |
| `app/Support/Quran.php` | Baru: referensi surah/juz/predikat | Validasi & derivasi juz server-side | Rendah |
| `app/Repositories/TasmiRepository.php` | Baru: query setoran, jadwal, progres, statistik publik | Pemisahan data dari controller | Rendah |
| `app/Controllers/Admin/TasmiController.php` | Baru: catat/verifikasi/tolak/edit/hapus, CRUD jadwal | Permukaan admin + guru | Sedang (otorisasi) |
| `app/Controllers/Student/TasmiController.php` | Baru: progres, ajukan setoran, batalkan pengajuan | Input mandiri siswa | Sedang (IDOR dijaga) |
| `app/Controllers/Site/TasmiController.php` | Baru: halaman publik | Statistik + jadwal nyata | Rendah |
| `app/Views/admin/tasmi/index.php` | Baru: daftar, filter, modal catat/verifikasi/tolak/edit | UI internal | Rendah |
| `app/Views/admin/tasmi/jadwal.php` | Baru: daftar + modal jadwal | UI jadwal | Rendah |
| `app/Views/admin/tasmi/jadwal-show.php` | Baru: detail jadwal + hasil | Pencatatan hasil ujian | Rendah |
| `app/Views/student/tasmi.php` | Baru: progres juz, form, riwayat | UI siswa | Rendah |
| `app/Views/site/tasmi.php` | Baru: program, statistik, jadwal | Halaman publik | Rendah |
| `app/Views/layouts/admin.php` | Grup navigasi + judul halaman | Akses menu | Rendah |
| `app/Views/layouts/student.php` | Item nav + grid 5 kolom | Akses menu | Rendah |
| `app/Views/layouts/public.php` | Item menu "Tasmi'" | Akses publik | Rendah |
| `app/Controllers/Site/SitemapController.php` | Tambah `/tasmi` | Ditemukan mesin pencari | Rendah |
| `public/assets/css/site.css` | Blok `.page-tasmi` | Styling halaman publik | Rendah (scoped) |
| `routes/web.php` | 16 route baru + import | Menghubungkan controller | Rendah |
| `tests/Unit/QuranTest.php` | Baru: 6 tes | Kontrak referensi & predikat | — |
| `tests/Integration/TasmiWebRoutesTest.php` | Baru: 9 tes route/DB | Bukti alur & otorisasi | — |
| `refactor-v2.0/docs/ai-refactor/tasks/TASMI-01-TASMI-MODULE.md` | Baru: task/scope | Dokumentasi | — |

### 3. Verifikasi

| Pemeriksaan | Status | Bukti/command | Catatan |
| --- | --- | --- | --- |
| `php -l` semua file baru/berubah | PASS | `php -l <file>` | Tidak ada syntax error |
| Unit suite | PASS | `php -d extension=php_pdo_mysql.dll vendor/bin/phpunit --testsuite Unit` | 232 tes, 1613 assertions |
| Tes TASMI-01 (unit + integrasi) | PASS | `phpunit tests/Unit/QuranTest.php tests/Integration/TasmiWebRoutesTest.php` | 15 tes, 172 assertions |
| Integrasi penuh | PASS kecuali 1 gagal lingkungan | `phpunit --testsuite Integration` | 246 tes, 1092 assertions; 245 lulus. `ExamSessionConcurrencyTest` gagal karena subprocess `PHP_BINARY` tidak memuat `pdo_mysql`; bukan regresi TASMI-01, terbukti gagal juga saat tes itu dijalankan sendiri |
| Migrasi DB lokal | PASS | `php bin/console migrate` | `2026_12_09_000090_create_tasmi_tables.php` OK |
| Migrasi DB test | PASS | migration file dijalankan langsung ke `smatalmuminofficial_test` | Tabel `tasmi_records`, `tasmi_schedules` dibuat |
| Smoke HTTP `/tasmi` | PASS | `php -S 127.0.0.1:8099 ...` + request | HTTP 200, konten program/statistik/jadwal tampil |
| Smoke HTTP `/sitemap.xml` | PASS | request ke server lokal | Memuat `/tasmi` |
| `git diff --check` | PASS | `git diff --check` | Hanya peringatan line-ending LF→CRLF bawaan Git |
| Browser visual desktop/mobile | NOT RUN | — | Belum diuji dengan Playwright/screenshot |
| Deploy/push/merge | NOT RUN | — | Sengaja tidak dilakukan |

### 4. Keputusan penting

1. **Juz tidak dipercaya dari input.** `juz` diturunkan dari surah + ayat awal lewat `Quran::juzFor()`; form hanya menampilkan pratinjau.
2. **Verifikasi wajib untuk setoran siswa.** `source = 'siswa'` selalu dibuat `pending` dengan `score = null`; hanya verifikasi guru yang memberi nilai/predikat.
3. **Otorisasi edit/hapus guru berbasis `created_by`.** Guru yang memverifikasi setoran siswa tidak otomatis boleh mengedit/menghapusnya. Ini sesuai keputusan "hanya catatan yang ia buat sendiri".
4. **Statistik publik jujur.** Hanya `status = 'verified'`; label "juz tercatat" dan "surah tercatat" dipakai agar tidak menyiratkan ketuntasan. Tanpa data → empty state, bukan angka contoh.
5. **Hasil ujian memakai `tasmi_records.schedule_id`.** Tidak ada tabel peserta terpisah.

### 5. Risiko dan rollback

Risiko tersisa:
- Halaman admin belum diuji visual di browser; layout modal mengandalkan komponen yang sudah dipakai halaman lain.
- Daftar siswa pada modal berupa `<select>` dengan seluruh siswa aktif; pada data produksi besar halaman menjadi lebih berat. Fungsi tetap benar.
- Jadwal yang sudah lewat tidak tampil di publik meski berstatus terbit, sesuai definisi "jadwal mendatang".

Rollback tanpa reset massal:
1. Hapus 15 route Tasmi' di `routes/web.php` dan tiga baris import.
2. Hapus file baru (`app/Support/Quran.php`, `app/Repositories/TasmiRepository.php`, tiga controller, lima view, dua tes, satu migration, satu task doc).
3. Kembalikan tiga file layout, `SitemapController.php`, dan blok `.page-tasmi` di `site.css`.
4. Bila perlu, hapus tabel `tasmi_records` lalu `tasmi_schedules` (urutan FK), dan hapus baris migration dari `schema_migrations`. Jangan menyentuh tabel lain.

### 6. Scope confirmation

- Route lama: tidak diubah; hanya penambahan.
- Layout bersama: hanya penambahan item navigasi dan judul halaman; markup/behavior lama tidak diubah.
- Auth/session/role/CSRF: memakai mekanisme yang sudah ada; tidak ada perubahan kontrak.
- Database: hanya dua tabel aditif; tidak ada perubahan kolom/tabel lama.
- LP-01, SPMB, CBT, CMS, portal ujian: tidak disentuh.
- Deployment: tidak dilakukan.

---

## Bagian 2 — TASMI-02: peningkatan 11 fase

## TASMI-02 — Laporan Peningkatan Modul Tasmi' (Fase 1–11)

- **Task:** `TASMI-02` — peningkatan modul Tasmi' (setoran hafalan, jadwal/ujian, laporan, notifikasi)
- **Status:** Selesai. 11 fase terimplementasi, teruji, ter-commit, ter-push, ter-deploy, dan terverifikasi di produksi.
- **Tanggal:** 2026-12-10
- **Commit akhir:** `ad48e03` (HEAD = `origin/main`)
- **Produksi:** https://smatalmuminofficial.my.id/

### 1. Ringkasan

Sebelas peningkatan dikerjakan berurutan di atas modul Tasmi' awal (`TASMI-01`).
Setiap fase dituntaskan sampai produksi: implementasi → `php -l` → tes fase → suite penuh →
verifikasi UI headless → commit/push → backup + upload FTP + verifikasi SHA-256 → smoke → cek log.

Tidak ada perubahan pada LP-01, SPMB, CBT, CMS, alur auth/session/role/CSRF, atau tabel lain.
Semua perubahan bersifat aditif kecuali penambahan kolom lewat migrasi `000092`–`000094`.

### 2. Prasyarat (commit pra-fase, 10 Des 2026)

| Commit | Isi |
|---|---|
| `7eb310e` | Perbaiki path layout halaman Tasmi siswa (`/student/tasmi` tampil) |
| `a741363` | Tampilkan jadwal ujian Tasmi di dashboard siswa |
| `ae95a87` | Ujian Tasmi: siswa pilih juz & hari (kuota per hari), guru/murrobi nilai angka + sikap + catatan |
| `94cee1d` | Tampilkan ujian Tasmi terbit walau belum ada hari khusus |
| `346591d` | Tab portal Tasmi siswa (Ujian / Setoran / Riwayat) |
| `2dc0746` | Konsistensi panel ujian Beranda + tab mengikuti pola aplikasi |

Fase 1–11 dimulai setelah titik ini.

### 3. Rincian per fase

| Fase | Commit | Ringkasan | Berkas utama | Migrasi |
|---|---|---|---|---|
| 1 | `b97161f` | Detail jadwal ujian tidak lagi menampilkan tabel "Hasil" lama (setoran) | `jadwal-show.php`, tes | — |
| 2 | `482a0be` | Laporan/rekap Tasmi per siswa + cetak + ekspor CSV | `TasmiController`, `TasmiRepository`, `Response`, `laporan.php`, `layouts/admin.php`, `routes/web.php` | — |
| 3 | `ded1ce0` | Status kehadiran peserta (hadir/tidak hadir/batal) + dampak kuota & rekap | `TasmiController`, `TasmiRepository`, `jadwal-show.php`, `laporan.php`, `student/tasmi.php`, `routes/web.php` | `000092` |
| 4 | `c4956db` | Pembatasan per wali/murrobi: guru hanya mengelola & menilai kelas yang diampu | `TasmiController`, `TasmiRepository` | — |
| 5 | `4a21ac7` | Notifikasi in-app siswa (setoran diverifikasi/ditolak, hasil ujian keluar) | `NotificationController`, `NotificationRepository`, `Notify`, `student/notifikasi.php`, `layouts/student.php`, `routes/web.php` | `000093` |
| 6 | `856886a` | Pengaman hapus hari pelaksanaan (wajib `force` bila ada peserta) + notifikasi pembatalan | `TasmiController`, `TasmiRepository`, `jadwal-show.php` | — |
| 7 | `4c04bc9` | Daftar siswa sekelas yang belum mendaftar + pencarian `?q=` | `TasmiController`, `TasmiRepository`, `jadwal-show.php` | — |
| 8 | `21d72d0` | Rubrik penilaian 4 aspek bobot tetap (Kelancaran 30 / Tajwid 30 / Makhraj 25 / Adab 15) | `TasmiController`, `TasmiRepository`, `Support/TasmiRubric.php`, `jadwal-show.php` | `000094` |
| 9 | `ca94076` | Badge jumlah setoran menunggu verifikasi di sidebar admin | `TasmiRepository::pendingCount()`, `layouts/admin.php`, `layouts/student.php`, `app.css` | — |
| 10 | `898b77e` | Filter & pencarian peserta ujian (nama/NISN/no. induk, kehadiran, status nilai) | `TasmiController`, `TasmiRepository`, `jadwal-show.php` | — |
| 11 | `ad48e03` | Pengaman edit hasil terverifikasi: admin-only regrade, audit lama→baru, notifikasi "diperbarui" hanya bila berubah, tolak peserta batal, tampilkan penilai & tanggal | `TasmiController`, `TasmiRepository`, `jadwal-show.php` | — |

#### Keputusan desain penting

1. **Fase 6:** `POST /admin/tasmi/slot/{id}/delete` membalas `422` bila hari pelaksanaan masih punya pendaftar dan `force` bukan `1`. Dengan `force=1`, hari dihapus dan siswa menerima notifikasi pembatalan.
2. **Fase 7:** daftar "belum mendaftar" dibatasi kelas jadwal / lingkup guru, pencarian `?q=`, batas 100 baris, dan tidak menghapus filter peserta.
3. **Fase 8:** rubrik lengkap → nilai otomatis; kosong semua → nilai manual; terisi sebagian → `422`.
4. **Fase 9:** badge hanya tampil bila > 0, memakai `aria-label` (tidak hanya warna) dan tetap terlihat saat grup nav tertutup.
5. **Fase 10:** filter server-side; kartu statistik tetap menampilkan total, bukan hasil filter.
6. **Fase 11:** guru tetap boleh menilai pertama kali; hanya admin yang boleh mengubah hasil final. Audit menyimpan `old`, `new`, dan `changed`. Notifikasi hanya dikirim bila nilai benar-benar berubah.

### 4. Verifikasi

#### 4.1 Tes per fase

| Fase | Tes rute Tasmi | Catatan |
|---|---|---|
| 1 | PASS | Jumlah tidak dicatat pada ringkasan fase |
| 2 | PASS | Jumlah tidak dicatat pada ringkasan fase |
| 3 | PASS | Jumlah tidak dicatat pada ringkasan fase |
| 4 | PASS | Jumlah tidak dicatat pada ringkasan fase |
| 5 | 3/3 PASS | Notifikasi setoran & ujian |
| 6 | 32/32 PASS | Guard hapus slot |
| 7 | 35/35 (202 assertions) | Belum mendaftar + pencarian |
| 8 | 37/37 (218 assertions) | Rubrik bobot tetap |
| 9 | 39/39 (227 assertions) | Badge sidebar |
| 10 | 41/41 (261 assertions) | Filter peserta |
| 11 | 45/45 (287 assertions) | Regrade, audit, notifikasi |

#### 4.2 Suite penuh (fase yang dicatat)

| Fase | Hasil suite | Kegagalan |
|---|---|---|
| 7 | 507 tes / 2872 assertions | 1 — `ExamSessionConcurrencyTest` (environment, bukan regresi) |
| 8 | 509 tes / 2888 assertions | 1 — sama |
| 9 | 511 tes / 2901 assertions | 1 — sama |
| 10 | 513 tes / 2935 assertions | 1 — sama |
| 11 | 517 tes / 2961 assertions | 1 — sama |

Kegagalan `Tests\Integration\ExamSessionConcurrencyTest::testTwoTwoConnectionsGetSameSessionIdWithoutDuplicateSnapshot`
konsisten sejak sebelum fase 1 dan disebabkan subprocess tes yang tidak memuat `pdo_mysql`,
bukan oleh perubahan modul Tasmi'.

#### 4.3 Verifikasi UI (Headless Chrome + CDP)

| Fase | Hasil | Bukti |
|---|---|---|
| 5 | PASS | Notifikasi tampil di portal siswa |
| 6 | PASS | Tombol "Hapus (N peserta)" + konfirmasi |
| 7 | PASS | Statistik 101, 100 baris, pencarian 1 baris, 0 error console fase |
| 8 | PASS | Ringkasan "K 90 · T 80 · M 70 · A 60", nilai 77.5 read-only, ubah Adab → 83.5, rubrik kosong → manual |
| 9 | PASS | Badge "2", aria "2 setoran menunggu verifikasi", warna amber, terlihat saat grup tertutup |
| 10 | PASS | 3 baris → pencarian 1 baris + "Menampilkan 1 dari 3 peserta", filter kehadiran/nilai/kombinasi, pesan tanpa hasil, statistik tetap total |
| 11 | PASS | Admin: "Ubah Nilai", penilai "oleh Abdul Rohman · 10/12/2026", modal "sudah dinilai" + nilai lama 80; regrade 91 → "Hasil ujian tasmi diperbarui" (Jayyid Jiddan → Mumtaz); guru: "Hanya admin dapat mengubah" |

Screenshot di `refactor-v2.0/reports/screenshots/` (folder gitignored), antara lain
`phase9-sidebar-badge.png`, `phase10-filter-peserta.png`, `phase11-regrade-modal.png`,
`phase11-after-regrade.png`, `phase11-teacher-locked.png`.

Catatan jujur: verifikasi UI dilakukan headless (bukan QA browser manusiawi). Dua error console
pada fase 8–9 berasal dari gambar branding yang tidak ada di DB lokal, bukan regresi.

#### 4.4 Deploy produksi (FTP + SHA-256)

| Fase | Backup | Upload / verifikasi |
|---|---|---|
| 1 | `storage/backups/manual/deploy-20261210-145828/` | OK |
| 2 | `deploy-20261210-153154/` | OK |
| 3 | `deploy-20261210-155208/` | OK + migrasi `000092` (15:53) |
| 4 | `deploy-20261210-171908/` | OK |
| 5 | `deploy-20261210-192740/` | OK + migrasi `000093` (19:30:12) |
| 6 | `deploy-20261210-202913/` | 3/3 SHA-256 MATCH |
| 7 | `deploy-20261210-205103/` | 3/3 SHA-256 MATCH |
| 8 | `deploy-20261210-210635/` | 5/5 SHA-256 MATCH + migrasi `000094` (14:09:24 UTC / 21:09 WIB) |
| 9 | `deploy-20261210-213028/` | 4/4 SHA-256 MATCH |
| 10 | `deploy-20261210-214415/` | 3/3 SHA-256 MATCH |
| 11 | `deploy-20261210-220025/` | 3/3 SHA-256 MATCH |

Catatan: folder backup hanya berisi berkas yang sudah ada di produksi; berkas baru
(mis. `TasmiRubric.php`, view `laporan.php`, file migrasi) tidak punya versi lama untuk dibackup.

#### 4.5 Smoke produksi & log

Pola smoke yang dipakai konsisten:

| Pemeriksaan | Hasil |
|---|---|
| `/` | 200 |
| `/health` | 200 |
| `/tasmi` | 200 |
| `/admin/tasmi/jadwal` | 401 |
| `/admin/tasmi/jadwal/1` | 401 |
| Route palsu | 404 |
| Aset CSS/JS | 200 |
| Log aplikasi pasca-deploy | 0 error/warning pada fase 6–11 |

### 5. Status produksi per akhir fase 11

- Docroot: `public_html` (root repo), aplikasi berjalan normal.
- Migrasi terakhir: `2026_12_10_000094_add_tasmi_rubric.php`.
- HEAD produksi = `ad48e03`.
- `/health` 200, log bersih setelah deploy terakhir.
- Tidak ada kredensial yang ditulis ke laporan ini atau ke file tracked.

### 6. Risiko tersisa & batasan

1. **Kegagalan suite environment** — `ExamSessionConcurrencyTest` tetap gagal di mesin lokal karena subprocess tanpa `pdo_mysql`; bukan regresi dan tidak memengaruhi produksi.
2. **QA browser manusiawi** — verifikasi UI memakai Chrome headless; interaksi sentuh/nirkabel belum diuji manual.
3. **Lingkup guru** — pembatasan memakai kelas wali (homeroom). Guru penguji yang bukan wali kelas tidak otomatis memperoleh akses; ini keputusan desain fase 4 yang belum diubah.
4. **Dokumentasi** — laporan fase 1–11 baru dicatat setelah fase 11 selesai; commit per fase tidak menyertakan entri dokumentasi.

### 7. Rollback

Rollback per fase dapat dilakukan tanpa reset massal:

1. Kembalikan berkas dari folder backup fase terkait di `storage/backups/manual/deploy-20261210-*`.
2. Bila rollback melewati migrasi `000094`/`000093`/`000092`, jangan hapus kolom/tabel produksi
   yang sudah berisi data tanpa persetujuan; cukup kembalikan kode yang kompatibel.
3. Build ulang cache buster aset bila `app.css`/`app.js` dikembalikan ke versi lama.
4. Verifikasi ulang: `/health` 200, `/admin/tasmi/jadwal/1` 401, log tanpa error.

### 8. Konfirmasi lingkup

- Route lama tidak diubah; hanya penambahan route Tasmi' dan notifikasi siswa.
- Layout bersama hanya ditambah item/nav badge; markup lama tidak dirombak.
- Auth/session/role/CSRF memakai mekanisme yang sudah ada.
- Database: satu tabel baru (`user_notifications`) dan tiga migrasi aditif (`000092`–`000094`).
- LP-01, SPMB, CBT, CMS, portal ujian, dan konfigurasi deployment tidak disentuh.
