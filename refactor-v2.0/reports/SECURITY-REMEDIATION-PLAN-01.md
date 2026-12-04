# SECURITY-REMEDIATION-PLAN-01 — Incident Containment & Technical Remediation Plan

**Task:** SECURITY-REMEDIATION-PLAN-01
**Tanggal:** 4 Desember 2026
**Branch:** `main` — HEAD `4ca26951f1e6e72366702826963aa9440c93dad1`
**Mode:** READ-ONLY PLANNING. Tidak ada file source yang diubah, tidak ada commit/push/merge/deploy, tidak ada perubahan visibility, tidak ada filter-repo, tidak ada force push, working tree dan stash tidak disentuh.

Laporan ini **hanya rencana**. Seluruh butir di bawah memerlukan task implementasi terpisah dan persetujuan pemilik.

---

## 0. KOREKSI TERHADAP TEMUAN SEBELUMNYA

`SECURITY-EXPOSURE-REVIEW-01` mencatat "2 nilai NISN 10 digit, satu kemungkinan identitas nyata". Pemeriksaan lanjutan (distinct-value analysis) menunjukkan:

- Seluruh `docs/ACCOUNTS.md` hanya memuat **1 nilai 10 digit unik** dan nilai itu **identik dengan NISN demo** yang juga ada di `DatabaseSeeder.php` dan fixture import siswa.
- Tabel "Daftar akun tersinkron" saat ini berisi **akun demo** (admin/guru/siswa hasil seeder), bukan siswa/guru nyata.

**Kesimpulan yang dikoreksi:**
- F3 (PII nyata di repo) → **tidak terbukti**; data saat ini adalah data demo.
- Risiko F3 berubah dari "paparan data nyata" menjadi **risiko struktural**: `AccountDocService::sync()` akan menulis nama, username, role, status, dan NISN **nyata** ke file tracked begitu dijalankan terhadap database berisi data nyata (staging/produksi). Ini tetap harus diperbaiki sebelum sinkronisasi semacam itu terjadi.
- F1/F2 (password demo plaintext) **tetap berlaku**: tiga nilai password demo ada di 3 file publik, dan bila ada lingkungan yang memakai default tersebut, kredensialnya efektif bocor.

---

## 1. INVENTARISASI FAKTA (dasar rencana)

### 1.1 Lokasi paparan (terverifikasi, nama file saja)

| File | Peran | Status git |
|---|---|---|
| `docs/ACCOUNTS.md` | tabel akun demo + tabel akun tersinkron + NISN demo | tracked, publik sejak `c2a04be` |
| `app/Services/AccountDocService.php` | templat doc (memuat tabel password demo) + mesin sync | tracked, publik sejak `c2a04be` |
| `database/seeders/DatabaseSeeder.php` | password demo hardcoded (admin fallback, guru, siswa) | tracked, publik sejak `c2a04be` |

Tidak ada file lain (termasuk `tests/`, `docs/README.md`) yang memuat nilai password demo — `git grep` seluruh working tree: 3 file di atas saja. Tidak ada `.env` yang pernah ter-commit.

### 1.2 Commit publik yang memuatnya (semua ancestor `origin/main`)

| Commit | Peran |
|---|---|
| `c2a04be` | initial commit — memperkenalkan ketiga file |
| `a1c7df8` | perubahan 1 baris pada `docs/ACCOUNTS.md` + versi `AccountDocService.php` |
| `47a1d79`, `6b5d86a`, `85d067f` | perubahan `DatabaseSeeder.php` |

`git rev-list origin/main -- docs/ACCOUNTS.md app/Services/AccountDocService.php database/seeders/DatabaseSeeder.php` → **5 commit**. Commit `stash` lokal `b6ac7a1` juga memuat versi `docs/ACCOUNTS.md` (blob berbeda) — **tidak pernah dipush**.

### 1.3 Titik regenerasi file (akar masalah)

| Pemanggil | Lokasi | Dampak |
|---|---|---|
| `php bin/console seed` | `bin/console` L63 | setelah seeding, langsung `AccountDocService::sync(BASE_PATH . '/docs/ACCOUNTS.md')` |
| `php bin/console accounts:sync` | `bin/console` L135 | sync manual |
| `php bin/console user:create` | `bin/console` L162 | setiap pembuatan/perubahan user, sync ulang |

