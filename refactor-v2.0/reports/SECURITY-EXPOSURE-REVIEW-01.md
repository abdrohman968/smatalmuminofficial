# SECURITY-EXPOSURE-REVIEW-01 — Public Repository Credential Exposure Triage

**Task:** SECURITY-EXPOSURE-REVIEW-01
**Tanggal:** 4 Desember 2026
**Branch:** `main` — HEAD `4ca26951f1e6e72366702826963aa9440c93dad1`
**Mode:** READ-ONLY SECURITY TRIAGE. Tidak ada commit, push, perubahan working tree, perubahan stash, atau perubahan git apa pun. Satu-satunya file yang dibuat adalah laporan ini.

**Status vocabulary:** PASS / FAIL / BLOCKED / NOT RUN / CRITICAL / HIGH / MEDIUM / LOW.

**Catatan metode:** nilai sensitif **tidak pernah dicetak** ke log percakapan. Analisis dilakukan secara struktural (panjang karakter, kelas karakter, jumlah kecocokan, kecocokan boolean terhadap file lain). Satu kekecualiannya: pekerjaan audit sebelumnya (`PRE-DEPLOYMENT-SCOPE-REVIEW-01`) telah membaca baris templat `AccountDocService.php` yang memuat nilai demo; nilai tersebut sudah publik di `origin/main` sejak 2026-11-29, dan **tidak direproduksi di laporan ini**.

---

## 1. RINGKASAN EKSEKUTIF

| # | Temuan | Severity | Status |
|---|---|---|---|
| F1 | `docs/ACCOUNTS.md` berisi **tiga nilai password demo plaintext** dan **sudah dapat diaksi publik secara langsung** (HTTP 200 dari raw.githubusercontent.com) | **CRITICAL** | FAIL |
| F2 | Nilai password demo yang sama juga terkandung di `app/Services/AccountDocService.php` (templat) **dan** `database/seeders/DatabaseSeeder.php` — keduanya tracked di `origin/main` | **CRITICAL** | FAIL |
| F3 | Tabel "Daftar akun tersinkron" berisi **username, nama lengkap, peran, status, dan 2 nilai NISN 10 digit** dari database saat sinkronisasi | **HIGH** | FAIL |
| F4 | Repository GitHub **bersifat publik** (`private=false`, forks=0, watchers=0) | **HIGH** (faktor pembuka) | FAIL |
| F5 | Token CSRF lokal terekam di laporan hotfix — **belum publik** (hanya lokal, tidak ada di `origin/main`) | LOW | PASS (dengan catatan) |
| F6 | Tiga commit LP-01 **belum dipush** — tidak menambah paparan baru | — | PASS |

**Kesimpulan:** paparan sudah berjalan (sejak 2026-11-29, ±5 hari) dan bukan sekadar potensial. Prioritas remediasi tertinggi adalah **rotasi password**, bukan penghapusan file — karena riwayat publik tidak dapat dibersihkan tanpa rewrite sejarah yang memerlukan persetujuan terpisah.

---

## 2. PEMERIKSAAN

### 2.1 Jenis data sensitif dalam `docs/ACCOUNTS.md`

Analisis struktural (tanpa mencetak isi):

| Bagian | Baris | Isi (deskripsi) | Sensitif? |
|---|---|---|---|
| Blok peringatan password | L5, L7 | Prose instruksi — **tanpa nilai inline** | Tidak |
| Tabel "Akun demo bawaan (hanya local/testing)" | L9–L15 | 4 kolom: Peran / Login / Password / Keterangan. 3 baris (Administrator, Guru, Siswa). **Sel password berisi nilai plaintext, masing-masing 10–11 karakter** | **YA — CRITICAL** |
| Instruksi seeder | L17–L20 | Prose perintah seed/reset — token yang terdeteksi adalah kata/kalimat perintah, **bukan nilai rahasia** (semua kandidat `digits=0`) | Tidak |
| Tabel "Daftar akun tersinkron" | L34–L38 | 6 kolom: No / Username / Nama Lengkap / Peran / NISN-NIP / Status. 3 baris data (admin, guru, siswa) | **YA — HIGH** |
| Catatan manual | L42–L50 | Prose — tanpa nilai inline | Tidak |

Tabel sinkron mengandung:
- **3 username** (pola token, 6–13 karakter),
- **3 nama lengkap** (21–26 karakter — identitas orang nyata bila DB adalah DB berisi data nyata),
- **2 nilai NISN 10 digit** terdeteksi di seluruh file (`10-digit-runs=2`; satu dari baris demo templat, satu dari baris tersinkron),
- **0 nilai NIP 13 digit**, **0 alamat email**, **0 hash bcrypt**, **0 API key/token/secret** selain yang disebutkan.

### 2.2 Credential nyata, contoh, atau placeholder?

