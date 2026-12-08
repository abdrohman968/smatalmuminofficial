# Aturan Tetap Project

Ringkasan invariant yang wajib dipertahankan saat refactor. Sumber: catatan
fix `11`-`16`, `20`, `45`, `48`, `85`-`98`, `DEPLOY.md`, dan dokumen P2.2 yang
sudah diarsipkan ke `ARSIP-FIX.md#fix-90` / `ARSIP-FIX.md#fix-91`.

Aturan di bawah mengikat kode, test, dan proses deploy. Perubahan hanya boleh
dilakukan dengan keputusan eksplisit dan catatan fix baru.

## 1. Deploy dan operasional

1. **Lokal dulu, produksi belakangan.** Urutan resmi (ditetapkan user;
   dicatat di commit `709d77a`, 8 Desember 2026): **Lokal -> Commit, Push -> Deploy ke Production**.
   Selesaikan dan verifikasi perubahan di lokal (`php -l`, `php vendor/bin/phpunit`,
   `git diff --check`), commit dan push, lalu unggah ke `public_html` dan
   verifikasi `/health`, cache-buster aset, serta halaman terdampak di domain
   produksi sebelum menutup pekerjaan. Aturan ini menggantikan urutan
   "produksi dulu" yang lama; lihat `DEPLOY.md` bagian Urutan eksekusi.
2. **Backup sebelum menimpa.** Simpan berkas lama di `storage/backups/manual/`
   dengan akhiran timestamp. Verifikasi SHA-256 lokal = produksi, catat commit,
   hash deploy, dan hasil health di `DEPLOY.md`.
3. `php bin/console migrate:status` harus `UP-TO-DATE` sebelum dan sesudah rilis.
4. `storage/proctor/` harus tetap writable dan tidak ikut terhapus saat
   membersihkan `storage/`.
5. Jangan pernah mengunggah bundle `.sql` atau `.zip` ke GitHub.

## 2. Import soal, bank soal, dan multi-rombel

6. Paket P2.2 **tanpa migrasi database, tanpa `ALTER TABLE`, tanpa unique index**.
7. Satu nomor soal utama di dokumen = satu soal utama di sistem. Opsi, pasangan
   menjodohkan, dan item pengurutan tidak dihitung sebagai soal baru.
8. Word (`.docx`) adalah jalur utama; Excel/CSV tetap menjadi alternatif.
9. Baris yang tidak terbaca atau parsial tetap muncul di pratinjau dengan status
   **Perlu perbaikan** (`needs_fix`) dan bisa diedit manual. Jangan dibuang
   diam-diam.
10. Deteksi duplikat berjalan saat pratinjau **dan** saat commit. Duplikat
    dilewati dan jumlahnya dilaporkan, tanpa menimpa soal existing.
11. Lingkup duplikat adalah `grade_level + academic_year` (atau `umum`), bukan
    `class_id` rombel. `QuestionFingerprint` untuk pool ujian tidak diubah.
12. `GET_LOCK` / `RELEASE_LOCK` dilepas di `finally`; kegagalan memperoleh lock
    menghasilkan HTTP 409.
13. Rombel paralel yang memakai bank soal sama tetap menerima **45 butir unik**,
    bukan 135. Pool dan sesi lama tidak ditulis ulang.
14. Jangan mengubah soal existing, jawaban, nilai, snapshot, atau riwayat siswa.
    Jangan mengganggu alur CBT, monitoring, penilaian, dan laporan.
15. Ganti mapel pada jadwal harus melakukan resync bank soal, bukan menghapus
    pool secara senyap.

## 3. CBT dan integritas data

16. Ujian yang sudah published wajib memiliki minimal satu soal. Force-delete
    dilarang untuk ujian published/berriwayat; perubahan struktural hanya saat
    status Draft.
17. Master data yang masih memiliki dependensi tidak boleh dihapus; kembalikan
    422 dan arahkan pengguna ke **Nonaktifkan**.
18. Guard sesi ganda memakai pasangan `exam_id + student_id` dengan perlindungan
    race, tanpa menambah unique index.
19. Token plaintext hanya ditampilkan sekali; yang disimpan adalah hash.
    Kedaluwarsa token memakai waktu lokal WIB.

## 4. Keamanan, privasi, dan waktu

20. Seluruh waktu aplikasi memakai **Asia/Jakarta (WIB)**. Dilarang memakai
    `UTC_TIMESTAMP()` atau konversi UTC runtime.
21. Turnstile wajib **fail-closed** di produksi. Pemenuhan UU PDP mencakup
    consent, kebijakan privasi, dan retensi data.
22. Setiap route admin/guru wajib memiliki CSRF + auth + role guard.
23. Password awal siswa/guru acak; unduhan kredensial hanya sekali dan tidak
    boleh dipakai ulang sebagai password statis.
24. Backup harian dan prosedur restore harus tetap terdokumentasi di
    `docs/BACKUP-RESTORE.md`.