`AccountDocService::sync()` menulis blok di antara marker `<!-- AUTO-ACCOUNTS:START/END -->` dan membaca `users` + join `students`/`teachers` (username, full_name, role, is_active, email, nisn/student_number/employee_number).

### 1.4 Kondisi keamanan yang sudah ada (jangan dirusak)

| Kontrol | Status | Bukti |
|---|---|---|
| Gate demo account | **ADA** | `DatabaseSeeder` L17–24: `$withDemo = APP_ENV !== 'production' || SEED_DEMO_ACCOUNTS=true`; guru/siswa demo hanya dibuat bila `$withDemo` |
| Admin produksi wajib password eksplisit | **ADA** | L51–61: fallback ke password demo hanya bila `$withDemo`; jika kosong → `RuntimeException` + instruksi `user:create` |
| Idempotensi seeder | **ADA** | `userExists()` guard di L51/L74/L100; ON DUPLICATE KEY di settings/teachers |
| Session marker | **ADA** | `Auth::$login_marker` = `last_login_at`; `hash_equals` mismatch → logout + 401 (login baru memutus sesi lama) |
| Idle timeout | **ADA** | `SESSION_LIFETIME` (default 7200 s) |
| Login rate limit | **ADA** | counter akun/IP di `AuthController` |
| Password self-service | **ADA** | `SettingsController::updateAccount` L180–199: verifikasi password lama, `password_hash(PASSWORD_DEFAULT)` |
| Kunci enkripsi | **TIDAK di repo** | `Crypto` membaca `APP_KEY` dari `.env`; tidak ada `.env` pernah ter-commit |

### 1.5 Celah yang tersisa (basis rekomendasi)

1. Password demo masih hardcoded di 3 file publik (fallback admin + guru/siswa demo).
2. Seeder demo hanya dijaga oleh `SEED_DEMO_ACCOUNTS`; tidak ada penolakan keras bila `APP_ENV=production` **dan** variabel itu `true`.
3. `bin/console seed` tidak memiliki konfirmasi/penolakan di produksi, dan **selalu** menulis ulang `docs/ACCOUNTS.md` (tracked).
4. Tidak ada mekanisme "wajib ganti password" (`must_change_password`) — akun hasil seed berjalan dengan password default selamanya.
5. Perubahan password (self-service/import/`user:create`) **tidak** mem-bump `last_login_at`, jadi sesi lama tetap hidup sampai idle timeout.
6. `password_recovery` menyimpan **salinan password terenkripsi dua arah** (AES-256-GCM, `APP_KEY`). Bukan penyebab insiden, tetapi memperbesar dampak bila `APP_KEY` bocor; perlu keputusan produk terpisah.
7. `docs/README.md` masih menautkan `ACCOUNTS.md`.

---

## 2. URUTAN PENGERJAAN (dependency-ordered)

| Fase | Isi | Prasyarat | Estimasi | Approval |
|---|---|---|---|---|
| **P0 — Decision** | Pemilik memilih: (a) repo private, (b) rewrite sejarah atau tidak, (c) rotasi password via kanal mana | — | 1 hari | **WAJIB** |
| **P1 — Containment** | Rotasi password akun default di semua lingkungan (produksi dulu), nonaktifkan akun yang tidak dipakai; pertimbangkan private repo sebagai mitigasi sementara | P0 | ≤1 hari | **WAJIB** (DB produksi: task terpisah) |
| **P2 — Code scrub** | Hapus literal password dari source; hentikan sync ke file tracked; hapus `docs/ACCOUNTS.md`; tambah guard produksi; force-reset + invalidasi sesi | P1 boleh paralel | 1–2 hari (1 implementer) | **WAJIB** |
| **P3 — Verification** | Test lokal (tanpa mencetak kredensial), `git grep` bersih, regresi login/seed/sync | P2 | 0,5 hari | — |
| **P4 — History cleanup** | Mirror backup → `git filter-repo` → verifikasi → force push + koordinasi clone | P2 + P3 + freeze | 2–4 jam + koordinasi | **WAJIB terpisah** |
| **P5 — Visibility** | Jalankan keputusan P0 (private/tetap publik) setelah P4 selesai | P4 | 10 menit | **WAJIB** |
| **P6 — Incident report & post-mortem** | Laporan internal, timeline, containment, lessons learned | P2–P5 | 0,5 hari | — |