| Nilai | Penilaian | Bukti |
|---|---|---|
| 3 password demo (tabel "Akun demo bawaan") | **Contoh BY DESIGN, tetapi NYATA bila seeder dipakai di produksi** | Templat menandai "hanya local/testing" dan memperingatkan "Ganti seluruh password akun demo sebelum aplikasi dipakai di lingkungan nyata" — **namun ketiga nilai yang sama ditemukan di `DatabaseSeeder.php` (boolean match: `True` untuk ketiganya)**, artinya akun yang di-seed memakai password tersebut |
| Username / nama / status tersinkron | **Data nyata dari database saat perintah sinkronisasi dijalankan** | `AccountDocService::sync()` membaca tabel `users` + join `students`/`teachers` (kolom `username, full_name, role, is_active, email, nisn/student_number/employee_number`) lalu menulisnya ke file |
| NISN tersinkron | **Kemungkinan identitas nyata** | NISN adalah identitas resmi 10 digit; nilai pada file **bukan** nilai demo templat (templat memakai NISN demo yang berbeda) |

**Kesimpulan 2.2:** password = placeholder yang berpotensi menjadi kredensial aktif; data tersinkron = bukan placeholder.

### 2.3 Potensi masih aktif

| Check | Status | Keterangan |
|---|---|---|
| Password demo sama dengan nilai seeder | **FAIL (risiko)** | Boolean: `inSeeder=True` ×3 — akun yang dibuat `DatabaseSeeder` memakai password ini |
| Verifikasi terhadap database produksi | **BLOCKED** | Tidak ada akses read-only ke DB produksi dan tidak ada kredensial/URL produksi di repo. **Tidak dapat dipastikan dari sini apakah akun produksi masih memakai password demo.** |
| Rekomendasi | Wajib **asumsikan aktif** (posture konservatif) | Rotasi password semua akun yang memakai nilai default adalah satu-satunya cara membuktikan non-aktif |

### 2.4 Riwayat commit yang memuat data

| Commit | Tanggal | Peran | Blob `docs/ACCOUNTS.md` |
|---|---|---|---|
| `c2a04be` `Initial commit: siap rilis CBT, soal, jadwal, monitoring` | 2026-11-29 | **Paparan publik pertama** | `c520a0d8…` |
| `a1c7df8` `Gunakan waktu lokal Asia/Jakarta di seluruh aplikasi` | 2026-11-29 | Perubahan 1 baris (`git diff --numstat`: 1/1) | `527ccfef…` = blob `origin/main` = blob `HEAD` saat ini |

- Keduanya terverifikasi **ancestor `origin/main`** (`git merge-base --is-ancestor` → true) → **publik sejak 2026-11-29 (±5 hari)**.
- Aksesibilitas publik diverifikasi langsung (permintaan HTTP HEAD, tanpa mengambil isi): `raw.githubusercontent.com/…/main/docs/ACCOUNTS.md` → **HTTP 200, content-length 2176 byte**.
- Riwayat juga mengandung `app/Services/AccountDocService.php` (blob `016d5cb6…` di `origin/main`) yang memuat ketiga password demo di dalam templatnya — **menghapus `docs/ACCOUNTS.md` saja tidak menghapus paparan**.
- Pemeriksaan objek git: **tidak ada** `.env` / `.env.production` / `.env.local` yang pernah ter-commit pada seluruh ref (`git rev-list --all --objects` → 0 hasil).

### 2.5 Salinan pada branch atau remote lain

| Lokasi | Hasil |
|---|---|
| Ref lokal | Hanya `refs/heads/main`, `refs/remotes/origin/main`, `refs/remotes/origin/HEAD`, `refs/stash` — **tanpa branch/tag lain** |
| `stash@{0}` | Mengandung `docs/ACCOUNTS.md` dengan **blob ketiga** (`485dde1b…`, berbeda dari versi publik) — **lokal saja**, tidak pernah dipush. Stash tidak disentuh. |
| GitHub | Repo **publik** (`private=false`), **forks=0**, watchers=0 (GitHub API). Tidak ada fork terdeteksi. |
| Clone/kopi tak terdeteksi | **BLOCKED** — clone anonim/pengarsipan pihak ketiga tidak dapat dihitung. Mengingat repo publik ±5 hari, anggap kemungkinan adanya salinan. |

### 2.6 Pemeriksaan tambahan (laporan & komit lokal)

| Check | Status | Evidence |
|---|---|---|
| Token CSRF di laporan hotfix | **PASS (belum publik)** | `refactor-v2.0/reports/PUBLIC-LAYOUT-CSRF-HOTFIX-01-REPORT.md` **tidak ada di `origin/main`** (`git cat-file -e` → tidak ada; `git grep "csrf-token" origin/main -- refactor-v2.0/*` → 0 match). Token terikat sesi dev lokal → risiko negligible. **Redaksi sebelum push.** |
| Tiga commit LP-01 | **PASS** | Masih lokal (`ahead 3`); tidak ada paparan baru dari kerja LP-01 |
| Cakupan repo publik | — | 403 file di `origin/main`; `docs/ACCOUNTS.md` adalah satu-satunya file akun/credential yang teridentifikasi (`.env` tidak pernah ter-commit) |

---

## 3. ANALISIS RISIKO