**Aturan urutan keras:** P1 (rotasi) **sebelum** P4 (rewrite). Rewrite sejarah tidak boleh menjadi alasan menunda rotasi.

---

## 3. A. CREDENTIAL REMEDIATION

### A1. Mekanisme penghilangan default password

- **Ganti literal dengan sumber eksplisit:**
  - Admin: sudah memakai `SEED_ADMIN_PASSWORD`. Hapus fallback literal (L53–55); bila kosong dan `$withDemo`, **generate** password acak (`bin2hex(random_bytes(8))` + kompleksitas) dan cetak **sekali** ke stdout dengan peringatan "simpan sekarang, tidak akan ditampilkan lagi".
  - Guru/siswa demo: ganti literal dengan password acak per-run (sama seperti admin) atau `SEED_DEMO_PASSWORD` opsional. Cetak sekali, tidak disimpan di file.
  - `AccountDocService` templat: hapus tabel "Akun demo bawaan" (L127–131). Ganti dengan instruksi "buat akun dengan `user:create`" tanpa nilai apa pun.
- **Tidak ada nilai rahasia yang boleh kembali ke repo** — termasuk di komentar, test fixture, atau dokumentasi. Fixture test yang membutuhkan password memakai nilai acak runtime, bukan literal publik.

### A2. Pencegahan default account pada production

- `DatabaseSeeder::run()`: tambah **hard abort** bila `APP_ENV === 'production'` **dan** `SEED_DEMO_ACCOUNTS` truthy → `RuntimeException` dengan pesan jelas (bukan hanya "dilewati").
- `bin/console seed`: tolak eksekusi bila `APP_ENV === 'production'` kecuali ada flag eksplisit `--force` + konfirmasi interaktif (`--yes`), dan tampilkan peringatan bahwa ini menulis data.
- Pertahankan perilaku: admin produksi hanya dibuat bila `SEED_ADMIN_PASSWORD` diisi.
- Tambahkan ke `DEPLOY.md` checklist: "produksi tidak menjalankan `seed`/`accounts:sync`".

### A3. Rekomendasi force password reset

Dua opsi (pilih satu saat implementasi):

| Opsi | Perubahan | Kelebihan | Kekurangan |
|---|---|---|---|
| **A3a — ringan (disarankan untuk rilis ini)** | Tidak ada skema baru. Rotasi semua akun default via `php bin/console user:create <user> <role> <password>` (sudah ada, meng-hash dan meng-update), lalu bagikan password baru di luar kanal publik | Cepat, tanpa migrasi, risiko rendah | Tidak ada paksaan ganti saat login; bergantung disiplin operasional |
| **A3b — lengkap** | Migrasi baru: `must_change_password TINYINT(1) NOT NULL DEFAULT 0`, `password_changed_at DATETIME NULL`. Login: bila flag=1 → arahkan ke halaman ganti password, blokir route lain. Set flag=1 untuk akun hasil seed & reset admin. Tambah `php bin/console user:force-reset <username>` | Paksaan teknis, audit trail | Menambah skema + alur auth (risiko regresi), perlu test menyeluruh |

**Acceptance:** akun default tidak dapat dipakai tanpa aksi eksplisit (A3a: setelah rotasi; A3b: flag terpasang dan alur redirect teruji).

### A4. Session invalidation

- Mekanisme marker sudah ada (`login_marker = last_login_at`). **Cukup bump `last_login_at = NOW()` setiap kali `password_hash` berubah** di:
  - `SettingsController::updateAccount` (L198–199) — setelah update, paksa logout sesi saat ini (redirect login) atau bump lalu minta login ulang;
  - `StudentImportService` (L314), `TeacherImportService` (L263);
  - `bin/console user:create` (ON DUPLICATE KEY L157–159) — tambah `last_login_at = NOW()` pada update.
- Efek: semua sesi lama user tersebut langsung 401 pada request berikutnya.
- **Opsional P4:** ganti marker menjadi kolom `session_epoch` agar tidak bergantung pada semantik `last_login_at` (lebih eksplisit) — hanya bila A3b dikerjakan.

### A5. Pengujian tanpa menampilkan credential

1. Buat database lokal sekali pakai (nama berbeda), jalankan `APP_ENV=local php bin/console seed`.
2. Password acak dibaca dari file temp (di `%TEMP%`, dihapus setelah tes), **tidak** dicetak ke log/terminal laporan.
3. Verifikasi login via HTTP: status code + redirect saja; `SELECT COUNT(*)` untuk akun; `SELECT COUNT(*) WHERE password_hash LIKE '$2y$%'`.
4. Skenario negatif: `APP_ENV=production` tanpa `SEED_ADMIN_PASSWORD` → exit ≠ 0; dengan `SEED_DEMO_ACCOUNTS=true` → abort.
5. Session invalidation: dua sesi paralel (cookie jar berbeda), ganti password di sesi A, akses route terlindungi di sesi B → harus 401/redirect login.
6. Output laporan hanya PASS/FAIL + jumlah, bukan nilai.

---

## 4. B. ACCOUNT DOCUMENTATION REMEDIATION

### B1. Hentikan sinkronisasi ke documented tracked file

- `AccountDocService::sync($path)`:
  - Pindahkan target dari `docs/ACCOUNTS.md` ke `storage/private/accounts.md` (buat `storage/private/`, tambahkan ke `.gitignore`).
  - Tambah **path guard**: `sync()` menolak path di dalam `BASE_PATH . '/docs'`, `/public`, atau `/app` (whitelist hanya `storage/private/`).
  - Hapus `email` dari SELECT (tidak pernah dirender) dan jangan sertakan NISN/NIP/nama lengkap di output; cukup ringkasan jumlah per role (opsional: tanpa username).
- `bin/console`:
  - L63: **hapus** pemanggilan sync dari `seed` (seeding tidak boleh menulis dokumentasi).
  - L135 `accounts:sync`: arahkan ke `storage/private/accounts.md` + pesan "ditulis ke storage privat (tidak di-commit)".
  - L162 `user:create`: **hapus** pemanggilan sync.

### B2. Hapus dokumentasi akun individual dari repository

- Hapus `docs/ACCOUNTS.md` (file dan riwayat — lihat §6). 
- Perbarui `docs/README.md`: hapus tautan; ganti dengan kalimat "Akun dikelola via `bin/console user:create`; tidak ada daftar akun di repo."
- Alternatif non-sensitif yang disarankan: `docs/ACCOUNTS.md` diganti menjadi **panduan operasional** (tanpa data akun): cara membuat akun, role yang tersedia, kebijakan password, prosedur reset — semua instruksi, nol nilai.

### B3. Cegah regenerasi file yang sama

- `.gitignore`: tambahkan `docs/ACCOUNTS.md` **dan** `storage/private/`.
- Hapus templat password dari `AccountDocService` (L127–131) dan ganti marker-block content dengan ringkasan role saja.
- Tambahkan guard runtime: bila `AccountDocService::sync()` dipanggil dengan path di dalam repo ter-track → `RuntimeException`.
- (Opsional) Git hook `pre-commit` lokal yang menolak `docs/ACCOUNTS.md` — tidak wajib karena path guard sudah mencakup.

---

## 5. C. SEEDER HARDENING

### C1. Demo seeder tidak berjalan di production

- Tambah di awal `DatabaseSeeder::run()`: `if ($env === 'production' && $withDemo) throw new RuntimeException(...)`.
- `bin/console seed`: tolak di produksi tanpa `--force --yes`.
- Tetap pertahankan: admin produksi hanya dari `SEED_ADMIN_PASSWORD`.

### C2. Hilangkan hardcoded credentials

- Referensi literal yang harus hilang: L53–55 (admin), L78 (guru), L104 (siswa) di `DatabaseSeeder.php`; L129–131 di `AccountDocService.php`; seluruh `docs/ACCOUNTS.md`.
- **Tidak merusak akun yang ada:** jangan mengubah/menghapus akun; seeder tetap idempoten (`userExists`). Perubahan hanya pada **pembuatan akun baru** dan dokumentasi.
- Bila ada lingkungan lokal yang masih memakai password default lama, pemilik merotasi via `user:create` — bukan via seeder.

### C3. Kebutuhan automated testing

- `git grep` membuktikan **tidak ada test** yang bergantung pada literal demo (`tests/` bersih dari ketiga nilai). Aman.
- Test baru yang disarankan (unit/integration):
  - seeder menolak kombinasi produksi+demo;
  - seeding lokal menghasilkan password acak (assert: hash valid, bukan literal lama);
  - `userExists` mencegah duplikasi;
  - `AccountDocService::sync()` menolak path repo dan menulis hanya ke storage privat.