| Risiko | Alur | Dampak | Severity |
|---|---|---|---|
| Kredensial default terbuka → brute-force/enumerasi login | Password demo publik + username login (`admin`, `guru`, `siswa` pola) + repo publik | **Takeover panel admin** bila password akun produksi belum diganti dari default seeder | **CRITICAL** |
| Enrichment data pribadi | Username + nama lengkap + NISN + peran + status akun dalam satu file publik | Pelanggaran data pribadi (UU PDP: NISN + nama = data identitas); memudahkan spear-phishing warga sekolah | **HIGH** |
| Riwayat git tidak dapat dibersihkan dengan commit biasa | File dihapus di commit baru tetap hidup di `origin/main` history | Paparan berlanjut sampai rotasi + (opsional) purge sejarah | **HIGH** |
| Seed di lingkungan produksi memakai password sama | `DatabaseSeeder` memuat nilai yang sama | Semua akun ter-seed memakai kredensial publik | **HIGH** |
| Token CSRF lokal di laporan | Laporan lokal berisi nilai token sesi dev | Rendah — token sesi lokal sudah tidak berlaku, dan file belum publik | **LOW** |

---

## 4. REKOMENDASI REMEDIASI

**Urutan eksekusi (dampak menurun, usaha menurun):**

1. **P1 — ROTASI KREDENSIAL (lakukan pertama, tanpa menunggu pembersihan repo):** ganti password semua akun yang memakai nilai default seeder — **khususnya akun admin** — pada setiap lingkungan (produksi terlebih dahulu). Putar juga kredensial lain yang mungkin terpengaruh. Ini menetralkan paparan bahkan sebelum file dihapus. *Memerlukan task/aksi terpisah — tidak dikerjakan di triage read-only ini.*
2. **P1 — Putuskan visibilitas repo:** jadikan **private** (mitigasi cepat, balik kapan saja) **atau** terima publik + bersihkan isi. Keputusan pemilik.
3. **P2 — Hapus/arsipkan `docs/ACCOUNTS.md` dari repo** dan hentikan praktik sinkronisasi akun ke file ter-track (pindahkan ke doc privat di luar repo). Jangan menyimpan inventaris akun di repo publik.
4. **P2 — Nilai NISN + nama lengkap:** apakah berasal dari data nyata harus dikonfirmasi pemilik; bila nyata, termasuk kewajiban penanganan data pribadi.
5. **P2 — Nilai password demo di `AccountDocService.php` & `DatabaseSeeder.php`:** jangan hardcode password di kode ter-track; hasilkan dari env/config lokal atau hash saja.
6. **P3 — Redaksi nilai token CSRF** di `PUBLIC-LAYOUT-CSRF-HOTFIX-01-REPORT.md` sebelum commit/push dokumen LP-01.
7. **Opsional P3 — Purge riwayat** (`git filter-repo` + force-push) untuk menghapus file dari seluruh sejarah: **hanya setelah persetujuan tertulis pemilik**, karena mengubah sejarah publik yang sudah di-clone orang lain dan tidak mengembalikan salinan yang sudah beredar. Rotasi password (butir 1) tetap wajib regardless.
8. GitHub Secret Protection/secret scanning dapat diaktifkan untuk peringatan otomatis.

**Perkiraan paparan:** ±5 hari publik (2026-11-29 → 2026-12-04), 0 fork terdeteksi, 0 watcher, `pushed_at` terakhir 2026-12-03T18:09Z.

---

## 5. STATUS AKHIR PEMERIKSAAN

| Bagian task | Status |
|---|---|
| §1 Mode kerja (read-only) | **PASS** |
| §2.1 Jenis data sensitif | **PASS (teridentifikasi)** — 3 password demo plaintext, inventaris akun + 2 NISN |
| §2.2 Nyata/contoh/placeholder | **PASS** — demo by design, potensi nyata via seeder; data tersinkron = bukan placeholder |
| §2.3 Masih aktif? | **BLOCKED** — perlu verifikasi DB produksi oleh pemilik; asumsikan aktif |
| §2.4 Riwayat commit | **PASS** — `c2a04be` & `a1c7df8`, publik sejak 2026-11-29, blob aktif = `527ccfef…` |
| §2.5 Salinan branch/remote lain | **PASS (sebagian)** — hanya `main`/`origin/main` + blob lokal di stash; clone anonim **BLOCKED** |
| §2.6 Laporan CSRF & commit LP-01 | **PASS** — keduanya belum publik |
| Perubahan git working tree/stash | **PASS — nihil** (diverifikasi ulang setelah triage) |

**Status keseluruhan: FAIL (paparan terkonfirmasi) — remediasi wajib sebelum rilis/deploy berikutnya.**

**Escalation items (di luar scope task ini, untuk pemilik):**
1. Rotasi seluruh kredensial default — P1 segera.
2. Keputusan private-vs-public repo.
3. Konfirmasi apakah NISN/nama pada file adalah data nyata (kewajiban data pribadi).
4. Pertimbangkan purge riwayat (butuh persetujuan + dampak force-push).

**Tidak dilakukan pada task ini:** commit, push, merge, deploy, perubahan source, perubahan stash, penghapusan file, rotasi password (memerlukan task terpisah).

**STOP — menunggu persetujuan pemilik proyek untuk setiap tindakan remediasi.**