- Fixture test memakai password acak runtime, bukan literal.

### C4. Jangan merusak akun yang sudah ada

- Semua perubahan seeder berlaku hanya untuk akun yang **belum ada**.
- `user:create` tetap `ON DUPLICATE KEY UPDATE password_hash` (perilaku eksplisit admin) — tambahkan `last_login_at = NOW()` untuk memutus sesi (lihat A4).

---

## 6. D. GIT HISTORY CLEANUP PLAN

> **Prasyarat:** P1 (rotasi) selesai. Rewrite tanpa rotasi tidak menetralkan paparan.

### D1. Identifikasi path & commit

| Path | Commit publik | Keputusan |
|---|---|---|
| `docs/ACCOUNTS.md` | `c2a04be`, `a1c7df8` | **hapus path dari seluruh sejarah** (`--invert-paths`) |
| `app/Services/AccountDocService.php` | `c2a04be`, `a1c7df8` | **pertahankan file, scrub literal** (`--replace-text`) |
| `database/seeders/DatabaseSeeder.php` | `c2a04be`, `47a1d79`, `6b5d86a`, `85d067f` | **pertahankan file, scrub literal** |
| `refs/stash` (`b6ac7a1`) | lokal saja | tidak ikut rewrite; jangan dipush; keputusan drop oleh pemilik |

Cakupan rewrite: seluruh `refs/heads/main` + tag (tidak ada tag). Repo tanpa fork (API: forks=0), sehingga dampak jaringan minimal.

### D2. Strategi dedicated mirror clone & backup privat

1. **Bekukan** push selama jendela rewrite (umumkan ke semua kontributor).
2. Backup ganda:
   - `git clone --mirror https://github.com/abdrohman968/smatalmuminofficial.git smata-mirror-backup.git`
   - `git bundle create smata-pre-rewrite.bundle --all` dari repo kerja
   - Simpan **offline/terenkripsi** (bukan di GitHub). Catat SHA-256 bundle di laporan insiden. **Jangan** upload backup ke hosting/repo.
3. Ekspor pekerjaan yang belum dipush (3 commit LP-01 + commit perbaikan keamanan) sebagai patch: `git format-patch 71dcda5..HEAD -o ../unpushed-patches/` (SHA lama akan berubah setelah rewrite).
4. Kerjakan rewrite di salinan mirror, **bukan** langsung di working tree aktif.

### D3. Rencana `git filter-repo`

1. Siapkan `replacements.txt`:
   ```
   literal:Admin#2026!==>***REMOVED***
   literal:Guru#2026!==>***REMOVED***
   literal:Siswa#2026!==>***REMOVED***
   ```
   (isi file ini juga sensitif — simpan di luar repo, hapus setelah selesai).
2. Jalankan di mirror:
   - `git filter-repo --replace-text ../replacements.txt --path docs/ACCOUNTS.md --invert-paths --force`
   - (opsional) `--strip-blobs-bigger-than` tidak diperlukan; tidak ada blob besar.
3. Verifikasi di mirror:
   - `git log --all -S "Admin#2026!" --oneline` → kosong;
   - `git grep -I "Admin#2026!" $(git rev-list --all)` → kosong (sample beberapa commit);
   - `git rev-list --objects --all | grep -i accounts` → tidak ada `docs/ACCOUNTS.md`;
   - `git fsck --full` bersih;
   - `php -l` pada file yang di-scrub (pastikan sintaks tetap valid setelah replace — replacement hanya string, aman).

### D4. Koordinasi clone & force push

1. Setelah verifikasi: `git push --force --all` + `git push --force --tags` ke `origin` (branch protection GitHub harus dicek; bila aktif, buka sementara dengan persetujuan).
2. Semua klon lama **wajib di-clone ulang** (SHA historis berubah total). Umumkan: `git fetch --prune` + reset tidak cukup untuk klon lama; re-clone direkomendasikan.
3. Re-apply patch yang belum dipush (`git am ../unpushed-patches/*.patch`) di atas `main` baru, lalu push normal (tanpa force) setelah approval.
4. Catat SHA baru (pre-rewrite vs post-rewrite) di laporan insiden.
5. **Stash lokal** (`b6ac7a1`) tidak ikut; jangan pernah di-push. Drop hanya dengan persetujuan pemilik (task terpisah) setelah dipastikan tidak ada pekerjaan yang hilang.

### D5. GitHub cached views / eskalasi

- Setelah force push, halaman commit lama **mungkin masih dapat diakses sementara** dari cache/CDN GitHub, dan objek lama bisa tetap ada di "dangling objects" sampai GC GitHub berjalan.
- **Eskalasi GitHub Support** (setelah force push): minta purge cached views untuk commit/blob yang mengandung file sensitif; sertakan daftar SHA lama + path + tanggal.
- Karena `forks=0`, tidak ada jaringan fork yang menyimpan salinan; namun clone anonim tidak dapat diinventarisasi — asumsikan salinan mungkin ada (mitigasi utama tetap rotasi).
- **Rotasi kredensial tetap wajib** meskipun semua langkah di atas selesai.

---

## 7. E. REPOSITORY VISIBILITY

### E1. Dampak terhadap hosting & CI/CD

| Aspek | Temuan | Dampak private |
|---|---|---|
| Metode deploy | **FTP manual** ke `public_html` (DEPLOY.md L9–22), bukan `git pull` | **Nihil** — hosting tidak menarik dari GitHub |
| CI/CD | **Tidak ada** `.github/`, tanpa Actions; `composer.json` hanya `serve`/`test` lokal | **Nihil** |
| Dependency | `vendor/` ikut di-upload; tidak ada dependency git eksternal | **Nihil** |
| Kolaborator | author commit: `smataalmumin02` (+ lokal) | Perlu undangan akun baru bila private |
| Clone/backup | developer lain harus punya akses | Koordinasi akses |

**Kesimpulan:** mengubah repo menjadi private **tidak merusak hosting maupun pipeline** (karena tidak ada pipeline). Namun **tidak mengubah visibility secara otomatis** — keputusan pemilik (P0).

### E2. Catatan penting

- Private **tidak** menarik kembali salinan yang sudah di-clone/di-cache; rotasi kredensial tetap prioritas.
- Bila dipilih private, GitHub secret scanning/secret protection dapat diaktifkan (opsional).
- Bila tetap publik, kewajiban minimal: scrub source + hapus docs akun + rewrite sejarah.

---

## 8. F. INCIDENT DOCUMENTATION

### F1. Format laporan internal (tanpa credential/PII)

```
# INCIDENT-YYYY-MM-DD-01 — [judul]
1. Ringkasan (1 paragraf, tanpa nilai rahasia)
2. Deteksi: tanggal, metode, pelapor
3. Timeline (UTC+7):
   - 2026-11-29 c2a04be — data masuk repo publik (first exposure)
   - 2026-12-04 SECURITY-EXPOSURE-REVIEW-01 — konfirmasi paparan
   - <tanggal> rotasi kredensial selesai (P1)
   - <tanggal> source scrub + docs removal (P2/P3)
   - <tanggal> history rewrite + force push (P4)
   - <tanggal> visibility decision (P5)
4. Akar masalah (root cause): dokumentasi akun di-generate ke file tracked; password demo hardcoded; repo publik
5. Dampak (apa yang terekspos — jenis data, bukan nilai; durasi; jumlah akun)
6. Tindakan containment (rotasi, nonaktifkan akun, private sementara)
7. Tindakan eradikasi (scrub, hapus file, rewrite)
8. Tindakan pencegahan (guard seeder, path guard, checklist deploy, secret scanning)
9. Status verifikasi (PASS/FAIL per butir)
10. Pelajaran & follow-up (owner, tenggat)
```

### F2. Aturan penulisan

- **Dilarang** menyalin nilai password/token, NISN/NIP, nama lengkap, atau potongan `.env`.
- Sebut akun dengan role + count ("1 akun admin, 2 akun demo guru/siswa"), bukan identitas.
- Lampiran bukti (screenshot/log) harus di-redaksi.
- Simpan laporan insiden **di luar repo publik** (mis. `storage/private/incidents/` lokal) sampai repo terbukti bersih.

---

## 9. FILE TERDAMPAK (rencana perubahan kode)

| File | Perubahan | Risiko |
|---|---|---|
| `database/seeders/DatabaseSeeder.php` | hapus literal; password acak/env; hard abort produksi+demo | Sedang — perilaku seeding lokal berubah (password tidak lagi diketahui) |
| `app/Services/AccountDocService.php` | path guard; hapus tabel password demo; ringkasan non-sensitif; hapus email dari SELECT | Rendah |
| `bin/console` | hapus sync dari `seed`/`user:create`; arahkan `accounts:sync` ke `storage/private`; guard produksi | Rendah |
| `app/Controllers/SettingsController.php` | bump `last_login_at` saat ganti password + paksa re-login | Rendah |
| `app/Services/StudentImportService.php`, `TeacherImportService.php` | bump `last_login_at` saat import mengubah password | Rendah |
| `database/migrations/2026_12_XX_..._add_password_flags.sql` | **opsional A3b**: `must_change_password`, `password_changed_at` | Sedang — alur auth |
| `app/Controllers/AuthController.php` | **opsional A3b**: redirect paksa ganti password | Sedang |
| `docs/ACCOUNTS.md` | **hapus** (diganti panduan non-sensitif) | Rendah |
| `docs/README.md` | hapus tautan akun | Nihil |
| `.gitignore` | tambah `docs/ACCOUNTS.md`, `storage/private/` | Nihil |
| `DEPLOY.md` | checklist: jangan `seed`/`accounts:sync` di produksi | Nihil |
| `tests/` (baru/ubah) | test guard seeder, path guard, invalidasi sesi | Rendah |

Tidak ada perubahan pada: `public/` (LP-01), route publik, kontrak view, CMS, data ujian/CBT, atau file yang sedang dimodifikasi di working tree (`.gitignore` yang sudah berubah tetap dipertahankan; penambahan baris dilakukan di atasnya bila disetujui).

---

## 10. ACCEPTANCE CRITERIA

### A — Credential
- [ ] `git grep -n` ketiga literal → **0 hasil** di working tree.
- [ ] Seeder tanpa `SEED_ADMIN_PASSWORD` di `APP_ENV=production` → exit ≠ 0 dengan pesan jelas; **tidak** membuat akun.
- [ ] `APP_ENV=production` + `SEED_DEMO_ACCOUNTS=true` → abort tegas.
- [ ] Seeding lokal menghasilkan password acak; hash valid (`$2y$…`); nilai tidak tersimpan di repo.
- [ ] Ganti password → sesi lain user tersebut 401 pada request berikutnya (test dua sesi).
- [ ] Rotasi akun default terdokumentasi (tanggal, jumlah akun, tanpa nilai).

### B — Documentation
- [ ] `docs/ACCOUNTS.md` tidak ada di working tree dan tidak dibuat ulang oleh `seed`/`user:create`.
- [ ] `accounts:sync` menulis hanya ke `storage/private/` dan file itu ter-ignore.
- [ ] `sync()` menolak path di dalam `docs/`, `public/`, `app/` (test).
- [ ] `docs/README.md` tidak menautkan daftar akun; pengganti berisi panduan tanpa nilai.

### C — Seeder
- [ ] Semua test PHPUnit yang relevan lulus; `php -l` bersih.
- [ ] Seeder idempoten: menjalankan dua kali tidak menduplikasi/menghapus akun.
- [ ] Test seeder guard & password acak ditambahkan dan lulus.
- [ ] Tidak ada regresi pada akun yang sudah ada (verifikasi `userExists`).

### D — History
- [ ] `git log --all -S "Admin#2026!"` → kosong (setelah rewrite).
- [ ] `docs/ACCOUNTS.md` tidak ada di seluruh sejarah (`git rev-list --objects --all`).
- [ ] `git fsck --full` bersih di mirror.
- [ ] Backup bundle + mirror tersimpan offline, checksum tercatat.
- [ ] Semua remote (`origin/main`) menunjuk commit pasca-rewrite; semua kontributor re-clone.
- [ ] Permintaan purge cached views dikirim ke GitHub Support (bila disetujui).

### E — Visibility
- [ ] Keputusan tertulis pemilik; tidak ada perubahan otomatis.
- [ ] Dampak FTP/no-CI dikonfirmasi (tidak ada pipeline yang rusak).

### F — Incident doc
- [ ] Laporan internal tanpa nilai rahasia/PII.
- [ ] Timeline lengkap dari first exposure sampai verifikasi akhir.

---

## 11. RISIKO & MITIGASI

| # | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| R1 | Rewrite sejarah memutus klon lama & SHA di dokumen | Kebingungan, build lama tak cocok | Freeze + umumkan + re-clone; catat SHA lama/baru |
| R2 | Kehilangan pekerjaan yang belum dipush saat rewrite | Kehilangan LP-01 commits | `git format-patch` + bundle backup sebelum rewrite |
| R3 | Force push ditolak branch protection | Rewrite gagal di tengah | Cek proteksi lebih dulu; koordinasi admin GitHub |
| R4 | Password acak seeder tidak diketahui developer | Dev tidak bisa login lokal | Cetak sekali ke stdout + opsi `SEED_DEMO_PASSWORD`; dokumentasikan |
| R5 | A3b (force reset) merusak alur login | User terkunci | Uji menyeluruh; rilis sebagai perubahan terpisah; rollback migrasi |
| R6 | Bump `last_login_at` saat ganti password me-logout diri sendiri | UX | Redirect eksplisit ke halaman login dengan pesan "password diubah, silakan masuk kembali" |
| R7 | `password_recovery` tetap ada | Dampak bila `APP_KEY` bocor | Jangan ubah fitur di task ini; evaluasi terpisah (P2/P3) |
| R8 | GitHub cache menyajikan blob lama setelah force push | Paparan berlanjut sementara | Eskalasi Support; rotasi kredensial sebagai kontrol utama |
| R9 | Rotasi produksi mengganggu pengguna aktif | Keluhan login | Jadwalkan di luar jam ujian; komunikasi ke wali/guru; admin reset via kanal privat |

---

## 12. BACKUP PLAN

1. **Sebelum P2 (code scrub):** commit/branch kondisi saat ini; simpan diff working tree (termasuk file CBT yang belum dikomit) sebagai patch terpisah — jangan menyentuhnya.
2. **Sebelum P4 (rewrite):**
   - `git clone --mirror` lengkap (semua ref, termasuk `refs/stash` bila diperlukan);
   - `git bundle create ... --all`;
   - checksum SHA-256 dicatat di laporan insiden;
   - lokasi backup: media offline/terenkripsi, **bukan** repo/hosting.
3. **Database produksi:** backup penuh mengikuti `docs/BACKUP-RESTORE.md` sebelum rotasi/flag reset; verifikasi restore di lokal (bukan produksi) bila memungkinkan.
4. **Dokumentasi:** ekspor `docs/ACCOUNTS.md` lama ke backup privat (untuk audit), lalu hapus dari repo.

---

## 13. ROLLBACK PLAN

| Perubahan | Rollback | Catatan |
|---|---|---|
| Code scrub (P2) | `git revert` commit terkait; redeploy SHA sebelumnya via FTP | Password lama **tidak** dikembalikan (literal sudah bocor) |
| Guard seeder | Revert commit guard | Hanya jika guard memblokir operasi sah yang disetujui |
| Path guard / sync target | Revert commit + restore file docs dari backup privat | Jangan kembalikan file ke repo |
| Migrasi A3b | `ALTER TABLE users DROP COLUMN ...` (hanya bila fitur belum dipakai) | Hati-hati: data flag hilang |
| History rewrite | Restore dari mirror backup: `git clone --mirror backup` → `git push --force` | Mengembalikan paparan lama; hanya darurat, segera lanjutkan rotasi |
| Visibility | Toggle kembali di Settings GitHub | Tidak memulihkan salinan yang sudah beredar |

**Prinsip rollback:** rotasi password **tidak** di-rollback. Bila password baru bermasalah, reset ulang via `user:create`/admin, bukan mengembalikan nilai lama.

---

## 14. STATUS AKHIR PERENCANAAN

| Bagian | Status |
|---|---|
| A. Credential remediation | **PLANNED** (detail + acceptance) |
| B. Account documentation | **PLANNED** |
| C. Seeder hardening | **PLANNED** |
| D. Git history cleanup | **PLANNED** (butuh approval terpisah untuk eksekusi) |
| E. Repository visibility | **ANALYZED — keputusan pemilik** (tanpa perubahan otomatis) |
| F. Incident documentation | **TEMPLATE READY** |
| Koreksi temuan PII | **DIDOKUMENTASIKAN** (§0) |

**Tidak dilakukan:** perubahan source, penghapusan file, rotasi password, perubahan visibility, filter-repo, force push, commit/push/merge/deploy, perubahan working tree/stash.

**STOP — menunggu persetujuan pemilik proyek sebelum remediasi aktual dijalankan.**
